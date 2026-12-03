<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "DO cols: ".implode(',', Schema::getColumnListing('delivery_orders'))."\n";

$outletCol = collect(Schema::getColumnListing('delivery_orders'))->first(fn ($c) => preg_match('/outlet/', $c));
echo "outlet col={$outletCol}\n";

foreach (['DO2612020137', 'DO2612020083'] as $no) {
    $d = DB::table('delivery_orders')->where('number', $no)->first();
    $oid = $d->{$outletCol} ?? null;
    echo "\n{$no} id={$d->id} fo={$d->floor_order_id} outlet={$oid}\n";
    $items = DB::table('delivery_order_items as doi')
        ->join('items as i', 'i.id', '=', 'doi.item_id')
        ->where('doi.delivery_order_id', $d->id)
        ->whereIn('doi.item_id', [53052, 52369, 53120])
        ->get();
    foreach ($items as $it) {
        echo "  {$it->name} qty_pl={$it->qty_packing_list} unit_price=".($it->unit_price ?? 'null')."\n";
        $gsr = DB::table('outlet_serial_receive_items as si')
            ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
            ->where('si.delivery_order_id', $d->id)
            ->where('si.item_id', $it->item_id)
            ->get(['h.number', 'h.receive_date', 'si.qty', 'si.unit_price', 'si.cost_small', 'si.cost_source', 'si.serial_number']);
        echo "  GSR rows=".count($gsr)."\n";
        foreach ($gsr as $g) {
            echo "    {$g->number} {$g->receive_date} sn={$g->serial_number} qty={$g->qty} up={$g->unit_price} cs={$g->cost_small} src={$g->cost_source}\n";
        }
    }
}

echo "\n=== All high DO Ayam/Gula ===\n";
$rows = DB::table('delivery_order_items as doi')
    ->join('delivery_orders as d', 'd.id', '=', 'doi.delivery_order_id')
    ->join('items as i', 'i.id', '=', 'doi.item_id')
    ->leftJoin('food_floor_orders as fo', 'fo.id', '=', 'd.floor_order_id')
    ->leftJoin('tbl_data_outlet as o', 'o.id_outlet', '=', 'fo.id_outlet')
    ->whereIn('doi.item_id', [53052, 52369])
    ->where(function ($q) {
        $q->where(function ($w) {
            $w->where('doi.item_id', 53052)->where('doi.unit_price', '>', 55000);
        })->orWhere(function ($w) {
            $w->where('doi.item_id', 52369)->where('doi.unit_price', '>', 40000);
        });
    })
    ->orderBy('d.created_at')
    ->get(['d.number', 'd.created_at', 'o.nama_outlet', 'i.name', 'doi.id as doi_id', 'doi.item_id', 'doi.unit_price', 'doi.qty_packing_list', 'doi.serial_numbers']);
foreach ($rows as $r) {
    echo "{$r->created_at} {$r->number} {$r->nama_outlet} {$r->name} qty={$r->qty_packing_list} up={$r->unit_price} doi={$r->doi_id}\n";
}

echo "\n=== High-cost serials Ayam ===\n";
$sers = DB::table('inventory_item_serials')
    ->where('item_id', 53052)
    ->where('cost_medium', '>', 50000)
    ->orderByDesc('id')
    ->get(['id', 'serial_number', 'cost_small', 'cost_medium', 'is_received', 'out_delivery_order_id', 'created_at', 'source_type', 'warehouse_id']);
foreach ($sers as $s) {
    echo "#{$s->id} {$s->serial_number} cm={$s->cost_medium} cs={$s->cost_small} recv={$s->is_received} do={$s->out_delivery_order_id} wh={$s->warehouse_id} src={$s->source_type} {$s->created_at}\n";
}

echo "\n=== High-cost serials Gula ===\n";
$sers = DB::table('inventory_item_serials')
    ->where('item_id', 52369)
    ->where('cost_medium', '>', 40000)
    ->orderByDesc('id')
    ->get(['id', 'serial_number', 'cost_small', 'cost_medium', 'is_received', 'out_delivery_order_id', 'created_at', 'source_type', 'warehouse_id']);
foreach ($sers as $s) {
    echo "#{$s->id} {$s->serial_number} cm={$s->cost_medium} cs={$s->cost_small} recv={$s->is_received} do={$s->out_delivery_order_id} wh={$s->warehouse_id} src={$s->source_type} {$s->created_at}\n";
}

echo "\n=== GSR Ayam/Gula Nov+ (any unit_price) ===\n";
$rows = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->join('tbl_data_outlet as o', 'o.id_outlet', '=', 'h.outlet_id')
    ->join('items as i', 'i.id', '=', 'si.item_id')
    ->whereIn('si.item_id', [53052, 52369])
    ->where('h.receive_date', '>=', '2026-11-01')
    ->orderByDesc('si.id')
    ->limit(50)
    ->get(['h.number', 'h.receive_date', 'o.nama_outlet', 'i.name', 'si.qty', 'si.unit_price', 'si.cost_small', 'si.cost_source', 'si.delivery_order_number', 'si.serial_number']);
echo "rows=".count($rows)."\n";
foreach ($rows as $r) {
    echo "{$r->receive_date} {$r->nama_outlet} {$r->name} qty={$r->qty} up={$r->unit_price} cs={$r->cost_small} src={$r->cost_source} do={$r->delivery_order_number}\n";
}

// latest correct GR costs
echo "\n=== Latest GR costs ===\n";
foreach ([53052 => 'Ayam', 52369 => 'Gula'] as $itemId => $label) {
    $inv = DB::table('food_inventory_items')->where('item_id', $itemId)->value('id');
    $card = DB::table('food_inventory_cards')
        ->where('inventory_item_id', $inv)
        ->where('reference_type', 'good_receive')
        ->where('in_qty_medium', '>', 0)
        ->orderByDesc('id')
        ->first(['id', 'date', 'reference_id', 'cost_per_medium', 'cost_per_small', 'in_qty_medium', 'value_in']);
    echo "{$label} last GR card #{$card->id} {$card->date} GR#{$card->reference_id} cost_m={$card->cost_per_medium} cost_s={$card->cost_per_small} in={$card->in_qty_medium}\n";
}
