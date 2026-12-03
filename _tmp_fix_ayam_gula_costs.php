<?php
/**
 * Fix polluted MAC/costs for Ayam Pejantan + Gula Merah:
 * - inventory_item_serials cost_*
 * - food_inventory_stocks last_cost_*
 * - food_inventory_cards current saldo_value (latest card per warehouse)
 * - delivery_order_items.unit_price (locked bad print prices)
 * - outlet_serial_receive_items only if unit_price/cost clearly polluted
 *
 * Target HPP from latest central GR:
 *   Ayam = 35000 / ekor
 *   Gula = 25000 / kg (cost_small = 25 / gram)
 * Target sell (align FO/GSR existing):
 *   Ayam = 39300
 *   Gula = 28100
 */
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$dryRun = !in_array('--apply', $argv ?? [], true);

$targets = [
    53052 => [
        'name' => 'Ayam Pejantan',
        'inv_id' => 4567,
        'cost_medium' => 35000.0,
        'cost_small' => 35000.0,
        'cost_large' => 35000.0,
        'sell_unit_price' => 39300.0,
        'serial_cost_threshold' => 50000.0,
        'do_price_threshold' => 55000.0,
        'gsr_unit_threshold' => 55000.0,
        // ayam: cost_small == cost_medium
        'gsr_cost_small_threshold' => 50000.0,
        'gsr_cost_small_target' => 39300.0, // GSR stores sell cost_small for auto
    ],
    52369 => [
        'name' => 'Gula Merah',
        'inv_id' => 4992,
        'cost_medium' => 25000.0,
        'cost_small' => 25.0,
        'cost_large' => 25000.0,
        'sell_unit_price' => 28100.0,
        'serial_cost_threshold' => 40000.0,
        'do_price_threshold' => 40000.0,
        'gsr_unit_threshold' => 40000.0,
        'gsr_cost_small_threshold' => 40.0, // >40/g means polluted medium>40k
        'gsr_cost_small_target' => 28.1, // 28100/1000
    ],
];

echo $dryRun ? "=== DRY RUN (pass --apply to write) ===\n" : "=== APPLYING FIXES ===\n";

$log = [];

DB::beginTransaction();
try {
    foreach ($targets as $itemId => $t) {
        echo "\n---- {$t['name']} ({$itemId}) ----\n";

        // 1) Serials
        $serials = DB::table('inventory_item_serials')
            ->where('item_id', $itemId)
            ->where('cost_medium', '>', $t['serial_cost_threshold'])
            ->get(['id', 'serial_number', 'cost_small', 'cost_medium', 'cost_large', 'is_received']);
        echo "Serials to fix: ".$serials->count()."\n";
        foreach ($serials as $s) {
            $log[] = "serial #{$s->id} {$s->serial_number} {$s->cost_medium} -> {$t['cost_medium']}";
            if (!$dryRun) {
                DB::table('inventory_item_serials')->where('id', $s->id)->update([
                    'cost_small' => $t['cost_small'],
                    'cost_medium' => $t['cost_medium'],
                    'cost_large' => $t['cost_large'],
                    'updated_at' => now(),
                ]);
            }
        }

        // 2) Stocks where last_cost_medium polluted OR any warehouse with qty
        $stocks = DB::table('food_inventory_stocks')
            ->where('inventory_item_id', $t['inv_id'])
            ->where(function ($q) use ($t) {
                $q->where('last_cost_medium', '>', $t['serial_cost_threshold'])
                  ->orWhere('qty_medium', '>', 0)
                  ->orWhere('qty_small', '>', 0);
            })
            ->get();
        echo "Stocks to review: ".$stocks->count()."\n";
        foreach ($stocks as $st) {
            $need = (float)$st->last_cost_medium > $t['serial_cost_threshold']
                || abs((float)$st->last_cost_medium - $t['cost_medium']) > 1;
            // Only force-fix if polluted or clearly off from target by >20%
            $off = $t['cost_medium'] > 0 && abs((float)$st->last_cost_medium - $t['cost_medium']) / $t['cost_medium'] > 0.2;
            if ((float)$st->last_cost_medium > $t['serial_cost_threshold'] || $off) {
                $log[] = "stock wh={$st->warehouse_id} last_m={$st->last_cost_medium} -> {$t['cost_medium']} qty_m={$st->qty_medium}";
                if (!$dryRun) {
                    DB::table('food_inventory_stocks')->where('id', $st->id)->update([
                        'last_cost_small' => $t['cost_small'],
                        'last_cost_medium' => $t['cost_medium'],
                        'last_cost_large' => $t['cost_large'],
                        'updated_at' => now(),
                    ]);
                }

                // Fix latest card saldo_value for this warehouse if qty>0
                $qtyM = (float)$st->qty_medium;
                if ($qtyM > 0) {
                    $latest = DB::table('food_inventory_cards')
                        ->where('inventory_item_id', $t['inv_id'])
                        ->where('warehouse_id', $st->warehouse_id)
                        ->orderByDesc('id')
                        ->first();
                    if ($latest) {
                        $newSaldoV = round($qtyM * $t['cost_medium'], 2);
                        $log[] = "card #{$latest->id} wh={$st->warehouse_id} saldo_v {$latest->saldo_value} -> {$newSaldoV} (qty={$qtyM})";
                        if (!$dryRun) {
                            DB::table('food_inventory_cards')->where('id', $latest->id)->update([
                                'saldo_value' => $newSaldoV,
                                'cost_per_small' => $t['cost_small'],
                                'cost_per_medium' => $t['cost_medium'],
                                'cost_per_large' => $t['cost_large'],
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        }

        // 3) DO unit_price
        $dois = DB::table('delivery_order_items as doi')
            ->join('delivery_orders as d', 'd.id', '=', 'doi.delivery_order_id')
            ->where('doi.item_id', $itemId)
            ->where('doi.unit_price', '>', $t['do_price_threshold'])
            ->get(['doi.id', 'd.number', 'doi.unit_price', 'doi.qty_packing_list']);
        echo "DO items to fix: ".$dois->count()."\n";
        foreach ($dois as $doi) {
            $log[] = "DO {$doi->number} doi#{$doi->id} unit_price {$doi->unit_price} -> {$t['sell_unit_price']}";
            if (!$dryRun) {
                DB::table('delivery_order_items')->where('id', $doi->id)->update([
                    'unit_price' => $t['sell_unit_price'],
                    'updated_at' => now(),
                ]);
            }
        }

        // 4) GSR if polluted (should be rare — already correct for Tempayan)
        $gsrQ = DB::table('outlet_serial_receive_items as si')
            ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
            ->where('si.item_id', $itemId)
            ->where(function ($q) use ($t) {
                $q->where('si.unit_price', '>', $t['gsr_unit_threshold'])
                  ->orWhere('si.cost_small', '>', $t['gsr_cost_small_threshold']);
            });
        $gsrs = $gsrQ->get(['si.id', 'h.number', 'si.unit_price', 'si.cost_small', 'si.delivery_order_number']);
        echo "GSR items to fix: ".$gsrs->count()."\n";
        foreach ($gsrs as $g) {
            $log[] = "GSR {$g->number} si#{$g->id} up={$g->unit_price} cs={$g->cost_small} -> up={$t['sell_unit_price']} cs={$t['gsr_cost_small_target']}";
            if (!$dryRun) {
                DB::table('outlet_serial_receive_items')->where('id', $g->id)->update([
                    'unit_price' => $t['sell_unit_price'],
                    'cost_small' => $t['gsr_cost_small_target'],
                    'updated_at' => now(),
                ]);
            }
        }
    }

    // 5) Verify FO prices for Tempayan RO remain as sell anchors
    echo "\n---- FO check RO-20261201-A548 ----\n";
    $fo = DB::table('food_floor_orders')->where('order_number', 'RO-20261201-A548')->first();
    if ($fo) {
        $fois = DB::table('food_floor_order_items')->where('floor_order_id', $fo->id)->whereIn('item_id', [53052, 52369])->get();
        foreach ($fois as $fi) {
            echo "FO item {$fi->item_id} price={$fi->price}\n";
        }
    }

    if ($dryRun) {
        DB::rollBack();
        echo "\nDRY RUN complete — no writes. Re-run with --apply to commit.\n";
    } else {
        DB::commit();
        echo "\nCOMMITTED.\n";
    }

    echo "\n=== CHANGE LOG (".count($log).") ===\n";
    foreach ($log as $line) {
        echo $line."\n";
    }
} catch (Throwable $e) {
    DB::rollBack();
    echo "ERROR: ".$e->getMessage()."\n".$e->getTraceAsString()."\n";
    exit(1);
}
