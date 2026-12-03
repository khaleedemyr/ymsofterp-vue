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
function supplier($id) {
    if (!$id) return '-';
    foreach (['suppliers','tbl_data_supplier','food_suppliers'] as $t) {
        if (!Schema::hasTable($t)) continue;
        $cols = Schema::getColumnListing($t);
        $nameCol = collect($cols)->first(fn($c) => preg_match('/nama|name/i', $c));
        $idCol = in_array('id', $cols) ? 'id' : (in_array('id_supplier', $cols) ? 'id_supplier' : null);
        if (!$idCol || !$nameCol) continue;
        $n = DB::table($t)->where($idCol, $id)->value($nameCol);
        if ($n) return "{$n} (#{$id})";
    }
    return "#{$id}";
}

function dumpApprovals($poId) {
    echo "  PO approvals (legacy cols):\n";
    $po = DB::table('purchase_order_foods')->where('id', $poId)->first();
    echo "    created_by=".u($po->created_by)." at {$po->created_at}\n";
    echo "    purchasing_manager=".u($po->purchasing_manager_approved_by)." at ".($po->purchasing_manager_approved_at ?: '-')." note=".($po->purchasing_manager_note ?: '-')."\n";
    echo "    gm_finance=".u($po->gm_finance_approved_by)." at ".($po->gm_finance_approved_at ?: '-')." note=".($po->gm_finance_note ?: '-')."\n";
    if (Schema::hasTable('purchase_order_food_approval_flows')) {
        $flows = DB::table('purchase_order_food_approval_flows as af')
            ->leftJoin('users as us', 'us.id', '=', 'af.approver_id')
            ->where('af.purchase_order_food_id', $poId)
            ->orderBy('af.approval_level')
            ->get(['af.*', 'us.nama_lengkap']);
        echo "  PO approval flows:\n";
        foreach ($flows as $f) {
            echo "    L{$f->approval_level} {$f->nama_lengkap} (#{$f->approver_id}) status={$f->status} approved_at=".($f->approved_at ?? '-')." rejected_at=".($f->rejected_at ?? '-')." notes=".($f->notes ?? '-')."\n";
        }
    }
}

function dumpPr($prId) {
    $pr = DB::table('pr_foods')->where('id', $prId)->first();
    if (!$pr) { echo "  PR not found\n"; return; }
    echo "  PR {$pr->pr_number} id={$pr->id} tanggal={$pr->tanggal} status={$pr->status}\n";
    echo "    requested_by=".u($pr->requested_by)." created_at={$pr->created_at}\n";
    echo "    assistant_ssd=".u($pr->assistant_ssd_manager_approved_by)." at ".($pr->assistant_ssd_manager_approved_at ?: '-')." note=".($pr->assistant_ssd_manager_note ?: '-')."\n";
    echo "    ssd_manager=".u($pr->ssd_manager_approved_by)." at ".($pr->ssd_manager_approved_at ?: '-')." note=".($pr->ssd_manager_note ?: '-')."\n";
    echo "    vice_coo=".u($pr->vice_coo_approved_by)." at ".($pr->vice_coo_approved_at ?: '-')." note=".($pr->vice_coo_note ?: '-')."\n";
}

function traceGr($grId, $itemId, $label) {
    echo "\n---- GR#{$grId} for {$label} ----\n";
    $gr = DB::table('food_good_receives')->where('id', $grId)->first();
    if (!$gr) { echo "GR missing\n"; return; }
    echo "GR number=".($gr->gr_number ?? $gr->number ?? '?')." receive_date={$gr->receive_date} created_at={$gr->created_at} po_id={$gr->po_id} supplier=".supplier($gr->supplier_id)."\n";
    echo "  GR created_by=".u($gr->created_by ?? $gr->received_by ?? null)." status=".($gr->status ?? '-')."\n";

    $gi = DB::table('food_good_receive_items')->where('good_receive_id', $grId)->where('item_id', $itemId)->first();
    if (!$gi) {
        echo "  GR item for this item_id not found; listing all lines:\n";
        $all = DB::table('food_good_receive_items as gi')->leftJoin('items as i','i.id','=','gi.item_id')->where('gi.good_receive_id', $grId)->get(['gi.*','i.name']);
        foreach ($all as $a) {
            echo "    {$a->name} qty_recv={$a->qty_received} unit=".uname($a->unit_id)." po_item={$a->po_item_id}\n";
        }
        return;
    }
    echo "  GR item qty_ordered={$gi->qty_ordered} qty_received={$gi->qty_received} unit=".uname($gi->unit_id)." po_item_id={$gi->po_item_id}\n";

    // card cost for this GR
    $inv = DB::table('food_inventory_items')->where('item_id', $itemId)->value('id');
    $card = DB::table('food_inventory_cards')
        ->where('inventory_item_id', $inv)
        ->where('reference_type', 'good_receive')
        ->where('reference_id', $grId)
        ->first();
    if ($card) {
        echo "  CARD cost_per_medium={$card->cost_per_medium} cost_per_small={$card->cost_per_small} value_in={$card->value_in} in_qty_medium={$card->in_qty_medium} in_qty_small={$card->in_qty_small}\n";
    }

    if (!$gi->po_item_id) { echo "  no po_item_id\n"; return; }
    $poi = DB::table('purchase_order_food_items')->where('id', $gi->po_item_id)->first();
    if (!$poi) { echo "  PO item missing\n"; return; }
    echo "  PO ITEM qty={$poi->quantity} unit=".uname($poi->unit_id)." price={$poi->price} disc={$poi->discount_amount} total={$poi->total} subtotal={$poi->subtotal} pr_food_item_id={$poi->pr_food_item_id}\n";

    $po = DB::table('purchase_order_foods')->where('id', $poi->purchase_order_food_id)->first();
    echo "  PO {$po->number} id={$po->id} date={$po->date} status={$po->status} supplier=".supplier($po->supplier_id)." grand_total={$po->grand_total}\n";
    dumpApprovals($po->id);

    if ($poi->pr_food_item_id) {
        $pri = DB::table('pr_food_items')->where('id', $poi->pr_food_item_id)->first();
        if ($pri) {
            echo "  PR ITEM qty={$pri->qty} unit={$pri->unit} note=".($pri->note ?: '-')." arrival={$pri->arrival_date}\n";
            dumpPr($pri->pr_food_id);
        } else {
            echo "  PR item id={$poi->pr_food_item_id} not found\n";
        }
    } else {
        echo "  No PR linked on PO item (source_type=".($poi->source_type ?? '-')." source_id=".($poi->source_id ?? '-').")\n";
    }
}

// 1) Tomat: first bad GR 14402 cost 100000, and find spike to 508299
echo "========== TOMAT ==========\n";
traceGr(14402, 53120, 'Tomat first cost=100000');

// Find IN card that caused ~508299
$invTomat = 5544;
$spike = DB::table('food_inventory_cards')
    ->where('inventory_item_id', $invTomat)
    ->where('warehouse_id', 1)
    ->where('in_qty_small', '>', 0)
    ->where('cost_per_medium', '>', 200000)
    ->orderBy('id')
    ->limit(5)
    ->get();
echo "\nTomat high-cost IN cards (>200k):\n";
foreach ($spike as $c) {
    echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} cost_m={$c->cost_per_medium} in_m={$c->in_qty_medium} value_in={$c->value_in}\n";
    if ($c->reference_type === 'good_receive') {
        traceGr($c->reference_id, 53120, 'Tomat high cost IN');
    }
}

// Also check GR 14402 PO price unit carefully - maybe price was per pack but qty in kg
$gi = DB::table('food_good_receive_items')->where('good_receive_id', 14402)->where('item_id', 53120)->first();
if ($gi) {
    $poi = DB::table('purchase_order_food_items')->where('id', $gi->po_item_id)->first();
    echo "\nTomat GR14402 unit analysis: GR unit=".uname($gi->unit_id)." PO unit=".uname($poi->unit_id ?? null)." PO price={$poi->price} qty={$poi->quantity}\n";
    echo "Item units: small=".uname(DB::table('items')->where('id',53120)->value('small_unit_id'))." med=".uname(DB::table('items')->where('id',53120)->value('medium_unit_id'))." conv_small=".DB::table('items')->where('id',53120)->value('small_conversion_qty')."\n";
}

// 2) Ayam - find what set last_cost to 132k/179k. Look for any IN with high cost OR stock mutations
echo "\n========== AYAM PEJANTAN ==========\n";
$invAyam = 4567;
$highIn = DB::table('food_inventory_cards')
    ->where('inventory_item_id', $invAyam)
    ->where('warehouse_id', 1)
    ->where(function ($q) {
        $q->where('cost_per_medium', '>', 50000)
          ->orWhere('value_in', '>', 5000000);
    })
    ->orderBy('id')
    ->limit(20)
    ->get(['id','date','reference_type','reference_id','in_qty_medium','out_qty_medium','cost_per_medium','value_in','value_out','saldo_qty_medium','saldo_value','description']);
echo "Ayam cards with cost>50k or value_in>5M:\n";
foreach ($highIn as $c) {
    echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} in={$c->in_qty_medium} out={$c->out_qty_medium} cost={$c->cost_per_medium} vin={$c->value_in} vout={$c->value_out} saldo_v={$c->saldo_value} {$c->description}\n";
}

// Find card just before first 132k DO - maybe stock opname / adjustment
$firstBadOut = DB::table('food_inventory_cards')
    ->where('inventory_item_id', $invAyam)
    ->where('warehouse_id', 1)
    ->where('cost_per_medium', '>', 100000)
    ->orderBy('id')
    ->first();
if ($firstBadOut) {
    echo "\nFirst high-cost Ayam card #{$firstBadOut->id}. Previous 5 cards:\n";
    $prev = DB::table('food_inventory_cards')
        ->where('inventory_item_id', $invAyam)
        ->where('warehouse_id', 1)
        ->where('id', '<', $firstBadOut->id)
        ->orderByDesc('id')
        ->limit(8)
        ->get(['id','date','reference_type','reference_id','in_qty_medium','out_qty_medium','cost_per_medium','value_in','value_out','saldo_qty_medium','saldo_value','description']);
    foreach ($prev as $c) {
        echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} in={$c->in_qty_medium} out={$c->out_qty_medium} cost={$c->cost_per_medium} vin={$c->value_in} vout={$c->value_out} saldo_m={$c->saldo_qty_medium} saldo_v={$c->saldo_value}\n";
    }
    // recent PO/PR for ayam around that date regardless
    echo "\nRecent PO lines for Ayam around Nov 2026:\n";
    $pois = DB::table('purchase_order_food_items as poi')
        ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
        ->where('poi.item_id', 53052)
        ->where('po.date', '>=', '2026-10-01')
        ->orderByDesc('po.date')
        ->limit(10)
        ->get(['po.id','po.number','po.date','po.status','poi.quantity','poi.unit_id','poi.price','poi.total','poi.pr_food_item_id','po.created_by']);
    foreach ($pois as $p) {
        echo "  PO {$p->number} {$p->date} status={$p->status} qty={$p->quantity} ".uname($p->unit_id)." price={$p->price} total={$p->total} by=".u($p->created_by)."\n";
        dumpApprovals($p->id);
        if ($p->pr_food_item_id) {
            $pri = DB::table('pr_food_items')->where('id', $p->pr_food_item_id)->first();
            if ($pri) dumpPr($pri->pr_food_id);
        }
    }
}

// 3) Gula Merah - find high cost IN
echo "\n========== GULA MERAH ==========\n";
$invGula = 4992;
$spike = DB::table('food_inventory_cards')
    ->where('inventory_item_id', $invGula)
    ->where('warehouse_id', 1)
    ->where(function ($q) {
        $q->where('cost_per_medium', '>', 40000)
          ->orWhere(function ($w) {
              $w->where('in_qty_small', '>', 0)->where('value_in', '>', 200000);
          });
    })
    ->orderBy('id')
    ->limit(20)
    ->get(['id','date','reference_type','reference_id','in_qty_medium','out_qty_medium','cost_per_medium','value_in','value_out','saldo_qty_medium','saldo_value','description']);
echo "Gula high cost / high value cards:\n";
foreach ($spike as $c) {
    echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} in={$c->in_qty_medium} out={$c->out_qty_medium} cost={$c->cost_per_medium} vin={$c->value_in} vout={$c->value_out} saldo_v={$c->saldo_value} {$c->description}\n";
}
$first = DB::table('food_inventory_cards')
    ->where('inventory_item_id', $invGula)
    ->where('warehouse_id', 1)
    ->where('cost_per_medium', '>', 40000)
    ->orderBy('id')
    ->first();
if ($first && $first->reference_type === 'good_receive') {
    traceGr($first->reference_id, 52369, 'Gula first high cost');
} elseif ($first) {
    echo "First high cost not GR: {$first->reference_type}#{$first->reference_id}\n";
    $prev = DB::table('food_inventory_cards')
        ->where('inventory_item_id', $invGula)
        ->where('warehouse_id', 1)
        ->where('id', '<=', $first->id)
        ->orderByDesc('id')
        ->limit(10)
        ->get(['id','date','reference_type','reference_id','in_qty_medium','out_qty_medium','cost_per_medium','value_in','saldo_qty_medium','saldo_value']);
    foreach ($prev as $c) {
        echo "#{$c->id} {$c->date} {$c->reference_type}#{$c->reference_id} in={$c->in_qty_medium} out={$c->out_qty_medium} cost={$c->cost_per_medium} vin={$c->value_in} saldo_m={$c->saldo_qty_medium} saldo_v={$c->saldo_value}\n";
        if ($c->reference_type === 'good_receive' && (float)$c->cost_per_medium > 40000) {
            traceGr($c->reference_id, 52369, 'Gula');
        }
    }
}

// Also dump recent PO for gula and tomat around pollution windows
echo "\n========== TOMAT PO with price >= 50000 OR suspicious ==========\n";
$pois = DB::table('purchase_order_food_items as poi')
    ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
    ->where('poi.item_id', 53120)
    ->where(function ($q) {
        $q->where('poi.price', '>=', 50000)
          ->orWhere('poi.total', '>=', 500000);
    })
    ->orderBy('po.date')
    ->limit(20)
    ->get(['po.id','po.number','po.date','po.status','poi.id as poi_id','poi.quantity','poi.unit_id','poi.price','poi.total','poi.pr_food_item_id','po.created_by','po.supplier_id']);
foreach ($pois as $p) {
    echo "PO {$p->number} {$p->date} status={$p->status} qty={$p->quantity} unit=".uname($p->unit_id)." price={$p->price} total={$p->total} supplier=".supplier($p->supplier_id)." by=".u($p->created_by)."\n";
    dumpApprovals($p->id);
    if ($p->pr_food_item_id) {
        $pri = DB::table('pr_food_items')->where('id', $p->pr_food_item_id)->first();
        if ($pri) dumpPr($pri->pr_food_id);
    }
}
