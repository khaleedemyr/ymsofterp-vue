<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Reservation;

$date = $argv[1] ?? date('Y-m-d');
$outletHints = ['TP001', 'Tempayan', 'Citarum'];

echo "=== Check DP / Sales gap for {$date} ===\n";

$outlet = DB::table('tbl_data_outlet')
    ->where(function ($q) use ($outletHints) {
        foreach ($outletHints as $h) {
            $q->orWhere('qr_code', 'like', "%{$h}%")
                ->orWhere('nama_outlet', 'like', "%{$h}%");
        }
    })
    ->first();

if (!$outlet) {
    echo "Outlet Tempayan not found, list candidates:\n";
    $cands = DB::table('tbl_data_outlet')
        ->where('nama_outlet', 'like', '%Tempayan%')
        ->orWhere('nama_outlet', 'like', '%Citarum%')
        ->get(['id_outlet', 'qr_code', 'nama_outlet']);
    foreach ($cands as $c) {
        echo "  {$c->id_outlet} {$c->qr_code} {$c->nama_outlet}\n";
    }
    exit(1);
}

$kode = $outlet->qr_code;
$idOutlet = $outlet->id_outlet;
echo "outlet={$outlet->nama_outlet} id={$idOutlet} kode={$kode}\n\n";

$orders = DB::table('orders')
    ->where('kode_outlet', $kode)
    ->whereDate('created_at', $date)
    ->where('status', 'paid')
    ->get(['id', 'paid_number', 'grand_total', 'total', 'reservation_id', 'created_at', 'updated_at']);

$sumGt = $orders->sum(fn ($o) => (float) $o->grand_total);
$sumTotal = $orders->sum(fn ($o) => (float) $o->total);
echo "orders_paid cnt={$orders->count()} sum_grand_total=" . number_format($sumGt, 0, ',', '.')
    . " sum_total(sales)=" . number_format($sumTotal, 0, ',', '.') . "\n";

$reservationsToday = Reservation::with('paymentType')
    ->where('outlet_id', $idOutlet)
    ->whereDate('reservation_date', $date)
    ->where('dp', '>', 0)
    ->get();

echo "\n=== DP jadwal hari ini ===\n";
foreach ($reservationsToday as $r) {
    echo "#{$r->id} {$r->name} dp=" . number_format((float) $r->dp, 0)
        . " created=" . optional($r->created_at)->format('Y-m-d H:i')
        . " used_at=" . optional($r->dp_used_at)->format('Y-m-d H:i')
        . " pay=" . ($r->paymentType->name ?? '-') . "\n";
}

$future = Reservation::with('paymentType')
    ->where('outlet_id', $idOutlet)
    ->whereDate('created_at', $date)
    ->where('reservation_date', '>', $date)
    ->where('dp', '>', 0)
    ->get();
echo "\n=== DP diterima hari ini (jadwal future) ===\n";
foreach ($future as $r) {
    echo "#{$r->id} {$r->name} jadwal=" . optional($r->reservation_date)->format('Y-m-d')
        . " dp=" . number_format((float) $r->dp, 0) . "\n";
}

echo "\n=== Orders using reservation DP (updated_at={$date}) ===\n";
$orderRows = DB::table('orders')
    ->where('kode_outlet', $kode)
    ->whereDate('updated_at', $date)
    ->where('status', 'paid')
    ->whereNotNull('reservation_id')
    ->get(['id', 'paid_number', 'grand_total', 'reservation_id', 'created_at', 'updated_at']);

$resIds = $orderRows->pluck('reservation_id')->unique()->filter()->values()->all();
$resMap = empty($resIds) ? collect() : Reservation::whereIn('id', $resIds)->where('dp', '>', 0)->get()->keyBy('id');

$dpUsed = 0.0;
foreach ($orderRows as $row) {
    $res = $resMap->get($row->reservation_id);
    if (!$res) {
        continue;
    }
    $dpUsed += (float) $res->dp;
    echo "{$row->paid_number} res={$res->name} GT=" . number_format((float) $row->grand_total, 0)
        . " DP=" . number_format((float) $res->dp, 0)
        . " dp_received=" . optional($res->created_at)->format('Y-m-d')
        . " order_created=" . substr((string) $row->created_at, 0, 10)
        . "\n";
}
echo "sum_dp_used=" . number_format($dpUsed, 0, ',', '.') . "\n";

// Simulate modal formula
$dpByPaid = [];
foreach ($orderRows as $row) {
    $res = $resMap->get($row->reservation_id);
    if (!$res) {
        continue;
    }
    $pn = (string) $row->paid_number;
    $dpByPaid[$pn] = ($dpByPaid[$pn] ?? 0) + (float) $res->dp;
}

$totalSalesCash = 0.0;
foreach ($orders as $o) {
    $gt = (float) $o->grand_total;
    $pn = (string) $o->paid_number;
    if (isset($dpByPaid[$pn])) {
        $gt = max(0, $gt - $dpByPaid[$pn]);
    }
    $totalSalesCash += $gt;
}

$dpReceivedTodaySchedule = $reservationsToday
    ->filter(fn ($r) => optional($r->created_at)->format('Y-m-d') === $date)
    ->sum(fn ($r) => (float) $r->dp);
$dpFuture = $future->sum(fn ($r) => (float) $r->dp);
$dpAdded = $dpReceivedTodaySchedule + $dpFuture;
$totalRevenue = $totalSalesCash + $dpAdded;

echo "\n=== Modal simulation ===\n";
echo "table_grand_total=" . number_format($sumGt, 0, ',', '.') . "\n";
echo "modal_total_sales(cash)=" . number_format($totalSalesCash, 0, ',', '.') . "\n";
echo "gap(grand-modalSales)=" . number_format($sumGt - $totalSalesCash, 0, ',', '.') . "\n";
echo "dp_received_today_schedule=" . number_format($dpReceivedTodaySchedule, 0, ',', '.') . "\n";
echo "dp_future_today=" . number_format($dpFuture, 0, ',', '.') . "\n";
echo "dpAddedToRevenue=" . number_format($dpAdded, 0, ',', '.') . "\n";
echo "modal_total_revenue=" . number_format($totalRevenue, 0, ',', '.') . "\n";
echo "revenue_vs_grand=" . number_format($totalRevenue - $sumGt, 0, ',', '.') . "\n";

echo "\n=== Aprilia search ===\n";
$aprilia = Reservation::where('outlet_id', $idOutlet)
    ->where('name', 'like', '%Aprilia%')
    ->orderByDesc('id')
    ->limit(5)
    ->get();
foreach ($aprilia as $r) {
    echo "#{$r->id} {$r->name} jadwal=" . optional($r->reservation_date)->format('Y-m-d')
        . " dp=" . number_format((float) $r->dp, 0)
        . " created=" . optional($r->created_at)->format('Y-m-d H:i')
        . " used=" . optional($r->dp_used_at)->format('Y-m-d H:i')
        . " status={$r->status}\n";
}
