<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function u($id) {
    if (!$id) return '-';
    $n = DB::table('users')->where('id', $id)->value('nama_lengkap');
    return $n ? "{$n} (#{$id})" : "#{$id}";
}
function uname($id) {
    return $id ? (DB::table('units')->where('id', $id)->value('name') ?: $id) : '-';
}
function dumpApprovals($poId) {
    $po = DB::table('purchase_order_foods')->where('id', $poId)->first();
    echo "  PO created_by=".u($po->created_by)." at {$po->created_at}\n";
    if (Schema::hasTable('purchase_order_food_approval_flows')) {
        $flows = DB::table('purchase_order_food_approval_flows as af')
            ->leftJoin('users as us', 'us.id', '=', 'af.approver_id')
            ->where('af.purchase_order_food_id', $poId)
            ->orderBy('af.approval_level')->get(['af.*','us.nama_lengkap']);
        foreach ($flows as $f) {
            echo "  L{$f->approval_level} {$f->nama_lengkap} (#{$f->approver_id}) {$f->status} at ".($f->approved_at ?? '-')."\n";
        }
    }
}
function dumpPr($prId) {
    $pr = DB::table('pr_foods')->where('id', $prId)->first();
    if (!$pr) return;
    echo "  PR {$pr->pr_number} requested_by=".u($pr->requested_by)." created={$pr->created_at}\n";
    echo "  PR asst_ssd=".u($pr->assistant_ssd_manager_approved_by)." at ".($pr->assistant_ssd_manager_approved_at ?: '-')."\n";
    echo "  PR ssd=".u($pr->ssd_manager_approved_by)." at ".($pr->ssd_manager_approved_at ?: '-')."\n";
}

// Find container perishable warehouse
$wh = DB::table('warehouses')->where('name', 'like', '%Container%Perish%')->orWhere('name', 'like', '%Container-Perish%')->get(['id','name']);
echo "Warehouses:\n";
foreach ($wh as $w) echo "  #{$w->id} {$w->name}\n";
if ($wh->isEmpty()) {
    $wh = DB::table('warehouses')->where('name', 'like', '%Container%')->get(['id','name']);
    foreach ($wh as $w) echo "  #{$w->id} {$w->name}\n";
}

$containerIds = $wh->pluck('id')->all();
if (empty($containerIds)) {
    // from transfer 767
    $t = DB::table('warehouse_transfers')->where('id', 767)->first();
    echo "transfer 767 cols: ".implode(',', array_keys((array)$t))."\n";
    print_r($t);
    exit;
}

$invAyam = 4567;
echo "\n=== AYAM first MAC>50k on container wh ===\n";
foreach ($containerIds as $wid) {
    echo "-- warehouse {$wid} --\n";
    $cards = DB::table('food_inventory_cards')
        ->where('inventory_item_id', $invAyam)->where('warehouse_id', $wid)
        ->where('saldo_qty_medium', '>', 0)->orderBy('id')->get();
    $prev = null; $shown = 0;
    foreach ($cards as $c) {
        $mac = (float)$c->saldo_value / (float)$c->saldo_qty_medium;
        if ($mac > 50000) {
            if ($prev) {
                $pm = (float)$prev->saldo_value / max(0.0001,(float)$prev->saldo_qty_medium);
                echo "PREV #{$prev->id} {$prev->date} {$prev->reference_type}#{$prev->reference_id} cost={$prev->cost_per_medium} in={$prev->in_qty_medium} vin={$prev->value_in} saldo_m={$prev->saldo_qty_medium} saldo_v={$prev->saldo_value} mac=".round($pm,2)."\n";
            }
            echo "BAD  #{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} cost={$c->cost_per_medium} in={$c->in_qty_medium} vin={$c->value_in} saldo_m={$c->saldo_qty_medium} saldo_v={$c->saldo_value} mac=".round($mac,2)." {$c->description}\n";
            if ($c->reference_type === 'good_receive') {
                $gr = DB::table('food_good_receives')->where('id', $c->reference_id)->first();
                $gi = DB::table('food_good_receive_items')->where('good_receive_id', $c->reference_id)->where('item_id', 53052)->first();
                echo "  GR ".($gr->gr_number ?? '?')." po_id={$gr->po_id} by=".u($gr->created_by ?? null)."\n";
                if ($gi && $gi->po_item_id) {
                    $poi = DB::table('purchase_order_food_items')->where('id', $gi->po_item_id)->first();
                    $po = DB::table('purchase_order_foods')->where('id', $poi->purchase_order_food_id)->first();
                    echo "  PO {$po->number} qty={$poi->quantity} ".uname($poi->unit_id)." price={$poi->price} total={$poi->total}\n";
                    dumpApprovals($po->id);
                    if ($poi->pr_food_item_id) {
                        $pri = DB::table('pr_food_items')->where('id', $poi->pr_food_item_id)->first();
                        if ($pri) dumpPr($pri->pr_food_id);
                    }
                }
            }
            $shown++;
            if ($shown >= 3) break;
        }
        $prev = $c;
    }
    if ($shown === 0) echo "(no jump)\n";
}

// Tomat: first jump Oct 2025 - what happened between GR2564 and DO8962?
echo "\n=== TOMAT cards between GR2564 and DO8962 ===\n";
$mid = DB::table('food_inventory_cards')
    ->where('inventory_item_id', 5544)->where('warehouse_id', 1)
    ->where('id', '>=', 110279)->where('id', '<=', 110748)
    ->orderBy('id')->get(['id','date','reference_type','reference_id','in_qty_medium','out_qty_medium','cost_per_medium','value_in','value_out','saldo_qty_medium','saldo_value','description']);
foreach ($mid as $c) {
    $mac = $c->saldo_qty_medium > 0 ? round((float)$c->saldo_value/(float)$c->saldo_qty_medium,2) : 0;
    echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} cost={$c->cost_per_medium} in={$c->in_qty_medium} out={$c->out_qty_medium} vin={$c->value_in} vout={$c->value_out} saldo_m={$c->saldo_qty_medium} saldo_v={$c->saldo_value} mac={$mac} {$c->description}\n";
}

// Gula same between GR2462 and DO8704
echo "\n=== GULA cards between GR2462 and DO8704 ===\n";
$mid = DB::table('food_inventory_cards')
    ->where('inventory_item_id', 4992)->where('warehouse_id', 1)
    ->where('id', '>=', 105183)->where('id', '<=', 108523)
    ->orderBy('id')->get(['id','date','reference_type','reference_id','in_qty_medium','out_qty_medium','cost_per_medium','value_in','value_out','saldo_qty_medium','saldo_value','description']);
foreach ($mid as $c) {
    $mac = $c->saldo_qty_medium > 0 ? round((float)$c->saldo_value/(float)$c->saldo_qty_medium,2) : 0;
    echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} cost={$c->cost_per_medium} in={$c->in_qty_medium} out={$c->out_qty_medium} vin={$c->value_in} vout={$c->value_out} saldo_m={$c->saldo_qty_medium} saldo_v={$c->saldo_value} mac={$mac} {$c->description}\n";
}

// Tomat spike ~508k - max cost_per_medium IN or last_cost
echo "\n=== TOMAT max cost_per_medium cards ===\n";
$max = DB::table('food_inventory_cards')->where('inventory_item_id',5544)->where('warehouse_id',1)
    ->orderByDesc('cost_per_medium')->limit(5)
    ->get(['id','date','reference_type','reference_id','cost_per_medium','in_qty_medium','out_qty_medium','saldo_qty_medium','saldo_value']);
foreach ($max as $c) {
    $mac = $c->saldo_qty_medium > 0 ? round((float)$c->saldo_value/(float)$c->saldo_qty_medium,2) : 0;
    echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} cost={$c->cost_per_medium} in={$c->in_qty_medium} out={$c->out_qty_medium} saldo_m={$c->saldo_qty_medium} saldo_v={$c->saldo_value} mac={$mac}\n";
}

// stock last_cost
$st = DB::table('food_inventory_stocks')->where('inventory_item_id',5544)->where('warehouse_id',1)->first();
if ($st) echo "Tomat stock last_cost_medium=".($st->last_cost_medium ?? '-')." qty=".($st->qty_medium ?? '-')."\n";
$st = DB::table('food_inventory_stocks')->where('inventory_item_id',4567)->where('warehouse_id',1)->first();
if ($st) echo "Ayam stock last_cost_medium=".($st->last_cost_medium ?? '-')." qty=".($st->qty_medium ?? '-')."\n";
$st = DB::table('food_inventory_stocks')->where('inventory_item_id',4992)->where('warehouse_id',1)->first();
if ($st) echo "Gula stock last_cost_medium=".($st->last_cost_medium ?? '-')." qty=".($st->qty_medium ?? '-')."\n";
