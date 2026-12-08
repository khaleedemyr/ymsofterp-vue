<?php

namespace App\Http\Controllers;

use App\Http\Traits\WritesActivityLogTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\OutletTransfer;
use App\Models\OutletTransferItem;
use App\Models\OutletTransferApprovalFlow;
use App\Services\NotificationService;
use App\Support\OutletInventoryCostResolver;
use Illuminate\Support\Facades\Log;

class OutletTransferController extends Controller
{
    use WritesActivityLogTrait;

    /** Item category yang boleh di Outlet Transfer: 7 Meat-Beef PCS, 14 Main Kitchen */
    private const ALLOWED_CATEGORY_IDS = [7, 14];

    /** Sub-category tambahan: 121 Bakery & Pastry (di bawah Perishable) */
    private const ALLOWED_SUB_CATEGORY_IDS = [121];

    public function validateSerialForTransfer(Request $request)
    {
        $request->validate([
            'serial_number' => 'required|string',
            'outlet_from_id' => 'required',
            'warehouse_outlet_from_id' => 'required|integer',
        ]);

        $serialNumber = trim($request->serial_number);
        $outletFromId = $request->outlet_from_id;
        $warehouseOutletFromId = $request->warehouse_outlet_from_id;

        $serial = DB::table('inventory_item_serials as s')
            ->join('items as i', 's.item_id', '=', 'i.id')
            ->leftJoin('units as u', 's.unit_id', '=', 'u.id')
            ->leftJoin('units as ru', 'ru.id', '=', 's.repack_unit_id')
            ->where('s.serial_number', $serialNumber)
            ->select(
                's.id', 's.serial_number', 's.item_id', 's.qty_per_pack',
                's.repack_unit_id', 's.repack_qty', 's.unit_id',
                's.source_type', 's.source_qty', 's.generated_qty_unit',
                's.is_out', 's.is_received', 's.is_transferred',
                's.out_outlet_id', 's.out_warehouse_outlet_id',
                'i.name as item_name', 'i.sku', 'i.category_id', 'i.sub_category_id',
                'i.small_unit_id', 'i.medium_unit_id', 'i.large_unit_id',
                'i.small_conversion_qty', 'i.medium_conversion_qty',
                'u.name as unit_name',
                'ru.name as repack_unit_name'
            )
            ->first();

        if (!$serial) {
            return response()->json(['valid' => false, 'message' => 'Nomor seri tidak ditemukan.']);
        }

        if (! $this->isOutletTransferAllowedItemCategory(
            (int) ($serial->category_id ?? 0),
            (int) ($serial->sub_category_id ?? 0),
        )) {
            return response()->json([
                'valid' => false,
                'message' => 'Item serial ini tidak boleh di Outlet Transfer. Hanya kategori Meat - Beef PCS, Main Kitchen, atau Bakery & Pastry.',
            ]);
        }

        if (!$serial->is_out) {
            return response()->json(['valid' => false, 'message' => 'Serial belum di-dispatch (belum keluar via DO).']);
        }

        if (!$serial->is_received) {
            return response()->json(['valid' => false, 'message' => 'Serial belum diterima (belum di-GR).']);
        }

        if ($serial->is_transferred) {
            return response()->json(['valid' => false, 'message' => 'Serial sudah di-transfer sebelumnya.']);
        }

        // Cek apakah serial ada di outlet asal
        // Serial yang sudah di-received ada di out_outlet_id (outlet tujuan DO = outlet penerima)
        if ($serial->out_outlet_id != $outletFromId) {
            $outletName = DB::table('tbl_data_outlet')->where('id_outlet', $serial->out_outlet_id)->value('nama_outlet') ?? $serial->out_outlet_id;
            return response()->json(['valid' => false, 'message' => "Serial ini milik outlet {$outletName}, bukan outlet asal yang dipilih."]);
        }

        $scanQty = \App\Support\InventorySerialEffectiveQty::resolveForScan($serial);

        return response()->json([
            'valid' => true,
            'serial' => [
                'id' => $serial->id,
                'serial_number' => $serial->serial_number,
                'item_id' => $serial->item_id,
                'item_name' => $serial->item_name,
                'sku' => $serial->sku,
                'qty' => $scanQty['qty'],
                'qty_small' => $scanQty['qty_small'],
                'unit_id' => $scanQty['unit_id'],
                'unit_name' => $scanQty['unit_name'],
                'repack_unit_id' => $scanQty['repack_unit_id'],
                'repack_qty' => $scanQty['repack_qty'],
                'repack_unit_name' => $scanQty['repack_unit_name'],
                'physical_qty' => $scanQty['physical_qty'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'outlet_from_id' => 'required|integer',
            'warehouse_outlet_from_id' => 'required|integer|different:warehouse_outlet_to_id',
            'outlet_to_id' => 'required|integer',
            'warehouse_outlet_to_id' => 'required|integer|different:warehouse_outlet_from_id',
            'notes' => 'nullable|string',
            'items' => 'nullable|array',
            'items.*.item_id' => 'required|integer',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string',
            'items.*.note' => 'nullable|string',
            'serial_items' => 'nullable|array',
            'serial_items.*.serial_id' => 'required|integer',
            'serial_items.*.serial_number' => 'required|string',
            'serial_items.*.item_id' => 'required|integer',
            'serial_items.*.qty' => 'required|numeric',
            'serial_items.*.qty_small' => 'required|numeric',
            'serial_items.*.unit_id' => 'nullable|integer',
            // Optional: if provided, create approval flow immediately
            'approvers' => 'nullable|array|min:1',
            'approvers.*' => 'required|integer|exists:users,id',
        ]);

        $hasItems = !empty($validated['items']);
        $hasSerials = !empty($validated['serial_items']);
        if (!$hasItems && !$hasSerials) {
            return redirect()->back()->with('error', 'Minimal harus ada 1 item atau 1 serial.');
        }

        try {
            $this->assertOutletTransferAllowedCategories(
                array_column($validated['items'] ?? [], 'item_id'),
                array_column($validated['serial_items'] ?? [], 'item_id')
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        DB::beginTransaction();
        try {
            Log::info('Start simpan outlet transfer', $validated);
            // Generate transfer number
            $dateStr = date('Ymd', strtotime($validated['transfer_date']));
            $countToday = OutletTransfer::whereDate('transfer_date', $validated['transfer_date'])->count() + 1;
            $transferNumber = 'OT-' . $dateStr . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);
            Log::info('Generated transfer number', ['transferNumber' => $transferNumber]);

            // Validasi warehouse outlet belongs to selected outlet
            $warehouseFrom = DB::table('warehouse_outlets')->where('id', $validated['warehouse_outlet_from_id'])->first();
            if (!$warehouseFrom) {
                throw new \Exception('Warehouse outlet asal tidak ditemukan');
            }
            if ($warehouseFrom->outlet_id != $validated['outlet_from_id']) {
                throw new \Exception('Warehouse outlet asal tidak sesuai dengan outlet asal yang dipilih');
            }

            $warehouseTo = DB::table('warehouse_outlets')->where('id', $validated['warehouse_outlet_to_id'])->first();
            if (!$warehouseTo) {
                throw new \Exception('Warehouse outlet tujuan tidak ditemukan');
            }
            if ($warehouseTo->outlet_id != $validated['outlet_to_id']) {
                throw new \Exception('Warehouse outlet tujuan tidak sesuai dengan outlet tujuan yang dipilih');
            }

            // Determine transfer mode
            $transferMode = 'normal';
            if ($hasItems && $hasSerials) {
                $transferMode = 'mixed';
            } elseif ($hasSerials) {
                $transferMode = 'serial';
            }

            // Simpan header transfer dengan status draft
            $transfer = OutletTransfer::create([
                'transfer_number' => $transferNumber,
                'transfer_date' => $validated['transfer_date'],
                'warehouse_outlet_from_id' => $validated['warehouse_outlet_from_id'],
                'warehouse_outlet_to_id' => $validated['warehouse_outlet_to_id'],
                'outlet_id' => $validated['outlet_to_id'],
                'notes' => $validated['notes'] ?? null,
                'transfer_mode' => $transferMode,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
            Log::info('Header transfer saved', ['transfer' => $transfer]);

            // Simpan serial items (draft mode - tidak proses stock)
            if ($hasSerials) {
                foreach ($validated['serial_items'] as $si) {
                    $itemMaster = DB::table('items')->where('id', $si['item_id'])->first();
                    $smallConv = $itemMaster->small_conversion_qty ?: 1;
                    $mediumConv = $itemMaster->medium_conversion_qty ?: 1;
                    $qty_small = $si['qty_small'];
                    $qty_medium = $smallConv > 0 ? $qty_small / $smallConv : 0;
                    $qty_large = ($smallConv > 0 && $mediumConv > 0) ? $qty_small / ($smallConv * $mediumConv) : 0;

                    DB::table('outlet_transfer_serial_items')->insert([
                        'outlet_transfer_id' => $transfer->id,
                        'serial_id' => $si['serial_id'],
                        'serial_number' => $si['serial_number'],
                        'item_id' => $si['item_id'],
                        'unit_id' => $si['unit_id'] ?? null,
                        'qty' => $si['qty'],
                        'qty_small' => $qty_small,
                        'qty_medium' => $qty_medium,
                        'qty_large' => $qty_large,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                Log::info('Serial items saved', ['count' => count($validated['serial_items'])]);
            }

            // Simpan detail transfer tanpa memproses stock (draft mode)
            foreach ($validated['items'] ?? [] as $item) {
                Log::info('Proses item', $item);

                // Cari inventory_item_id dari outlet_food_inventory_items
                $inventoryItem = DB::table('outlet_food_inventory_items')->where('item_id', $item['item_id'])->first();
                Log::info('InventoryItem', ['inventoryItem' => $inventoryItem]);

                if (!$inventoryItem) {
                    Log::error('Inventory item not found for item_id: ' . $item['item_id']);
                    throw new \Exception('Inventory item not found for item_id: ' . $item['item_id']);
                }
                $inventory_item_id = $inventoryItem->id;

                // Ambil data konversi dari tabel items
                $itemMaster = \App\Models\Item::find($item['item_id']);
                $unit = $item['unit']; // Nama unit dari input user (misal: 'Pack', 'Gram', 'Kilogram')
                $qty_input = $item['qty'];
                $qty_small = 0;
                $qty_medium = 0;
                $qty_large = 0;

                // Ambil nama unit dari master
                $unitSmall = optional($itemMaster->smallUnit)->name;
                $unitMedium = optional($itemMaster->mediumUnit)->name;
                $unitLarge = optional($itemMaster->largeUnit)->name;
                $smallConv = $itemMaster->small_conversion_qty ?: 1;
                $mediumConv = $itemMaster->medium_conversion_qty ?: 1;

                if ($unit === $unitSmall) {
                    $qty_small = $qty_input;
                    $qty_medium = $smallConv > 0 ? $qty_small / $smallConv : 0;
                    $qty_large = ($smallConv > 0 && $mediumConv > 0) ? $qty_small / ($smallConv * $mediumConv) : 0;
                } elseif ($unit === $unitMedium) {
                    $qty_medium = $qty_input;
                    $qty_small = $qty_medium * $smallConv;
                    $qty_large = $mediumConv > 0 ? $qty_medium / $mediumConv : 0;
                } elseif ($unit === $unitLarge) {
                    $qty_large = $qty_input;
                    $qty_medium = $qty_large * $mediumConv;
                    $qty_small = $qty_medium * $smallConv;
                } else {
                    // fallback: treat as small
                    $qty_small = $qty_input;
                }
                Log::info('Konversi qty', [
                    'input_qty' => $qty_input,
                    'input_unit' => $unit,
                    'qty_small' => $qty_small,
                    'qty_medium' => $qty_medium,
                    'qty_large' => $qty_large,
                    'unitSmall' => $unitSmall,
                    'unitMedium' => $unitMedium,
                    'unitLarge' => $unitLarge,
                    'smallConv' => $smallConv,
                    'mediumConv' => $mediumConv,
                ]);

                // Simpan detail transfer (draft mode - tidak memproses stock)
                OutletTransferItem::create([
                    'outlet_transfer_id' => $transfer->id,
                    'item_id' => $item['item_id'],
                    'quantity' => $item['qty'],
                    'unit_id' => $this->resolveOutletTransferUnitId($itemMaster, $unit, $item['unit_id'] ?? null),
                    'qty_small' => $qty_small,
                    'qty_medium' => $qty_medium,
                    'qty_large' => $qty_large,
                    'note' => $item['note'] ?? null,
                ]);
                Log::info('Detail transfer saved (draft mode)', ['item_id' => $item['item_id']]);
            }

            // If approvers provided, auto-submit for approval (same as submit() flow)
            if (!empty($validated['approvers']) && is_array($validated['approvers'])) {
                // Reset approval flows (safety)
                $transfer->approvalFlows()->delete();

                foreach ($validated['approvers'] as $index => $approverId) {
                    OutletTransferApprovalFlow::create([
                        'outlet_transfer_id' => $transfer->id,
                        'approver_id' => $approverId,
                        'approval_level' => $index + 1,
                        'status' => 'PENDING',
                    ]);
                }

                $transfer->update([
                    'status' => 'submitted',
                    'approval_by' => null,
                    'approval_at' => null,
                    'approval_notes' => null,
                ]);

                $this->sendNotificationToNextApprover($transfer);

                DB::table('activity_logs')->insert([
                    'user_id' => Auth::id(),
                    'activity_type' => 'submit',
                    'module' => 'outlet_transfer',
                    'description' => 'Submit transfer outlet untuk approval: ' . $transfer->transfer_number,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'old_data' => null,
                    'new_data' => json_encode($transfer->fresh()->toArray()),
                    'created_at' => now(),
                ]);
            }

            DB::commit();
            DB::table('activity_logs')->insert([
                'user_id' => Auth::id(),
                'activity_type' => 'create',
                'module' => 'outlet_transfer',
                'description' => 'Membuat transfer outlet: ' . $transfer->transfer_number,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'old_data' => null,
                'new_data' => json_encode($transfer->toArray()),
                'created_at' => now(),
            ]);
            Log::info('Selesai proses simpan outlet transfer (draft mode)');
            $msg = (!empty($validated['approvers']) && is_array($validated['approvers']))
                ? 'Pindah Outlet berhasil disimpan dan di-submit untuk approval!'
                : 'Pindah Outlet berhasil disimpan dalam status draft!';
            return redirect()->route('outlet-transfer.index')->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saat simpan outlet transfer', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    // Submit draft untuk approval
    public function submit(Request $request, $id)
    {
        $transfer = OutletTransfer::with(['approvalFlows', 'warehouseOutletFrom', 'warehouseOutletTo'])->findOrFail($id);
        $this->assertUserCanViewOutletTransfer(auth()->user(), $transfer);

        if ($transfer->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Transfer hanya bisa di-submit dari status draft'
            ], 422);
        }

        $validated = $request->validate([
            'approvers' => 'required|array|min:1',
            'approvers.*' => 'required|integer|exists:users,id',
        ]);

        try {
            DB::beginTransaction();

            $oldData = $transfer->toArray();

            // Reset approval flows (in case of resubmit)
            $transfer->approvalFlows()->delete();

            // Create approval flows (sequential)
            foreach ($validated['approvers'] as $index => $approverId) {
                OutletTransferApprovalFlow::create([
                    'outlet_transfer_id' => $transfer->id,
                    'approver_id' => $approverId,
                    'approval_level' => $index + 1, // Level 1 = terendah, level terakhir = tertinggi
                    'status' => 'PENDING',
                ]);
            }

            // Update status
            $transfer->update([
                'status' => 'submitted',
                'approval_by' => null,
                'approval_at' => null,
                'approval_notes' => null,
            ]);

            // Send notification to first approver
            $this->sendNotificationToNextApprover($transfer);

            DB::table('activity_logs')->insert([
                'user_id' => Auth::id(),
                'activity_type' => 'submit',
                'module' => 'outlet_transfer',
                'description' => 'Submit transfer outlet untuk approval: ' . $transfer->transfer_number,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'old_data' => json_encode($oldData),
                'new_data' => json_encode($transfer->fresh()->toArray()),
                'created_at' => now(),
            ]);

            DB::commit();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saat submit outlet transfer', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal submit transfer: ' . $e->getMessage(),
            ], 500);
        }
    }

    // Approve transfer
    public function approve(Request $request, $id)
    {
        $user = Auth::user();
        $transfer = OutletTransfer::with(['approvalFlows', 'items', 'warehouseOutletFrom', 'warehouseOutletTo'])->findOrFail($id);
        $this->assertUserCanViewOutletTransfer($user, $transfer);

        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'comments' => 'nullable|string',
        ]);

        if ($validated['action'] === 'reject') {
            $request->validate([
                'comments' => 'required|string',
            ]);
        }

        // Cek hak akses berdasarkan warehouse outlet tujuan
        $isSuperadmin = $user->id_role === '5af56935b011a' && $user->status === 'A';
        $canApproveLegacy = $this->canUserApproveByWarehouse($user, $transfer->warehouse_outlet_to_id);
        
        if ($transfer->status !== 'submitted') {
            abort(400, 'Tidak bisa approve transfer ini');
        }

        DB::beginTransaction();
        try {
            $oldData = $transfer->toArray();

            // New sequential approval flow
            if ($transfer->approvalFlows && $transfer->approvalFlows->count() > 0) {
                // Only the next approver (lowest pending level) can approve/reject
                $nextFlow = $transfer->approvalFlows()
                    ->where('status', 'PENDING')
                    ->orderBy('approval_level')
                    ->first();

                if (!$nextFlow) {
                    throw new \Exception('Tidak ada approval yang pending.');
                }

                if (!$isSuperadmin && $nextFlow->approver_id != $user->id) {
                    abort(403, 'Unauthorized - Anda bukan approver berikutnya untuk transfer ini');
                }

                if ($validated['action'] === 'approve') {
                    $nextFlow->approve($validated['comments'] ?? null);

                    $hasPending = $transfer->approvalFlows()
                        ->where('status', 'PENDING')
                        ->count() > 0;

                    if (!$hasPending) {
                        // Final approval: execute stock transfer
                        $transfer->update([
                            'status' => 'approved',
                            'approval_by' => $user->id,
                            'approval_at' => now(),
                            'approval_notes' => $validated['comments'] ?? null,
                        ]);

                        $this->processStockTransfer($transfer->fresh()->load('items'));
                    } else {
                        // Notify next approver
                        $this->sendNotificationToNextApprover($transfer);
                    }
                } else {
                    // Reject: stop the chain
                    $nextFlow->reject($validated['comments'] ?? null);
                    $transfer->update([
                        'status' => 'rejected',
                        'approval_by' => $user->id,
                        'approval_at' => now(),
                        'approval_notes' => $validated['comments'] ?? null,
                    ]);
                }
            } else {
                // Legacy (no approval flows): keep old behavior for backward compatibility
                if (!($isSuperadmin || $canApproveLegacy)) {
                    abort(403, 'Unauthorized - Anda tidak memiliki hak untuk approve transfer untuk warehouse outlet ini');
                }

                if ($validated['action'] === 'reject') {
                    $transfer->update([
                        'status' => 'rejected',
                        'approval_by' => $user->id,
                        'approval_at' => now(),
                        'approval_notes' => $validated['comments'] ?? null,
                    ]);
                } else {
                    $transfer->update([
                        'status' => 'approved',
                        'approval_by' => $user->id,
                        'approval_at' => now(),
                        'approval_notes' => $validated['comments'] ?? ($request->notes ?? null),
                    ]);
                    $this->processStockTransfer($transfer->fresh()->load('items'));
                }
            }

            DB::table('activity_logs')->insert([
                'user_id' => $user->id,
                'activity_type' => 'approve',
                'module' => 'outlet_transfer',
                'description' => 'Approve transfer outlet: ' . $transfer->transfer_number,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'old_data' => json_encode($oldData),
                'new_data' => json_encode($transfer->fresh()->toArray()),
                'created_at' => now(),
            ]);

            DB::commit();
            $message = $validated['action'] === 'approve'
                ? 'Transfer outlet berhasil diproses approval.'
                : 'Transfer outlet telah di-reject.';
            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saat approve transfer outlet', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Gagal approve transfer: ' . $e->getMessage());
        }
    }

    // Method untuk mengecek apakah user bisa approve berdasarkan warehouse outlet
    private function canUserApproveByWarehouse($user, $warehouseOutletId)
    {
        // Ambil warehouse outlet
        $warehouseOutlet = DB::table('warehouse_outlets')->where('id', $warehouseOutletId)->first();
        if (!$warehouseOutlet) {
            return false;
        }

        $warehouseName = $warehouseOutlet->name;
        $userJabatan = $user->id_jabatan;
        $userStatus = $user->status;

        // Cek berdasarkan nama warehouse outlet (sama dengan RO Khusus)
        switch ($warehouseName) {
            case 'Kitchen':
                return in_array($userJabatan, [163, 174, 180, 345, 346, 347, 348, 349]) && $userStatus === 'A';
            case 'Bar':
                return in_array($userJabatan, [175, 182, 323]) && $userStatus === 'A';
            case 'Service':
                return in_array($userJabatan, [176, 322, 164, 321]) && $userStatus === 'A';
            default:
                return false;
        }
    }

    // Method untuk mengirim notifikasi berdasarkan warehouse outlet
    private function sendNotificationByWarehouse($warehouseOutletId, $transferId, $transferNumber)
    {
        // Ambil warehouse outlet
        $warehouseOutlet = DB::table('warehouse_outlets')->where('id', $warehouseOutletId)->first();
        if (!$warehouseOutlet) {
            return;
        }

        $warehouseName = $warehouseOutlet->name;
        $jabatanIds = [];

        // Tentukan jabatan berdasarkan nama warehouse outlet (sama dengan RO Khusus)
        switch ($warehouseName) {
            case 'Kitchen':
                $jabatanIds = [163, 174, 180, 345, 346, 347, 348, 349];
                break;
            case 'Bar':
                $jabatanIds = [175, 182, 323];
                break;
            case 'Service':
                $jabatanIds = [176, 322, 164, 321];
                break;
            default:
                return; // Tidak ada notifikasi untuk warehouse outlet lain
        }

        // Ambil user yang memiliki jabatan tersebut dan status aktif
        $users = DB::table('users')
            ->whereIn('id_jabatan', $jabatanIds)
            ->where('status', 'A')
            ->pluck('id')
            ->toArray();

        if (empty($users)) {
            return;
        }

        // Kirim notifikasi
        $data = [];
        foreach ($users as $userId) {
            $data[] = [
                'user_id' => $userId,
                'type' => 'outlet_transfer_approval',
                'title' => 'Approval Outlet Transfer',
                'message' => "Outlet Transfer {$transferNumber} ke warehouse {$warehouseName} menunggu approval Anda.",
                'url' => route('outlet-transfer.show', $transferId),
                'is_read' => 0,
            ];
        }
        NotificationService::createMany($data);
    }

    // Send notification to next approver in approval flow
    private function sendNotificationToNextApprover(OutletTransfer $transfer)
    {
        $nextFlow = $transfer->approvalFlows()
            ->where('status', 'PENDING')
            ->orderBy('approval_level')
            ->first();

        if (!$nextFlow) return;

        NotificationService::insert([
            'user_id' => $nextFlow->approver_id,
            'type' => 'outlet_transfer_approval',
            'message' => 'Outlet Transfer ' . $transfer->transfer_number . ' membutuhkan approval Anda.',
            'url' => route('outlet-transfer.show', $transfer->id),
            'is_read' => 0,
        ]);
    }

    // Method untuk memproses stock transfer setelah approval
    private function processStockTransfer($transfer)
    {
        $warehouseFrom = DB::table('warehouse_outlets')->where('id', $transfer->warehouse_outlet_from_id)->first();
        $warehouseTo = DB::table('warehouse_outlets')->where('id', $transfer->warehouse_outlet_to_id)->first();

        // Process serial items if any
        $serialItems = DB::table('outlet_transfer_serial_items')
            ->where('outlet_transfer_id', $transfer->id)
            ->get();

        if ($serialItems->count() > 0) {
            $this->processSerialStockTransfer($transfer, $serialItems, $warehouseFrom, $warehouseTo);
        }

        foreach ($transfer->items as $item) {
            $inventoryItem = DB::table('outlet_food_inventory_items')->where('item_id', $item->item_id)->first();
            if (!$inventoryItem) continue;
            
            $inventory_item_id = $inventoryItem->id;
            $qty_small = $item->qty_small ?? 0;
            $qty_medium = $item->qty_medium ?? 0;
            $qty_large = $item->qty_large ?? 0;

                // Update stok di warehouse outlet asal (kurangi)
                $stockFrom = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseFrom->outlet_id)
                ->where('warehouse_outlet_id', $transfer->warehouse_outlet_from_id)
                    ->first();

                if (!$stockFrom) {
                    throw new \Exception('Stok tidak ditemukan di warehouse outlet asal');
                }

                [$costSmall, $costMedium, $costLarge] = OutletInventoryCostResolver::transferInboundCostRates(
                    $stockFrom,
                    (int) $warehouseFrom->outlet_id,
                    (int) $transfer->warehouse_outlet_from_id,
                    $inventory_item_id
                );

                $qtyFromAfter = $stockFrom->qty_small - $qty_small;
                $fromMac = OutletInventoryCostResolver::resolveMacFromStockRow($stockFrom);
                DB::table('outlet_food_inventory_stocks')
                    ->where('id', $stockFrom->id)
                    ->update([
                        'qty_small' => $qtyFromAfter,
                        'qty_medium' => $stockFrom->qty_medium - $qty_medium,
                        'qty_large' => $stockFrom->qty_large - $qty_large,
                        'value' => OutletInventoryCostResolver::stockTotalValue($qtyFromAfter, $fromMac),
                        'updated_at' => now(),
                    ]);

                // Update stok di warehouse outlet tujuan (tambah)
                $stockTo = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseTo->outlet_id)
                ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                    ->first();

                if (!$stockTo) {
                    // Buat stok baru jika belum ada
                    DB::table('outlet_food_inventory_stocks')->insert([
                        'inventory_item_id' => $inventory_item_id,
                        'id_outlet' => $warehouseTo->outlet_id,
                    'warehouse_outlet_id' => $transfer->warehouse_outlet_to_id,
                        'qty_small' => $qty_small,
                        'qty_medium' => $qty_medium,
                        'qty_large' => $qty_large,
                        'value' => $qty_small * $costSmall,
                        'last_cost_small' => $costSmall,
                        'last_cost_medium' => $costMedium,
                        'last_cost_large' => $costLarge,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $stockTo = (object) [
                        'qty_small' => 0,
                        'qty_medium' => 0,
                        'qty_large' => 0,
                        'last_cost_small' => $costSmall,
                        'last_cost_medium' => $costMedium,
                        'last_cost_large' => $costLarge,
                    ];
                } else {
                    // Update stok yang sudah ada
                    DB::table('outlet_food_inventory_stocks')
                        ->where('id', $stockTo->id)
                        ->update([
                            'qty_small' => $stockTo->qty_small + $qty_small,
                            'qty_medium' => $stockTo->qty_medium + $qty_medium,
                            'qty_large' => $stockTo->qty_large + $qty_large,
                            'updated_at' => now(),
                        ]);
                }

                // Hitung MAC (Moving Average Cost) untuk warehouse outlet tujuan
                $qty_lama = (float) $stockTo->qty_small;
                $mac_lama = OutletInventoryCostResolver::resolveMacFromStockRow($stockTo);
                $qty_baru = $qty_small;
                $total_qty = $qty_lama + $qty_baru;
                $mac = OutletInventoryCostResolver::weightedAverageMacPerSmall($qty_lama, $mac_lama, $qty_baru, $costSmall);

            // Ambil data konversi dari tabel items
            $itemMaster = DB::table('items')->where('id', $item->item_id)->first();
            $smallConv = $itemMaster->small_conversion_qty ?: 1;
            $mediumConv = $itemMaster->medium_conversion_qty ?: 1;

                // Update MAC di stok warehouse outlet tujuan
                DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseTo->outlet_id)
                ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                    ->update([
                        'last_cost_small' => $mac,
                        'last_cost_medium' => $mac * $smallConv,
                        'last_cost_large' => $mac * $smallConv * $mediumConv,
                        'value' => OutletInventoryCostResolver::stockTotalValue($total_qty, $mac),
                    ]);

                // Insert kartu stok OUT di warehouse outlet asal
                DB::table('outlet_food_inventory_cards')->insert([
                    'inventory_item_id' => $inventory_item_id,
                    'id_outlet' => $warehouseFrom->outlet_id,
                'warehouse_outlet_id' => $transfer->warehouse_outlet_from_id,
                'date' => $transfer->transfer_date,
                    'reference_type' => 'outlet_transfer',
                    'reference_id' => $transfer->id,
                    'out_qty_small' => $qty_small,
                    'out_qty_medium' => $qty_medium,
                    'out_qty_large' => $qty_large,
                    'cost_per_small' => $costSmall,
                    'cost_per_medium' => $costMedium,
                    'cost_per_large' => $costLarge,
                    'value_out' => $qty_small * $costSmall,
                    'saldo_qty_small' => $stockFrom->qty_small - $qty_small,
                    'saldo_qty_medium' => $stockFrom->qty_medium - $qty_medium,
                    'saldo_qty_large' => $stockFrom->qty_large - $qty_large,
                    'saldo_value' => OutletInventoryCostResolver::stockTotalValue($stockFrom->qty_small - $qty_small, $fromMac),
                    'description' => 'Stock Out - Outlet Transfer',
                    'created_at' => now(),
                ]);

                // Insert kartu stok IN di warehouse outlet tujuan
                DB::table('outlet_food_inventory_cards')->insert([
                    'inventory_item_id' => $inventory_item_id,
                    'id_outlet' => $warehouseTo->outlet_id,
                'warehouse_outlet_id' => $transfer->warehouse_outlet_to_id,
                'date' => $transfer->transfer_date,
                    'reference_type' => 'outlet_transfer',
                    'reference_id' => $transfer->id,
                    'in_qty_small' => $qty_small,
                    'in_qty_medium' => $qty_medium,
                    'in_qty_large' => $qty_large,
                    'cost_per_small' => $costSmall,
                    'cost_per_medium' => $costMedium,
                    'cost_per_large' => $costLarge,
                    'value_in' => $qty_small * $costSmall,
                    'saldo_qty_small' => $stockTo->qty_small + $qty_small,
                    'saldo_qty_medium' => $stockTo->qty_medium + $qty_medium,
                    'saldo_qty_large' => $stockTo->qty_large + $qty_large,
                    'saldo_value' => ($stockTo->qty_small + $qty_small) * $mac,
                    'description' => 'Stock In - Outlet Transfer',
                    'created_at' => now(),
                ]);

                app(\App\Services\StockCutVarianceService::class)->closeAfterOutletTransferIn(
                    (int) $inventory_item_id,
                    (int) $warehouseTo->outlet_id,
                    (int) $transfer->warehouse_outlet_to_id,
                    (int) $transfer->id
                );

                // Insert cost history untuk warehouse outlet tujuan
                $lastCostHistory = DB::table('outlet_food_inventory_cost_histories')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseTo->outlet_id)
                ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                    ->orderByDesc('date')
                    ->orderByDesc('created_at')
                    ->first();
                $old_cost = $lastCostHistory ? $lastCostHistory->new_cost : 0;

                DB::table('outlet_food_inventory_cost_histories')->insert([
                    'inventory_item_id' => $inventory_item_id,
                    'id_outlet' => $warehouseTo->outlet_id,
                'warehouse_outlet_id' => $transfer->warehouse_outlet_to_id,
                'date' => $transfer->transfer_date,
                    'old_cost' => $old_cost,
                    'new_cost' => $costSmall,
                    'mac' => $mac,
                    'type' => 'outlet_transfer',
                    'reference_type' => 'outlet_transfer',
                    'reference_id' => $transfer->id,
                    'created_at' => now(),
                ]);
        }
    }

    private function processSerialStockTransfer($transfer, $serialItems, $warehouseFrom, $warehouseTo)
    {
        foreach ($serialItems as $si) {
            $inventoryItem = DB::table('outlet_food_inventory_items')->where('item_id', $si->item_id)->first();
            if (!$inventoryItem) continue;

            $inventory_item_id = $inventoryItem->id;
            $qty_small = $si->qty_small;
            $qty_medium = $si->qty_medium;
            $qty_large = $si->qty_large;

            // Get cost from source warehouse
            $stockFrom = DB::table('outlet_food_inventory_stocks')
                ->where('inventory_item_id', $inventory_item_id)
                ->where('id_outlet', $warehouseFrom->outlet_id)
                ->where('warehouse_outlet_id', $transfer->warehouse_outlet_from_id)
                ->first();

            if (!$stockFrom) {
                throw new \Exception('Stok serial tidak ditemukan di warehouse outlet asal untuk item_id: ' . $si->item_id);
            }

            [$costSmall, $costMedium, $costLarge] = OutletInventoryCostResolver::transferInboundCostRates(
                $stockFrom,
                (int) $warehouseFrom->outlet_id,
                (int) $transfer->warehouse_outlet_from_id,
                $inventory_item_id
            );

            // Update cost_small on serial item
            DB::table('outlet_transfer_serial_items')->where('id', $si->id)->update(['cost_small' => $costSmall]);

            // Deduct stock from source
            $qtyFromAfter = $stockFrom->qty_small - $qty_small;
            $fromMac = OutletInventoryCostResolver::resolveMacFromStockRow($stockFrom);
            DB::table('outlet_food_inventory_stocks')
                ->where('id', $stockFrom->id)
                ->update([
                    'qty_small' => $qtyFromAfter,
                    'qty_medium' => $stockFrom->qty_medium - $qty_medium,
                    'qty_large' => $stockFrom->qty_large - $qty_large,
                    'value' => OutletInventoryCostResolver::stockTotalValue($qtyFromAfter, $fromMac),
                    'updated_at' => now(),
                ]);

            // Add stock to destination
            $stockTo = DB::table('outlet_food_inventory_stocks')
                ->where('inventory_item_id', $inventory_item_id)
                ->where('id_outlet', $warehouseTo->outlet_id)
                ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                ->first();

            if (!$stockTo) {
                DB::table('outlet_food_inventory_stocks')->insert([
                    'inventory_item_id' => $inventory_item_id,
                    'id_outlet' => $warehouseTo->outlet_id,
                    'warehouse_outlet_id' => $transfer->warehouse_outlet_to_id,
                    'qty_small' => $qty_small,
                    'qty_medium' => $qty_medium,
                    'qty_large' => $qty_large,
                    'value' => $qty_small * $costSmall,
                    'last_cost_small' => $costSmall,
                    'last_cost_medium' => $costMedium,
                    'last_cost_large' => $costLarge,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $stockTo = (object) [
                    'qty_small' => 0, 'qty_medium' => 0, 'qty_large' => 0,
                    'last_cost_small' => $costSmall, 'last_cost_medium' => $costMedium, 'last_cost_large' => $costLarge,
                ];
            } else {
                DB::table('outlet_food_inventory_stocks')
                    ->where('id', $stockTo->id)
                    ->update([
                        'qty_small' => $stockTo->qty_small + $qty_small,
                        'qty_medium' => $stockTo->qty_medium + $qty_medium,
                        'qty_large' => $stockTo->qty_large + $qty_large,
                        'updated_at' => now(),
                    ]);
            }

            // MAC calculation
            $qty_lama = (float) $stockTo->qty_small;
            $mac_lama = OutletInventoryCostResolver::resolveMacFromStockRow($stockTo);
            $total_qty = $qty_lama + $qty_small;
            $mac = OutletInventoryCostResolver::weightedAverageMacPerSmall($qty_lama, $mac_lama, $qty_small, $costSmall);

            $itemMaster = DB::table('items')->where('id', $si->item_id)->first();
            $smallConv = $itemMaster->small_conversion_qty ?: 1;
            $mediumConv = $itemMaster->medium_conversion_qty ?: 1;

            DB::table('outlet_food_inventory_stocks')
                ->where('inventory_item_id', $inventory_item_id)
                ->where('id_outlet', $warehouseTo->outlet_id)
                ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                ->update([
                    'last_cost_small' => $mac,
                    'last_cost_medium' => $mac * $smallConv,
                    'last_cost_large' => $mac * $smallConv * $mediumConv,
                    'value' => OutletInventoryCostResolver::stockTotalValue($total_qty, $mac),
                ]);

            // Inventory card OUT (source)
            DB::table('outlet_food_inventory_cards')->insert([
                'inventory_item_id' => $inventory_item_id,
                'id_outlet' => $warehouseFrom->outlet_id,
                'warehouse_outlet_id' => $transfer->warehouse_outlet_from_id,
                'date' => $transfer->transfer_date,
                'reference_type' => 'outlet_transfer',
                'reference_id' => $transfer->id,
                'out_qty_small' => $qty_small,
                'out_qty_medium' => $qty_medium,
                'out_qty_large' => $qty_large,
                'cost_per_small' => $costSmall,
                'cost_per_medium' => $costMedium,
                'cost_per_large' => $costLarge,
                'value_out' => $qty_small * $costSmall,
                'saldo_qty_small' => $stockFrom->qty_small - $qty_small,
                'saldo_qty_medium' => $stockFrom->qty_medium - $qty_medium,
                'saldo_qty_large' => $stockFrom->qty_large - $qty_large,
                'saldo_value' => OutletInventoryCostResolver::stockTotalValue($stockFrom->qty_small - $qty_small, $fromMac),
                'description' => 'Stock Out - Outlet Transfer (Serial: ' . $si->serial_number . ')',
                'created_at' => now(),
            ]);

            // Inventory card IN (destination)
            DB::table('outlet_food_inventory_cards')->insert([
                'inventory_item_id' => $inventory_item_id,
                'id_outlet' => $warehouseTo->outlet_id,
                'warehouse_outlet_id' => $transfer->warehouse_outlet_to_id,
                'date' => $transfer->transfer_date,
                'reference_type' => 'outlet_transfer',
                'reference_id' => $transfer->id,
                'in_qty_small' => $qty_small,
                'in_qty_medium' => $qty_medium,
                'in_qty_large' => $qty_large,
                'cost_per_small' => $costSmall,
                'cost_per_medium' => $costMedium,
                'cost_per_large' => $costLarge,
                'value_in' => $qty_small * $costSmall,
                'saldo_qty_small' => $stockTo->qty_small + $qty_small,
                'saldo_qty_medium' => $stockTo->qty_medium + $qty_medium,
                'saldo_qty_large' => $stockTo->qty_large + $qty_large,
                'saldo_value' => ($stockTo->qty_small + $qty_small) * $mac,
                'description' => 'Stock In - Outlet Transfer (Serial: ' . $si->serial_number . ')',
                'created_at' => now(),
            ]);

            app(\App\Services\StockCutVarianceService::class)->closeAfterOutletTransferIn(
                (int) $inventory_item_id,
                (int) $warehouseTo->outlet_id,
                (int) $transfer->warehouse_outlet_to_id,
                (int) $transfer->id
            );

            // Cost history
            $lastCostHistory = DB::table('outlet_food_inventory_cost_histories')
                ->where('inventory_item_id', $inventory_item_id)
                ->where('id_outlet', $warehouseTo->outlet_id)
                ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                ->orderByDesc('date')
                ->orderByDesc('created_at')
                ->first();
            $old_cost = $lastCostHistory ? $lastCostHistory->new_cost : 0;

            DB::table('outlet_food_inventory_cost_histories')->insert([
                'inventory_item_id' => $inventory_item_id,
                'id_outlet' => $warehouseTo->outlet_id,
                'warehouse_outlet_id' => $transfer->warehouse_outlet_to_id,
                'date' => $transfer->transfer_date,
                'old_cost' => $old_cost,
                'new_cost' => $costSmall,
                'mac' => $mac,
                'type' => 'outlet_transfer',
                'reference_type' => 'outlet_transfer',
                'reference_id' => $transfer->id,
                'created_at' => now(),
            ]);

            // Update serial tracking
            DB::table('inventory_item_serials')
                ->where('id', $si->serial_id)
                ->update([
                    'is_transferred' => 1,
                    'transferred_at' => now(),
                    'transfer_id' => $transfer->id,
                    'transfer_from_outlet_id' => $warehouseFrom->outlet_id,
                    'transfer_to_outlet_id' => $warehouseTo->outlet_id,
                    'transfer_to_warehouse_outlet_id' => $transfer->warehouse_outlet_to_id,
                ]);

            // Serial movement logs
            DB::table('inventory_serial_movements')->insert([
                'serial_id' => $si->serial_id,
                'serial_number' => $si->serial_number,
                'movement_type' => 'transfer_out',
                'outlet_transfer_id' => $transfer->id,
                'outlet_id' => $warehouseFrom->outlet_id,
                'warehouse_outlet_id' => $transfer->warehouse_outlet_from_id,
                'item_id' => $si->item_id,
                'qty' => $si->qty,
                'unit_id' => $si->unit_id,
                'moved_by' => Auth::id(),
                'moved_at' => now(),
                'notes' => 'Transfer Out - ' . $transfer->transfer_number,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('inventory_serial_movements')->insert([
                'serial_id' => $si->serial_id,
                'serial_number' => $si->serial_number,
                'movement_type' => 'transfer_in',
                'outlet_transfer_id' => $transfer->id,
                'outlet_id' => $warehouseTo->outlet_id,
                'warehouse_outlet_id' => $transfer->warehouse_outlet_to_id,
                'item_id' => $si->item_id,
                'qty' => $si->qty,
                'unit_id' => $si->unit_id,
                'moved_by' => Auth::id(),
                'moved_at' => now(),
                'notes' => 'Transfer In - ' . $transfer->transfer_number,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        
        // Check delete permission: only superadmin or warehouse division can delete
        $canDelete = ($user->id_role === '5af56935b011a') || ($user->division_id == 11);
        
        $query = OutletTransfer::with([
            'warehouseOutletFrom',
            'warehouseOutletTo',
            'creator',
            'outlet',
            'approver',
            'approvalFlows.approver',
            'approvalFlows.approver.jabatan',
        ]);

        // Visibility: users.id_outlet = 1 (HO/pusat) → semua transfer.
        // Selain itu → hanya transfer yang melibatkan outlet user (gudang asal ATAU gudang tujuan).
        // outlet_transfers.outlet_id = outlet tujuan saja; filter harus lewat warehouse outlet.
        if (! $this->userCanViewAllOutletTransfers($user)) {
            $userOutletId = (int) ($user->id_outlet ?? 0);
            if ($userOutletId > 0) {
                $query->where(function ($q) use ($userOutletId) {
                    $q->whereHas('warehouseOutletFrom', function ($q2) use ($userOutletId) {
                        $q2->where('outlet_id', $userOutletId);
                    })->orWhereHas('warehouseOutletTo', function ($q2) use ($userOutletId) {
                        $q2->where('outlet_id', $userOutletId);
                    });
                });
            }
        }

        if ($request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('transfer_number', 'like', "%$search%")
                  ->orWhereHas('warehouseOutletFrom', function($q2) use ($search) {
                      $q2->where('name', 'like', "%$search%");
                  })
                  ->orWhereHas('warehouseOutletTo', function($q2) use ($search) {
                      $q2->where('name', 'like', "%$search%");
                  })
                  ->orWhere('notes', 'like', "%$search%")
                  ->orWhereHas('creator', function($q2) use ($search) {
                      $q2->where('nama_lengkap', 'like', "%$search%");
                  });
            });
        }
        if ($request->from) {
            $query->whereDate('transfer_date', '>=', $request->from);
        }
        if ($request->to) {
            $query->whereDate('transfer_date', '<=', $request->to);
        }
        $transfers = $query->orderByDesc('created_at')->paginate(10)->withQueryString();
        
        // Ambil data outlet untuk mapping
        $outlets = \App\Models\Outlet::where('status', 'A')
            ->select('id_outlet', 'nama_outlet')
            ->get()
            ->keyBy('id_outlet');

        // User list for selecting approvers (no outlet filter)
        $users = DB::table('users')
            ->leftJoin('tbl_data_jabatan', 'users.id_jabatan', '=', 'tbl_data_jabatan.id_jabatan')
            ->where('users.status', 'A')
            ->select('users.id', 'users.nama_lengkap', 'tbl_data_jabatan.nama_jabatan')
            ->orderBy('users.nama_lengkap')
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'nama_lengkap' => $u->nama_lengkap,
                    'jabatan' => $u->nama_jabatan ? ['nama_jabatan' => $u->nama_jabatan] : null,
                ];
            });
        
        return inertia('OutletTransfer/Index', [
            'transfers' => $transfers,
            'filters' => $request->only(['search', 'from', 'to']),
            'outlets' => $outlets,
            'user' => $user,
            'users' => $users,
            'canDelete' => $canDelete,
        ]);
    }

    public function create()
    {
        $user = auth()->user();
        
        // Ambil data outlet asal berdasarkan id_outlet user
        if ($user->id_outlet == 1) {
            // Admin bisa pilih semua outlet untuk outlet asal
            $outlets_from = \App\Models\Outlet::where('status', 'A')
                ->select('id_outlet', 'nama_outlet')
                ->orderBy('nama_outlet')
                ->get();
        } else {
            // User biasa hanya bisa pilih outletnya sendiri untuk outlet asal
            $outlets_from = \App\Models\Outlet::where('id_outlet', $user->id_outlet)
                ->where('status', 'A')
                ->select('id_outlet', 'nama_outlet')
                ->get();
        }
        
        // Ambil data outlet tujuan - semua outlet tanpa filter
        $outlets_to = \App\Models\Outlet::where('status', 'A')
            ->select('id_outlet', 'nama_outlet')
            ->orderBy('nama_outlet')
            ->get();
        
        // Ambil warehouse outlets berdasarkan outlet user untuk outlet asal
        if ($user->id_outlet == 1) {
            $warehouse_outlets_from = DB::table('warehouse_outlets')
                ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
                ->where('warehouse_outlets.status', 'active')
                ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
                ->orderBy('tbl_data_outlet.nama_outlet')
                ->orderBy('warehouse_outlets.name')
                ->get();
        } else {
            $warehouse_outlets_from = DB::table('warehouse_outlets')
                ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
                ->where('warehouse_outlets.outlet_id', $user->id_outlet)
                ->where('warehouse_outlets.status', 'active')
                ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
                ->orderBy('warehouse_outlets.name')
                ->get();
        }
        
        // Ambil warehouse outlets untuk outlet tujuan - semua warehouse tanpa filter
        $warehouse_outlets_to = DB::table('warehouse_outlets')
            ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
            ->where('warehouse_outlets.status', 'active')
            ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
            ->orderBy('tbl_data_outlet.nama_outlet')
            ->orderBy('warehouse_outlets.name')
            ->get();

        return inertia('OutletTransfer/Form', [
            'outlets_from' => $outlets_from,
            'outlets_to' => $outlets_to,
            'warehouse_outlets_from' => $warehouse_outlets_from,
            'warehouse_outlets_to' => $warehouse_outlets_to,
            'user_outlet_id' => $user->id_outlet,
        ]);
    }

    /**
     * Get approvers for search (API for create form)
     */
    public function getApprovers(Request $request)
    {
        $search = $request->get('search', '');

        $usersQuery = DB::table('users')
            ->leftJoin('tbl_data_jabatan', 'users.id_jabatan', '=', 'tbl_data_jabatan.id_jabatan')
            ->where('users.status', 'A');

        if ($search) {
            $usersQuery->where(function ($query) use ($search) {
                $query->where('users.nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%")
                    ->orWhere('tbl_data_jabatan.nama_jabatan', 'like', "%{$search}%");
            });
        }

        $users = $usersQuery->select(
                'users.id',
                'users.nama_lengkap as name',
                'users.email',
                'tbl_data_jabatan.nama_jabatan as jabatan'
            )
            ->orderBy('users.nama_lengkap')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'users' => $users,
        ]);
    }

    public function show($id)
    {
        $transfer = OutletTransfer::with([
            'items.item',
            'items.unit',
            'warehouseOutletFrom',
            'warehouseOutletTo',
            'creator',
            'outlet',
            'approver',
            'approvalFlows.approver',
            'approvalFlows.approver.jabatan',
        ])->findOrFail($id);

        $user = auth()->user();
        $this->assertUserCanViewOutletTransfer($user, $transfer);

        // Ambil data outlet untuk mapping
        $outlets = \App\Models\Outlet::where('status', 'A')
            ->select('id_outlet', 'nama_outlet')
            ->get()
            ->keyBy('id_outlet');

        $isSuperadmin = $user && $user->id_role === '5af56935b011a' && $user->status === 'A';

        // Determine pending flow + canApprove (new flow), fallback to legacy rules if no flows
        $pendingFlow = null;
        $canApprove = false;
        if ($transfer->approvalFlows && $transfer->approvalFlows->count() > 0) {
            $pendingFlow = $transfer->approvalFlows()
                ->where('status', 'PENDING')
                ->orderBy('approval_level')
                ->first();
            if ($pendingFlow && $pendingFlow->approver_id == $user->id) {
                $canApprove = true;
            }
        } else {
            $canApprove = $this->canUserApproveByWarehouse($user, $transfer->warehouse_outlet_to_id);
        }
        if ($isSuperadmin) {
            $canApprove = true;
        }

        // User list for selecting approvers (no outlet filter)
        $users = DB::table('users')
            ->leftJoin('tbl_data_jabatan', 'users.id_jabatan', '=', 'tbl_data_jabatan.id_jabatan')
            ->where('users.status', 'A')
            ->select('users.id', 'users.nama_lengkap', 'tbl_data_jabatan.nama_jabatan')
            ->orderBy('users.nama_lengkap')
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'nama_lengkap' => $u->nama_lengkap,
                    'jabatan' => $u->nama_jabatan ? ['nama_jabatan' => $u->nama_jabatan] : null,
                ];
            });
        
        // Load serial items with item & unit names
        $serialItems = DB::table('outlet_transfer_serial_items as si')
            ->join('items as i', 'si.item_id', '=', 'i.id')
            ->leftJoin('units as u', 'si.unit_id', '=', 'u.id')
            ->where('si.outlet_transfer_id', $id)
            ->select('si.*', 'i.name as item_name', 'i.sku as item_sku', 'u.name as unit_name')
            ->get();

        return inertia('OutletTransfer/Show', [
            'transfer' => $transfer,
            'outlets' => $outlets,
            'user' => $user,
            'canApprove' => $canApprove,
            'pendingFlow' => $pendingFlow,
            'users' => $users,
            'serialItems' => $serialItems,
        ]);
    }

    public function printPdf($id)
    {
        $user = auth()->user();

        $transfer = OutletTransfer::with([
            'items.item',
            'warehouseOutletFrom.outlet',
            'warehouseOutletTo.outlet',
            'creator',
            'approver',
            'approvalFlows.approver',
        ])->findOrFail($id);

        $this->assertUserCanViewOutletTransfer($user, $transfer);

        $fromOutletId = (int) ($transfer->warehouseOutletFrom->outlet_id ?? 0);
        $toOutletId = (int) ($transfer->warehouseOutletTo->outlet_id ?? 0);

        $items = [];
        $totalValueOut = 0;

        foreach ($transfer->items as $transferItem) {
            $inventoryItem = DB::table('outlet_food_inventory_items')
                ->where('item_id', $transferItem->item_id)
                ->first();

            $macOut = null;
            $macIn = null;
            $valueOut = 0;

            if ($inventoryItem) {
                $outCard = DB::table('outlet_food_inventory_cards')
                    ->where('reference_type', 'outlet_transfer')
                    ->where('reference_id', $transfer->id)
                    ->where('inventory_item_id', $inventoryItem->id)
                    ->where('id_outlet', $fromOutletId)
                    ->where('warehouse_outlet_id', $transfer->warehouse_outlet_from_id)
                    ->orderByDesc('id')
                    ->first();

                if ($outCard) {
                    $macOut = (float) ($outCard->cost_per_small ?? 0);
                    $valueOut = (float) ($outCard->value_out ?? 0);
                }

                $costHistory = DB::table('outlet_food_inventory_cost_histories')
                    ->where('reference_type', 'outlet_transfer')
                    ->where('reference_id', $transfer->id)
                    ->where('inventory_item_id', $inventoryItem->id)
                    ->where('id_outlet', $toOutletId)
                    ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                    ->orderByDesc('id')
                    ->first();

                if ($costHistory) {
                    $macIn = (float) ($costHistory->mac ?? 0);
                }
            }

            $totalValueOut += $valueOut;

            $items[] = [
                'item_name' => $transferItem->item->name ?? '-',
                'quantity' => (float) ($transferItem->quantity ?? 0),
                'qty_small' => (float) ($transferItem->qty_small ?? 0),
                'qty_medium' => (float) ($transferItem->qty_medium ?? 0),
                'qty_large' => (float) ($transferItem->qty_large ?? 0),
                'note' => $transferItem->note,
                'mac_out' => $macOut,
                'mac_in' => $macIn,
                'value_out' => $valueOut,
            ];
        }

        $pdf = \PDF::loadView('outlet-transfer.print-pdf', [
            'transfer' => $transfer,
            'items' => $items,
            'totalValueOut' => $totalValueOut,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('outlet-transfer-' . $transfer->transfer_number . '.pdf');
    }

    public function destroy($id)
    {
        $user = auth()->user();
        
        // Check permission: only superadmin or warehouse division can delete
        if ($user->id_role !== '5af56935b011a' && $user->division_id != 11) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus data ini'], 403);
        }
        
        DB::beginTransaction();
        try {
            $transfer = OutletTransfer::with(['items', 'warehouseOutletFrom', 'warehouseOutletTo'])->findOrFail($id);
            $this->assertUserCanViewOutletTransfer($user, $transfer);

            // Ambil data warehouse outlet untuk rollback
            $warehouseFrom = DB::table('warehouse_outlets')->where('id', $transfer->warehouse_outlet_from_id)->first();
            $warehouseTo = DB::table('warehouse_outlets')->where('id', $transfer->warehouse_outlet_to_id)->first();
            
            // Rollback serial items
            $serialItems = DB::table('outlet_transfer_serial_items')
                ->where('outlet_transfer_id', $transfer->id)
                ->get();

            foreach ($serialItems as $si) {
                $inventoryItem = DB::table('outlet_food_inventory_items')->where('item_id', $si->item_id)->first();
                if (!$inventoryItem) continue;
                $inventory_item_id = $inventoryItem->id;

                // Rollback stock: add back to source
                $stockFrom = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseFrom->outlet_id)
                    ->where('warehouse_outlet_id', $transfer->warehouse_outlet_from_id)
                    ->first();
                if ($stockFrom) {
                    DB::table('outlet_food_inventory_stocks')->where('id', $stockFrom->id)->update([
                        'qty_small' => $stockFrom->qty_small + $si->qty_small,
                        'qty_medium' => $stockFrom->qty_medium + $si->qty_medium,
                        'qty_large' => $stockFrom->qty_large + $si->qty_large,
                        'updated_at' => now(),
                    ]);
                }

                // Rollback stock: subtract from destination
                $stockTo = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseTo->outlet_id)
                    ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                    ->first();
                if ($stockTo) {
                    DB::table('outlet_food_inventory_stocks')->where('id', $stockTo->id)->update([
                        'qty_small' => $stockTo->qty_small - $si->qty_small,
                        'qty_medium' => $stockTo->qty_medium - $si->qty_medium,
                        'qty_large' => $stockTo->qty_large - $si->qty_large,
                        'updated_at' => now(),
                    ]);
                }

                // Reset serial tracking
                DB::table('inventory_item_serials')->where('id', $si->serial_id)->update([
                    'is_transferred' => 0,
                    'transferred_at' => null,
                    'transfer_id' => null,
                    'transfer_from_outlet_id' => null,
                    'transfer_to_outlet_id' => null,
                    'transfer_to_warehouse_outlet_id' => null,
                ]);
            }

            // Delete serial movements & serial items
            DB::table('inventory_serial_movements')
                ->where('outlet_transfer_id', $transfer->id)
                ->delete();
            DB::table('outlet_transfer_serial_items')
                ->where('outlet_transfer_id', $transfer->id)
                ->delete();

            // Rollback stok dan kartu stok (normal items)
            foreach ($transfer->items as $item) {
                $inventoryItem = DB::table('outlet_food_inventory_items')->where('item_id', $item->item_id)->first();
                if (!$inventoryItem) continue;
                $inventory_item_id = $inventoryItem->id;
                $qty_small = $item->qty_small ?? 0;
                $qty_medium = $item->qty_medium ?? 0;
                $qty_large = $item->qty_large ?? 0;
                
                $stockFrom = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseFrom->outlet_id)
                    ->where('warehouse_outlet_id', $transfer->warehouse_outlet_from_id)
                    ->first();
                if ($stockFrom) {
                    DB::table('outlet_food_inventory_stocks')
                        ->where('id', $stockFrom->id)
                        ->update([
                            'qty_small' => $stockFrom->qty_small + $qty_small,
                            'qty_medium' => $stockFrom->qty_medium + $qty_medium,
                            'qty_large' => $stockFrom->qty_large + $qty_large,
                            'updated_at' => now(),
                        ]);
                }
                
                $stockTo = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseTo->outlet_id)
                    ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                    ->first();
                if ($stockTo) {
                    DB::table('outlet_food_inventory_stocks')
                        ->where('id', $stockTo->id)
                        ->update([
                            'qty_small' => $stockTo->qty_small - $qty_small,
                            'qty_medium' => $stockTo->qty_medium - $qty_medium,
                            'qty_large' => $stockTo->qty_large - $qty_large,
                            'updated_at' => now(),
                        ]);
                }
            }

            // Hapus kartu stok & cost history terkait (both normal + serial)
            DB::table('outlet_food_inventory_cards')
                ->where('reference_type', 'outlet_transfer')
                ->where('reference_id', $transfer->id)
                ->delete();
            DB::table('outlet_food_inventory_cost_histories')
                ->where('reference_type', 'outlet_transfer')
                ->where('reference_id', $transfer->id)
                ->delete();
            
            // Hapus detail transfer
            $transfer->items()->delete();
            
            // Simpan data transfer untuk activity log sebelum dihapus
            $transferData = $this->enrichDeleteSnapshot($transfer->toArray());
            
            // Hapus header transfer
            $transfer->delete();
            
            $this->writeActivityLog(
                request(),
                'outlet_transfer',
                'delete',
                'Menghapus transfer outlet: ' . $transferData['transfer_number'],
                $transferData,
                null
            );
            
            DB::commit();
            return redirect()->route('outlet-transfer.index')->with('success', 'Data berhasil dihapus!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'outlet_from_id' => 'required|integer',
            'warehouse_outlet_from_id' => 'required|integer|different:warehouse_outlet_to_id',
            'outlet_to_id' => 'required|integer',
            'warehouse_outlet_to_id' => 'required|integer|different:warehouse_outlet_from_id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string',
            'items.*.note' => 'nullable|string',
        ]);

        try {
            $this->assertOutletTransferAllowedCategories(
                array_column($validated['items'] ?? [], 'item_id')
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        DB::beginTransaction();
        try {
            $transfer = OutletTransfer::with(['items', 'warehouseOutletFrom', 'warehouseOutletTo'])->findOrFail($id);
            $this->assertUserCanViewOutletTransfer(auth()->user(), $transfer);

            // Ambil data warehouse outlet lama untuk rollback
            $oldWarehouseFrom = DB::table('warehouse_outlets')->where('id', $transfer->warehouse_outlet_from_id)->first();
            $oldWarehouseTo = DB::table('warehouse_outlets')->where('id', $transfer->warehouse_outlet_to_id)->first();
            
            // Rollback stok & kartu stok lama
            foreach ($transfer->items as $item) {
                $inventoryItem = DB::table('outlet_food_inventory_items')->where('item_id', $item->item_id)->first();
                if (!$inventoryItem) continue;
                $inventory_item_id = $inventoryItem->id;
                $qty_small = $item->qty_small ?? 0;
                $qty_medium = $item->qty_medium ?? 0;
                $qty_large = $item->qty_large ?? 0;
                
                // Rollback ke warehouse outlet asal (tambah stok kembali)
                $stockFrom = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $oldWarehouseFrom->outlet_id)
                    ->where('warehouse_outlet_id', $transfer->warehouse_outlet_from_id)
                    ->first();
                if ($stockFrom) {
                    DB::table('outlet_food_inventory_stocks')
                        ->where('id', $stockFrom->id)
                        ->update([
                            'qty_small' => $stockFrom->qty_small + $qty_small,
                            'qty_medium' => $stockFrom->qty_medium + $qty_medium,
                            'qty_large' => $stockFrom->qty_large + $qty_large,
                            'updated_at' => now(),
                        ]);
                }
                
                // Rollback dari warehouse outlet tujuan (kurangi stok)
                $stockTo = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $oldWarehouseTo->outlet_id)
                    ->where('warehouse_outlet_id', $transfer->warehouse_outlet_to_id)
                    ->first();
                if ($stockTo) {
                    DB::table('outlet_food_inventory_stocks')
                        ->where('id', $stockTo->id)
                        ->update([
                            'qty_small' => $stockTo->qty_small - $qty_small,
                            'qty_medium' => $stockTo->qty_medium - $qty_medium,
                            'qty_large' => $stockTo->qty_large - $qty_large,
                            'updated_at' => now(),
                        ]);
                }
            }
            
            // Hapus kartu stok dan cost history lama
            DB::table('outlet_food_inventory_cards')
                ->where('reference_type', 'outlet_transfer')
                ->where('reference_id', $transfer->id)
                ->delete();
            DB::table('outlet_food_inventory_cost_histories')
                ->where('reference_type', 'outlet_transfer')
                ->where('reference_id', $transfer->id)
                ->delete();
            // Hapus detail lama
            $transfer->items()->delete();
            
            // Validasi warehouse outlet belongs to selected outlet
            $warehouseFrom = DB::table('warehouse_outlets')->where('id', $validated['warehouse_outlet_from_id'])->first();
            if (!$warehouseFrom) {
                throw new \Exception('Warehouse outlet asal tidak ditemukan');
            }
            if ($warehouseFrom->outlet_id != $validated['outlet_from_id']) {
                throw new \Exception('Warehouse outlet asal tidak sesuai dengan outlet asal yang dipilih');
            }

            $warehouseTo = DB::table('warehouse_outlets')->where('id', $validated['warehouse_outlet_to_id'])->first();
            if (!$warehouseTo) {
                throw new \Exception('Warehouse outlet tujuan tidak ditemukan');
            }
            if ($warehouseTo->outlet_id != $validated['outlet_to_id']) {
                throw new \Exception('Warehouse outlet tujuan tidak sesuai dengan outlet tujuan yang dipilih');
            }

            // Update header transfer
            $transfer->update([
                'transfer_date' => $validated['transfer_date'],
                'warehouse_outlet_from_id' => $validated['warehouse_outlet_from_id'],
                'warehouse_outlet_to_id' => $validated['warehouse_outlet_to_id'],
                'outlet_id' => $validated['outlet_to_id'], // Gunakan outlet tujuan sebagai outlet_id
                'notes' => $validated['notes'] ?? null,
            ]);
            // Insert detail baru
            foreach ($validated['items'] as $item) {
                $inventoryItem = DB::table('outlet_food_inventory_items')->where('item_id', $item['item_id'])->first();
                if (!$inventoryItem) throw new \Exception('Inventory item not found for item_id: ' . $item['item_id']);
                $inventory_item_id = $inventoryItem->id;
                $itemMaster = DB::table('items')->where('id', $item['item_id'])->first();
                $unit = $item['unit'];
                $qty_input = $item['qty'];
                $qty_small = 0; $qty_medium = 0; $qty_large = 0;
                $unitSmall = DB::table('units')->where('id', $itemMaster->small_unit_id)->value('name');
                $unitMedium = DB::table('units')->where('id', $itemMaster->medium_unit_id)->value('name');
                $unitLarge = DB::table('units')->where('id', $itemMaster->large_unit_id)->value('name');
                $smallConv = $itemMaster->small_conversion_qty ?: 1;
                $mediumConv = $itemMaster->medium_conversion_qty ?: 1;
                if ($unit === $unitSmall) {
                    $qty_small = $qty_input;
                    $qty_medium = $smallConv > 0 ? $qty_small / $smallConv : 0;
                    $qty_large = ($smallConv > 0 && $mediumConv > 0) ? $qty_small / ($smallConv * $mediumConv) : 0;
                } elseif ($unit === $unitMedium) {
                    $qty_medium = $qty_input;
                    $qty_small = $qty_medium * $smallConv;
                    $qty_large = $mediumConv > 0 ? $qty_medium / $mediumConv : 0;
                } elseif ($unit === $unitLarge) {
                    $qty_large = $qty_input;
                    $qty_medium = $qty_large * $mediumConv;
                    $qty_small = $qty_medium * $smallConv;
                } else {
                    $qty_small = $qty_input;
                }
                
                OutletTransferItem::create([
                    'outlet_transfer_id' => $transfer->id,
                    'item_id' => $item['item_id'],
                    'quantity' => $item['qty'],
                    'unit_id' => $this->resolveOutletTransferUnitId($itemMaster, $unit, $item['unit_id'] ?? null),
                    'qty_small' => $qty_small,
                    'qty_medium' => $qty_medium,
                    'qty_large' => $qty_large,
                    'note' => $item['note'] ?? null,
                ]);
                
                // Update stok asal (kurangi)
                $stockFrom = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseFrom->outlet_id)
                    ->where('warehouse_outlet_id', $validated['warehouse_outlet_from_id'])
                    ->first();
                [$costSmall, $costMedium, $costLarge] = OutletInventoryCostResolver::transferInboundCostRates(
                    $stockFrom,
                    (int) $warehouseFrom->outlet_id,
                    (int) $validated['warehouse_outlet_from_id'],
                    $inventory_item_id
                );
                $qtyFromAfter = $stockFrom->qty_small - $qty_small;
                $fromMac = OutletInventoryCostResolver::resolveMacFromStockRow($stockFrom);
                DB::table('outlet_food_inventory_stocks')
                    ->where('id', $stockFrom->id)
                    ->update([
                        'qty_small' => $qtyFromAfter,
                        'qty_medium' => $stockFrom->qty_medium - $qty_medium,
                        'qty_large' => $stockFrom->qty_large - $qty_large,
                        'value' => OutletInventoryCostResolver::stockTotalValue($qtyFromAfter, $fromMac),
                        'updated_at' => now(),
                    ]);
                
                // Update stok tujuan (tambah)
                $stockTo = DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseTo->outlet_id)
                    ->where('warehouse_outlet_id', $validated['warehouse_outlet_to_id'])
                    ->first();
                
                if (!$stockTo) {
                    DB::table('outlet_food_inventory_stocks')->insert([
                        'inventory_item_id' => $inventory_item_id,
                        'id_outlet' => $warehouseTo->outlet_id,
                        'warehouse_outlet_id' => $validated['warehouse_outlet_to_id'],
                        'qty_small' => $qty_small,
                        'qty_medium' => $qty_medium,
                        'qty_large' => $qty_large,
                        'value' => $qty_small * $costSmall,
                        'last_cost_small' => $costSmall,
                        'last_cost_medium' => $costMedium,
                        'last_cost_large' => $costLarge,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $stockTo = (object) [
                        'qty_small' => 0,
                        'qty_medium' => 0,
                        'qty_large' => 0,
                        'last_cost_small' => $costSmall,
                        'last_cost_medium' => $costMedium,
                        'last_cost_large' => $costLarge,
                    ];
                } else {
                    DB::table('outlet_food_inventory_stocks')
                        ->where('id', $stockTo->id)
                        ->update([
                            'qty_small' => $stockTo->qty_small + $qty_small,
                            'qty_medium' => $stockTo->qty_medium + $qty_medium,
                            'qty_large' => $stockTo->qty_large + $qty_large,
                            'updated_at' => now(),
                        ]);
                }
                
                // Hitung MAC untuk warehouse outlet tujuan
                $qty_lama = (float) $stockTo->qty_small;
                $mac_lama = OutletInventoryCostResolver::resolveMacFromStockRow($stockTo);
                $qty_baru = $qty_small;
                $total_qty = $qty_lama + $qty_baru;
                $mac = OutletInventoryCostResolver::weightedAverageMacPerSmall($qty_lama, $mac_lama, $qty_baru, $costSmall);
                
                // Update MAC di stok warehouse outlet tujuan
                DB::table('outlet_food_inventory_stocks')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseTo->outlet_id)
                    ->where('warehouse_outlet_id', $validated['warehouse_outlet_to_id'])
                    ->update([
                        'last_cost_small' => $mac,
                        'last_cost_medium' => $mac * $smallConv,
                        'last_cost_large' => $mac * $smallConv * $mediumConv,
                        'value' => OutletInventoryCostResolver::stockTotalValue($total_qty, $mac),
                    ]);
                
                // Insert kartu stok OUT di warehouse outlet asal
                DB::table('outlet_food_inventory_cards')->insert([
                    'inventory_item_id' => $inventory_item_id,
                    'id_outlet' => $warehouseFrom->outlet_id,
                    'warehouse_outlet_id' => $validated['warehouse_outlet_from_id'],
                    'date' => $validated['transfer_date'],
                    'reference_type' => 'outlet_transfer',
                    'reference_id' => $transfer->id,
                    'out_qty_small' => $qty_small,
                    'out_qty_medium' => $qty_medium,
                    'out_qty_large' => $qty_large,
                    'cost_per_small' => $costSmall,
                    'cost_per_medium' => $costMedium,
                    'cost_per_large' => $costLarge,
                    'value_out' => $qty_small * $costSmall,
                    'saldo_qty_small' => $stockFrom->qty_small - $qty_small,
                    'saldo_qty_medium' => $stockFrom->qty_medium - $qty_medium,
                    'saldo_qty_large' => $stockFrom->qty_large - $qty_large,
                    'saldo_value' => OutletInventoryCostResolver::stockTotalValue($stockFrom->qty_small - $qty_small, $fromMac),
                    'description' => 'Stock Out - Outlet Transfer',
                    'created_at' => now(),
                ]);
                
                // Insert kartu stok IN di warehouse outlet tujuan
                DB::table('outlet_food_inventory_cards')->insert([
                    'inventory_item_id' => $inventory_item_id,
                    'id_outlet' => $warehouseTo->outlet_id,
                    'warehouse_outlet_id' => $validated['warehouse_outlet_to_id'],
                    'date' => $validated['transfer_date'],
                    'reference_type' => 'outlet_transfer',
                    'reference_id' => $transfer->id,
                    'in_qty_small' => $qty_small,
                    'in_qty_medium' => $qty_medium,
                    'in_qty_large' => $qty_large,
                    'cost_per_small' => $costSmall,
                    'cost_per_medium' => $costMedium,
                    'cost_per_large' => $costLarge,
                    'value_in' => $qty_small * $costSmall,
                    'saldo_qty_small' => $stockTo->qty_small + $qty_small,
                    'saldo_qty_medium' => $stockTo->qty_medium + $qty_medium,
                    'saldo_qty_large' => $stockTo->qty_large + $qty_large,
                    'saldo_value' => ($stockTo->qty_small + $qty_small) * $mac,
                    'description' => 'Stock In - Outlet Transfer',
                    'created_at' => now(),
                ]);

                app(\App\Services\StockCutVarianceService::class)->closeAfterOutletTransferIn(
                    (int) $inventory_item_id,
                    (int) $warehouseTo->outlet_id,
                    (int) $validated['warehouse_outlet_to_id'],
                    (int) $transfer->id
                );
                
                // Insert cost history untuk warehouse outlet tujuan
                $lastCostHistory = DB::table('outlet_food_inventory_cost_histories')
                    ->where('inventory_item_id', $inventory_item_id)
                    ->where('id_outlet', $warehouseTo->outlet_id)
                    ->where('warehouse_outlet_id', $validated['warehouse_outlet_to_id'])
                    ->orderByDesc('date')
                    ->orderByDesc('created_at')
                    ->first();
                $old_cost = $lastCostHistory ? $lastCostHistory->new_cost : 0;
                
                DB::table('outlet_food_inventory_cost_histories')->insert([
                    'inventory_item_id' => $inventory_item_id,
                    'id_outlet' => $warehouseTo->outlet_id,
                    'warehouse_outlet_id' => $validated['warehouse_outlet_to_id'],
                    'date' => $validated['transfer_date'],
                    'old_cost' => $old_cost,
                    'new_cost' => $costSmall,
                    'mac' => $mac,
                    'type' => 'outlet_transfer',
                    'reference_type' => 'outlet_transfer',
                    'reference_id' => $transfer->id,
                    'created_at' => now(),
                ]);
            }
            DB::table('activity_logs')->insert([
                'user_id' => Auth::id(),
                'activity_type' => 'update',
                'module' => 'outlet_transfer',
                'description' => 'Update transfer outlet: ' . $transfer->transfer_number,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'old_data' => json_encode($transfer->toArray()),
                'new_data' => json_encode($validated),
                'created_at' => now(),
            ]);
            
            DB::commit();
            return redirect()->route('outlet-transfer.index')->with('success', 'Data berhasil diupdate!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal mengupdate data: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $user = auth()->user();
        $transfer = OutletTransfer::with(['items', 'warehouseOutletFrom', 'warehouseOutletTo'])->findOrFail($id);
        $this->assertUserCanViewOutletTransfer($user, $transfer);

        // Ambil data outlet asal berdasarkan id_outlet user
        if ($user->id_outlet == 1) {
            // Admin bisa pilih semua outlet untuk outlet asal
            $outlets_from = \App\Models\Outlet::where('status', 'A')
                ->select('id_outlet', 'nama_outlet')
                ->orderBy('nama_outlet')
                ->get();
        } else {
            // User biasa hanya bisa pilih outletnya sendiri untuk outlet asal
            $outlets_from = \App\Models\Outlet::where('id_outlet', $user->id_outlet)
                ->where('status', 'A')
                ->select('id_outlet', 'nama_outlet')
                ->get();
        }
        
        // Ambil data outlet tujuan - semua outlet tanpa filter
        $outlets_to = \App\Models\Outlet::where('status', 'A')
            ->select('id_outlet', 'nama_outlet')
            ->orderBy('nama_outlet')
            ->get();
        
        // Ambil warehouse outlets berdasarkan outlet user untuk outlet asal
        if ($user->id_outlet == 1) {
            $warehouse_outlets_from = DB::table('warehouse_outlets')
                ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
                ->where('warehouse_outlets.status', 'active')
                ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
                ->orderBy('tbl_data_outlet.nama_outlet')
                ->orderBy('warehouse_outlets.name')
                ->get();
        } else {
            $warehouse_outlets_from = DB::table('warehouse_outlets')
                ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
                ->where('warehouse_outlets.outlet_id', $user->id_outlet)
                ->where('warehouse_outlets.status', 'active')
                ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
                ->orderBy('warehouse_outlets.name')
                ->get();
        }
        
        // Ambil warehouse outlets untuk outlet tujuan - semua warehouse tanpa filter
        $warehouse_outlets_to = DB::table('warehouse_outlets')
            ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
            ->where('warehouse_outlets.status', 'active')
            ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
            ->orderBy('tbl_data_outlet.nama_outlet')
            ->orderBy('warehouse_outlets.name')
            ->get();
        
        // Ambil outlet_id dari warehouse outlet
        $outlet_from_id = $transfer->warehouseOutletFrom->outlet_id ?? null;
        $outlet_to_id = $transfer->warehouseOutletTo->outlet_id ?? null;
        
        // Format items untuk prefill form
        $formItems = $transfer->items->map(function($item) {
            return [
                'item_id' => $item->item_id,
                'item_name' => $item->item->name ?? '',
                'qty' => $item->quantity,
                'unit' => $item->unit->name ?? '',
                'note' => $item->note,
                'suggestions' => [],
                'showDropdown' => false,
                'loading' => false,
                'highlightedIndex' => -1,
                'available_units' => [],
                'selected_unit' => $item->unit->name ?? '',
                '_rowKey' => now()->timestamp . '-' . rand(1000,9999),
            ];
        });
        
        return inertia('OutletTransfer/Form', [
            'outlets_from' => $outlets_from,
            'outlets_to' => $outlets_to,
            'warehouse_outlets_from' => $warehouse_outlets_from,
            'warehouse_outlets_to' => $warehouse_outlets_to,
            'user_outlet_id' => $user->id_outlet,
            'editData' => [
                'id' => $transfer->id,
                'transfer_date' => $transfer->transfer_date,
                'outlet_from_id' => $outlet_from_id,
                'warehouse_outlet_from_id' => $transfer->warehouse_outlet_from_id,
                'outlet_to_id' => $outlet_to_id,
                'warehouse_outlet_to_id' => $transfer->warehouse_outlet_to_id,
                'notes' => $transfer->notes,
                'items' => $formItems,
            ]
        ]);
    }

    /**
     * Get pending approvals for Outlet Transfer (API for Home dashboard)
     */
    public function getPendingApprovals()
    {
        try {
            $user = auth()->user();
            $userId = $user->id;

            $query = OutletTransfer::with([
                'outlet',
                'creator',
                'warehouseOutletFrom.outlet',
                'warehouseOutletTo.outlet',
                'approvalFlows.approver',
            ])->where('status', 'submitted');

            // Filter by outlet if user is not "all outlets" (same pattern as Stock Opname)
            if (($user->id_outlet ?? null) != 1) {
                $query->where('outlet_id', $user->id_outlet);
            }

            if ($user->id_role === '5af56935b011a') {
                // Superadmin can see all pending approvals (flow-based + legacy without flows)
                $pendingApprovals = $query->where(function ($q) {
                    $q->whereHas('approvalFlows', function ($qq) {
                        $qq->where('status', 'PENDING');
                    })->orDoesntHave('approvalFlows');
                })->get();
            } else {
                // Regular users: approvals assigned via flow OR legacy approvals by warehouse rules
                $pendingApprovals = $query->where(function ($q) use ($userId) {
                    $q->whereHas('approvalFlows', function ($qq) use ($userId) {
                        $qq->where('approver_id', $userId)
                            ->where('status', 'PENDING');
                    })->orDoesntHave('approvalFlows');
                })->get();
            }

            // Only show approvals where user is the next approver and previous levels are approved
            $filteredApprovals = $pendingApprovals->filter(function ($transfer) use ($user) {
                // Flow-based approvals
                if ($transfer->approvalFlows && $transfer->approvalFlows->count() > 0) {
                    $allFlows = $transfer->approvalFlows->sortBy('approval_level');
                    $pendingFlows = $allFlows->where('status', 'PENDING');
                    $nextApprover = $pendingFlows->first();

                    if (!$nextApprover) {
                        return false;
                    }

                    $nextApprovalLevel = $nextApprover->approval_level;
                    $previousFlows = $allFlows->where('approval_level', '<', $nextApprovalLevel);
                    $allPreviousApproved = $previousFlows->every(function ($flow) {
                        return $flow->status === 'APPROVED';
                    });

                    if (!$allPreviousApproved) {
                        return false;
                    }

                    if ($user->id_role === '5af56935b011a') {
                        return true;
                    }

                    return $nextApprover->approver_id == $user->id;
                }

                // Legacy approvals (no flows)
                if ($user->id_role === '5af56935b011a') {
                    return true;
                }

                return $this->canUserApproveByWarehouse($user, $transfer->warehouse_outlet_to_id);
            });

            $mappedApprovals = $filteredApprovals->map(function ($transfer) {
                $nextApprover = null;
                if ($transfer->approvalFlows && $transfer->approvalFlows->count() > 0) {
                    $pendingFlows = $transfer->approvalFlows->where('status', 'PENDING')->sortBy('approval_level');
                    $nextApprover = $pendingFlows->first();
                }

                return [
                    'id' => $transfer->id,
                    'transfer_number' => $transfer->transfer_number,
                    'transfer_date' => $transfer->transfer_date,
                    'notes' => $transfer->notes,
                    'outlet' => $transfer->outlet ? ['nama_outlet' => $transfer->outlet->nama_outlet] : null,
                    'warehouse_outlet_from' => $transfer->warehouseOutletFrom ? [
                        'name' => $transfer->warehouseOutletFrom->name,
                        'outlet' => $transfer->warehouseOutletFrom->outlet ? ['nama_outlet' => $transfer->warehouseOutletFrom->outlet->nama_outlet] : null,
                    ] : null,
                    'warehouse_outlet_to' => $transfer->warehouseOutletTo ? [
                        'name' => $transfer->warehouseOutletTo->name,
                        'outlet' => $transfer->warehouseOutletTo->outlet ? ['nama_outlet' => $transfer->warehouseOutletTo->outlet->nama_outlet] : null,
                    ] : null,
                    'creator' => $transfer->creator ? ['nama_lengkap' => $transfer->creator->nama_lengkap] : null,
                    'approver_name' => ($nextApprover && $nextApprover->approver) ? $nextApprover->approver->nama_lengkap : null,
                    'approval_level' => $nextApprover ? $nextApprover->approval_level : null,
                ];
            });

            return response()->json([
                'success' => true,
                'outlet_transfers' => $mappedApprovals->values(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting pending Outlet Transfer approvals', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to get pending approvals',
            ], 500);
        }
    }

    /**
     * API: List outlet transfers (for mobile app) with search & date filter
     */
    public function apiIndex(Request $request)
    {
        $user = auth()->user();
        $query = OutletTransfer::with([
            'warehouseOutletFrom.outlet',
            'warehouseOutletTo.outlet',
            'creator',
            'outlet',
            'approver',
            'approvalFlows.approver',
        ]);

        if (! $this->userCanViewAllOutletTransfers($user)) {
            $userOutletId = (int) ($user->id_outlet ?? 0);
            if ($userOutletId > 0) {
                $query->where(function ($q) use ($userOutletId) {
                    $q->whereHas('warehouseOutletFrom', function ($q2) use ($userOutletId) {
                        $q2->where('outlet_id', $userOutletId);
                    })->orWhereHas('warehouseOutletTo', function ($q2) use ($userOutletId) {
                        $q2->where('outlet_id', $userOutletId);
                    });
                });
            }
        }

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transfer_number', 'like', "%$search%")
                    ->orWhereHas('warehouseOutletFrom', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%$search%");
                    })
                    ->orWhereHas('warehouseOutletTo', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%$search%");
                    })
                    ->orWhere('notes', 'like', "%$search%")
                    ->orWhereHas('creator', function ($q2) use ($search) {
                        $q2->where('nama_lengkap', 'like', "%$search%");
                    });
            });
        }
        if ($request->from) {
            $query->whereDate('transfer_date', '>=', $request->from);
        }
        if ($request->to) {
            $query->whereDate('transfer_date', '<=', $request->to);
        }

        $perPage = (int) $request->get('per_page', 20);
        $transfers = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
        $transfers->getCollection()->transform(function ($tr) {
            $tr->setAttribute('total_items', $tr->items()->count());
            // Nama outlet dari tbl_data_outlet (untuk tampilan di app)
            $tr->setAttribute('outlet_from_nama', $tr->warehouseOutletFrom && $tr->warehouseOutletFrom->outlet
                ? $tr->warehouseOutletFrom->outlet->nama_outlet
                : null);
            $tr->setAttribute('outlet_to_nama', $tr->warehouseOutletTo && $tr->warehouseOutletTo->outlet
                ? $tr->warehouseOutletTo->outlet->nama_outlet
                : null);
            return $tr;
        });

        return response()->json([
            'success' => true,
            'data' => $transfers,
        ]);
    }

    /**
     * API: Data for create form (outlets, warehouse outlets)
     */
    public function apiCreateData()
    {
        $user = auth()->user();

        if ($user->id_outlet == 1) {
            $outlets_from = \App\Models\Outlet::where('status', 'A')
                ->select('id_outlet', 'nama_outlet')
                ->orderBy('nama_outlet')
                ->get();
            $warehouse_outlets_from = DB::table('warehouse_outlets')
                ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
                ->where('warehouse_outlets.status', 'active')
                ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
                ->orderBy('tbl_data_outlet.nama_outlet')
                ->orderBy('warehouse_outlets.name')
                ->get();
        } else {
            $outlets_from = \App\Models\Outlet::where('id_outlet', $user->id_outlet)
                ->where('status', 'A')
                ->select('id_outlet', 'nama_outlet')
                ->get();
            $warehouse_outlets_from = DB::table('warehouse_outlets')
                ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
                ->where('warehouse_outlets.outlet_id', $user->id_outlet)
                ->where('warehouse_outlets.status', 'active')
                ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
                ->orderBy('warehouse_outlets.name')
                ->get();
        }

        $outlets_to = \App\Models\Outlet::where('status', 'A')
            ->select('id_outlet', 'nama_outlet')
            ->orderBy('nama_outlet')
            ->get();

        $warehouse_outlets_to = DB::table('warehouse_outlets')
            ->join('tbl_data_outlet', 'warehouse_outlets.outlet_id', '=', 'tbl_data_outlet.id_outlet')
            ->where('warehouse_outlets.status', 'active')
            ->select('warehouse_outlets.id', 'warehouse_outlets.name', 'warehouse_outlets.outlet_id', 'tbl_data_outlet.nama_outlet')
            ->orderBy('tbl_data_outlet.nama_outlet')
            ->orderBy('warehouse_outlets.name')
            ->get();

        return response()->json([
            'success' => true,
            'outlets_from' => $outlets_from,
            'outlets_to' => $outlets_to,
            'warehouse_outlets_from' => $warehouse_outlets_from,
            'warehouse_outlets_to' => $warehouse_outlets_to,
            'user_outlet_id' => $user->id_outlet,
        ]);
    }

    /**
     * API: Show single outlet transfer (for mobile app)
     */
    public function apiShow($id)
    {
        $transfer = OutletTransfer::with([
            'items.item',
            'items.unit',
            'warehouseOutletFrom.outlet',
            'warehouseOutletTo.outlet',
            'creator',
            'outlet',
            'approver',
            'approvalFlows.approver',
            'approvalFlows.approver.jabatan',
        ])->findOrFail($id);

        $user = auth()->user();
        $this->assertUserCanViewOutletTransfer($user, $transfer);

        $isSuperadmin = $user && $user->id_role === '5af56935b011a' && $user->status === 'A';
        $pendingFlow = null;
        $canApprove = false;
        if ($transfer->approvalFlows && $transfer->approvalFlows->count() > 0) {
            $pendingFlow = $transfer->approvalFlows()
                ->where('status', 'PENDING')
                ->orderBy('approval_level')
                ->first();
            if ($pendingFlow && $pendingFlow->approver_id == $user->id) {
                $canApprove = true;
            }
        } else {
            $canApprove = $this->canUserApproveByWarehouse($user, $transfer->warehouse_outlet_to_id);
        }
        if ($isSuperadmin) {
            $canApprove = true;
        }

        $transfer->setAttribute('outlet_from_nama', $transfer->warehouseOutletFrom && $transfer->warehouseOutletFrom->outlet
            ? $transfer->warehouseOutletFrom->outlet->nama_outlet
            : null);
        $transfer->setAttribute('outlet_to_nama', $transfer->warehouseOutletTo && $transfer->warehouseOutletTo->outlet
            ? $transfer->warehouseOutletTo->outlet->nama_outlet
            : null);

        $serialItems = DB::table('outlet_transfer_serial_items as si')
            ->join('items as i', 'si.item_id', '=', 'i.id')
            ->leftJoin('units as u', 'si.unit_id', '=', 'u.id')
            ->where('si.outlet_transfer_id', $id)
            ->select('si.*', 'i.name as item_name', 'i.sku as item_sku', 'u.name as unit_name')
            ->get();

        return response()->json([
            'success' => true,
            'transfer' => $transfer,
            'can_approve' => $canApprove,
            'pending_flow' => $pendingFlow,
            'serial_items' => $serialItems,
        ]);
    }

    /**
     * API: Store outlet transfer (for mobile app) - returns JSON
     */
    public function apiStore(Request $request)
    {
        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'outlet_from_id' => 'required|integer',
            'warehouse_outlet_from_id' => 'required|integer|different:warehouse_outlet_to_id',
            'outlet_to_id' => 'required|integer',
            'warehouse_outlet_to_id' => 'required|integer|different:warehouse_outlet_from_id',
            'notes' => 'nullable|string',
            'items' => 'nullable|array',
            'items.*.item_id' => 'required|integer',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string',
            'items.*.note' => 'nullable|string',
            'serial_items' => 'nullable|array',
            'serial_items.*.serial_id' => 'required|integer',
            'serial_items.*.serial_number' => 'required|string',
            'serial_items.*.item_id' => 'required|integer',
            'serial_items.*.qty' => 'required|numeric',
            'serial_items.*.qty_small' => 'required|numeric',
            'serial_items.*.unit_id' => 'nullable|integer',
            'approvers' => 'nullable|array|min:1',
            'approvers.*' => 'required|integer|exists:users,id',
        ]);

        $hasItems = !empty($validated['items']);
        $hasSerials = !empty($validated['serial_items']);
        if (!$hasItems && !$hasSerials) {
            return response()->json(['success' => false, 'message' => 'Minimal harus ada 1 item atau 1 serial.'], 422);
        }

        try {
            $this->assertOutletTransferAllowedCategories(
                array_column($validated['items'] ?? [], 'item_id'),
                array_column($validated['serial_items'] ?? [], 'item_id')
            );
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        DB::beginTransaction();
        try {
            $dateStr = date('Ymd', strtotime($validated['transfer_date']));
            $countToday = OutletTransfer::whereDate('transfer_date', $validated['transfer_date'])->count() + 1;
            $transferNumber = 'OT-' . $dateStr . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

            $warehouseFrom = DB::table('warehouse_outlets')->where('id', $validated['warehouse_outlet_from_id'])->first();
            if (!$warehouseFrom || $warehouseFrom->outlet_id != $validated['outlet_from_id']) {
                throw new \Exception('Warehouse outlet asal tidak valid');
            }
            $warehouseTo = DB::table('warehouse_outlets')->where('id', $validated['warehouse_outlet_to_id'])->first();
            if (!$warehouseTo || $warehouseTo->outlet_id != $validated['outlet_to_id']) {
                throw new \Exception('Warehouse outlet tujuan tidak valid');
            }

            $transferMode = 'normal';
            if ($hasItems && $hasSerials) $transferMode = 'mixed';
            elseif ($hasSerials) $transferMode = 'serial';

            $transfer = OutletTransfer::create([
                'transfer_number' => $transferNumber,
                'transfer_date' => $validated['transfer_date'],
                'warehouse_outlet_from_id' => $validated['warehouse_outlet_from_id'],
                'warehouse_outlet_to_id' => $validated['warehouse_outlet_to_id'],
                'outlet_id' => $validated['outlet_to_id'],
                'notes' => $validated['notes'] ?? null,
                'transfer_mode' => $transferMode,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);

            // Save serial items
            if ($hasSerials) {
                foreach ($validated['serial_items'] as $si) {
                    $itemMaster = DB::table('items')->where('id', $si['item_id'])->first();
                    $smallConv = $itemMaster->small_conversion_qty ?: 1;
                    $mediumConv = $itemMaster->medium_conversion_qty ?: 1;
                    $qty_small = $si['qty_small'];
                    $qty_medium = $smallConv > 0 ? $qty_small / $smallConv : 0;
                    $qty_large = ($smallConv > 0 && $mediumConv > 0) ? $qty_small / ($smallConv * $mediumConv) : 0;

                    DB::table('outlet_transfer_serial_items')->insert([
                        'outlet_transfer_id' => $transfer->id,
                        'serial_id' => $si['serial_id'],
                        'serial_number' => $si['serial_number'],
                        'item_id' => $si['item_id'],
                        'unit_id' => $si['unit_id'] ?? null,
                        'qty' => $si['qty'],
                        'qty_small' => $qty_small,
                        'qty_medium' => $qty_medium,
                        'qty_large' => $qty_large,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            foreach ($validated['items'] ?? [] as $item) {
                $inventoryItem = DB::table('outlet_food_inventory_items')->where('item_id', $item['item_id'])->first();
                if (!$inventoryItem) {
                    throw new \Exception('Inventory item not found for item_id: ' . $item['item_id']);
                }
                $itemMaster = \App\Models\Item::find($item['item_id']);
                $unit = $item['unit'];
                $qty_input = $item['qty'];
                $qty_small = $qty_medium = $qty_large = 0;
                $unitSmall = optional($itemMaster->smallUnit)->name;
                $unitMedium = optional($itemMaster->mediumUnit)->name;
                $unitLarge = optional($itemMaster->largeUnit)->name;
                $smallConv = $itemMaster->small_conversion_qty ?: 1;
                $mediumConv = $itemMaster->medium_conversion_qty ?: 1;

                if ($unit === $unitSmall) {
                    $qty_small = $qty_input;
                    $qty_medium = $smallConv > 0 ? $qty_small / $smallConv : 0;
                    $qty_large = ($smallConv > 0 && $mediumConv > 0) ? $qty_small / ($smallConv * $mediumConv) : 0;
                } elseif ($unit === $unitMedium) {
                    $qty_medium = $qty_input;
                    $qty_small = $qty_medium * $smallConv;
                    $qty_large = $mediumConv > 0 ? $qty_medium / $mediumConv : 0;
                } elseif ($unit === $unitLarge) {
                    $qty_large = $qty_input;
                    $qty_medium = $qty_large * $mediumConv;
                    $qty_small = $qty_medium * $smallConv;
                } else {
                    $qty_small = $qty_input;
                }

                OutletTransferItem::create([
                    'outlet_transfer_id' => $transfer->id,
                    'item_id' => $item['item_id'],
                    'quantity' => $item['qty'],
                    'unit_id' => $this->resolveOutletTransferUnitId($itemMaster, $unit, $item['unit_id'] ?? null),
                    'qty_small' => $qty_small,
                    'qty_medium' => $qty_medium,
                    'qty_large' => $qty_large,
                    'note' => $item['note'] ?? null,
                ]);
            }

            if (!empty($validated['approvers']) && is_array($validated['approvers'])) {
                $transfer->approvalFlows()->delete();
                foreach ($validated['approvers'] as $index => $approverId) {
                    OutletTransferApprovalFlow::create([
                        'outlet_transfer_id' => $transfer->id,
                        'approver_id' => $approverId,
                        'approval_level' => $index + 1,
                        'status' => 'PENDING',
                    ]);
                }
                $transfer->update([
                    'status' => 'submitted',
                    'approval_by' => null,
                    'approval_at' => null,
                    'approval_notes' => null,
                ]);
                $this->sendNotificationToNextApprover($transfer);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => !empty($validated['approvers']) ? 'Pindah Outlet berhasil disimpan dan di-submit.' : 'Pindah Outlet berhasil disimpan (draft).',
                'transfer' => $transfer->fresh()->load(['items', 'warehouseOutletFrom', 'warehouseOutletTo']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error apiStore outlet transfer', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * API: Approve/Reject - returns JSON for mobile app
     */
    public function apiApprove(Request $request, $id)
    {
        $user = Auth::user();
        $transfer = OutletTransfer::with(['approvalFlows', 'items', 'warehouseOutletFrom', 'warehouseOutletTo'])->findOrFail($id);
        $this->assertUserCanViewOutletTransfer($user, $transfer);

        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'comments' => 'nullable|string',
        ]);

        if ($validated['action'] === 'reject') {
            $request->validate(['comments' => 'required|string']);
        }

        $isSuperadmin = $user->id_role === '5af56935b011a' && $user->status === 'A';
        $canApproveLegacy = $this->canUserApproveByWarehouse($user, $transfer->warehouse_outlet_to_id);

        if ($transfer->status !== 'submitted') {
            return response()->json(['success' => false, 'message' => 'Tidak bisa approve transfer ini'], 400);
        }

        DB::beginTransaction();
        try {
            $oldData = $transfer->toArray();

            if ($transfer->approvalFlows && $transfer->approvalFlows->count() > 0) {
                $nextFlow = $transfer->approvalFlows()
                    ->where('status', 'PENDING')
                    ->orderBy('approval_level')
                    ->first();

                if (!$nextFlow) {
                    return response()->json(['success' => false, 'message' => 'Tidak ada approval pending'], 400);
                }
                if (!$isSuperadmin && $nextFlow->approver_id != $user->id) {
                    return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
                }

                if ($validated['action'] === 'approve') {
                    $nextFlow->approve($validated['comments'] ?? null);
                    $hasPending = $transfer->approvalFlows()->where('status', 'PENDING')->count() > 0;
                    if (!$hasPending) {
                        $transfer->update([
                            'status' => 'approved',
                            'approval_by' => $user->id,
                            'approval_at' => now(),
                            'approval_notes' => $validated['comments'] ?? null,
                        ]);
                        $this->processStockTransfer($transfer->fresh()->load('items'));
                    } else {
                        $this->sendNotificationToNextApprover($transfer);
                    }
                } else {
                    $nextFlow->reject($validated['comments'] ?? null);
                    $transfer->update([
                        'status' => 'rejected',
                        'approval_by' => $user->id,
                        'approval_at' => now(),
                        'approval_notes' => $validated['comments'] ?? null,
                    ]);
                }
            } else {
                if (!($isSuperadmin || $canApproveLegacy)) {
                    return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
                }
                if ($validated['action'] === 'reject') {
                    $transfer->update([
                        'status' => 'rejected',
                        'approval_by' => $user->id,
                        'approval_at' => now(),
                        'approval_notes' => $validated['comments'] ?? null,
                    ]);
                } else {
                    $transfer->update([
                        'status' => 'approved',
                        'approval_by' => $user->id,
                        'approval_at' => now(),
                        'approval_notes' => $validated['comments'] ?? null,
                    ]);
                    $this->processStockTransfer($transfer->fresh()->load('items'));
                }
            }

            DB::table('activity_logs')->insert([
                'user_id' => $user->id,
                'activity_type' => 'approve',
                'module' => 'outlet_transfer',
                'description' => 'Approve transfer outlet: ' . $transfer->transfer_number,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'old_data' => json_encode($oldData),
                'new_data' => json_encode($transfer->fresh()->toArray()),
                'created_at' => now(),
            ]);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => $validated['action'] === 'approve' ? 'Transfer berhasil disetujui.' : 'Transfer ditolak.',
                'transfer' => $transfer->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error apiApprove outlet transfer', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * User HO (users.id_outlet = 1) melihat semua daftar transfer.
     */
    private function userCanViewAllOutletTransfers($user): bool
    {
        return $user && (int) ($user->id_outlet ?? 0) === 1;
    }

    /**
     * Bukan HO: hanya transfer yang gudang asal atau tujuan = outlet user.
     */
    private function assertUserCanViewOutletTransfer($user, OutletTransfer $transfer): void
    {
        if ($this->userCanViewAllOutletTransfers($user)) {
            return;
        }
        $transfer->loadMissing(['warehouseOutletFrom', 'warehouseOutletTo']);
        $uid = (int) ($user->id_outlet ?? 0);
        if ($uid <= 0) {
            abort(403, 'Anda tidak memiliki akses ke transaksi ini.');
        }
        $fromId = (int) ($transfer->warehouseOutletFrom->outlet_id ?? 0);
        $toId = (int) ($transfer->warehouseOutletTo->outlet_id ?? 0);
        if ($fromId !== $uid && $toId !== $uid) {
            abort(403, 'Anda tidak memiliki akses ke transaksi ini.');
        }
    }

    /**
     * Simpan unit_id sesuai unit yang diinput user (bukan fallback inventory small_unit).
     *
     * @param  \App\Models\Item|object|null  $itemMaster
     */
    private function resolveOutletTransferUnitId($itemMaster, ?string $unitName, $explicitUnitId = null): ?int
    {
        if ($explicitUnitId) {
            return (int) $explicitUnitId;
        }

        if (!$itemMaster) {
            return null;
        }

        $smallId = (int) ($itemMaster->small_unit_id ?? 0) ?: null;
        $mediumId = (int) ($itemMaster->medium_unit_id ?? 0) ?: null;
        $largeId = (int) ($itemMaster->large_unit_id ?? 0) ?: null;

        $unitSmall = is_object($itemMaster) && method_exists($itemMaster, 'smallUnit')
            ? optional($itemMaster->smallUnit)->name
            : DB::table('units')->where('id', $smallId)->value('name');
        $unitMedium = is_object($itemMaster) && method_exists($itemMaster, 'mediumUnit')
            ? optional($itemMaster->mediumUnit)->name
            : DB::table('units')->where('id', $mediumId)->value('name');
        $unitLarge = is_object($itemMaster) && method_exists($itemMaster, 'largeUnit')
            ? optional($itemMaster->largeUnit)->name
            : DB::table('units')->where('id', $largeId)->value('name');

        $unitName = trim((string) $unitName);
        if ($unitName !== '') {
            if ($unitSmall && strcasecmp($unitName, (string) $unitSmall) === 0) {
                return $smallId;
            }
            if ($unitMedium && strcasecmp($unitName, (string) $unitMedium) === 0) {
                return $mediumId;
            }
            if ($unitLarge && strcasecmp($unitName, (string) $unitLarge) === 0) {
                return $largeId;
            }

            $matched = DB::table('units')
                ->where('name', $unitName)
                ->orWhere('name', 'like', $unitName)
                ->value('id');
            if ($matched) {
                return (int) $matched;
            }
        }

        // Fallback terakhir: unit kecil dari master item (bukan outlet_food_inventory_items)
        return $smallId;
    }

    /**
     * Pastikan semua item/serial yang diinput masuk kategori yang diizinkan.
     *
     * @param  array<int, mixed>  $itemIds
     * @param  array<int, mixed>  $serialItemIds
     */
    private function isOutletTransferAllowedItemCategory(int $categoryId, int $subCategoryId = 0): bool
    {
        if (in_array($categoryId, self::ALLOWED_CATEGORY_IDS, true)) {
            return true;
        }

        return $subCategoryId > 0
            && in_array($subCategoryId, self::ALLOWED_SUB_CATEGORY_IDS, true);
    }

    private function assertOutletTransferAllowedCategories(array $itemIds = [], array $serialItemIds = []): void
    {
        $ids = array_values(array_unique(array_filter(array_map(
            'intval',
            array_merge($itemIds, $serialItemIds)
        ), fn ($id) => $id > 0)));

        if ($ids === []) {
            return;
        }

        // Valid = category 7/14 ATAU sub_category Bakery & Pastry (121)
        $invalid = DB::table('items')
            ->whereIn('id', $ids)
            ->where(function ($q) {
                $q->where(function ($inner) {
                    $inner->whereNull('category_id')
                        ->orWhereNotIn('category_id', self::ALLOWED_CATEGORY_IDS);
                })->where(function ($inner) {
                    $inner->whereNull('sub_category_id')
                        ->orWhereNotIn('sub_category_id', self::ALLOWED_SUB_CATEGORY_IDS);
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'category_id', 'sub_category_id']);

        if ($invalid->isEmpty()) {
            return;
        }

        $names = $invalid->map(function ($row) {
            return ($row->name ?? ('Item #'.$row->id))
                .' (category_id='.($row->category_id ?? 'null')
                .', sub_category_id='.($row->sub_category_id ?? 'null').')';
        })->implode(', ');

        throw new \Exception(
            'Outlet Transfer hanya boleh item kategori Meat - Beef PCS, Main Kitchen, atau Bakery & Pastry. Item tidak valid: '.$names
        );
    }
} 