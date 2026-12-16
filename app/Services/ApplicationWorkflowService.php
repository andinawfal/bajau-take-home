<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\AssessorDecision as AssessorDecisionEnum;
use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\AssessorDecision as AssessorDecisionRecord;
use App\Models\ScoringCriterion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicationWorkflowService
{
    public function __construct(private readonly ScoringService $scoring) {}

    public function requestRevision(Application $application, string $notes): Application
    {
        $notes = trim($notes);

        if ($notes === '') {
            throw ValidationException::withMessages([
                'operator_notes' => 'Catatan revisi wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($application, $notes): Application {
            $fresh = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($fresh->status !== ApplicationStatus::Submitted) {
                throw ValidationException::withMessages([
                    'status' => 'Revisi hanya bisa diminta untuk pengajuan yang menunggu verifikasi.',
                ]);
            }

            $fresh->update([
                'status' => ApplicationStatus::Revision,
                'operator_notes' => $notes,
            ]);

            return $fresh;
        });
    }

    public function resubmitRevision(Application $application): Application
    {
        return DB::transaction(function () use ($application): Application {
            $fresh = Application::query()->with('documents')->lockForUpdate()->findOrFail($application->id);

            if ($fresh->status !== ApplicationStatus::Revision) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan hanya bisa dikirim ulang saat berstatus perlu revisi.',
                ]);
            }

            if ($fresh->documents->count() !== count(DocumentType::cases())) {
                throw ValidationException::withMessages([
                    'documents' => 'Keempat dokumen wajib tersedia sebelum pengajuan dikirim ulang.',
                ]);
            }

            $fresh->update([
                'status' => ApplicationStatus::Submitted,
                'submitted_at' => now(),
            ]);

            return $fresh;
        });
    }

    public function verify(Application $application, User $operator): Assessment
    {
        return DB::transaction(function () use ($application, $operator): Assessment {
            $fresh = Application::query()->with('documents')->lockForUpdate()->findOrFail($application->id);

            if ($fresh->status !== ApplicationStatus::Submitted) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan yang menunggu verifikasi yang bisa diverifikasi.',
                ]);
            }

            if (! $fresh->hasAllValidDocuments()) {
                throw ValidationException::withMessages([
                    'documents' => 'Keempat dokumen wajib berstatus valid sebelum verifikasi.',
                ]);
            }

            $criteria = ScoringCriterion::query()->active()->orderBy('id')->get();
            $result = $this->scoring->calculate($fresh->scoringData(), $criteria);

            $assessment = Assessment::query()->updateOrCreate(
                ['application_id' => $fresh->id],
                [
                    'final_score' => $result['final_score'],
                    'category' => $result['category'],
                    'system_recommendation' => $result['system_recommendation'],
                    'breakdown' => $result['breakdown'],
                    'calculated_by' => $operator->id,
                    'calculated_at' => now(),
                ],
            );

            $fresh->update([
                'status' => ApplicationStatus::Verified,
                'verified_at' => now(),
            ]);

            return $assessment->load('application');
        });
    }

    public function decide(
        Application $application,
        User $assessor,
        AssessorDecisionEnum $decision,
        ?string $reason = null,
    ): AssessorDecisionRecord {
        return DB::transaction(function () use ($application, $assessor, $decision, $reason): AssessorDecisionRecord {
            $fresh = Application::query()
                ->with(['assessment', 'decision'])
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($fresh->status !== ApplicationStatus::Verified || $fresh->decision !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Keputusan hanya bisa diberikan untuk pengajuan terverifikasi yang belum diputuskan.',
                ]);
            }

            if ($fresh->assessment === null) {
                throw ValidationException::withMessages([
                    'assessment' => 'Penilaian belum tersedia untuk pengajuan ini.',
                ]);
            }

            $reason = $reason !== null ? trim($reason) : null;
            $isOverride = $decision !== $fresh->assessment->system_recommendation;

            if ($isOverride) {
                $minLength = (int) config('scoring.override_reason_min_length', 10);

                if ($reason === null || mb_strlen($reason) < $minLength) {
                    throw ValidationException::withMessages([
                        'override_reason' => "Alasan override wajib diisi minimal {$minLength} karakter.",
                    ]);
                }
            } else {
                $reason = null;
            }

            $record = AssessorDecisionRecord::query()->create([
                'application_id' => $fresh->id,
                'assessor_id' => $assessor->id,
                'decision' => $decision,
                'is_override' => $isOverride,
                'override_reason' => $reason,
                'decided_at' => now(),
            ]);

            $fresh->update([
                'status' => $decision === AssessorDecisionEnum::Recommended
                    ? ApplicationStatus::Recommended
                    : ApplicationStatus::NotRecommended,
            ]);

            return $record->load(['assessor', 'application']);
        });
    }
}
