<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\AssessorDecision as AssessorDecisionEnum;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\AssessorDecision;
use App\Models\Document;
use App\Models\ScoringCriterion;
use App\Models\User;
use App\Services\ScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_expected_counts_consistent_scores_and_demo_accounts(): void
    {
        Storage::fake('local');
        $this->seed();

        $this->assertDatabaseCount('scoring_criteria', 5);
        $this->assertDatabaseCount('users', 63);
        $this->assertSame(61, User::query()->where('role', UserRole::Student)->count());
        $this->assertSame(1, User::query()->where('role', UserRole::Operator)->count());
        $this->assertSame(1, User::query()->where('role', UserRole::Assessor)->count());
        $this->assertDatabaseCount('applications', 60);
        $this->assertDatabaseCount('documents', 240);
        $this->assertDatabaseCount('assessments', 37);
        $this->assertDatabaseCount('assessor_decisions', 15);

        $statusCounts = Application::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();

        $this->assertSame([
            'not_recommended' => 6,
            'recommended' => 9,
            'revision' => 8,
            'submitted' => 15,
            'verified' => 22,
        ], collect($statusCounts)->sortKeys()->all());

        foreach (['student@demo.test', 'student.revision@demo.test', 'operator@demo.test', 'assessor@demo.test'] as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();
            $this->assertTrue(Hash::check('password', $user->password), "Password demo untuk {$email} tidak sesuai.");
        }

        $student = User::query()->where('email', 'student@demo.test')->firstOrFail();
        $this->assertSame(UserRole::Student, $student->role);
        $this->assertFalse($student->application()->exists());

        $revisionStudent = User::query()->where('email', 'student.revision@demo.test')->firstOrFail();
        $revisionApplication = $revisionStudent->application()->with('documents')->firstOrFail();
        $this->assertSame(ApplicationStatus::Revision, $revisionApplication->status);
        $this->assertNotNull($revisionApplication->operator_notes);
        $sktm = $revisionApplication->documents->firstWhere('type', DocumentType::Sktm);
        $this->assertNotNull($sktm);
        $this->assertSame(DocumentStatus::Invalid, $sktm->status);
        $this->assertNotNull($sktm->notes);

        $criteria = ScoringCriterion::query()->active()->orderBy('id')->get();
        $scoring = app(ScoringService::class);

        $assessedApplications = Application::query()
            ->with(['assessment', 'decision', 'documents'])
            ->whereIn('status', [
                ApplicationStatus::Verified,
                ApplicationStatus::Recommended,
                ApplicationStatus::NotRecommended,
            ])
            ->get();

        $this->assertCount(37, $assessedApplications);

        foreach ($assessedApplications as $application) {
            $this->assertNotNull($application->assessment, "Assessment hilang untuk NISN {$application->nisn}.");
            $this->assertCount(4, $application->documents);
            $this->assertTrue($application->hasAllValidDocuments(), "Dokumen belum valid untuk NISN {$application->nisn}.");
            $this->assertTrue(Storage::disk('local')->exists($application->documents->first()->path));

            $result = $scoring->calculate($application->scoringData(), $criteria);
            $assessment = $application->assessment;

            $this->assertSame($result['final_score'], $assessment->final_score, "Skor tidak konsisten untuk NISN {$application->nisn}.");
            $this->assertSame($result['category'], $assessment->category->value);
            $this->assertSame($result['system_recommendation'], $assessment->system_recommendation->value);
            $this->assertSame($result['breakdown']['total_weight'], $assessment->breakdown['total_weight']);
            $this->assertEquals($result['breakdown']['total_contribution'], $assessment->breakdown['total_contribution']);

            $storedCriteria = $assessment->breakdown['criteria'];
            $this->assertCount(count($result['breakdown']['criteria']), $storedCriteria);

            foreach ($result['breakdown']['criteria'] as $index => $item) {
                foreach (['code', 'name', 'score_label'] as $key) {
                    $this->assertSame(
                        $item[$key],
                        $storedCriteria[$index][$key],
                        "Breakdown {$key} tidak cocok untuk NISN {$application->nisn}.",
                    );
                }

                foreach (['score', 'weight', 'contribution'] as $key) {
                    $this->assertEquals(
                        $item[$key],
                        $storedCriteria[$index][$key],
                        "Breakdown {$key} tidak cocok untuk NISN {$application->nisn}.",
                    );
                }
            }

            if ($application->status->isDecided()) {
                $this->assertNotNull($application->decision);
                $this->assertSame(
                    $application->status === ApplicationStatus::Recommended
                        ? AssessorDecisionEnum::Recommended
                        : AssessorDecisionEnum::NotRecommended,
                    $application->decision->decision,
                );
                $this->assertNotNull($application->decision->assessor_id);
                $this->assertNotNull($application->decision->decided_at);
            } else {
                $this->assertNull($application->decision);
            }
        }

        $allDocuments = Document::query()->get();
        $this->assertCount(240, $allDocuments);
        $this->assertTrue($allDocuments->every(fn (Document $document) => Storage::disk('local')->exists($document->path)));

        $overrides = AssessorDecision::query()
            ->with('application')
            ->where('is_override', true)
            ->get();

        $this->assertCount(2, $overrides);
        $this->assertSame(13, AssessorDecision::query()->where('is_override', false)->count());

        foreach ($overrides as $override) {
            $this->assertNotNull($override->override_reason);
            $this->assertGreaterThanOrEqual(10, mb_strlen($override->override_reason));
            $this->assertNotNull($override->assessor_id);
            $this->assertNotNull($override->application);
        }

        $this->assertEqualsCanonicalizing(
            [ApplicationStatus::Recommended, ApplicationStatus::NotRecommended],
            $overrides->pluck('application.status')->all(),
        );
    }
}
