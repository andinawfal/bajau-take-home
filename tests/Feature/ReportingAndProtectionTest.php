<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\AssessorDecision;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\ScoringCriterion;
use App\Models\User;
use App\Services\ApplicationWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsApplicationScenario;
use Tests\TestCase;

class ReportingAndProtectionTest extends TestCase
{
    use BuildsApplicationScenario;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seedScoringCriteria();
    }

    public function test_document_download_is_restricted_to_owner_operator_and_allowed_assessor(): void
    {
        $operator = User::factory()->operator()->create();
        $assessor = User::factory()->assessor()->create();
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();
        $studentC = User::factory()->student()->create();

        $applicationA = $this->createApplicationFor($studentA, ApplicationStatus::Submitted);
        $applicationB = $this->createApplicationFor($studentB, ApplicationStatus::Submitted);
        $documentA = $applicationA->documents->first();
        $documentB = $applicationB->documents->first();

        $this->actingAs($studentA)
            ->get(route('documents.show', $documentB))
            ->assertForbidden();

        $ownDownload = $this->actingAs($studentA)->get(route('documents.show', $documentA));
        $ownDownload->assertOk();
        $this->assertStringContainsString($documentA->original_name, $ownDownload->headers->get('content-disposition'));

        $this->actingAs($operator)
            ->get(route('documents.show', $documentB))
            ->assertOk();

        // Asesor belum boleh mengunduh dokumen pengajuan yang belum terverifikasi.
        $this->actingAs($assessor)
            ->get(route('documents.show', $documentA))
            ->assertForbidden();

        $verifiedApplication = $this->createVerifiedApplication($studentC, $operator);
        $verifiedDocument = $verifiedApplication->documents->first();

        $this->actingAs($assessor)
            ->get(route('documents.show', $verifiedDocument))
            ->assertOk();
    }

    public function test_criteria_weight_update_requires_active_total_100_and_preserves_old_snapshots(): void
    {
        $operator = User::factory()->operator()->create();
        $student = User::factory()->student()->create();
        $application = $this->createVerifiedApplication($student, $operator, [
            'monthly_income' => 1_000_000,
            'dependents_count' => 4,
            'housing_condition' => 'owned_inadequate',
            'distance_km' => 10.0,
            'report_average' => 80.0,
        ]);

        $oldAssessment = $application->assessment;
        $this->assertSame(84.0, $oldAssessment->final_score);
        $this->assertSame([40, 20, 20, 10, 10], array_column($oldAssessment->breakdown['criteria'], 'weight'));

        $criteria = ScoringCriterion::query()->orderBy('id')->get();
        $allIds = $criteria->pluck('id')->all();
        $weights = $criteria->mapWithKeys(fn (ScoringCriterion $criterion) => [
            $criterion->id => $criterion->weight,
        ])->all();

        $this->actingAs($operator)
            ->get(route('operator.criteria.edit'))
            ->assertOk()
            ->assertSee('Total bobot kriteria aktif');

        $invalidWeights = $weights;
        $incomeId = $criteria->firstWhere('code', 'income')->id;
        $invalidWeights[$incomeId] = 30;

        $this->actingAs($operator)
            ->patch(route('operator.criteria.update'), [
                'weights' => $invalidWeights,
                'active' => $allIds,
            ])
            ->assertSessionHasErrors('weights');

        $this->assertDatabaseHas('scoring_criteria', ['code' => 'income', 'weight' => 40]);

        $this->actingAs($operator)
            ->patch(route('operator.criteria.update'), ['weights' => $weights])
            ->assertSessionHasErrors('weights');

        $this->assertDatabaseHas('scoring_criteria', ['code' => 'income', 'weight' => 40]);

        $newWeights = [];
        foreach ($criteria as $criterion) {
            $newWeights[$criterion->id] = $criterion->code === 'income' ? 100 : 0;
        }

        $this->actingAs($operator)
            ->patch(route('operator.criteria.update'), [
                'weights' => $newWeights,
                'active' => $allIds,
            ])
            ->assertRedirect(route('operator.criteria.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('scoring_criteria', ['code' => 'income', 'weight' => 100]);
        $this->assertDatabaseHas('scoring_criteria', ['code' => 'dependents', 'weight' => 0]);

        $oldAssessment->refresh();
        $this->assertSame(84.0, $oldAssessment->final_score);
        $this->assertSame([40, 20, 20, 10, 10], array_column($oldAssessment->breakdown['criteria'], 'weight'));

        $secondStudent = User::factory()->student()->create();
        $secondApplication = $this->createVerifiedApplication($secondStudent, $operator, [
            'monthly_income' => 1_000_000,
            'dependents_count' => 4,
            'housing_condition' => 'owned_inadequate',
            'distance_km' => 10.0,
            'report_average' => 80.0,
        ]);

        $this->assertSame(100.0, $secondApplication->assessment->final_score);
        $this->assertSame([100, 0, 0, 0, 0], array_column($secondApplication->assessment->breakdown['criteria'], 'weight'));
    }

    public function test_csv_export_contains_bom_expected_headers_sanitizes_formulas_and_restricts_roles(): void
    {
        $operator = User::factory()->operator()->create();
        $assessor = User::factory()->assessor()->create();
        $student = User::factory()->student()->create(['name' => 'Siswa Ekspor']);

        $application = $this->createVerifiedApplication($student, $operator, [
            'monthly_income' => 1_000_000,
            'dependents_count' => 4,
            'housing_condition' => 'owned_inadequate',
            'distance_km' => 10.0,
            'report_average' => 80.0,
        ]);

        $overrideReason = '=HYPERLINK("http://example.test","Data tidak sesuai")';
        app(ApplicationWorkflowService::class)->decide(
            $application,
            $assessor,
            AssessorDecision::NotRecommended,
            $overrideReason,
        );

        $response = $this->actingAs($operator)->get(route('operator.reports.export'));
        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', trim(substr($content, 3)))));
        $this->assertCount(2, $lines);

        $header = str_getcsv($lines[0], ',', '"', '');
        $this->assertCount(16, $header);
        $this->assertSame('NISN', $header[0]);
        $this->assertSame('Nama', $header[1]);
        $this->assertSame('Rekomendasi Sistem', $header[10]);
        $this->assertSame('Alasan Override', $header[13]);
        $this->assertSame('Tanggal Diputuskan', $header[15]);

        $row = str_getcsv($lines[1], ',', '"', '');
        $this->assertCount(16, $row);
        $this->assertSame($student->name, $row[1]);
        $this->assertSame('84.00', $row[8]);
        $this->assertSame('Prioritas', $row[9]);
        $this->assertSame('Tidak Lanjut Survei', $row[11]);
        $this->assertSame('Ya', $row[12]);
        $this->assertSame("'".$overrideReason, $row[13]);

        $this->actingAs($student)
            ->get(route('operator.reports.export'))
            ->assertForbidden();

        $assessorResponse = $this->actingAs($assessor)->get(route('assessor.reports.export'));
        $assessorResponse->assertOk();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $assessorResponse->getContent());
    }

    public function test_student_can_replace_document_during_revision_and_old_file_is_deleted(): void
    {
        $student = User::factory()->student()->create();
        $application = $this->createApplicationFor($student, ApplicationStatus::Revision);
        $oldDocument = $application->documents->firstWhere('type', DocumentType::FamilyCard);
        $oldPath = $oldDocument->path;

        $newUpload = UploadedFile::fake()->create('kk-baru.pdf', 120, 'application/pdf');

        $this->actingAs($student)
            ->put(route('student.application.update'), array_merge(
                $this->validApplicationData($application->nisn),
                ['documents' => ['family_card' => $newUpload]],
            ))
            ->assertRedirect(route('student.application.show'))
            ->assertSessionHas('success');

        $oldDocument->refresh();
        $this->assertNotSame($oldPath, $oldDocument->path);
        $this->assertSame('kk-baru.pdf', $oldDocument->original_name);
        $this->assertSame(DocumentStatus::Pending, $oldDocument->status);
        $this->assertNull($oldDocument->notes);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($oldDocument->path);
        $this->assertSame(4, Document::query()->where('application_id', $application->id)->count());
    }

    public function test_student_cannot_see_scores_or_open_assessor_pages(): void
    {
        $operator = User::factory()->operator()->create();
        $student = User::factory()->student()->create();
        $application = $this->createVerifiedApplication($student, $operator);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('Skor akhir')
            ->assertDontSee('Rekomendasi sistem');

        $this->actingAs($student)
            ->get(route('student.application.show'))
            ->assertOk()
            ->assertDontSee('Skor akhir')
            ->assertDontSee('Rekomendasi sistem')
            ->assertSee('Terverifikasi');

        $this->actingAs($student)
            ->get(route('assessor.applications.show', $application))
            ->assertForbidden();
    }
}
