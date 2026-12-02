<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$date = '2026-11-08';
$kode = 'SH005';
$orderId = 'CMN-mw7ql2ix17q0';

$outlet = DB::table('tbl_data_outlet')->where('qr_code', $kode)->first(['id_outlet', 'nama_outlet', 'qr_code']);
echo "OUTLET: ".json_encode($outlet, JSON_UNESCAPED_UNICODE)."\n\n";
$outletId = $outlet->id_outlet;

echo "=== stock_cut_logs cols ===\n";
echo implode(', ', Schema::getColumnListing('stock_cut_logs'))."\n\n";

$logs = DB::table('stock_cut_logs')
    ->where('outlet_id', $outletId)
    ->whereDate('tanggal', $date)
    ->orderBy('id')
    ->get();

echo "LOGS count=".$logs->count()."\n";
foreach ($logs as $l) {
    echo "#{$l->id} tanggal={$l->tanggal} type=".($l->type_filter ?? 'ALL')." status=".($l->status ?? '-')." created_at={$l->created_at} updated_at=".($l->updated_at ?? '-')." by=".($l->created_by ?? $l->user_id ?? '-')."\n";
    // dump remaining fields briefly
    foreach ((array)$l as $k => $v) {
        if (in_array($k, ['id','outlet_id','tanggal','type_filter','status','created_at','updated_at','created_by','user_id'], true)) continue;
        if ($v === null || $v === '') continue;
        $sv = is_string($v) ? (strlen($v) > 120 ? substr($v,0,120).'...' : $v) : json_encode($v);
        echo "  {$k}={$sv}\n";
    }
}

echo "\n=== order items for bill ===\n";
$items = DB::table('order_items')->where('order_id', $orderId)->orderBy('created_at')->get();
foreach ($items as $i) {
    echo "{$i->item_name} | stock_cut=".var_export($i->stock_cut, true)." | created={$i->created_at} | item_id={$i->item_id}\n";
}

$order = DB::table('orders')->where('id', $orderId)->first(['id','status','created_at','updated_at','paid_number','kode_outlet']);
echo "\nORDER status={$order->status} created={$order->created_at} updated={$order->updated_at}\n";

// How many unpaid/paid items that day with stock_cut=0
echo "\n=== order_items SH005 on {$date} stock_cut flags ===\n";
$stats = DB::table('order_items as oi')
    ->join('orders as o', 'o.id', '=', 'oi.order_id')
    ->where('oi.kode_outlet', $kode)
    ->whereDate('o.created_at', $date)
    ->selectRaw("oi.stock_cut, o.status, COUNT(*) as n, SUM(oi.qty) as qty")
    ->groupBy('oi.stock_cut', 'o.status')
    ->get();
foreach ($stats as $s) {
    echo "stock_cut={$s->stock_cut} status={$s->status} items={$s->n} qty={$s->qty}\n";
}

// Items from this order that might have been eligible relative to cut time
if ($logs->isNotEmpty()) {
    $firstCutAt = $logs->min('created_at');
    echo "\nFIRST stock cut created_at={$firstCutAt}\n";
    echo "Order created={$order->created_at} paid/updated={$order->updated_at}\n";
    echo "Items before cut vs after cut:\n";
    foreach ($items as $i) {
        $before = strtotime($i->created_at) <= strtotime($firstCutAt) ? 'BEFORE/AT cut' : 'AFTER cut';
        echo "  [{$before}] {$i->created_at} {$i->item_name} stock_cut={$i->stock_cut}\n";
    }
}

// Check if stock cut selects by order created_at date only and status paid
echo "\n=== Eligible logic probe (paid + stock_cut=0 + order created_at date) ===\n";
$eligible = DB::table('order_items as oi')
    ->join('orders as o', 'o.id', '=', 'oi.order_id')
    ->where('oi.kode_outlet', $kode)
    ->where('oi.stock_cut', 0)
    ->where('o.status', 'paid')
    ->whereDate('o.created_at', $date)
    ->count();
echo "still eligible unpaid stock_cut items for that date: {$eligible}\n";

$thisOrderEligible = DB::table('order_items')
    ->where('order_id', $orderId)
    ->where('stock_cut', 0)
    ->count();
echo "this bill items still stock_cut=0: {$thisOrderEligible}\n";
