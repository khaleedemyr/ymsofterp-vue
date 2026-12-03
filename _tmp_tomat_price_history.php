<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$itemId = 53120;

echo "=== PO Tomat price over time (2026) ===\n";
$pos = DB::table('purchase_order_food_items as poi')
    ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
    ->where('poi.item_id', $itemId)
    ->where('po.date', '>=', '2026-07-01')
    ->orderBy('po.date')
    ->get(['po.number', 'po.date', 'poi.price', 'poi.quantity']);
foreach ($pos as $p) {
    $flag = (float)$p->price >= 50000 ? 'BAD' : 'ok';
    echo "[{$flag}] {$p->date} {$p->number} price={$p->price} qty={$p->quantity}\n";
}

echo "\n=== Stock last_cost now ===\n";
$inv = 5544;
$st = DB::table('food_inventory_stocks')->where('inventory_item_id', $inv)->where('warehouse_id', 1)->first();
echo "Main Store last_m={$st->last_cost_medium} qty={$st->qty_medium}\n";

echo "\n=== DO unit_price Tomat high (>=50000) count by month ===\n";
if (Schema::hasColumn('delivery_order_items', 'unit_price')) {
    $rows = DB::table('delivery_order_items as doi')
        ->join('delivery_orders as d', 'd.id', '=', 'doi.delivery_order_id')
        ->where('doi.item_id', $itemId)
        ->whereNotNull('doi.unit_price')
        ->where('doi.unit_price', '>', 0)
        ->selectRaw("DATE_FORMAT(d.created_at,'%Y-%m') ym, COUNT(*) cnt, MIN(doi.unit_price) min_p, MAX(doi.unit_price) max_p, AVG(doi.unit_price) avg_p, SUM(CASE WHEN doi.unit_price>=50000 THEN 1 ELSE 0 END) bad")
        ->groupBy(DB::raw("DATE_FORMAT(d.created_at,'%Y-%m')"))
        ->orderBy('ym')
        ->get();
    foreach ($rows as $r) echo "{$r->ym} cnt={$r->cnt} bad>50k={$r->bad} min={$r->min_p} max={$r->max_p} avg={$r->avg_p}\n";
}

echo "\n=== GSR Tomat unit_price dist Aug+ ===\n";
$dist = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->where('si.item_id', $itemId)
    ->where('h.receive_date', '>=', '2026-08-01')
    ->selectRaw('ROUND(si.unit_price,0) up, COUNT(*) cnt, MIN(h.receive_date) first_d, MAX(h.receive_date) last_d')
    ->groupBy(DB::raw('ROUND(si.unit_price,0)'))
    ->orderBy('first_d')
    ->get();
foreach ($dist as $d) {
    $flag = (float)$d->up >= 50000 ? 'BAD' : 'ok';
    echo "[{$flag}] up={$d->up} cnt={$d->cnt} {$d->first_d}..{$d->last_d}\n";
}

echo "\n=== FO Tomat price Nov-Dec sample ===\n";
$fo = DB::table('food_floor_order_items as foi')
    ->join('food_floor_orders as fo', 'fo.id', '=', 'foi.floor_order_id')
    ->where('foi.item_id', $itemId)
    ->where('fo.created_at', '>=', '2026-11-01')
    ->selectRaw('ROUND(foi.price,0) p, COUNT(*) cnt, MIN(foi.price) min_p, MAX(foi.price) max_p')
    ->groupBy(DB::raw('ROUND(foi.price,0)'))
    ->orderByDesc('cnt')
    ->get();
foreach ($fo as $f) echo "FO price={$f->p} cnt={$f->cnt} range {$f->min_p}..{$f->max_p}\n";
