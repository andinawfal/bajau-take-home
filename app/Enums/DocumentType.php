<?php

namespace App\Enums;

enum DocumentType: string
{
    case FamilyCard = 'family_card';
    case Sktm = 'sktm';
    case IncomeProof = 'income_proof';
    case ReportCard = 'report_card';

    public function label(): string
    {
        return match ($this) {
            self::FamilyCard => 'Kartu Keluarga (KK)',
            self::Sktm => 'SKTM',
            self::IncomeProof => 'Bukti Penghasilan',
            self::ReportCard => 'Rapor Semester Terakhir',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::FamilyCard => 'Salinan kartu keluarga yang masih berlaku.',
            self::Sktm => 'Surat Keterangan Tidak Mampu dari kelurahan/desa.',
            self::IncomeProof => 'Slip gaji, surat keterangan penghasilan, atau bukti pendukung lain.',
            self::ReportCard => 'Halaman nilai rapor semester terakhir.',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
