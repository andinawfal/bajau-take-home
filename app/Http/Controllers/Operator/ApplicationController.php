<?php

namespace App\Http\Controllers\Operator;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Http\Controllers\Concerns\ValidatesApplication;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Document;
use App\Services\ApplicationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    use ValidatesApplication;

    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $query = Application::query()
            ->with(['user', 'assessment', 'decision'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');

        if ($statusFilter !== '' && ApplicationStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('nisn', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
            });
        }

        $statusCounts = [];
        $rawCounts = Application::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        foreach (ApplicationStatus::cases() as $status) {
            $statusCounts[$status->value] = (int) ($rawCounts[$status->value] ?? 0);
        }

        return view('operator.applications.index', [
            'applications' => $query->paginate(15)->withQueryString(),
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statusCounts' => $statusCounts,
            'total' => array_sum($statusCounts),
        ]);
    }

    public function show(Application $application): View
    {
        $application->load(['user', 'documents', 'assessment.calculator', 'decision.assessor']);
        $documents = $application->documents->keyBy(fn ($document) => $document->type->value);

        return view('operator.applications.show', [
            'application' => $application,
            'documents' => $documents,
        ]);
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        if ($application->status !== ApplicationStatus::Submitted) {
            return back()->with('error', 'Data pengajuan hanya bisa dikoreksi saat menunggu verifikasi.');
        }

        $validated = $request->validate($this->applicationRules($application));
        $application->update($this->applicationAttributes($validated));

        return redirect()
            ->route('operator.applications.show', $application)
            ->with('success', 'Data pengajuan berhasil diperbarui.');
    }

    public function requestRevision(
        Request $request,
        Application $application,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        $validated = $request->validate([
            'operator_notes' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $workflow->requestRevision($application, $validated['operator_notes']);

        return redirect()
            ->route('operator.applications.show', $application)
            ->with('success', 'Permintaan revisi dikirim ke siswa.');
    }

    public function verify(
        Request $request,
        Application $application,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        $assessment = $workflow->verify($application, $request->user());

        return redirect()
            ->route('operator.applications.show', $application)
            ->with('success', 'Pengajuan berhasil diverifikasi. Skor akhir: '.number_format($assessment->final_score, 2, ',', '.').'.');
    }

    public function validateDocument(Request $request, Document $document): RedirectResponse
    {
        $document->load('application');

        if ($document->application->status !== ApplicationStatus::Submitted) {
            return back()->with('error', 'Dokumen hanya bisa divalidasi saat pengajuan menunggu verifikasi.');
        }

        $rules = [
            'status' => [
                'required',
                Rule::in([DocumentStatus::Valid->value, DocumentStatus::Invalid->value]),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];

        if ($request->input('status') === DocumentStatus::Invalid->value) {
            $rules['notes'] = ['required', 'string', 'max:500'];
        }

        $validated = $request->validate($rules);
        $notes = isset($validated['notes']) ? trim((string) $validated['notes']) : null;

        $document->update([
            'status' => DocumentStatus::from($validated['status']),
            'notes' => $notes === '' ? null : $notes,
        ]);

        return back()->with('success', "Status dokumen {$document->type->label()} berhasil disimpan.");
    }
}
