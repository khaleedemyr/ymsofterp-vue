<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$from = '2026-10-01';
$to = '2026-10-31';
$ko = 'SH013';

echo "=== Bintaro {$ko} {$from}..{$to} ===\n";

$sales = DB::table('orders as o')
    ->where('o.kode_outlet', $ko)
    ->whereDate('o.created_at', '>=', $from)
    ->whereDate('o.created_at', '<=', $to)
    ->where(function ($q) {
        $q->where('o.discount', '>', 0)->orWhere('o.manual_discount_amount', '>', 0);
    })
    ->selectRaw("COUNT(*) cnt,
        COALESCE(SUM(
            CASE
                WHEN COALESCE(o.discount,0) > 0 AND COALESCE(o.manual_discount_amount,0) > 0
                    THEN GREATEST(o.discount, o.manual_discount_amount)
                ELSE COALESCE(o.discount,0) + COALESCE(o.manual_discount_amount,0)
            END
        ),0) sales_disc,
        COALESCE(SUM(o.discount),0) sum_discount,
        COALESCE(SUM(o.manual_discount_amount),0) sum_manual,
        COALESCE(SUM(CASE WHEN COALESCE(o.discount,0) > 0 AND COALESCE(o.manual_discount_amount,0) > 0 THEN 1 ELSE 0 END),0) both_cnt
    ")
    ->first();

echo "orders_with_disc={$sales->cnt}\n";
echo "sales_disc(formula)=" . number_format((float) $sales->sales_disc, 0, ',', '.') . "\n";
echo "sum_orders.discount=" . number_format((float) $sales->sum_discount, 0, ',', '.') . "\n";
echo "sum_manual=" . number_format((float) $sales->sum_manual, 0, ',', '.') . "\n";
echo "orders_with_both={$sales->both_cnt}\n";

$promoAlloc = DB::table('order_promos as op')
    ->join('orders as o', 'op.order_id', '=', 'o.id')
    ->where('op.status', 'active')
    ->where('o.kode_outlet', $ko)
    ->whereDate('o.created_at', '>=', $from)
    ->whereDate('o.created_at', '<=', $to)
    ->select('o.id', 'o.discount')
    ->get()
    ->groupBy('id');

$promoNominal = 0.0;
foreach ($promoAlloc as $orderId => $rows) {
    $cnt = max(1, $rows->count());
    $promoNominal += ((float) $rows->first()->discount) / $cnt * $cnt; // = discount once
}
// same as sum of order.discount for orders that have active promo (allocated)
$promoSum = DB::table('orders as o')
    ->where('o.kode_outlet', $ko)
    ->whereDate('o.created_at', '>=', $from)
    ->whereDate('o.created_at', '<=', $to)
    ->whereExists(function ($q) {
        $q->select(DB::raw(1))
            ->from('order_promos as op')
            ->whereColumn('op.order_id', 'o.id')
            ->where('op.status', 'active');
    })
    ->selectRaw('COUNT(*) cnt, COALESCE(SUM(o.discount),0) total')
    ->first();
echo "promo-linked discount=" . number_format((float) $promoSum->total, 0, ',', '.') . " cnt={$promoSum->cnt}\n";

$manual = DB::table('orders as o')
    ->where('o.kode_outlet', $ko)
    ->whereDate('o.created_at', '>=', $from)
    ->whereDate('o.created_at', '<=', $to)
    ->where('o.manual_discount_amount', '>', 0)
    ->selectRaw('COUNT(*) cnt, COALESCE(SUM(o.manual_discount_amount),0) total')
    ->first();
echo "manual total=" . number_format((float) $manual->total, 0, ',', '.') . " cnt={$manual->cnt}\n";

$orphan = DB::table('orders as o')
    ->where('o.kode_outlet', $ko)
    ->whereDate('o.created_at', '>=', $from)
    ->whereDate('o.created_at', '<=', $to)
    ->where('o.discount', '>', 0)
    ->whereNotExists(function ($q) {
        $q->select(DB::raw(1))
            ->from('order_promos as op')
            ->whereColumn('op.order_id', 'o.id')
            ->where('op.status', 'active');
    })
    ->selectRaw('COUNT(*) cnt, COALESCE(SUM(o.discount),0) total')
    ->first();
echo "orphan total=" . number_format((float) $orphan->total, 0, ',', '.') . " cnt={$orphan->cnt}\n";

echo "\n=== Top manual_discount_reason ===\n";
$reasons = DB::table('orders as o')
    ->where('o.kode_outlet', $ko)
    ->whereDate('o.created_at', '>=', $from)
    ->whereDate('o.created_at', '<=', $to)
    ->where('o.manual_discount_amount', '>', 0)
    ->selectRaw("COALESCE(NULLIF(TRIM(o.manual_discount_reason),''),'(kosong)') reason, COUNT(*) cnt, SUM(o.manual_discount_amount) total")
    ->groupBy('reason')
    ->orderByDesc('total')
    ->limit(25)
    ->get();
foreach ($reasons as $r) {
    echo str_pad(number_format((float) $r->total, 0, ',', '.'), 14, ' ', STR_PAD_LEFT)
        . ' | ' . str_pad((string) $r->cnt, 4, ' ', STR_PAD_LEFT)
        . 'x | ' . $r->reason . "\n";
}

echo "\n=== Manual size buckets ===\n";
$buckets = DB::select("
    SELECT bucket, COUNT(*) cnt, SUM(manual_discount_amount) total FROM (
        SELECT manual_discount_amount,
            CASE
                WHEN manual_discount_amount < 50000 THEN 'a_<50rb'
                WHEN manual_discount_amount < 200000 THEN 'b_50-200rb'
                WHEN manual_discount_amount < 500000 THEN 'c_200-500rb'
                WHEN manual_discount_amount < 1000000 THEN 'd_500rb-1jt'
                ELSE 'e_>=1jt'
            END AS bucket
        FROM orders
        WHERE kode_outlet = ?
          AND DATE(created_at) BETWEEN ? AND ?
          AND manual_discount_amount > 0
    ) t
    GROUP BY bucket
    ORDER BY bucket
", [$ko, $from, $to]);
foreach ($buckets as $b) {
    echo "{$b->bucket} cnt={$b->cnt} total=" . number_format((float) $b->total, 0, ',', '.') . "\n";
}

echo "\n=== Top 15 largest manual ===\n";
$top = DB::table('orders as o')
    ->where('o.kode_outlet', $ko)
    ->whereDate('o.created_at', '>=', $from)
    ->whereDate('o.created_at', '<=', $to)
    ->where('o.manual_discount_amount', '>', 0)
    ->orderByDesc('o.manual_discount_amount')
    ->limit(15)
    ->get(['nomor', 'created_at', 'grand_total', 'discount', 'manual_discount_amount', 'manual_discount_reason']);
foreach ($top as $t) {
    echo $t->created_at . ' ' . $t->nomor
        . ' GT=' . number_format((float) $t->grand_total, 0)
        . ' disc=' . number_format((float) $t->discount, 0)
        . ' man=' . number_format((float) $t->manual_discount_amount, 0)
        . ' | ' . ($t->manual_discount_reason ?: '-') . "\n";
}

// Compare to Excel numbers
echo "\n=== vs Excel screenshot ===\n";
echo "Excel REKAP={10968375} ERP={11095625} selisih={127250}\n";
echo "UI Sales/Rekap lengkap now=" . number_format((float) $sales->sales_disc, 0, ',', '.') . "\n";
echo "UI Promo+Manual raw=" . number_format((float) $promoSum->total + (float) $manual->total, 0, ',', '.') . "\n";

// maybe their Excel ERP used only paid orders / status filter?
foreach (['status', 'payment_status', 'is_void', 'void'] as $col) {
    // skip
}
$statusCols = DB::select('SHOW COLUMNS FROM orders');
$cols = array_map(fn ($c) => $c->Field, $statusCols);
echo "orders columns hint: " . implode(', ', array_filter($cols, fn ($c) => preg_match('/status|void|paid|cancel/i', $c))) . "\n";

if (in_array('status', $cols, true)) {
    $byStatus = DB::table('orders as o')
        ->where('o.kode_outlet', $ko)
        ->whereDate('o.created_at', '>=', $from)
        ->whereDate('o.created_at', '<=', $to)
        ->where(function ($q) {
            $q->where('o.discount', '>', 0)->orWhere('o.manual_discount_amount', '>', 0);
        })
        ->selectRaw("o.status, COUNT(*) cnt, COALESCE(SUM(
            CASE
                WHEN COALESCE(o.discount,0) > 0 AND COALESCE(o.manual_discount_amount,0) > 0
                    THEN GREATEST(o.discount, o.manual_discount_amount)
                ELSE COALESCE(o.discount,0) + COALESCE(o.manual_discount_amount,0)
            END
        ),0) sales_disc")
        ->groupBy('o.status')
        ->get();
    echo "by status:\n";
    foreach ($byStatus as $s) {
        echo "  status={$s->status} cnt={$s->cnt} disc=" . number_format((float) $s->sales_disc, 0, ',', '.') . "\n";
    }
}
