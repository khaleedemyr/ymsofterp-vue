<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$categoryId = 68;
$outletId = 39;

$category = DB::table('categories')->where('id', $categoryId)->first();
$outlet = DB::table('tbl_data_outlet')->where('id_outlet', $outletId)->first();

echo "=== Category {$categoryId} ===\n";
echo ($category ? "name={$category->name} show_pos=" . ($category->show_pos ?? '-') : 'NOT FOUND') . "\n";
echo "=== Outlet {$outletId} ===\n";
echo ($outlet ? "nama={$outlet->nama_outlet} qr={$outlet->qr_code} region=" . ($outlet->region_id ?? '-') : 'NOT FOUND') . "\n\n";

$items = DB::table('items as i')
    ->where('i.category_id', $categoryId)
    ->orderBy('i.id')
    ->get(['i.id', 'i.sku', 'i.name', 'i.status', 'i.type']);

echo "items in category: " . $items->count() . "\n\n";

$withOutletPrice = 0;
$withoutOutletPrice = 0;
$missing = [];

foreach ($items as $item) {
    $prices = DB::table('item_prices')
        ->where('item_id', $item->id)
        ->orderBy('id')
        ->get(['id', 'availability_price_type', 'region_id', 'outlet_id', 'price', 'pricing_mode']);

    $outletPrice = $prices->first(function ($p) use ($outletId) {
        return ($p->availability_price_type === 'outlet' || $p->outlet_id == $outletId)
            && (int) $p->outlet_id === (int) $outletId;
    });

    $has = (bool) $outletPrice;
    if ($has) {
        $withOutletPrice++;
    } else {
        $withoutOutletPrice++;
        $missing[] = $item;
    }

    $priceSummary = $prices->map(function ($p) {
        return "{$p->availability_price_type}"
            . ($p->region_id ? ":r{$p->region_id}" : '')
            . ($p->outlet_id ? ":o{$p->outlet_id}" : '')
            . "=" . number_format((float) $p->price, 0, ',', '.')
            . ($p->pricing_mode ? "({$p->pricing_mode})" : '');
    })->implode(' | ');

    $flag = $has ? 'OK ' : 'MISS';
    echo "[{$flag}] #{$item->id} {$item->sku} | {$item->name} | status={$item->status}\n";
    echo "         prices: " . ($priceSummary !== '' ? $priceSummary : '(none)') . "\n";
}

echo "\n=== Summary ===\n";
echo "total_items={$items->count()}\n";
echo "with_outlet_{$outletId}_price={$withOutletPrice}\n";
echo "missing_outlet_{$outletId}_price={$withoutOutletPrice}\n";

if ($missing) {
    echo "\nMissing list:\n";
    foreach ($missing as $m) {
        echo "  #{$m->id} {$m->sku} {$m->name}\n";
    }
}

// also check availability for outlet 39
echo "\n=== Availability outlet {$outletId} ===\n";
$availCount = DB::table('item_availabilities as ia')
    ->join('items as i', 'i.id', '=', 'ia.item_id')
    ->where('i.category_id', $categoryId)
    ->where(function ($q) use ($outletId) {
        $q->where(function ($q2) use ($outletId) {
            $q2->where('ia.availability_type', 'outlet')->where('ia.outlet_id', $outletId);
        });
        if ($outlet && !empty($outlet->region_id)) {
            $q->orWhere(function ($q2) use ($outlet) {
                $q2->where('ia.availability_type', 'region')->where('ia.region_id', $outlet->region_id);
            });
        }
        $q->orWhere('ia.availability_type', 'all');
    })
    ->distinct('i.id')
    ->count('i.id');
echo "items with availability matching outlet/region/all: {$availCount}\n";
