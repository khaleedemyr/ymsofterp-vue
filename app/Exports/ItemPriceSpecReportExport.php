<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ItemPriceSpecReportExport implements FromArray, WithStyles, WithColumnWidths, WithTitle
{
    /** @var array<int, array{row:int,type:string}> */
    protected array $styleRows = [];

    protected int $headerRow = 1;

    protected int $lastRow = 1;

    public function __construct(
        protected array $groups,
        protected array $summary = [],
        protected array $filters = [],
    ) {}

    public function title(): string
    {
        return 'Harga Item';
    }

    public function array(): array
    {
        $out = [
            ['Report Harga Item per Spesifikasi & Merk'],
        ];
        foreach ($this->filters as $label => $value) {
            $out[] = [$label, $value];
        }
        $out[] = ['Total baris', $this->summary['total_rows'] ?? 0];
        $out[] = ['Generated', now()->format('Y-m-d H:i:s')];
        $out[] = [];

        $out[] = ['Nama Item', 'Spesifikasi', 'Merk', 'Supplier', 'Harga Sebelum', 'Harga Terakhir'];
        $this->headerRow = count($out);

        foreach ($this->groups as $group) {
            $out[] = ['CATEGORY: ' . $group['name'] . ' (' . $group['count'] . ')'];
            $this->styleRows[] = ['row' => count($out), 'type' => 'category'];

            foreach ($group['sub_categories'] as $sub) {
                $out[] = ['    Sub Category: ' . $sub['name'] . ' (' . $sub['count'] . ')'];
                $this->styleRows[] = ['row' => count($out), 'type' => 'sub'];

                foreach ($sub['items'] as $item) {
                    $name = $item['item_name'] . ($item['unit_name'] ? ' (' . $item['unit_name'] . ')' : '');
                    $out[] = [
                        $name,
                        $item['specification'] ?? '',
                        $item['brand'] ?? '',
                        $item['supplier_name'] ?? '',
                        $item['previous_price'] !== null ? (float) $item['previous_price'] : '',
                        (float) $item['last_price'],
                    ];
                }
            }
        }

        $this->lastRow = count($out);

        return $out;
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->getStyle("A{$this->headerRow}:F{$this->headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
        ]);

        foreach ($this->styleRows as $s) {
            $range = "A{$s['row']}:F{$s['row']}";
            if ($s['type'] === 'category') {
                $sheet->getStyle($range)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '1E3A8A']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
                ]);
            } else {
                $sheet->getStyle($range)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '374151']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
                ]);
            }
        }

        if ($this->lastRow > $this->headerRow) {
            $first = $this->headerRow + 1;
            $sheet->getStyle("E{$first}:F{$this->lastRow}")
                ->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            $sheet->getStyle("B{$first}:B{$this->lastRow}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:F{$this->lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        }

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 42,
            'B' => 36,
            'C' => 22,
            'D' => 28,
            'E' => 18,
            'F' => 18,
        ];
    }
}
