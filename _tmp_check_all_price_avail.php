<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== item_prices columns ===\n";
foreach (DB::select('SHOW COLUMNS FROM item_prices') as $c) {
    echo "  {$c->Field}\t{$c->Type}\tnull={$c->Null}\tdefault=" . var_export($c->Default, true) . "\n";
}

echo "\n=== item_availabilities columns ===\n";
foreach (DB::select('SHOW COLUMNS FROM item_availabilities') as $c) {
    echo "  {$c->Field}\t{$c->Type}\tnull={$c->Null}\tdefault=" . var_export($c->Default, true) . "\n";
}

echo "\n=== item_prices by availability_price_type ===\n";
$priceTypes = DB::table('item_prices')
    ->selectRaw('availability_price_type, COUNT(*) cnt,
        SUM(CASE WHEN region_id IS NULL THEN 1 ELSE 0 END) region_null,
        SUM(CASE WHEN outlet_id IS NULL THEN 1 ELSE 0 END) outlet_null,
        SUM(CASE WHEN region_id IS NOT NULL THEN 1 ELSE 0 END) region_set,
        SUM(CASE WHEN outlet_id IS NOT NULL THEN 1 ELSE 0 END) outlet_set')
    ->groupBy('availability_price_type')
    ->get();
foreach ($priceTypes as $r) {
    echo "  type={$r->availability_price_type} cnt={$r->cnt} region_null={$r->region_null} outlet_null={$r->outlet_null} region_set={$r->region_set} outlet_set={$r->outlet_set}\n";
}

echo "\n=== item_availabilities by availability_type ===\n";
$availTypes = DB::table('item_availabilities')
    ->selectRaw('availability_type, COUNT(*) cnt,
        SUM(CASE WHEN region_id IS NULL THEN 1 ELSE 0 END) region_null,
        SUM(CASE WHEN outlet_id IS NULL THEN 1 ELSE 0 END) outlet_null,
        SUM(CASE WHEN region_id IS NOT NULL THEN 1 ELSE 0 END) region_set,
        SUM(CASE WHEN outlet_id IS NOT NULL THEN 1 ELSE 0 END) outlet_set')
    ->groupBy('availability_type')
    ->get();
foreach ($availTypes as $r) {
    echo "  type={$r->availability_type} cnt={$r->cnt} region_null={$r->region_null} outlet_null={$r->outlet_null} region_set={$r->region_set} outlet_set={$r->outlet_set}\n";
}

echo "\n=== Sample PRICE type=all (10) ===\n";
$samples = DB::table('item_prices as ip')
    ->join('items as i', 'i.id', '=', 'ip.item_id')
    ->where('ip.availability_price_type', 'all')
    ->orderByDesc('ip.id')
    ->limit(10)
    ->get(['ip.id', 'ip.item_id', 'i.name', 'ip.availability_price_type', 'ip.region_id', 'ip.outlet_id', 'ip.price', 'ip.pricing_mode']);
foreach ($samples as $s) {
    echo "  price#{$s->id} item#{$s->item_id} {$s->name} type={$s->availability_price_type} region=" . var_export($s->region_id, true)
        . " outlet=" . var_export($s->outlet_id, true)
        . " price=" . number_format((float) $s->price, 0) . " mode={$s->pricing_mode}\n";
}

echo "\n=== Sample AVAILABILITY type=all (10) ===\n";
$avSamples = DB::table('item_availabilities as ia')
    ->join('items as i', 'i.id', '=', 'ia.item_id')
    ->where('ia.availability_type', 'all')
    ->orderByDesc('ia.id')
    ->limit(10)
    ->get(['ia.id', 'ia.item_id', 'i.name', 'ia.availability_type', 'ia.region_id', 'ia.outlet_id']);
foreach ($avSamples as $s) {
    echo "  avail#{$s->id} item#{$s->item_id} {$s->name} type={$s->availability_type} region=" . var_export($s->region_id, true)
        . " outlet=" . var_export($s->outlet_id, true) . "\n";
}

echo "\n=== Example one item that has both price=all and avail=all ===\n";
$both = DB::table('items as i')
    ->join('item_prices as ip', function ($j) {
        $j->on('ip.item_id', '=', 'i.id')->where('ip.availability_price_type', '=', 'all');
    })
    ->join('item_availabilities as ia', function ($j) {
        $j->on('ia.item_id', '=', 'i.id')->where('ia.availability_type', '=', 'all');
    })
    ->select('i.id', 'i.sku', 'i.name', 'ip.id as price_id', 'ip.price', 'ip.region_id as p_region', 'ip.outlet_id as p_outlet',
        'ia.id as avail_id', 'ia.region_id as a_region', 'ia.outlet_id as a_outlet')
    ->limit(3)
    ->get();
foreach ($both as $b) {
    echo "item#{$b->id} {$b->sku} {$b->name}\n";
    echo "  price#{$b->price_id} price={$b->price} region=" . var_export($b->p_region, true) . " outlet=" . var_export($b->p_outlet, true) . "\n";
    echo "  avail#{$b->avail_id} region=" . var_export($b->a_region, true) . " outlet=" . var_export($b->a_outlet, true) . "\n";
}

echo "\n=== Counts items with price=all / avail=all ===\n";
echo "items with price all: " . DB::table('item_prices')->where('availability_price_type', 'all')->distinct('item_id')->count('item_id') . "\n";
echo "items with avail all: " . DB::table('item_availabilities')->where('availability_type', 'all')->distinct('item_id')->count('item_id') . "\n";
