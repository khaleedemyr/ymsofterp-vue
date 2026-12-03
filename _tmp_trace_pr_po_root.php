<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function brief($row, $pattern = '/id|number|nomor|status|date|tanggal|created|updated|user|by|approv|supplier|price|qty|unit|item|name|warehouse/i') {
    if (!$row) return null;
    $b = [];
    foreach ((array)$row as $k => $v) {
        if ($v === null || $v === '') continue;
        if (!preg_match($pattern, $k)) continue;
        if (is_string($v) && strlen($v) > 120) $v = substr($v, 0, 120).'...';
        $b[$k] = $v;
    }
    return $b;
}

function userName($id) {
    if (!$id) return null;
    return DB::table('users')->where('id', $id)->value('nama_lengkap');
}

function unitName($id) {
    if (!$id) return null;
    return DB::table('units')->where('id', $id)->value('name');
}

$targets = [
    ['name' => 'Tomat', 'item_id' => 53120, 'inv_id' => 5544],
    ['name' => 'Ayam Pejantan', 'item_id' => 53052, 'inv_id' => 4567],
    ['name' => 'Gula Merah', 'item_id' => 52369, 'inv_id' => 4992],
];

echo "PO food items table candidates:\n";
foreach (['purchase_order_foods','purchase_order_food_items','food_purchase_orders','purchase_requests_food','pr_foods','pr_food_items','food_purchase_requests'] as $t) {
    echo "  {$t}: ".(Schema::hasTable($t)?'Y':'N')."\n";
}

// Discover PR/PO table structures
foreach (['purchase_order_foods','purchase_order_food_items','pr_foods','pr_food_items','food_purchase_requisitions'] as $t) {
    if (Schema::hasTable($t)) {
        echo "\nCOLS {$t}: ".implode(', ', Schema::getColumnListing($t))."\n";
    }
}
