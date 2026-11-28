<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EducationImportTemplate implements FromArray, ShouldAutoSize, WithColumnFormatting, WithCustomCsvSettings, WithHeadings, WithStyles
{
    public function __construct(private readonly array $headers) {}

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return $this->headers;
    }

    public function columnFormats(): array
    {
        $formats = [];
        foreach ($this->headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $formats["{$column}:{$column}"] = NumberFormat::FORMAT_TEXT;
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->getRowDimension(1)->setRowHeight(26);

        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '047857']]]];
    }

    public function getCsvSettings(): array
    {
        return ['use_bom' => true, 'delimiter' => ',', 'line_ending' => "\r\n"];
    }
}
