<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "food_good_receives cols: " . implode(', ', Schema::getColumnListing('food_good_receives')) . "\n\n";

$wholeId = 79360;

// PCS items typically is_pcs=1
echo "=== Lamb-related items + is_pcs + inventory ===\n";
$hasIsPcs = Schema::hasColumn('items', 'is_pcs');
$rows = DB::table('items')
    ->where(function ($q) {
        $q->where('name', 'like', '%Lamb%')->orWhere('name', 'like', '%lamb%');
    })
    ->orderBy('name')
    ->get();
foreach ($rows as $p) {
    $inv = DB::table('food_inventory_items')->where('item_id', $p->id)->first();
    $isPcs = $hasIsPcs ? ($p->is_pcs ?? '-') : 'n/a';
    echo "#{$p->id} [is_pcs={$isPcs}] {$p->name} status={$p->status} inv=" . ($inv ? $inv->id : 'MISSING') . " smallConv={$p->small_conversion_qty}\n";
}

echo "\n=== Recent butcher_process with whole lamb rack ===\n";
$hist = DB::table('butcher_process_items as bpi')
    ->join('butcher_processes as bp', 'bp.id', '=', 'bpi.butcher_process_id')
    ->where('bpi.whole_item_id', $wholeId)
    ->orderByDesc('bp.id')
    ->limit(5)
    ->get(['bp.id', 'bp.number', 'bp.process_date', 'bpi.pcs_item_id', 'bpi.pcs_qty', 'bpi.unit_id']);
foreach ($hist as $h) {
    echo "BP#{$h->id} {$h->number} date={$h->process_date} pcs={$h->pcs_item_id} qty={$h->pcs_qty}\n";
}

echo "\n=== Simulate firstOrCreate fail if PCS missing inventory ===\n";
// pick a few PCS-looking names that user might choose
$pcsNames = DB::table('items')
    ->where('name', 'like', '%Lamb Rack%')
    ->get(['id', 'name', 'is_pcs']);
foreach ($pcsNames as $p) {
    $inv = DB::table('food_inventory_items')->where('item_id', $p->id)->first();
    echo "#{$p->id} {$p->name} is_pcs=" . ($p->is_pcs ?? 'null') . " inv=" . ($inv ? $inv->id : 'MISSING') . "\n";
}

// Check certificates table
echo "\n=== butcher_halal_certificates cols ===\n";
if (Schema::hasTable('butcher_halal_certificates')) {
    foreach (DB::select('SHOW COLUMNS FROM butcher_halal_certificates') as $c) {
        echo "{$c->Field}\t{$c->Type}\tnull={$c->Null}\n";
    }
}

// Check if food_inventory_cost_histories requires inventory_item_id NOT NULL
echo "\n=== food_inventory_cost_histories inventory_item_id null? ===\n";
$col = collect(DB::select("SHOW COLUMNS FROM food_inventory_cost_histories LIKE 'inventory_item_id'"))->first();
print_r($col);

echo "\n=== food_inventory_cards inventory_item_id null? ===\n";
$col2 = collect(DB::select("SHOW COLUMNS FROM food_inventory_cards LIKE 'inventory_item_id'"))->first();
print_r($col2);
