<?php

namespace App\Services;

use App\Models\Application;

class ApplicationReportService
{
    public function filename(): string
    {
        return 'rekap-pengajuan-'.now()->format('Y-m-d').'.csv';
    }

    public function csv(): string
    {
        $applications = Application::query()
            ->with(['user', 'assessment', 'decision'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $handle = fopen('php://temp', 'w+');

        if ($handle === false) {
            throw new \RuntimeException('Tidak bisa membuat berkas CSV.');
        }

        fputcsv($handle, [
            'NISN',
            'Nama',
            'Kelas',
            'Penghasilan',
            'Tanggungan',
            'Kondisi Rumah',
            'Jarak (km)',
            'Rata-rata Rapor',
            'Skor Akhir',
            'Kategori',
            'Rekomendasi Sistem',
            'Keputusan Asesor',
            'Override',
            'Alasan Override',
            'Tanggal Kirim',
            'Tanggal Diputuskan',
        ], ',', '"', '');

        foreach ($applications as $application) {
            $assessment = $application->assessment;
            $decision = $application->decision;

            $row = [
                $application->nisn,
                $application->user?->name ?? '',
                $application->class_name,
                (string) $application->monthly_income,
                (string) $application->dependents_count,
                $application->housing_condition?->label() ?? '',
                number_format((float) $application->distance_km, 2, '.', ''),
                number_format((float) $application->report_average, 2, '.', ''),
                $assessment ? number_format((float) $assessment->final_score, 2, '.', '') : '',
                $assessment?->category?->label() ?? '',
                $assessment?->system_recommendation?->recommendationLabel() ?? '',
                $decision?->decision?->label() ?? '',
                $decision ? ($decision->is_override ? 'Ya' : 'Tidak') : '',
                $decision?->override_reason ?? '',
                $application->submitted_at?->format('Y-m-d H:i') ?? '',
                $decision?->decided_at?->format('Y-m-d H:i') ?? '',
            ];

            fputcsv($handle, array_map($this->sanitizeCell(...), $row), ',', '"', '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".($csv === false ? '' : $csv);
    }

    private function sanitizeCell(mixed $value): string
    {
        $cell = $value === null ? '' : (string) $value;

        if ($cell !== '' && in_array($cell[0], ['=', '+', '-', '@'], true)) {
            return "'".$cell;
        }

        return $cell;
    }
}
