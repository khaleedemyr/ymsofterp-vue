<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== Find Whole Lamb Rack / Lamb Rack items ===\n";
$items = DB::table('items')
    ->where('name', 'like', '%lamb%rack%')
    ->orWhere('name', 'like', '%Lamb Rack%')
    ->orderBy('id')
    ->get(['id', 'sku', 'name', 'status', 'small_unit_id', 'medium_unit_id', 'large_unit_id', 'small_conversion_qty', 'medium_conversion_qty']);

foreach ($items as $i) {
    echo "#{$i->id} {$i->sku} | {$i->name} | status={$i->status} smallConv={$i->small_conversion_qty} medConv={$i->medium_conversion_qty}\n";
    $inv = DB::table('food_inventory_items')->where('item_id', $i->id)->first();
    echo "  food_inventory_item: " . ($inv ? "id={$inv->id}" : 'MISSING') . "\n";
    $butcherLinks = DB::table('item_butchers')->where('whole_item_id', $i->id)->orWhere('pcs_item_id', $i->id)->get();
    // check actual columns
}

echo "\n=== item_butchers columns ===\n";
if (Schema::hasTable('item_butchers')) {
    echo implode(', ', Schema::getColumnListing('item_butchers')) . "\n";
    $links = DB::table('item_butchers')
        ->whereIn('whole_item_id', $items->pluck('id'))
        ->orWhereIn('pcs_item_id', $items->pluck('id'))
        ->get();
    foreach ($links as $l) {
        echo json_encode($l) . "\n";
    }
} else {
    echo "table item_butchers missing\n";
    // try item_butcher
    foreach (['item_butcher', 'butcher_items', 'item_butcher_maps'] as $t) {
        if (Schema::hasTable($t)) echo "found alt table {$t}\n";
    }
}

echo "\n=== Recent butcher store errors in laravel.log (tail scan) ===\n";
$log = storage_path('logs/laravel.log');
if (is_file($log)) {
    $fp = fopen($log, 'r');
    $size = filesize($log);
    fseek($fp, max(0, $size - 500000));
    $chunk = stream_get_contents($fp);
    fclose($fp);
    preg_match_all('/ButcherProcess store error.*?(?=\n\[|\z)/s', $chunk, $m);
    $hits = $m[0] ?? [];
    echo 'matches=' . count($hits) . "\n";
    foreach (array_slice($hits, -5) as $h) {
        echo substr($h, 0, 800) . "\n---\n";
    }
    preg_match_all('/BUTCHER STORE: ERROR proses item.*?(?=\n\[|\z)/s', $chunk, $m2);
    $hits2 = $m2[0] ?? [];
    echo 'item_error_matches=' . count($hits2) . "\n";
    foreach (array_slice($hits2, -5) as $h) {
        echo substr($h, 0, 800) . "\n---\n";
    }
}
