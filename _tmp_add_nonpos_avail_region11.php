<?php

/**
 * Tambah item_availabilities region_id=11 untuk item di category show_pos=0
 * yang belum punya availability region 11.
 *
 * Usage:
 *   php _tmp_add_nonpos_avail_region11.php           # dry-run
 *   php _tmp_add_nonpos_avail_region11.php --apply
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$apply = in_array('--apply', $argv, true);
$regionId = 11;

echo "=== Add availability region {$regionId} for category show_pos=0 ===\n";
echo "mode=" . ($apply ? 'APPLY' : 'DRY-RUN') . "\n";
echo "db=" . DB::connection()->getDatabaseName() . "\n\n";

$region = DB::table('regions')->where('id', $regionId)->first();
echo "region: " . ($region ? "#{$region->id} {$region->name}" : 'NOT FOUND') . "\n";

// show_pos is enum('0','1','') — compare as string
$cats = DB::table('categories')->where('show_pos', '0')->count();
echo "categories show_pos=0: {$cats}\n";

$items = DB::table('items as i')
    ->join('categories as c', 'c.id', '=', 'i.category_id')
    ->where('c.show_pos', '0')
    ->orderBy('i.id')
    ->get(['i.id', 'i.sku', 'i.name', 'i.status', 'i.category_id', 'c.name as category_name']);

echo "items show_pos=0: " . $items->count() . "\n";

// price=all count among these
$withPriceAll = DB::table('items as i')
    ->join('categories as c', 'c.id', '=', 'i.category_id')
    ->join('item_prices as ip', function ($j) {
        $j->on('ip.item_id', '=', 'i.id')->where('ip.availability_price_type', '=', 'all');
    })
    ->where('c.show_pos', '0')
    ->distinct('i.id')
    ->count('i.id');
echo "items show_pos=0 with price=all: {$withPriceAll}\n";

$already = 0;
$toInsert = [];
$cols = Schema::getColumnListing('item_availabilities');

foreach ($items as $item) {
    $exists = DB::table('item_availabilities')
        ->where('item_id', $item->id)
        ->where('availability_type', 'region')
        ->where('region_id', $regionId)
        ->exists();

    if ($exists) {
        $already++;
        continue;
    }

    $row = [
        'item_id' => $item->id,
        'availability_type' => 'region',
        'region_id' => $regionId,
        'outlet_id' => null,
    ];
    if (in_array('created_at', $cols, true)) {
        $row['created_at'] = now();
    }
    if (in_array('updated_at', $cols, true)) {
        $row['updated_at'] = now();
    }

    $toInsert[] = ['item' => $item, 'row' => $row];
}

echo "already_have_region_{$regionId}={$already}\n";
echo "will_insert=" . count($toInsert) . "\n\n";

if ($toInsert) {
    echo "Sample (max 20):\n";
    foreach (array_slice($toInsert, 0, 20) as $x) {
        $i = $x['item'];
        echo "  #{$i->id} {$i->sku} | {$i->name} | cat={$i->category_name} | status={$i->status}\n";
    }
    if (count($toInsert) > 20) {
        echo "  ... +" . (count($toInsert) - 20) . " more\n";
    }
}

if (!$apply) {
    echo "\nDry-run only. Jalankan ulang dengan --apply untuk insert.\n";
    exit(0);
}

DB::beginTransaction();
try {
    $batch = [];
    foreach ($toInsert as $x) {
        $batch[] = $x['row'];
        if (count($batch) >= 300) {
            DB::table('item_availabilities')->insert($batch);
            $batch = [];
        }
    }
    if ($batch) {
        DB::table('item_availabilities')->insert($batch);
    }
    DB::commit();
} catch (Throwable $e) {
    DB::rollBack();
    fwrite(STDERR, "FAILED: " . $e->getMessage() . "\n");
    exit(1);
}

$after = DB::table('item_availabilities as ia')
    ->join('items as i', 'i.id', '=', 'ia.item_id')
    ->join('categories as c', 'c.id', '=', 'i.category_id')
    ->where('c.show_pos', '0')
    ->where('ia.availability_type', 'region')
    ->where('ia.region_id', $regionId)
    ->distinct('i.id')
    ->count('i.id');

echo "\nDONE. show_pos0_items_with_region_{$regionId}={$after}/{$items->count()}\n";
echo "inserted=" . count($toInsert) . "\n";
