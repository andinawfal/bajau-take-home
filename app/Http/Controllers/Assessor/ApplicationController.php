<?php

namespace App\Http\Controllers\Assessor;

use App\Enums\ApplicationStatus;
use App\Enums\AssessorDecision;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'decided' ? 'decided' : 'pending';

        $pendingCount = Application::query()
            ->where('status', ApplicationStatus::Verified)
            ->count();

        $decidedCount = Application::query()
            ->whereIn('status', [ApplicationStatus::Recommended, ApplicationStatus::NotRecommended])
            ->count();

        if ($tab === 'decided') {
            $applications = Application::query()
                ->whereIn('status', [ApplicationStatus::Recommended, ApplicationStatus::NotRecommended])
                ->join('assessor_decisions', 'assessor_decisions.application_id', '=', 'applications.id')
                ->select('applications.*')
                ->orderByDesc('assessor_decisions.decided_at')
                ->orderByDesc('applications.id')
                ->with(['user', 'assessment', 'decision.assessor'])
                ->paginate(15)
                ->withQueryString();
        } else {
            $applications = Application::query()
                ->where('status', ApplicationStatus::Verified)
                ->join('assessments', 'assessments.application_id', '=', 'applications.id')
                ->select('applications.*')
                ->orderByDesc('assessments.final_score')
                ->orderBy('applications.submitted_at')
                ->orderBy('applications.id')
                ->with(['user', 'assessment'])
                ->paginate(15)
                ->withQueryString();
        }

        return view('assessor.applications.index', [
            'tab' => $tab,
            'applications' => $applications,
            'pendingCount' => $pendingCount,
            'decidedCount' => $decidedCount,
        ]);
    }

    public function show(Application $application): View
    {
        Gate::authorize('view', $application);

        $application->load(['user', 'documents', 'assessment.calculator', 'decision.assessor']);

        if ($application->assessment === null) {
            abort(404, 'Penilaian untuk pengajuan ini belum tersedia.');
        }

        $documents = $application->documents->keyBy(fn ($document) => $document->type->value);

        return view('assessor.applications.show', [
            'application' => $application,
            'documents' => $documents,
        ]);
    }

    public function decide(
        Request $request,
        Application $application,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        Gate::authorize('view', $application);

        $validated = $request->validate([
            'decision' => ['required', Rule::enum(AssessorDecision::class)],
            'override_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $workflow->decide(
            $application,
            $request->user(),
            AssessorDecision::from($validated['decision']),
            $validated['override_reason'] ?? null,
        );

        return redirect()
            ->route('assessor.applications.show', $application)
            ->with('success', 'Keputusan asesor berhasil disimpan.');
    }
}
