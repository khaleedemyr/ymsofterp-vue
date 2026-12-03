<?php
/**
 * Fix Tomat polluted MAC/serial/DO/GSR.
 * HPP target = 16000/kg (PO terkini), cost_small = 16
 * Sell DO = FO per DO bila ada, else 18000 (16000*1.12)
 */
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$dryRun = !in_array('--apply', $argv ?? [], true);
$itemId = 53120;
$invId = 5544;
$costMedium = 16000.0;
$costSmall = 16.0;
$costLarge = 16000.0;
$defaultSell = 18000.0;
$serialThr = 50000.0;
$doThr = 50000.0;

echo $dryRun ? "=== DRY RUN ===\n" : "=== APPLY ===\n";
$log = [];

DB::beginTransaction();
try {
    $serials = DB::table('inventory_item_serials')
        ->where('item_id', $itemId)
        ->where('cost_medium', '>', $serialThr)
        ->get(['id', 'serial_number', 'cost_medium']);
    echo "Serials: ".$serials->count()."\n";
    foreach ($serials as $s) {
        $log[] = "serial #{$s->id} {$s->serial_number} {$s->cost_medium} -> {$costMedium}";
        if (!$dryRun) {
            DB::table('inventory_item_serials')->where('id', $s->id)->update([
                'cost_small' => $costSmall,
                'cost_medium' => $costMedium,
                'cost_large' => $costLarge,
                'updated_at' => now(),
            ]);
        }
    }

    $stocks = DB::table('food_inventory_stocks')->where('inventory_item_id', $invId)->get();
    foreach ($stocks as $st) {
        $off = (float)$st->last_cost_medium > $serialThr
            || ($costMedium > 0 && abs((float)$st->last_cost_medium - $costMedium) / $costMedium > 0.5);
        if (!$off) continue;
        $log[] = "stock wh={$st->warehouse_id} last_m={$st->last_cost_medium} -> {$costMedium}";
        if (!$dryRun) {
            DB::table('food_inventory_stocks')->where('id', $st->id)->update([
                'last_cost_small' => $costSmall,
                'last_cost_medium' => $costMedium,
                'last_cost_large' => $costLarge,
                'updated_at' => now(),
            ]);
        }
        $qtyM = (float)$st->qty_medium;
        if ($qtyM > 0) {
            $latest = DB::table('food_inventory_cards')
                ->where('inventory_item_id', $invId)
                ->where('warehouse_id', $st->warehouse_id)
                ->orderByDesc('id')->first();
            if ($latest) {
                $newV = round($qtyM * $costMedium, 2);
                $log[] = "card #{$latest->id} saldo_v {$latest->saldo_value} -> {$newV}";
                if (!$dryRun) {
                    DB::table('food_inventory_cards')->where('id', $latest->id)->update([
                        'saldo_value' => $newV,
                        'cost_per_small' => $costSmall,
                        'cost_per_medium' => $costMedium,
                        'cost_per_large' => $costLarge,
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    $dois = DB::table('delivery_order_items as doi')
        ->join('delivery_orders as d', 'd.id', '=', 'doi.delivery_order_id')
        ->where('doi.item_id', $itemId)
        ->where('doi.unit_price', '>', $doThr)
        ->get(['doi.id', 'd.number', 'd.floor_order_id', 'doi.unit_price', 'doi.qty_packing_list']);
    echo "DO items: ".$dois->count()."\n";
    foreach ($dois as $doi) {
        $foPrice = DB::table('food_floor_order_items')
            ->where('floor_order_id', $doi->floor_order_id)
            ->where('item_id', $itemId)
            ->value('price');
        $sell = $foPrice && (float)$foPrice > 0 ? (float)$foPrice : $defaultSell;
        $log[] = "DO {$doi->number} doi#{$doi->id} {$doi->unit_price} -> {$sell}";
        if (!$dryRun) {
            DB::table('delivery_order_items')->where('id', $doi->id)->update([
                'unit_price' => $sell,
                'updated_at' => now(),
            ]);
        }
    }

    $gsrs = DB::table('outlet_serial_receive_items as si')
        ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
        ->where('si.item_id', $itemId)
        ->where(function ($q) use ($doThr) {
            $q->where('si.unit_price', '>', $doThr)->orWhere('si.cost_small', '>', 50);
        })
        ->get(['si.id', 'h.number', 'si.unit_price', 'si.cost_small', 'si.delivery_order_id']);
    echo "GSR items: ".$gsrs->count()."\n";
    foreach ($gsrs as $g) {
        $foPrice = null;
        if ($g->delivery_order_id) {
            $foId = DB::table('delivery_orders')->where('id', $g->delivery_order_id)->value('floor_order_id');
            if ($foId) {
                $foPrice = DB::table('food_floor_order_items')
                    ->where('floor_order_id', $foId)->where('item_id', $itemId)->value('price');
            }
        }
        $sell = $foPrice && (float)$foPrice > 0 ? (float)$foPrice : $defaultSell;
        $cs = $sell / 1000.0;
        $log[] = "GSR {$g->number} si#{$g->id} up={$g->unit_price} cs={$g->cost_small} -> up={$sell} cs={$cs}";
        if (!$dryRun) {
            DB::table('outlet_serial_receive_items')->where('id', $g->id)->update([
                'unit_price' => $sell,
                'cost_small' => $cs,
                'cost_source' => 'auto_fgr_12pct',
                'updated_at' => now(),
            ]);
        }
    }

    if ($dryRun) {
        DB::rollBack();
        echo "DRY RUN done\n";
    } else {
        DB::commit();
        echo "COMMITTED\n";
    }
    echo "\nLOG (".count($log)."):\n";
    foreach ($log as $l) echo $l."\n";
} catch (Throwable $e) {
    DB::rollBack();
    echo "ERROR: ".$e->getMessage()."\n";
    exit(1);
}
