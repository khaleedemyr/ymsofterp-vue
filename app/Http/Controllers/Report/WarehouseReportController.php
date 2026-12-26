<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Http\Traits\ReportHelperTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

/**
 * Warehouse Report Controller
 * 
 * Handles warehouse, distribution, receiving, and FJ (Food & Juice) reports
 * Split from ReportController for better organization and performance
 * 
 * This is the MOST COMPLEX controller with:
 * - Heavy data processing
 * - Multiple separate queries
 * - Nested loops and aggregations
 * - Helper functions (closures) for reusable logic
 * 
 * Functions:
 * - reportGoodReceiveOutlet: Good receive pivot report per outlet
 * - exportGoodReceiveOutlet: Export to Excel
 * - reportReceivingSheet: Receiving sheet (cost vs sales comparison) - CRITICAL COMPLEX
 * - exportReceivingSheet: Export receiving sheet to Excel
 * - fjDetail: FJ distribution detail report - CRITICAL COMPLEX
 * - fjDetailPdf: Export FJ detail to PDF
 * - fjDetailExcel: Export FJ detail to Excel
 * - warehouseSalesDetail: Warehouse sales detail API
 * - warehouseDetailPdf: Export warehouse detail to PDF
 * - warehouseDetailExcel: Export warehouse detail to Excel
 * - reportWarehouseItemSales: Track item sales from antar gudang + retail + outlet GR
 * - exportWarehouseItemSales: Export warehouse item sales tracking to Excel
 */
class WarehouseReportController extends Controller
{
    use ReportHelperTrait;
    
    /**
     * Report Good Receive Outlet
     * 
     * Pivot report showing good receives per outlet per date
     * Combines data from outlet_food_good_receives, good_receive_outlet_suppliers, and outlet_serial_receive
     * 
     * @param Request $request
     * @return \Inertia\Response
     */
    public function reportGoodReceiveOutlet(Request $request)
    {
        $dateFrom = $request->input('date_from') ?: $request->input('tanggal');
        $dateTo = $request->input('date_to') ?: $request->input('tanggal');

        // Wajib pilih rentang tanggal
        if (!$dateFrom || !$dateTo) {
            return Inertia::render('Report/ReportGoodReceiveOutlet', [
                'outlets' => [],
                'items' => [],
                'filters' => [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
            ]);
        }

        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $outlets = $this->getCachedActiveOutlets();
        $items = $this->buildGoodReceiveOutletPivotItems($dateFrom, $dateTo);

        return Inertia::render('Report/ReportGoodReceiveOutlet', [
            'outlets' => $outlets,
            'items' => $items,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    /**
     * Export Good Receive Outlet
     * 
     * Export pivot report to Excel
     * 
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function exportGoodReceiveOutlet(Request $request)
    {
        $dateFrom = $request->input('date_from') ?: $request->input('tanggal');
        $dateTo = $request->input('date_to') ?: $request->input('tanggal');

        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $request->merge([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        $outlets = $this->getCachedActiveOutlets();
        $items = $this->buildGoodReceiveOutletPivotItems($dateFrom, $dateTo);

        // Prepare data for export
        $exportData = [];
        foreach ($items as $item) {
            $row = [
                'Nama Items' => $item['item_name'],
                'Unit' => $item['unit_name'],
            ];
            
            foreach ($outlets as $outlet) {
                $row[$outlet->nama_outlet] = isset($item[$outlet->nama_outlet]) ? number_format($item[$outlet->nama_outlet], 2) : '';
            }
            
            $exportData[] = $row;
        }

        $filename = sprintf(
            'Report_Good_Receive_Outlet_%s_%s.xlsx',
            date('Y-m-d', strtotime($dateFrom)),
            date('Y-m-d', strtotime($dateTo))
        );

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\GoodReceiveOutletExport($exportData, $outlets),
            $filename
        );
    }

    /**
     * Pivot GR outlet per rentang tanggal: Food + Supplier + Nomor Seri.
     */
    private function buildGoodReceiveOutletPivotItems(string $dateFrom, string $dateTo): array
    {
        $data = $this->fetchGoodReceiveOutletRawRows($dateFrom, $dateTo);

        $pivot = [];
        foreach ($data as $row) {
            $key = $row->item_id . '|' . $row->unit_name;
            if (!isset($pivot[$key])) {
                $pivot[$key] = [
                    'item_name' => $row->item_name,
                    'unit_name' => $row->unit_name,
                ];
            }
            if (isset($pivot[$key][$row->nama_outlet])) {
                $pivot[$key][$row->nama_outlet] += $row->qty;
            } else {
                $pivot[$key][$row->nama_outlet] = $row->qty;
            }
        }

        return array_values($pivot);
    }

    /**
     * Baris agregat GR per item, unit, outlet (sumber: food, supplier, serial).
     */
    private function fetchGoodReceiveOutletRawRows(string $dateFrom, string $dateTo)
    {
        $data1 = DB::table('outlet_food_good_receives as gr')
            ->join('outlet_food_good_receive_items as i', 'gr.id', '=', 'i.outlet_food_good_receive_id')
            ->join('items as it', 'i.item_id', '=', 'it.id')
            ->join('units as u', 'i.unit_id', '=', 'u.id')
            ->join('tbl_data_outlet as o', 'gr.outlet_id', '=', 'o.id_outlet')
            ->whereDate('gr.receive_date', '>=', $dateFrom)
            ->whereDate('gr.receive_date', '<=', $dateTo)
            ->whereNull('gr.deleted_at')
            ->select(
                'it.id as item_id',
                'it.name as item_name',
                'u.name as unit_name',
                'o.id_outlet',
                'o.nama_outlet',
                DB::raw('SUM(i.received_qty) as qty')
            )
            ->groupBy('it.id', 'it.name', 'u.name', 'o.id_outlet', 'o.nama_outlet')
            ->get();

        $data2 = DB::table('good_receive_outlet_suppliers as gr')
            ->join('good_receive_outlet_supplier_items as i', 'gr.id', '=', 'i.good_receive_id')
            ->join('items as it', 'i.item_id', '=', 'it.id')
            ->join('units as u', 'i.unit_id', '=', 'u.id')
            ->join('tbl_data_outlet as o', 'gr.outlet_id', '=', 'o.id_outlet')
            ->whereDate('gr.receive_date', '>=', $dateFrom)
            ->whereDate('gr.receive_date', '<=', $dateTo)
            ->select(
                'it.id as item_id',
                'it.name as item_name',
                'u.name as unit_name',
                'o.id_outlet',
                'o.nama_outlet',
                DB::raw('SUM(i.qty_received) as qty')
            )
            ->groupBy('it.id', 'it.name', 'u.name', 'o.id_outlet', 'o.nama_outlet')
            ->get();

        $data = $data1->concat($data2);

        if ($this->rekapFjHasSerialGrTables()) {
            $data3 = DB::table('outlet_serial_receive_headers as h')
                ->join('outlet_serial_receive_items as si', 'h.id', '=', 'si.header_id')
                ->join('items as it', 'si.item_id', '=', 'it.id')
                ->join('units as u', 'si.unit_id', '=', 'u.id')
                ->join('tbl_data_outlet as o', 'h.outlet_id', '=', 'o.id_outlet')
                ->whereDate('h.receive_date', '>=', $dateFrom)
                ->whereDate('h.receive_date', '<=', $dateTo)
                ->whereNull('h.deleted_at')
                ->select(
                    'it.id as item_id',
                    'it.name as item_name',
                    'u.name as unit_name',
                    'o.id_outlet',
                    'o.nama_outlet',
                    DB::raw('SUM(si.qty) as qty')
                )
                ->groupBy('it.id', 'it.name', 'u.name', 'o.id_outlet', 'o.nama_outlet')
                ->get();

            $data = $data->concat($data3);
        }

        return $data;
    }

    /**
     * Report Receiving Sheet
     * 
     * CRITICAL COMPLEX FUNCTION - Shows daily cost vs sales comparison
     * 
     * Combines data from multiple sources:
     * - outlet_food_good_receives (cost data)
     * - retail_food (approved cash purchases)
     * - orders (sales/omzet data)
     * - good_receive_outlet_suppliers (supplier direct purchases)
     * - Breakdown per warehouse and supplier
     * 
     * Performance Warning: Multiple separate queries that could be optimized
     * 
     * @param Request $request
     * @return \Inertia\Response
     */
    public function reportReceivingSheet(Request $request)
    {
        $payload = $this->buildReceivingSheetPayload($request);
        $user = auth()->user();

        $outlets = $this->getCachedActiveOutletsIdName();
        if ($user->id_outlet != 1) {
            $outlets = collect($outlets)
                ->where('id_outlet', $user->id_outlet)
                ->values();
        }

        return Inertia::render('Report/ReceivingSheet', [
            'report' => $payload['report'],
            'outlets' => $outlets,
            'warehouseColumns' => $payload['warehouseColumns'],
            'suppliers' => $payload['suppliers'],
            'filters' => $payload['filters'],
            'user' => $user,
        ]);
    }

    /**
     * Export Receiving Sheet to Excel (warna kolom sama dengan UI).
     */
    public function exportReceivingSheet(Request $request)
    {
        $payload = $this->buildReceivingSheetPayload($request);
        $outletLabel = 'Semua Outlet';
        if (! empty($payload['filters']['outlet'])) {
            $outletLabel = DB::table('tbl_data_outlet')
                ->where('id_outlet', $payload['filters']['outlet'])
                ->value('nama_outlet') ?: ('Outlet #'.$payload['filters']['outlet']);
        }

        $filename = 'Receiving_Sheet_'.date('Y-m-d_His').'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\ReceivingSheetExport(
                $payload['report']->all(),
                $payload['warehouseColumns'],
                $payload['suppliers']->all(),
                [
                    'outlet_label' => $outletLabel,
                    'date_from' => $payload['filters']['date_from'] ?: '-',
                    'date_to' => $payload['filters']['date_to'] ?: '-',
                ]
            ),
            $filename
        );
    }

    /**
     * Build Receiving Sheet rows + columns (shared by page + Excel export).
     *
     * @return array{
     *   report: \Illuminate\Support\Collection,
     *   warehouseColumns: list<array{key: string, name: string}>,
     *   suppliers: \Illuminate\Support\Collection,
     *   filters: array{outlet: mixed, date_from: mixed, date_to: mixed}
     * }
     */
    private function buildReceivingSheetPayload(Request $request): array
    {
        $outlet = $request->input('outlet');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $user = auth()->user();
        if ($user->id_outlet != 1) {
            $outlet = $user->id_outlet;
        }

        $outletQrCode = null;
        if ($outlet) {
            $outletQrCode = DB::table('tbl_data_outlet')
                ->where('id_outlet', $outlet)
                ->value('qr_code');
        }

        $salesQuery = DB::table('orders')
            ->select(
                DB::raw('DATE(created_at) as tanggal'),
                DB::raw('SUM(grand_total) as omzet')
            );
        if ($outletQrCode) {
            $salesQuery->where('kode_outlet', $outletQrCode);
        }
        if ($dateFrom) {
            $salesQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $salesQuery->whereDate('created_at', '<=', $dateTo);
        }
        $salesData = $salesQuery
            ->where('status', 'paid')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()
            ->keyBy('tanggal');

        $warehouseSpendByDate = [];
        $addWarehouseSpend = function (array &$warehouseSpendByDate, $date, $warehouseName, $amount): void {
            $date = (string) $date;
            $amount = (float) $amount;
            $bucket = $this->receivingSheetWarehouseBucket($warehouseName);
            if ($date === '' || $amount == 0.0 || $bucket === null) {
                return;
            }
            if (! isset($warehouseSpendByDate[$date])) {
                $warehouseSpendByDate[$date] = [
                    'main_store' => 0.0,
                    'mk1' => 0.0,
                    'mk2' => 0.0,
                ];
            }
            $warehouseSpendByDate[$date][$bucket] += $amount;
        };

        $grSpendQuery = DB::table('outlet_food_good_receive_items as ofgri')
            ->join('outlet_food_good_receives as ofgr', 'ofgri.outlet_food_good_receive_id', '=', 'ofgr.id')
            ->join('delivery_orders as do', 'ofgr.delivery_order_id', '=', 'do.id')
            ->leftJoin('food_packing_lists as fpl', 'do.packing_list_id', '=', 'fpl.id')
            ->leftJoin('food_floor_orders as ffo', 'do.floor_order_id', '=', 'ffo.id')
            ->leftJoin('food_floor_order_items as ffoi', function ($join) {
                $join->on('ffoi.floor_order_id', '=', 'ffo.id')
                    ->on('ffoi.item_id', '=', 'ofgri.item_id');
            })
            ->leftJoin('warehouse_division as wd', 'fpl.warehouse_division_id', '=', 'wd.id')
            ->leftJoin('warehouses as w', 'wd.warehouse_id', '=', 'w.id')
            ->whereNull('ofgr.deleted_at')
            ->whereNotNull('w.id')
            ->select(
                'ofgr.receive_date as tanggal',
                'w.name as warehouse_name',
                DB::raw('SUM(ofgri.received_qty * COALESCE(ffoi.price, 0)) as total')
            );
        if ($outlet) {
            $grSpendQuery->where('ofgr.outlet_id', $outlet);
        }
        if ($dateFrom) {
            $grSpendQuery->whereDate('ofgr.receive_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $grSpendQuery->whereDate('ofgr.receive_date', '<=', $dateTo);
        }
        foreach ($grSpendQuery->groupBy('ofgr.receive_date', 'w.name')->get() as $row) {
            $addWarehouseSpend($warehouseSpendByDate, $row->tanggal, $row->warehouse_name, $row->total);
        }

        if ($this->rekapFjHasSerialGrTables()) {
            $gsrPriceExpr = $this->rekapFjSerialGrEffectivePriceSql('it');
            $gsrSpendQuery = DB::table('outlet_serial_receive_items as si')
                ->join('outlet_serial_receive_headers as h', 'si.header_id', '=', 'h.id')
                ->join('items as it', 'si.item_id', '=', 'it.id')
                ->leftJoin('warehouse_division as wd', 'it.warehouse_division_id', '=', 'wd.id')
                ->leftJoin('warehouses as w', 'wd.warehouse_id', '=', 'w.id')
                ->whereNull('h.deleted_at')
                ->where('h.status', 'completed')
                ->whereNotNull('w.id')
                ->select(
                    'h.receive_date as tanggal',
                    'w.name as warehouse_name',
                    DB::raw("SUM(si.qty * ({$gsrPriceExpr})) as total")
                );
            if ($outlet) {
                $gsrSpendQuery->where('h.outlet_id', $outlet);
            }
            if ($dateFrom) {
                $gsrSpendQuery->whereDate('h.receive_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $gsrSpendQuery->whereDate('h.receive_date', '<=', $dateTo);
            }
            foreach ($gsrSpendQuery->groupBy('h.receive_date', 'w.name')->get() as $row) {
                $addWarehouseSpend($warehouseSpendByDate, $row->tanggal, $row->warehouse_name, $row->total);
            }
        }

        $rwsSpendQuery = DB::table('retail_warehouse_sales as rws')
            ->join('customers as c', 'rws.customer_id', '=', 'c.id')
            ->leftJoin('warehouse_division as wd', 'rws.warehouse_division_id', '=', 'wd.id')
            ->leftJoin('warehouses as w', function ($join) {
                $join->on('w.id', '=', DB::raw('COALESCE(wd.warehouse_id, rws.warehouse_id)'));
            })
            ->where('rws.status', 'completed')
            ->where('c.type', 'branch')
            ->whereNotNull('w.id')
            ->select(
                'rws.sale_date as tanggal',
                'w.name as warehouse_name',
                DB::raw('SUM(COALESCE(rws.total_amount, 0)) as total')
            );
        if ($outlet) {
            $rwsSpendQuery->where('c.id_outlet', $outlet);
        }
        if ($dateFrom) {
            $rwsSpendQuery->whereDate('rws.sale_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $rwsSpendQuery->whereDate('rws.sale_date', '<=', $dateTo);
        }
        foreach ($rwsSpendQuery->groupBy('rws.sale_date', 'w.name')->get() as $row) {
            $addWarehouseSpend($warehouseSpendByDate, $row->tanggal, $row->warehouse_name, $row->total);
        }

        $retailSupplierQuery = DB::table('retail_food as rf')
            ->join('suppliers as s', 'rf.supplier_id', '=', 's.id')
            ->where('rf.status', 'approved')
            ->whereNull('rf.deleted_at')
            ->whereNotNull('rf.supplier_id')
            ->select(
                'rf.transaction_date as tanggal',
                's.id as supplier_id',
                's.name as supplier_name',
                DB::raw('SUM(COALESCE(rf.total_amount, 0)) as total')
            );
        if ($outlet) {
            $retailSupplierQuery->where('rf.outlet_id', $outlet);
        }
        if ($dateFrom) {
            $retailSupplierQuery->whereDate('rf.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $retailSupplierQuery->whereDate('rf.transaction_date', '<=', $dateTo);
        }
        $retailSupplierData = $retailSupplierQuery
            ->groupBy('rf.transaction_date', 's.id', 's.name')
            ->get();

        $suppliers = $retailSupplierData->map(function ($row) {
            return [
                'id' => $row->supplier_id,
                'name' => $row->supplier_name,
            ];
        })->unique('id')->sortBy('name')->values();

        $supplierSpendByDate = [];
        foreach ($retailSupplierData as $row) {
            $date = (string) $row->tanggal;
            $sid = $row->supplier_id;
            if (! isset($supplierSpendByDate[$date])) {
                $supplierSpendByDate[$date] = [];
            }
            $supplierSpendByDate[$date][$sid] = (float) $row->total;
        }

        $warehouseColumns = [
            ['key' => 'main_store', 'name' => 'Main Store'],
            ['key' => 'mk1', 'name' => 'MK1 Hot Kitchen'],
            ['key' => 'mk2', 'name' => 'MK2 Cold Kitchen'],
        ];

        $allDates = collect($salesData->keys())
            ->merge(collect($warehouseSpendByDate)->keys())
            ->merge(collect($supplierSpendByDate)->keys())
            ->unique()
            ->sort();

        $report = [];
        foreach ($allDates as $date) {
            $date = (string) $date;
            $mainStore = (float) ($warehouseSpendByDate[$date]['main_store'] ?? 0);
            $mk1 = (float) ($warehouseSpendByDate[$date]['mk1'] ?? 0);
            $mk2 = (float) ($warehouseSpendByDate[$date]['mk2'] ?? 0);
            $supplierTotal = array_sum($supplierSpendByDate[$date] ?? []);
            $cost = $mainStore + $mk1 + $mk2 + $supplierTotal;
            $omzet = (float) ($salesData->get($date)?->omzet ?? 0);
            $persentase = $omzet > 0 ? ($cost / $omzet) * 100 : 0;

            $row = [
                'tanggal' => $date,
                'omzet' => $omzet,
                'main_store' => $mainStore,
                'mk1' => $mk1,
                'mk2' => $mk2,
                'cost' => $cost,
                'persentase_cost' => round($persentase, 2),
            ];
            foreach ($suppliers as $sp) {
                $row['supplier_'.$sp['id']] = (float) ($supplierSpendByDate[$date][$sp['id']] ?? 0);
            }
            $report[] = $row;
        }

        return [
            'report' => collect($report)->sortByDesc('tanggal')->values(),
            'warehouseColumns' => $warehouseColumns,
            'suppliers' => $suppliers,
            'filters' => [
                'outlet' => $outlet,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ];
    }

    /**
     * Map nama warehouse ke bucket kolom Receiving Sheet.
     */
    private function receivingSheetWarehouseBucket(?string $warehouseName): ?string
    {
        $whName = strtoupper(trim((string) $warehouseName));
        if ($whName === '') {
            return null;
        }
        if ($whName === 'MAIN STORE' || str_contains($whName, 'MAIN STORE')) {
            return 'main_store';
        }
        if ($whName === 'MK1 HOT KITCHEN' || str_starts_with($whName, 'MK1')) {
            return 'mk1';
        }
        if ($whName === 'MK2 COLD KITCHEN' || str_starts_with($whName, 'MK2')) {
            return 'mk2';
        }

        return null;
    }

    /**
     * Detail lazy-load Receiving Sheet (warehouse / supplier Retail Food).
     */
    public function receivingSheetDetail(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:warehouse,supplier',
            'key' => 'required|string',
            'outlet' => 'nullable',
        ]);

        $user = auth()->user();
        $outlet = $request->input('outlet');
        if ($user->id_outlet != 1) {
            $outlet = $user->id_outlet;
        }
        if (! $outlet) {
            return response()->json(['error' => 'Outlet wajib dipilih'], 422);
        }

        $date = $request->input('date');
        $type = $request->input('type');
        $key = $request->input('key');

        if ($type === 'supplier') {
            return response()->json($this->receivingSheetSupplierDetail((int) $outlet, $date, (int) $key));
        }

        if (! in_array($key, ['main_store', 'mk1', 'mk2'], true)) {
            return response()->json(['error' => 'Warehouse key tidak valid'], 422);
        }

        return response()->json($this->receivingSheetWarehouseDetail((int) $outlet, $date, $key));
    }

    private function receivingSheetWarehouseDetail(int $outletId, string $date, string $bucket): array
    {
        $labels = [
            'main_store' => 'Main Store',
            'mk1' => 'MK1 Hot Kitchen',
            'mk2' => 'MK2 Cold Kitchen',
        ];
        $transactions = [];

        // GR Food
        $grRows = DB::table('outlet_food_good_receive_items as ofgri')
            ->join('outlet_food_good_receives as ofgr', 'ofgri.outlet_food_good_receive_id', '=', 'ofgr.id')
            ->join('delivery_orders as do', 'ofgr.delivery_order_id', '=', 'do.id')
            ->leftJoin('food_packing_lists as fpl', 'do.packing_list_id', '=', 'fpl.id')
            ->leftJoin('food_floor_orders as ffo', 'do.floor_order_id', '=', 'ffo.id')
            ->leftJoin('food_floor_order_items as ffoi', function ($join) {
                $join->on('ffoi.floor_order_id', '=', 'ffo.id')
                    ->on('ffoi.item_id', '=', 'ofgri.item_id');
            })
            ->leftJoin('warehouse_division as wd', 'fpl.warehouse_division_id', '=', 'wd.id')
            ->leftJoin('warehouses as w', 'wd.warehouse_id', '=', 'w.id')
            ->leftJoin('items as it', 'ofgri.item_id', '=', 'it.id')
            ->leftJoin('units as u', 'ofgri.unit_id', '=', 'u.id')
            ->leftJoin('users as usr_ro', 'ffo.user_id', '=', 'usr_ro.id')
            ->leftJoin('users as usr_recv', 'ofgr.created_by', '=', 'usr_recv.id')
            ->whereNull('ofgr.deleted_at')
            ->where('ofgr.outlet_id', $outletId)
            ->whereDate('ofgr.receive_date', $date)
            ->whereNotNull('w.name')
            ->select(
                'ofgr.id as txn_id',
                'ofgr.number as txn_number',
                'ffo.order_number as ro_number',
                'usr_ro.nama_lengkap as ro_creator',
                'usr_recv.nama_lengkap as received_by',
                'usr_ro.nama_lengkap as ordered_by',
                'it.name as item_name',
                'u.name as unit_name',
                'ofgri.received_qty as qty',
                DB::raw('COALESCE(ffoi.price, 0) as price'),
                DB::raw('(ofgri.received_qty * COALESCE(ffoi.price, 0)) as subtotal'),
                'w.name as warehouse_name'
            )
            ->orderBy('ofgr.number')
            ->orderBy('it.name')
            ->get()
            ->filter(fn ($row) => $this->receivingSheetWarehouseBucket($row->warehouse_name) === $bucket);

        foreach ($grRows->groupBy('txn_id') as $txnId => $items) {
            $first = $items->first();
            $transactions[] = [
                'source' => 'GR',
                'number' => $first->txn_number,
                'ro_number' => $first->ro_number,
                'ordered_by' => $first->ordered_by ?: '-',
                'ro_creator' => $first->ro_creator ?: '-',
                'received_by' => $first->received_by ?: '-',
                'total' => round($items->sum('subtotal'), 2),
                'items' => $items->map(fn ($i) => [
                    'name' => $i->item_name,
                    'qty' => (float) $i->qty,
                    'unit' => $i->unit_name ?: '-',
                    'price' => (float) $i->price,
                    'subtotal' => (float) $i->subtotal,
                ])->values(),
            ];
        }

        // GSR
        if ($this->rekapFjHasSerialGrTables()) {
            $gsrPriceExpr = $this->rekapFjSerialGrEffectivePriceSql('it');
            $gsrRows = DB::table('outlet_serial_receive_items as si')
                ->join('outlet_serial_receive_headers as h', 'si.header_id', '=', 'h.id')
                ->join('items as it', 'si.item_id', '=', 'it.id')
                ->leftJoin('warehouse_division as wd', 'it.warehouse_division_id', '=', 'wd.id')
                ->leftJoin('warehouses as w', 'wd.warehouse_id', '=', 'w.id')
                ->leftJoin('units as u', 'si.unit_id', '=', 'u.id')
                ->leftJoin('users as usr_recv', 'h.created_by', '=', 'usr_recv.id')
                ->leftJoin('delivery_orders as do', 'si.delivery_order_id', '=', 'do.id')
                ->leftJoin('food_floor_orders as ffo', 'do.floor_order_id', '=', 'ffo.id')
                ->leftJoin('users as usr_ro', 'ffo.user_id', '=', 'usr_ro.id')
                ->whereNull('h.deleted_at')
                ->where('h.status', 'completed')
                ->where('h.outlet_id', $outletId)
                ->whereDate('h.receive_date', $date)
                ->whereNotNull('w.name')
                ->select(
                    'h.id as txn_id',
                    'h.number as txn_number',
                    'ffo.order_number as ro_number',
                    'usr_ro.nama_lengkap as ro_creator',
                    'usr_recv.nama_lengkap as received_by',
                    'usr_recv.nama_lengkap as ordered_by',
                    'it.name as item_name',
                    'u.name as unit_name',
                    DB::raw('SUM(si.qty) as qty'),
                    DB::raw("CASE WHEN SUM(si.qty) > 0 THEN SUM(si.qty * ({$gsrPriceExpr})) / SUM(si.qty) ELSE MAX({$gsrPriceExpr}) END as price"),
                    DB::raw("SUM(si.qty * ({$gsrPriceExpr})) as subtotal"),
                    'w.name as warehouse_name'
                )
                ->groupBy(
                    'h.id',
                    'h.number',
                    'ffo.order_number',
                    'usr_ro.nama_lengkap',
                    'usr_recv.nama_lengkap',
                    'it.name',
                    'u.name',
                    'w.name',
                    'it.warehouse_division_id',
                    'si.item_id',
                    'si.unit_id'
                )
                ->get()
                ->filter(fn ($row) => $this->receivingSheetWarehouseBucket($row->warehouse_name) === $bucket);

            foreach ($gsrRows->groupBy('txn_id') as $txnId => $items) {
                $first = $items->first();
                $transactions[] = [
                    'source' => 'GSR',
                    'number' => $first->txn_number,
                    'ro_number' => $first->ro_number,
                    'ordered_by' => $first->ordered_by ?: '-',
                    'ro_creator' => $first->ro_creator ?: '-',
                    'received_by' => $first->received_by ?: '-',
                    'total' => round($items->sum('subtotal'), 2),
                    'items' => $items->map(fn ($i) => [
                        'name' => $i->item_name,
                        'qty' => (float) $i->qty,
                        'unit' => $i->unit_name ?: '-',
                        'price' => (float) $i->price,
                        'subtotal' => (float) $i->subtotal,
                    ])->values(),
                ];
            }
        }

        // RWS
        $rwsHeaders = DB::table('retail_warehouse_sales as rws')
            ->join('customers as c', 'rws.customer_id', '=', 'c.id')
            ->leftJoin('warehouse_division as wd', 'rws.warehouse_division_id', '=', 'wd.id')
            ->leftJoin('warehouses as w', function ($join) {
                $join->on('w.id', '=', DB::raw('COALESCE(wd.warehouse_id, rws.warehouse_id)'));
            })
            ->leftJoin('users as usr', 'rws.created_by', '=', 'usr.id')
            ->where('rws.status', 'completed')
            ->where('c.type', 'branch')
            ->where('c.id_outlet', $outletId)
            ->whereDate('rws.sale_date', $date)
            ->whereNotNull('w.name')
            ->select(
                'rws.id as txn_id',
                'rws.number as txn_number',
                'usr.nama_lengkap as ordered_by',
                'w.name as warehouse_name',
                'rws.total_amount'
            )
            ->get()
            ->filter(fn ($row) => $this->receivingSheetWarehouseBucket($row->warehouse_name) === $bucket);

        if ($rwsHeaders->isNotEmpty()) {
            $rwsIds = $rwsHeaders->pluck('txn_id')->unique()->values();
            $rwsItems = DB::table('retail_warehouse_sale_items as rwsi')
                ->join('items as i', 'rwsi.item_id', '=', 'i.id')
                ->whereIn('rwsi.retail_warehouse_sale_id', $rwsIds)
                ->select(
                    'rwsi.retail_warehouse_sale_id as txn_id',
                    'i.name as item_name',
                    'rwsi.qty',
                    'rwsi.unit as unit_name',
                    'rwsi.price',
                    'rwsi.subtotal'
                )
                ->get()
                ->groupBy('txn_id');

            foreach ($rwsHeaders as $header) {
                $items = $rwsItems->get($header->txn_id, collect());
                $transactions[] = [
                    'source' => 'RWS',
                    'number' => $header->txn_number,
                    'ro_number' => null,
                    'ordered_by' => $header->ordered_by ?: '-',
                    'total' => round((float) ($items->sum('subtotal') ?: $header->total_amount), 2),
                    'items' => $items->map(fn ($i) => [
                        'name' => $i->item_name,
                        'qty' => (float) $i->qty,
                        'unit' => $i->unit_name ?: '-',
                        'price' => (float) $i->price,
                        'subtotal' => (float) $i->subtotal,
                    ])->values(),
                ];
            }
        }

        usort($transactions, fn ($a, $b) => strcmp((string) $a['number'], (string) $b['number']));

        return [
            'title' => ($labels[$bucket] ?? $bucket).' — '.$date,
            'type' => 'warehouse',
            'key' => $bucket,
            'date' => $date,
            'transactions' => array_values($transactions),
            'grand_total' => round(collect($transactions)->sum('total'), 2),
        ];
    }

    private function receivingSheetSupplierDetail(int $outletId, string $date, int $supplierId): array
    {
        $supplierName = DB::table('suppliers')->where('id', $supplierId)->value('name') ?: 'Supplier';

        $headers = DB::table('retail_food as rf')
            ->leftJoin('users as usr', 'rf.created_by', '=', 'usr.id')
            ->where('rf.status', 'approved')
            ->whereNull('rf.deleted_at')
            ->where('rf.outlet_id', $outletId)
            ->where('rf.supplier_id', $supplierId)
            ->whereDate('rf.transaction_date', $date)
            ->select(
                'rf.id as txn_id',
                'rf.retail_number as txn_number',
                'usr.nama_lengkap as ordered_by',
                'rf.total_amount'
            )
            ->orderBy('rf.retail_number')
            ->get();

        $itemsByTxn = collect();
        if ($headers->isNotEmpty()) {
            $itemsByTxn = DB::table('retail_food_items as rfi')
                ->whereIn('rfi.retail_food_id', $headers->pluck('txn_id'))
                ->select(
                    'rfi.retail_food_id as txn_id',
                    'rfi.item_name as item_name',
                    'rfi.qty',
                    'rfi.unit as unit_name',
                    'rfi.price',
                    'rfi.subtotal'
                )
                ->orderBy('rfi.item_name')
                ->get()
                ->groupBy('txn_id');
        }

        $transactions = [];
        foreach ($headers as $header) {
            $items = $itemsByTxn->get($header->txn_id, collect());
            $transactions[] = [
                'source' => 'Retail Food',
                'number' => $header->txn_number,
                'ro_number' => null,
                'ordered_by' => $header->ordered_by ?: '-',
                'total' => round((float) ($items->sum('subtotal') ?: $header->total_amount), 2),
                'items' => $items->map(fn ($i) => [
                    'name' => $i->item_name,
                    'qty' => (float) $i->qty,
                    'unit' => $i->unit_name ?: '-',
                    'price' => (float) $i->price,
                    'subtotal' => (float) $i->subtotal,
                ])->values(),
            ];
        }

        return [
            'title' => $supplierName.' — '.$date,
            'type' => 'supplier',
            'key' => (string) $supplierId,
            'date' => $date,
            'transactions' => $transactions,
            'grand_total' => round(collect($transactions)->sum('total'), 2),
        ];
    }

    /**
     * FJ Detail - Food & Juice Distribution Detail
     * 
     * CRITICAL COMPLEX FUNCTION - Returns detailed FJ distribution items
     * 
     * Breakdown by warehouse categories:
     * - Main Kitchen (MK1 Hot Kitchen, MK2 Cold Kitchen)
     * - Main Store (excluding Chemical, Stationary, Marketing)
     * - Chemical
     * - Stationary
     * - Marketing
     * 
     * Uses helper functions (closures) for reusable query logic
     * Only uses GR data (not GR Supplier) to match main report
     * 
     * Performance Warning: Multiple queries with complex JOINs
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function fjDetail(Request $request)
    {
        $request->validate([
            'customer' => 'required|string',
            'from' => 'required|date',
            'to' => 'required|date',
        ]);

        $customer = $request->customer;
        $from = $request->from;
        $to = $request->to;

        // GR Food + GR Serial (sama dengan rekap FJ utama)
        $getGRData = function ($warehouseCondition, $subCategoryCondition = null, $excludeSubCategories = null) use ($customer, $from, $to) {
            $food = $this->rekapFjFetchFoodGrDetailRows($customer, $from, $to, $warehouseCondition, $subCategoryCondition, $excludeSubCategories);
            $serial = $this->rekapFjFetchSerialGrDetailRows($customer, $from, $to, $warehouseCondition, $subCategoryCondition, $excludeSubCategories);

            return $this->rekapFjMergeFjDetailRows($food, $serial);
        };

        // Get data from outlet_food_good_receives (only GR, no GR Supplier to match main report)
        $mainKitchenGR = $getGRData(['MK1 Hot Kitchen', 'MK2 Cold Kitchen']);
        $mainStoreGR = $getGRData('MAIN STORE', null, ['Chemical', 'Stationary', 'Marketing']);
        $chemicalGR = $getGRData('MAIN STORE', 'Chemical');
        $stationaryGR = $getGRData('MAIN STORE', 'Stationary');
        $marketingGR = $getGRData('MAIN STORE', 'Marketing');

        // Add source identifier to each dataset
        $mainKitchenGR->each(function($item) {
            $item->source = 'GR';
        });
        $mainStoreGR->each(function($item) {
            $item->source = 'GR';
        });
        $chemicalGR->each(function($item) {
            $item->source = 'GR';
        });
        $stationaryGR->each(function($item) {
            $item->source = 'GR';
        });
        $marketingGR->each(function($item) {
            $item->source = 'GR';
        });

        // Use only GR data (no GR Supplier to match main report)
        $mainKitchen = $mainKitchenGR;
        $mainStore = $mainStoreGR;
        $chemical = $chemicalGR;
        $stationary = $stationaryGR;
        $marketing = $marketingGR;

        return response()->json([
            'main_kitchen' => [
                'gr' => $mainKitchenGR,
                'gr_supplier' => collect(),
                'retail_food' => collect(),
                'all' => $mainKitchen
            ],
            'main_store' => [
                'gr' => $mainStoreGR,
                'gr_supplier' => collect(),
                'retail_food' => collect(),
                'all' => $mainStore
            ],
            'chemical' => [
                'gr' => $chemicalGR,
                'gr_supplier' => collect(),
                'retail_food' => collect(),
                'all' => $chemical
            ],
            'stationary' => [
                'gr' => $stationaryGR,
                'gr_supplier' => collect(),
                'retail_food' => collect(),
                'all' => $stationary
            ],
            'marketing' => [
                'gr' => $marketingGR,
                'gr_supplier' => collect(),
                'retail_food' => collect(),
                'all' => $marketing
            ],
        ]);
    }

    /**
     * FJ Detail PDF
     * 
     * Generate PDF for FJ distribution detail
     * Uses same helper function logic as fjDetail()
     * 
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function fjDetailPdf(Request $request)
    {
        try {
            $request->validate([
                'customer' => 'required|string',
                'from' => 'required|date',
                'to' => 'required|date',
            ]);

            $customer = $request->customer;
            $from = $request->from;
            $to = $request->to;

        $getGRData = function ($warehouseCondition, $subCategoryCondition = null, $excludeSubCategories = null) use ($customer, $from, $to) {
            $food = $this->rekapFjFetchFoodGrDetailRows($customer, $from, $to, $warehouseCondition, $subCategoryCondition, $excludeSubCategories);
            $serial = $this->rekapFjFetchSerialGrDetailRows($customer, $from, $to, $warehouseCondition, $subCategoryCondition, $excludeSubCategories);

            return $this->rekapFjMergeFjDetailRows($food, $serial);
        };

        $mainKitchenGR = $getGRData(['MK1 Hot Kitchen', 'MK2 Cold Kitchen']);
        $mainStoreGR = $getGRData('MAIN STORE', null, ['Chemical', 'Stationary', 'Marketing']);
        $chemicalGR = $getGRData('MAIN STORE', 'Chemical');
        $stationaryGR = $getGRData('MAIN STORE', 'Stationary');
        $marketingGR = $getGRData('MAIN STORE', 'Marketing');

        $mainKitchen = $mainKitchenGR;
        $mainStore = $mainStoreGR;
        $chemical = $chemicalGR;
        $stationary = $stationaryGR;
        $marketing = $marketingGR;

            // Calculate totals
            $mainKitchenTotal = $mainKitchen->sum('subtotal');
            $mainStoreTotal = $mainStore->sum('subtotal');
            $chemicalTotal = $chemical->sum('subtotal');
            $stationaryTotal = $stationary->sum('subtotal');
            $marketingTotal = $marketing->sum('subtotal');
            $grandTotal = $mainKitchenTotal + $mainStoreTotal + $chemicalTotal + $stationaryTotal + $marketingTotal;

            // Generate PDF
            $pdf = \PDF::loadView('reports.fj-detail-pdf', [
                'customer' => $customer,
                'from' => $from,
                'to' => $to,
                'mainKitchen' => $mainKitchen,
                'mainStore' => $mainStore,
                'chemical' => $chemical,
                'stationary' => $stationary,
                'marketing' => $marketing,
                'mainKitchenTotal' => $mainKitchenTotal,
                'mainStoreTotal' => $mainStoreTotal,
                'chemicalTotal' => $chemicalTotal,
                'stationaryTotal' => $stationaryTotal,
                'marketingTotal' => $marketingTotal,
                'grandTotal' => $grandTotal,
            ]);

            // Optimize PDF settings for compact layout
            $pdf->setPaper('a4', 'landscape');
            $pdf->setOption('margin-top', 10);
            $pdf->setOption('margin-bottom', 10);
            $pdf->setOption('margin-left', 10);
            $pdf->setOption('margin-right', 10);
            $pdf->setOption('dpi', 96);

            // Clean filename from invalid characters and ensure it's safe
            $cleanCustomer = preg_replace('/[^a-zA-Z0-9\s\-_]/', '_', $customer);
            $cleanCustomer = trim($cleanCustomer);
            $cleanCustomer = preg_replace('/\s+/', '_', $cleanCustomer);
            $filename = "FJ_Detail_{$cleanCustomer}_{$from}_{$to}.pdf";
            
            return $pdf->download($filename);
            
        } catch (\Exception $e) {
            Log::error('FJ Detail PDF Error: ' . $e->getMessage(), [
                'customer' => $request->customer ?? 'unknown',
                'from' => $request->from ?? 'unknown',
                'to' => $request->to ?? 'unknown',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Gagal generate PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FJ Detail Excel
     * 
     * Export FJ distribution detail to Excel
     * Uses same helper function logic as fjDetail()
     * 
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function fjDetailExcel(Request $request)
    {
        try {
            $request->validate([
                'customer' => 'required|string',
                'from' => 'required|date',
                'to' => 'required|date',
            ]);

            $customer = $request->customer;
            $from = $request->from;
            $to = $request->to;

        $getGRData = function ($warehouseCondition, $subCategoryCondition = null, $excludeSubCategories = null) use ($customer, $from, $to) {
            $food = $this->rekapFjFetchFoodGrDetailRows($customer, $from, $to, $warehouseCondition, $subCategoryCondition, $excludeSubCategories);
            $serial = $this->rekapFjFetchSerialGrDetailRows($customer, $from, $to, $warehouseCondition, $subCategoryCondition, $excludeSubCategories);

            return $this->rekapFjMergeFjDetailRows($food, $serial);
        };

            $mainKitchenGR = $getGRData(['MK1 Hot Kitchen', 'MK2 Cold Kitchen']);
            $mainStoreGR = $getGRData('MAIN STORE', null, ['Chemical', 'Stationary', 'Marketing']);
            $chemicalGR = $getGRData('MAIN STORE', 'Chemical');
            $stationaryGR = $getGRData('MAIN STORE', 'Stationary');
            $marketingGR = $getGRData('MAIN STORE', 'Marketing');

            // Use only GR data (no GR Supplier to match main report)
            $mainKitchen = $mainKitchenGR;
            $mainStore = $mainStoreGR;
            $chemical = $chemicalGR;
            $stationary = $stationaryGR;
            $marketing = $marketingGR;

            // Prepare data for Excel
            $excelData = [];
            
            // Add header
            $excelData[] = [
                'Kategori',
                'Item Name',
                'Category',
                'Unit',
                'Qty Received',
                'Price',
                'Subtotal'
            ];

            // Add Main Kitchen data
            foreach ($mainKitchen as $item) {
                $excelData[] = [
                    'Main Kitchen',
                    $item->item_name,
                    $item->category,
                    $item->unit,
                    $item->received_qty,
                    $item->price,
                    $item->subtotal
                ];
            }

            // Add Main Store data
            foreach ($mainStore as $item) {
                $excelData[] = [
                    'Main Store',
                    $item->item_name,
                    $item->category,
                    $item->unit,
                    $item->received_qty,
                    $item->price,
                    $item->subtotal
                ];
            }

            // Add Chemical data
            foreach ($chemical as $item) {
                $excelData[] = [
                    'Chemical',
                    $item->item_name,
                    $item->category,
                    $item->unit,
                    $item->received_qty,
                    $item->price,
                    $item->subtotal
                ];
            }

            // Add Stationary data
            foreach ($stationary as $item) {
                $excelData[] = [
                    'Stationary',
                    $item->item_name,
                    $item->category,
                    $item->unit,
                    $item->received_qty,
                    $item->price,
                    $item->subtotal
                ];
            }

            // Add Marketing data
            foreach ($marketing as $item) {
                $excelData[] = [
                    'Marketing',
                    $item->item_name,
                    $item->category,
                    $item->unit,
                    $item->received_qty,
                    $item->price,
                    $item->subtotal
                ];
            }

            // Create Excel file
            $filename = 'FJ_Detail_' . $customer . '_' . $from . '_' . $to . '.xlsx';
            
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\FjDetailExport($excelData),
                $filename
            );

        } catch (\Exception $e) {
            Log::error('FJ Detail Excel error: ' . $e->getMessage());
            Log::error('FJ Detail Excel error trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Terjadi kesalahan saat generate Excel: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Warehouse Sales Detail
     * 
     * Returns detailed items for warehouse sales
     * Grouped by sub-category
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function warehouseSalesDetail(Request $request)
    {
        $request->validate([
            'customer' => 'required|string',
            'from' => 'required|date',
            'to' => 'required|date',
        ]);

        $items = DB::table('warehouse_sales as ws')
            ->join('warehouse_sale_items as wsi', 'ws.id', '=', 'wsi.warehouse_sale_id')
            ->join('warehouses as w', 'ws.target_warehouse_id', '=', 'w.id')
            ->join('items as it', 'wsi.item_id', '=', 'it.id')
            ->join('sub_categories as sc', 'it.sub_category_id', '=', 'sc.id')
            ->where('w.name', $request->customer)
            ->whereDate('ws.date', '>=', $request->from)
            ->whereDate('ws.date', '<=', $request->to)
            ->whereNull('ws.deleted_at') // Filter warehouse sales yang belum dihapus
            ->select(
                'sc.name as category',
                'sc.name as sub_category',
                'it.name as item_name',
                'wsi.qty_small',
                'wsi.qty_medium',
                'wsi.qty_large',
                'wsi.price',
                'wsi.total',
                'ws.number as sale_number',
                'ws.date as sale_date'
            )
            ->orderBy('sc.name')
            ->orderBy('it.name')
            ->get();

        // Group by sub_category
        $grouped = [];
        foreach ($items as $item) {
            $subCat = $item->sub_category;
            if (!isset($grouped[$subCat])) $grouped[$subCat] = [];
            $grouped[$subCat][] = $item;
        }
        
        return response()->json($grouped);
    }

    /**
     * Warehouse Detail PDF
     * 
     * Generate PDF for warehouse sales detail
     * 
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function warehouseDetailPdf(Request $request)
    {
        try {
            $request->validate([
                'customer' => 'required|string',
                'from' => 'required|date',
                'to' => 'required|date',
            ]);

            $customer = $request->customer;
            $from = $request->from;
            $to = $request->to;

            // Get warehouse sales detail data with error handling
            $warehouseData = DB::table('warehouse_sales as ws')
                ->join('warehouse_sale_items as wsi', 'ws.id', '=', 'wsi.warehouse_sale_id')
                ->join('warehouses as w', 'ws.target_warehouse_id', '=', 'w.id')
                ->join('items as it', 'wsi.item_id', '=', 'it.id')
                ->leftJoin('sub_categories as sc', 'it.sub_category_id', '=', 'sc.id')
                ->where('w.name', $customer)
                ->whereDate('ws.date', '>=', $from)
                ->whereDate('ws.date', '<=', $to)
                ->whereNull('ws.deleted_at') // Filter warehouse sales yang belum dihapus
                ->select(
                    'it.name as item_name',
                    DB::raw('COALESCE(sc.name, "Uncategorized") as category'),
                    'wsi.qty_small',
                    'wsi.qty_medium',
                    'wsi.qty_large',
                    'wsi.price',
                    'wsi.total',
                    'ws.number as sale_number',
                    'ws.date as sale_date'
                )
                ->orderBy('category')
                ->orderBy('it.name')
                ->get();

            // Group by category
            $groupedData = [];
            foreach ($warehouseData as $item) {
                $category = $item->category ?: 'Uncategorized';
                if (!isset($groupedData[$category])) {
                    $groupedData[$category] = [];
                }
                $groupedData[$category][] = $item;
            }

            // Calculate totals
            $totalAmount = $warehouseData->sum('total');

            // Generate PDF
            $pdf = \PDF::loadView('reports.warehouse-detail-pdf', [
                'customer' => $customer,
                'from' => $from,
                'to' => $to,
                'detailData' => $groupedData,
                'totalAmount' => $totalAmount,
            ]);

            // Optimize PDF settings for compact layout
            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('margin-top', 10);
            $pdf->setOption('margin-bottom', 10);
            $pdf->setOption('margin-left', 10);
            $pdf->setOption('margin-right', 10);
            $pdf->setOption('dpi', 96);

            // Clean filename from invalid characters and ensure it's safe
            $cleanCustomer = preg_replace('/[^a-zA-Z0-9\s\-_]/', '_', $customer);
            $cleanCustomer = trim($cleanCustomer); // Remove leading/trailing spaces
            $cleanCustomer = preg_replace('/\s+/', '_', $cleanCustomer); // Replace multiple spaces with single underscore
            $filename = "Warehouse_Detail_{$cleanCustomer}_{$from}_{$to}.pdf";
            
            return $pdf->download($filename);
            
        } catch (\Exception $e) {
            Log::error('Warehouse Detail PDF Error: ' . $e->getMessage(), [
                'customer' => $request->customer ?? 'unknown',
                'from' => $request->from ?? 'unknown',
                'to' => $request->to ?? 'unknown',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Gagal generate PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Warehouse Detail Excel
     * 
     * Export warehouse sales detail to Excel
     * 
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function warehouseDetailExcel(Request $request)
    {
        try {
            $request->validate([
                'customer' => 'required|string',
                'from' => 'required|date',
                'to' => 'required|date',
            ]);

            $customer = $request->customer;
            $from = $request->from;
            $to = $request->to;

            // Get warehouse sales data
            $warehouseData = DB::table('warehouse_sales as ws')
                ->join('warehouse_sale_items as wsi', 'ws.id', '=', 'wsi.warehouse_sale_id')
                ->join('items as i', 'wsi.item_id', '=', 'i.id')
                ->join('categories as c', 'i.category_id', '=', 'c.id')
                ->join('units as u', 'wsi.unit_id', '=', 'u.id')
                ->join('tbl_data_outlet as o', 'ws.outlet_id', '=', 'o.id_outlet')
                ->where('o.nama_outlet', $customer)
                ->whereDate('ws.sales_date', '>=', $from)
                ->whereDate('ws.sales_date', '<=', $to)
                ->select(
                    'i.name as item_name',
                    'c.name as category',
                    'u.name as unit',
                    DB::raw('SUM(wsi.qty) as qty'),
                    DB::raw('AVG(wsi.price) as price'),
                    DB::raw('SUM(wsi.qty * wsi.price) as subtotal')
                )
                ->groupBy('i.name', 'c.name', 'u.name')
                ->orderBy('c.name')
                ->orderBy('i.name')
                ->get();

            // Prepare data for Excel
            $excelData = [];
            
            // Add header
            $excelData[] = [
                'Item Name',
                'Category',
                'Unit',
                'Qty',
                'Price',
                'Subtotal'
            ];

            // Add warehouse data
            foreach ($warehouseData as $item) {
                $excelData[] = [
                    $item->item_name,
                    $item->category,
                    $item->unit,
                    $item->qty,
                    $item->price,
                    $item->subtotal
                ];
            }

            // Create Excel file
            $filename = 'Warehouse_Detail_' . $customer . '_' . $from . '_' . $to . '.xlsx';
            
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\FjDetailExport($excelData),
                $filename
            );

        } catch (\Exception $e) {
            Log::error('Warehouse Detail Excel error: ' . $e->getMessage());
            return response()->json(['error' => 'Terjadi kesalahan saat generate Excel: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Track Penjualan Item Warehouse
     *
     * Aggregate qty/value from antar gudang, retail warehouse sale, and outlet GR.
     */
    public function reportWarehouseItemSales(Request $request)
    {
        $warehouses = $this->getCachedWarehouses();
        $items = DB::table('items')
            ->where('status', 'active')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $filters = [
            'dateFrom' => $request->input('dateFrom', ''),
            'dateTo' => $request->input('dateTo', ''),
            'warehouse_id' => $request->input('warehouse_id', ''),
            'item_id' => $request->input('item_id', ''),
            'sources' => $request->input('sources', 'antar_gudang,retail,outlet_gr'),
            'search' => $request->input('search', ''),
        ];

        $shouldLoad = $request->filled('dateFrom') || $request->filled('dateTo') || $request->boolean('load');

        if (!$shouldLoad) {
            return Inertia::render('Report/ReportWarehouseItemSales', [
                'warehouses' => $warehouses,
                'itemOptions' => $items,
                'summary' => null,
                'monthly' => [],
                'items' => [],
                'filters' => $filters,
                'loaded' => false,
            ]);
        }

        $aggregated = $this->buildWarehouseItemSalesData($request);

        return Inertia::render('Report/ReportWarehouseItemSales', [
            'warehouses' => $warehouses,
            'itemOptions' => $items,
            'summary' => $aggregated['summary'],
            'monthly' => $aggregated['monthly'],
            'items' => $aggregated['items'],
            'filters' => $filters,
            'loaded' => true,
        ]);
    }

    /**
     * Export Track Penjualan Item Warehouse to Excel
     */
    public function exportWarehouseItemSales(Request $request)
    {
        if (!$request->filled('dateFrom') && !$request->filled('dateTo')) {
            return redirect()->back()->with('error', 'Pilih rentang tanggal terlebih dahulu.');
        }

        $aggregated = $this->buildWarehouseItemSalesData($request);

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\WarehouseItemSalesExport(
                $aggregated['items'],
                $aggregated['monthly'],
                $aggregated['summary'],
                [
                    'dateFrom' => $request->input('dateFrom'),
                    'dateTo' => $request->input('dateTo'),
                    'warehouse_id' => $request->input('warehouse_id'),
                    'item_id' => $request->input('item_id'),
                    'sources' => $request->input('sources', 'antar_gudang,retail,outlet_gr'),
                ]
            ),
            'Track_Penjualan_Item_Warehouse_' . ($request->dateFrom ?: 'all') . '_' . ($request->dateTo ?: 'all') . '.xlsx'
        );
    }

    /**
     * Build aggregated warehouse item sales from 3 sources.
     *
     * @return array{summary: array, monthly: array, items: array}
     */
    protected function buildWarehouseItemSalesData(Request $request): array
    {
        $dateFrom = $request->input('dateFrom');
        $dateTo = $request->input('dateTo');
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $itemId = $request->filled('item_id') ? (int) $request->item_id : null;
        $search = $request->input('search');

        $enabledSources = array_filter(array_map('trim', explode(',', (string) $request->input('sources', 'antar_gudang,retail,outlet_gr'))));
        if (empty($enabledSources)) {
            $enabledSources = ['antar_gudang', 'retail', 'outlet_gr'];
        }

        $rows = collect();

        if (in_array('antar_gudang', $enabledSources, true)) {
            $rows = $rows->merge($this->fetchWarehouseItemSalesAntarGudang($dateFrom, $dateTo, $warehouseId, $itemId, $search));
        }
        if (in_array('retail', $enabledSources, true)) {
            $rows = $rows->merge($this->fetchWarehouseItemSalesRetail($dateFrom, $dateTo, $warehouseId, $itemId, $search));
        }
        if (in_array('outlet_gr', $enabledSources, true)) {
            $rows = $rows->merge($this->fetchWarehouseItemSalesOutletGr($dateFrom, $dateTo, $warehouseId, $itemId, $search));
        }

        $aggregated = $this->aggregateWarehouseItemSalesRows($rows);

        // Nilai beli = qty jual x harga beli supplier terakhir yang sudah diterima, dikonversi ke unit kecil.
        return $this->applyWarehouseItemSalesPurchaseCost($aggregated, $rows);
    }

    protected function fetchWarehouseItemSalesAntarGudang(?string $dateFrom, ?string $dateTo, ?int $warehouseId, ?int $itemId, ?string $search)
    {
        $qtyExpr = 'COALESCE(wsi.qty_small, 0)';

        $query = DB::table('warehouse_sales as ws')
            ->join('warehouse_sale_items as wsi', 'ws.id', '=', 'wsi.warehouse_sale_id')
            ->join('items as it', 'wsi.item_id', '=', 'it.id')
            ->leftJoin('units as us', 'it.small_unit_id', '=', 'us.id')
            ->leftJoin('units as um', 'it.medium_unit_id', '=', 'um.id')
            ->leftJoin('units as ul', 'it.large_unit_id', '=', 'ul.id')
            ->whereNull('ws.deleted_at')
            ->whereNull('wsi.deleted_at')
            ->select($this->warehouseItemSalesSelectColumns(
                "DATE_FORMAT(ws.date, '%Y-%m')",
                "'antar_gudang'",
                "SUM({$qtyExpr})",
                'SUM(COALESCE(wsi.total, 0))'
            ))
            ->groupBy($this->warehouseItemSalesGroupByColumns("DATE_FORMAT(ws.date, '%Y-%m')"));

        if ($dateFrom) {
            $query->whereDate('ws.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('ws.date', '<=', $dateTo);
        }
        if ($warehouseId) {
            $query->where('ws.source_warehouse_id', $warehouseId);
        }
        if ($itemId) {
            $query->where('wsi.item_id', $itemId);
        }
        if ($search) {
            $query->where('it.name', 'like', '%' . $search . '%');
        }

        return $query->get();
    }

    protected function fetchWarehouseItemSalesRetail(?string $dateFrom, ?string $dateTo, ?int $warehouseId, ?int $itemId, ?string $search)
    {
        $qtySmallExpr = '
            CASE
                WHEN rwsi.unit = us.name OR rwsi.unit IS NULL OR rwsi.unit = "" THEN COALESCE(rwsi.qty, 0)
                WHEN rwsi.unit = um.name THEN COALESCE(rwsi.qty, 0) * COALESCE(NULLIF(it.small_conversion_qty, 0), 1)
                WHEN rwsi.unit = ul.name THEN COALESCE(rwsi.qty, 0) * COALESCE(NULLIF(it.small_conversion_qty, 0), 1) * COALESCE(NULLIF(it.medium_conversion_qty, 0), 1)
                ELSE COALESCE(rwsi.qty, 0)
            END
        ';
        $monthExpr = "DATE_FORMAT(COALESCE(rws.sale_date, DATE(rws.created_at)), '%Y-%m')";

        $normal = DB::table('retail_warehouse_sales as rws')
            ->join('retail_warehouse_sale_items as rwsi', 'rws.id', '=', 'rwsi.retail_warehouse_sale_id')
            ->join('items as it', 'rwsi.item_id', '=', 'it.id')
            ->leftJoin('units as us', 'it.small_unit_id', '=', 'us.id')
            ->leftJoin('units as um', 'it.medium_unit_id', '=', 'um.id')
            ->leftJoin('units as ul', 'it.large_unit_id', '=', 'ul.id')
            ->select($this->warehouseItemSalesSelectColumns(
                $monthExpr,
                "'retail'",
                "SUM({$qtySmallExpr})",
                'SUM(COALESCE(rwsi.subtotal, 0))'
            ))
            ->groupBy($this->warehouseItemSalesGroupByColumns($monthExpr));

        $this->applyRetailWarehouseItemSalesFilters($normal, $dateFrom, $dateTo, $warehouseId, $itemId, $search, 'rwsi.item_id');

        $serial = DB::table('retail_warehouse_sales as rws')
            ->join('retail_warehouse_sale_serial_items as rwss', 'rws.id', '=', 'rwss.retail_warehouse_sale_id')
            ->join('items as it', 'rwss.item_id', '=', 'it.id')
            ->leftJoin('units as us', 'it.small_unit_id', '=', 'us.id')
            ->leftJoin('units as um', 'it.medium_unit_id', '=', 'um.id')
            ->leftJoin('units as ul', 'it.large_unit_id', '=', 'ul.id')
            ->select($this->warehouseItemSalesSelectColumns(
                $monthExpr,
                "'retail'",
                'SUM(COALESCE(rwss.qty_small, rwss.qty, 0))',
                'SUM(COALESCE(rwss.subtotal, 0))'
            ))
            ->groupBy($this->warehouseItemSalesGroupByColumns($monthExpr));

        $this->applyRetailWarehouseItemSalesFilters($serial, $dateFrom, $dateTo, $warehouseId, $itemId, $search, 'rwss.item_id');

        return $normal->get()->merge($serial->get());
    }

    protected function applyRetailWarehouseItemSalesFilters($query, ?string $dateFrom, ?string $dateTo, ?int $warehouseId, ?int $itemId, ?string $search, string $itemColumn): void
    {
        $dateExpr = 'COALESCE(rws.sale_date, DATE(rws.created_at))';

        if ($dateFrom) {
            $query->whereRaw("{$dateExpr} >= ?", [$dateFrom]);
        }
        if ($dateTo) {
            $query->whereRaw("{$dateExpr} <= ?", [$dateTo]);
        }
        if ($warehouseId) {
            $query->where('rws.warehouse_id', $warehouseId);
        }
        if ($itemId) {
            $query->where($itemColumn, $itemId);
        }
        if ($search) {
            $query->where('it.name', 'like', '%' . $search . '%');
        }
    }

    protected function fetchWarehouseItemSalesOutletGr(?string $dateFrom, ?string $dateTo, ?int $warehouseId, ?int $itemId, ?string $search)
    {
        // Distribusi outlet = qty keluar gudang via Delivery Order + Packing List
        // (bukan GR outlet — GR sering belum ada / packing_list_id=0 untuk supplier path)
        $qtySmallExpr = '
            CASE
                WHEN pli.unit = us.name OR pli.unit IS NULL OR pli.unit = "" THEN COALESCE(pli.qty, 0)
                WHEN pli.unit = um.name THEN COALESCE(pli.qty, 0) * COALESCE(NULLIF(it.small_conversion_qty, 0), 1)
                WHEN pli.unit = ul.name THEN COALESCE(pli.qty, 0) * COALESCE(NULLIF(it.small_conversion_qty, 0), 1) * COALESCE(NULLIF(it.medium_conversion_qty, 0), 1)
                ELSE COALESCE(pli.qty, 0)
            END
        ';
        $monthExpr = "DATE_FORMAT(do.created_at, '%Y-%m')";

        $query = DB::table('delivery_orders as do')
            ->join('food_packing_lists as pl', function ($join) {
                $join->on('do.packing_list_id', '=', 'pl.id')
                    ->where('do.packing_list_id', '>', 0);
            })
            ->join('warehouse_division as wd', 'pl.warehouse_division_id', '=', 'wd.id')
            ->join('warehouses as w', 'wd.warehouse_id', '=', 'w.id')
            ->join('food_packing_list_items as pli', 'pl.id', '=', 'pli.packing_list_id')
            ->join('food_floor_order_items as foi', 'pli.food_floor_order_item_id', '=', 'foi.id')
            ->join('items as it', 'foi.item_id', '=', 'it.id')
            ->leftJoin('units as us', 'it.small_unit_id', '=', 'us.id')
            ->leftJoin('units as um', 'it.medium_unit_id', '=', 'um.id')
            ->leftJoin('units as ul', 'it.large_unit_id', '=', 'ul.id')
            ->select($this->warehouseItemSalesSelectColumns(
                $monthExpr,
                "'outlet_gr'",
                "SUM({$qtySmallExpr})",
                'SUM(COALESCE(pli.qty, 0) * COALESCE(foi.price, 0))'
            ))
            ->groupBy($this->warehouseItemSalesGroupByColumns($monthExpr));

        if ($dateFrom) {
            $query->whereDate('do.created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('do.created_at', '<=', $dateTo);
        }
        if ($warehouseId) {
            $query->where('w.id', $warehouseId);
        }
        if ($itemId) {
            $query->where('foi.item_id', $itemId);
        }
        if ($search) {
            $query->where('it.name', 'like', '%' . $search . '%');
        }

        return $query->get();
    }

    /**
     * Tempel harga beli supplier ke ringkasan, bulanan, dan detail item.
     * Harga diambil dari PO food terakhir berstatus received, lalu dibagi konversi ke unit kecil.
     * Jika item belum punya PO received, dipakai harga masuk terakhir di kartu stok good receive.
     * Item tanpa riwayat pembelian supplier dibiarkan tanpa harga beli.
     *
     * @param array{summary: array, monthly: array, items: array} $aggregated
     * @param \Illuminate\Support\Collection<int, object> $rows
     * @return array{summary: array, monthly: array, items: array}
     */
    protected function applyWarehouseItemSalesPurchaseCost(array $aggregated, $rows): array
    {
        $itemIds = collect($aggregated['items'])->pluck('item_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $costByItem = $this->loadWarehouseItemSupplierCostPerSmall($itemIds);

        $summary = $aggregated['summary'];
        $summary['total_cost'] = 0.0;
        $summary['antar_gudang_cost'] = 0.0;
        $summary['retail_cost'] = 0.0;
        $summary['outlet_gr_cost'] = 0.0;
        $summary['items_without_cost'] = 0;

        $monthlyCost = [];
        foreach ($rows as $row) {
            $itemId = (int) ($row->item_id ?? 0);
            $qty = (float) ($row->qty_small ?? 0);
            $cost = $qty * (float) ($costByItem[$itemId] ?? 0);
            $source = (string) ($row->source ?? '');
            $month = (string) ($row->month_key ?? '');

            $summary['total_cost'] += $cost;
            if ($source === 'antar_gudang') {
                $summary['antar_gudang_cost'] += $cost;
            } elseif ($source === 'retail') {
                $summary['retail_cost'] += $cost;
            } elseif ($source === 'outlet_gr') {
                $summary['outlet_gr_cost'] += $cost;
            }

            if ($month !== '') {
                if (! isset($monthlyCost[$month])) {
                    $monthlyCost[$month] = 0.0;
                }
                $monthlyCost[$month] += $cost;
            }
        }

        foreach ($aggregated['monthly'] as &$monthRow) {
            $monthRow['cost'] = round((float) ($monthlyCost[$monthRow['month']] ?? 0), 2);
        }
        unset($monthRow);

        foreach ($aggregated['items'] as &$item) {
            $itemId = (int) ($item['item_id'] ?? 0);
            $qtySmall = (float) ($item['qty_small'] ?? $item['qty'] ?? 0);
            $costPerSmall = (float) ($costByItem[$itemId] ?? 0);
            $item['cost_per_small'] = round($costPerSmall, 2);
            $item['cost_value'] = round($qtySmall * $costPerSmall, 2);
            if ($costPerSmall <= 0) {
                $summary['items_without_cost']++;
            }
        }
        unset($item);

        foreach (['total_cost', 'antar_gudang_cost', 'retail_cost', 'outlet_gr_cost'] as $key) {
            $summary[$key] = round((float) $summary[$key], 2);
        }

        $aggregated['summary'] = $summary;

        return $aggregated;
    }

    /**
     * Harga beli supplier per unit kecil untuk daftar item.
     *
     * @param array<int, int> $itemIds
     * @return array<int, float>
     */
    protected function loadWarehouseItemSupplierCostPerSmall(array $itemIds): array
    {
        if ($itemIds === []) {
            return [];
        }

        $items = DB::table('items')
            ->whereIn('id', $itemIds)
            ->get(['id', 'small_unit_id', 'medium_unit_id', 'large_unit_id', 'small_conversion_qty', 'medium_conversion_qty'])
            ->keyBy('id');

        $poRows = DB::table('purchase_order_food_items as poi')
            ->join('purchase_order_foods as po', 'po.id', '=', 'poi.purchase_order_food_id')
            ->where('po.status', 'received')
            ->whereIn('poi.item_id', $itemIds)
            ->where('poi.price', '>', 0)
            ->orderByDesc('po.date')
            ->orderByDesc('poi.id')
            ->get(['poi.item_id', 'poi.price', 'poi.unit_id']);

        $costByItem = [];
        foreach ($poRows as $row) {
            $itemId = (int) $row->item_id;
            if (isset($costByItem[$itemId])) {
                continue;
            }
            $item = $items->get($itemId);
            if (! $item) {
                continue;
            }
            $costByItem[$itemId] = $this->convertSupplierPriceToSmall(
                (float) $row->price,
                (int) $row->unit_id,
                $item
            );
        }

        $missingIds = array_values(array_diff($itemIds, array_keys($costByItem)));
        if ($missingIds !== []) {
            $inventoryByItem = DB::table('food_inventory_items')
                ->whereIn('item_id', $missingIds)
                ->pluck('item_id', 'id');

            if ($inventoryByItem->isNotEmpty()) {
                // Satu query untuk item tanpa PO received: ambil kartu good receive terakhir per item.
                $latestCardIds = DB::table('food_inventory_cards')
                    ->whereIn('inventory_item_id', $inventoryByItem->keys()->all())
                    ->where('reference_type', 'good_receive')
                    ->where('in_qty_small', '>', 0)
                    ->where('cost_per_small', '>', 0)
                    ->groupBy('inventory_item_id')
                    ->select('inventory_item_id', DB::raw('MAX(id) as card_id'));

                $receiveRows = DB::table('food_inventory_cards as c')
                    ->joinSub($latestCardIds, 'latest', function ($join) {
                        $join->on('c.id', '=', 'latest.card_id');
                    })
                    ->get(['c.inventory_item_id', 'c.cost_per_small']);

                foreach ($receiveRows as $row) {
                    $itemId = (int) ($inventoryByItem[$row->inventory_item_id] ?? 0);
                    if ($itemId > 0) {
                        $costByItem[$itemId] = (float) $row->cost_per_small;
                    }
                }
            }

        }

        return $costByItem;
    }

    /**
     * Ubah harga PO supplier ke harga per unit kecil sesuai satuan pembelian.
     */
    protected function convertSupplierPriceToSmall(float $price, int $unitId, object $item): float
    {
        $smallConv = (float) ($item->small_conversion_qty ?: 1) ?: 1;
        $mediumConv = (float) ($item->medium_conversion_qty ?: 1) ?: 1;

        if ($unitId === (int) $item->large_unit_id && (int) $item->large_unit_id !== (int) $item->small_unit_id) {
            return $price / ($smallConv * $mediumConv);
        }

        if ($unitId === (int) $item->medium_unit_id && (int) $item->medium_unit_id !== (int) $item->small_unit_id) {
            return $price / $smallConv;
        }

        return $price;
    }

    /**
     * Shared SELECT columns for warehouse item sales sources.
     */
    protected function warehouseItemSalesSelectColumns(string $monthExpr, string $sourceLiteral, string $qtyExpr, string $valueExpr): array
    {
        return [
            'it.id as item_id',
            'it.name as item_name',
            DB::raw('COALESCE(us.name, "-") as unit_name'),
            DB::raw('COALESCE(us.name, "-") as unit_small'),
            DB::raw('COALESCE(um.name, "-") as unit_medium'),
            DB::raw('COALESCE(ul.name, "-") as unit_large'),
            DB::raw('COALESCE(NULLIF(it.small_conversion_qty, 0), 1) as small_conversion_qty'),
            DB::raw('COALESCE(NULLIF(it.medium_conversion_qty, 0), 1) as medium_conversion_qty'),
            DB::raw("{$monthExpr} as month_key"),
            DB::raw("{$sourceLiteral} as source"),
            DB::raw("{$qtyExpr} as qty_small"),
            DB::raw("{$valueExpr} as value"),
        ];
    }

    /**
     * Shared GROUP BY columns for warehouse item sales sources.
     */
    protected function warehouseItemSalesGroupByColumns(string $monthExpr): array
    {
        return [
            'it.id',
            'it.name',
            'us.name',
            'um.name',
            'ul.name',
            'it.small_conversion_qty',
            'it.medium_conversion_qty',
            DB::raw($monthExpr),
        ];
    }

    protected function buildUnitConversionLabel(?string $small, ?string $medium, ?string $large, float $smallConv, float $mediumConv): string
    {
        $fmt = function (float $n): string {
            $formatted = number_format($n, 4, '.', '');
            $formatted = rtrim(rtrim($formatted, '0'), '.');
            return $formatted === '' ? '0' : $formatted;
        };

        $small = $small && $small !== '-' ? $small : null;
        $medium = $medium && $medium !== '-' ? $medium : null;
        $large = $large && $large !== '-' ? $large : null;
        $parts = [];

        if ($medium && $small && $medium !== $small) {
            $parts[] = "1 {$medium} = {$fmt($smallConv)} {$small}";
        }
        if ($large && $medium && $large !== $medium) {
            $parts[] = "1 {$large} = {$fmt($mediumConv)} {$medium}";
        } elseif ($large && $small && (!$medium || $medium === $small) && $large !== $small) {
            $parts[] = "1 {$large} = {$fmt($smallConv * $mediumConv)} {$small}";
        }

        return $parts ? implode(' · ', $parts) : '-';
    }

    /**
     * @param \Illuminate\Support\Collection<int, object> $rows
     * @param \Illuminate\Support\Collection<int, object>|null $costRows
     * @return array{summary: array, monthly: array, items: array}
     */
    protected function aggregateWarehouseItemSalesRows($rows, $costRows = null): array
    {
        $summary = [
            'total_qty' => 0.0,
            'total_value' => 0.0,
            'total_cost' => 0.0,
            'antar_gudang_qty' => 0.0,
            'antar_gudang_value' => 0.0,
            'antar_gudang_cost' => 0.0,
            'retail_qty' => 0.0,
            'retail_value' => 0.0,
            'retail_cost' => 0.0,
            'outlet_gr_qty' => 0.0,
            'outlet_gr_value' => 0.0,
            'outlet_gr_cost' => 0.0,
        ];

        $monthlyMap = [];
        $itemMap = [];

        foreach ($rows as $row) {
            $qty = (float) ($row->qty_small ?? 0);
            $value = (float) ($row->value ?? 0);
            $source = (string) ($row->source ?? '');
            $month = (string) ($row->month_key ?? '');
            $itemId = (int) ($row->item_id ?? 0);

            $summary['total_qty'] += $qty;
            $summary['total_value'] += $value;

            if ($source === 'antar_gudang') {
                $summary['antar_gudang_qty'] += $qty;
                $summary['antar_gudang_value'] += $value;
            } elseif ($source === 'retail') {
                $summary['retail_qty'] += $qty;
                $summary['retail_value'] += $value;
            } elseif ($source === 'outlet_gr') {
                $summary['outlet_gr_qty'] += $qty;
                $summary['outlet_gr_value'] += $value;
            }

            if ($month !== '') {
                if (!isset($monthlyMap[$month])) {
                    $monthlyMap[$month] = [
                        'month' => $month,
                        'qty' => 0.0,
                        'value' => 0.0,
                        'cost' => 0.0,
                        'antar_gudang_qty' => 0.0,
                        'antar_gudang_value' => 0.0,
                        'antar_gudang_cost' => 0.0,
                        'retail_qty' => 0.0,
                        'retail_value' => 0.0,
                        'retail_cost' => 0.0,
                        'outlet_gr_qty' => 0.0,
                        'outlet_gr_value' => 0.0,
                        'outlet_gr_cost' => 0.0,
                    ];
                }
                $monthlyMap[$month]['qty'] += $qty;
                $monthlyMap[$month]['value'] += $value;
                if ($source === 'antar_gudang') {
                    $monthlyMap[$month]['antar_gudang_qty'] += $qty;
                    $monthlyMap[$month]['antar_gudang_value'] += $value;
                } elseif ($source === 'retail') {
                    $monthlyMap[$month]['retail_qty'] += $qty;
                    $monthlyMap[$month]['retail_value'] += $value;
                } elseif ($source === 'outlet_gr') {
                    $monthlyMap[$month]['outlet_gr_qty'] += $qty;
                    $monthlyMap[$month]['outlet_gr_value'] += $value;
                }
            }

            if ($itemId > 0) {
                if (!isset($itemMap[$itemId])) {
                    $smallConv = max(1.0, (float) ($row->small_conversion_qty ?? 1));
                    $mediumConv = max(1.0, (float) ($row->medium_conversion_qty ?? 1));
                    $unitSmall = $row->unit_small ?? $row->unit_name ?? '-';
                    $unitMedium = $row->unit_medium ?? '-';
                    $unitLarge = $row->unit_large ?? '-';

                    $itemMap[$itemId] = [
                        'item_id' => $itemId,
                        'item_name' => $row->item_name,
                        'unit_name' => $unitSmall ?: '-',
                        'unit_small' => $unitSmall ?: '-',
                        'unit_medium' => $unitMedium ?: '-',
                        'unit_large' => $unitLarge ?: '-',
                        'small_conversion_qty' => $smallConv,
                        'medium_conversion_qty' => $mediumConv,
                        'conversion_label' => $this->buildUnitConversionLabel(
                            $unitSmall,
                            $unitMedium,
                            $unitLarge,
                            $smallConv,
                            $mediumConv
                        ),
                        'qty' => 0.0,
                        'qty_small' => 0.0,
                        'qty_medium' => 0.0,
                        'qty_large' => 0.0,
                        'value' => 0.0,
                        'cost_value' => 0.0,
                        'cost_per_small' => 0.0,
                        'antar_gudang_qty' => 0.0,
                        'antar_gudang_value' => 0.0,
                        'retail_qty' => 0.0,
                        'retail_value' => 0.0,
                        'outlet_gr_qty' => 0.0,
                        'outlet_gr_value' => 0.0,
                    ];
                }
                $itemMap[$itemId]['qty'] += $qty;
                $itemMap[$itemId]['qty_small'] += $qty;
                $itemMap[$itemId]['value'] += $value;
                if ($source === 'antar_gudang') {
                    $itemMap[$itemId]['antar_gudang_qty'] += $qty;
                    $itemMap[$itemId]['antar_gudang_value'] += $value;
                } elseif ($source === 'retail') {
                    $itemMap[$itemId]['retail_qty'] += $qty;
                    $itemMap[$itemId]['retail_value'] += $value;
                } elseif ($source === 'outlet_gr') {
                    $itemMap[$itemId]['outlet_gr_qty'] += $qty;
                    $itemMap[$itemId]['outlet_gr_value'] += $value;
                }
            }
        }

        ksort($monthlyMap);
        $monthly = array_values(array_map(function ($m) {
            foreach ($m as $k => $v) {
                if (is_float($v) || is_int($v)) {
                    $m[$k] = round((float) $v, 2);
                }
            }
            return $m;
        }, $monthlyMap));

        $skipRoundKeys = [
            'item_id', 'item_name', 'unit_name', 'unit_small', 'unit_medium', 'unit_large', 'conversion_label',
        ];

        $items = array_values($itemMap);
        usort($items, fn ($a, $b) => strcmp((string) $a['item_name'], (string) $b['item_name']));
        $items = array_map(function ($item) use ($skipRoundKeys) {
            $smallConv = max(1.0, (float) ($item['small_conversion_qty'] ?? 1));
            $mediumConv = max(1.0, (float) ($item['medium_conversion_qty'] ?? 1));
            $qtySmall = (float) ($item['qty_small'] ?? $item['qty'] ?? 0);
            $item['qty_small'] = round($qtySmall, 2);
            $item['qty'] = round($qtySmall, 2);
            $item['qty_medium'] = round($qtySmall / $smallConv, 4);
            $item['qty_large'] = round($qtySmall / ($smallConv * $mediumConv), 4);
            // Harga beli per unit kecil = nilai beli kartu stok dibagi qty jual pada periode ini.
            $item['cost_per_small'] = $qtySmall > 0 ? ((float) ($item['cost_value'] ?? 0) / $qtySmall) : 0.0;

            foreach ($item as $k => $v) {
                if (in_array($k, $skipRoundKeys, true)) {
                    continue;
                }
                if (is_float($v) || is_numeric($v)) {
                    if (in_array($k, ['qty_medium', 'qty_large', 'small_conversion_qty', 'medium_conversion_qty'], true)) {
                        $item[$k] = round((float) $v, 4);
                    } else {
                        $item[$k] = round((float) $v, 2);
                    }
                }
            }
            return $item;
        }, $items);

        foreach ($summary as $k => $v) {
            $summary[$k] = round((float) $v, 2);
        }

        return [
            'summary' => $summary,
            'monthly' => $monthly,
            'items' => $items,
        ];
    }
}
