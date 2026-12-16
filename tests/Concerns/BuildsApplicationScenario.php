<?php

namespace Tests\Concerns;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\Document;
use App\Models\User;
use App\Services\ApplicationWorkflowService;
use Database\Seeders\ScoringCriterionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

trait BuildsApplicationScenario
{
    protected function seedScoringCriteria(): void
    {
        $this->seed(ScoringCriterionSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function validApplicationData(string $nisn = '0012345678', array $overrides = []): array
    {
        return array_merge([
            'nisn' => $nisn,
            'class_name' => 'XII IPA 1',
            'date_of_birth' => '2008-05-15',
            'address' => 'Jl. Melati No. 10, RT 02/RW 03, Bandung',
            'phone_number' => '081234567890',
            'parent_name' => 'Budi Santoso',
            'parent_occupation' => 'Buruh harian',
            'monthly_income' => 1_500_000,
            'dependents_count' => 3,
            'housing_condition' => 'owned_inadequate',
            'distance_km' => 5.5,
            'report_average' => 84.0,
        ], $overrides);
    }

    /**
     * @return array<string, array<string, UploadedFile>>
     */
    protected function validDocumentUploads(): array
    {
        $documents = [];

        foreach (DocumentType::cases() as $type) {
            $documents[$type->value] = UploadedFile::fake()->create($type->value.'.pdf', 100, 'application/pdf');
        }

        return ['documents' => $documents];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  array<string, DocumentStatus>  $documentStatusOverrides
     */
    protected function createApplicationFor(
        User $student,
        ApplicationStatus $status = ApplicationStatus::Submitted,
        array $overrides = [],
        DocumentStatus $documentStatus = DocumentStatus::Pending,
        array $documentStatusOverrides = [],
    ): Application {
        $nisn = $overrides['nisn'] ?? str_pad((string) $student->id, 10, '0', STR_PAD_LEFT);

        $application = Application::query()->create(array_merge(
            $this->validApplicationData($nisn, $overrides),
            [
                'user_id' => $student->id,
                'status' => $status,
                'submitted_at' => $overrides['submitted_at'] ?? now(),
                'verified_at' => in_array($status, [
                    ApplicationStatus::Verified,
                    ApplicationStatus::Recommended,
                    ApplicationStatus::NotRecommended,
                ], true) ? now() : null,
            ],
        ));

        foreach (DocumentType::cases() as $type) {
            $path = "documents/{$application->id}/{$type->value}.pdf";
            Storage::disk('local')->put($path, 'dummy document content');

            Document::query()->create([
                'application_id' => $application->id,
                'type' => $type,
                'original_name' => "{$type->value}.pdf",
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size' => 22,
                'status' => $documentStatusOverrides[$type->value] ?? $documentStatus,
                'notes' => null,
            ]);
        }

        return $application->load(['documents', 'user']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createVerifiedApplication(User $student, User $operator, array $overrides = []): Application
    {
        $application = $this->createApplicationFor(
            $student,
            ApplicationStatus::Submitted,
            $overrides,
            DocumentStatus::Valid,
        );

        app(ApplicationWorkflowService::class)->verify($application, $operator);

        return $application->fresh(['documents', 'user', 'assessment', 'decision']);
    }
}
