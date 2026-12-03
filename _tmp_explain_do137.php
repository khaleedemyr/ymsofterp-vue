<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Support\FloorOrderItemPriceResolver;

$d = DB::table('delivery_orders')->where('number', 'DO2612020137')->first();
$foId = $d->floor_order_id;
$fo = DB::table('food_floor_orders')->where('id', $foId)->first();

echo "DO={$d->number} created={$d->created_at} FO={$fo->order_number}\n\n";

$items = DB::table('delivery_order_items as doi')
    ->join('items as i', 'i.id', '=', 'doi.item_id')
    ->where('doi.delivery_order_id', $d->id)
    ->whereIn('doi.item_id', [53052, 53120])
    ->get(['doi.*', 'i.name']);

foreach ($items as $it) {
    echo "==== {$it->name} ====\n";
    echo "DO unit_price NOW={$it->unit_price} qty={$it->qty_packing_list}\n";
    $foi = DB::table('food_floor_order_items')->where('floor_order_id', $foId)->where('item_id', $it->item_id)->first();
    echo "FO price={$foi->price}\n";

    $serials = json_decode($it->serial_numbers ?? '[]', true) ?: [];
    echo "serials: ".implode(', ', $serials)."\n";
    foreach ($serials as $sn) {
        $s = DB::table('inventory_item_serials')->where('serial_number', $sn)->first();
        if (!$s) { echo "  {$sn} NOT FOUND\n"; continue; }
        $sell = FloorOrderItemPriceResolver::roundUpToHundred((float)$s->cost_medium * 1.12);
        echo "  {$sn} cost_m={$s->cost_medium} => x1.12 roundUp={$sell} created={$s->created_at} src={$s->source_type}\n";
    }

    $gsr = DB::table('outlet_serial_receive_items as si')
        ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
        ->where('si.delivery_order_id', $d->id)
        ->where('si.item_id', $it->item_id)
        ->first(['h.number', 'si.unit_price', 'si.cost_small', 'si.cost_source']);
    if ($gsr) echo "GSR {$gsr->number} unit_price={$gsr->unit_price} cs={$gsr->cost_small} src={$gsr->cost_source}\n";
    echo "\n";
}
