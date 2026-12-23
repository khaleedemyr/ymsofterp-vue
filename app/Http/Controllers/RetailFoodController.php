<?php

namespace App\Http\Controllers;

use App\Models\RetailFood;
use App\Models\RetailFoodItem;
use App\Models\Outlet;
use App\Exports\RetailFoodExport;
use App\Exports\RetailFoodSupplierReportExport;
use App\Exports\RetailFoodTransactionReportExport;
use App\Support\ItemUnitCost;
use App\Support\ItemUnitQtyConverter;
use App\Support\OutletInventoryCostGuard;
use App\Support\OutletInventoryCostResolver;
use App\Services\PettyCashLockBudgetService;
use App\Support\RetailFoodRwsNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RetailFoodController extends Controller
{
    /** Sementara nonaktif — guard hanya peringatan di UI, tidak memblokir simpan. */
    private const ENFORCE_RETAIL_FOOD_PRICE_GUARD = false;

    public function __construct(
        private PettyCashLockBudgetService $pettyCashLockBudget,
    ) {}

    /**
     * @return array{monthly_target: float, usable_after_reserve: float, lock_budget: float}|null
     */
    private function resolveMonthlyPettyCashBudget(int $outletId, string $monthStart): ?array
    {
        return $this->pettyCashLockBudget->resolveForOutlet($outletId, $monthStart);
    }

    /**
     * @return \Illuminate\Http\JsonResponse|null
     */
    private function rejectIfPettyCashBudgetExceeded(int $outletId, float $newAmount, string $monthYm): ?\Illuminate\Http\JsonResponse
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthlyBudget = $this->resolveMonthlyPettyCashBudget($outletId, $monthStart);
        if ($monthlyBudget === null) {
            return null;
        }

        $usage = $this->monthlyUsagePettyCashOutlet($outletId, $monthYm);
        $totalAfterNew = $usage['monthly_total'] + $newAmount;
        if ($totalAfterNew > $monthlyBudget['lock_budget']) {
            return response()->json([
                'message' => $this->pettyCashLockBudget->buildExceededMessage($monthlyBudget, $usage, $newAmount),
            ], 422);
        }

        return null;
    }

    /**
     * Usage petty cash bulan berjalan: RF non-contra + RNF non-contra.
     */
    private function monthlyUsagePettyCashOutlet(int $outletId, string $monthYm): array
    {
        $retailFoodNonContraBonTotal = (float) (DB::table('retail_food')
            ->where('outlet_id', $outletId)
            ->where('status', 'approved')
            ->where('payment_method', '!=', 'contra_bon')
            ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$monthYm])
            ->sum('total_amount') ?? 0);

        $retailNonFoodNonContraBonTotal = (float) (DB::table('retail_non_food')
            ->where('outlet_id', $outletId)
            ->where('status', 'approved')
            ->where('payment_method', '!=', 'contra_bon')
            ->whereRaw("DATE_FORMAT(transaction_date, '%Y-%m') = ?", [$monthYm])
            ->sum('total_amount') ?? 0);

        $monthlyTotal = $retailFoodNonContraBonTotal + $retailNonFoodNonContraBonTotal;

        return [
            'retail_food_non_contra_bon_total' => round($retailFoodNonContraBonTotal, 2),
            'retail_non_food_non_contra_bon_total' => round($retailNonFoodNonContraBonTotal, 2),
            'monthly_total' => round($monthlyTotal, 2),
        ];
    }

    private function generateRetailNumber()
    {
        $prefix = 'RF';
        $date = date('Ymd');
        
        // Cari nomor terakhir hari ini (termasuk data yang soft deleted)
        $lastNumber = RetailFood::withTrashed()
            ->where('retail_number', 'like', $prefix . $date . '%')
            ->orderBy('retail_number', 'desc')
            ->first();
            
        if ($lastNumber) {
            $sequence = (int) substr($lastNumber->retail_number, -4) + 1;
        } else {
            $sequence = 1;
        }
        
        return $prefix . $date . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function index(Request $request)
    {
        $user = auth()->user()->load('outlet');
        $userOutletId = $user->id_outlet;
        $outletExists = \DB::table('tbl_data_outlet')->where('id_outlet', $userOutletId)->exists();
        if (!$outletExists && $userOutletId != 1) {
            abort(403, 'Outlet tidak terdaftar');
        }
        
        // Check delete permission: only superadmin or warehouse division can delete
        $canDelete = ($user->id_role === '5af56935b011a') || ($user->division_id == 11);

        // Get filter parameters
        $search = $request->get('search', '');
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        $paymentMethod = $request->get('payment_method', '');

        // Query dengan join warehouse outlet dan supplier
        $query = RetailFood::query()
            ->with(['outlet', 'creator', 'items', 'supplier'])
            ->leftJoin('warehouse_outlets as wo', 'retail_food.warehouse_outlet_id', '=', 'wo.id')
            ->leftJoin('suppliers as s', 'retail_food.supplier_id', '=', 's.id')
            ->addSelect('retail_food.*', 'wo.name as warehouse_outlet_name', 's.name as supplier_name')
            ->orderByDesc('retail_food.created_at');

        // Apply outlet filter
        if ($userOutletId != 1) {
            $query->where('retail_food.outlet_id', $userOutletId);
        }

        // Apply search filter
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('retail_food.retail_number', 'like', "%{$search}%")
                  ->orWhere('s.name', 'like', "%{$search}%")
                  ->orWhere('wo.name', 'like', "%{$search}%")
                  ->orWhereHas('outlet', function($outletQuery) use ($search) {
                      $outletQuery->where('nama_outlet', 'like', "%{$search}%");
                  });
                if (RetailFoodRwsNumber::columnReady()) {
                    $q->orWhere('retail_food.rws_number', 'like', "%{$search}%");
                }
            });
        }

        // Apply date filter
        if ($dateFrom) {
            $query->whereDate('retail_food.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('retail_food.transaction_date', '<=', $dateTo);
        }

        // Apply payment method filter
        if ($paymentMethod) {
            $query->where('retail_food.payment_method', $paymentMethod);
        }

        $retailFoods = $query->paginate(10)->withQueryString();

        return Inertia::render('RetailFood/Index', [
            'user' => $user,
            'retailFoods' => $retailFoods,
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'payment_method' => $paymentMethod,
            ],
            'canDelete' => $canDelete,
        ]);
        
    }

    public function create()
    {
        $user = auth()->user()->load('outlet');
        $outlets = Outlet::where('status', 'A')->orderBy('nama_outlet')->get(['id_outlet', 'nama_outlet']);
        // Ambil warehouse outlet hanya untuk outlet user dan status aktif
        if ($user->id_outlet == 1) {
            $warehouse_outlets = DB::table('warehouse_outlets')
                ->where('status', 'active')
                ->select('id', 'name', 'outlet_id')
                ->orderBy('name')
                ->get();
        } else {
            $warehouse_outlets = DB::table('warehouse_outlets')
                ->where('outlet_id', $user->id_outlet)
                ->where('status', 'active')
                ->select('id', 'name', 'outlet_id')
                ->orderBy('name')
                ->get();
        }
        
        // Ambil data supplier
        $suppliers = DB::table('suppliers')
            ->where('status', 'active')
            ->select('id', 'name', 'code')
            ->orderBy('name')
            ->get();
            
        return Inertia::render('RetailFood/Form', [
            'user' => $user,
            'outlets' => $outlets,
            'warehouse_outlets' => $warehouse_outlets,
            'suppliers' => $suppliers,
        ]);
    }

    private function getBudgetInfoForResponse($items, $outletId, ?string $paymentMethod = null)
    {
        return [];
    }

    public function store(Request $request)
    {
        // Mobile app sends multipart with items as JSON string; decode to array for validation
        if (is_string($request->items ?? null)) {
            $decoded = json_decode($request->items, true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
            }
        }

        try {
            $request->validate([
                'outlet_id' => 'required|exists:tbl_data_outlet,id_outlet',
                'warehouse_outlet_id' => 'required|exists:warehouse_outlets,id',
                'transaction_date' => 'required|date|after_or_equal:today',
                'items' => 'required|array|min:1',
                'items.*.item_name' => 'required|string',
                'items.*.qty' => 'required|numeric|min:0.001',
                'items.*.unit' => 'required|string',
                'items.*.unit_id' => 'nullable',
                'items.*.price' => 'required|numeric|min:0',
                'notes' => 'nullable|string',
                'payment_method' => 'required|in:cash,contra_bon',
                'supplier_id' => 'required|exists:suppliers,id',
                'rws_number' => 'nullable|string|max:255',
            ], [
                'transaction_date.after_or_equal' => 'Tanggal transaksi tidak boleh backdate. Pilih tanggal hari ini atau setelahnya.',
                'warehouse_outlet_id.required' => 'Warehouse outlet wajib dipilih.',
                'warehouse_outlet_id.exists' => 'Warehouse outlet tidak ditemukan.',
                'supplier_id.required' => 'Supplier wajib dipilih.',
                'supplier_id.exists' => 'Supplier tidak ditemukan.',
                'items.required' => 'Minimal 1 item harus diisi.',
                'items.*.item_name.required' => 'Nama item wajib diisi.',
                'items.*.qty.required' => 'Qty item wajib diisi.',
                'items.*.qty.min' => 'Qty item harus lebih dari 0.',
                'items.*.unit.required' => 'Unit item wajib dipilih.',
                'items.*.price.required' => 'Harga item wajib diisi.',
                'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            ]);

            // Validasi tambahan untuk warehouse_outlet_id dan supplier_id (aktif)
            if ($request->warehouse_outlet_id) {
                $warehouseExists = DB::table('warehouse_outlets')
                    ->where('id', $request->warehouse_outlet_id)
                    ->where('status', 'active')
                    ->exists();
                if (!$warehouseExists) {
                    return response()->json([
                        'message' => 'Warehouse outlet tidak ditemukan atau tidak aktif'
                    ], 422);
                }
            }

            if ($request->supplier_id) {
                $supplierExists = DB::table('suppliers')
                    ->where('id', $request->supplier_id)
                    ->where('status', 'active')
                    ->exists();
                if (!$supplierExists) {
                    \Log::error('RETAIL_FOOD_STORE: Supplier tidak ditemukan atau tidak aktif', [
                        'supplier_id' => $request->supplier_id
                    ]);
                    return response()->json([
                        'message' => 'Supplier tidak ditemukan atau tidak aktif'
                    ], 422);
                }
            }

            // Nomor RWS opsional. Jika diisi, nomornya dicek agar laporan tidak salah pasang.
            $supplierName = DB::table('suppliers')->where('id', $request->supplier_id)->value('name');
            $rwsError = RetailFoodRwsNumber::validationError(
                $request->rws_number,
                $supplierName,
                (int) $request->outlet_id
            );
            if ($rwsError !== null) {
                return response()->json([
                    'message' => $rwsError,
                    'errors' => ['rws_number' => [$rwsError]],
                ], 422);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('RETAIL_FOOD_STORE: Validasi gagal', [
                'errors' => $e->errors(),
                'request_data' => $request->except(['invoices'])
            ]);
            $flat = collect($e->errors())->flatten()->unique()->values()->all();
            return response()->json([
                'message' => 'Validasi gagal: ' . implode(' ', $flat),
                'errors' => $e->errors()
            ], 422);
        }

        if (self::ENFORCE_RETAIL_FOOD_PRICE_GUARD) {
            $priceGuardError = $this->validateRetailFoodItemPrices(
                (int) $request->outlet_id,
                (int) $request->warehouse_outlet_id,
                $request->items
            );
            if ($priceGuardError !== null) {
                return response()->json([
                    'message' => $priceGuardError,
                    'error_type' => 'price_guard',
                ], 422);
            }
        }

        try {
            DB::beginTransaction();

            // Generate nomor retail food
            $retailNumber = $this->generateRetailNumber();

            // Hitung total amount
            $totalAmount = collect($request->items)->sum(function ($item) {
                return (float) $item['qty'] * (float) $item['price'];
            });

            // Petty cash lock: RF + RNF non-contra bon per outlet (0.8% × 80% monthly_target header).
            if ($request->payment_method !== 'contra_bon') {
                $budgetRejected = $this->rejectIfPettyCashBudgetExceeded(
                    (int) $request->outlet_id,
                    (float) $totalAmount,
                    now()->format('Y-m')
                );
                if ($budgetRejected !== null) {
                    DB::rollBack();

                    return $budgetRejected;
                }
            }

            // Cek total transaksi hari ini
            $dailyTotal = RetailFood::whereDate('transaction_date', $request->transaction_date)
                ->where('status', 'approved')
                ->sum('total_amount');

            // Buat retail food
            $retailFoodPayload = [
                'retail_number' => $retailNumber,
                'outlet_id' => $request->outlet_id,
                'warehouse_outlet_id' => $request->warehouse_outlet_id,
                'created_by' => auth()->id(),
                'transaction_date' => $request->transaction_date,
                'total_amount' => $totalAmount,
                'notes' => $request->notes,
                'payment_method' => $request->payment_method,
                'supplier_id' => $request->supplier_id,
                'status' => 'approved'
            ];
            if (RetailFoodRwsNumber::columnReady()) {
                $retailFoodPayload['rws_number'] = RetailFoodRwsNumber::normalizeForStorage($request->rws_number);
            }
            $retailFood = RetailFood::create($retailFoodPayload);

            // Simpan items dan proses inventory outlet
            foreach ($request->items as $index => $item) {
                
                // 1. Cari item master
                $itemMaster = DB::table('items')->where('name', $item['item_name'])->first();
                if (!$itemMaster) {
                    throw new \Exception('Item tidak ditemukan: ' . $item['item_name']);
                }
                
                // Validasi unit_id
                $validUnits = [$itemMaster->small_unit_id, $itemMaster->medium_unit_id, $itemMaster->large_unit_id];
                if (!in_array($item['unit_id'], $validUnits)) {
                    throw new \Exception('Unit tidak valid untuk item: ' . $item['item_name']);
                }
                
                // 2. Cek/insert outlet_food_inventory_items
                $inventoryItem = DB::table('outlet_food_inventory_items')
                    ->where('item_id', $itemMaster->id)
                    ->first();
                if (!$inventoryItem) {
                    $inventoryItemId = DB::table('outlet_food_inventory_items')->insertGetId([
                        'item_id' => $itemMaster->id,
                        'small_unit_id' => $itemMaster->small_unit_id,
                        'medium_unit_id' => $itemMaster->medium_unit_id,
                        'large_unit_id' => $itemMaster->large_unit_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $inventoryItemId = $inventoryItem->id;
                }
                // 3. Konversi qty & harga ke unit kecil (strict — tolak satuan tidak dikenal)
                try {
                    $qtyLayers = ItemUnitQtyConverter::toQtyLayers(
                        $itemMaster,
                        $item['unit_id'],
                        (float) $item['qty'],
                        $item['item_name']
                    );
                } catch (\InvalidArgumentException $e) {
                    throw new \Exception($e->getMessage());
                }
                $qty_small = $qtyLayers['qty_small'];
                $qty_medium = $qtyLayers['qty_medium'];
                $qty_large = $qtyLayers['qty_large'];

                $smallConv = (float) ($itemMaster->small_conversion_qty ?: 1);
                $mediumConv = (float) ($itemMaster->medium_conversion_qty ?: 1);
                $cost_small = ItemUnitCost::costSmallFromUnitPrice(
                    (float) $item['price'],
                    $itemMaster,
                    $item['unit_id']
                );
                $cost_medium = $cost_small * $smallConv;
                $cost_large = $cost_medium * $mediumConv;

                // 5. Insert/update outlet_food_inventory_stocks (MAC)
                $existingStock = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventoryItemId)
                    ->where('id_outlet', $request->outlet_id)
                    ->where('warehouse_outlet_id', $request->warehouse_outlet_id)
                    ->first();
                $qty_lama = $existingStock ? (float) $existingStock->qty_small : 0;
                $qty_baru = $qty_small;
                $mac_lama = $existingStock
                    ? OutletInventoryCostResolver::resolveMacFromStockRow($existingStock)
                    : 0.0;
                $total_qty = $qty_lama + $qty_baru;
                $mac = OutletInventoryCostResolver::weightedAverageMacPerSmall($qty_lama, $mac_lama, $qty_baru, $cost_small);
                $total_nilai = OutletInventoryCostResolver::stockTotalValue($total_qty, $mac);
                $nilai_baru = $qty_baru * $cost_small;
                [$macSmall, $macMedium, $macLarge] = OutletInventoryCostResolver::macRatesPerSmallMediumLarge($mac, $itemMaster);
                if ($existingStock) {
                    \Log::info('RETAIL_FOOD_STORE: Update existing stock', ['stock_id' => $existingStock->id]);
                    DB::table('outlet_food_inventory_stocks')
                        ->where('id', $existingStock->id)
                        ->update([
                            'qty_small' => $total_qty,
                            'qty_medium' => $existingStock->qty_medium + $qty_medium,
                            'qty_large' => $existingStock->qty_large + $qty_large,
                            'value' => $total_nilai,
                            'last_cost_small' => $macSmall,
                            'last_cost_medium' => $macMedium,
                            'last_cost_large' => $macLarge,
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('outlet_food_inventory_stocks')->insert([
                        'inventory_item_id' => $inventoryItemId,
                        'id_outlet' => $request->outlet_id,
                        'warehouse_outlet_id' => $request->warehouse_outlet_id,
                        'qty_small' => $qty_small,
                        'qty_medium' => $qty_medium,
                        'qty_large' => $qty_large,
                        'value' => $total_nilai,
                        'last_cost_small' => $macSmall,
                        'last_cost_medium' => $macMedium,
                        'last_cost_large' => $macLarge,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                app(\App\Services\StockCutVarianceService::class)->closeAfterRetailFoodIn(
                    (int) $inventoryItemId,
                    (int) $request->outlet_id,
                    (int) $request->warehouse_outlet_id,
                    (int) $retailFood->id
                );
                
                // 6. Hitung saldo kartu stok (stock card) - Mengikuti pola Good Receive Outlet Food
                $lastCard = DB::table('outlet_food_inventory_cards')
                    ->where('inventory_item_id', $inventoryItemId)
                    ->where('id_outlet', $request->outlet_id)
                    ->where('warehouse_outlet_id', $request->warehouse_outlet_id)
                    ->orderByDesc('date')
                    ->orderByDesc('id')
                    ->first();
                if ($lastCard) {
                    $saldo_qty_small = $lastCard->saldo_qty_small + $qty_small;
                    $saldo_qty_medium = $lastCard->saldo_qty_medium + $qty_medium;
                    $saldo_qty_large = $lastCard->saldo_qty_large + $qty_large;
                } else {
                    $saldo_qty_small = $qty_small;
                    $saldo_qty_medium = $qty_medium;
                    $saldo_qty_large = $qty_large;
                }
                
                // 7. Insert ke outlet_food_inventory_cards
                DB::table('outlet_food_inventory_cards')->insert([
                    'inventory_item_id' => $inventoryItemId,
                    'id_outlet' => $request->outlet_id,
                    'warehouse_outlet_id' => $request->warehouse_outlet_id,
                    'date' => $request->transaction_date,
                    'reference_type' => 'retail_food',
                    'reference_id' => $retailFood->id,
                    'in_qty_small' => $qty_small,
                    'in_qty_medium' => $qty_medium,
                    'in_qty_large' => $qty_large,
                    'out_qty_small' => 0,
                    'out_qty_medium' => 0,
                    'out_qty_large' => 0,
                    'cost_per_small' => $cost_small,
                    'cost_per_medium' => $cost_medium,
                    'cost_per_large' => $cost_large,
                    'value_in' => $nilai_baru,
                    'value_out' => 0,
                    'saldo_qty_small' => $saldo_qty_small,
                    'saldo_qty_medium' => $saldo_qty_medium,
                    'saldo_qty_large' => $saldo_qty_large,
                    'saldo_value' => $saldo_qty_small * $mac,
                    'description' => 'Retail Food: ' . $retailNumber,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // 8. Insert ke outlet_food_inventory_cost_histories - Mengikuti pola Good Receive Outlet Food
                $lastCostHistory = DB::table('outlet_food_inventory_cost_histories')
                    ->where('inventory_item_id', $inventoryItemId)
                    ->where('id_outlet', $request->outlet_id)
                    ->where('warehouse_outlet_id', $request->warehouse_outlet_id)
                    ->orderByDesc('date')
                    ->orderByDesc('created_at')
                    ->first();
                $old_cost = $lastCostHistory ? $lastCostHistory->new_cost : 0;
                DB::table('outlet_food_inventory_cost_histories')->insert([
                    'inventory_item_id' => $inventoryItemId,
                    'id_outlet' => $request->outlet_id,
                    'warehouse_outlet_id' => $request->warehouse_outlet_id,
                    'date' => $request->transaction_date,
                    'old_cost' => $old_cost,
                    'new_cost' => $cost_small,
                    'mac' => $mac,
                    'type' => 'retail_food',
                    'reference_type' => 'retail_food',
                    'reference_id' => $retailFood->id,
                    'created_at' => now(),
                ]);
                
                // 9. Simpan item retail food
                RetailFoodItem::create([
                    'retail_food_id' => $retailFood->id,
                    'item_name' => $item['item_name'],
                    'qty' => $item['qty'],
                    'unit' => $item['unit'],
                    'price' => $item['price'],
                    'subtotal' => $item['qty'] * $item['price']
                ]);
            }

            // Setelah RetailFood berhasil dibuat
            if ($request->hasFile('invoices')) {
                foreach ($request->file('invoices') as $index => $file) {
                    if (in_array($file->extension(), ['jpg', 'jpeg', 'png'])) {
                        $path = $file->store('retail_food_invoices', 'public');
                        $retailFood->invoices()->create([
                            'file_path' => $path
                        ]);
                    }
                }
            }

            DB::commit();

            $creatorMeta = $this->resolveActivityUserMeta(auth()->id());
            $this->writeRetailFoodActivityLog(
                $request,
                'create',
                'Membuat retail food: ' . $retailNumber . ' (dibuat oleh: ' . $creatorMeta['user_name'] . ')',
                null,
                array_merge($creatorMeta, [
                    'retail_number' => $retailNumber,
                    'rws_number' => RetailFoodRwsNumber::normalizeForStorage($request->rws_number),
                    'outlet_id' => $request->outlet_id,
                    'total_amount' => $totalAmount,
                    'payment_method' => $request->payment_method,
                    'item_count' => count($request->items),
                ])
            );

            // Cek apakah total hari ini sudah melebihi 500rb
            if ($dailyTotal + $totalAmount >= 500000) {
                // Kumpulkan informasi budget yang di-lock untuk response
                $budgetInfo = $this->getBudgetInfoForResponse($request->items, $request->outlet_id, $request->payment_method);
                
                $response = [
                    'message' => 'Transaksi berhasil disimpan, namun total pembelian hari ini sudah melebihi Rp 500.000',
                    'data' => $retailFood->load('items')
                ];
                
                if (!empty($budgetInfo)) {
                    $response['budget_info'] = $budgetInfo;
                }
                
                return response()->json($response, 201);
            }

            // Kumpulkan informasi budget yang di-lock untuk response
            $budgetInfo = $this->getBudgetInfoForResponse($request->items, $request->outlet_id, $request->payment_method);
            
            $response = [
                'message' => 'Transaksi berhasil disimpan',
                'data' => $retailFood->load('items')
            ];
            
            // Tambahkan informasi budget jika ada
            if (!empty($budgetInfo)) {
                $response['budget_info'] = $budgetInfo;
            }
            
            return response()->json($response, 201);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('RETAIL_FOOD_STORE: Gagal menyimpan transaksi', [
                'message' => $e->getMessage(),
                'exception' => get_class($e),
                'trace' => $e->getTraceAsString(),
                'outlet_id' => $request->outlet_id,
                'warehouse_outlet_id' => $request->warehouse_outlet_id,
                'transaction_date' => $request->transaction_date,
                'payment_method' => $request->payment_method,
                'supplier_id' => $request->supplier_id,
                'items' => $request->items,
            ]);

            return response()->json([
                'message' => 'Gagal menyimpan transaksi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $retailFood = RetailFood::with(['outlet', 'creator', 'items', 'invoices', 'supplier'])
            ->findOrFail($id);

        return Inertia::render('RetailFood/Detail', [
            'retailFood' => $retailFood
        ]);
    }

    /**
     * Cek nomor RWS sebelum Retail Food disimpan.
     * Dipakai form web dan aplikasi mobile.
     */
    public function lookupRws(Request $request)
    {
        $number = RetailFoodRwsNumber::parse($request->query('number'))[0] ?? '';
        $outletId = (int) $request->query('outlet_id', 0);
        $user = auth()->user();

        if ($number === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor RWS wajib diisi.',
            ], 422);
        }

        if ($user && (int) $user->id_outlet !== 1 && $outletId > 0 && $outletId !== (int) $user->id_outlet) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet tidak sesuai dengan user.',
            ], 403);
        }

        $rws = RetailFoodRwsNumber::findCompletedBranchSale($number);
        if ($rws === null) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor RWS '.$number.' tidak ditemukan atau belum selesai.',
            ], 404);
        }

        if ($user && (int) $user->id_outlet !== 1 && (int) $rws->outlet_id !== (int) $user->id_outlet) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor RWS ini bukan untuk outlet Anda.',
            ], 403);
        }

        $usedBy = RetailFoodRwsNumber::usedByRetailNumber($number);
        $sameOutlet = $outletId <= 0 || (int) $rws->outlet_id === $outletId;

        return response()->json([
            'success' => true,
            'rws' => [
                'number' => $rws->number,
                'sale_date' => $rws->sale_date,
                'total_amount' => (float) $rws->total_amount,
                'outlet_id' => (int) $rws->outlet_id,
                'outlet_name' => $rws->outlet_name ?: $rws->customer_name,
                'customer_name' => $rws->customer_name,
                'same_outlet' => $sameOutlet,
                'already_used' => $usedBy !== null,
                'used_by' => $usedBy,
                'column_ready' => RetailFoodRwsNumber::columnReady(),
            ],
        ]);
    }

    public function destroy($id)
    {
        try {
            $user = auth()->user();
            
            // Check permission: only superadmin or warehouse division can delete
            if ($user->id_role !== '5af56935b011a' && $user->division_id != 11) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menghapus data ini'
                ], 403);
            }

            $retailFood = RetailFood::with(['items', 'creator'])->findOrFail($id);
            $deleteSnapshot = $this->buildRetailFoodDeleteSnapshot($retailFood, $user);

            DB::beginTransaction();

            $this->rollbackRetailFoodInventory($retailFood);

            // Delete retail food items
            $retailFood->items()->delete();
            
            // Delete retail food
            $retailFood->delete();

            DB::commit();

            $this->writeRetailFoodActivityLog(
                request(),
                'delete',
                'Menghapus retail food: ' . $deleteSnapshot['retail_number']
                    . ' (dibuat oleh: ' . ($deleteSnapshot['created_by_name'] ?? '-')
                    . ', dihapus oleh: ' . ($deleteSnapshot['deleted_by_name'] ?? '-') . ')',
                $deleteSnapshot,
                null
            );

            return response()->json([
                'success' => true,
                'message' => 'Transaksi retail food berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus transaksi: ' . $e->getMessage()
            ], 500);
        }
    }

    private function rollbackRetailFoodInventory($retailFood)
    {
        try {
            $cards = DB::table('outlet_food_inventory_cards')
                ->where('reference_type', 'retail_food')
                ->where('reference_id', $retailFood->id)
                ->get();

            foreach ($cards as $card) {
                $stock = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $card->inventory_item_id)
                    ->where('id_outlet', $card->id_outlet)
                    ->where('warehouse_outlet_id', $card->warehouse_outlet_id)
                    ->first();

                if (! $stock) {
                    continue;
                }

                $newQtySmall = max(0, (float) $stock->qty_small - (float) $card->in_qty_small);
                $newQtyMedium = max(0, (float) $stock->qty_medium - (float) $card->in_qty_medium);
                $newQtyLarge = max(0, (float) $stock->qty_large - (float) $card->in_qty_large);
                $lastCostSmall = (float) ($stock->last_cost_small ?? 0);

                DB::table('outlet_food_inventory_stocks')
                    ->where('id', $stock->id)
                    ->update([
                        'qty_small' => $newQtySmall,
                        'qty_medium' => $newQtyMedium,
                        'qty_large' => $newQtyLarge,
                        'value' => $newQtySmall * $lastCostSmall,
                        'updated_at' => now(),
                    ]);
            }

            DB::table('outlet_food_inventory_cards')
                ->where('reference_type', 'retail_food')
                ->where('reference_id', $retailFood->id)
                ->delete();

            DB::table('outlet_food_inventory_cost_histories')
                ->where('reference_type', 'retail_food')
                ->where('reference_id', $retailFood->id)
                ->delete();
        } catch (\Exception $e) {
            // Rollback failed, but don't stop the process
        }
    }

    public function getBudgetInfo(Request $request)
    {
        try {
            $request->validate([
                'items' => 'required|array',
                'items.*.item_name' => 'required|string',
                'items.*.qty' => 'required|numeric|min:0',
                'items.*.price' => 'required|numeric|min:0',
                'outlet_id' => 'required|exists:tbl_data_outlet,id_outlet',
                'payment_method' => 'nullable|in:cash,contra_bon',
            ]);

            $paymentMethod = (string) $request->input('payment_method', 'cash');
            if ($paymentMethod === 'contra_bon') {
                return response()->json([
                    'budget_info' => [],
                    'budget_lock_active' => false,
                    'message' => 'Locking budget tidak berlaku untuk Contra Bon.',
                ]);
            }

            $monthStart = now()->startOfMonth()->toDateString();
            $monthlyBudget = $this->resolveMonthlyPettyCashBudget((int) $request->outlet_id, $monthStart);
            if ($monthlyBudget === null) {
                return response()->json([
                    'budget_info' => [],
                    'budget_lock_active' => false,
                    'message' => 'Target pendapatan bulan berjalan belum ada. Locking budget di-skip.',
                ]);
            }

            $currentMonth = now()->format('Y-m');
            $usage = $this->monthlyUsagePettyCashOutlet((int) $request->outlet_id, $currentMonth);
            $newItemsTotal = 0.0;
            foreach ($request->items as $item) {
                $newItemsTotal += ((float) ($item['qty'] ?? 0) * (float) ($item['price'] ?? 0));
            }
            $totalAfterNewItems = $usage['monthly_total'] + $newItemsTotal;

            return response()->json([
                'budget_info' => [[
                    'sub_category_id' => 'petty_cash',
                    'category_name' => 'Petty Cash',
                    'sub_category_name' => 'Retail Food + Retail Non Food (non-contra bon)',
                    'monthly_target' => $monthlyBudget['monthly_target'],
                    'budget_amount' => $monthlyBudget['lock_budget'],
                    'retail_food_total' => $usage['retail_food_non_contra_bon_total'],
                    'retail_non_food_total' => $usage['retail_non_food_non_contra_bon_total'],
                    'monthly_total' => $usage['monthly_total'],
                    'new_items_total' => $newItemsTotal,
                    'total_after_new_items' => $totalAfterNewItems,
                    'remaining_budget' => $monthlyBudget['lock_budget'] - $totalAfterNewItems,
                    'budget_percentage' => $monthlyBudget['lock_budget'] > 0
                        ? round(($totalAfterNewItems / $monthlyBudget['lock_budget']) * 100, 2)
                        : 0,
                ]],
                'budget_lock_active' => true,
                'budget_lock_type' => 'petty_cash',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'budget_info' => [],
                'budget_lock_active' => false,
            ], 500);
        }
    }

    public function getItemUnits(Request $request, $itemId)
    {
        $item = \DB::table('items')->where('id', $itemId)->first();
        if (!$item) {
            return response()->json(['units' => []]);
        }

        $paymentMethod = $request->get('payment_method', 'cash');
        $outletId = $request->get('outlet_id');
        $regionId = $request->get('region_id');

        // Get unit names
        $unitSmall = \DB::table('units')->where('id', $item->small_unit_id)->value('name');
        $unitMedium = \DB::table('units')->where('id', $item->medium_unit_id)->value('name');
        $unitLarge = \DB::table('units')->where('id', $item->large_unit_id)->value('name');

        $units = [];
        $defaultUnit = null;
        $defaultPrice = 0;

        // Build units array
        if ($item->small_unit_id) {
            $units[] = [
                'id' => $item->small_unit_id,
                'name' => $unitSmall,
                'is_medium' => false
            ];
        }
        if ($item->medium_unit_id) {
            $units[] = [
                'id' => $item->medium_unit_id,
                'name' => $unitMedium,
                'is_medium' => true
            ];
        }
        if ($item->large_unit_id) {
            $units[] = [
                'id' => $item->large_unit_id,
                'name' => $unitLarge,
                'is_medium' => false
            ];
        }

        // For contra bon payment method, prioritize medium unit and get price
        if ($paymentMethod === 'contra_bon') {
            // Set default unit to medium if available
            if ($item->medium_unit_id) {
                $defaultUnit = [
                    'id' => $item->medium_unit_id,
                    'name' => $unitMedium
                ];
            } else {
                // Fallback to small unit if medium not available
                $defaultUnit = [
                    'id' => $item->small_unit_id,
                    'name' => $unitSmall
                ];
            }

            // Get price from item_prices with same priority as floor order
            $price = \DB::table('item_prices')
                ->where('item_id', $itemId)
                ->where(function($q) use ($outletId, $regionId) {
                    $q->where('availability_price_type', 'all');
                    if ($outletId) {
                        $q->orWhere(function($q2) use ($outletId) {
                            $q2->where('availability_price_type', 'outlet')->where('outlet_id', $outletId);
                        });
                    }
                    if ($regionId) {
                        $q->orWhere(function($q2) use ($regionId) {
                            $q2->where('availability_price_type', 'region')->where('region_id', $regionId);
                        });
                    }
                })
                ->orderByRaw("CASE 
                    WHEN availability_price_type = 'outlet' THEN 1
                    WHEN availability_price_type = 'region' THEN 2
                    ELSE 3 END")
                ->orderByDesc('id')
                ->first();

            \Log::info('Price query result', [
                'price_found' => $price ? true : false,
                'price_data' => $price
            ]);

            if ($price) {
                $finalPrice = $price->price;
                // Round up to nearest 100 (same as floor order)
                $defaultPrice = ceil($finalPrice / 100) * 100;
                \Log::info('Price calculated', [
                    'original_price' => $finalPrice,
                    'rounded_price' => $defaultPrice
                ]);
            } else {
                \Log::warning('No price found for item', ['item_id' => $itemId]);
            }
        }

        $response = [
            'units' => $units,
            'default_unit' => $defaultUnit,
            'default_price' => $defaultPrice,
            'payment_method' => $paymentMethod
        ];

        \Log::info('getItemUnits response', $response);

        return response()->json($response);
    }

    public function dailyTotal(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|exists:tbl_data_outlet,id_outlet',
            'transaction_date' => 'required|date',
            'payment_method' => 'nullable|in:cash,contra_bon',
        ]);
        
        $query = RetailFood::where('outlet_id', $request->outlet_id)
            ->whereDate('transaction_date', $request->transaction_date);
            
        // Jika payment_method diisi, filter berdasarkan metode pembayaran
        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }
        
        $total = $query->sum('total_amount');
        return response()->json(['total' => $total]);
    }

    /**
     * Debug method untuk testing query budget
     */
    public function debugBudgetQuery(Request $request)
    {
        $request->validate([
            'sub_category_id' => 'required|integer',
            'outlet_id' => 'required|integer'
        ]);

        $subCategoryId = $request->sub_category_id;
        $outletId = $request->outlet_id;
        $currentMonth = date('Y-m');

        // Test Retail Food Query
        $retailFoodQuery = DB::table('retail_food_items as rfi')
            ->join('retail_food as rf', 'rfi.retail_food_id', '=', 'rf.id')
            ->join('items as i', DB::raw('TRIM(i.name)'), '=', DB::raw('TRIM(rfi.item_name)'))
            ->where('i.sub_category_id', $subCategoryId)
            ->where('rf.outlet_id', $outletId)
            ->where('rf.status', 'approved')
            ->whereRaw("DATE_FORMAT(rf.transaction_date, '%Y-%m') = ?", [$currentMonth]);

        $retailFoodTotal = $retailFoodQuery->sum('rfi.subtotal');
        $retailFoodRecords = $retailFoodQuery->select('rfi.*', 'rf.transaction_date', 'i.name as item_name_master')->get();

        // Test Food Floor Order Query
        $foodFloorOrderQuery = DB::table('food_floor_order_items as ffoi')
            ->join('food_floor_orders as ffo', 'ffoi.floor_order_id', '=', 'ffo.id')
            ->join('items as i', 'ffoi.item_id', '=', 'i.id')
            ->where('i.sub_category_id', $subCategoryId)
            ->where('ffo.id_outlet', $outletId)
            ->whereIn('ffo.status', ['approved', 'received'])
            ->whereRaw("DATE_FORMAT(ffo.tanggal, '%Y-%m') = ?", [$currentMonth]);

        $foodFloorOrderTotal = $foodFloorOrderQuery->sum('ffoi.subtotal');
        $foodFloorOrderRecords = $foodFloorOrderQuery->select('ffoi.*', 'ffo.tanggal', 'i.name as item_name_master')->get();

        return response()->json([
            'debug_info' => [
                'sub_category_id' => $subCategoryId,
                'outlet_id' => $outletId,
                'current_month' => $currentMonth,
                'retail_food_query_sql' => $retailFoodQuery->toSql(),
                'retail_food_query_bindings' => $retailFoodQuery->getBindings(),
                'retail_food_total' => $retailFoodTotal,
                'retail_food_records_count' => $retailFoodRecords->count(),
                'retail_food_records' => $retailFoodRecords,
                'food_floor_order_query_sql' => $foodFloorOrderQuery->toSql(),
                'food_floor_order_query_bindings' => $foodFloorOrderQuery->getBindings(),
                'food_floor_order_total' => $foodFloorOrderTotal,
                'food_floor_order_records_count' => $foodFloorOrderRecords->count(),
                'food_floor_order_records' => $foodFloorOrderRecords,
                'total_combined' => $retailFoodTotal + $foodFloorOrderTotal
            ]
        ]);
    }

    public function export(Request $request)
    {
        try {
            $user = auth()->user()->load('outlet');
            $userOutletId = $user->id_outlet;
            
            // Get filter parameters (same as index)
            $search = $request->get('search', '');
            $dateFrom = $request->get('date_from', '');
            $dateTo = $request->get('date_to', '');
            $paymentMethod = $request->get('payment_method', '');

            // Query dengan join warehouse outlet dan supplier (same as index, but without pagination)
            $query = RetailFood::query()
                ->with(['outlet', 'creator', 'items', 'supplier'])
                ->leftJoin('warehouse_outlets as wo', 'retail_food.warehouse_outlet_id', '=', 'wo.id')
                ->leftJoin('suppliers as s', 'retail_food.supplier_id', '=', 's.id')
                ->addSelect('retail_food.*', 'wo.name as warehouse_outlet_name', 's.name as supplier_name')
                ->orderByDesc('retail_food.created_at');

            // Apply outlet filter
            if ($userOutletId != 1) {
                $query->where('retail_food.outlet_id', $userOutletId);
            }

            // Apply search filter
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('retail_food.retail_number', 'like', "%{$search}%")
                      ->orWhere('s.name', 'like', "%{$search}%")
                      ->orWhere('wo.name', 'like', "%{$search}%")
                      ->orWhereHas('outlet', function($outletQuery) use ($search) {
                          $outletQuery->where('nama_outlet', 'like', "%{$search}%");
                      });
                    if (RetailFoodRwsNumber::columnReady()) {
                        $q->orWhere('retail_food.rws_number', 'like', "%{$search}%");
                    }
                });
            }

            // Apply date filter
            if ($dateFrom) {
                $query->whereDate('retail_food.transaction_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('retail_food.transaction_date', '<=', $dateTo);
            }

            // Apply payment method filter
            if ($paymentMethod) {
                $query->where('retail_food.payment_method', $paymentMethod);
            }

            // Get all data (no pagination)
            $retailFoods = $query->get();

            // Prepare filters for export
            $filters = [];
            if ($dateFrom) $filters['date_from'] = $dateFrom;
            if ($dateTo) $filters['date_to'] = $dateTo;
            if ($search) $filters['search'] = $search;
            if ($paymentMethod) $filters['payment_method'] = $paymentMethod;

            // Export to Excel
            $export = new RetailFoodExport($retailFoods, $filters);
            $export->export();

        } catch (\Exception $e) {
            \Log::error('Retail Food Export Error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Gagal export data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function report(Request $request)
    {
        $user = auth()->user()->load('outlet');
        $report = $this->retailFoodReportData($request, $user->id_outlet, true);

        return Inertia::render('RetailFood/Report', [
            'user' => $user,
            'transactions' => $report['transactions'],
            'suppliers' => $report['suppliers'],
            'outlets' => $report['outlets'],
            'paymentMethods' => $report['payment_methods'],
            'filters' => $report['filters'],
        ]);
    }

    public function exportReport(Request $request)
    {
        $user = auth()->user()->load('outlet');
        $report = $this->retailFoodReportData($request, $user->id_outlet);

        return (new RetailFoodTransactionReportExport(
            $report['transactions'],
            $report['filters']
        ))->download();
    }

    private function retailFoodReportData(Request $request, int $userOutletId, bool $paginate = false): array
    {
        $dateFrom = $request->filled('date_from') ? $request->get('date_from') : now()->startOfMonth()->toDateString();
        $dateTo = $request->filled('date_to') ? $request->get('date_to') : now()->endOfMonth()->toDateString();
        $supplierId = $request->get('supplier_id');
        $outletId = $request->get('outlet_id');
        $paymentMethod = $request->get('payment_method');

        $query = DB::table('retail_food as rf')
            ->join('suppliers as s', 'rf.supplier_id', '=', 's.id')
            ->join('tbl_data_outlet as o', 'rf.outlet_id', '=', 'o.id_outlet')
            ->where('rf.status', 'approved')
            ->whereNull('rf.deleted_at')
            ->whereNotNull('rf.supplier_id');

        if ($userOutletId != 1) {
            $query->where('rf.outlet_id', $userOutletId);
        }

        if ($dateFrom) {
            $query->whereDate('rf.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('rf.transaction_date', '<=', $dateTo);
        }
        if ($supplierId) {
            $query->where('rf.supplier_id', $supplierId);
        }
        if ($outletId) {
            $query->where('rf.outlet_id', $outletId);
        }
        if ($paymentMethod) {
            $query->where('rf.payment_method', $paymentMethod);
        }

        $transactions = $query->select([
                'rf.id',
                'rf.retail_number',
                'rf.transaction_date',
                'rf.payment_method',
                'rf.total_amount',
                's.name as supplier_name',
                'o.nama_outlet as outlet_name',
            ])
            ->orderByDesc('rf.transaction_date')
            ->orderByDesc('rf.id');

        $perPage = min(max((int) $request->get('per_page', 15), 1), 50);
        $transactions = $paginate
            ? $transactions->paginate($perPage)->withQueryString()
            : $transactions->get();

        $transactionRows = $paginate ? $transactions->getCollection() : $transactions;

        $itemNameMap = DB::table('items as im')
            ->selectRaw('MIN(im.id) as item_id, TRIM(im.name) as item_name_key')
            ->groupBy(DB::raw('TRIM(im.name)'));

        $items = DB::table('retail_food_items as rfi')
            ->leftJoinSub($itemNameMap, 'map_item', function ($join) {
                $join->on(DB::raw('TRIM(rfi.item_name)'), '=', DB::raw('map_item.item_name_key'));
            })
            ->leftJoin('items as it', 'map_item.item_id', '=', 'it.id')
            ->leftJoin('categories as c', 'it.category_id', '=', 'c.id')
            ->leftJoin('sub_categories as sc', 'it.sub_category_id', '=', 'sc.id')
            ->whereIn('rfi.retail_food_id', $transactionRows->pluck('id'))
            ->select([
                'rfi.id',
                'rfi.retail_food_id',
                'rfi.item_name',
                'rfi.qty',
                'rfi.unit',
                'rfi.price',
                'rfi.subtotal',
                'c.name as category_name',
                'sc.name as sub_category_name',
            ])
            ->orderBy('rfi.id')
            ->get()
            ->groupBy('retail_food_id');

        $transactionRows->each(function ($transaction) use ($items) {
            $transaction->items = $items->get($transaction->id, collect())->values();
        });

        $optionQuery = DB::table('retail_food as rf')
            ->where('rf.status', 'approved')
            ->whereNull('rf.deleted_at')
            ->whereNotNull('rf.supplier_id');
        if ($userOutletId != 1) {
            $optionQuery->where('rf.outlet_id', $userOutletId);
        }

        return [
            'transactions' => $transactions,
            'suppliers' => (clone $optionQuery)
                ->join('suppliers as s', 'rf.supplier_id', '=', 's.id')
                ->select('s.id', 's.name')
                ->distinct()
                ->orderBy('s.name')
                ->get(),
            'outlets' => (clone $optionQuery)
                ->join('tbl_data_outlet as o', 'rf.outlet_id', '=', 'o.id_outlet')
                ->select('o.id_outlet as id', 'o.nama_outlet as name')
                ->distinct()
                ->orderBy('o.nama_outlet')
                ->get(),
            'payment_methods' => (clone $optionQuery)
                ->whereNotNull('rf.payment_method')
                ->distinct()
                ->orderBy('rf.payment_method')
                ->pluck('rf.payment_method'),
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'supplier_id' => $supplierId,
                'outlet_id' => $outletId,
                'payment_method' => $paymentMethod,
            ],
        ];
    }

    /**
     * Report per supplier dengan grouping by outlet
     */
    public function reportSupplier(Request $request)
    {
        $user = auth()->user()->load('outlet');
        $userOutletId = $user->id_outlet;

        // Get filter parameters
        $search = $request->get('search', '');
        
        // Default to current month if no date filters provided
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        
        if (empty($dateFrom) || empty($dateTo)) {
            $now = now();
            $dateFrom = $now->copy()->startOfMonth()->format('Y-m-d');
            $dateTo = $now->copy()->endOfMonth()->format('Y-m-d');
        }

        // Get transactions first (without items to avoid duplication)
        $transactionQuery = DB::table('retail_food as rf')
            ->join('suppliers as s', 'rf.supplier_id', '=', 's.id')
            ->join('tbl_data_outlet as o', 'rf.outlet_id', '=', 'o.id_outlet')
            ->where('rf.status', 'approved')
            ->whereNotNull('rf.supplier_id');

        // Apply outlet filter
        if ($userOutletId != 1) {
            $transactionQuery->where('rf.outlet_id', $userOutletId);
        }

        // Apply date filter
        if ($dateFrom) {
            $transactionQuery->whereDate('rf.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $transactionQuery->whereDate('rf.transaction_date', '<=', $dateTo);
        }

        // Apply search filter (search in transaction level)
        if ($search) {
            $transactionQuery->where(function($q) use ($search) {
                $q->where('s.name', 'like', "%{$search}%")
                  ->orWhere('s.code', 'like', "%{$search}%")
                  ->orWhere('o.nama_outlet', 'like', "%{$search}%")
                  ->orWhere('rf.retail_number', 'like', "%{$search}%")
                  ->orWhere('rf.notes', 'like', "%{$search}%")
                  ->orWhereExists(function($subQuery) use ($search) {
                      $subQuery->select(DB::raw(1))
                          ->from('retail_food_items as rfi')
                          ->whereColumn('rfi.retail_food_id', 'rf.id')
                          ->where('rfi.item_name', 'like', "%{$search}%");
                  });
            });
        }

        // Get transactions
        $transactions = $transactionQuery->select([
                'rf.id as retail_food_id',
                'rf.retail_number',
                'rf.transaction_date',
                'rf.total_amount',
                'rf.notes',
                'rf.outlet_id',
                'rf.supplier_id',
                's.name as supplier_name',
                's.code as supplier_code',
                'o.nama_outlet'
            ])
            ->orderBy('s.name')
            ->orderBy('o.nama_outlet')
            ->orderBy('rf.transaction_date', 'desc')
            ->orderBy('rf.id')
            ->get();

        // Get items for all transactions (with category from item master)
        $transactionIds = $transactions->pluck('retail_food_id')->toArray();
        $items = [];
        if (!empty($transactionIds)) {
            $itemNameMap = DB::table('items as im')
                ->selectRaw('MIN(im.id) as item_id, TRIM(im.name) as item_name_key')
                ->groupBy(DB::raw('TRIM(im.name)'));

            $items = DB::table('retail_food_items as rfi')
                ->leftJoinSub($itemNameMap, 'map_item', function ($join) {
                    $join->on(DB::raw('TRIM(rfi.item_name)'), '=', DB::raw('map_item.item_name_key'));
                })
                ->leftJoin('items as it', 'map_item.item_id', '=', 'it.id')
                ->leftJoin('categories as c', 'it.category_id', '=', 'c.id')
                ->leftJoin('sub_categories as sc', 'it.sub_category_id', '=', 'sc.id')
                ->whereIn('rfi.retail_food_id', $transactionIds)
                ->select([
                    'rfi.id',
                    'rfi.retail_food_id',
                    'rfi.item_name',
                    'rfi.qty',
                    'rfi.unit',
                    'rfi.price',
                    'rfi.subtotal',
                    'c.name as category_name',
                    'sc.name as sub_category_name',
                ])
                ->orderBy('rfi.id')
                ->get()
                ->groupBy('retail_food_id');
        }

        // Combine transactions with items
        $data = $transactions->map(function($transaction) use ($items) {
            $transaction->items = $items->get($transaction->retail_food_id, collect())->toArray();
            return $transaction;
        });

        // Group by supplier -> outlet -> transaction
        $grouped = [];
        foreach ($data as $row) {
            $supplierId = $row->supplier_id;
            $supplierName = $row->supplier_name;
            $supplierCode = $row->supplier_code;
            $outletId = $row->outlet_id;
            $outletName = $row->nama_outlet;
            $transactionId = $row->retail_food_id;

            // Initialize supplier
            if (!isset($grouped[$supplierId])) {
                $grouped[$supplierId] = [
                    'id' => $supplierId,
                    'name' => $supplierName,
                    'code' => $supplierCode,
                    'total_amount' => 0,
                    'outlets' => []
                ];
            }

            // Initialize outlet
            if (!isset($grouped[$supplierId]['outlets'][$outletId])) {
                $grouped[$supplierId]['outlets'][$outletId] = [
                    'id' => $outletId,
                    'name' => $outletName,
                    'total_amount' => 0,
                    'transactions' => []
                ];
            }

            // Initialize transaction
            if (!isset($grouped[$supplierId]['outlets'][$outletId]['transactions'][$transactionId])) {
                $transactionItems = isset($row->items) ? $row->items : [];
                $grouped[$supplierId]['outlets'][$outletId]['transactions'][$transactionId] = [
                    'id' => $transactionId,
                    'retail_number' => $row->retail_number,
                    'transaction_date' => $row->transaction_date,
                    'total_amount' => $row->total_amount,
                    'notes' => $row->notes,
                    'items' => array_map(function($item) {
                        return [
                            'id' => $item->id,
                            'item_name' => $item->item_name,
                            'category_name' => $item->category_name,
                            'sub_category_name' => $item->sub_category_name,
                            'qty' => $item->qty,
                            'unit' => $item->unit,
                            'price' => $item->price,
                            'subtotal' => $item->subtotal
                        ];
                    }, $transactionItems)
                ];
            }
        }

        // Calculate totals and convert to array
        $result = [];
        foreach ($grouped as $supplierId => $supplier) {
            $supplierTotal = 0;
            $outlets = [];
            
            foreach ($supplier['outlets'] as $outletId => $outlet) {
                $outletTotal = 0;
                $transactions = [];
                
                foreach ($outlet['transactions'] as $transactionId => $transaction) {
                    $outletTotal += $transaction['total_amount'];
                    $transactions[] = $transaction;
                }
                
                $outlet['total_amount'] = $outletTotal;
                $outlet['transactions'] = $transactions;
                $supplierTotal += $outletTotal;
                $outlets[] = $outlet;
            }
            
            $supplier['total_amount'] = $supplierTotal;
            $supplier['outlets'] = $outlets;
            $result[] = $supplier;
        }

        // Sort by supplier name
        usort($result, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return Inertia::render('RetailFood/ReportSupplier', [
            'user' => $user,
            'suppliers' => $result,
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ]
        ]);
    }

    /**
     * Export report supplier to Excel
     */
    public function exportSupplierReport(Request $request)
    {
        $user = auth()->user()->load('outlet');
        $userOutletId = $user->id_outlet;

        // Get filter parameters (same as reportSupplier)
        $search = $request->get('search', '');
        
        // Default to current month if no date filters provided
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        
        if (empty($dateFrom) || empty($dateTo)) {
            $now = now();
            $dateFrom = $now->copy()->startOfMonth()->format('Y-m-d');
            $dateTo = $now->copy()->endOfMonth()->format('Y-m-d');
        }

        // Get transactions first (without items to avoid duplication)
        $transactionQuery = DB::table('retail_food as rf')
            ->join('suppliers as s', 'rf.supplier_id', '=', 's.id')
            ->join('tbl_data_outlet as o', 'rf.outlet_id', '=', 'o.id_outlet')
            ->where('rf.status', 'approved')
            ->whereNotNull('rf.supplier_id');

        // Apply outlet filter
        if ($userOutletId != 1) {
            $transactionQuery->where('rf.outlet_id', $userOutletId);
        }

        // Apply date filter
        if ($dateFrom) {
            $transactionQuery->whereDate('rf.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $transactionQuery->whereDate('rf.transaction_date', '<=', $dateTo);
        }

        // Apply search filter (search in transaction level)
        if ($search) {
            $transactionQuery->where(function($q) use ($search) {
                $q->where('s.name', 'like', "%{$search}%")
                  ->orWhere('s.code', 'like', "%{$search}%")
                  ->orWhere('o.nama_outlet', 'like', "%{$search}%")
                  ->orWhere('rf.retail_number', 'like', "%{$search}%")
                  ->orWhere('rf.notes', 'like', "%{$search}%")
                  ->orWhereExists(function($subQuery) use ($search) {
                      $subQuery->select(DB::raw(1))
                          ->from('retail_food_items as rfi')
                          ->whereColumn('rfi.retail_food_id', 'rf.id')
                          ->where('rfi.item_name', 'like', "%{$search}%");
                  });
            });
        }

        // Get transactions
        $transactions = $transactionQuery->select([
                'rf.id as retail_food_id',
                'rf.retail_number',
                'rf.transaction_date',
                'rf.total_amount',
                'rf.notes',
                'rf.outlet_id',
                'rf.supplier_id',
                's.name as supplier_name',
                's.code as supplier_code',
                'o.nama_outlet'
            ])
            ->orderBy('s.name')
            ->orderBy('o.nama_outlet')
            ->orderBy('rf.transaction_date', 'desc')
            ->orderBy('rf.id')
            ->get();

        // Get items for all transactions (with category from item master)
        $transactionIds = $transactions->pluck('retail_food_id')->toArray();
        $items = [];
        if (!empty($transactionIds)) {
            $itemNameMap = DB::table('items as im')
                ->selectRaw('MIN(im.id) as item_id, TRIM(im.name) as item_name_key')
                ->groupBy(DB::raw('TRIM(im.name)'));

            $items = DB::table('retail_food_items as rfi')
                ->leftJoinSub($itemNameMap, 'map_item', function ($join) {
                    $join->on(DB::raw('TRIM(rfi.item_name)'), '=', DB::raw('map_item.item_name_key'));
                })
                ->leftJoin('items as it', 'map_item.item_id', '=', 'it.id')
                ->leftJoin('categories as c', 'it.category_id', '=', 'c.id')
                ->leftJoin('sub_categories as sc', 'it.sub_category_id', '=', 'sc.id')
                ->whereIn('rfi.retail_food_id', $transactionIds)
                ->select([
                    'rfi.id',
                    'rfi.retail_food_id',
                    'rfi.item_name',
                    'rfi.qty',
                    'rfi.unit',
                    'rfi.price',
                    'rfi.subtotal',
                    'c.name as category_name',
                    'sc.name as sub_category_name',
                ])
                ->orderBy('rfi.id')
                ->get()
                ->groupBy('retail_food_id');
        }

        // Combine transactions with items
        $data = $transactions->map(function($transaction) use ($items) {
            $transaction->items = $items->get($transaction->retail_food_id, collect())->toArray();
            return $transaction;
        });

        // Group by supplier -> outlet -> transaction (same logic as reportSupplier)
        $grouped = [];
        foreach ($data as $row) {
            $supplierId = $row->supplier_id;
            $supplierName = $row->supplier_name;
            $supplierCode = $row->supplier_code;
            $outletId = $row->outlet_id;
            $outletName = $row->nama_outlet;
            $transactionId = $row->retail_food_id;

            // Initialize supplier
            if (!isset($grouped[$supplierId])) {
                $grouped[$supplierId] = [
                    'id' => $supplierId,
                    'name' => $supplierName,
                    'code' => $supplierCode,
                    'total_amount' => 0,
                    'outlets' => []
                ];
            }

            // Initialize outlet
            if (!isset($grouped[$supplierId]['outlets'][$outletId])) {
                $grouped[$supplierId]['outlets'][$outletId] = [
                    'id' => $outletId,
                    'name' => $outletName,
                    'total_amount' => 0,
                    'transactions' => []
                ];
            }

            // Initialize transaction
            if (!isset($grouped[$supplierId]['outlets'][$outletId]['transactions'][$transactionId])) {
                $transactionItems = isset($row->items) ? $row->items : [];
                $grouped[$supplierId]['outlets'][$outletId]['transactions'][$transactionId] = [
                    'id' => $transactionId,
                    'retail_number' => $row->retail_number,
                    'transaction_date' => $row->transaction_date,
                    'total_amount' => $row->total_amount,
                    'notes' => $row->notes,
                    'items' => array_map(function($item) {
                        return [
                            'id' => $item->id,
                            'item_name' => $item->item_name,
                            'category_name' => $item->category_name,
                            'sub_category_name' => $item->sub_category_name,
                            'qty' => $item->qty,
                            'unit' => $item->unit,
                            'price' => $item->price,
                            'subtotal' => $item->subtotal
                        ];
                    }, $transactionItems)
                ];
            }
        }

        // Calculate totals and convert to array
        $result = [];
        foreach ($grouped as $supplierId => $supplier) {
            $supplierTotal = 0;
            $outlets = [];
            
            foreach ($supplier['outlets'] as $outletId => $outlet) {
                $outletTotal = 0;
                $transactions = [];
                
                foreach ($outlet['transactions'] as $transactionId => $transaction) {
                    $outletTotal += $transaction['total_amount'];
                    $transactions[] = $transaction;
                }
                
                $outlet['total_amount'] = $outletTotal;
                $outlet['transactions'] = $transactions;
                $supplierTotal += $outletTotal;
                $outlets[] = $outlet;
            }
            
            $supplier['total_amount'] = $supplierTotal;
            $supplier['outlets'] = $outlets;
            $result[] = $supplier;
        }

        // Sort by supplier name
        usort($result, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        // Export to Excel
        try {
            $export = new RetailFoodSupplierReportExport($result, [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ]);
            $export->export();
        } catch (\Exception $e) {
            \Log::error('Retail Food Supplier Report Export Error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Gagal export data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: List retail food for mobile app (approval-app)
     */
    public function apiIndex(Request $request)
    {
        $user = auth()->user();
        $userOutletId = $user->id_outlet;
        $canDelete = ($user->id_role === '5af56935b011a') || ($user->division_id == 11);

        $search = $request->get('search', '');
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        $paymentMethod = $request->get('payment_method', '');
        $perPage = (int) $request->get('per_page', 20);

        $query = RetailFood::query()
            ->with(['outlet', 'creator', 'items', 'supplier'])
            ->leftJoin('warehouse_outlets as wo', 'retail_food.warehouse_outlet_id', '=', 'wo.id')
            ->leftJoin('suppliers as s', 'retail_food.supplier_id', '=', 's.id')
            ->addSelect('retail_food.*', 'wo.name as warehouse_outlet_name', 's.name as supplier_name')
            ->orderByDesc('retail_food.created_at');

        if ($userOutletId != 1) {
            $query->where('retail_food.outlet_id', $userOutletId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('retail_food.retail_number', 'like', "%{$search}%")
                    ->orWhere('s.name', 'like', "%{$search}%")
                    ->orWhere('wo.name', 'like', "%{$search}%")
                    ->orWhereHas('outlet', function ($outletQuery) use ($search) {
                        $outletQuery->where('nama_outlet', 'like', "%{$search}%");
                    });
                if (RetailFoodRwsNumber::columnReady()) {
                    $q->orWhere('retail_food.rws_number', 'like', "%{$search}%");
                }
            });
        }

        if ($dateFrom) {
            $query->whereDate('retail_food.transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('retail_food.transaction_date', '<=', $dateTo);
        }
        if ($paymentMethod) {
            $query->where('retail_food.payment_method', $paymentMethod);
        }

        $retailFoods = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $retailFoods,
            'canDelete' => $canDelete,
        ]);
    }

    /**
     * API: Create form data for mobile app (outlets, warehouse_outlets, suppliers)
     */
    public function apiCreateData()
    {
        $user = auth()->user();

        if ($user->id_outlet == 1) {
            $outlets = Outlet::where('status', 'A')->orderBy('nama_outlet')->get(['id_outlet', 'nama_outlet']);
            $warehouse_outlets = DB::table('warehouse_outlets')
                ->where('status', 'active')
                ->select('id', 'name', 'outlet_id')
                ->orderBy('name')
                ->get();
        } else {
            $outlets = Outlet::where('id_outlet', $user->id_outlet)->where('status', 'A')->get(['id_outlet', 'nama_outlet']);
            $warehouse_outlets = DB::table('warehouse_outlets')
                ->where('outlet_id', $user->id_outlet)
                ->where('status', 'active')
                ->select('id', 'name', 'outlet_id')
                ->orderBy('name')
                ->get();
        }

        $suppliers = DB::table('suppliers')
            ->where('status', 'active')
            ->select('id', 'name', 'code')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'outlets' => $outlets,
            'warehouse_outlets' => $warehouse_outlets,
            'suppliers' => $suppliers,
            'user_outlet_id' => $user->id_outlet,
        ]);
    }

    /**
     * API: Show single retail food for mobile app
     */
    public function apiShow($id)
    {
        $retailFood = RetailFood::with(['outlet', 'creator', 'items', 'invoices', 'supplier'])->findOrFail($id);

        $user = auth()->user();
        if ($user->id_outlet != 1 && $retailFood->outlet_id != $user->id_outlet) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        $canDelete = ($user->id_role === '5af56935b011a') || ($user->division_id == 11);

        $warehouseName = $retailFood->warehouse_outlet_id
            ? DB::table('warehouse_outlets')->where('id', $retailFood->warehouse_outlet_id)->value('name')
            : null;
        $data = $retailFood->toArray();
        $data['warehouse_outlet_name'] = $warehouseName;

        return response()->json([
            'success' => true,
            'retail_food' => $data,
            'canDelete' => $canDelete,
        ]);
    }

    /**
     * API: Store retail food from mobile app (delegates to store())
     */
    public function apiStore(Request $request)
    {
        return $this->store($request);
    }

    private function resolveActivityUserMeta(?int $userId): array
    {
        if (!$userId) {
            return [
                'user_id' => null,
                'user_name' => '-',
            ];
        }

        $name = DB::table('users')->where('id', $userId)->value('nama_lengkap');

        return [
            'user_id' => $userId,
            'user_name' => $name ?: ('User #' . $userId),
        ];
    }

    private function buildRetailFoodDeleteSnapshot(RetailFood $retailFood, $deletedByUser): array
    {
        $creatorMeta = $this->resolveActivityUserMeta($retailFood->created_by);
        $deleterMeta = $this->resolveActivityUserMeta($deletedByUser->id ?? null);

        return [
            'id' => $retailFood->id,
            'retail_number' => $retailFood->retail_number,
            'outlet_id' => $retailFood->outlet_id,
            'warehouse_outlet_id' => $retailFood->warehouse_outlet_id,
            'transaction_date' => $retailFood->transaction_date?->format('Y-m-d'),
            'total_amount' => (float) $retailFood->total_amount,
            'payment_method' => $retailFood->payment_method,
            'supplier_id' => $retailFood->supplier_id,
            'status' => $retailFood->status,
            'notes' => $retailFood->notes,
            'created_by' => $retailFood->created_by,
            'created_by_name' => $creatorMeta['user_name'],
            'deleted_by' => $deleterMeta['user_id'],
            'deleted_by_name' => $deleterMeta['user_name'],
            'items' => $retailFood->items->map(function ($item) {
                return [
                    'item_name' => $item->item_name,
                    'qty' => (float) $item->qty,
                    'unit' => $item->unit,
                    'price' => (float) $item->price,
                    'subtotal' => (float) $item->subtotal,
                ];
            })->values()->all(),
        ];
    }

    /**
     * Pre-check harga retail food vs MAC referensi outlet (untuk alert frontend).
     */
    public function validateItemPrices(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|integer|exists:tbl_data_outlet,id_outlet',
            'warehouse_outlet_id' => 'required|integer|exists:warehouse_outlets,id',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string',
            'items.*.unit_id' => 'required',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        $violations = $this->collectRetailFoodPriceViolations(
            (int) $request->outlet_id,
            (int) $request->warehouse_outlet_id,
            $request->items
        );

        return response()->json([
            'ok' => $violations === [],
            'violations' => $violations,
        ]);
    }

    /**
     * @return string|null Pesan error gabungan jika ada pelanggaran guard
     */
    private function validateRetailFoodItemPrices(int $outletId, int $warehouseOutletId, array $items): ?string
    {
        $violations = $this->collectRetailFoodPriceViolations($outletId, $warehouseOutletId, $items);
        if ($violations === []) {
            return null;
        }

        $messages = array_map(fn (array $v) => $v['message'], $violations);

        return "Transaksi ditolak karena ada harga yang tidak wajar:\n\n" . implode("\n\n---\n\n", $messages);
    }

    /**
     * @return list<array{item_name: string, message: string, entered_cost_small: float, anchor_mac: ?float, ratio: ?float, min_allowed: ?float, max_allowed: ?float}>
     */
    private function collectRetailFoodPriceViolations(int $outletId, int $warehouseOutletId, array $items): array
    {
        $violations = [];

        foreach ($items as $item) {
            $itemMaster = DB::table('items')->where('name', $item['item_name'])->first();
            if (! $itemMaster) {
                continue;
            }

            $inventoryItem = DB::table('outlet_food_inventory_items')
                ->where('item_id', $itemMaster->id)
                ->first();

            $stockRow = null;
            if ($inventoryItem) {
                $stockRow = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventoryItem->id)
                    ->where('id_outlet', $outletId)
                    ->where('warehouse_outlet_id', $warehouseOutletId)
                    ->first();
            }

            $costSmall = ItemUnitCost::costSmallFromUnitPrice(
                (float) $item['price'],
                $itemMaster,
                $item['unit_id']
            );

            $anchor = OutletInventoryCostGuard::resolveAnchorMacPerSmall(
                $outletId,
                $warehouseOutletId,
                $inventoryItem ? (int) $inventoryItem->id : 0,
                $stockRow
            );

            if (! $inventoryItem) {
                continue;
            }

            $check = OutletInventoryCostGuard::checkCostSmall(
                $costSmall,
                $anchor,
                $item['item_name'],
                'Harga beli retail food'
            );

            if (! $check['ok']) {
                $violations[] = array_merge(['item_name' => $item['item_name']], $check);
            }
        }

        return $violations;
    }

    private function writeRetailFoodActivityLog(
        Request $request,
        string $activityType,
        string $description,
        ?array $oldData,
        ?array $newData
    ): void {
        try {
            DB::table('activity_logs')->insert([
                'user_id' => auth()->id(),
                'activity_type' => $activityType,
                'module' => 'retail_food',
                'description' => $description,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'old_data' => $oldData ? json_encode($oldData) : null,
                'new_data' => $newData ? json_encode($newData) : null,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Activity log tidak critical
        }
    }
} 