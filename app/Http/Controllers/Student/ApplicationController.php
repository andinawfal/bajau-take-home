<?php

namespace App\Http\Controllers\Student;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Http\Controllers\Concerns\ValidatesApplication;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    use ValidatesApplication;

    public function show(Request $request): View
    {
        $application = $request->user()
            ->application()
            ->with('documents')
            ->first();

        $documents = $application
            ? $application->documents->keyBy(fn ($document) => $document->type->value)
            : collect();

        return view('student.application', [
            'application' => $application,
            'documents' => $documents,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->application()->exists()) {
            return redirect()
                ->route('student.application.show')
                ->with('error', 'Pengajuan sudah pernah dikirim.');
        }

        $validated = $request->validate(array_merge(
            $this->applicationRules(),
            $this->documentRules(true),
        ));

        DB::transaction(function () use ($request, $user, $validated): void {
            $application = Application::query()->create(array_merge(
                $this->applicationAttributes($validated),
                [
                    'user_id' => $user->id,
                    'status' => ApplicationStatus::Submitted,
                    'submitted_at' => now(),
                ],
            ));

            $this->storeDocuments($application, $request);
        });

        return redirect()
            ->route('student.application.show')
            ->with('success', 'Pengajuan berhasil dikirim. Menunggu verifikasi operator.');
    }

    public function update(Request $request): RedirectResponse
    {
        $application = $request->user()
            ->application()
            ->with('documents')
            ->firstOrFail();

        if (! $application->isEditableByStudent()) {
            return redirect()
                ->route('student.application.show')
                ->with('error', 'Pengajuan hanya bisa diubah saat berstatus perlu revisi.');
        }

        $validated = $request->validate(array_merge(
            $this->applicationRules($application),
            $this->documentRules(false),
        ));

        DB::transaction(function () use ($application, $request, $validated): void {
            $application->update($this->applicationAttributes($validated));
            $this->storeDocuments($application, $request);
        });

        return redirect()
            ->route('student.application.show')
            ->with('success', 'Perubahan pengajuan disimpan. Periksa kembali lalu klik Kirim Ulang Pengajuan.');
    }

    public function submitRevision(
        Request $request,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        $application = $request->user()->application()->firstOrFail();
        $workflow->resubmitRevision($application);

        return redirect()
            ->route('student.application.show')
            ->with('success', 'Pengajuan berhasil dikirim ulang. Menunggu verifikasi operator.');
    }

    private function storeDocuments(Application $application, Request $request): void
    {
        foreach (DocumentType::cases() as $type) {
            $key = "documents.{$type->value}";

            if (! $request->hasFile($key)) {
                continue;
            }

            $file = $request->file($key);

            if ($file === null || ! $file->isValid()) {
                throw new \RuntimeException("Berkas {$type->label()} gagal diunggah.");
            }

            $path = $file->store("documents/{$application->id}", 'local');

            if ($path === false) {
                throw new \RuntimeException("Berkas {$type->label()} tidak bisa disimpan.");
            }

            $existing = $application->documents()
                ->where('type', $type->value)
                ->first();

            $application->documents()->updateOrCreate(
                ['type' => $type->value],
                [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize(),
                    'status' => DocumentStatus::Pending,
                    'notes' => null,
                ],
            );

            if ($existing !== null && $existing->path !== $path) {
                Storage::disk('local')->delete($existing->path);
            }
        }
    }
}
