<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$items = [
    'Ayam' => 53052,
    'Gula' => 52369,
];

foreach ($items as $label => $itemId) {
    echo "\n========== {$label} item={$itemId} ==========\n";
    $inv = DB::table('food_inventory_items')->where('item_id', $itemId)->value('id');
    echo "inventory_item_id={$inv}\n";

    $master = DB::table('items')->where('id', $itemId)->first(['name','small_unit_id','medium_unit_id','large_unit_id','small_conversion_qty','medium_conversion_qty']);
    echo "units small={$master->small_unit_id} med={$master->medium_unit_id} large={$master->large_unit_id} small_conv={$master->small_conversion_qty} med_conv={$master->medium_conversion_qty}\n";

    // recent PO avg
    $po = DB::table('purchase_order_food_items as poi')
        ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
        ->where('poi.item_id', $itemId)
        ->where('po.date', '>=', '2026-10-01')
        ->whereIn('po.status', ['received','approved','partial'])
        ->selectRaw('AVG(poi.price) avg_price, MIN(poi.price) min_p, MAX(poi.price) max_p, COUNT(*) n')
        ->first();
    echo "PO Oct+ avg={$po->avg_price} min={$po->min_p} max={$po->max_p} n={$po->n}\n";

    // stocks
    $stocks = DB::table('food_inventory_stocks as s')
        ->leftJoin('warehouses as w', 'w.id', '=', 's.warehouse_id')
        ->where('s.inventory_item_id', $inv)
        ->where(function ($q) {
            $q->where('s.qty_small', '>', 0)->orWhere('s.qty_medium', '>', 0)->orWhere('s.last_cost_medium', '>', 0);
        })
        ->get(['s.warehouse_id','w.name','s.qty_small','s.qty_medium','s.last_cost_small','s.last_cost_medium','s.last_cost_large']);
    echo "Stocks:\n";
    foreach ($stocks as $s) {
        echo "  wh={$s->warehouse_id} {$s->name} qty_m={$s->qty_medium} last_m={$s->last_cost_medium} last_s={$s->last_cost_small}\n";
    }

    // serials with high cost
    $threshold = $itemId == 53052 ? 50000 : 40000;
    $serHigh = DB::table('inventory_item_serials')
        ->where('item_id', $itemId)
        ->where('cost_medium', '>', $threshold)
        ->selectRaw('COUNT(*) cnt, MIN(cost_medium) min_c, MAX(cost_medium) max_c, AVG(cost_medium) avg_c')
        ->first();
    echo "Serials cost_m>{$threshold}: cnt={$serHigh->cnt} min={$serHigh->min_c} max={$serHigh->max_c} avg={$serHigh->avg_c}\n";

    $serOpen = DB::table('inventory_item_serials')
        ->where('item_id', $itemId)
        ->where(function ($q) {
            $q->whereNull('is_received')->orWhere('is_received', 0);
        })
        ->where('cost_medium', '>', $threshold)
        ->count();
    echo "Unreceived high-cost serials: {$serOpen}\n";

    // DO items with high unit_price
    if (Schema::hasColumn('delivery_order_items', 'unit_price')) {
        $doi = DB::table('delivery_order_items as doi')
            ->join('delivery_orders as d', 'd.id', '=', 'doi.delivery_order_id')
            ->where('doi.item_id', $itemId)
            ->where('doi.unit_price', '>', $threshold * 1.1)
            ->selectRaw('COUNT(*) cnt, MIN(doi.unit_price) min_p, MAX(doi.unit_price) max_p, MIN(d.created_at) first_d, MAX(d.created_at) last_d')
            ->first();
        echo "DO items unit_price>".($threshold*1.1).": cnt={$doi->cnt} min={$doi->min_p} max={$doi->max_p} from={$doi->first_d} to={$doi->last_d}\n";
    }

    // GSR items high
    $gsr = DB::table('outlet_serial_receive_items as si')
        ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
        ->where('si.item_id', $itemId)
        ->where(function ($q) use ($threshold) {
            $q->where('si.unit_price', '>', $threshold * 1.1)
              ->orWhere('si.cost_small', '>', $threshold); // ayam small=medium usually
        })
        ->selectRaw('COUNT(*) cnt, MIN(si.unit_price) min_up, MAX(si.unit_price) max_up, MIN(si.cost_small) min_cs, MAX(si.cost_small) max_cs, MIN(h.receive_date) first_d, MAX(h.receive_date) last_d')
        ->first();
    echo "GSR high price/cost: cnt={$gsr->cnt} unit_price {$gsr->min_up}..{$gsr->max_up} cost_small {$gsr->min_cs}..{$gsr->max_cs} recv {$gsr->first_d}..{$gsr->last_d}\n";

    // FO recent prices
    $fo = DB::table('food_floor_order_items as foi')
        ->join('food_floor_orders as fo', 'fo.id', '=', 'foi.floor_order_id')
        ->where('foi.item_id', $itemId)
        ->where('fo.created_at', '>=', '2026-11-01')
        ->selectRaw('AVG(foi.price) avg_p, MIN(foi.price) min_p, MAX(foi.price) max_p, COUNT(*) n')
        ->first();
    echo "FO Nov+ price avg={$fo->avg_p} min={$fo->min_p} max={$fo->max_p} n={$fo->n}\n";
}

// Specific Tempayan DOs
echo "\n=== Tempayan Dec2 DOs ===\n";
foreach (['DO2612020137','DO2612020083'] as $no) {
    $d = DB::table('delivery_orders')->where('number', $no)->first();
    if (!$d) { echo "{$no} missing\n"; continue; }
    $items = DB::table('delivery_order_items as doi')
        ->join('items as i', 'i.id', '=', 'doi.item_id')
        ->where('doi.delivery_order_id', $d->id)
        ->whereIn('doi.item_id', [53052, 52369, 53120])
        ->get(['doi.*','i.name']);
    foreach ($items as $it) {
        echo "{$no} {$it->name} qty={$it->qty} unit_price=".($it->unit_price ?? 'null')." serials=".substr((string)$it->serial_numbers,0,80)."\n";
    }
}

// sample GSR for these items last 7 days
echo "\n=== Recent GSR Ayam/Gula (7d) sample ===\n";
$rows = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->join('tbl_data_outlet as o', 'o.id_outlet', '=', 'h.outlet_id')
    ->join('items as i', 'i.id', '=', 'si.item_id')
    ->whereIn('si.item_id', [53052, 52369])
    ->where('h.receive_date', '>=', '2026-11-26')
    ->orderByDesc('h.receive_date')
    ->limit(30)
    ->get(['h.number','h.receive_date','o.nama_outlet','i.name','si.qty','si.unit_price','si.cost_small','si.cost_source','si.delivery_order_number']);
foreach ($rows as $r) {
    echo "{$r->receive_date} {$r->number} {$r->nama_outlet} {$r->name} qty={$r->qty} up={$r->unit_price} cs={$r->cost_small} src={$r->cost_source} do={$r->delivery_order_number}\n";
}
