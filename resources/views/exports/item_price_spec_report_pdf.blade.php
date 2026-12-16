<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Report Harga Item per Spesifikasi & Merk</title>
    <style>
        @page { margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8.5pt; color: #1f2937; }
        h1 { margin: 0 0 4px 0; font-size: 14pt; color: #1d4ed8; }
        .meta { margin-bottom: 8px; color: #6b7280; font-size: 8pt; }
        .meta span { margin-right: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #2563eb; color: #fff; padding: 5px 4px; text-align: left; border: 1px solid #1d4ed8; font-size: 8pt; }
        td { border: 1px solid #e5e7eb; padding: 4px; vertical-align: top; font-size: 8pt; }
        .right { text-align: right; }
        .cat td { background: #dbeafe; color: #1e3a8a; font-weight: bold; font-size: 9pt; }
        .sub td { background: #f3f4f6; color: #374151; font-weight: bold; padding-left: 14px; }
        .muted { color: #9ca3af; font-size: 7pt; }
        .footer { margin-top: 8px; text-align: right; color: #9ca3af; font-size: 7.5pt; }
    </style>
</head>
<body>
    <h1>Report Harga Item per Spesifikasi &amp; Merk</h1>
    <div class="meta">
        @foreach ($filters as $label => $value)
            <span><strong>{{ $label }}:</strong> {{ $value }}</span>
        @endforeach
        <span><strong>Total baris:</strong> {{ $summary['total_rows'] ?? 0 }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 26%;">Nama Item</th>
                <th style="width: 22%;">Spesifikasi</th>
                <th style="width: 14%;">Merk</th>
                <th style="width: 16%;">Supplier</th>
                <th style="width: 11%;" class="right">Harga Sebelum</th>
                <th style="width: 11%;" class="right">Harga Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($groups as $group)
                <tr class="cat"><td colspan="6">{{ $group['name'] }} ({{ $group['count'] }})</td></tr>
                @foreach ($group['sub_categories'] as $sub)
                    <tr class="sub"><td colspan="6">{{ $sub['name'] }} ({{ $sub['count'] }})</td></tr>
                    @foreach ($sub['items'] as $item)
                        <tr>
                            <td>
                                {{ $item['item_name'] }}
                                @if (!empty($item['unit_name']))
                                    <span class="muted">({{ $item['unit_name'] }})</span>
                                @endif
                            </td>
                            <td>{{ $item['specification'] ?? '-' }}</td>
                            <td>{{ $item['brand'] ?? '-' }}</td>
                            <td>{{ $item['supplier_name'] ?? '-' }}</td>
                            <td class="right">
                                @if ($item['previous_price'] !== null)
                                    Rp {{ number_format($item['previous_price'], 0, ',', '.') }}
                                    <div class="muted">{{ $item['previous_date'] ? \Carbon\Carbon::parse($item['previous_date'])->format('d/m/Y') : '' }}</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="right">
                                Rp {{ number_format($item['last_price'], 0, ',', '.') }}
                                <div class="muted">{{ $item['last_date'] ? \Carbon\Carbon::parse($item['last_date'])->format('d/m/Y') : '' }}</div>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            @empty
                <tr><td colspan="6" style="text-align:center;">Tidak ada data sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dicetak: {{ $generated_at }}</div>
</body>
</html>
