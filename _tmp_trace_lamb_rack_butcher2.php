<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$wholeId = 79360;
$whole = DB::table('items')->where('id', $wholeId)->first();
echo "WHOLE #{$whole->id} {$whole->name}\n";
echo "units small={$whole->small_unit_id} med={$whole->medium_unit_id} large={$whole->large_unit_id} convS={$whole->small_conversion_qty} convM={$whole->medium_conversion_qty}\n";

// How create page finds PCS options for a whole item
echo "\n=== Schema clues for PCS mapping ===\n";
foreach (['item_butchers', 'butcher_process_items', 'butcher_process_item_details', 'food_inventory_items', 'food_inventory_stocks'] as $t) {
    if (Schema::hasTable($t)) {
        echo "$t: " . implode(', ', Schema::getColumnListing($t)) . "\n";
    }
}

// Search controller for how pcs list is loaded
echo "\n=== Recent GR containing Whole Lamb Rack ===\n";
$grItems = DB::table('food_good_receive_items as gri')
    ->join('food_good_receives as gr', 'gr.id', '=', 'gri.good_receive_id')
    ->where('gri.item_id', $wholeId)
    ->orderByDesc('gr.id')
    ->limit(10)
    ->get(['gr.id as gr_id', 'gr.number', 'gr.receive_date', 'gri.id as gri_id', 'gri.qty_received', 'gri.unit_id']);
foreach ($grItems as $r) {
    echo "GR#{$r->gr_id} {$r->number} date={$r->receive_date} qty={$r->qty_received} unit={$r->unit_id}\n";
}

echo "\n=== Items with name like Lamb (potential PCS) ===\n";
$pcsCandidates = DB::table('items')
    ->where(function ($q) {
        $q->where('name', 'like', '%Lamb%')
            ->orWhere('name', 'like', '%lamb%');
    })
    ->orderBy('name')
    ->get(['id', 'sku', 'name', 'status']);
foreach ($pcsCandidates as $p) {
    $inv = DB::table('food_inventory_items')->where('item_id', $p->id)->first();
    echo "#{$p->id} {$p->name} status={$p->status} inv=" . ($inv ? $inv->id : 'MISSING') . "\n";
}

echo "\n=== FK on food_inventory_stocks.inventory_item_id ===\n";
$fks = DB::select("
    SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'food_inventory_stocks'
      AND REFERENCED_TABLE_NAME IS NOT NULL
");
foreach ($fks as $fk) {
    echo "{$fk->CONSTRAINT_NAME}: {$fk->COLUMN_NAME} -> {$fk->REFERENCED_TABLE_NAME}.{$fk->REFERENCED_COLUMN_NAME}\n";
}

echo "\n=== butcher_process_item_details columns / nullability ===\n";
foreach (DB::select('SHOW COLUMNS FROM butcher_process_item_details') as $c) {
    echo "{$c->Field}\t{$c->Type}\tnull={$c->Null}\tdefault=" . var_export($c->Default, true) . "\n";
}

echo "\n=== Scan laravel.log for butcher errors (last 800KB) ===\n";
$log = storage_path('logs/laravel.log');
$fp = fopen($log, 'r');
$size = filesize($log);
fseek($fp, max(0, $size - 800000));
$chunk = stream_get_contents($fp);
fclose($fp);
foreach (['ButcherProcess store error', 'BUTCHER STORE: ERROR', 'SQLSTATE', 'Whole Lamb'] as $needle) {
    echo "$needle count=" . substr_count($chunk, $needle) . "\n";
}
if (preg_match_all('/local\.ERROR:.*?ButcherProcess.*?(?:\n.*?)+?(?=\\[\\d{4}|\\z)/s', $chunk, $m)) {
    foreach (array_slice($m[0], -3) as $hit) {
        echo "----\n" . substr($hit, 0, 1200) . "\n";
    }
}
