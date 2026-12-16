<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->role->dashboardRoute());
    }

    public function student(Request $request): View
    {
        $application = $request->user()
            ->application()
            ->with('documents')
            ->first();

        return view('student.dashboard', [
            'application' => $application,
        ]);
    }

    public function operator(): View
    {
        $statusCounts = [];
        $rawCounts = Application::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        foreach (ApplicationStatus::cases() as $status) {
            $statusCounts[$status->value] = (int) ($rawCounts[$status->value] ?? 0);
        }

        $recentApplications = Application::query()
            ->with('user')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('operator.dashboard', [
            'total' => array_sum($statusCounts),
            'statusCounts' => $statusCounts,
            'recentApplications' => $recentApplications,
        ]);
    }

    public function assessor(): View
    {
        $pendingCount = Application::query()
            ->where('status', ApplicationStatus::Verified)
            ->count();

        $recommendedCount = Application::query()
            ->where('status', ApplicationStatus::Recommended)
            ->count();

        $notRecommendedCount = Application::query()
            ->where('status', ApplicationStatus::NotRecommended)
            ->count();

        $topPending = Application::query()
            ->where('status', ApplicationStatus::Verified)
            ->join('assessments', 'assessments.application_id', '=', 'applications.id')
            ->select('applications.*')
            ->orderByDesc('assessments.final_score')
            ->orderBy('applications.submitted_at')
            ->orderBy('applications.id')
            ->with(['user', 'assessment'])
            ->limit(5)
            ->get();

        return view('assessor.dashboard', [
            'pendingCount' => $pendingCount,
            'recommendedCount' => $recommendedCount,
            'notRecommendedCount' => $notRecommendedCount,
            'decidedCount' => $recommendedCount + $notRecommendedCount,
            'topPending' => $topPending,
        ]);
    }
}
