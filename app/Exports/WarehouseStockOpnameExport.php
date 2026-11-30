<?php

namespace App\Exports;

use App\Models\WarehouseStockOpname;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WarehouseStockOpnameExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths
{
    protected WarehouseStockOpname $stockOpname;

    protected int $rowNo = 0;

    public function __construct(WarehouseStockOpname $stockOpname)
    {
        $this->stockOpname = $stockOpname;
    }

    public function collection()
    {
        return $this->stockOpname->items
            ->sortBy(fn ($item) => $item->inventoryItem?->item?->name ?? '')
            ->values();
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Item',
            'Qty System (S)',
            'Qty System (M)',
            'Qty System (L)',
            'Qty Physical (S)',
            'Qty Physical (M)',
            'Qty Physical (L)',
            'Selisih (S)',
            'Selisih (M)',
            'Selisih (L)',
            'MAC',
            'Value Adjustment',
            'Alasan',
        ];
    }

    public function map($row): array
    {
        $item = $row->inventoryItem?->item ?? null;
        $name = $item?->name ?? '-';
        $uS = $item?->smallUnit?->name ?? '';
        $uM = $item?->mediumUnit?->name ?? '';
        $uL = $item?->largeUnit?->name ?? '';

        $fmt = static function ($qty, $unit) {
            $n = $qty !== null ? (float) $qty : 0;

            return $n.($unit ? " {$unit}" : '');
        };

        $this->rowNo++;

        return [
            $this->rowNo,
            $name,
            $fmt($row->qty_system_small, $uS),
            $fmt($row->qty_system_medium, $uM),
            $fmt($row->qty_system_large, $uL),
            $fmt($row->qty_physical_small, $uS),
            $fmt($row->qty_physical_medium, $uM),
            $fmt($row->qty_physical_large, $uL),
            $row->qty_diff_small !== null ? (float) $row->qty_diff_small : 0,
            $row->qty_diff_medium !== null ? (float) $row->qty_diff_medium : 0,
            $row->qty_diff_large !== null ? (float) $row->qty_diff_large : 0,
            $row->mac_before !== null ? (float) $row->mac_before : 0,
            $row->value_adjustment !== null ? (float) $row->value_adjustment : 0,
            $row->reason ?? '',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:N1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0070C0'],
            ],
        ]);
        $highest = $sheet->getHighestRow();
        if ($highest >= 1) {
            $sheet->getStyle('A1:N'.$highest)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6, 'B' => 32, 'C' => 14, 'D' => 14, 'E' => 14,
            'F' => 14, 'G' => 14, 'H' => 14, 'I' => 12, 'J' => 12,
            'K' => 12, 'L' => 12, 'M' => 16, 'N' => 24,
        ];
    }
}
