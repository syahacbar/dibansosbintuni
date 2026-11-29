<?php

namespace App\Enums;

enum StudentDocumentType: string
{
    case Krs = 'krs';
    case PdDikti = 'pd_dikti';
    case PaktaIntegritas = 'pakta_integritas';
    case Ktp = 'ktp';
    case Kk = 'kk';
    case Ktm = 'ktm';
    case SuratAktif = 'surat_aktif';
    case Khs = 'khs';
    case BukuRekening = 'buku_rekening';

    public function label(): string
    {
        return match ($this) {
            self::Krs => 'Kartu Rencana Studi (KRS)',
            self::PdDikti => 'Status PD Dikti (Capture/Screenshot)',
            self::PaktaIntegritas => 'Pakta Integritas (materai 10.000)',
            self::Ktp => 'Kartu Tanda Penduduk (KTP)',
            self::Kk => 'KK',
            self::Ktm => 'KTM',
            self::SuratAktif => 'Surat Keterangan Aktif Kuliah',
            self::Khs => 'Kartu Hasil Studi (KHS)',
            self::BukuRekening => 'Foto Copy Buku Rekening',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function required(): array
    {
        return [self::Khs, self::Krs, self::Ktp, self::PdDikti, self::BukuRekening, self::PaktaIntegritas, self::SuratAktif];
    }

    public static function options(): array
    {
        return collect(self::required())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::required(), 'value');
    }
}
