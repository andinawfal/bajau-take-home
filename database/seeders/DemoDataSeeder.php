<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\AssessorDecision as AssessorDecisionEnum;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\HousingCondition;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\AssessorDecision;
use App\Models\Document;
use App\Models\ScoringCriterion;
use App\Models\User;
use App\Services\ScoringService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    private const CLASSES = ['X IPA 1', 'X IPA 2', 'XI IPA 1', 'XI IPS 1', 'XII IPA 1', 'XII IPS 1'];

    private const STREETS = ['Melati', 'Kenanga', 'Mawar', 'Anggrek', 'Cempaka', 'Flamboyan', 'Tanjung', 'Diponegoro', 'Sudirman', 'Pemuda'];

    private const CITIES = ['Bandung', 'Cimahi', 'Sumedang', 'Garut', 'Bogor', 'Subang'];

    private const OCCUPATIONS = ['Petani', 'Buruh harian', 'Pedagang kecil', 'Karyawan swasta', 'Ojek online', 'Ibu rumah tangga', 'Nelayan', 'Penjahit', 'Satpam', 'Tukang bangunan'];

    private int $sequence = 0;

    public function run(): void
    {
        Storage::disk('local')->deleteDirectory('documents');

        $operator = User::query()->create([
            'name' => 'Sari Wulandari',
            'email' => 'operator@demo.test',
            'password' => 'password',
            'role' => UserRole::Operator,
            'email_verified_at' => now(),
        ]);

        $assessor = User::query()->create([
            'name' => 'Hendra Saputra',
            'email' => 'assessor@demo.test',
            'password' => 'password',
            'role' => UserRole::Assessor,
            'email_verified_at' => now(),
        ]);

        User::query()->create([
            'name' => 'Alya Putri',
            'email' => 'student@demo.test',
            'password' => 'password',
            'role' => UserRole::Student,
            'email_verified_at' => now(),
        ]);

        $revisionStudent = User::query()->create([
            'name' => 'Bima Prakoso',
            'email' => 'student.revision@demo.test',
            'password' => 'password',
            'role' => UserRole::Student,
            'email_verified_at' => now(),
        ]);

        $criteria = ScoringCriterion::query()->active()->orderBy('id')->get();
        $scoring = app(ScoringService::class);

        // 15 pengajuan baru yang menunggu verifikasi operator.
        for ($i = 0; $i < 15; $i++) {
            $nisn = $this->nextNisn();
            $student = $this->createStudentUser($nisn);
            $this->createApplication($student, ApplicationStatus::Submitted, $scoring, $criteria, $operator, $assessor, null, $i % 4, $nisn);
        }

        // 7 pengajuan revisi tambahan.
        for ($i = 0; $i < 7; $i++) {
            $nisn = $this->nextNisn();
            $student = $this->createStudentUser($nisn);
            $this->createApplication($student, ApplicationStatus::Revision, $scoring, $criteria, $operator, $assessor, null, null, $nisn);
        }

        // Akun revisi khusus demo: 1 pengajuan revisi.
        $this->createApplication($revisionStudent, ApplicationStatus::Revision, $scoring, $criteria, $operator, $assessor, null, null, '0099999999');

        // 22 pengajuan terverifikasi: 7 prioritas, 8 dipertimbangkan, 7 belum layak.
        $verifiedCategories = array_merge(
            array_fill(0, 7, 'priority'),
            array_fill(0, 8, 'considered'),
            array_fill(0, 7, 'not_eligible'),
        );

        foreach ($verifiedCategories as $targetCategory) {
            $nisn = $this->nextNisn();
            $student = $this->createStudentUser($nisn);
            $data = $this->generateForTarget($scoring, $criteria, 'category', $targetCategory);
            $this->createApplication($student, ApplicationStatus::Verified, $scoring, $criteria, $operator, $assessor, $data, null, $nisn);
        }

        // 9 pengajuan direkomendasikan: 1 di antaranya override dari rekomendasi sistem.
        for ($i = 0; $i < 9; $i++) {
            $nisn = $this->nextNisn();
            $student = $this->createStudentUser($nisn);
            $target = $i === 8 ? 'not_recommended' : 'recommended';
            $data = $this->generateForTarget($scoring, $criteria, 'recommendation', $target);
            $this->createApplication($student, ApplicationStatus::Recommended, $scoring, $criteria, $operator, $assessor, $data, null, $nisn);
        }

        // 6 pengajuan tidak direkomendasikan: 1 di antaranya override dari rekomendasi sistem.
        for ($i = 0; $i < 6; $i++) {
            $nisn = $this->nextNisn();
            $student = $this->createStudentUser($nisn);
            $target = $i === 5 ? 'recommended' : 'not_recommended';
            $data = $this->generateForTarget($scoring, $criteria, 'recommendation', $target);
            $this->createApplication($student, ApplicationStatus::NotRecommended, $scoring, $criteria, $operator, $assessor, $data, null, $nisn);
        }
    }

    private function nextNisn(): string
    {
        $this->sequence++;

        return '00'.str_pad((string) (10000000 + $this->sequence), 8, '0', STR_PAD_LEFT);
    }

    private function createStudentUser(string $nisn): User
    {
        return User::query()->create([
            'name' => fake()->name(),
            'email' => "siswa.{$nisn}@demo.test",
            'password' => 'password',
            'role' => UserRole::Student,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @param  Collection<int, ScoringCriterion>  $criteria
     * @param  array<string, mixed>|null  $scoringDataOverride
     */
    private function createApplication(
        User $student,
        ApplicationStatus $status,
        ScoringService $scoring,
        Collection $criteria,
        User $operator,
        User $assessor,
        ?array $scoringDataOverride = null,
        ?int $documentMode = null,
        ?string $nisnOverride = null,
    ): Application {
        $this->sequence++;
        $nisn = $nisnOverride ?? $this->nextNisn();
        $isDemoRevision = $nisnOverride === '0099999999';
        $scoringData = $scoringDataOverride ?? $this->generateForTarget($scoring, $criteria, 'profile', 'mixed');

        $daysAgo = match ($status) {
            ApplicationStatus::Submitted => 1 + ($this->sequence % 4),
            ApplicationStatus::Revision => 2 + ($this->sequence % 5),
            default => 6 + ($this->sequence % 18),
        };

        $submittedAt = now()
            ->subDays($daysAgo)
            ->subHours(1 + ($this->sequence % 7))
            ->subMinutes($this->sequence);

        $verifiedAt = in_array($status, [ApplicationStatus::Verified, ApplicationStatus::Recommended, ApplicationStatus::NotRecommended], true)
            ? $submittedAt->copy()->addDay()
            : null;

        $application = Application::query()->create(array_merge($this->personalData($student, $nisn), $scoringData, [
            'status' => $status,
            'operator_notes' => match (true) {
                $status !== ApplicationStatus::Revision => null,
                $isDemoRevision => 'SKTM belum terbaca jelas. Unggah ulang salinan yang lebih terang, lalu kirim ulang pengajuan.',
                default => 'Periksa kembali data dan dokumen yang ditandai. Setelah diperbaiki, kirim ulang pengajuan.',
            },
            'submitted_at' => $submittedAt,
            'verified_at' => $verifiedAt,
        ]));

        $this->createDocuments($application, $nisn, $status, $documentMode, $isDemoRevision);

        if ($verifiedAt !== null) {
            $result = $scoring->calculate($application->scoringData(), $criteria);

            Assessment::query()->create([
                'application_id' => $application->id,
                'final_score' => $result['final_score'],
                'category' => $result['category'],
                'system_recommendation' => $result['system_recommendation'],
                'breakdown' => $result['breakdown'],
                'calculated_by' => $operator->id,
                'calculated_at' => $verifiedAt,
            ]);

            if (in_array($status, [ApplicationStatus::Recommended, ApplicationStatus::NotRecommended], true)) {
                $decision = $status === ApplicationStatus::Recommended
                    ? AssessorDecisionEnum::Recommended
                    : AssessorDecisionEnum::NotRecommended;
                $systemDecision = AssessorDecisionEnum::from($result['system_recommendation']);
                $isOverride = $decision !== $systemDecision;

                $overrideReason = null;
                if ($isOverride) {
                    $overrideReason = $decision === AssessorDecisionEnum::Recommended
                        ? 'Hasil wawancara wali dan kondisi rumah menunjukkan kebutuhan mendesak yang belum tercermin dari data awal.'
                        : 'Verifikasi lapangan menemukan data penghasilan tidak sesuai dengan dokumen pendukung.';
                }

                AssessorDecision::query()->create([
                    'application_id' => $application->id,
                    'assessor_id' => $assessor->id,
                    'decision' => $decision,
                    'is_override' => $isOverride,
                    'override_reason' => $overrideReason,
                    'decided_at' => $verifiedAt->copy()->addHours(6),
                ]);
            }
        }

        return $application;
    }

    /**
     * @param  array<string, mixed>  $scoringData
     * @return array<string, mixed>
     */
    private function personalData(User $student, string $nisn): array
    {
        $birthDate = now()->subYears(mt_rand(15, 18))->subDays(mt_rand(1, 300))->format('Y-m-d');

        return [
            'user_id' => $student->id,
            'nisn' => $nisn,
            'class_name' => self::CLASSES[array_rand(self::CLASSES)],
            'date_of_birth' => $birthDate,
            'address' => 'Jl. '.self::STREETS[array_rand(self::STREETS)].' No. '.mt_rand(1, 120).', RT '.mt_rand(1, 9).'/RW '.mt_rand(1, 9).', '.self::CITIES[array_rand(self::CITIES)],
            'phone_number' => '08'.str_pad((string) mt_rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT),
            'parent_name' => fake()->name(),
            'parent_occupation' => self::OCCUPATIONS[array_rand(self::OCCUPATIONS)],
        ];
    }

    private function createDocuments(
        Application $application,
        string $nisn,
        ApplicationStatus $status,
        ?int $documentMode,
        bool $isDemoRevision,
    ): void {
        $types = DocumentType::cases();

        foreach ($types as $index => $type) {
            $documentStatus = DocumentStatus::Pending;
            $notes = null;

            if (in_array($status, [ApplicationStatus::Verified, ApplicationStatus::Recommended, ApplicationStatus::NotRecommended], true)) {
                $documentStatus = DocumentStatus::Valid;
            } elseif ($status === ApplicationStatus::Revision) {
                $documentStatus = DocumentStatus::Valid;
                $invalidIndex = $isDemoRevision ? 1 : (($this->sequence + 1) % count($types));
                if ($index === $invalidIndex) {
                    $documentStatus = DocumentStatus::Invalid;
                    $notes = $isDemoRevision
                        ? 'SKTM belum terbaca jelas. Unggah ulang salinan yang lebih terang.'
                        : 'Berkas kurang jelas. Mohon unggah ulang dokumen yang terbaca.';
                }
            } elseif ($status === ApplicationStatus::Submitted) {
                $mode = $documentMode ?? ($this->sequence % 4);
                if ($mode === 1 && $index < 2) {
                    $documentStatus = DocumentStatus::Valid;
                } elseif ($mode === 2 && $index < 3) {
                    $documentStatus = DocumentStatus::Valid;
                } elseif ($mode === 2 && $index === 3) {
                    $documentStatus = DocumentStatus::Invalid;
                    $notes = 'Dokumen tidak terbaca. Periksa kembali berkas yang diunggah.';
                } elseif ($mode === 3 && $index === 0) {
                    $documentStatus = DocumentStatus::Valid;
                }
            }

            $path = "documents/{$application->id}/{$type->value}.pdf";
            $pdf = $this->dummyPdf("SiBantu dummy document: {$type->value} - NISN {$nisn}");
            Storage::disk('local')->put($path, $pdf);

            Document::query()->create([
                'application_id' => $application->id,
                'type' => $type,
                'original_name' => "dummy-{$type->value}-{$nisn}.pdf",
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size' => strlen($pdf),
                'status' => $documentStatus,
                'notes' => $notes,
            ]);
        }
    }

    /**
     * @param  Collection<int, ScoringCriterion>  $criteria
     * @return array<string, mixed>
     */
    private function generateForTarget(
        ScoringService $scoring,
        Collection $criteria,
        string $targetType,
        string $target,
    ): array {
        $profile = match ($targetType) {
            'category' => match ($target) {
                'priority' => 'high',
                'not_eligible' => 'low',
                default => 'mixed',
            },
            'recommendation' => $target === 'recommended' ? 'high' : 'low',
            default => 'mixed',
        };

        if ($targetType === 'profile') {
            return $this->makeScoringData($profile);
        }

        for ($attempt = 0; $attempt < 300; $attempt++) {
            $data = $this->makeScoringData($profile);
            $result = $scoring->calculate($data, $criteria);
            $actual = $targetType === 'category' ? $result['category'] : $result['system_recommendation'];

            if ($actual === $target) {
                return $data;
            }
        }

        throw new RuntimeException("Gagal menghasilkan data sintetis untuk target {$targetType}: {$target}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function makeScoringData(string $profile): array
    {
        $highIncome = [500000, 750000, 900000, 1000000, 1200000, 1400000, 1500000, 1600000];
        $lowIncome = [2500000, 2800000, 3000000, 3200000, 3500000, 4500000, 6000000];
        $allIncome = array_merge($highIncome, $lowIncome, [1800000, 2000000, 2200000, 2400000, 2700000]);

        $highDependents = [3, 4, 5, 5, 6];
        $lowDependents = [0, 1, 1, 2];
        $allDependents = [0, 1, 2, 3, 4, 5, 6];

        $highHousing = [
            HousingCondition::LivingWithRelatives->value,
            HousingCondition::Rented->value,
            HousingCondition::OwnedInadequate->value,
        ];
        $lowHousing = [
            HousingCondition::OwnedAdequate->value,
            HousingCondition::OwnedInadequate->value,
        ];

        $highDistance = [5.0, 6.5, 8.0, 10.0, 12.5, 15.0];
        $lowDistance = [0.7, 1.2, 1.9, 2.5, 3.5, 4.9];
        $allDistance = array_merge($highDistance, $lowDistance);

        $highReport = [78.0, 80.0, 83.5, 85.0, 88.0, 90.0, 92.5, 95.0];
        $lowReport = [68.0, 70.0, 72.0, 73.5, 75.0, 78.0, 80.0];
        $allReport = array_merge($highReport, $lowReport, [81.5, 84.0, 87.0]);

        return match ($profile) {
            'high' => [
                'monthly_income' => $highIncome[array_rand($highIncome)],
                'dependents_count' => $highDependents[array_rand($highDependents)],
                'housing_condition' => $highHousing[array_rand($highHousing)],
                'distance_km' => $highDistance[array_rand($highDistance)],
                'report_average' => $highReport[array_rand($highReport)],
            ],
            'low' => [
                'monthly_income' => $lowIncome[array_rand($lowIncome)],
                'dependents_count' => $lowDependents[array_rand($lowDependents)],
                'housing_condition' => $lowHousing[array_rand($lowHousing)],
                'distance_km' => $lowDistance[array_rand($lowDistance)],
                'report_average' => $lowReport[array_rand($lowReport)],
            ],
            default => [
                'monthly_income' => $allIncome[array_rand($allIncome)],
                'dependents_count' => $allDependents[array_rand($allDependents)],
                'housing_condition' => HousingCondition::cases()[array_rand(HousingCondition::cases())]->value,
                'distance_km' => $allDistance[array_rand($allDistance)],
                'report_average' => $allReport[array_rand($allReport)],
            ],
        };
    }

    private function dummyPdf(string $title): string
    {
        $escapedTitle = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $title);
        $stream = "BT /F1 14 Tf 50 780 Td (SiBantu - Dokumen Dummy) Tj 0 -24 Td ({$escapedTitle}) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[$index + 1] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        for ($index = 1; $index <= count($objects); $index++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$index]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefPosition}\n%%EOF";

        return $pdf;
    }
}
