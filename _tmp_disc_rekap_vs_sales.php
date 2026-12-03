<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$from = '2026-10-01';
$to = '2026-11-01';

$targets = [
    '%Festival Citylink%',
    '%Bintaro%',
    '%Ampera%',
    '%Lebak Bulus%',
    '%Tempayan%',
    '%Jawa%',
];

$outlets = DB::table('tbl_data_outlet')
    ->where(function ($q) use ($targets) {
        foreach ($targets as $t) $q->orWhere('nama_outlet', 'like', $t);
    })
    ->whereNotNull('qr_code')
    ->get(['nama_outlet', 'qr_code']);

echo "Period {$from} .. {$to}\n";
foreach ($outlets as $o) {
    $kode = $o->qr_code;

    $sales = (float) DB::table('orders')
        ->where('kode_outlet', $kode)
        ->where('created_at', '>=', $from)
        ->where('created_at', '<', $to)
        ->selectRaw('SUM(
            CASE
              WHEN COALESCE(discount,0) > 0 AND COALESCE(manual_discount_amount,0) > 0
                THEN GREATEST(discount, manual_discount_amount)
              ELSE COALESCE(discount,0) + COALESCE(manual_discount_amount,0)
            END
        ) as total')->value('total');

    // Rekap Promo: sum of order.discount for orders that have active order_promos
    // (same spirit as rekap; avoid double-count by summing distinct orders)
    $rekapPromo = (float) DB::table('orders as o')
        ->where('o.kode_outlet', $kode)
        ->where('o.created_at', '>=', $from)
        ->where('o.created_at', '<', $to)
        ->whereExists(function ($q) {
            $q->select(DB::raw(1))->from('order_promos as op')
              ->join('promos as p', 'p.id', '=', 'op.promo_id')
              ->whereColumn('op.order_id', 'o.id')
              ->where('op.status', 'active');
        })
        ->sum('o.discount');

    $rekapManual = (float) DB::table('orders')
        ->where('kode_outlet', $kode)
        ->where('created_at', '>=', $from)
        ->where('created_at', '<', $to)
        ->where('manual_discount_amount', '>', 0)
        ->sum('manual_discount_amount');

    $orphan = DB::table('orders as o')
        ->where('o.kode_outlet', $kode)
        ->where('o.created_at', '>=', $from)
        ->where('o.created_at', '<', $to)
        ->where('o.discount', '>', 0)
        ->whereNotExists(function ($q) {
            $q->select(DB::raw(1))->from('order_promos as op')
              ->whereColumn('op.order_id', 'o.id')
              ->where('op.status', 'active');
        })
        ->selectRaw('COUNT(*) cnt, COALESCE(SUM(o.discount),0) total, COALESCE(SUM(COALESCE(o.manual_discount_amount,0)),0) man')
        ->first();

    // orphan contribution to sales-like: if orphan has both discount and manual, sales uses max
    $orphanSalesPart = DB::table('orders as o')
        ->where('o.kode_outlet', $kode)
        ->where('o.created_at', '>=', $from)
        ->where('o.created_at', '<', $to)
        ->where('o.discount', '>', 0)
        ->whereNotExists(function ($q) {
            $q->select(DB::raw(1))->from('order_promos as op')
              ->whereColumn('op.order_id', 'o.id')
              ->where('op.status', 'active');
        })
        ->selectRaw('SUM(
            CASE
              WHEN COALESCE(manual_discount_amount,0) > 0 THEN GREATEST(discount, manual_discount_amount)
              ELSE discount
            END
        ) as total')->value('total');

    $rekapSum = $rekapPromo + $rekapManual;
    echo "\n{$o->nama_outlet} ({$kode})\n";
    echo "  Sales=".number_format($sales,0,',','.')
        ." | RekapPromo=".number_format($rekapPromo,0,',','.')
        ." | RekapManual=".number_format($rekapManual,0,',','.')
        ." | RekapSum=".number_format($rekapSum,0,',','.')
        ." | Diff=".number_format($sales-$rekapSum,0,',','.')."\n";
    echo "  Orphan orders cnt={$orphan->cnt} discount=".number_format((float)$orphan->total,0,',','.')
        ." manual_on_orphan=".number_format((float)$orphan->man,0,',','.')
        ." orphanSalesPart=".number_format((float)$orphanSalesPart,0,',','.')."\n";
}

// Sample orphan reasons for Bintaro-like
echo "\n=== Sample orphan orders (discount>0, no active order_promos) Oct 2026 ===\n";
$samples = DB::table('orders as o')
    ->leftJoin('tbl_data_outlet as d', 'o.kode_outlet', '=', 'd.qr_code')
    ->where('o.created_at', '>=', $from)
    ->where('o.created_at', '<', $to)
    ->where('o.discount', '>', 0)
    ->whereNotExists(function ($q) {
        $q->select(DB::raw(1))->from('order_promos as op')
          ->whereColumn('op.order_id', 'o.id')
          ->where('op.status', 'active');
    })
    ->orderByDesc('o.discount')
    ->limit(20)
    ->get(['o.id','o.nomor','o.kode_outlet','d.nama_outlet','o.discount','o.manual_discount_amount','o.manual_discount_reason','o.voucher_info','o.promo_discount_info','o.promo_ids','o.created_at']);
foreach ($samples as $s) {
    $vi = is_string($s->voucher_info) ? substr($s->voucher_info,0,80) : json_encode($s->voucher_info);
    $pi = is_string($s->promo_discount_info) ? substr($s->promo_discount_info,0,80) : json_encode($s->promo_discount_info);
    echo "#{$s->id} {$s->created_at} {$s->nama_outlet} {$s->nomor} disc={$s->discount} man={$s->manual_discount_amount} reason={$s->manual_discount_reason} promo_ids={$s->promo_ids} voucher={$vi} promoinfo={$pi}\n";
}
