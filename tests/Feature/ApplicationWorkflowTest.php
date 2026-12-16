<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\AssessorDecision;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\RecommendationCategory;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsApplicationScenario;
use Tests\TestCase;

class ApplicationWorkflowTest extends TestCase
{
    use BuildsApplicationScenario;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seedScoringCriteria();
    }

    public function test_student_can_submit_application_with_four_documents(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)->post(
            route('student.application.store'),
            array_merge($this->validApplicationData('0012345678'), $this->validDocumentUploads()),
        );

        $response->assertRedirect(route('student.application.show'));

        $application = Application::query()->with('documents')->firstOrFail();
        $this->assertSame($student->id, $application->user_id);
        $this->assertSame('0012345678', $application->nisn);
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertNotNull($application->submitted_at);
        $this->assertCount(4, $application->documents);
        $this->assertSame(
            collect(DocumentType::cases())->map(fn (DocumentType $type) => $type->value)->sort()->values()->all(),
            $application->documents->map(fn (Document $document) => $document->type->value)->sort()->values()->all(),
        );

        foreach ($application->documents as $document) {
            $this->assertSame(DocumentStatus::Pending, $document->status);
            Storage::disk('local')->assertExists($document->path);
        }

        $this->actingAs($student)
            ->get(route('student.application.show'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi');
    }

    public function test_submitting_application_requires_complete_and_valid_documents(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->post(route('student.application.store'), $this->validApplicationData('0012345678'))
            ->assertSessionHasErrors([
                'documents.family_card',
                'documents.sktm',
                'documents.income_proof',
                'documents.report_card',
            ]);
        $this->assertDatabaseCount('applications', 0);

        $uploads = $this->validDocumentUploads();
        $uploads['documents']['family_card'] = UploadedFile::fake()->create('kk.txt', 10, 'text/plain');

        $this->actingAs($student)
            ->post(route('student.application.store'), array_merge($this->validApplicationData('0012345678'), $uploads))
            ->assertSessionHasErrors('documents.family_card');
        $this->assertDatabaseCount('applications', 0);

        $uploads = $this->validDocumentUploads();
        $uploads['documents']['family_card'] = UploadedFile::fake()->create('kk.pdf', 2049, 'application/pdf');

        $this->actingAs($student)
            ->post(route('student.application.store'), array_merge($this->validApplicationData('0012345678'), $uploads))
            ->assertSessionHasErrors('documents.family_card');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_student_cannot_submit_twice_or_edit_while_waiting_for_verification(): void
    {
        $student = User::factory()->student()->create();
        $application = $this->createApplicationFor($student);

        $this->actingAs($student)
            ->post(route('student.application.store'), array_merge($this->validApplicationData('0012345678'), $this->validDocumentUploads()))
            ->assertRedirect(route('student.application.show'))
            ->assertSessionHas('error', 'Pengajuan sudah pernah dikirim.');

        $this->assertDatabaseCount('applications', 1);

        $this->actingAs($student)
            ->put(route('student.application.update'), $this->validApplicationData($application->nisn, ['class_name' => 'XII IPS 9']))
            ->assertRedirect(route('student.application.show'))
            ->assertSessionHas('error', 'Pengajuan hanya bisa diubah saat berstatus perlu revisi.');

        $this->assertSame('XII IPA 1', $application->fresh()->class_name);
    }

    public function test_operator_revision_flow_then_student_fixes_and_resubmits(): void
    {
        $student = User::factory()->student()->create();
        $operator = User::factory()->operator()->create();
        $application = $this->createApplicationFor($student);

        $this->actingAs($operator)
            ->patch(route('operator.applications.revision', $application), ['operator_notes' => ''])
            ->assertSessionHasErrors('operator_notes');

        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);

        $this->actingAs($operator)
            ->patch(route('operator.applications.revision', $application), ['operator_notes' => 'Lengkapi SKTM dan perbaiki nama wali.'])
            ->assertRedirect(route('operator.applications.show', $application))
            ->assertSessionHas('success');

        $this->assertSame(ApplicationStatus::Revision, $application->fresh()->status);
        $this->assertSame('Lengkapi SKTM dan perbaiki nama wali.', $application->fresh()->operator_notes);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Lengkapi SKTM dan perbaiki nama wali.');

        $this->actingAs($student)
            ->put(route('student.application.update'), $this->validApplicationData($application->nisn, [
                'parent_name' => 'Ibu Sari Wulandari',
                'monthly_income' => 1_200_000,
            ]))
            ->assertRedirect(route('student.application.show'))
            ->assertSessionHas('success');

        $afterUpdate = $application->fresh();
        $this->assertSame(ApplicationStatus::Revision, $afterUpdate->status);
        $this->assertSame('Ibu Sari Wulandari', $afterUpdate->parent_name);
        $this->assertSame(1_200_000, $afterUpdate->monthly_income);
        $this->assertCount(4, $afterUpdate->documents);

        $this->actingAs($student)
            ->post(route('student.application.submit'))
            ->assertRedirect(route('student.application.show'))
            ->assertSessionHas('success');

        $this->assertSame(ApplicationStatus::Submitted, $afterUpdate->fresh()->status);
        $this->assertNotNull($afterUpdate->fresh()->submitted_at);

        $this->actingAs($student)
            ->post(route('student.application.submit'))
            ->assertSessionHasErrors('status');

        $this->assertSame(ApplicationStatus::Submitted, $afterUpdate->fresh()->status);
    }

    public function test_verification_requires_all_documents_valid_and_saves_scoring_breakdown(): void
    {
        $student = User::factory()->student()->create();
        $operator = User::factory()->operator()->create();
        $application = $this->createApplicationFor(
            $student,
            ApplicationStatus::Submitted,
            [
                'monthly_income' => 1_000_000,
                'dependents_count' => 4,
                'housing_condition' => 'owned_inadequate',
                'distance_km' => 10.0,
                'report_average' => 80.0,
            ],
        );

        $this->actingAs($operator)
            ->patch(route('operator.applications.verify', $application))
            ->assertSessionHasErrors('documents');

        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);
        $this->assertDatabaseCount('assessments', 0);

        foreach ($application->documents as $document) {
            $this->actingAs($operator)
                ->patch(route('operator.documents.validate', $document), ['status' => 'valid'])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $this->actingAs($operator)
            ->patch(route('operator.applications.verify', $application))
            ->assertRedirect(route('operator.applications.show', $application))
            ->assertSessionHas('success');

        $application = $application->fresh(['assessment', 'documents']);
        $this->assertSame(ApplicationStatus::Verified, $application->status);
        $this->assertNotNull($application->verified_at);
        $this->assertTrue($application->hasAllValidDocuments());

        $assessment = $application->assessment;
        $this->assertInstanceOf(Assessment::class, $assessment);
        $this->assertSame(84.0, $assessment->final_score);
        $this->assertSame(RecommendationCategory::Priority, $assessment->category);
        $this->assertSame(AssessorDecision::Recommended, $assessment->system_recommendation);
        $this->assertSame($operator->id, $assessment->calculated_by);
        $this->assertNotNull($assessment->calculated_at);
        $this->assertCount(5, $assessment->breakdown['criteria']);
        $this->assertSame(100, $assessment->breakdown['total_weight']);
        $this->assertEquals(84.0, $assessment->breakdown['total_contribution']);

        $this->actingAs($operator)
            ->patch(route('operator.applications.verify', $application))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseCount('assessments', 1);
    }

    public function test_document_validation_requires_note_when_invalid_and_locks_after_verification(): void
    {
        $student = User::factory()->student()->create();
        $operator = User::factory()->operator()->create();
        $application = $this->createApplicationFor($student);
        $document = $application->documents->first();

        $this->actingAs($operator)
            ->patch(route('operator.documents.validate', $document), ['status' => 'invalid'])
            ->assertSessionHasErrors('notes');

        $this->assertSame(DocumentStatus::Pending, $document->fresh()->status);

        $this->actingAs($operator)
            ->patch(route('operator.documents.validate', $document), [
                'status' => 'invalid',
                'notes' => 'Dokumen buram, mohon unggah ulang.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame(DocumentStatus::Invalid, $document->status);
        $this->assertSame('Dokumen buram, mohon unggah ulang.', $document->notes);

        $this->actingAs($operator)
            ->patch(route('operator.documents.validate', $document), ['status' => 'valid'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame(DocumentStatus::Valid, $document->fresh()->status);

        $verifiedApplication = $this->createVerifiedApplication(
            User::factory()->student()->create(),
            $operator,
        );
        $verifiedDocument = $verifiedApplication->documents->first();

        $this->actingAs($operator)
            ->patch(route('operator.documents.validate', $verifiedDocument), ['status' => 'invalid', 'notes' => 'Coba ubah.'])
            ->assertSessionHas('error', 'Dokumen hanya bisa divalidasi saat pengajuan menunggu verifikasi.');
        $this->assertSame(DocumentStatus::Valid, $verifiedDocument->fresh()->status);
    }

    public function test_operator_correction_changes_score_used_during_verification(): void
    {
        $student = User::factory()->student()->create();
        $operator = User::factory()->operator()->create();
        $application = $this->createApplicationFor($student, ApplicationStatus::Submitted, [], DocumentStatus::Valid);

        $this->actingAs($operator)
            ->patch(route('operator.applications.update', $application), $this->validApplicationData($application->nisn, [
                'monthly_income' => 1_000_000,
                'dependents_count' => 5,
                'housing_condition' => 'living_with_relatives',
                'distance_km' => 10.0,
                'report_average' => 90.0,
            ]))
            ->assertRedirect(route('operator.applications.show', $application))
            ->assertSessionHas('success');

        $this->actingAs($operator)
            ->patch(route('operator.applications.verify', $application))
            ->assertSessionHas('success');

        $application->refresh();
        $this->assertSame(ApplicationStatus::Verified, $application->status);
        $this->assertSame(100.0, $application->assessment->final_score);
        $this->assertSame(RecommendationCategory::Priority, $application->assessment->category);
    }

    public function test_assessor_ranking_orders_by_highest_score_then_earliest_submission(): void
    {
        $operator = User::factory()->operator()->create();
        $assessor = User::factory()->assessor()->create();

        $highOld = User::factory()->student()->create(['name' => 'Tinggi Lama']);
        $highNew = User::factory()->student()->create(['name' => 'Tinggi Baru']);
        $low = User::factory()->student()->create(['name' => 'Kebutuhan Rendah']);

        $highData = [
            'monthly_income' => 500_000,
            'dependents_count' => 5,
            'housing_condition' => 'living_with_relatives',
            'distance_km' => 10.0,
            'report_average' => 90.0,
        ];
        $lowData = [
            'monthly_income' => 5_000_000,
            'dependents_count' => 0,
            'housing_condition' => 'owned_adequate',
            'distance_km' => 1.0,
            'report_average' => 70.0,
        ];

        $appHighOld = $this->createVerifiedApplication($highOld, $operator, array_merge($highData, [
            'submitted_at' => now()->subDays(3),
        ]));
        $appHighNew = $this->createVerifiedApplication($highNew, $operator, array_merge($highData, [
            'submitted_at' => now()->subDay(),
        ]));
        $appLow = $this->createVerifiedApplication($low, $operator, array_merge($lowData, [
            'submitted_at' => now()->subDays(2),
        ]));

        $this->assertSame(100.0, $appHighOld->assessment->final_score);
        $this->assertSame(100.0, $appHighNew->assessment->final_score);
        $this->assertLessThan(60.0, $appLow->assessment->final_score);

        $this->actingAs($assessor)
            ->get(route('assessor.applications.index'))
            ->assertOk()
            ->assertSeeInOrder(['Tinggi Lama', 'Tinggi Baru', 'Kebutuhan Rendah']);
    }

    public function test_assessor_decision_normal_override_validation_and_finality(): void
    {
        $operator = User::factory()->operator()->create();
        $assessor = User::factory()->assessor()->create();

        $highStudent = User::factory()->student()->create();
        $lowStudent = User::factory()->student()->create();
        $overrideStudent = User::factory()->student()->create();

        $highData = [
            'monthly_income' => 1_000_000,
            'dependents_count' => 5,
            'housing_condition' => 'living_with_relatives',
            'distance_km' => 10.0,
            'report_average' => 90.0,
        ];
        $lowData = [
            'monthly_income' => 5_000_000,
            'dependents_count' => 0,
            'housing_condition' => 'owned_adequate',
            'distance_km' => 1.0,
            'report_average' => 70.0,
        ];

        $highApp = $this->createVerifiedApplication($highStudent, $operator, $highData);
        $lowApp = $this->createVerifiedApplication($lowStudent, $operator, $lowData);
        $overrideApp = $this->createVerifiedApplication($overrideStudent, $operator, $highData);

        $this->assertSame(AssessorDecision::Recommended, $highApp->assessment->system_recommendation);
        $this->assertSame(AssessorDecision::NotRecommended, $lowApp->assessment->system_recommendation);

        // Keputusan sesuai rekomendasi sistem tidak wajib alasan.
        $this->actingAs($assessor)
            ->post(route('assessor.applications.decide', $highApp), ['decision' => 'recommended'])
            ->assertRedirect(route('assessor.applications.show', $highApp))
            ->assertSessionHas('success');

        $highApp->refresh()->load('decision');
        $this->assertSame(ApplicationStatus::Recommended, $highApp->status);
        $this->assertSame(AssessorDecision::Recommended, $highApp->decision->decision);
        $this->assertFalse($highApp->decision->is_override);
        $this->assertNull($highApp->decision->override_reason);
        $this->assertSame($assessor->id, $highApp->decision->assessor_id);
        $this->assertNotNull($highApp->decision->decided_at);

        // Keputusan kedua ditolak.
        $this->actingAs($assessor)
            ->post(route('assessor.applications.decide', $highApp), [
                'decision' => 'not_recommended',
                'override_reason' => 'Alasan cukup panjang untuk mencoba mengubah.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('assessor_decisions', 1);
        $this->assertSame(ApplicationStatus::Recommended, $highApp->fresh()->status);

        // Keputusan tidak direkomendasikan sesuai sistem.
        $this->actingAs($assessor)
            ->post(route('assessor.applications.decide', $lowApp), ['decision' => 'not_recommended'])
            ->assertSessionHas('success');

        $lowApp->refresh()->load('decision');
        $this->assertSame(ApplicationStatus::NotRecommended, $lowApp->status);
        $this->assertFalse($lowApp->decision->is_override);

        // Override wajib alasan minimal 10 karakter.
        $originalScore = $overrideApp->assessment->final_score;

        $this->actingAs($assessor)
            ->post(route('assessor.applications.decide', $overrideApp), [
                'decision' => 'not_recommended',
                'override_reason' => 'pendek',
            ])
            ->assertSessionHasErrors('override_reason');

        $this->assertSame(ApplicationStatus::Verified, $overrideApp->fresh()->status);
        $this->assertDatabaseMissing('assessor_decisions', ['application_id' => $overrideApp->id]);

        $reason = 'Verifikasi lapangan menemukan data penghasilan tidak sesuai dengan dokumen pendukung.';
        $this->actingAs($assessor)
            ->post(route('assessor.applications.decide', $overrideApp), [
                'decision' => 'not_recommended',
                'override_reason' => $reason,
            ])
            ->assertRedirect(route('assessor.applications.show', $overrideApp))
            ->assertSessionHas('success');

        $overrideApp->refresh()->load(['decision', 'assessment']);
        $this->assertSame(ApplicationStatus::NotRecommended, $overrideApp->status);
        $this->assertTrue($overrideApp->decision->is_override);
        $this->assertSame($reason, $overrideApp->decision->override_reason);
        $this->assertSame($originalScore, $overrideApp->assessment->final_score);
    }

    public function test_assessor_cannot_open_unverified_application(): void
    {
        $assessor = User::factory()->assessor()->create();
        $student = User::factory()->student()->create();
        $application = $this->createApplicationFor($student, ApplicationStatus::Submitted);

        $this->actingAs($assessor)
            ->get(route('assessor.applications.show', $application))
            ->assertForbidden();
    }
}
