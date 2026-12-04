<?php

/**
 * Restore dari backup tmp_bak_items_<suffix>_
 *
 * Usage:
 *   php _tmp_restore_items_tables.php 20261204075000
 *   php _tmp_restore_items_tables.php 20261204075000 --dry-run
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$suffix = $argv[1] ?? null;
$dryRun = in_array('--dry-run', $argv, true);

if (!$suffix) {
    fwrite(STDERR, "Usage: php _tmp_restore_items_tables.php <suffix> [--dry-run]\n");
    fwrite(STDERR, "Example: php _tmp_restore_items_tables.php 20261204075000\n");
    exit(1);
}

$prefix = 'tmp_bak_items_' . $suffix . '_';
$manifest = $prefix . 'manifest';

if (!Schema::hasTable($manifest)) {
    fwrite(STDERR, "Manifest not found: {$manifest}\n");
    exit(1);
}

$rows = DB::table($manifest)->orderBy('id')->get();
if ($rows->isEmpty()) {
    fwrite(STDERR, "Manifest empty: {$manifest}\n");
    exit(1);
}

echo "=== Restore Menu Items from {$prefix}* ===\n";
echo "db=" . DB::connection()->getDatabaseName() . "\n";
echo "dry_run=" . ($dryRun ? 'yes' : 'no') . "\n\n";

// Restore children before parent when truncating; for REPLACE we disable FK and restore all.
$order = [
    'item_prices',
    'item_availabilities',
    'item_images',
    'item_bom',
    'item_modifier_options',
    'item_barcodes',
    'item_schedules',
    'item_supplier_outlet',
    'item_supplier',
    'menu_book_page_items',
    'sub_category_availabilities',
    'category_outlet',
    'modifier_options',
    'modifiers',
    'sub_categories',
    'categories',
    'items',
];

$bySource = [];
foreach ($rows as $r) {
    $bySource[$r->source_table] = $r;
}

$planned = [];
foreach ($order as $src) {
    if (isset($bySource[$src])) {
        $planned[] = $bySource[$src];
        unset($bySource[$src]);
    }
}
foreach ($bySource as $r) {
    $planned[] = $r;
}

if ($dryRun) {
    foreach ($planned as $r) {
        $bakExists = Schema::hasTable($r->backup_table) ? 'yes' : 'NO';
        $srcExists = Schema::hasTable($r->source_table) ? 'yes' : 'NO';
        echo "[DRY] {$r->backup_table} (rows={$r->row_count}) → {$r->source_table}  bak={$bakExists} src={$srcExists}\n";
    }
    echo "\nDry-run only. No data changed.\n";
    exit(0);
}

DB::statement('SET FOREIGN_KEY_CHECKS=0');

try {
    DB::beginTransaction();
    foreach ($planned as $r) {
        if (!Schema::hasTable($r->backup_table)) {
            throw new RuntimeException("Backup missing: {$r->backup_table}");
        }
        if (!Schema::hasTable($r->source_table)) {
            throw new RuntimeException("Source missing: {$r->source_table}");
        }

        DB::table($r->source_table)->delete(); // hapus semua isi (aman dengan FK off)
        DB::statement("INSERT INTO `{$r->source_table}` SELECT * FROM `{$r->backup_table}`");
        $cnt = (int) DB::table($r->source_table)->count();
        echo "[OK] restored {$r->source_table} rows={$cnt} (backup had {$r->row_count})\n";
    }
    DB::commit();
} catch (Throwable $e) {
    DB::rollBack();
    DB::statement('SET FOREIGN_KEY_CHECKS=1');
    fwrite(STDERR, "RESTORE FAILED: " . $e->getMessage() . "\n");
    exit(1);
}

DB::statement('SET FOREIGN_KEY_CHECKS=1');
echo "\nRestore selesai.\n";
