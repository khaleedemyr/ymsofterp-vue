<?php

namespace App\Http\Controllers;

use App\Http\Traits\WritesActivityLogTrait;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameApprovalFlow;
use App\Models\StockOpnameAdjustment;
use App\Models\User;
use App\Services\NotificationService;
use App\Exports\StockOpnameImportTemplateExport;
use App\Exports\StockOpnameResultExport;
use App\Imports\StockOpnameImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use App\Support\OutletFoodInventorySaldo;

class StockOpnameController extends Controller
{
    use WritesActivityLogTrait;

    private function filterFilledItems(array $items): array
    {
        return array_values(array_filter($items, function ($itemData) {
            $hasQtySmall = array_key_exists('qty_physical_small', $itemData) && $itemData['qty_physical_small'] !== null && $itemData['qty_physical_small'] !== '';
            $hasQtyMedium = array_key_exists('qty_physical_medium', $itemData) && $itemData['qty_physical_medium'] !== null && $itemData['qty_physical_medium'] !== '';
            $hasQtyLarge = array_key_exists('qty_physical_large', $itemData) && $itemData['qty_physical_large'] !== null && $itemData['qty_physical_large'] !== '';
            $hasReason = isset($itemData['reason']) && $itemData['reason'] !== null && trim($itemData['reason']) !== '';

            return $hasQtySmall || $hasQtyMedium || $hasQtyLarge || $hasReason;
        }));
    }

    /**
     * Autosave: hanya kirim baris yang benar-benar diisi (ringan).
     * Simpan penuh (klik Simpan): semua baris dari form.
     * Qty fisik kosong TIDAK diisi otomatis dari qty sistem (disimpan NULL, selisih 0).
     */
    private function opnameItemsPayload(Request $request, array $items): array
    {
        if ($request->has('autosave') && $request->autosave) {
            return $this->filterFilledItems($items);
        }

        return array_values(array_filter($items, function ($row) {
            return isset($row['inventory_item_id']) && $row['inventory_item_id'] !== '' && $row['inventory_item_id'] !== null;
        }));
    }

    private function isPhysicalQtyProvided(array $itemData, string $key): bool
    {
        return array_key_exists($key, $itemData)
            && $itemData[$key] !== null
            && $itemData[$key] !== '';
    }

    /**
     * Qty fisik kosong = NULL (bukan copy qty sistem, juga bukan 0).
     * NULL = belum dihitung → saat Process inventory di-skip (stok tetap).
     * 0 eksplisit = memang dihitung 0 → saat Process stok jadi 0.
     */
    private function resolvePhysicalQuantities(array $itemData, float $qtySystemSmall, float $qtySystemMedium, float $qtySystemLarge): array
    {
        $hasSmall = $this->isPhysicalQtyProvided($itemData, 'qty_physical_small');
        $hasMedium = $this->isPhysicalQtyProvided($itemData, 'qty_physical_medium');
        $hasLarge = $this->isPhysicalQtyProvided($itemData, 'qty_physical_large');
        $hasAnyPhysical = $hasSmall || $hasMedium || $hasLarge;

        if (!$hasAnyPhysical) {
            return [
                'qty_physical_small' => null,
                'qty_physical_medium' => null,
                'qty_physical_large' => null,
                'qty_diff_small' => 0.0,
                'qty_diff_medium' => 0.0,
                'qty_diff_large' => 0.0,
            ];
        }

        $qtyPhysicalSmall = $hasSmall ? (float) $itemData['qty_physical_small'] : 0.0;
        $qtyPhysicalMedium = $hasMedium ? (float) $itemData['qty_physical_medium'] : 0.0;
        $qtyPhysicalLarge = $hasLarge ? (float) $itemData['qty_physical_large'] : 0.0;

        // Gram fisik yang sama dengan system tidak boleh menghasilkan selisih pack akibat pembulatan konversi.
        if ($hasSmall && abs($qtyPhysicalSmall - $qtySystemSmall) < 0.0001) {
            $qtyPhysicalMedium = $qtySystemMedium;
            $qtyPhysicalLarge = $qtySystemLarge;
        }

        return [
            'qty_physical_small' => $qtyPhysicalSmall,
            'qty_physical_medium' => $qtyPhysicalMedium,
            'qty_physical_large' => $qtyPhysicalLarge,
            'qty_diff_small' => $qtyPhysicalSmall - $qtySystemSmall,
            'qty_diff_medium' => $qtyPhysicalMedium - $qtySystemMedium,
            'qty_diff_large' => $qtyPhysicalLarge - $qtySystemLarge,
        ];
    }

    /**
     * Display a listing of stock opnames
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $search = $request->get('search', '');
        $status = $request->get('status', 'all');
        $outletId = $request->get('outlet_id', '');
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        $perPage = $request->get('per_page', 15);

        $query = StockOpname::with([
            'outlet',
            'warehouseOutlet',
            'creator',
            'approvalFlows.approver'
        ]);

        // Filter by outlet if user is not superadmin
        if ($user->id_outlet != 1) {
            $query->where('outlet_id', $user->id_outlet);
        }

        // Apply filters
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('opname_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($outletId) {
            // Validate: if user is not superadmin, can only filter their own outlet
            if ($user->id_outlet != 1 && $outletId != $user->id_outlet) {
                $outletId = $user->id_outlet; // Force to user's outlet
            }
            $query->where('outlet_id', $outletId);
        }

        if ($dateFrom) {
            $query->whereDate('opname_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('opname_date', '<=', $dateTo);
        }

        $stockOpnames = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Get outlets for filter
        $outletsQuery = DB::table('tbl_data_outlet')
            ->where('status', 'A')
            ->select('id_outlet as id', 'nama_outlet as name')
            ->orderBy('nama_outlet');

        if ($user->id_outlet != 1) {
            $outletsQuery->where('id_outlet', $user->id_outlet);
        }

        $outlets = $outletsQuery->get();

        // Check if user can delete
        $canDelete = ($user->id_role === '5af56935b011a') || ($user->division_id == 11);

        return Inertia::render('StockOpname/Index', [
            'stockOpnames' => $stockOpnames,
            'outlets' => $outlets,
            'canDelete' => $canDelete,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'outlet_id' => $outletId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'user_outlet_id' => $user->id_outlet ?? null,
        ]);
    }

    /**
     * Show the form for creating a new stock opname
     */
    public function create(Request $request)
    {
        $user = auth()->user();
        $outletId = $request->get('outlet_id');
        $warehouseOutletId = $request->get('warehouse_outlet_id');

        // Get outlets
        $outletsQuery = DB::table('tbl_data_outlet')
            ->where('status', 'A')
            ->select('id_outlet as id', 'nama_outlet as name')
            ->orderBy('nama_outlet');

        if ($user->id_outlet != 1) {
            $outletsQuery->where('id_outlet', $user->id_outlet);
            $outletId = $user->id_outlet;
        }

        $outlets = $outletsQuery->get();

        // Get warehouse outlets
        $warehouseOutletsQuery = DB::table('warehouse_outlets')
            ->where('status', 'active')
            ->select('id', 'name', 'outlet_id')
            ->orderBy('name');

        if ($user->id_outlet != 1) {
            $warehouseOutletsQuery->where('outlet_id', $user->id_outlet);
        }

        if ($outletId) {
            $warehouseOutletsQuery->where('outlet_id', $outletId);
        }

        $warehouseOutlets = $warehouseOutletsQuery->get();

        // Get inventory items if outlet and warehouse outlet selected
        $items = [];
        if ($outletId && $warehouseOutletId) {
            $items = $this->getInventoryItems($outletId, $warehouseOutletId);
        }

        return Inertia::render('StockOpname/Create', [
            'outlets' => $outlets,
            'warehouseOutlets' => $warehouseOutlets,
            'items' => $items,
            'selectedOutletId' => $outletId,
            'selectedWarehouseOutletId' => $warehouseOutletId,
            'user_outlet_id' => $user->id_outlet ?? null,
        ]);
    }

    /**
     * Get inventory items for selected outlet and warehouse outlet
     */
    public function getInventoryItems($outletId, $warehouseOutletId)
    {
        $query = DB::table('outlet_food_inventory_stocks as s')
            ->join('outlet_food_inventory_items as fi', 's.inventory_item_id', '=', 'fi.id')
            ->join('items as i', 'fi.item_id', '=', 'i.id')
            ->join('categories as c', 'i.category_id', '=', 'c.id')
            ->leftJoin('units as us', 'i.small_unit_id', '=', 'us.id')
            ->leftJoin('units as um', 'i.medium_unit_id', '=', 'um.id')
            ->leftJoin('units as ul', 'i.large_unit_id', '=', 'ul.id')
            ->where('s.id_outlet', $outletId)
            ->where('s.warehouse_outlet_id', $warehouseOutletId)
            ->where(function ($q) {
                $q->where('c.show_pos', '0')->orWhere('c.show_pos', 0);
            })
            ->where(function ($q) {
                $q->where('c.is_asset', '0')->orWhere('c.is_asset', 0);
            })
            ->select(
                'fi.id as inventory_item_id',
                'i.id as item_id',
                'i.name as item_name',
                'c.name as category_name',
                's.qty_small as qty_system_small',
                's.qty_medium as qty_system_medium',
                's.qty_large as qty_system_large',
                's.last_cost_small as mac',
                's.value',
                'us.name as small_unit_name',
                'um.name as medium_unit_name',
                'ul.name as large_unit_name',
                'i.small_conversion_qty',
                'i.medium_conversion_qty'
            )
            ->orderBy('c.name')
            ->orderBy('i.name');

        return $query->get();
    }

    /**
     * Store a newly created stock opname in storage
     */
    public function store(Request $request)
    {
        // For autosave, allow empty items array
        $itemsRule = $request->has('autosave') && $request->autosave 
            ? 'nullable|array' 
            : 'required|array|min:1';
            
        $validated = $request->validate([
            'outlet_id' => 'required|integer',
            'warehouse_outlet_id' => 'nullable|integer',
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => $itemsRule,
            'items.*.inventory_item_id' => 'required|integer',
            'items.*.qty_physical_small' => 'nullable|numeric|min:0',
            'items.*.qty_physical_medium' => 'nullable|numeric|min:0',
            'items.*.qty_physical_large' => 'nullable|numeric|min:0',
            'items.*.reason' => 'nullable|string',
            'approvers' => 'nullable|array',
            'approvers.*' => 'integer|exists:users,id',
        ], [
            'outlet_id.required' => 'Outlet wajib dipilih.',
            'opname_date.required' => 'Tanggal opname wajib diisi.',
            'opname_date.date' => 'Format tanggal opname tidak valid.',
            'items.required' => 'Minimal harus ada 1 item stock opname.',
            'items.min' => 'Minimal harus ada 1 item stock opname.',
            'items.*.inventory_item_id.required' => 'Ada baris item tanpa inventory item id.',
            'items.*.qty_physical_small.numeric' => 'Qty small harus berupa angka.',
            'items.*.qty_physical_small.min' => 'Qty small tidak boleh negatif.',
            'items.*.qty_physical_medium.numeric' => 'Qty medium harus berupa angka.',
            'items.*.qty_physical_medium.min' => 'Qty medium tidak boleh negatif.',
            'items.*.qty_physical_large.numeric' => 'Qty large harus berupa angka.',
            'items.*.qty_physical_large.min' => 'Qty large tidak boleh negatif.',
            'approvers.*.exists' => 'Approver yang dipilih tidak valid.',
        ]);

        $user = auth()->user();

        // Validate outlet access - if user is not superadmin, force to their outlet
        if ($user->id_outlet != 1) {
            if ($user->id_outlet != $validated['outlet_id']) {
                return back()->withErrors(['error' => 'Anda tidak memiliki akses untuk outlet ini.']);
            }
            // Force outlet_id to user's outlet
            $validated['outlet_id'] = $user->id_outlet;
        }

        try {
            DB::beginTransaction();

            // Generate opname number
            $opnameNumber = $this->generateOpnameNumber();

            // Create stock opname with DRAFT status
            $stockOpname = StockOpname::create([
                'opname_number' => $opnameNumber,
                'outlet_id' => $validated['outlet_id'],
                'warehouse_outlet_id' => $validated['warehouse_outlet_id'],
                'opname_date' => $validated['opname_date'],
                'status' => 'DRAFT',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            // Create items (skip if items array is empty for autosave)
            $items = $this->opnameItemsPayload($request, $validated['items'] ?? []);

            if ((!$request->has('autosave') || !$request->autosave) && empty($items)) {
                throw ValidationException::withMessages([
                    'items' => 'Minimal harus mengisi 1 item stock opname.',
                ]);
            }
            
            // PERFORMANCE OPTIMIZATION: Batch query untuk stocks (fix N+1 query problem)
            // Get all inventory item IDs
            $inventoryItemIds = array_column($items, 'inventory_item_id');
            
            // Batch fetch all stocks in one query instead of querying per item
            $stocks = [];
            if (!empty($inventoryItemIds)) {
                $stocksQuery = DB::table('outlet_food_inventory_stocks')
                    ->whereIn('inventory_item_id', $inventoryItemIds)
                    ->where('id_outlet', $validated['outlet_id'])
                    ->where('warehouse_outlet_id', $validated['warehouse_outlet_id'])
                    ->get();
                
                // Index by inventory_item_id for fast lookup
                foreach ($stocksQuery as $stock) {
                    $stocks[$stock->inventory_item_id] = $stock;
                }
            }

            // Prepare items for batch insert
            $itemsToInsert = [];
            
            foreach ($items as $itemData) {
                $inventoryItemId = $itemData['inventory_item_id'];
                
                // Get stock from batch result
                $stock = $stocks[$inventoryItemId] ?? null;

                if (!$stock) {
                    continue; // Skip if stock not found
                }

                $qtySystemSmall = $stock->qty_small ?? 0;
                $qtySystemMedium = $stock->qty_medium ?? 0;
                $qtySystemLarge = $stock->qty_large ?? 0;
                $mac = (float) ($stock->last_cost_small ?? 0);

                $physical = $this->resolvePhysicalQuantities(
                    $itemData,
                    (float) $qtySystemSmall,
                    (float) $qtySystemMedium,
                    (float) $qtySystemLarge
                );
                $qtyPhysicalSmall = $physical['qty_physical_small'];
                $qtyPhysicalMedium = $physical['qty_physical_medium'];
                $qtyPhysicalLarge = $physical['qty_physical_large'];
                $qtyDiffSmall = $physical['qty_diff_small'];
                $qtyDiffMedium = $physical['qty_diff_medium'];
                $qtyDiffLarge = $physical['qty_diff_large'];

                // Reason is optional now (not required even if there's a difference)

                // Calculate value adjustment (using MAC for small unit)
                $valueAdjustment = $this->clampMoney($qtyDiffSmall * $mac);

                // Prepare for batch insert
                $itemsToInsert[] = [
                    'stock_opname_id' => $stockOpname->id,
                    'inventory_item_id' => $inventoryItemId,
                    'qty_system_small' => $qtySystemSmall,
                    'qty_system_medium' => $qtySystemMedium,
                    'qty_system_large' => $qtySystemLarge,
                    'qty_physical_small' => $qtyPhysicalSmall,
                    'qty_physical_medium' => $qtyPhysicalMedium,
                    'qty_physical_large' => $qtyPhysicalLarge,
                    'qty_diff_small' => $qtyDiffSmall,
                    'qty_diff_medium' => $qtyDiffMedium,
                    'qty_diff_large' => $qtyDiffLarge,
                    'reason' => $itemData['reason'] ?? null,
                    'mac_before' => $mac,
                    'mac_after' => $mac, // MAC tidak berubah (sesuai rekomendasi)
                    'value_adjustment' => $valueAdjustment,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            
            // PERFORMANCE OPTIMIZATION: Batch insert all items at once
            if (!empty($itemsToInsert)) {
                StockOpnameItem::insert($itemsToInsert);
            }

            // Save approvers if provided (only if status is still DRAFT)
            if ($stockOpname->status === 'DRAFT' && isset($validated['approvers']) && is_array($validated['approvers']) && count($validated['approvers']) > 0) {
                // Delete existing approval flows if any
                $stockOpname->approvalFlows()->delete();

                // Create approval flows
                foreach ($validated['approvers'] as $index => $approverId) {
                    StockOpnameApprovalFlow::create([
                        'stock_opname_id' => $stockOpname->id,
                        'approver_id' => $approverId,
                        'approval_level' => $index + 1, // Level 1 = terendah, level terakhir = tertinggi
                        'status' => 'PENDING',
                    ]);
                }
            }

            DB::commit();

            if (!$request->has('autosave') || !$request->autosave) {
                $stockOpname->load('items');
                $this->writeActivityLog(
                    $request,
                    'stock_opname',
                    'create',
                    'Membuat Stock Opname: ' . $stockOpname->opname_number,
                    null,
                    $stockOpname->toArray()
                );
            }

            // If autosave request, return JSON
            if ($request->has('autosave') && $request->autosave) {
                return response()->json([
                    'success' => true,
                    'id' => $stockOpname->id,
                    'message' => 'Draft tersimpan'
                ]);
            }

            return redirect()->route('stock-opnames.show', $stockOpname->id)
                           ->with('success', 'Stock Opname berhasil dibuat!');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Stock opname store failed', [
                'error' => $e->getMessage(),
                'outlet_id' => $request->input('outlet_id'),
                'warehouse_outlet_id' => $request->input('warehouse_outlet_id'),
            ]);
            
            // If autosave request, return JSON error
            if ($request->has('autosave') && $request->autosave) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan draft: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal membuat stock opname: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified stock opname
     */
    public function show($id)
    {
        $stockOpname = StockOpname::with([
            'outlet',
            'warehouseOutlet',
            'creator',
            'items.inventoryItem.item',
            'items.inventoryItem.item.category',
            'items.inventoryItem.item.smallUnit',
            'items.inventoryItem.item.mediumUnit',
            'items.inventoryItem.item.largeUnit',
            'approvalFlows.approver',
            'approvalFlows.approver.jabatan'
        ])->findOrFail($id);

        $user = auth()->user();

        // Validate access
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            abort(403, 'Anda tidak memiliki akses untuk stock opname ini.');
        }

        // Check if user can approve
        $canApprove = false;
        $pendingFlow = $stockOpname->approvalFlows()
            ->where('status', 'PENDING')
            ->orderBy('approval_level')
            ->first();

        if ($pendingFlow && $pendingFlow->approver_id == $user->id) {
            $canApprove = true;
        }

        // Check if user is superadmin
        if ($user->id_role === '5af56935b011a') {
            $canApprove = true;
        }

        // Approval hanya berlaku selama dokumen masih submitted.
        $canApprove = $canApprove && $stockOpname->status === 'SUBMITTED';

        // Semua baris di outlet_stock_opname_items ditampilkan di detail (termasuk qty fisik = sistem).
        // Filter "hanya selisih" sebelumnya membuat jumlah item di UI tidak sesuai data tersimpan / laporan.

        // Get users for approver selection
        $usersQuery = DB::table('users')
            ->leftJoin('tbl_data_jabatan', 'users.id_jabatan', '=', 'tbl_data_jabatan.id_jabatan')
            ->where('users.status', 'active')
            ->select('users.id', 'users.nama_lengkap', 'tbl_data_jabatan.nama_jabatan')
            ->orderBy('users.nama_lengkap');

        // Filter by outlet if user is not superadmin
        if ($user->id_outlet != 1) {
            $usersQuery->where('users.id_outlet', $user->id_outlet);
        }

        $users = $usersQuery->get()->map(function($u) {
            return [
                'id' => $u->id,
                'nama_lengkap' => $u->nama_lengkap,
                'jabatan' => $u->nama_jabatan ? ['nama_jabatan' => $u->nama_jabatan] : null,
            ];
        });

        // Get approvers for display
        $approvers = $stockOpname->approvalFlows()
            ->with(['approver:id,nama_lengkap,email,id_jabatan', 'approver.jabatan:id_jabatan,nama_jabatan'])
            ->orderBy('approval_level')
            ->get()
            ->map(function($flow) {
                return [
                    'id' => $flow->approver_id,
                    'name' => $flow->approver->nama_lengkap ?? '',
                    'email' => $flow->approver->email ?? '',
                    'jabatan' => ($flow->approver && $flow->approver->jabatan) ? $flow->approver->jabatan->nama_jabatan : '',
                ];
            });

        // Add approvers to stockOpname object for frontend
        $stockOpname->approvers = $approvers;

        return Inertia::render('StockOpname/Show', [
            'stockOpname' => $stockOpname,
            'canApprove' => $canApprove,
            'canDelete' => ($user->id_role === '5af56935b011a') || ($user->division_id == 11),
            'pendingFlow' => $pendingFlow,
            'users' => $users,
            'user_outlet_id' => $user->id_outlet ?? null,
        ]);
    }

    /**
     * Export hasil stock opname ke Excel. Hanya untuk status APPROVED.
     */
    public function exportToExcel($id)
    {
        $stockOpname = StockOpname::with([
            'items.inventoryItem.item.category',
            'items.inventoryItem.item.smallUnit',
            'items.inventoryItem.item.mediumUnit',
            'items.inventoryItem.item.largeUnit',
        ])->findOrFail($id);

        $user = auth()->user();
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            abort(403, 'Anda tidak memiliki akses untuk stock opname ini.');
        }

        if ($stockOpname->status !== 'APPROVED') {
            abort(403, 'Hanya stock opname dengan status Approved yang dapat di-download ke Excel.');
        }

        $filename = 'Stock_Opname_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $stockOpname->opname_number) . '.xlsx';
        return Excel::download(new StockOpnameResultExport($stockOpname), $filename);
    }

    /**
     * Show the form for editing the specified stock opname
     */
    public function edit(Request $request, $id)
    {
        $stockOpname = StockOpname::with([
            'outlet',
            'warehouseOutlet',
            'items.inventoryItem.item'
        ])->findOrFail($id);

        $user = auth()->user();

        // Validate access
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            abort(403, 'Anda tidak memiliki akses untuk stock opname ini.');
        }

        // Draft, submitted, dan rejected masih bisa dikoreksi. Submitted ditarik dulu ke draft.
        if (!$stockOpname->canBeEdited()) {
            return redirect()->route('stock-opnames.show', $stockOpname->id)
                           ->with('error', 'Stock opname hanya dapat diedit jika status DRAFT, SUBMITTED, atau REJECTED.');
        }

        $reopenedFromSubmitted = false;
        if ($stockOpname->status === 'SUBMITTED') {
            $this->reopenSubmittedStockOpname($stockOpname, $request);
            $stockOpname->refresh();
            $reopenedFromSubmitted = true;
        }

        // Get outlets
        $outletsQuery = DB::table('tbl_data_outlet')
            ->where('status', 'A')
            ->select('id_outlet as id', 'nama_outlet as name')
            ->orderBy('nama_outlet');

        if ($user->id_outlet != 1) {
            $outletsQuery->where('id_outlet', $user->id_outlet);
        }

        $outlets = $outletsQuery->get();

        // Get warehouse outlets
        $warehouseOutletsQuery = DB::table('warehouse_outlets')
            ->where('status', 'active')
            ->select('id', 'name', 'outlet_id')
            ->orderBy('name');

        if ($user->id_outlet != 1) {
            $warehouseOutletsQuery->where('outlet_id', $user->id_outlet);
        }

        if ($stockOpname->outlet_id) {
            $warehouseOutletsQuery->where('outlet_id', $stockOpname->outlet_id);
        }

        $warehouseOutlets = $warehouseOutletsQuery->get();

        // Get current items with their data
        $items = [];
        if ($stockOpname->outlet_id && $stockOpname->warehouse_outlet_id) {
            $items = $this->getInventoryItems($stockOpname->outlet_id, $stockOpname->warehouse_outlet_id);
            
            // Merge with existing opname items data
            foreach ($items as $item) {
                $existingItem = $stockOpname->items->firstWhere('inventory_item_id', $item->inventory_item_id);
                if ($existingItem) {
                    $item->qty_physical_small = $existingItem->qty_physical_small;
                    $item->qty_physical_medium = $existingItem->qty_physical_medium;
                    $item->qty_physical_large = $existingItem->qty_physical_large;
                    $item->reason = $existingItem->reason;
                }
            }
        }

        // Get existing approvers
        $approvers = $stockOpname->approvalFlows()
            ->with('approver:id,nama_lengkap,email,id_jabatan')
            ->orderBy('approval_level')
            ->get()
            ->map(function($flow) {
                return [
                    'id' => $flow->approver_id,
                    'name' => $flow->approver->nama_lengkap ?? '',
                    'email' => $flow->approver->email ?? '',
                    'jabatan' => $flow->approver->jabatan->nama_jabatan ?? '',
                ];
            });

        return Inertia::render('StockOpname/Edit', [
            'stockOpname' => $stockOpname,
            'outlets' => $outlets,
            'warehouseOutlets' => $warehouseOutlets,
            'items' => $items,
            'approvers' => $approvers,
            'user_outlet_id' => $user->id_outlet ?? null,
            'reopenedFromSubmitted' => $reopenedFromSubmitted,
        ]);
    }

    /**
     * Update the specified stock opname in storage
     */
    public function update(Request $request, $id)
    {
        $stockOpname = StockOpname::find($id);
        $user = auth()->user();

        if (!$stockOpname) {
            return $this->draftInvalidResponse(
                $request,
                'Draft stock opname tidak ditemukan atau sudah dihapus. Silakan simpan sebagai draft baru.'
            );
        }

        // Validate access
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            if ($request->has('autosave') && $request->autosave) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk stock opname ini.',
                ], 403);
            }
            return back()->withErrors(['error' => 'Anda tidak memiliki akses untuk stock opname ini.']);
        }

        // Submitted ditarik ke draft dulu. Rejected tetap rejected sampai dikirim ulang.
        if (!$stockOpname->canBeEdited()) {
            return $this->draftInvalidResponse(
                $request,
                'Stock opname tidak bisa diedit (status: '.$stockOpname->status.').'
            );
        }

        if ($stockOpname->status === 'SUBMITTED') {
            $this->reopenSubmittedStockOpname($stockOpname, $request);
            $stockOpname->refresh();
        }

        $oldData = $stockOpname->load('items')->toArray();

        // For autosave, allow empty items array
        $itemsRule = $request->has('autosave') && $request->autosave 
            ? 'nullable|array' 
            : 'required|array|min:1';
            
        $validated = $request->validate([
            'outlet_id' => 'required|integer',
            'warehouse_outlet_id' => 'nullable|integer',
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => $itemsRule,
            'items.*.inventory_item_id' => 'required|integer',
            'items.*.qty_physical_small' => 'nullable|numeric|min:0',
            'items.*.qty_physical_medium' => 'nullable|numeric|min:0',
            'items.*.qty_physical_large' => 'nullable|numeric|min:0',
            'items.*.reason' => 'nullable|string',
            'approvers' => 'nullable|array',
            'approvers.*' => 'integer|exists:users,id',
        ], [
            'outlet_id.required' => 'Outlet wajib dipilih.',
            'opname_date.required' => 'Tanggal opname wajib diisi.',
            'opname_date.date' => 'Format tanggal opname tidak valid.',
            'items.required' => 'Minimal harus ada 1 item stock opname.',
            'items.min' => 'Minimal harus ada 1 item stock opname.',
            'items.*.inventory_item_id.required' => 'Ada baris item tanpa inventory item id.',
            'items.*.qty_physical_small.numeric' => 'Qty small harus berupa angka.',
            'items.*.qty_physical_small.min' => 'Qty small tidak boleh negatif.',
            'items.*.qty_physical_medium.numeric' => 'Qty medium harus berupa angka.',
            'items.*.qty_physical_medium.min' => 'Qty medium tidak boleh negatif.',
            'items.*.qty_physical_large.numeric' => 'Qty large harus berupa angka.',
            'items.*.qty_physical_large.min' => 'Qty large tidak boleh negatif.',
            'approvers.*.exists' => 'Approver yang dipilih tidak valid.',
        ]);

        // Validate outlet access - if user is not superadmin, force to their outlet
        if ($user->id_outlet != 1) {
            if ($user->id_outlet != $validated['outlet_id']) {
                return back()->withErrors(['error' => 'Anda tidak memiliki akses untuk outlet ini.']);
            }
            // Force outlet_id to user's outlet
            $validated['outlet_id'] = $user->id_outlet;
        }

        try {
            DB::beginTransaction();

            // Rejected tetap REJECTED sampai dikirim approval ulang. Selain itu simpan sebagai DRAFT.
            $stockOpname->update([
                'outlet_id' => $validated['outlet_id'],
                'warehouse_outlet_id' => $validated['warehouse_outlet_id'],
                'opname_date' => $validated['opname_date'],
                'status' => $stockOpname->status === 'REJECTED' ? 'REJECTED' : 'DRAFT',
                'notes' => $validated['notes'] ?? null,
            ]);

            // PERFORMANCE OPTIMIZATION: Use upsert pattern instead of delete & recreate
            // Get existing items indexed by inventory_item_id
            $existingItems = $stockOpname->items()->get()->keyBy('inventory_item_id');

            // Process new items (skip if items array is empty for autosave)
            $items = $this->opnameItemsPayload($request, $validated['items'] ?? []);

            if ((!$request->has('autosave') || !$request->autosave) && empty($items)) {
                throw ValidationException::withMessages([
                    'items' => 'Minimal harus mengisi 1 item stock opname.',
                ]);
            }
            
            // PERFORMANCE OPTIMIZATION: Batch query untuk stocks (fix N+1 query problem)
            $inventoryItemIds = array_column($items, 'inventory_item_id');
            $stocks = [];
            if (!empty($inventoryItemIds)) {
                $stocksQuery = DB::table('outlet_food_inventory_stocks')
                    ->whereIn('inventory_item_id', $inventoryItemIds)
                    ->where('id_outlet', $validated['outlet_id'])
                    ->where('warehouse_outlet_id', $validated['warehouse_outlet_id'])
                    ->get();
                
                foreach ($stocksQuery as $stock) {
                    $stocks[$stock->inventory_item_id] = $stock;
                }
            }

            // Prepare items for batch operations
            $itemsToInsert = [];
            $itemsToUpdate = [];
            $inventoryItemIdsToKeep = [];
            
            foreach ($items as $itemData) {
                $inventoryItemId = $itemData['inventory_item_id'];
                $inventoryItemIdsToKeep[] = $inventoryItemId;
                
                $stock = $stocks[$inventoryItemId] ?? null;
                if (!$stock) {
                    continue;
                }

                $qtySystemSmall = $stock->qty_small ?? 0;
                $qtySystemMedium = $stock->qty_medium ?? 0;
                $qtySystemLarge = $stock->qty_large ?? 0;
                $mac = (float) ($stock->last_cost_small ?? 0);

                $physical = $this->resolvePhysicalQuantities(
                    $itemData,
                    (float) $qtySystemSmall,
                    (float) $qtySystemMedium,
                    (float) $qtySystemLarge
                );
                $qtyPhysicalSmall = $physical['qty_physical_small'];
                $qtyPhysicalMedium = $physical['qty_physical_medium'];
                $qtyPhysicalLarge = $physical['qty_physical_large'];
                $qtyDiffSmall = $physical['qty_diff_small'];
                $qtyDiffMedium = $physical['qty_diff_medium'];
                $qtyDiffLarge = $physical['qty_diff_large'];

                // Reason is optional now (not required even if there's a difference)

                $valueAdjustment = $this->clampMoney($qtyDiffSmall * $mac);
                
                $itemDataToSave = [
                    'qty_system_small' => $qtySystemSmall,
                    'qty_system_medium' => $qtySystemMedium,
                    'qty_system_large' => $qtySystemLarge,
                    'qty_physical_small' => $qtyPhysicalSmall,
                    'qty_physical_medium' => $qtyPhysicalMedium,
                    'qty_physical_large' => $qtyPhysicalLarge,
                    'qty_diff_small' => $qtyDiffSmall,
                    'qty_diff_medium' => $qtyDiffMedium,
                    'qty_diff_large' => $qtyDiffLarge,
                    'reason' => $itemData['reason'] ?? null,
                    'mac_before' => $mac,
                    'mac_after' => $mac,
                    'value_adjustment' => $valueAdjustment,
                ];

                // Check if item already exists
                if ($existingItems->has($inventoryItemId)) {
                    // Update existing item
                    $existingItem = $existingItems[$inventoryItemId];
                    $itemsToUpdate[] = [
                        'id' => $existingItem->id,
                        ...$itemDataToSave,
                        'updated_at' => now(),
                    ];
                } else {
                    // Insert new item
                    $itemsToInsert[] = [
                        'stock_opname_id' => $stockOpname->id,
                        'inventory_item_id' => $inventoryItemId,
                        ...$itemDataToSave,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
            
            // PERFORMANCE OPTIMIZATION: Batch operations
            // Delete items that are no longer in the list (only if not autosave)
            if (!$request->has('autosave') || !$request->autosave) {
                $stockOpname->items()
                    ->whereNotIn('inventory_item_id', $inventoryItemIdsToKeep)
                    ->delete();
            }
            
            // Batch update existing items
            if (!empty($itemsToUpdate)) {
                foreach ($itemsToUpdate as $itemUpdate) {
                    $id = $itemUpdate['id'];
                    unset($itemUpdate['id']);
                    StockOpnameItem::where('id', $id)->update($itemUpdate);
                }
            }
            
            // Batch insert new items
            if (!empty($itemsToInsert)) {
                StockOpnameItem::insert($itemsToInsert);
            }

            // Approver boleh diubah selama dokumen masih draft atau baru ditolak.
            if (in_array($stockOpname->status, ['DRAFT', 'REJECTED'], true) && isset($validated['approvers']) && is_array($validated['approvers']) && count($validated['approvers']) > 0) {
                // Delete existing approval flows if any
                $stockOpname->approvalFlows()->delete();

                // Create approval flows
                foreach ($validated['approvers'] as $index => $approverId) {
                    StockOpnameApprovalFlow::create([
                        'stock_opname_id' => $stockOpname->id,
                        'approver_id' => $approverId,
                        'approval_level' => $index + 1, // Level 1 = terendah, level terakhir = tertinggi
                        'status' => 'PENDING',
                    ]);
                }
            }

            DB::commit();

            if (!$request->has('autosave') || !$request->autosave) {
                $stockOpname->refresh()->load('items');
                $this->writeActivityLog(
                    $request,
                    'stock_opname',
                    'update',
                    'Update Stock Opname: ' . $stockOpname->opname_number,
                    $oldData,
                    $stockOpname->toArray()
                );
            }

            // If autosave request, return JSON
            if ($request->has('autosave') && $request->autosave) {
                return response()->json([
                    'success' => true,
                    'id' => $stockOpname->id,
                    'message' => 'Draft tersimpan'
                ]);
            }

            return redirect()->route('stock-opnames.show', $stockOpname->id)
                           ->with('success', 'Stock Opname berhasil di-update!');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Stock opname update failed', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            
            // If autosave request, return JSON error
            if ($request->has('autosave') && $request->autosave) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan draft: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal update stock opname: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified stock opname from storage
     */
    public function destroy(Request $request, $id)
    {
        try {
            $stockOpname = StockOpname::find($id);
            
            if (!$stockOpname) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Stock opname tidak ditemukan.'
                    ], 404);
                }
                return back()->withErrors(['error' => 'Stock opname tidak ditemukan.']);
            }
            
            $user = auth()->user();

            // Check authorization
            $canDelete = ($user->id_role === '5af56935b011a') || ($user->division_id == 11);
            if (!$canDelete) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk menghapus data ini'
                    ], 403);
                }
                return back()->withErrors(['error' => 'Anda tidak memiliki akses untuk menghapus data ini']);
            }

            // Validate access
            if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk stock opname ini.'
                    ], 403);
                }
                return back()->withErrors(['error' => 'Anda tidak memiliki akses untuk stock opname ini.']);
            }

            // Only allow deletion if status is DRAFT
            if ($stockOpname->status !== 'DRAFT') {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Stock opname hanya dapat dihapus jika status adalah DRAFT.'
                    ], 422);
                }
                return back()->withErrors(['error' => 'Stock opname hanya dapat dihapus jika status adalah DRAFT.']);
            }

            $deleteSnapshot = $this->enrichDeleteSnapshot(
                array_merge($stockOpname->load('items')->toArray(), [
                    'items' => $stockOpname->items->toArray(),
                ])
            );

            DB::beginTransaction();

            // Delete items (cascade will handle this, but we do it explicitly)
            $stockOpname->items()->delete();
            
            // Delete approval flows if any
            $stockOpname->approvalFlows()->delete();

            // Delete stock opname
            $stockOpname->delete();

            DB::commit();

            $this->writeActivityLog(
                $request,
                'stock_opname',
                'delete',
                'Menghapus Stock Opname: ' . ($deleteSnapshot['opname_number'] ?? $id),
                $deleteSnapshot,
                null
            );

            // Return JSON if AJAX request, otherwise redirect
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Stock Opname berhasil dihapus!'
                ]);
            }

            return redirect()->route('stock-opnames.index')
                           ->with('success', 'Stock Opname berhasil dihapus!');
        } catch (\Exception $e) {
            DB::rollBack();
            
            // Return JSON if AJAX request, otherwise redirect with error
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus stock opname: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Gagal menghapus stock opname: ' . $e->getMessage()]);
        }
    }

    /**
     * Submit stock opname for approval
     */
    public function submitForApproval(Request $request, $id)
    {
        $stockOpname = StockOpname::findOrFail($id);
        $user = auth()->user();

        // Validate access
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            return back()->withErrors(['error' => 'Anda tidak memiliki akses untuk stock opname ini.']);
        }

        if (!$stockOpname->canBeSubmitted()) {
            return back()->withErrors(['error' => 'Stock opname tidak dapat di-submit. Pastikan status DRAFT atau REJECTED dan ada items.']);
        }

        $validated = $request->validate([
            'approvers' => 'required|array|min:1',
            'approvers.*' => 'required|integer|exists:users,id',
        ]);

        $oldData = $stockOpname->toArray();

        try {
            DB::beginTransaction();

            // Delete existing approval flows if any (in case of resubmit)
            $stockOpname->approvalFlows()->delete();

            // Create approval flows
            foreach ($validated['approvers'] as $index => $approverId) {
                StockOpnameApprovalFlow::create([
                    'stock_opname_id' => $stockOpname->id,
                    'approver_id' => $approverId,
                    'approval_level' => $index + 1, // Level 1 = terendah, level terakhir = tertinggi
                    'status' => 'PENDING',
                ]);
            }

            // Update status
            $stockOpname->update(['status' => 'SUBMITTED']);

            // Send notification to first approver
            $this->sendNotificationToNextApprover($stockOpname);

            DB::commit();

            $this->writeActivityLog(
                $request,
                'stock_opname',
                'submit',
                'Submit Stock Opname untuk approval: ' . $stockOpname->opname_number,
                $oldData,
                $stockOpname->fresh()->toArray()
            );

            return redirect()->route('stock-opnames.show', $stockOpname->id)
                           ->with('success', 'Stock opname berhasil di-submit untuk approval!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal submit approval: ' . $e->getMessage()]);
        }
    }

    /**
     * Approve or reject stock opname
     */
    public function approve(Request $request, $id)
    {
        $stockOpname = StockOpname::with('approvalFlows')->findOrFail($id);
        $user = auth()->user();

        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'comments' => 'nullable|string',
        ]);

        // Find pending flow for current user
        $pendingFlow = $stockOpname->approvalFlows()
            ->where('status', 'PENDING')
            ->where('approver_id', $user->id)
            ->orderBy('approval_level')
            ->first();

        // Superadmin can approve any
        if (!$pendingFlow && $user->id_role === '5af56935b011a') {
            $pendingFlow = $stockOpname->approvalFlows()
                ->where('status', 'PENDING')
                ->orderBy('approval_level')
                ->first();
        }

        if ($stockOpname->status !== 'SUBMITTED') {
            return back()->withErrors(['error' => 'Stock opname tidak sedang menunggu approval.']);
        }

        if (!$pendingFlow) {
            return back()->withErrors(['error' => 'Anda tidak memiliki approval yang pending.']);
        }

        $oldData = $stockOpname->toArray();

        try {
            DB::beginTransaction();

            if ($validated['action'] === 'approve') {
                $pendingFlow->approve($validated['comments'] ?? null);

                // Check if all approvals are done
                $allApproved = $stockOpname->approvalFlows()
                    ->where('status', 'PENDING')
                    ->count() === 0;

                if ($allApproved) {
                    $stockOpname->update(['status' => 'APPROVED']);
                } else {
                    // Send notification to next approver
                    $this->sendNotificationToNextApprover($stockOpname);
                }
            } else {
                $pendingFlow->reject($validated['comments'] ?? null);
                $stockOpname->update(['status' => 'REJECTED']);
            }

            DB::commit();

            $activityType = $validated['action'] === 'approve' ? 'approve' : 'reject';
            $this->writeActivityLog(
                $request,
                'stock_opname',
                $activityType,
                ucfirst($activityType) . ' Stock Opname: ' . $stockOpname->opname_number,
                $oldData,
                $stockOpname->fresh()->toArray()
            );

            $message = $validated['action'] === 'approve' 
                ? 'Stock opname berhasil di-approve!' 
                : 'Stock opname telah di-reject.';

            return redirect()->route('stock-opnames.show', $stockOpname->id)
                           ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal proses approval: ' . $e->getMessage()]);
        }
    }

    /**
     * Process approved stock opname (update inventory)
     */
    public function process($id)
    {
        $stockOpname = StockOpname::with('items.inventoryItem')->findOrFail($id);
        $user = auth()->user();

        if (!$stockOpname->canBeProcessed()) {
            return back()->withErrors(['error' => 'Stock opname belum di-approve.']);
        }

        $opnameDate = $stockOpname->opname_date instanceof \Carbon\Carbon
            ? $stockOpname->opname_date
            : \Carbon\Carbon::parse($stockOpname->opname_date);
        $isEligible = $opnameDate->day === 1 || $opnameDate->isLastOfMonth();
        if (!$isEligible) {
            return back()->withErrors(['error' => 'Process & Update Inventory hanya untuk stock opname dengan tanggal opname akhir bulan atau tanggal 1.']);
        }

        $oldData = $stockOpname->toArray();

        try {
            DB::beginTransaction();

            foreach ($stockOpname->items as $item) {
                $this->processOutletStockOpnameItem($item, $stockOpname, (int) $user->id);
            }

            // Update status to completed
            $stockOpname->update(['status' => 'COMPLETED']);

            DB::commit();

            $this->writeActivityLog(
                request(),
                'stock_opname',
                'process',
                'Process Stock Opname & update inventory: ' . $stockOpname->opname_number,
                $oldData,
                $stockOpname->fresh()->toArray()
            );

            return redirect()->route('stock-opnames.show', $stockOpname->id)
                           ->with('success', 'Stock opname berhasil di-process!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal process stock opname: ' . $e->getMessage()]);
        }
    }

    /**
     * Void COMPLETED stock opname and roll back inventory effects.
     */
    public function voidCompleted(Request $request, $id)
    {
        $user = auth()->user();
        $canVoid = ($user->id_role === '5af56935b011a') || ($user->division_id == 11);
        if (! $canVoid) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk void stock opname.',
                ], 403);
            }

            return back()->withErrors(['error' => 'Anda tidak memiliki akses untuk void stock opname.']);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $stockOpname = StockOpname::findOrFail($id);
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            abort(403, 'Anda tidak memiliki akses untuk stock opname ini.');
        }

        $oldData = $stockOpname->toArray();

        try {
            $summary = app(\App\Services\OutletStockOpnameVoidService::class)->void(
                $stockOpname,
                (int) $user->id,
                $validated['reason']
            );

            $fresh = $stockOpname->fresh();
            $this->writeActivityLog(
                $request,
                'stock_opname',
                'void',
                'Void Stock Opname & rollback inventory: '.$stockOpname->opname_number
                    .' (items='.$summary['reversed_items']
                    .', cards='.$summary['card_count']
                    .', cost_hist='.$summary['cost_hist_count']
                    .')',
                $oldData,
                $fresh ? $fresh->toArray() : null
            );

            $message = 'Stock opname berhasil di-void dan inventory di-rollback.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'summary' => $summary,
                ]);
            }

            return redirect()->route('stock-opnames.show', $stockOpname->id)
                ->with('success', $message);
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // ==================== API for Mobile App (approval-app) ====================

    public function apiIndex(Request $request)
    {
        $user = auth()->user();
        $search = $request->get('search', '');
        $status = $request->get('status', 'all');
        $outletId = $request->get('outlet_id', '');
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        $perPage = (int) $request->get('per_page', 20);
        $page = (int) $request->get('page', 1);

        $query = StockOpname::with([
            'outlet:id_outlet,nama_outlet',
            'warehouseOutlet:id,name',
            'creator:id,nama_lengkap,avatar'
        ])->orderBy('created_at', 'desc');

        if ($user->id_outlet != 1) {
            $query->where('outlet_id', $user->id_outlet);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('opname_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }
        if ($outletId) {
            if ($user->id_outlet != 1 && $outletId != $user->id_outlet) {
                $outletId = $user->id_outlet;
            }
            $query->where('outlet_id', $outletId);
        }
        if ($dateFrom) {
            $query->whereDate('opname_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('opname_date', '<=', $dateTo);
        }

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        $items = $paginator->getCollection()->map(function ($so) {
            $arr = $so->toArray();
            $arr['outlet'] = $so->outlet ? ['id_outlet' => $so->outlet->id_outlet, 'nama_outlet' => $so->outlet->nama_outlet] : null;
            $arr['warehouse_outlet'] = $so->warehouseOutlet ? ['id' => $so->warehouseOutlet->id, 'name' => $so->warehouseOutlet->name] : null;
            $arr['creator'] = $so->creator ? ['id' => $so->creator->id, 'nama_lengkap' => $so->creator->nama_lengkap, 'avatar' => $so->creator->avatar] : null;
            return $arr;
        });

        return response()->json([
            'success' => true,
            'data' => $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ]);
    }

    public function apiCreateData()
    {
        $user = auth()->user();
        $outletsQuery = DB::table('tbl_data_outlet')
            ->where('status', 'A')
            ->select('id_outlet as id', 'nama_outlet as name')
            ->orderBy('nama_outlet');
        if ($user->id_outlet != 1) {
            $outletsQuery->where('id_outlet', $user->id_outlet);
        }
        $outlets = $outletsQuery->get();

        $warehouseOutletsQuery = DB::table('warehouse_outlets')
            ->where('status', 'active')
            ->select('id', 'name', 'outlet_id')
            ->orderBy('name');
        if ($user->id_outlet != 1) {
            $warehouseOutletsQuery->where('outlet_id', $user->id_outlet);
        }
        $warehouseOutlets = $warehouseOutletsQuery->get();

        // Daftar user untuk approver: semua user aktif (status A, sama seperti menu lain)
        $usersQuery = DB::table('users')
            ->leftJoin('tbl_data_jabatan', 'users.id_jabatan', '=', 'tbl_data_jabatan.id_jabatan')
            ->where('users.status', 'A')
            ->select('users.id', 'users.nama_lengkap', 'users.email', 'tbl_data_jabatan.nama_jabatan as jabatan')
            ->orderBy('users.nama_lengkap');
        $users = $usersQuery->get()->map(function ($u) {
            return ['id' => $u->id, 'nama_lengkap' => $u->nama_lengkap, 'email' => $u->email ?? '', 'jabatan' => $u->jabatan ?? ''];
        });

        return response()->json([
            'success' => true,
            'outlets' => $outlets,
            'warehouse_outlets' => $warehouseOutlets,
            'users' => $users,
            'user_outlet_id' => $user->id_outlet ?? null,
        ]);
    }

    /**
     * Get approvers for approval flow (sama seperti Outlet Stock Adjustment)
     */
    public function getApprovers(Request $request)
    {
        $search = $request->get('search', '');

        $users = User::where('users.status', 'A')
            ->leftJoin('tbl_data_jabatan', 'users.id_jabatan', '=', 'tbl_data_jabatan.id_jabatan')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('users.nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('tbl_data_jabatan.nama_jabatan', 'like', "%{$search}%");
                });
            })
            ->select('users.id', 'users.nama_lengkap as name', 'users.email', 'tbl_data_jabatan.nama_jabatan as jabatan')
            ->orderBy('users.nama_lengkap')
            ->limit(50)
            ->get();

        return response()->json(['success' => true, 'users' => $users]);
    }

    public function apiGetInventoryItems(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|integer',
            'warehouse_outlet_id' => 'required|integer',
        ]);
        $user = auth()->user();
        if ($user->id_outlet != 1 && $user->id_outlet != $request->outlet_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        $items = $this->getInventoryItems($request->outlet_id, $request->warehouse_outlet_id);
        return response()->json($items);
    }

    public function apiShow($id)
    {
        $stockOpname = StockOpname::with([
            'outlet:id_outlet,nama_outlet',
            'warehouseOutlet:id,name',
            'creator:id,nama_lengkap,avatar',
            'items.inventoryItem.item:id,name,sku',
            'items.inventoryItem.item.category:id,name',
            'items.inventoryItem.item.smallUnit:id,name',
            'items.inventoryItem.item.mediumUnit:id,name',
            'items.inventoryItem.item.largeUnit:id,name',
            'approvalFlows.approver:id,nama_lengkap,email,avatar',
        ])->find($id);

        if (!$stockOpname) {
            return response()->json(['success' => false, 'message' => 'Stock opname tidak ditemukan'], 404);
        }

        $user = auth()->user();
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $canApprove = false;
        $pendingFlow = $stockOpname->approvalFlows()->where('status', 'PENDING')->orderBy('approval_level')->first();
        if ($pendingFlow && $pendingFlow->approver_id == $user->id) {
            $canApprove = true;
        }
        if ($user->id_role === '5af56935b011a') {
            $canApprove = true;
        }

        $canApprove = $canApprove && $stockOpname->status === 'SUBMITTED';

        $usersQuery = DB::table('users')
            ->leftJoin('tbl_data_jabatan', 'users.id_jabatan', '=', 'tbl_data_jabatan.id_jabatan')
            ->where('users.status', 'active')
            ->select('users.id', 'users.nama_lengkap', 'users.email', 'tbl_data_jabatan.nama_jabatan as jabatan');
        if ($user->id_outlet != 1) {
            $usersQuery->where('users.id_outlet', $user->id_outlet);
        }
        $users = $usersQuery->get()->map(function ($u) {
            return ['id' => $u->id, 'nama_lengkap' => $u->nama_lengkap, 'email' => $u->email ?? '', 'jabatan' => $u->jabatan ?? ''];
        });

        $approvers = $stockOpname->approvalFlows()
            ->with('approver:id,nama_lengkap,email')
            ->orderBy('approval_level')
            ->get()
            ->map(function ($f) {
                return [
                    'approval_level' => $f->approval_level,
                    'status' => $f->status,
                    'approver_id' => $f->approver_id,
                    'approver_name' => $f->approver->nama_lengkap ?? '',
                    'approver_email' => $f->approver->email ?? '',
                ];
            });

        return response()->json([
            'success' => true,
            'stock_opname' => $stockOpname,
            'can_approve' => $canApprove,
            'can_delete' => ($user->id_role === '5af56935b011a') || ($user->division_id == 11),
            'can_void' => (($user->id_role === '5af56935b011a') || ($user->division_id == 11)) && $stockOpname->status === 'COMPLETED',
            'pending_flow' => $pendingFlow,
            'users' => $users,
            'approvers' => $approvers,
        ]);
    }

    public function apiStore(Request $request)
    {
        $request->merge(['autosave' => false]);
        $validated = $request->validate([
            'outlet_id' => 'required|integer',
            'warehouse_outlet_id' => 'nullable|integer',
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|integer',
            'items.*.qty_physical_small' => 'nullable|numeric|min:0',
            'items.*.qty_physical_medium' => 'nullable|numeric|min:0',
            'items.*.qty_physical_large' => 'nullable|numeric|min:0',
            'items.*.reason' => 'nullable|string',
            'approvers' => 'nullable|array',
            'approvers.*' => 'integer|exists:users,id',
        ]);

        $user = auth()->user();
        if ($user->id_outlet != 1) {
            if ($user->id_outlet != $validated['outlet_id']) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk outlet ini.'], 403);
            }
            $validated['outlet_id'] = $user->id_outlet;
        }

        try {
            DB::beginTransaction();
            $opnameNumber = $this->generateOpnameNumber();
            $stockOpname = StockOpname::create([
                'opname_number' => $opnameNumber,
                'outlet_id' => $validated['outlet_id'],
                'warehouse_outlet_id' => $validated['warehouse_outlet_id'],
                'opname_date' => $validated['opname_date'],
                'status' => 'DRAFT',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $items = $validated['items'];
            $inventoryItemIds = array_column($items, 'inventory_item_id');
            $stocks = [];
            if (!empty($inventoryItemIds)) {
                $stocksQuery = DB::table('outlet_food_inventory_stocks')
                    ->whereIn('inventory_item_id', $inventoryItemIds)
                    ->where('id_outlet', $validated['outlet_id'])
                    ->where('warehouse_outlet_id', $validated['warehouse_outlet_id'])
                    ->get();
                foreach ($stocksQuery as $stock) {
                    $stocks[$stock->inventory_item_id] = $stock;
                }
            }

            $itemsToInsert = [];
            foreach ($items as $itemData) {
                $inventoryItemId = $itemData['inventory_item_id'];
                $stock = $stocks[$inventoryItemId] ?? null;
                if (!$stock) continue;

                $qtySystemSmall = $stock->qty_small ?? 0;
                $qtySystemMedium = $stock->qty_medium ?? 0;
                $qtySystemLarge = $stock->qty_large ?? 0;
                $mac = (float) ($stock->last_cost_small ?? 0);

                $physical = $this->resolvePhysicalQuantities(
                    $itemData,
                    (float) $qtySystemSmall,
                    (float) $qtySystemMedium,
                    (float) $qtySystemLarge
                );
                $qtyPhysicalSmall = $physical['qty_physical_small'];
                $qtyPhysicalMedium = $physical['qty_physical_medium'];
                $qtyPhysicalLarge = $physical['qty_physical_large'];
                $qtyDiffSmall = $physical['qty_diff_small'];
                $qtyDiffMedium = $physical['qty_diff_medium'];
                $qtyDiffLarge = $physical['qty_diff_large'];
                $valueAdjustment = $qtyDiffSmall * $mac;

                $itemsToInsert[] = [
                    'stock_opname_id' => $stockOpname->id,
                    'inventory_item_id' => $inventoryItemId,
                    'qty_system_small' => $qtySystemSmall,
                    'qty_system_medium' => $qtySystemMedium,
                    'qty_system_large' => $qtySystemLarge,
                    'qty_physical_small' => $qtyPhysicalSmall,
                    'qty_physical_medium' => $qtyPhysicalMedium,
                    'qty_physical_large' => $qtyPhysicalLarge,
                    'qty_diff_small' => $qtyDiffSmall,
                    'qty_diff_medium' => $qtyDiffMedium,
                    'qty_diff_large' => $qtyDiffLarge,
                    'reason' => $itemData['reason'] ?? null,
                    'mac_before' => $mac,
                    'mac_after' => $mac,
                    'value_adjustment' => $valueAdjustment,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if (!empty($itemsToInsert)) {
                StockOpnameItem::insert($itemsToInsert);
            }

            if (isset($validated['approvers']) && is_array($validated['approvers']) && count($validated['approvers']) > 0) {
                foreach ($validated['approvers'] as $index => $approverId) {
                    StockOpnameApprovalFlow::create([
                        'stock_opname_id' => $stockOpname->id,
                        'approver_id' => $approverId,
                        'approval_level' => $index + 1,
                        'status' => 'PENDING',
                    ]);
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Stock opname berhasil dibuat', 'id' => $stockOpname->id]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal membuat stock opname: ' . $e->getMessage()], 500);
        }
    }

    public function apiUpdate(Request $request, $id)
    {
        $stockOpname = StockOpname::find($id);
        if (!$stockOpname) {
            return response()->json(['success' => false, 'message' => 'Stock opname tidak ditemukan'], 404);
        }
        $user = auth()->user();
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        if (!$stockOpname->canBeEdited()) {
            return response()->json(['success' => false, 'message' => 'Hanya dapat edit jika status DRAFT, SUBMITTED, atau REJECTED'], 422);
        }

        if ($stockOpname->status === 'SUBMITTED') {
            $this->reopenSubmittedStockOpname($stockOpname, $request);
            $stockOpname->refresh();
        }

        $validated = $request->validate([
            'outlet_id' => 'required|integer',
            'warehouse_outlet_id' => 'nullable|integer',
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|integer',
            'items.*.qty_physical_small' => 'nullable|numeric|min:0',
            'items.*.qty_physical_medium' => 'nullable|numeric|min:0',
            'items.*.qty_physical_large' => 'nullable|numeric|min:0',
            'items.*.reason' => 'nullable|string',
            'approvers' => 'nullable|array',
            'approvers.*' => 'integer|exists:users,id',
        ]);

        if ($user->id_outlet != 1) {
            $validated['outlet_id'] = $user->id_outlet;
        }

        try {
            DB::beginTransaction();
            $stockOpname->update([
                'outlet_id' => $validated['outlet_id'],
                'warehouse_outlet_id' => $validated['warehouse_outlet_id'],
                'opname_date' => $validated['opname_date'],
                'status' => $stockOpname->status === 'REJECTED' ? 'REJECTED' : 'DRAFT',
                'notes' => $validated['notes'] ?? null,
            ]);

            $existingItems = $stockOpname->items()->get()->keyBy('inventory_item_id');
            $items = $validated['items'];
            $inventoryItemIds = array_column($items, 'inventory_item_id');
            $stocks = [];
            if (!empty($inventoryItemIds)) {
                $stocksQuery = DB::table('outlet_food_inventory_stocks')
                    ->whereIn('inventory_item_id', $inventoryItemIds)
                    ->where('id_outlet', $validated['outlet_id'])
                    ->where('warehouse_outlet_id', $validated['warehouse_outlet_id'])
                    ->get();
                foreach ($stocksQuery as $stock) {
                    $stocks[$stock->inventory_item_id] = $stock;
                }
            }

            $itemsToInsert = [];
            $inventoryItemIdsToKeep = [];
            foreach ($items as $itemData) {
                $inventoryItemId = $itemData['inventory_item_id'];
                $inventoryItemIdsToKeep[] = $inventoryItemId;
                $stock = $stocks[$inventoryItemId] ?? null;
                if (!$stock) continue;

                $qtySystemSmall = $stock->qty_small ?? 0;
                $qtySystemMedium = $stock->qty_medium ?? 0;
                $qtySystemLarge = $stock->qty_large ?? 0;
                $mac = (float) ($stock->last_cost_small ?? 0);
                $physical = $this->resolvePhysicalQuantities(
                    $itemData,
                    (float) $qtySystemSmall,
                    (float) $qtySystemMedium,
                    (float) $qtySystemLarge
                );
                $qtyPhysicalSmall = $physical['qty_physical_small'];
                $qtyPhysicalMedium = $physical['qty_physical_medium'];
                $qtyPhysicalLarge = $physical['qty_physical_large'];
                $qtyDiffSmall = $physical['qty_diff_small'];
                $qtyDiffMedium = $physical['qty_diff_medium'];
                $qtyDiffLarge = $physical['qty_diff_large'];
                $valueAdjustment = $qtyDiffSmall * $mac;

                $itemDataToSave = [
                    'qty_system_small' => $qtySystemSmall,
                    'qty_system_medium' => $qtySystemMedium,
                    'qty_system_large' => $qtySystemLarge,
                    'qty_physical_small' => $qtyPhysicalSmall,
                    'qty_physical_medium' => $qtyPhysicalMedium,
                    'qty_physical_large' => $qtyPhysicalLarge,
                    'qty_diff_small' => $qtyDiffSmall,
                    'qty_diff_medium' => $qtyDiffMedium,
                    'qty_diff_large' => $qtyDiffLarge,
                    'reason' => $itemData['reason'] ?? null,
                    'mac_before' => $mac,
                    'mac_after' => $mac,
                    'value_adjustment' => $valueAdjustment,
                ];

                if ($existingItems->has($inventoryItemId)) {
                    $existingItems[$inventoryItemId]->update($itemDataToSave);
                } else {
                    $itemsToInsert[] = [
                        'stock_opname_id' => $stockOpname->id,
                        'inventory_item_id' => $inventoryItemId,
                        ...$itemDataToSave,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
            $stockOpname->items()->whereNotIn('inventory_item_id', $inventoryItemIdsToKeep)->delete();
            if (!empty($itemsToInsert)) {
                StockOpnameItem::insert($itemsToInsert);
            }

            if (isset($validated['approvers']) && is_array($validated['approvers']) && count($validated['approvers']) > 0) {
                $stockOpname->approvalFlows()->delete();
                foreach ($validated['approvers'] as $index => $approverId) {
                    StockOpnameApprovalFlow::create([
                        'stock_opname_id' => $stockOpname->id,
                        'approver_id' => $approverId,
                        'approval_level' => $index + 1,
                        'status' => 'PENDING',
                    ]);
                }
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Stock opname berhasil di-update']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal update: ' . $e->getMessage()], 500);
        }
    }

    public function apiSubmitForApproval(Request $request, $id)
    {
        $stockOpname = StockOpname::find($id);
        if (!$stockOpname) {
            return response()->json(['success' => false, 'message' => 'Stock opname tidak ditemukan'], 404);
        }
        $user = auth()->user();
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        if (!$stockOpname->canBeSubmitted()) {
            return response()->json(['success' => false, 'message' => 'Pastikan status DRAFT atau REJECTED dan ada items'], 422);
        }
        $validated = $request->validate([
            'approvers' => 'required|array|min:1',
            'approvers.*' => 'required|integer|exists:users,id',
        ]);
        try {
            DB::beginTransaction();
            $stockOpname->approvalFlows()->delete();
            foreach ($validated['approvers'] as $index => $approverId) {
                StockOpnameApprovalFlow::create([
                    'stock_opname_id' => $stockOpname->id,
                    'approver_id' => $approverId,
                    'approval_level' => $index + 1,
                    'status' => 'PENDING',
                ]);
            }
            $stockOpname->update(['status' => 'SUBMITTED']);
            $this->sendNotificationToNextApprover($stockOpname);
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Berhasil submit untuk approval']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function apiApprove(Request $request, $id)
    {
        $stockOpname = StockOpname::with('approvalFlows')->find($id);
        if (!$stockOpname) {
            return response()->json(['success' => false, 'message' => 'Stock opname tidak ditemukan'], 404);
        }
        $user = auth()->user();
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'comments' => 'nullable|string',
        ]);
        $pendingFlow = $stockOpname->approvalFlows()->where('status', 'PENDING')->where('approver_id', $user->id)->orderBy('approval_level')->first();
        if (!$pendingFlow && $user->id_role === '5af56935b011a') {
            $pendingFlow = $stockOpname->approvalFlows()->where('status', 'PENDING')->orderBy('approval_level')->first();
        }
        if ($stockOpname->status !== 'SUBMITTED') {
            return response()->json(['success' => false, 'message' => 'Stock opname tidak sedang menunggu approval'], 422);
        }
        if (!$pendingFlow) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki approval yang pending'], 403);
        }
        try {
            DB::beginTransaction();
            if ($validated['action'] === 'approve') {
                $pendingFlow->approve($validated['comments'] ?? null);
                $allApproved = $stockOpname->approvalFlows()->where('status', 'PENDING')->count() === 0;
                if ($allApproved) {
                    $stockOpname->update(['status' => 'APPROVED']);
                } else {
                    $this->sendNotificationToNextApprover($stockOpname);
                }
            } else {
                $pendingFlow->reject($validated['comments'] ?? null);
                $stockOpname->update(['status' => 'REJECTED']);
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => $validated['action'] === 'approve' ? 'Berhasil di-approve' : 'Telah di-reject']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function apiProcess($id)
    {
        $stockOpname = StockOpname::with('items.inventoryItem')->find($id);
        if (!$stockOpname) {
            return response()->json(['success' => false, 'message' => 'Stock opname tidak ditemukan'], 404);
        }
        $user = auth()->user();
        if (!$stockOpname->canBeProcessed()) {
            return response()->json(['success' => false, 'message' => 'Stock opname belum di-approve'], 422);
        }
        $opnameDate = $stockOpname->opname_date instanceof \Carbon\Carbon ? $stockOpname->opname_date : \Carbon\Carbon::parse($stockOpname->opname_date);
        $isEligible = $opnameDate->day === 1 || $opnameDate->isLastOfMonth();
        if (!$isEligible) {
            return response()->json(['success' => false, 'message' => 'Process hanya untuk tanggal opname akhir bulan atau tanggal 1'], 422);
        }

        try {
            DB::beginTransaction();
            foreach ($stockOpname->items as $item) {
                $this->processOutletStockOpnameItem($item, $stockOpname, (int) $user->id);
            }
            $stockOpname->update(['status' => 'COMPLETED']);
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Stock opname berhasil di-process']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function apiVoidCompleted(Request $request, $id)
    {
        $user = auth()->user();
        $canVoid = ($user->id_role === '5af56935b011a') || ($user->division_id == 11);
        if (! $canVoid) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk void stock opname.'], 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $stockOpname = StockOpname::find($id);
        if (! $stockOpname) {
            return response()->json(['success' => false, 'message' => 'Stock opname tidak ditemukan'], 404);
        }
        if ($user->id_outlet != 1 && $user->id_outlet != $stockOpname->outlet_id) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk stock opname ini.'], 403);
        }

        try {
            $summary = app(\App\Services\OutletStockOpnameVoidService::class)->void(
                $stockOpname,
                (int) $user->id,
                $validated['reason']
            );

            return response()->json([
                'success' => true,
                'message' => 'Stock opname berhasil di-void dan inventory di-rollback.',
                'summary' => $summary,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Generate opname number
     */
    private function generateOpnameNumber()
    {
        $prefix = 'SO-'.now()->format('Ymd').'-';

        // Lock baris hari ini supaya concurrent save tidak tabrakan unique opname_number
        $last = StockOpname::where('opname_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('opname_number')
            ->value('opname_number');

        $newNumber = $last ? ((int) substr((string) $last, strlen($prefix))) + 1 : 1;
        $pad = $newNumber > 999 ? 4 : 3;

        return $prefix.str_pad((string) $newNumber, $pad, '0', STR_PAD_LEFT);
    }

    /** Clamp ke DECIMAL(15,2) agar insert tidak Out of range. */
    private function clampMoney(float $value): float
    {
        $max = 9999999999999.99; // 15,2
        if ($value > $max) {
            return $max;
        }
        if ($value < -$max) {
            return -$max;
        }

        return round($value, 2);
    }

    /**
     * Tarik stock opname yang sudah submitted kembali ke draft.
     * Approval yang sedang berjalan direset supaya koreksi tidak bentrok dengan keputusan approver.
     */
    private function reopenSubmittedStockOpname(StockOpname $stockOpname, Request $request): void
    {
        if ($stockOpname->status !== 'SUBMITTED') {
            return;
        }

        $oldData = $stockOpname->toArray();

        $stockOpname->update(['status' => 'DRAFT']);
        $stockOpname->approvalFlows()->update([
            'status' => 'PENDING',
            'approved_at' => null,
            'rejected_at' => null,
            'comments' => null,
        ]);

        $this->writeActivityLog(
            $request,
            'stock_opname',
            'reopen',
            'Tarik Stock Opname submitted untuk diedit: ' . $stockOpname->opname_number,
            $oldData,
            $stockOpname->fresh()->toArray()
        );
    }

    private function draftInvalidResponse(Request $request, string $message)
    {
        if ($request->has('autosave') && $request->autosave) {
            return response()->json([
                'success' => false,
                'code' => 'DRAFT_INVALID',
                'message' => $message,
            ], 409);
        }

        return back()->withErrors([
            'error' => $message,
            'code' => 'DRAFT_INVALID',
        ]);
    }

    /**
     * Send notification to next approver
     */
    private function sendNotificationToNextApprover($stockOpname)
    {
        $nextFlow = $stockOpname->approvalFlows()
            ->where('status', 'PENDING')
            ->orderBy('approval_level')
            ->first();

        if ($nextFlow) {
            // Create notification
            NotificationService::insert([
                'user_id' => $nextFlow->approver_id,
                'type' => 'stock_opname_approval_request',
                'message' => 'Stock Opname ' . $stockOpname->opname_number . ' membutuhkan approval Anda.',
                'url' => route('stock-opnames.show', $stockOpname->id),
                'is_read' => 0,
            ]);
        }
    }

    /**
     * Get inventory items via API (for AJAX)
     */
    public function getItems(Request $request)
    {
        $validated = $request->validate([
            'outlet_id' => 'required|integer',
            'warehouse_outlet_id' => 'required|integer',
        ]);

        $items = $this->getInventoryItems($validated['outlet_id'], $validated['warehouse_outlet_id']);

        return response()->json($items);
    }

    /**
     * Download template import Stock Opname (Info + Items, tanpa MAC).
     * Query: outlet_id, warehouse_outlet_id (wajib agar Items terisi), opname_date, notes (opsional).
     * Outlet & Warehouse Outlet dipilih di halaman Create; sheet Info & Items akan terisi otomatis.
     */
    public function downloadTemplate(Request $request)
    {
        $outletId = $request->get('outlet_id');
        $warehouseOutletId = $request->get('warehouse_outlet_id');
        $opnameDate = $request->get('opname_date') ?: now()->format('Y-m-d');
        $notes = $request->get('notes') ?: '';

        $outlet = null;
        $wh = null;
        $items = [];

        if ($outletId && $warehouseOutletId) {
            $outlet = DB::table('tbl_data_outlet')->where('id_outlet', $outletId)->where('status', 'A')->first();
            $wh = DB::table('warehouse_outlets')->where('id', $warehouseOutletId)->where('outlet_id', $outletId)->where('status', 'active')->first();
            if ($outlet && $wh) {
                $items = $this->getInventoryItems((int) $outletId, (int) $warehouseOutletId);
            }
        }

        return Excel::download(
            new StockOpnameImportTemplateExport($outlet, $wh, $items, $opnameDate, $notes),
            'template_stock_opname.xlsx'
        );
    }

    /**
     * Load import ke form: parse file, return data siap isi form (outlet_id, items).
     * Tidak insert ke DB. Data langsung terisi di list item halaman Create.
     */
    public function previewImport(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls']);

        try {
            $parsed = $this->parseStockOpnameFile($request->file('file'));
            if (!empty($parsed['info_errors'])) {
                return response()->json([
                    'success' => false,
                    'message' => implode(' ', $parsed['info_errors']),
                    'info_errors' => $parsed['info_errors'],
                ], 422);
            }

            $user = auth()->user();
            $outletId = (int) ($parsed['outlet_id'] ?? 0);
            if ($user->id_outlet != 1 && $user->id_outlet != $outletId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk outlet ini.',
                ], 403);
            }

            $items = [];
            $errors = [];
            foreach ($parsed['item_rows'] as $r) {
                if (!empty($r['error']) && empty($r['inventory_item_id'])) {
                    $errors[] = ['row' => $r['excel_row'] ?? 0, 'error' => $r['error']];
                    continue;
                }
                if (empty($r['inventory_item_id'])) {
                    continue;
                }
                $items[] = [
                    'inventory_item_id' => $r['inventory_item_id'],
                    'item_name' => $r['item_name'] ?? $r['nama_item'] ?? '',
                    'category_name' => $r['kategori'] ?? '',
                    'qty_system_small' => (float) ($r['qty_system_small'] ?? 0),
                    'qty_system_medium' => (float) ($r['qty_system_medium'] ?? 0),
                    'qty_system_large' => (float) ($r['qty_system_large'] ?? 0),
                    'qty_physical_small' => (float) ($r['qty_physical_small'] ?? 0),
                    'qty_physical_medium' => (float) ($r['qty_physical_medium'] ?? 0),
                    'qty_physical_large' => (float) ($r['qty_physical_large'] ?? 0),
                    'reason' => $r['alasan'] ?? '',
                    'small_unit_name' => $r['small_unit_name'] ?? '',
                    'medium_unit_name' => $r['medium_unit_name'] ?? '',
                    'large_unit_name' => $r['large_unit_name'] ?? '',
                    'small_conversion_qty' => (float) ($r['small_conversion_qty'] ?? 1) ?: 1,
                    'medium_conversion_qty' => (float) ($r['medium_conversion_qty'] ?? 1) ?: 1,
                    'mac' => (float) ($r['mac'] ?? 0),
                ];
            }

            return response()->json([
                'success' => true,
                'outlet_id' => $parsed['outlet_id'],
                'warehouse_outlet_id' => $parsed['warehouse_outlet_id'],
                'opname_date' => $parsed['opname_date'] ?? now()->format('Y-m-d'),
                'notes' => $parsed['notes'] ?? '',
                'items' => $items,
                'errors' => $errors,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Import Stock Opname dari Excel. Harga dari last_cost_small pada kartu stok.
     */
    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls']);

        $user = auth()->user();

        try {
            $parsed = $this->parseStockOpnameFile($request->file('file'));
            if (!empty($parsed['info_errors'])) {
                return response()->json([
                    'success' => false,
                    'message' => implode(' ', $parsed['info_errors']),
                ], 422);
            }

            $outletId = (int) $parsed['outlet_id'];
            $warehouseOutletId = (int) $parsed['warehouse_outlet_id'];
            if ($user->id_outlet != 1 && $user->id_outlet != $outletId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk outlet ini.',
                ], 403);
            }

            $validItems = [];
            $errors = [];
            foreach ($parsed['item_rows'] as $r) {
                if (!empty($r['error'])) {
                    $errors[] = ['row' => $r['excel_row'] ?? 0, 'error' => $r['error']];
                    continue;
                }
                $validItems[] = $r;
            }

            if (empty($validItems)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada baris item yang valid. ' . (count($errors) ? 'Error: ' . ($errors[0]['error'] ?? '') : ''),
                    'errors' => $errors,
                ], 422);
            }

            DB::beginTransaction();

            $opnameNumber = $this->generateOpnameNumber();
            $stockOpname = StockOpname::create([
                'opname_number' => $opnameNumber,
                'outlet_id' => $outletId,
                'warehouse_outlet_id' => $warehouseOutletId,
                'opname_date' => $parsed['opname_date'],
                'status' => 'DRAFT',
                'notes' => $parsed['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $itemsToInsert = [];
            foreach ($validItems as $r) {
                $qtyPhysicalSmall = (float) ($r['qty_physical_small'] ?? 0);
                $qtyPhysicalMedium = (float) ($r['qty_physical_medium'] ?? 0);
                $qtyPhysicalLarge = (float) ($r['qty_physical_large'] ?? 0);
                $qtySystemSmall = (float) ($r['qty_system_small'] ?? 0);
                $qtySystemMedium = (float) ($r['qty_system_medium'] ?? 0);
                $qtySystemLarge = (float) ($r['qty_system_large'] ?? 0);
                $mac = (float) ($r['mac'] ?? 0);
                // Gram yang sama dengan system tidak dihitung selisih pack akibat pembulatan konversi.
                if (abs($qtyPhysicalSmall - $qtySystemSmall) < 0.0001) {
                    $qtyPhysicalMedium = $qtySystemMedium;
                    $qtyPhysicalLarge = $qtySystemLarge;
                }
                $qtyDiffSmall = $qtyPhysicalSmall - $qtySystemSmall;
                $qtyDiffMedium = $qtyPhysicalMedium - $qtySystemMedium;
                $qtyDiffLarge = $qtyPhysicalLarge - $qtySystemLarge;
                $valueAdjustment = $qtyDiffSmall * $mac;

                $itemsToInsert[] = [
                    'stock_opname_id' => $stockOpname->id,
                    'inventory_item_id' => $r['inventory_item_id'],
                    'qty_system_small' => $qtySystemSmall,
                    'qty_system_medium' => $qtySystemMedium,
                    'qty_system_large' => $qtySystemLarge,
                    'qty_physical_small' => $qtyPhysicalSmall,
                    'qty_physical_medium' => $qtyPhysicalMedium,
                    'qty_physical_large' => $qtyPhysicalLarge,
                    'qty_diff_small' => $qtyDiffSmall,
                    'qty_diff_medium' => $qtyDiffMedium,
                    'qty_diff_large' => $qtyDiffLarge,
                    'reason' => $r['alasan'] ?? null,
                    'mac_before' => $mac,
                    'mac_after' => $mac,
                    'value_adjustment' => $valueAdjustment,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            StockOpnameItem::insert($itemsToInsert);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Stock Opname berhasil di-import. ' . count($validItems) . ' item tersimpan.',
                'id' => $stockOpname->id,
                'success_count' => count($validItems),
                'errors' => $errors,
                'error_count' => count($errors),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Parse Excel Stock Opname (Info + Items). Harga dari last_cost_small pada kartu stok.
     * Returns: info_errors, outlet_id, warehouse_outlet_id, outlet_name, warehouse_outlet_name, opname_date, notes, item_rows[]
     */
    private function parseStockOpnameFile($file): array
    {
        $out = [
            'info_errors' => [],
            'outlet_id' => null,
            'warehouse_outlet_id' => null,
            'outlet_name' => null,
            'warehouse_outlet_name' => null,
            'opname_date' => null,
            'notes' => null,
            'item_rows' => [],
        ];

        $sheets = Excel::toArray(new StockOpnameImport, $file);

        $infoRows = $sheets['Info'] ?? [];
        $info = [];
        foreach ($infoRows as $row) {
            $key = $row['key'] ?? $row['Key'] ?? $row[0] ?? null;
            $val = $row['value'] ?? $row['Value'] ?? $row[1] ?? null;
            if ($key !== null && $key !== '') {
                $info[trim((string) $key)] = $val !== null ? trim((string) $val) : '';
            }
        }

        $outletName = $info['Outlet'] ?? '';
        $whName = $info['Warehouse Outlet'] ?? '';
        $opnameDate = $info['Tanggal Opname'] ?? '';
        $notes = $info['Catatan'] ?? '';

        if ($outletName === '') {
            $out['info_errors'][] = 'Outlet wajib diisi di sheet Info.';
        }
        if ($whName === '') {
            $out['info_errors'][] = 'Warehouse Outlet wajib diisi di sheet Info.';
        }
        if ($opnameDate === '') {
            $out['info_errors'][] = 'Tanggal Opname wajib diisi di sheet Info.';
        } else {
            try {
                $d = \Carbon\Carbon::parse($opnameDate);
                $opnameDate = $d->format('Y-m-d');
            } catch (\Throwable $e) {
                $out['info_errors'][] = 'Tanggal Opname tidak valid.';
            }
        }

        if (!empty($out['info_errors'])) {
            $out['opname_date'] = $opnameDate ?: null;
            $out['notes'] = $notes;
            return $out;
        }

        $outlet = DB::table('tbl_data_outlet')->where('nama_outlet', $outletName)->where('status', 'A')->first();
        if (!$outlet) {
            $out['info_errors'][] = "Outlet '{$outletName}' tidak ditemukan.";
            return $out;
        }
        $outletId = (int) $outlet->id_outlet;

        $wh = DB::table('warehouse_outlets')->where('name', $whName)->where('outlet_id', $outletId)->where('status', 'active')->first();
        if (!$wh) {
            $out['info_errors'][] = "Warehouse Outlet '{$whName}' tidak ditemukan untuk outlet tersebut.";
            return $out;
        }
        $warehouseOutletId = (int) $wh->id;

        $out['outlet_id'] = $outletId;
        $out['warehouse_outlet_id'] = $warehouseOutletId;
        $out['outlet_name'] = $outletName;
        $out['warehouse_outlet_name'] = $whName;
        $out['opname_date'] = $opnameDate;
        $out['notes'] = $notes;

        $itemRows = $sheets['Items'] ?? [];
        $smallConv = 1;
        $mediumConv = 1;

        foreach ($itemRows as $idx => $row) {
            $no = $row['no'] ?? $row['No'] ?? ($idx + 1);
            $kategori = trim((string) ($row['kategori'] ?? $row['Kategori'] ?? ''));
            $namaItem = trim((string) ($row['nama_item'] ?? $row['Nama Item'] ?? ''));
            // qty fisik (baru) / qty_terkecil (template lama)
            $qtyTerkecil = $row['qty_fisik']
                ?? $row['Qty Fisik']
                ?? $row['qty fisik']
                ?? $row['qty_terkecil']
                ?? $row['Qty Terkecil']
                ?? '';
            $unitTerkecil = trim((string) ($row['unit_terkecil'] ?? $row['Unit Terkecil'] ?? ''));
            // reason (baru) / alasan (template lama)
            $alasan = trim((string) (
                $row['reason']
                ?? $row['Reason']
                ?? $row['alasan']
                ?? $row['Alasan']
                ?? ''
            ));
            if ($namaItem === '' && $qtyTerkecil === '' && $kategori === '') {
                continue;
            }

            $excelRow = $idx + 2;
            if ($namaItem === '') {
                $out['item_rows'][] = [
                    'excel_row' => $excelRow,
                    'no' => $no, 'kategori' => $kategori, 'nama_item' => $namaItem,
                    'qty_terkecil' => $qtyTerkecil, 'unit_terkecil' => $unitTerkecil, 'alasan' => $alasan,
                    'error' => 'Nama item wajib diisi.',
                ] + array_fill_keys(['inventory_item_id','qty_system_small','qty_system_medium','qty_system_large','mac','qty_physical_small','qty_physical_medium','qty_physical_large','small_conversion_qty','medium_conversion_qty'], null);
                continue;
            }

            if ($qtyTerkecil === '' || $qtyTerkecil === null) {
                $qtyVal = 0.0;
            } elseif (is_numeric($qtyTerkecil)) {
                $qtyVal = (float) $qtyTerkecil;
            } else {
                $qtyVal = null;
            }
            if ($qtyVal === null || $qtyVal < 0) {
                $out['item_rows'][] = [
                    'excel_row' => $excelRow,
                    'no' => $no, 'kategori' => $kategori, 'nama_item' => $namaItem,
                    'qty_terkecil' => $qtyTerkecil, 'unit_terkecil' => $unitTerkecil, 'alasan' => $alasan,
                    'error' => 'qty fisik harus angka >= 0 (kosong dianggap 0).',
                ] + array_fill_keys(['inventory_item_id','qty_system_small','qty_system_medium','qty_system_large','mac','qty_physical_small','qty_physical_medium','qty_physical_large','small_conversion_qty','medium_conversion_qty'], null);
                continue;
            }

            $rec = DB::table('outlet_food_inventory_stocks as s')
                ->join('outlet_food_inventory_items as fi', 's.inventory_item_id', '=', 'fi.id')
                ->join('items as i', 'fi.item_id', '=', 'i.id')
                ->join('categories as c', 'i.category_id', '=', 'c.id')
                ->leftJoin('units as us', 'i.small_unit_id', '=', 'us.id')
                ->leftJoin('units as um', 'i.medium_unit_id', '=', 'um.id')
                ->leftJoin('units as ul', 'i.large_unit_id', '=', 'ul.id')
                ->where('s.id_outlet', $outletId)
                ->where('s.warehouse_outlet_id', $warehouseOutletId)
                ->where('i.name', $namaItem)
                ->where(function ($q) {
                    $q->where('c.show_pos', '0')->orWhere('c.show_pos', 0);
                })
                ->where(function ($q) {
                    $q->where('c.is_asset', '0')->orWhere('c.is_asset', 0);
                })
                ->when($kategori !== '', function ($q) use ($kategori) {
                    $q->where('c.name', $kategori);
                })
                ->select(
                    'fi.id as inventory_item_id',
                    'i.name as item_name',
                    'us.name as small_unit_name', 'um.name as medium_unit_name', 'ul.name as large_unit_name',
                    's.qty_small as qty_system_small', 's.qty_medium as qty_system_medium', 's.qty_large as qty_system_large',
                    's.last_cost_small as mac',
                    'i.small_conversion_qty', 'i.medium_conversion_qty'
                )
                ->first();

            if (!$rec) {
                $out['item_rows'][] = [
                    'excel_row' => $excelRow,
                    'no' => $no, 'kategori' => $kategori, 'nama_item' => $namaItem,
                    'qty_terkecil' => $qtyTerkecil, 'unit_terkecil' => $unitTerkecil, 'alasan' => $alasan,
                    'error' => "Item '{$namaItem}'" . ($kategori ? " (kategori: {$kategori})" : '') . ' tidak ditemukan di stok outlet/warehouse ini.',
                ] + array_fill_keys(['inventory_item_id','qty_system_small','qty_system_medium','qty_system_large','mac','qty_physical_small','qty_physical_medium','qty_physical_large','small_conversion_qty','medium_conversion_qty'], null);
                continue;
            }

            $smallConv = (float) ($rec->small_conversion_qty ?? 1) ?: 1;
            $mediumConv = (float) ($rec->medium_conversion_qty ?? 1) ?: 1;
            $qtyPhysicalSmall = $qtyVal;
            $qtyPhysicalMedium = $smallConv > 0 ? $qtyPhysicalSmall / $smallConv : 0;
            $qtyPhysicalLarge = ($smallConv > 0 && $mediumConv > 0) ? $qtyPhysicalSmall / ($smallConv * $mediumConv) : 0;

            $qtySystemSmall = (float) ($rec->qty_system_small ?? 0);
            $qtySystemMedium = (float) ($rec->qty_system_medium ?? 0);
            $qtySystemLarge = (float) ($rec->qty_system_large ?? 0);
            $diffSmall = $qtyPhysicalSmall - $qtySystemSmall;
            $diffMedium = $qtyPhysicalMedium - $qtySystemMedium;
            $diffLarge = $qtyPhysicalLarge - $qtySystemLarge;
            $hasDiff = abs($diffSmall) > 0.01 || abs($diffMedium) > 0.01 || abs($diffLarge) > 0.01;

            $itemName = $rec->item_name ?? $namaItem;
            $smallUnitName = $rec->small_unit_name ?? '';
            $mediumUnitName = $rec->medium_unit_name ?? '';
            $largeUnitName = $rec->large_unit_name ?? '';

            // Reason is optional now (not required even if there's a difference)

            $out['item_rows'][] = [
                'excel_row' => $excelRow,
                'no' => $no, 'kategori' => $kategori, 'nama_item' => $namaItem,
                'qty_terkecil' => $qtyTerkecil, 'unit_terkecil' => $unitTerkecil, 'alasan' => $alasan,
                'inventory_item_id' => $rec->inventory_item_id,
                'item_name' => $itemName, 'small_unit_name' => $smallUnitName, 'medium_unit_name' => $mediumUnitName, 'large_unit_name' => $largeUnitName,
                'qty_system_small' => $qtySystemSmall, 'qty_system_medium' => $qtySystemMedium, 'qty_system_large' => $qtySystemLarge,
                'mac' => (float) ($rec->mac ?? 0),
                'qty_physical_small' => $qtyPhysicalSmall, 'qty_physical_medium' => $qtyPhysicalMedium, 'qty_physical_large' => $qtyPhysicalLarge,
                'small_conversion_qty' => $smallConv, 'medium_conversion_qty' => $mediumConv,
                'error' => null,
            ];
        }

        return $out;
    }

    /**
     * Get pending approvals for current user
     */
    public function getPendingApprovals()
    {
        try {
            $user = auth()->user();
            $userId = $user->id;

            $query = StockOpname::with([
                'outlet',
                'warehouseOutlet',
                'creator',
                'approvalFlows.approver'
            ])
            ->where('status', 'SUBMITTED');

            // Filter by outlet if user is not superadmin
            if ($user->id_outlet != 1) {
                $query->where('outlet_id', $user->id_outlet);
            }

            // Get stock opnames with pending approval flows
            if ($user->id_role === '5af56935b011a') {
                // Superadmin can see all pending approvals
                $pendingApprovals = $query->whereHas('approvalFlows', function($q) {
                    $q->where('status', 'PENDING');
                })->get();
            } else {
                // Regular users only see approvals assigned to them
                $pendingApprovals = $query->whereHas('approvalFlows', function($q) use ($userId) {
                    $q->where('approver_id', $userId)
                      ->where('status', 'PENDING');
                })->get();
            }

            // Filter to only show approvals where user is the next approver
            // and all previous approval levels have been approved
            $filteredApprovals = $pendingApprovals->filter(function($opname) use ($user) {
                // Get all approval flows sorted by level
                $allFlows = $opname->approvalFlows->sortBy('approval_level');
                $pendingFlows = $allFlows->where('status', 'PENDING');
                $nextApprover = $pendingFlows->first();
                
                if (!$nextApprover) {
                    return false;
                }

                // Check if all previous approval levels have been approved
                $nextApprovalLevel = $nextApprover->approval_level;
                $previousFlows = $allFlows->where('approval_level', '<', $nextApprovalLevel);
                $allPreviousApproved = $previousFlows->every(function($flow) {
                    return $flow->status === 'APPROVED';
                });

                // If previous levels are not all approved, don't show this approval
                if (!$allPreviousApproved) {
                    return false;
                }

                // Check if user is the next approver
                if ($user->id_role === '5af56935b011a') {
                    return true; // Superadmin can approve any (but still need previous levels approved)
                }

                return $nextApprover->approver_id == $user->id;
            });

            // Map to include approver name
            $mappedApprovals = $filteredApprovals->map(function($opname) use ($user) {
                $pendingFlows = $opname->approvalFlows->where('status', 'PENDING')->sortBy('approval_level');
                $nextApprover = $pendingFlows->first();
                
                return [
                    'id' => $opname->id,
                    'opname_number' => $opname->opname_number,
                    'outlet' => $opname->outlet ? ['nama_outlet' => $opname->outlet->nama_outlet] : null,
                    'warehouse_outlet' => $opname->warehouseOutlet ? ['name' => $opname->warehouseOutlet->name] : null,
                    'opname_date' => $opname->opname_date,
                    'creator' => $opname->creator ? ['nama_lengkap' => $opname->creator->nama_lengkap] : null,
                    'approver_name' => $nextApprover && $nextApprover->approver ? $nextApprover->approver->nama_lengkap : null,
                    'approval_level' => $nextApprover ? $nextApprover->approval_level : null,
                ];
            });

            return response()->json([
                'success' => true,
                'stock_opnames' => $mappedApprovals->values()
            ]);
        } catch (\Exception $e) {
            \Log::error('Error getting pending Stock Opname approvals', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to get pending approvals'
            ], 500);
        }
    }

    /**
     * Terapkan koreksi stock opname outlet: diff dihitung dari stok riil + qty fisik,
     * saldo kartu mengikuti stok setelah update (bukan chain lastCard).
     */
    private function processOutletStockOpnameItem(StockOpnameItem $item, StockOpname $stockOpname, int $userId): void
    {
        $inventoryItemId = (int) $item->inventory_item_id;
        $outletId = (int) $stockOpname->outlet_id;
        $warehouseOutletId = (int) $stockOpname->warehouse_outlet_id;

        $stock = DB::table('outlet_food_inventory_stocks')
            ->where('inventory_item_id', $inventoryItemId)
            ->where('id_outlet', $outletId)
            ->where('warehouse_outlet_id', $warehouseOutletId)
            ->first();

        if (! $stock) {
            return;
        }

        $mac = (float) ($stock->last_cost_small ?? 0);

        $liveQtySmall = (float) $stock->qty_small;
        $liveQtyMedium = (float) $stock->qty_medium;
        $liveQtyLarge = (float) $stock->qty_large;

        // Belum diisi qty fisik (NULL) = tidak dihitung → jangan ubah inventory.
        if ($item->qty_physical_small === null
            && $item->qty_physical_medium === null
            && $item->qty_physical_large === null) {
            return;
        }

        $physicalSmall = (float) ($item->qty_physical_small ?? $liveQtySmall);
        $physicalMedium = (float) ($item->qty_physical_medium ?? $liveQtyMedium);
        $physicalLarge = (float) ($item->qty_physical_large ?? $liveQtyLarge);

        $qtyDiffSmall = $physicalSmall - $liveQtySmall;
        $qtyDiffMedium = $physicalMedium - $liveQtyMedium;
        $qtyDiffLarge = $physicalLarge - $liveQtyLarge;

        // Satuan terkecil yang sama berarti stok tidak berubah. Selisih pack dari pembulatan tidak boleh menulis ulang qty medium/large.
        if (abs($qtyDiffSmall) < 0.0001) {
            return;
        }

        $valueAdjustment = $qtyDiffSmall * $mac;
        $newQtySmall = $physicalSmall;
        $newQtyMedium = $physicalMedium;
        $newQtyLarge = $physicalLarge;
        $newValue = max(0, (float) $stock->value + $valueAdjustment);

        DB::table('outlet_food_inventory_stocks')
            ->where('id', $stock->id)
            ->update([
                'qty_small' => $newQtySmall,
                'qty_medium' => $newQtyMedium,
                'qty_large' => $newQtyLarge,
                'value' => $newValue,
                'updated_at' => now(),
            ]);

        app(\App\Services\StockCutVarianceService::class)->closeOpenIfStockNonNegative(
            $inventoryItemId,
            $outletId,
            $warehouseOutletId,
            'weekly_opname',
            'stock_opname',
            (int) $stockOpname->id
        );

        $saldo = OutletFoodInventorySaldo::fromStockQty($newQtySmall, $newQtyMedium, $newQtyLarge, $newValue);

        DB::table('outlet_food_inventory_cards')->insert([
            'inventory_item_id' => $inventoryItemId,
            'id_outlet' => $outletId,
            'warehouse_outlet_id' => $warehouseOutletId,
            'date' => now()->toDateString(),
            'reference_type' => 'stock_opname',
            'reference_id' => $stockOpname->id,
            'in_qty_small' => $qtyDiffSmall > 0 ? $qtyDiffSmall : 0,
            'in_qty_medium' => $qtyDiffMedium > 0 ? $qtyDiffMedium : 0,
            'in_qty_large' => $qtyDiffLarge > 0 ? $qtyDiffLarge : 0,
            'out_qty_small' => $qtyDiffSmall < 0 ? abs($qtyDiffSmall) : 0,
            'out_qty_medium' => $qtyDiffMedium < 0 ? abs($qtyDiffMedium) : 0,
            'out_qty_large' => $qtyDiffLarge < 0 ? abs($qtyDiffLarge) : 0,
            'cost_per_small' => $mac,
            'cost_per_medium' => $stock->last_cost_medium ?? 0,
            'cost_per_large' => $stock->last_cost_large ?? 0,
            'value_in' => $valueAdjustment > 0 ? $valueAdjustment : 0,
            'value_out' => $valueAdjustment < 0 ? abs($valueAdjustment) : 0,
            'saldo_qty_small' => $saldo['saldo_qty_small'],
            'saldo_qty_medium' => $saldo['saldo_qty_medium'],
            'saldo_qty_large' => $saldo['saldo_qty_large'],
            'saldo_value' => $saldo['saldo_value'],
            'description' => 'Stock Opname: '.($item->reason ?? 'Koreksi fisik'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('outlet_food_inventory_cost_histories')->insert([
            'inventory_item_id' => $inventoryItemId,
            'id_outlet' => $outletId,
            'warehouse_outlet_id' => $warehouseOutletId,
            'date' => now()->toDateString(),
            'old_cost' => $mac,
            'new_cost' => $mac,
            'mac' => $mac,
            'type' => 'stock_opname',
            'reference_type' => 'stock_opname',
            'reference_id' => $stockOpname->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        StockOpnameAdjustment::create([
            'stock_opname_id' => $stockOpname->id,
            'stock_opname_item_id' => $item->id,
            'inventory_item_id' => $inventoryItemId,
            'outlet_id' => $outletId,
            'warehouse_outlet_id' => $warehouseOutletId,
            'qty_diff_small' => $qtyDiffSmall,
            'qty_diff_medium' => $qtyDiffMedium,
            'qty_diff_large' => $qtyDiffLarge,
            'reason' => $item->reason,
            'mac_before' => $item->mac_before,
            'mac_after' => $item->mac_after,
            'value_adjustment' => $valueAdjustment,
            'processed_at' => now(),
            'processed_by' => $userId,
        ]);
    }
}

