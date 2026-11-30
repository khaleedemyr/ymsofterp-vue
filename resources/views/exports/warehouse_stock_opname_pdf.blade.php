<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Warehouse Stock Opname {{ $stockOpname->opname_number }}</title>
    <style>
        @page { margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8pt; color: #1f2937; }
        .header { text-align: center; border-bottom: 2px solid #2563eb; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; color: #2563eb; font-size: 14pt; }
        .header .sub { margin-top: 4px; color: #6b7280; font-size: 9pt; }
        .meta { width: 100%; margin-bottom: 10px; border-collapse: collapse; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta .label { width: 22%; color: #6b7280; font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th {
            background: #2563eb; color: #fff; font-size: 7pt; padding: 4px 3px;
            text-align: left; border: 1px solid #1d4ed8;
        }
        table.items td {
            border: 1px solid #e5e7eb; padding: 3px; font-size: 7pt; vertical-align: top;
        }
        table.items tr:nth-child(even) { background: #f8fafc; }
        .right { text-align: right; }
        .footer { margin-top: 10px; color: #6b7280; font-size: 7pt; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Warehouse Stock Opname</h1>
        <div class="sub">{{ $stockOpname->opname_number }}</div>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Warehouse</td>
            <td>: {{ $stockOpname->warehouse->name ?? '-' }}</td>
            <td class="label">Status</td>
            <td>: {{ $stockOpname->status }}</td>
        </tr>
        <tr>
            <td class="label">Division</td>
            <td>: {{ $stockOpname->warehouseDivision->name ?? '-' }}</td>
            <td class="label">Tanggal Opname</td>
            <td>: {{ $stockOpname->opname_date ? $stockOpname->opname_date->format('d/m/Y') : '-' }}</td>
        </tr>
        <tr>
            <td class="label">Created By</td>
            <td>: {{ $stockOpname->creator->nama_lengkap ?? '-' }}</td>
            <td class="label">Jumlah Item</td>
            <td>: {{ $items->count() }}</td>
        </tr>
        @if(!empty($stockOpname->notes))
        <tr>
            <td class="label">Catatan</td>
            <td colspan="3">: {{ $stockOpname->notes }}</td>
        </tr>
        @endif
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:18%">Item</th>
                <th style="width:12%">Qty System</th>
                <th style="width:12%">Qty Physical</th>
                <th style="width:12%">Selisih</th>
                <th style="width:10%" class="right">MAC</th>
                <th style="width:12%" class="right">Value Adj</th>
                <th style="width:12%">Alasan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $i => $row)
                @php
                    $item = $row->inventoryItem->item ?? null;
                    $uS = $item->smallUnit->name ?? '';
                    $uM = $item->mediumUnit->name ?? '';
                    $uL = $item->largeUnit->name ?? '';
                    $fmt = function ($qty, $unit) {
                        return number_format((float) ($qty ?? 0), 2, ',', '.') . ($unit ? ' '.$unit : '');
                    };
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->name ?? '-' }}</td>
                    <td>
                        S: {{ $fmt($row->qty_system_small, $uS) }}<br>
                        M: {{ $fmt($row->qty_system_medium, $uM) }}<br>
                        L: {{ $fmt($row->qty_system_large, $uL) }}
                    </td>
                    <td>
                        S: {{ $fmt($row->qty_physical_small, $uS) }}<br>
                        M: {{ $fmt($row->qty_physical_medium, $uM) }}<br>
                        L: {{ $fmt($row->qty_physical_large, $uL) }}
                    </td>
                    <td>
                        S: {{ number_format((float) ($row->qty_diff_small ?? 0), 2, ',', '.') }}<br>
                        M: {{ number_format((float) ($row->qty_diff_medium ?? 0), 2, ',', '.') }}<br>
                        L: {{ number_format((float) ($row->qty_diff_large ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="right">{{ number_format((float) ($row->mac_before ?? 0), 2, ',', '.') }}</td>
                    <td class="right">{{ number_format((float) ($row->value_adjustment ?? 0), 2, ',', '.') }}</td>
                    <td>{{ $row->reason ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dicetak: {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
