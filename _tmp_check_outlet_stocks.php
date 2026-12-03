<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "outlet_food_inventory_stocks cols: ".implode(',', Schema::getColumnListing('outlet_food_inventory_stocks'))."\n";
echo "outlet_food_inventory_cards cols: ".implode(',', array_slice(Schema::getColumnListing('outlet_food_inventory_cards'),0,30))."\n";

$invMap = DB::table('outlet_food_inventory_items')->whereIn('item_id', [53052, 52369])->get(['id','item_id']);
echo "outlet inventory items:\n";
foreach ($invMap as $m) echo "  inv#{$m->id} item={$m->item_id}\n";
$invByItem = $invMap->keyBy('item_id');

echo "\n=== Outlet stocks Ayam/Gula (all with qty or high cost) ===\n";
$stocks = DB::table('outlet_food_inventory_stocks as s')
    ->join('outlet_food_inventory_items as fi', 'fi.id', '=', 's.inventory_item_id')
    ->join('items as i', 'i.id', '=', 'fi.item_id')
    ->leftJoin('tbl_data_outlet as o', 'o.id_outlet', '=', 's.id_outlet')
    ->leftJoin('warehouse_outlets as wo', 'wo.id', '=', 's.warehouse_outlet_id')
    ->whereIn('fi.item_id', [53052, 52369])
    ->where(function ($q) {
        $q->where('s.qty_small', '>', 0)
          ->orWhere('s.qty_medium', '>', 0)
          ->orWhere('s.last_cost_medium', '>', 0);
    })
    ->orderBy('i.name')
    ->orderBy('o.nama_outlet')
    ->get([
        'i.name', 'o.nama_outlet', 'wo.name as wh_outlet', 's.id_outlet', 's.warehouse_outlet_id',
        's.qty_small', 's.qty_medium', 's.value', 's.last_cost_small', 's.last_cost_medium', 's.last_cost_large'
    ]);

$bad = [];
foreach ($stocks as $s) {
    $isAyam = str_contains($s->name, 'Ayam');
    $isGula = str_contains($s->name, 'Gula');
    // Outlet stock MAC is SELL price (GSR cost), not HPP.
    // Expected ~39300 ayam, ~28100 gula (medium). Flag if way above.
    $thr = $isAyam ? 50000 : 40000;
    $macOk = $isAyam ? 39300 : 28100;
    $flag = ((float)$s->last_cost_medium > $thr) ? 'BAD' : 'ok';
    if ($flag === 'BAD') $bad[] = $s;
    if ((float)$s->qty_medium > 0 || (float)$s->qty_small > 0 || $flag === 'BAD') {
        $implied = (float)$s->qty_small > 0 ? round((float)$s->value / (float)$s->qty_small, 4) : 0;
        echo "[{$flag}] {$s->nama_outlet} / {$s->wh_outlet} | {$s->name} qty_m={$s->qty_medium} qty_s={$s->qty_small} last_m={$s->last_cost_medium} last_s={$s->last_cost_small} value={$s->value} implied_mac_s={$implied} expect_sell~{$macOk}\n";
    }
}
echo "\nBAD outlet stocks count=".count($bad)."\n";

echo "\n=== Latest outlet cards with high cost_per_medium ===\n";
$invIds = $invMap->pluck('id');
$cards = DB::table('outlet_food_inventory_cards as c')
    ->join('outlet_food_inventory_items as fi', 'fi.id', '=', 'c.inventory_item_id')
    ->join('items as i', 'i.id', '=', 'fi.item_id')
    ->leftJoin('tbl_data_outlet as o', 'o.id_outlet', '=', 'c.id_outlet')
    ->whereIn('c.inventory_item_id', $invIds)
    ->where('c.date', '>=', '2026-10-01')
    ->where(function ($q) {
        $q->where('c.cost_per_medium', '>', 50000)
          ->orWhere(function ($w) {
              $w->where('i.name', 'like', '%Gula Merah%')->where('c.cost_per_medium', '>', 40000);
          });
    })
    ->orderByDesc('c.id')
    ->limit(30)
    ->get(['c.id','c.date','o.nama_outlet','i.name','c.reference_type','c.reference_id','c.in_qty_medium','c.cost_per_medium','c.value_in','c.saldo_qty_medium','c.saldo_value']);
echo "high-cost outlet cards: ".count($cards)."\n";
foreach ($cards as $c) {
    $mac = $c->saldo_qty_medium > 0 ? round($c->saldo_value/$c->saldo_qty_medium,2) : 0;
    echo "  #{$c->id} {$c->date} {$c->nama_outlet} {$c->name} {$c->reference_type}#{$c->reference_id} cost={$c->cost_per_medium} in={$c->in_qty_medium} vin={$c->value_in} mac={$mac}\n";
}

echo "\n=== Tempayan current stock detail ===\n";
$tempayan = DB::table('tbl_data_outlet')->where('nama_outlet', 'like', '%Tempayan%')->value('id_outlet');
echo "Tempayan id_outlet={$tempayan}\n";
$ts = DB::table('outlet_food_inventory_stocks as s')
    ->join('outlet_food_inventory_items as fi', 'fi.id', '=', 's.inventory_item_id')
    ->join('items as i', 'i.id', '=', 'fi.item_id')
    ->leftJoin('warehouse_outlets as wo', 'wo.id', '=', 's.warehouse_outlet_id')
    ->where('s.id_outlet', $tempayan)
    ->whereIn('fi.item_id', [53052, 52369])
    ->get(['i.name','wo.name as wh','s.qty_small','s.qty_medium','s.value','s.last_cost_small','s.last_cost_medium']);
foreach ($ts as $s) {
    echo "  {$s->name} @ {$s->wh} qty_m={$s->qty_medium} qty_s={$s->qty_small} last_m={$s->last_cost_medium} value={$s->value}\n";
}

echo "\n=== GSR subtotal vs expected for polluted-DO outlets ===\n";
$dos = ['DO2612020137','DO2612020083','DO2611260064','DO2611280097','DO2611290089','DO2612020073'];
$rows = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->join('tbl_data_outlet as o', 'o.id_outlet', '=', 'h.outlet_id')
    ->join('items as i', 'i.id', '=', 'si.item_id')
    ->whereIn('si.delivery_order_number', $dos)
    ->whereIn('si.item_id', [53052, 52369])
    ->get(['o.nama_outlet','i.name','si.delivery_order_number','h.number','si.qty','si.unit_price', DB::raw('si.qty*si.unit_price as sub')]);
foreach ($rows as $r) {
    $expect = str_contains($r->name, 'Ayam') ? 39300 : 28100;
    $ok = abs((float)$r->unit_price - $expect) < 1 ? 'OK' : 'BAD';
    echo "[{$ok}] {$r->nama_outlet} {$r->delivery_order_number} {$r->name} qty={$r->qty} up={$r->unit_price} sub={$r->sub} expect={$expect}\n";
}
