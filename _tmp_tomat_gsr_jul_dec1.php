<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$itemId = 53120; // Tomat

echo "=== GSR Tomat receive_date 2026-07-01 .. 2026-12-01 ===\n\n";

$monthly = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->where('si.item_id', $itemId)
    ->whereBetween('h.receive_date', ['2026-07-01', '2026-12-01'])
    ->selectRaw("DATE_FORMAT(h.receive_date,'%Y-%m') ym,
        COUNT(*) cnt,
        SUM(si.qty) qty,
        MIN(si.unit_price) min_up,
        MAX(si.unit_price) max_up,
        AVG(si.unit_price) avg_up,
        MIN(si.cost_small) min_cs,
        MAX(si.cost_small) max_cs,
        AVG(si.cost_small) avg_cs,
        SUM(si.qty * COALESCE(si.unit_price,0)) total_value")
    ->groupBy(DB::raw("DATE_FORMAT(h.receive_date,'%Y-%m')"))
    ->orderBy('ym')
    ->get();

echo "Per bulan:\n";
foreach ($monthly as $m) {
    echo "{$m->ym}  rows={$m->cnt} qty={$m->qty}  unit_price min={$m->min_up} max={$m->max_up} avg=".round($m->avg_up,2)."  cost_small min={$m->min_cs} max={$m->max_cs} avg=".round($m->avg_cs,4)."  total=".round($m->total_value,2)."\n";
}

echo "\nDistribusi unit_price (Juli–1 Des):\n";
$dist = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->where('si.item_id', $itemId)
    ->whereBetween('h.receive_date', ['2026-07-01', '2026-12-01'])
    ->selectRaw('ROUND(si.unit_price,0) up, COUNT(*) cnt, SUM(si.qty) qty, MIN(h.receive_date) first_d, MAX(h.receive_date) last_d')
    ->groupBy(DB::raw('ROUND(si.unit_price,0)'))
    ->orderBy('first_d')
    ->orderBy('up')
    ->get();
foreach ($dist as $d) {
    $flag = (float)$d->up >= 50000 ? 'BAD' : 'ok';
    echo "[{$flag}] {$d->up}  cnt={$d->cnt} qty={$d->qty}  {$d->first_d} .. {$d->last_d}\n";
}

echo "\nYang unit_price >= 50000 (detail):\n";
$bad = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->join('tbl_data_outlet as o', 'o.id_outlet', '=', 'h.outlet_id')
    ->where('si.item_id', $itemId)
    ->whereBetween('h.receive_date', ['2026-07-01', '2026-12-01'])
    ->where('si.unit_price', '>=', 50000)
    ->orderBy('h.receive_date')
    ->get(['h.receive_date','h.number','o.nama_outlet','si.serial_number','si.qty','si.unit_price','si.cost_small','si.cost_source','si.delivery_order_number']);
echo "count=".count($bad)."\n";
foreach ($bad as $b) {
    echo "{$b->receive_date} {$b->nama_outlet} {$b->number} do={$b->delivery_order_number} sn={$b->serial_number} qty={$b->qty} up={$b->unit_price} cs={$b->cost_small} src={$b->cost_source}\n";
}

echo "\nRingkas cost_source:\n";
$src = DB::table('outlet_serial_receive_items as si')
    ->join('outlet_serial_receive_headers as h', 'h.id', '=', 'si.header_id')
    ->where('si.item_id', $itemId)
    ->whereBetween('h.receive_date', ['2026-07-01', '2026-12-01'])
    ->selectRaw('si.cost_source, COUNT(*) cnt, MIN(si.unit_price) min_up, MAX(si.unit_price) max_up, AVG(si.unit_price) avg_up')
    ->groupBy('si.cost_source')
    ->get();
foreach ($src as $s) {
    echo "src=".($s->cost_source ?: 'null')." cnt={$s->cnt} up {$s->min_up}..{$s->max_up} avg=".round($s->avg_up,2)."\n";
}
