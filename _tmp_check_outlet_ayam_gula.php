<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$items = [
    53052 => ['name' => 'Ayam Pejantan', 'hpp' => 35000, 'sell' => 39300, 'cost_small_sell' => 39300, 'unit_thr' => 55000, 'cs_thr' => 50000],
    52369 => ['name' => 'Gula Merah', 'hpp' => 25000, 'sell' => 28100, 'cost_small_sell' => 28.1, 'unit_thr' => 40000, 'cs_thr' => 40],
];

echo "=== 1) GSR (outlet_serial_receive_items) polluted? ===\n";
foreach ($items as $itemId => $t) {
    $bad = DB::table('outlet_serial_receive_items as si')
        ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
        ->join('tbl_data_outlet as o', 'o.id_outlet', '=', 'h.outlet_id')
        ->where('si.item_id', $itemId)
        ->where(function ($q) use ($t) {
            $q->where('si.unit_price', '>', $t['unit_thr'])
              ->orWhere('si.cost_small', '>', $t['cs_thr']);
        })
        ->orderByDesc('h.receive_date')
        ->limit(20)
        ->get(['h.number', 'h.receive_date', 'o.nama_outlet', 'si.qty', 'si.unit_price', 'si.cost_small', 'si.cost_source', 'si.delivery_order_number']);
    echo "{$t['name']}: bad rows=".count($bad)."\n";
    foreach ($bad as $r) {
        echo "  {$r->receive_date} {$r->nama_outlet} {$r->number} do={$r->delivery_order_number} qty={$r->qty} up={$r->unit_price} cs={$r->cost_small} src={$r->cost_source}\n";
    }

    // distribution of unit_price Nov+
    $dist = DB::table('outlet_serial_receive_items as si')
        ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
        ->where('si.item_id', $itemId)
        ->where('h.receive_date', '>=', '2026-11-01')
        ->selectRaw('ROUND(si.unit_price,0) as up, COUNT(*) cnt, SUM(si.qty) qty, MIN(h.receive_date) first_d, MAX(h.receive_date) last_d')
        ->groupBy(DB::raw('ROUND(si.unit_price,0)'))
        ->orderByDesc('cnt')
        ->get();
    echo "  unit_price distribution Nov+:\n";
    foreach ($dist as $d) echo "    up={$d->up} cnt={$d->cnt} qty={$d->qty} {$d->first_d}..{$d->last_d}\n";
}

echo "\n=== 2) outlet_food_good_receive (non-serial) ===\n";
if (Schema::hasTable('outlet_food_good_receive_items')) {
    $hasUp = Schema::hasColumn('outlet_food_good_receive_items', 'unit_price');
    foreach ($items as $itemId => $t) {
        $q = DB::table('outlet_food_good_receive_items as i')
            ->join('outlet_food_good_receives as gr', 'gr.id', '=', 'i.outlet_food_good_receive_id')
            ->join('tbl_data_outlet as o', 'o.id_outlet', '=', 'gr.outlet_id')
            ->where('i.item_id', $itemId)
            ->where('gr.receive_date', '>=', '2026-10-01')
            ->whereNull('gr.deleted_at');
        if ($hasUp) {
            $rows = (clone $q)->where('i.unit_price', '>', $t['unit_thr'])
                ->orderByDesc('gr.receive_date')->limit(15)
                ->get(['gr.number', 'gr.receive_date', 'o.nama_outlet', 'i.received_qty', 'i.unit_price']);
            echo "{$t['name']} food GR unit_price>{$t['unit_thr']}: ".count($rows)."\n";
            foreach ($rows as $r) echo "  {$r->receive_date} {$r->nama_outlet} {$r->number} qty={$r->received_qty} up={$r->unit_price}\n";

            $dist = (clone $q)->selectRaw('ROUND(i.unit_price,0) as up, COUNT(*) cnt, SUM(i.received_qty) qty')
                ->groupBy(DB::raw('ROUND(i.unit_price,0)'))->orderByDesc('cnt')->limit(10)->get();
            echo "  food GR unit_price dist Oct+:\n";
            foreach ($dist as $d) echo "    up={$d->up} cnt={$d->cnt} qty={$d->qty}\n";
        } else {
            echo "{$t['name']}: no unit_price on food GR items\n";
        }
    }
} else {
    echo "no outlet_food_good_receive_items table\n";
}

echo "\n=== 3) Outlet inventory stocks / cards ===\n";
// discover outlet inventory tables
$stockTables = [];
foreach (['outlet_food_inventory_stocks', 'outlet_inventory_stocks', 'food_inventory_stocks'] as $tbl) {
    if (Schema::hasTable($tbl)) $stockTables[] = $tbl;
}
echo "stock-like tables: ".implode(', ', $stockTables)."\n";

// Check if food_inventory_stocks has outlet warehouses
$outletWh = DB::table('warehouses')->where(function ($q) {
    $q->where('name', 'like', '%Outlet%')->orWhereNotNull('outlet_id');
})->limit(20)->get(['id', 'name', 'outlet_id']);
if (Schema::hasColumn('warehouses', 'outlet_id')) {
    $outletWh = DB::table('warehouses')->whereNotNull('outlet_id')->limit(30)->get(['id', 'name', 'outlet_id']);
}
echo "Sample warehouses with outlet_id:\n";
foreach ($outletWh as $w) echo "  wh#{$w->id} {$w->name} outlet=".($w->outlet_id ?? '-')."\n";

// warehouse_outlet table?
if (Schema::hasTable('warehouse_outlets')) {
    echo "warehouse_outlets exists\n";
    echo "cols: ".implode(',', Schema::getColumnListing('warehouse_outlets'))."\n";
}
if (Schema::hasTable('outlet_food_inventory_stocks')) {
    echo "outlet_food_inventory_stocks cols: ".implode(',', Schema::getColumnListing('outlet_food_inventory_stocks'))."\n";
}

// From GSR processInventory - likely writes to outlet stock via warehouse_outlet_id
// Check inventory cards with warehouse from outlet warehouses for these items
$invIds = [4567, 4992];
if (Schema::hasColumn('warehouses', 'outlet_id')) {
    $whIds = DB::table('warehouses')->whereNotNull('outlet_id')->pluck('id');
    echo "\nOutlet-warehouse stocks for Ayam/Gula with high last_cost:\n";
    $stocks = DB::table('food_inventory_stocks as s')
        ->join('warehouses as w', 'w.id', '=', 's.warehouse_id')
        ->join('food_inventory_items as fi', 'fi.id', '=', 's.inventory_item_id')
        ->join('items as i', 'i.id', '=', 'fi.item_id')
        ->whereIn('fi.item_id', [53052, 52369])
        ->whereNotNull('w.outlet_id')
        ->where(function ($q) {
            $q->where('s.last_cost_medium', '>', 50000)
              ->orWhere(function ($w) {
                  $w->where('fi.item_id', 52369)->where('s.last_cost_medium', '>', 40000);
              });
        })
        ->get(['i.name', 'w.name', 'w.outlet_id', 's.qty_medium', 's.last_cost_medium', 's.last_cost_small']);
    echo "bad outlet stocks: ".count($stocks)."\n";
    foreach ($stocks as $s) echo "  {$s->name} {$s->name} outlet={$s->outlet_id} qty={$s->qty_medium} last_m={$s->last_cost_medium}\n";
}

echo "\n=== 4) GSR processInventory cost into outlet cards? ===\n";
// Find how outlet inventory is stored - look at recent cards referencing outlet_serial_receive
$refTypes = DB::table('food_inventory_cards')
    ->whereIn('inventory_item_id', $invIds)
    ->where('date', '>=', '2026-11-01')
    ->selectRaw('reference_type, COUNT(*) cnt')
    ->groupBy('reference_type')
    ->get();
echo "card reference_types Nov+ for ayam/gula inv:\n";
foreach ($refTypes as $r) echo "  {$r->reference_type}: {$r->cnt}\n";

$gsrCards = DB::table('food_inventory_cards as c')
    ->join('food_inventory_items as fi', 'fi.id', '=', 'c.inventory_item_id')
    ->join('items as i', 'i.id', '=', 'fi.item_id')
    ->leftJoin('warehouses as w', 'w.id', '=', 'c.warehouse_id')
    ->whereIn('fi.item_id', [53052, 52369])
    ->where('c.reference_type', 'like', '%serial%')
    ->where('c.date', '>=', '2026-11-01')
    ->orderByDesc('c.id')
    ->limit(20)
    ->get(['c.id', 'c.date', 'i.name', 'w.name as wh', 'c.reference_type', 'c.reference_id', 'c.in_qty_medium', 'c.cost_per_medium', 'c.value_in', 'c.saldo_qty_medium', 'c.saldo_value']);
echo "serial-related cards:\n";
foreach ($gsrCards as $c) {
    $mac = $c->saldo_qty_medium > 0 ? round($c->saldo_value / $c->saldo_qty_medium, 2) : 0;
    echo "  #{$c->id} {$c->date} {$c->name} wh={$c->wh} {$c->reference_type}#{$c->reference_id} cost={$c->cost_per_medium} in={$c->in_qty_medium} vin={$c->value_in} saldo_m={$c->saldo_qty_medium} mac={$mac}\n";
}

// Try outlet_food_inventory_cards
foreach (['outlet_food_inventory_cards', 'outlet_inventory_cards', 'outlet_food_inventory_stocks'] as $tbl) {
    if (!Schema::hasTable($tbl)) continue;
    echo "\nTABLE {$tbl} cols: ".implode(',', array_slice(Schema::getColumnListing($tbl), 0, 25))."\n";
    $cols = Schema::getColumnListing($tbl);
    $itemCol = in_array('item_id', $cols) ? 'item_id' : (in_array('inventory_item_id', $cols) ? 'inventory_item_id' : null);
    if (!$itemCol) continue;
    $q = DB::table($tbl);
    if ($itemCol === 'item_id') {
        $q->whereIn('item_id', [53052, 52369]);
    } else {
        $q->whereIn('inventory_item_id', [4567, 4992]);
    }
    if (in_array('cost_per_medium', $cols)) {
        $bad = (clone $q)->where('cost_per_medium', '>', 50000)->orderByDesc('id')->limit(10)->get();
        echo "  high cost_per_medium rows: ".count($bad)."\n";
    }
    if (in_array('last_cost_medium', $cols)) {
        $bad = (clone $q)->where('last_cost_medium', '>', 40000)->get();
        echo "  high last_cost_medium rows: ".count($bad)."\n";
        foreach ($bad as $b) {
            $oid = $b->outlet_id ?? $b->warehouse_outlet_id ?? '-';
            echo "    outlet/wh={$oid} item=".($b->item_id ?? $b->inventory_item_id)." last_m={$b->last_cost_medium} qty=".($b->qty_medium ?? $b->quantity ?? '?')."\n";
        }
    }
    if (in_array('unit_price', $cols)) {
        $bad = (clone $q)->where('unit_price', '>', 40000)->limit(10)->get();
        echo "  high unit_price: ".count($bad)."\n";
    }
}

echo "\n=== 5) Tempayan GSR Dec sample vs FO ===\n";
$rows = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->join('tbl_data_outlet as o', 'o.id_outlet', '=', 'h.outlet_id')
    ->join('items as i', 'i.id', '=', 'si.item_id')
    ->where('o.nama_outlet', 'like', '%Tempayan%')
    ->whereIn('si.item_id', [53052, 52369])
    ->where('h.receive_date', '>=', '2026-12-01')
    ->get(['h.number', 'h.receive_date', 'i.name', 'si.qty', 'si.unit_price', 'si.cost_small', 'si.cost_source', 'si.delivery_order_number']);
foreach ($rows as $r) {
    $okAyam = str_contains($r->name, 'Ayam') && abs((float)$r->unit_price - 39300) < 1;
    $okGula = str_contains($r->name, 'Gula') && abs((float)$r->unit_price - 28100) < 1;
    $flag = ($okAyam || $okGula) ? 'OK' : 'CHECK';
    echo "[{$flag}] {$r->receive_date} {$r->number} {$r->name} qty={$r->qty} up={$r->unit_price} cs={$r->cost_small} do={$r->delivery_order_number}\n";
}
