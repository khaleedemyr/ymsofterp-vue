<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$itemId = 53120;
$inv = 5544;

echo "=== item_prices Tomat ===\n";
if (Schema::hasTable('item_prices')) {
    $cols = Schema::getColumnListing('item_prices');
    $rows = DB::table('item_prices')->where('item_id', $itemId)->orderByDesc('id')->limit(10)->get();
    foreach ($rows as $r) {
        $mode = $r->pricing_mode ?? '-';
        $price = $r->price ?? $r->harga ?? $r->price_large ?? '-';
        echo "#{$r->id} mode={$mode} price={$price} region=".($r->region_id ?? '-')." outlet=".($r->outlet_id ?? '-')." updated=".($r->updated_at ?? '-')."\n";
    }
    echo "cols has pricing_mode=". (in_array('pricing_mode', $cols) ? 'yes':'no')."\n";
}

echo "\n=== When DO unit_price first diverged from FO (~>50k) ===\n";
$firstBad = DB::table('delivery_order_items as doi')
    ->join('delivery_orders as d', 'd.id', '=', 'doi.delivery_order_id')
    ->where('doi.item_id', $itemId)
    ->where('doi.unit_price', '>=', 50000)
    ->orderBy('d.created_at')
    ->first(['d.number', 'd.created_at', 'doi.unit_price', 'doi.id', 'doi.serial_numbers']);
if ($firstBad) {
    echo "First bad DO: {$firstBad->number} {$firstBad->created_at} up={$firstBad->unit_price}\n";
    $ser = json_decode($firstBad->serial_numbers ?? '[]', true) ?: [];
    if ($ser) {
        $s = DB::table('inventory_item_serials')->whereIn('serial_number', $ser)->get(['serial_number','cost_medium','created_at','source_type']);
        foreach ($s as $x) echo "  serial {$x->serial_number} cost_m={$x->cost_medium} src={$x->source_type} created={$x->created_at}\n";
    }
}

echo "\n=== Sample DO unit_price around switch (Sep-Oct) ===\n";
$rows = DB::table('delivery_order_items as doi')
    ->join('delivery_orders as d', 'd.id', '=', 'doi.delivery_order_id')
    ->where('doi.item_id', $itemId)
    ->whereBetween('d.created_at', ['2026-10-01', '2026-10-20'])
    ->whereNotNull('doi.unit_price')
    ->orderBy('d.created_at')
    ->limit(25)
    ->get(['d.number','d.created_at','doi.unit_price','doi.serial_numbers']);
foreach ($rows as $r) {
    $hasSer = $r->serial_numbers && $r->serial_numbers !== '[]' && $r->serial_numbers !== 'null';
    echo "{$r->created_at} {$r->number} up={$r->unit_price} serial=".($hasSer?'YES':'no')."\n";
}

echo "\n=== last_cost path: GR Aug1 then MAC snapshots monthly ===\n";
// approximate MAC from last card each month-end
foreach (['2026-08-01','2026-09-01','2026-10-01','2026-11-01','2026-12-01','2026-12-03'] as $dt) {
    $c = DB::table('food_inventory_cards')
        ->where('inventory_item_id', $inv)->where('warehouse_id', 1)
        ->where('date', '<=', $dt)
        ->where('saldo_qty_medium', '>', 0)
        ->orderByDesc('id')->first(['id','date','cost_per_medium','saldo_qty_medium','saldo_value']);
    if ($c) {
        $mac = round($c->saldo_value / $c->saldo_qty_medium, 2);
        echo "as of {$dt}: card#{$c->id} {$c->date} cost_field={$c->cost_per_medium} MAC={$mac} qty={$c->saldo_qty_medium} val={$c->saldo_value}\n";
    }
}

echo "\n=== Repack: serial cost copied from stock last_cost ===\n";
// recent tomat serials
$sers = DB::table('inventory_item_serials')->where('item_id',$itemId)->orderByDesc('id')->limit(5)
    ->get(['serial_number','cost_medium','created_at','source_type','warehouse_id']);
foreach ($sers as $s) echo "{$s->created_at} {$s->serial_number} cost_m={$s->cost_medium} src={$s->source_type}\n";
