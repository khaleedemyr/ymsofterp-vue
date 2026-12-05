<?php

/**
 * Tambah item_availabilities region_id=11 untuk semua item category_id=68
 * yang belum punya availability region 11.
 *
 * Usage:
 *   php _tmp_add_cat68_avail_region11.php           # dry-run
 *   php _tmp_add_cat68_avail_region11.php --apply
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$apply = in_array('--apply', $argv, true);
$categoryId = 68;
$regionId = 11;

echo "=== Add availability region {$regionId} for category {$categoryId} ===\n";
echo "mode=" . ($apply ? 'APPLY' : 'DRY-RUN') . "\n";
echo "db=" . DB::connection()->getDatabaseName() . "\n\n";

$cols = Schema::getColumnListing('item_availabilities');
echo "item_availabilities columns: " . implode(', ', $cols) . "\n\n";

$items = DB::table('items')
    ->where('category_id', $categoryId)
    ->orderBy('id')
    ->get(['id', 'sku', 'name', 'status']);

echo "items=" . $items->count() . "\n";

$already = [];
$toInsert = [];

foreach ($items as $item) {
    $exists = DB::table('item_availabilities')
        ->where('item_id', $item->id)
        ->where('availability_type', 'region')
        ->where('region_id', $regionId)
        ->exists();

    if ($exists) {
        $already[] = $item;
        continue;
    }

    $row = [
        'item_id' => $item->id,
        'availability_type' => 'region',
        'region_id' => $regionId,
        'outlet_id' => null,
    ];

    // optional timestamps if columns exist
    if (in_array('created_at', $cols, true)) {
        $row['created_at'] = now();
    }
    if (in_array('updated_at', $cols, true)) {
        $row['updated_at'] = now();
    }

    $toInsert[] = ['item' => $item, 'row' => $row];
}

echo "already_have_region_{$regionId}=" . count($already) . "\n";
echo "will_insert=" . count($toInsert) . "\n\n";

if (count($toInsert) > 0) {
    echo "Sample to insert (max 15):\n";
    foreach (array_slice($toInsert, 0, 15) as $x) {
        $i = $x['item'];
        echo "  #{$i->id} {$i->sku} {$i->name}\n";
    }
    if (count($toInsert) > 15) {
        echo "  ... +" . (count($toInsert) - 15) . " more\n";
    }
}

if (!$apply) {
    echo "\nDry-run only. Jalankan ulang dengan --apply untuk insert.\n";
    exit(0);
}

DB::beginTransaction();
try {
    $nowBatch = [];
    foreach ($toInsert as $x) {
        $nowBatch[] = $x['row'];
        if (count($nowBatch) >= 200) {
            DB::table('item_availabilities')->insert($nowBatch);
            $nowBatch = [];
        }
    }
    if ($nowBatch) {
        DB::table('item_availabilities')->insert($nowBatch);
    }
    DB::commit();
} catch (Throwable $e) {
    DB::rollBack();
    fwrite(STDERR, "FAILED: " . $e->getMessage() . "\n");
    exit(1);
}

// verify
$after = DB::table('item_availabilities as ia')
    ->join('items as i', 'i.id', '=', 'ia.item_id')
    ->where('i.category_id', $categoryId)
    ->where('ia.availability_type', 'region')
    ->where('ia.region_id', $regionId)
    ->distinct('i.id')
    ->count('i.id');

echo "\nDONE. items_with_region_{$regionId}_availability_now={$after}/{$items->count()}\n";
