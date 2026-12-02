<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$orderId = 'CMN-mw7ql2ix17q0';
$date = '2026-11-08';
$kode = 'SH005';

$items = DB::table('order_items as oi')
    ->join('items as i', 'i.id', '=', 'oi.item_id')
    ->where('oi.order_id', $orderId)
    ->select('oi.id', 'oi.item_id', 'oi.item_name', 'oi.qty', 'oi.stock_cut', 'oi.created_at', 'oi.kode_outlet', 'i.type', 'i.name')
    ->get();

echo "=== ITEM TYPES ===\n";
foreach ($items as $i) {
    $bomCount = DB::table('item_bom')
        ->where('item_id', $i->item_id)
        ->where(function ($q) {
            $q->where('stock_cut', 0)->orWhereNull('stock_cut');
        })
        ->count();
    $bomAll = DB::table('item_bom')->where('item_id', $i->item_id)->count();
    echo "{$i->item_name} | type={$i->type} | bom_cuttable={$bomCount}/{$bomAll} | stock_cut={$i->stock_cut} | kode={$i->kode_outlet}\n";
}

$order = DB::table('orders')->where('id', $orderId)->first(['id','issync','created_at','updated_at','status']);
echo "\nORDER issync=".($order->issync ?? 'n/a')." updated={$order->updated_at}\n";

// Check if other late-night orders after beverages cut got food cut
echo "\n=== paid orders with any stock_cut=0 item on {$date} ===\n";
$missed = DB::table('order_items as oi')
    ->join('orders as o', 'o.id', '=', 'oi.order_id')
    ->where('oi.kode_outlet', $kode)
    ->whereDate('oi.created_at', $date)
    ->where('oi.stock_cut', 0)
    ->where('o.status', 'paid')
    ->select('o.id', 'o.paid_number', 'o.created_at', 'o.updated_at', 'o.issync', DB::raw('COUNT(oi.id) as n'), DB::raw('MIN(oi.created_at) as first_item'), DB::raw('MAX(oi.created_at) as last_item'))
    ->groupBy('o.id', 'o.paid_number', 'o.created_at', 'o.updated_at', 'o.issync')
    ->get();
foreach ($missed as $m) {
    echo "{$m->id} paid={$m->paid_number} order_created={$m->created_at} order_updated={$m->updated_at} issync={$m->issync} items={$m->n} first={$m->first_item} last={$m->last_item}\n";
}

// Check sync logs / activity if any
foreach (['pos_sync_logs', 'sync_logs', 'activity_logs'] as $t) {
    try {
        $has = Schema::hasTable($t);
    } catch (Throwable $e) { continue; }
}

use Illuminate\Support\Facades\Schema;
if (Schema::hasTable('activity_logs')) {
    $acts = DB::table('activity_logs')
        ->where(function ($q) use ($orderId) {
            $q->where('model_id', $orderId)
              ->orWhere('description', 'like', "%{$orderId}%")
              ->orWhere('description', 'like', '%CMN26110191%');
        })
        ->orderBy('id')
        ->limit(20)
        ->get(['id','action','model','created_at','description']);
    echo "\nactivity_logs: ".$acts->count()."\n";
    foreach ($acts as $a) {
        echo "#{$a->id} {$a->created_at} {$a->action} {$a->model} {$a->description}\n";
    }
}

// Compare: at beverages cut time 23:08, would these beverage items match type filter?
echo "\n=== beverage items on this bill ===\n";
foreach ($items as $i) {
    if (strcasecmp($i->type, 'Beverages') === 0) {
        echo "BEV: {$i->item_name}\n";
    } else {
        echo "FOOD?: {$i->item_name} type={$i->type}\n";
    }
}

// Check warehouse existence
$kitchen = DB::table('warehouse_outlets')->where('outlet_id', 5)->where('name', 'Kitchen')->where('status','active')->first();
$bar = DB::table('warehouse_outlets')->where('outlet_id', 5)->where('name', 'Bar')->where('status','active')->first();
echo "\nKitchen WH=".($kitchen->id ?? 'MISSING')." Bar WH=".($bar->id ?? 'MISSING')."\n";

// Were items possibly synced AFTER stock cuts? Check if order_items.id looks like local ids - can't tell sync time easily.
// Check max updated of other items cut that night
$sampleCut = DB::table('order_items')
    ->where('kode_outlet', $kode)
    ->whereDate('created_at', $date)
    ->where('stock_cut', 1)
    ->orderByDesc('id')
    ->limit(5)
    ->get(['id','item_name','created_at','stock_cut']);
echo "\nSample cut items:\n";
foreach ($sampleCut as $s) {
    echo "{$s->id} {$s->created_at} {$s->item_name}\n";
}
