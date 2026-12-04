<?php

/**
 * Backup master menu items + satellite tables ke table temp baru.
 * Prefix: tmp_bak_items_<YYYYMMDDHHMM>_
 *
 * Restore nanti: TRUNCATE/REPLACE dari tmp_bak_* ke table asli (script terpisah).
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$suffix = date('YmdHis');
$prefix = 'tmp_bak_items_' . $suffix . '_';

$tables = [
    // core
    'items',
    'item_prices',
    'item_availabilities',
    'item_images',
    'item_bom',
    'item_modifier_options',
    'item_barcodes',
    'item_schedules',
    'item_supplier',
    'item_supplier_outlet',
    // related masters used by menu items
    'categories',
    'sub_categories',
    'category_outlet',
    'sub_category_availabilities',
    'modifiers',
    'modifier_options',
    'menu_book_page_items',
];

echo "=== Backup Menu Items ===\n";
echo "prefix={$prefix}\n";
echo "db=" . DB::connection()->getDatabaseName() . "\n\n";

$created = [];
$skipped = [];

DB::statement('SET FOREIGN_KEY_CHECKS=0');

foreach ($tables as $table) {
    if (!Schema::hasTable($table)) {
        $skipped[$table] = 'source missing';
        echo "[SKIP] {$table} — source table not found\n";
        continue;
    }

    $bak = $prefix . $table;
    if (Schema::hasTable($bak)) {
        $skipped[$table] = 'backup already exists';
        echo "[SKIP] {$bak} already exists\n";
        continue;
    }

    $count = (int) DB::table($table)->count();

    // Struktur + data + index (tanpa FK constraint supaya restore fleksibel)
    DB::statement("CREATE TABLE `{$bak}` LIKE `{$table}`");
    DB::statement("INSERT INTO `{$bak}` SELECT * FROM `{$table}`");

    $bakCount = (int) DB::table($bak)->count();
    $ok = $bakCount === $count;
    $created[$table] = [
        'backup' => $bak,
        'rows' => $bakCount,
        'source_rows' => $count,
        'ok' => $ok,
    ];
    echo ($ok ? '[OK]  ' : '[WARN]') . " {$table} → {$bak}  rows={$bakCount}/{$count}\n";
}

DB::statement('SET FOREIGN_KEY_CHECKS=1');

// Manifest table (mudah dicari nanti)
$manifest = $prefix . 'manifest';
DB::statement("CREATE TABLE IF NOT EXISTS `{$manifest}` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_table VARCHAR(128) NOT NULL,
    backup_table VARCHAR(191) NOT NULL,
    row_count INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    note TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$now = date('Y-m-d H:i:s');
foreach ($created as $src => $info) {
    DB::table($manifest)->insert([
        'source_table' => $src,
        'backup_table' => $info['backup'],
        'row_count' => $info['rows'],
        'created_at' => $now,
        'note' => $info['ok'] ? 'ok' : 'row mismatch',
    ]);
}

echo "\n=== Manifest: {$manifest} ===\n";
echo "tables_backed_up=" . count($created) . " skipped=" . count($skipped) . "\n";
echo "\nRESTORE HINT:\n";
echo "  php _tmp_restore_items_tables.php {$suffix}\n";
echo "\nPREFIX={$prefix}\n";
echo "SUFFIX={$suffix}\n";
