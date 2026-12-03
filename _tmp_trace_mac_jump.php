<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

function u($id) {
    if (!$id) return '-';
    $n = DB::table('users')->where('id', $id)->value('nama_lengkap');
    return $n ? "{$n} (#{$id})" : "#{$id}";
}
function uname($id) {
    return $id ? (DB::table('units')->where('id', $id)->value('name') ?: $id) : '-';
}

function firstMacJump($invId, $threshold, $label) {
    echo "\n=== {$label} MAC jump first >{$threshold} ===\n";
    $cards = DB::table('food_inventory_cards')
        ->where('inventory_item_id', $invId)
        ->where('warehouse_id', 1)
        ->where('saldo_qty_medium', '>', 0)
        ->orderBy('id')
        ->get(['id','date','reference_type','reference_id','in_qty_medium','out_qty_medium','cost_per_medium','value_in','value_out','saldo_qty_medium','saldo_value','description']);
    $prev = null;
    $shown = 0;
    foreach ($cards as $c) {
        $mac = (float)$c->saldo_value / (float)$c->saldo_qty_medium;
        if ($mac > $threshold) {
            if ($prev) {
                $pmac = (float)$prev->saldo_value / max(0.0001, (float)$prev->saldo_qty_medium);
                echo "PREV #{$prev->id} {$prev->date} {$prev->reference_type}#{$prev->reference_id} cost={$prev->cost_per_medium} in={$prev->in_qty_medium} out={$prev->out_qty_medium} vin={$prev->value_in} saldo_m={$prev->saldo_qty_medium} saldo_v={$prev->saldo_value} mac=".round($pmac,2)." {$prev->description}\n";
            }
            echo "BAD  #{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} cost={$c->cost_per_medium} in={$c->in_qty_medium} out={$c->out_qty_medium} vin={$c->value_in} saldo_m={$c->saldo_qty_medium} saldo_v={$c->saldo_value} mac=".round($mac,2)." {$c->description}\n";
            $shown++;
            if ($shown >= 5) break;
        }
        $prev = $c;
    }
    if ($shown === 0) echo "(no jump found)\n";
}

echo "=== TOMAT PO price>=50000 ===\n";
$rows = DB::table('purchase_order_food_items as poi')
    ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
    ->where('poi.item_id', 53120)
    ->where('poi.price', '>=', 50000)
    ->orderBy('po.date')
    ->get(['po.number','po.date','poi.quantity','poi.unit_id','poi.price','poi.total','poi.pr_food_item_id','po.created_by','po.id']);
foreach ($rows as $p) {
    echo "{$p->number} {$p->date} qty={$p->quantity} ".uname($p->unit_id)." price={$p->price} total={$p->total} by=".u($p->created_by)."\n";
}
if ($rows->isEmpty()) echo "(none)\n";

firstMacJump(5544, 30000, 'TOMAT');
firstMacJump(4567, 50000, 'AYAM');
firstMacJump(4992, 30000, 'GULA');

echo "\n=== GULA PO price anomaly (>=30000 or <=5000) ===\n";
$rows = DB::table('purchase_order_food_items as poi')
    ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
    ->where('poi.item_id', 52369)
    ->where(function ($q) {
        $q->where('poi.price', '>=', 30000)->orWhere('poi.price', '<=', 5000);
    })
    ->orderBy('po.date')
    ->limit(15)
    ->get(['po.number','po.date','poi.quantity','poi.unit_id','poi.price','poi.total','po.created_by']);
foreach ($rows as $p) {
    echo "{$p->number} {$p->date} qty={$p->quantity} ".uname($p->unit_id)." price={$p->price} total={$p->total} by=".u($p->created_by)."\n";
}
if ($rows->isEmpty()) echo "(none)\n";

echo "\n=== AYAM PO price>=50000 ===\n";
$rows = DB::table('purchase_order_food_items as poi')
    ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
    ->where('poi.item_id', 53052)
    ->where('poi.price', '>=', 50000)
    ->orderBy('po.date')
    ->get(['po.number','po.date','poi.quantity','poi.unit_id','poi.price','poi.total','po.created_by']);
foreach ($rows as $p) {
    echo "{$p->number} {$p->date} qty={$p->quantity} ".uname($p->unit_id)." price={$p->price} total={$p->total} by=".u($p->created_by)."\n";
}
if ($rows->isEmpty()) echo "(none)\n";

// For Ayam first bad transfer: dump transfer source warehouse saldo / GR
echo "\n=== AYAM first inflated warehouse_transfer #1940 ===\n";
$t = DB::table('warehouse_transfers')->where('id', 1940)->first();
if ($t) {
    echo "transfer date=".($t->transfer_date ?? $t->date ?? '-')." from=".($t->from_warehouse_id ?? '-')." to=".($t->to_warehouse_id ?? '-')." created_by=".u($t->created_by ?? null)." status=".($t->status ?? '-')." number=".($t->number ?? $t->transfer_number ?? '-')."\n";
}
$ti = DB::table('warehouse_transfer_items')->where('warehouse_transfer_id', 1940)->where('item_id', 53052)->first();
if ($ti) {
    echo "item qty=".($ti->qty ?? $ti->quantity ?? '?')." unit=".uname($ti->unit_id ?? null)." cost=".($ti->cost ?? $ti->unit_cost ?? '-')."\n";
}

// Tomat: cards around GR 14402
echo "\n=== TOMAT cards around GR14402 ===\n";
$around = DB::table('food_inventory_cards')
    ->where('inventory_item_id', 5544)
    ->where('warehouse_id', 1)
    ->whereBetween('id', [680000, 700000])
    ->orderBy('id')
    ->limit(30)
    ->get(['id','date','reference_type','reference_id','in_qty_medium','out_qty_medium','cost_per_medium','value_in','saldo_qty_medium','saldo_value']);
foreach ($around as $c) {
    $mac = $c->saldo_qty_medium > 0 ? round((float)$c->saldo_value/(float)$c->saldo_qty_medium,2) : 0;
    echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} cost={$c->cost_per_medium} in={$c->in_qty_medium} out={$c->out_qty_medium} saldo_m={$c->saldo_qty_medium} saldo_v={$c->saldo_value} mac={$mac}\n";
}
