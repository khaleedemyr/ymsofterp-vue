<?php

namespace App\Http\Controllers;

use App\Exports\OutletStockOpnameReportExport;
use App\Models\StockOpname;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class OutletStockOpnameReportController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $filters = $this->resolveFilters($request, $user);
        $loadData = (bool) $request->input('load', false);

        $outlets = $this->getOutlets($user);
        $warehouseOutlets = $this->getWarehouseOutlets($filters['outlet_id']);

        $stockOpnames = collect([]);
        $totalItems = 0;
        $totals = $this->emptyTotals();

        if ($loadData) {
            $query = $this->buildListQuery($filters);
            $totalItems = $query->count();

            $stockOpnames = (clone $query)
                ->with(['outlet', 'warehouseOutlet', 'creator'])
                ->withCount([
                    'items as items_count' => function ($q) {
                        $this->constrainNonPosNonAssetItems($q);
                    },
                    'items as diff_items_count' => function ($q) {
                        $this->constrainNonPosNonAssetItems($q);
                        $q->where(function ($inner) {
                            $inner->where('qty_diff_small', '!=', 0)
                                ->orWhere('qty_diff_medium', '!=', 0)
                                ->orWhere('qty_diff_large', '!=', 0);
                        });
                    },
                ])
                ->withSum([
                    'items as total_value_diff' => function ($q) {
                        $this->constrainNonPosNonAssetItems($q);
                    },
                ], 'value_adjustment')
                ->orderBy('opname_date', 'desc')
                ->orderBy('id', 'desc')
                ->skip(($filters['page'] - 1) * $filters['per_page'])
                ->take($filters['per_page'])
                ->get();

            $totals = $this->calculateTotals($filters);
        }

        $reportData = $this->formatListData($stockOpnames);
        $totalPages = $totalItems > 0 ? (int) ceil($totalItems / $filters['per_page']) : 0;

        return Inertia::render('OutletStockOpnameReport/Index', [
            'stockOpnames' => $reportData,
            'outlets' => $outlets,
            'warehouseOutlets' => $warehouseOutlets,
            'totals' => $totals,
            'statuses' => ['DRAFT', 'SUBMITTED', 'APPROVED', 'REJECTED', 'COMPLETED', 'VOIDED'],
            'pagination' => [
                'current_page' => $filters['page'],
                'per_page' => $filters['per_page'],
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
            ],
            'filters' => [
                'outlet_id' => $filters['outlet_id'],
                'warehouse_outlet_id' => $filters['warehouse_outlet_id'],
                'status' => $filters['status'],
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
                'search' => $filters['search'],
                'only_diff' => $filters['only_diff'],
                'per_page' => $filters['per_page'],
                'page' => $filters['page'],
            ],
            'dataLoaded' => $loadData,
            'user_outlet_id' => $user->id_outlet ?? null,
        ]);
    }

    public function show(Request $request, $id)
    {
        $user = auth()->user();
        $opname = $this->findAccessibleOpname($id, $user);
        if (!$opname) {
            abort(404);
        }

        $detailFilters = [
            'search' => trim((string) $request->input('search', '')),
            'only_diff' => $request->boolean('only_diff'),
            'category' => trim((string) $request->input('category', '')),
            'sub_category' => trim((string) $request->input('sub_category', '')),
        ];

        $formatted = $this->formatDetailData($opname, $detailFilters);

        return Inertia::render('OutletStockOpnameReport/Show', [
            'stockOpname' => $formatted,
            'filters' => $detailFilters,
        ]);
    }

    public function exportExcel(Request $request, $id)
    {
        $user = auth()->user();
        $opname = $this->findAccessibleOpname($id, $user);
        if (!$opname) {
            abort(404);
        }

        $detailFilters = [
            'search' => trim((string) $request->input('search', '')),
            'only_diff' => $request->boolean('only_diff'),
            'category' => trim((string) $request->input('category', '')),
            'sub_category' => trim((string) $request->input('sub_category', '')),
        ];
        $formatted = $this->formatDetailData($opname, $detailFilters);

        $rows = [];
        $no = 1;
        foreach ($formatted['items'] as $item) {
            $rows[] = [
                $no++,
                $formatted['opname_number'],
                $formatted['opname_date'],
                $formatted['outlet'],
                $formatted['warehouse_outlet'],
                $formatted['status'],
                $item['item_code'],
                $item['item_name'],
                $item['category_name'],
                $item['sub_category_name'],
                $item['qty_physical_small'],
                $item['qty_physical_medium'],
                $item['qty_physical_large'],
                $item['qty_system_small'],
                $item['qty_system_medium'],
                $item['qty_system_large'],
                $item['qty_diff_small'],
                $item['qty_diff_medium'],
                $item['qty_diff_large'],
                $item['mac_before'],
                $item['value_physical'],
                $item['value_system'],
                $item['value_diff'],
                $item['reason'] ?: '-',
            ];
        }

        if (empty($rows)) {
            return back()->with('error', 'Tidak ada item untuk diekspor.');
        }

        $filename = 'outlet-stock-opname-' . $formatted['opname_number'] . '-' . now()->format('YmdHis') . '.xlsx';

        return Excel::download(new OutletStockOpnameReportExport($rows), $filename);
    }

    public function exportPdf(Request $request, $id)
    {
        $user = auth()->user();
        $opname = $this->findAccessibleOpname($id, $user);
        if (!$opname) {
            abort(404);
        }

        $detailFilters = [
            'search' => trim((string) $request->input('search', '')),
            'only_diff' => $request->boolean('only_diff'),
            'category' => trim((string) $request->input('category', '')),
            'sub_category' => trim((string) $request->input('sub_category', '')),
        ];
        $formatted = $this->formatDetailData($opname, $detailFilters);

        if (empty($formatted['items'])) {
            return back()->with('error', 'Tidak ada item untuk diekspor.');
        }

        $pdf = Pdf::loadView('exports.outlet_stock_opname_report_detail_pdf', [
            'stockOpname' => $formatted,
            'filters' => $detailFilters,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        $filename = 'outlet-stock-opname-' . $formatted['opname_number'] . '-' . now()->format('YmdHis') . '.pdf';

        return $pdf->download($filename);
    }

    private function findAccessibleOpname($id, $user): ?StockOpname
    {
        $query = StockOpname::with([
            'outlet',
            'warehouseOutlet',
            'creator',
            'items.inventoryItem.item',
            'items.inventoryItem.item.category',
            'items.inventoryItem.item.subCategory',
            'items.inventoryItem.item.smallUnit',
            'items.inventoryItem.item.mediumUnit',
            'items.inventoryItem.item.largeUnit',
            'approvalFlows.approver',
        ])->where('id', $id);

        if ($user->id_outlet != 1) {
            $query->where('outlet_id', $user->id_outlet);
        }

        return $query->first();
    }

    private function resolveFilters(Request $request, $user): array
    {
        $outletId = $request->input('outlet_id');
        if ($user->id_outlet != 1) {
            $outletId = $user->id_outlet;
        }

        $dateFrom = $request->input('date_from', $request->input('date'));
        $dateTo = $request->input('date_to', $request->input('date'));

        return [
            'outlet_id' => $outletId,
            'warehouse_outlet_id' => $request->input('warehouse_outlet_id'),
            'status' => $request->input('status'),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'search' => trim((string) $request->input('search', '')),
            'only_diff' => $request->boolean('only_diff'),
            'per_page' => (int) $request->input('per_page', 50),
            'page' => max(1, (int) $request->input('page', 1)),
        ];
    }

    private function getOutlets($user)
    {
        $outletsQuery = DB::table('tbl_data_outlet')
            ->where('status', 'A')
            ->select('id_outlet as id', 'nama_outlet as name')
            ->orderBy('nama_outlet');

        if ($user->id_outlet != 1) {
            $outletsQuery->where('id_outlet', $user->id_outlet);
        }

        return $outletsQuery->get();
    }

    private function getWarehouseOutlets($outletId)
    {
        if (!$outletId) {
            return [];
        }

        return DB::table('warehouse_outlets')
            ->where('outlet_id', $outletId)
            ->where('status', 'active')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }

    private function buildListQuery(array $filters)
    {
        $query = StockOpname::query();

        if ($filters['outlet_id']) {
            $query->where('outlet_id', $filters['outlet_id']);
        }

        if ($filters['warehouse_outlet_id']) {
            $query->where('warehouse_outlet_id', $filters['warehouse_outlet_id']);
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        if ($filters['date_from']) {
            $query->whereDate('opname_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate('opname_date', '<=', $filters['date_to']);
        }

        if ($filters['only_diff']) {
            $query->whereHas('items', function ($q) {
                $q->where(function ($inner) {
                    $inner->where('qty_diff_small', '!=', 0)
                        ->orWhere('qty_diff_medium', '!=', 0)
                        ->orWhere('qty_diff_large', '!=', 0);
                });
            });
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('opname_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function formatListData($stockOpnames)
    {
        return $stockOpnames->map(function ($stockOpname) {
            return [
                'id' => $stockOpname->id,
                'opname_number' => $stockOpname->opname_number,
                'opname_date' => $stockOpname->opname_date ? Carbon::parse($stockOpname->opname_date)->format('Y-m-d') : null,
                'outlet' => $stockOpname->outlet->nama_outlet ?? '-',
                'warehouse_outlet' => $stockOpname->warehouseOutlet->name ?? '-',
                'status' => $stockOpname->status,
                'notes' => $stockOpname->notes,
                'created_by' => $stockOpname->creator->nama_lengkap ?? '-',
                'created_at' => $stockOpname->created_at ? Carbon::parse($stockOpname->created_at)->format('Y-m-d H:i:s') : null,
                'items_count' => (int) ($stockOpname->items_count ?? 0),
                'diff_items_count' => (int) ($stockOpname->diff_items_count ?? 0),
                'total_value_diff' => (float) ($stockOpname->total_value_diff ?? 0),
            ];
        });
    }

    private function formatDetailData(StockOpname $stockOpname, array $detailFilters = [])
    {
        $search = $detailFilters['search'] ?? '';
        $onlyDiff = !empty($detailFilters['only_diff']);
        $category = $detailFilters['category'] ?? '';
        $subCategory = $detailFilters['sub_category'] ?? '';

        $items = $stockOpname->items->filter(function ($item) {
            $cat = optional(optional(optional($item->inventoryItem)->item)->category);
            if (!$cat || !isset($cat->id)) {
                return false;
            }
            $showPos = $cat->show_pos;
            $isAsset = $cat->is_asset;
            $showPosOk = $showPos === 0 || $showPos === '0' || $showPos === false;
            $isAssetOk = $isAsset === 0 || $isAsset === '0' || $isAsset === false;

            return $showPosOk && $isAssetOk;
        })->map(function ($item) {
            $inventoryItem = $item->inventoryItem ?? null;
            $itemData = $inventoryItem->item ?? null;
            $cat = $itemData->category ?? null;
            $subCat = $itemData->subCategory ?? null;
            $mac = (float) ($item->mac_before ?? 0);
            $qtySystem = (float) $item->qty_system_small;
            $qtyPhysical = (float) $item->qty_physical_small;
            $qtyDiff = (float) $item->qty_diff_small;
            $valueSystem = round($qtySystem * $mac, 2);
            $valuePhysical = round($qtyPhysical * $mac, 2);
            $valueDiff = (float) ($item->value_adjustment ?? round($qtyDiff * $mac, 2));

            return [
                'id' => $item->id,
                'item_code' => $itemData->sku ?? '-',
                'item_name' => $itemData->name ?? '-',
                'category_name' => $cat->name ?? 'Tanpa Category',
                'sub_category_name' => $subCat->name ?? 'Tanpa Sub Category',
                'qty_system_small' => $qtySystem,
                'qty_system_medium' => (float) $item->qty_system_medium,
                'qty_system_large' => (float) $item->qty_system_large,
                'qty_physical_small' => $qtyPhysical,
                'qty_physical_medium' => (float) $item->qty_physical_medium,
                'qty_physical_large' => (float) $item->qty_physical_large,
                'qty_diff_small' => $qtyDiff,
                'qty_diff_medium' => (float) $item->qty_diff_medium,
                'qty_diff_large' => (float) $item->qty_diff_large,
                'reason' => $item->reason,
                'mac_before' => $mac,
                'mac_after' => (float) $item->mac_after,
                'value_system' => $valueSystem,
                'value_physical' => $valuePhysical,
                'value_diff' => $valueDiff,
                'value_adjustment' => $valueDiff,
                'small_unit_name' => $itemData && $itemData->smallUnit ? $itemData->smallUnit->name : '-',
                'medium_unit_name' => $itemData && $itemData->mediumUnit ? $itemData->mediumUnit->name : '-',
                'large_unit_name' => $itemData && $itemData->largeUnit ? $itemData->largeUnit->name : '-',
            ];
        });

        // Options filter diambil dari seluruh item opname (sebelum filter aktif)
        $categories = $items->pluck('category_name')->unique()->sort()->values();
        $subCategories = $items->map(fn ($i) => [
            'name' => $i['sub_category_name'],
            'category_name' => $i['category_name'],
        ])->unique(fn ($i) => $i['category_name'] . '|' . $i['name'])->sortBy('name')->values();

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $items = $items->filter(function ($item) use ($needle) {
                return str_contains(mb_strtolower($item['item_name']), $needle)
                    || str_contains(mb_strtolower($item['item_code']), $needle)
                    || str_contains(mb_strtolower((string) ($item['reason'] ?? '')), $needle)
                    || str_contains(mb_strtolower($item['category_name']), $needle)
                    || str_contains(mb_strtolower($item['sub_category_name']), $needle);
            })->values();
        }

        if ($category !== '') {
            $items = $items->filter(fn ($item) => $item['category_name'] === $category)->values();
        }

        if ($subCategory !== '') {
            $items = $items->filter(fn ($item) => $item['sub_category_name'] === $subCategory)->values();
        }

        if ($onlyDiff) {
            $items = $items->filter(function ($item) {
                return abs($item['qty_diff_small']) > 0.0001
                    || abs($item['qty_diff_medium']) > 0.0001
                    || abs($item['qty_diff_large']) > 0.0001;
            })->values();
        }

        $approvers = $stockOpname->approvalFlows->map(function ($flow) {
            return [
                'level' => $flow->approval_level,
                'name' => $flow->approver->nama_lengkap ?? '-',
                'status' => $flow->status,
                'approved_at' => $flow->approved_at ? Carbon::parse($flow->approved_at)->format('Y-m-d H:i:s') : null,
            ];
        })->sortBy('level')->values();

        $groups = [];
        foreach ($items->sortBy(['category_name', 'sub_category_name', 'item_name']) as $item) {
            $catName = $item['category_name'];
            $subName = $item['sub_category_name'];
            if (!isset($groups[$catName])) {
                $groups[$catName] = [
                    'name' => $catName,
                    'count' => 0,
                    'total_value_physical' => 0,
                    'total_value_system' => 0,
                    'total_value_diff' => 0,
                    'sub_categories' => [],
                ];
            }
            if (!isset($groups[$catName]['sub_categories'][$subName])) {
                $groups[$catName]['sub_categories'][$subName] = [
                    'name' => $subName,
                    'count' => 0,
                    'total_value_physical' => 0,
                    'total_value_system' => 0,
                    'total_value_diff' => 0,
                    'items' => [],
                ];
            }
            $groups[$catName]['count']++;
            $groups[$catName]['total_value_physical'] += $item['value_physical'];
            $groups[$catName]['total_value_system'] += $item['value_system'];
            $groups[$catName]['total_value_diff'] += $item['value_diff'];
            $groups[$catName]['sub_categories'][$subName]['count']++;
            $groups[$catName]['sub_categories'][$subName]['total_value_physical'] += $item['value_physical'];
            $groups[$catName]['sub_categories'][$subName]['total_value_system'] += $item['value_system'];
            $groups[$catName]['sub_categories'][$subName]['total_value_diff'] += $item['value_diff'];
            $groups[$catName]['sub_categories'][$subName]['items'][] = $item;
        }
        $groups = array_values(array_map(function ($g) {
            $g['sub_categories'] = array_values($g['sub_categories']);
            return $g;
        }, $groups));

        return [
            'id' => $stockOpname->id,
            'opname_number' => $stockOpname->opname_number,
            'opname_date' => $stockOpname->opname_date ? Carbon::parse($stockOpname->opname_date)->format('Y-m-d') : null,
            'outlet' => $stockOpname->outlet->nama_outlet ?? '-',
            'warehouse_outlet' => $stockOpname->warehouseOutlet->name ?? '-',
            'status' => $stockOpname->status,
            'notes' => $stockOpname->notes,
            'created_by' => $stockOpname->creator->nama_lengkap ?? '-',
            'created_at' => $stockOpname->created_at ? Carbon::parse($stockOpname->created_at)->format('Y-m-d H:i:s') : null,
            'items' => $items->values(),
            'groups' => $groups,
            'items_count' => $items->count(),
            'diff_items_count' => $items->filter(function ($item) {
                return abs($item['qty_diff_small']) > 0.0001
                    || abs($item['qty_diff_medium']) > 0.0001
                    || abs($item['qty_diff_large']) > 0.0001;
            })->count(),
            'categories' => $categories,
            'sub_categories' => $subCategories,
            'approvers' => $approvers,
            'total_value_system' => $items->sum('value_system'),
            'total_value_physical' => $items->sum('value_physical'),
            'total_value_diff' => $items->sum('value_diff'),
            'total_qty_diff_small' => $items->sum('qty_diff_small'),
        ];
    }

    /**
     * Hanya item kategori non-POS (show_pos=0) dan non-asset (is_asset=0).
     */
    private function constrainNonPosNonAssetItems($query): void
    {
        $query->whereHas('inventoryItem.item.category', function ($q) {
            $q->where(function ($inner) {
                $inner->where('show_pos', '0')->orWhere('show_pos', 0);
            })->where(function ($inner) {
                $inner->where('is_asset', '0')->orWhere('is_asset', 0);
            });
        });
    }

    private function emptyTotals(): array
    {
        return [
            'total_qty_diff_small' => 0,
            'total_qty_diff_medium' => 0,
            'total_qty_diff_large' => 0,
            'total_value_system' => 0,
            'total_value_physical' => 0,
            'total_value_diff' => 0,
            'total_value_adjustment' => 0,
        ];
    }

    private function calculateTotals(array $filters): array
    {
        $totals = DB::table('outlet_stock_opname_items as items')
            ->join('outlet_stock_opnames as opnames', 'items.stock_opname_id', '=', 'opnames.id')
            ->join('outlet_food_inventory_items as fi', 'items.inventory_item_id', '=', 'fi.id')
            ->join('items as i', 'fi.item_id', '=', 'i.id')
            ->join('categories as c', 'i.category_id', '=', 'c.id')
            ->where(function ($q) {
                $q->where('c.show_pos', '0')->orWhere('c.show_pos', 0);
            })
            ->where(function ($q) {
                $q->where('c.is_asset', '0')->orWhere('c.is_asset', 0);
            })
            ->when($filters['outlet_id'], function ($q) use ($filters) {
                $q->where('opnames.outlet_id', $filters['outlet_id']);
            })
            ->when($filters['warehouse_outlet_id'], function ($q) use ($filters) {
                $q->where('opnames.warehouse_outlet_id', $filters['warehouse_outlet_id']);
            })
            ->when($filters['status'], function ($q) use ($filters) {
                $q->where('opnames.status', $filters['status']);
            })
            ->when($filters['date_from'], function ($q) use ($filters) {
                $q->whereDate('opnames.opname_date', '>=', $filters['date_from']);
            })
            ->when($filters['date_to'], function ($q) use ($filters) {
                $q->whereDate('opnames.opname_date', '<=', $filters['date_to']);
            })
            ->when($filters['only_diff'], function ($q) {
                $q->where(function ($inner) {
                    $inner->where('items.qty_diff_small', '!=', 0)
                        ->orWhere('items.qty_diff_medium', '!=', 0)
                        ->orWhere('items.qty_diff_large', '!=', 0);
                });
            })
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $search = $filters['search'];
                $q->where(function ($inner) use ($search) {
                    $inner->where('opnames.opname_number', 'like', "%{$search}%")
                        ->orWhere('opnames.notes', 'like', "%{$search}%");
                });
            })
            ->select(
                DB::raw('SUM(items.qty_diff_small) as total_qty_diff_small'),
                DB::raw('SUM(items.qty_diff_medium) as total_qty_diff_medium'),
                DB::raw('SUM(items.qty_diff_large) as total_qty_diff_large'),
                DB::raw('SUM(items.qty_system_small * COALESCE(items.mac_before, 0)) as total_value_system'),
                DB::raw('SUM(items.qty_physical_small * COALESCE(items.mac_before, 0)) as total_value_physical'),
                DB::raw('SUM(items.value_adjustment) as total_value_diff')
            )
            ->first();

        $valueDiff = (float) ($totals->total_value_diff ?? 0);

        return [
            'total_qty_diff_small' => (float) ($totals->total_qty_diff_small ?? 0),
            'total_qty_diff_medium' => (float) ($totals->total_qty_diff_medium ?? 0),
            'total_qty_diff_large' => (float) ($totals->total_qty_diff_large ?? 0),
            'total_value_system' => (float) ($totals->total_value_system ?? 0),
            'total_value_physical' => (float) ($totals->total_value_physical ?? 0),
            'total_value_diff' => $valueDiff,
            'total_value_adjustment' => $valueDiff,
        ];
    }
}
