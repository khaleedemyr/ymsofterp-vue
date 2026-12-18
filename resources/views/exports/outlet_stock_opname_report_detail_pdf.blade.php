<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Detail Stock Opname Outlet - {{ $stockOpname['opname_number'] }}</title>
    <style>
        @page { margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8pt; color: #1f2937; }
        .header { text-align: center; border-bottom: 2px solid #2563eb; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; color: #2563eb; font-size: 14pt; }
        .header .sub { margin-top: 4px; color: #6b7280; font-size: 9pt; }
        .meta { width: 100%; margin-bottom: 10px; border-collapse: collapse; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta .label { width: 18%; color: #6b7280; font-weight: bold; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary td { width: 25%; border: 1px solid #dbeafe; background: #eff6ff; padding: 6px 8px; }
        .summary .title { color: #6b7280; font-size: 7.5pt; }
        .summary .value { font-weight: bold; color: #1d4ed8; font-size: 9pt; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th { background: #2563eb; color: #fff; font-size: 7pt; padding: 4px 3px; text-align: left; border: 1px solid #1d4ed8; }
        table.items td { border: 1px solid #e5e7eb; padding: 3px; font-size: 7pt; vertical-align: top; }
        .right { text-align: right; }
        .neg { color: #dc2626; }
        .pos { color: #16a34a; }
        .cat-row td { background: #dbeafe; font-weight: bold; color: #1e3a8a; }
        .sub-row td { background: #f3f4f6; font-weight: bold; color: #374151; padding-left: 12px; }
        .footer { margin-top: 12px; color: #9ca3af; font-size: 7.5pt; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Detail Stock Opname Outlet</h1>
        <div class="sub">{{ $stockOpname['opname_number'] }} · Generated at {{ $generatedAt }}</div>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Tanggal</td>
            <td>{{ $stockOpname['opname_date'] ?? '-' }}</td>
            <td class="label">Status</td>
            <td>{{ $stockOpname['status'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Outlet</td>
            <td>{{ $stockOpname['outlet'] ?? '-' }}</td>
            <td class="label">Warehouse</td>
            <td>{{ $stockOpname['warehouse_outlet'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Search</td>
            <td>{{ $filters['search'] ?: '-' }}</td>
            <td class="label">Filter</td>
            <td>
                Category: {{ $filters['category'] ?: 'Semua' }}
                · Sub: {{ $filters['sub_category'] ?: 'Semua' }}
                · Hanya selisih: {{ !empty($filters['only_diff']) ? 'Ya' : 'Tidak' }}
            </td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td>
                <div class="title">Items</div>
                <div class="value">{{ $stockOpname['items_count'] ?? 0 }}</div>
            </td>
            <td>
                <div class="title">Nilai System</div>
                <div class="value">Rp {{ number_format($stockOpname['total_value_system'] ?? 0, 2, ',', '.') }}</div>
            </td>
            <td>
                <div class="title">Nilai Fisik</div>
                <div class="value">Rp {{ number_format($stockOpname['total_value_physical'] ?? 0, 2, ',', '.') }}</div>
            </td>
            <td>
                <div class="title">Nilai Selisih</div>
                <div class="value">Rp {{ number_format($stockOpname['total_value_diff'] ?? 0, 2, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 15%;">Nama Item</th>
                <th style="width: 7%;" class="right">Qty Fisik</th>
                <th style="width: 7%;" class="right">Qty System</th>
                <th style="width: 7%;" class="right">Selisih</th>
                <th style="width: 8%;" class="right">Harga</th>
                <th style="width: 9%;" class="right">Nilai Fisik</th>
                <th style="width: 9%;" class="right">Nilai System</th>
                <th style="width: 9%;" class="right">Nilai Selisih</th>
                <th style="width: 16%;">Reason</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse(($stockOpname['groups'] ?? []) as $group)
                <tr class="cat-row">
                    <td colspan="10">
                        {{ $group['name'] }}
                        ({{ $group['count'] }} item)
                        · Fisik: Rp {{ number_format($group['total_value_physical'] ?? 0, 2, ',', '.') }}
                        · System: Rp {{ number_format($group['total_value_system'] ?? 0, 2, ',', '.') }}
                        · Selisih: Rp {{ number_format($group['total_value_diff'] ?? 0, 2, ',', '.') }}
                    </td>
                </tr>
                @foreach(($group['sub_categories'] ?? []) as $sub)
                    <tr class="sub-row">
                        <td colspan="10">
                            {{ $sub['name'] }}
                            ({{ $sub['count'] }} item)
                            · Fisik: Rp {{ number_format($sub['total_value_physical'] ?? 0, 2, ',', '.') }}
                            · System: Rp {{ number_format($sub['total_value_system'] ?? 0, 2, ',', '.') }}
                            · Selisih: Rp {{ number_format($sub['total_value_diff'] ?? 0, 2, ',', '.') }}
                        </td>
                    </tr>
                    @foreach(($sub['items'] ?? []) as $item)
                        @php
                            $valClass = ($item['value_diff'] ?? 0) < 0 ? 'neg' : (($item['value_diff'] ?? 0) > 0 ? 'pos' : '');
                        @endphp
                        <tr>
                            <td>{{ $no++ }}</td>
                            <td>{{ $item['item_name'] }}</td>
                            <td class="right">
                                S: {{ number_format($item['qty_physical_small'], 2, ',', '.') }} {{ $item['small_unit_name'] }}<br>
                                M: {{ number_format($item['qty_physical_medium'], 2, ',', '.') }} {{ $item['medium_unit_name'] }}<br>
                                L: {{ number_format($item['qty_physical_large'], 2, ',', '.') }} {{ $item['large_unit_name'] }}
                            </td>
                            <td class="right">
                                S: {{ number_format($item['qty_system_small'], 2, ',', '.') }} {{ $item['small_unit_name'] }}<br>
                                M: {{ number_format($item['qty_system_medium'], 2, ',', '.') }} {{ $item['medium_unit_name'] }}<br>
                                L: {{ number_format($item['qty_system_large'], 2, ',', '.') }} {{ $item['large_unit_name'] }}
                            </td>
                            <td class="right">
                                <span class="{{ ($item['qty_diff_small'] ?? 0) < 0 ? 'neg' : (($item['qty_diff_small'] ?? 0) > 0 ? 'pos' : '') }}">S: {{ number_format($item['qty_diff_small'], 2, ',', '.') }}</span><br>
                                <span class="{{ ($item['qty_diff_medium'] ?? 0) < 0 ? 'neg' : (($item['qty_diff_medium'] ?? 0) > 0 ? 'pos' : '') }}">M: {{ number_format($item['qty_diff_medium'], 2, ',', '.') }}</span><br>
                                <span class="{{ ($item['qty_diff_large'] ?? 0) < 0 ? 'neg' : (($item['qty_diff_large'] ?? 0) > 0 ? 'pos' : '') }}">L: {{ number_format($item['qty_diff_large'], 2, ',', '.') }}</span>
                            </td>
                            <td class="right">{{ number_format($item['mac_before'], 2, ',', '.') }}</td>
                            <td class="right">{{ number_format($item['value_physical'], 2, ',', '.') }}</td>
                            <td class="right">{{ number_format($item['value_system'], 2, ',', '.') }}</td>
                            <td class="right {{ $valClass }}">{{ number_format($item['value_diff'], 2, ',', '.') }}</td>
                            <td>{{ $item['reason'] ?: '-' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            @empty
                <tr>
                    <td colspan="10">Tidak ada item untuk diekspor.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Detail Stock Opname Outlet • {{ $stockOpname['opname_number'] }} • {{ $generatedAt }}</div>
</body>
</html>
