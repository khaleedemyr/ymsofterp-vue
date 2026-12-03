<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Support\DoSerialSellPriceResolver;
use App\Support\FloorOrderItemPriceResolver;

echo "=== Stocks ===\n";
foreach ([4567 => 'Ayam', 4992 => 'Gula'] as $inv => $label) {
    $rows = DB::table('food_inventory_stocks as s')->leftJoin('warehouses as w','w.id','=','s.warehouse_id')
        ->where('s.inventory_item_id', $inv)
        ->where(function ($q) { $q->where('s.qty_medium','>',0)->orWhere('s.last_cost_medium','>',0); })
        ->get(['s.warehouse_id','w.name','s.qty_medium','s.last_cost_small','s.last_cost_medium']);
    foreach ($rows as $r) echo "{$label} wh={$r->warehouse_id} {$r->name} qty={$r->qty_medium} last_m={$r->last_cost_medium} last_s={$r->last_cost_small}\n";
}

echo "\n=== High-cost serials remaining ===\n";
echo "Ayam>50k: ".DB::table('inventory_item_serials')->where('item_id',53052)->where('cost_medium','>',50000)->count()."\n";
echo "Gula>40k: ".DB::table('inventory_item_serials')->where('item_id',52369)->where('cost_medium','>',40000)->count()."\n";

echo "\n=== DO unit_price ===\n";
$rows = DB::table('delivery_order_items as doi')
    ->join('delivery_orders as d','d.id','=','doi.delivery_order_id')
    ->whereIn('doi.id', [538335,541553,542073,547039,546546,546649])
    ->get(['d.number','doi.item_id','doi.unit_price','doi.qty_packing_list']);
foreach ($rows as $r) echo "{$r->number} item={$r->item_id} qty={$r->qty_packing_list} up={$r->unit_price}\n";

echo "\n=== DO print resolver check (Tempayan serials) ===\n";
$ayamSerial = DB::table('inventory_item_serials')->where('serial_number','RP2612021503ZNRP')->first();
$gulaSerial = DB::table('inventory_item_serials')->where('serial_number','RP26120213322NDM')->first();
echo "Ayam serial cost_m={$ayamSerial->cost_medium} => sell=".DoSerialSellPriceResolver::resolveUnitSellPrice(53052, ['RP2612021503ZNRP'], 4, null)."\n";
echo "Gula serial cost_m={$gulaSerial->cost_medium} => sell=".DoSerialSellPriceResolver::resolveUnitSellPrice(52369, ['RP26120213322NDM'], 4, null)."\n";
echo "roundUp 35000*1.12=".FloorOrderItemPriceResolver::roundUpToHundred(35000*1.12)."\n";
echo "roundUp 25000*1.12=".FloorOrderItemPriceResolver::roundUpToHundred(25000*1.12)."\n";

echo "\n=== GSR Tempayan values (invoice/rekap source) ===\n";
$rows = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h','h.id','=','si.header_id')
    ->join('tbl_data_outlet as o','o.id_outlet','=','h.outlet_id')
    ->where('o.nama_outlet','like','%Tempayan%')
    ->whereIn('si.item_id',[53052,52369])
    ->whereIn('si.delivery_order_number',['DO2612020137','DO2612020083','DO2611290089','DO2611280097','DO2611260064'])
    ->get(['si.delivery_order_number','h.number as gsr','h.receive_date','si.item_id','si.qty','si.unit_price','si.cost_small', DB::raw('si.qty * si.unit_price as subtotal')]);
foreach ($rows as $r) {
    echo "{$r->receive_date} {$r->gsr} {$r->delivery_order_number} item={$r->item_id} qty={$r->qty} up={$r->unit_price} sub={$r->subtotal}\n";
}

echo "\n=== Rekap FJ style sum Tempayan Dec 2026 Ayam+Gula ===\n";
$sum = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h','h.id','=','si.header_id')
    ->join('tbl_data_outlet as o','o.id_outlet','=','h.outlet_id')
    ->where('o.nama_outlet','like','%Tempayan%')
    ->whereIn('si.item_id',[53052,52369])
    ->whereBetween('h.receive_date',['2026-12-01','2026-12-31'])
    ->selectRaw('si.item_id, SUM(si.qty * COALESCE(si.unit_price,0)) as total, SUM(si.qty) as qty')
    ->groupBy('si.item_id')
    ->get();
foreach ($sum as $s) echo "item={$s->item_id} qty={$s->qty} total={$s->total}\n";
