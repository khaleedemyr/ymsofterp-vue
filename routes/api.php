<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MaintenanceOrderController;
use App\Http\Controllers\MaintenanceLabelController;
use App\Http\Controllers\MaintenancePriorityController;
use App\Http\Controllers\MaintenanceCommentController;
use App\Http\Controllers\ActionPlanController;
use App\Http\Controllers\RetailController;
use App\Http\Controllers\Api\MaintenancePurchaseOrderController;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WarehouseTransferController;
use App\Http\Controllers\OutletTransferController;
use App\Http\Controllers\InternalWarehouseTransferController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\BirthdayController;
use App\Http\Controllers\MaintenancePurchaseOrderInvoiceController;
use App\Http\Controllers\MaintenancePurchaseOrderReceiveController;
use App\Http\Controllers\Api\MaintenanceEvidenceController;
use App\Http\Controllers\MaintenanceTaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\PurchaseOrderFoodsController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\FOScheduleController;
use App\Http\Controllers\ItemScheduleController;
use App\Http\Controllers\Api\GoodReceiveController;
use App\Http\Controllers\Api\ItemController as ApiItemController;
use App\Models\FoodGoodReceive;
use App\Http\Controllers\Mobile\RegisterController;
use App\Http\Controllers\DeliveryOrderController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\ReportDailyOutletRevenueController;
use App\Http\Controllers\ReportWeeklyOutletFbRevenueController;
use App\Http\Controllers\ReportDailyRevenueForecastController;
use App\Http\Controllers\ReportMonthlyFbRevenuePerformanceController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\FoodFloorOrderController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\DataLevelController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\Api\PosOrderController;
use App\Http\Controllers\Api\PosDummySyncController;
use App\Http\Controllers\Api\ClosingShiftController;
use App\Http\Controllers\Api\PosSyncController;
use App\Http\Controllers\Api\PosDesignSyncController;
use App\Http\Controllers\OutletFoodGoodReceiveController;
use App\Http\Controllers\GoodReceiveOutletSupplierController;
use App\Http\Controllers\ManualPointController;
use App\Http\Middleware\ApprovalAppAuth;


// Meta WhatsApp Cloud API webhook (no auth; verified via hub.verify_token / X-Hub-Signature-256)
Route::get('/webhooks/meta/whatsapp', [\App\Http\Controllers\Api\MetaWhatsAppWebhookController::class, 'verify'])
    ->name('api.webhooks.meta.whatsapp.verify');
Route::post('/webhooks/meta/whatsapp', [\App\Http\Controllers\Api\MetaWhatsAppWebhookController::class, 'handle'])
    ->name('api.webhooks.meta.whatsapp');

// Meta Messenger (Facebook Page) & Instagram DM webhooks
Route::get('/webhooks/meta/messenger', [\App\Http\Controllers\Api\MetaMessengerWebhookController::class, 'verify'])
    ->name('api.webhooks.meta.messenger.verify');
Route::post('/webhooks/meta/messenger', [\App\Http\Controllers\Api\MetaMessengerWebhookController::class, 'handle'])
    ->name('api.webhooks.meta.messenger');

// Instagram API with Instagram Login (alur setup YouTube / dashboard Instagram > API setup)
Route::get('/webhooks/meta/instagram', [\App\Http\Controllers\Api\MetaInstagramWebhookController::class, 'verify'])
    ->name('api.webhooks.meta.instagram.verify');
// POST: handler sama dengan Messenger (object=instagram) — hindari sig_invalid terpisah
Route::post('/webhooks/meta/instagram', [\App\Http\Controllers\Api\MetaMessengerWebhookController::class, 'handle'])
    ->name('api.webhooks.meta.instagram');

// Test route for approvers
Route::get('/test-po-ops-approvers', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'getApprovers']);

// Asset Good Receive
Route::get('/asset-good-receives/fetch-po', [\App\Http\Controllers\AssetGoodReceiveController::class, 'fetchPO']);

// Endpoint API untuk Kanban Maintenance Order
Route::get('/maintenance-outlet', [MaintenanceOrderController::class, 'getOutlets']);
Route::get('/ruko', [MaintenanceOrderController::class, 'getRukos']);

// OnlyOffice callback endpoint (API route avoids CSRF middleware)
Route::post('/shared-documents/{id}/callback', [\App\Http\Controllers\SharedDocumentController::class, 'callback'])
    ->name('api.shared-documents.callback');

Route::get('/ruko/test', function() {
    try {
        $rukos = DB::table('tbl_data_ruko')->get();
        return response()->json([
            'success' => true,
            'count' => $rukos->count(),
            'data' => $rukos,
            'table_exists' => DB::getSchemaBuilder()->hasTable('tbl_data_ruko'),
            'columns' => DB::getSchemaBuilder()->getColumnListing('tbl_data_ruko')
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'table_exists' => DB::getSchemaBuilder()->hasTable('tbl_data_ruko')
        ]);
    }
});
Route::get('/maintenance-order', [MaintenanceOrderController::class, 'index']);
Route::patch('/maintenance-order/{id}', [MaintenanceOrderController::class, 'updateStatus']);

// Endpoint API untuk List View Maintenance Order
Route::get('/maintenance-order-list', [MaintenanceOrderController::class, 'listAll']);

// Endpoint API untuk Get Assignable Users (harus di atas route dengan parameter)
Route::get('/maintenance-order/assignable-users', [MaintenanceOrderController::class, 'getAssignableUsers']);

// Endpoint API untuk Maintenance Order Detail
Route::get('/maintenance-order/{id}', [MaintenanceOrderController::class, 'show']);

// Endpoint API untuk Maintenance Order Update
Route::put('/maintenance-order/{id}', [MaintenanceOrderController::class, 'update']);

// Endpoint API untuk Assign Member
Route::post('/maintenance-order/{id}/assign-members', [MaintenanceOrderController::class, 'assignMembers']);

// Endpoint API untuk Remove Member
Route::delete('/maintenance-order/{id}/remove-member/{memberId}', [MaintenanceOrderController::class, 'removeMember']);

// Endpoint API untuk Media
Route::get('/maintenance-order/{id}/media', [MaintenanceOrderController::class, 'getMedia']);

Route::get('/maintenance-labels', [MaintenanceLabelController::class, 'index']);
Route::get('/maintenance-priorities', [MaintenancePriorityController::class, 'index']);
Route::middleware(['auth:web'])->group(function () {
    Route::post('/maintenance-order', [MaintenanceOrderController::class, 'store']);
});
Route::delete('/maintenance-tasks/{id}', [MaintenanceTaskController::class, 'destroy']);
// Maintenance Comment Routes
Route::get('/maintenance-comments/{taskId}', [MaintenanceCommentController::class, 'index']);
Route::get('/maintenance-comments/{taskId}/count', [MaintenanceCommentController::class, 'count']);
Route::post('/maintenance-comments', [MaintenanceCommentController::class, 'store']);
Route::delete('/maintenance-comments/{id}', [MaintenanceCommentController::class, 'destroy']);

// New endpoints
Route::get('/assignable-users', [MaintenanceOrderController::class, 'assignableUsers']);
Route::get('/maintenance-members/{taskId}', [MaintenanceOrderController::class, 'getTaskMembers']);
Route::post('/assign-members', [MaintenanceOrderController::class, 'assignMembers']);

// Action Plan Routes
Route::post('/action-plans', [ActionPlanController::class, 'store']);
Route::get('/action-plans/task/{taskId}', [ActionPlanController::class, 'getByTask']);
Route::delete('/action-plans/media/{mediaId}', [ActionPlanController::class, 'deleteMedia']); 

// Retail Routes
Route::post('/retail', [RetailController::class, 'store']);
Route::get('/retail/task/{taskId}', [RetailController::class, 'getByTask']);
Route::delete('/retail/image/{imageId}/{type}', [RetailController::class, 'deleteImage']); 

// Purchase Order Routes
Route::middleware('auth')->group(function () {
    Route::prefix('maintenance-tasks/{taskId}/purchase-orders')->group(function () {
        Route::get('/', [MaintenancePurchaseOrderController::class, 'index']);
        Route::post('/', [MaintenancePurchaseOrderController::class, 'store']);
        Route::get('/{poId}', [MaintenancePurchaseOrderController::class, 'show']);
        Route::put('/{poId}', [MaintenancePurchaseOrderController::class, 'update']);
        Route::delete('/{poId}', [MaintenancePurchaseOrderController::class, 'destroy']);
    });
    
    // Maintenance PO routes
    Route::post('/maintenance-tasks/{taskId}/purchase-orders/{poId}/approve', [MaintenancePurchaseOrderController::class, 'approve']);

    // Notification routes
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);

    // Evidence routes
    Route::post('/maintenance-evidence', [MaintenanceEvidenceController::class, 'store']);
    Route::get('/maintenance-evidence/{taskId}', [MaintenanceEvidenceController::class, 'show']);
}); 

// Supplier Routes
Route::get('/suppliers', function () {
    return response()->json(DB::table('suppliers')
        ->where('status', 'active')
        ->select('id', 'name')
        ->orderBy('name')
        ->get()
    );
}); 

// Purchase Order Invoice Routes
Route::get('/purchase-orders/{poId}/invoices', [MaintenancePurchaseOrderInvoiceController::class, 'index']);
Route::post('/purchase-orders/{poId}/invoices', [MaintenancePurchaseOrderInvoiceController::class, 'store']);
Route::post('/purchase-orders/{poId}/receive', [MaintenancePurchaseOrderReceiveController::class, 'store']);
Route::get('/purchase-orders/{poId}/receives', [\App\Http\Controllers\MaintenancePurchaseOrderReceiveController::class, 'index']); 

// Dashboard Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard/maintenance', [DashboardController::class, 'index']);
    Route::get('/dashboard/maintenance/filter', [DashboardController::class, 'filter']);
    Route::get('/dashboard/maintenance/report', [\App\Http\Controllers\DashboardController::class, 'exportExcel']);
    Route::get('/maintenance-tasks/{id}/detail', [\App\Http\Controllers\DashboardController::class, 'taskDetail']);
    Route::get('/maintenance-tasks/all', [\App\Http\Controllers\DashboardController::class, 'allTasks']);
    Route::get('/maintenance-tasks/done', [\App\Http\Controllers\DashboardController::class, 'allDoneTasks']);
    Route::get('/maintenance-tasks/leaderboard-done', [\App\Http\Controllers\DashboardController::class, 'doneTasksLeaderboard']);
    Route::get('/maintenance-po-latest', [\App\Http\Controllers\DashboardController::class, 'polatestWithDetail']);
    Route::get('/maintenance-pr-latest', [\App\Http\Controllers\DashboardController::class, 'allPRWithDetail']);
    Route::get('/retail-latest', [\App\Http\Controllers\DashboardController::class, 'allRetailWithDetail']);
    Route::get('/activity-latest', [\App\Http\Controllers\DashboardController::class, 'allActivityWithDetail']);
    Route::get('/overdue-tasks/all', [\App\Http\Controllers\DashboardController::class, 'allOverdueTasks']);
    Route::get('/dashboard/task-completion-stats', [\App\Http\Controllers\DashboardController::class, 'taskCompletionStats']);
    Route::get('/dashboard/task-by-due-date-stats', [\App\Http\Controllers\DashboardController::class, 'taskByDueDateStats']);
    Route::get('/dashboard/maintenance/task-per-member', [\App\Http\Controllers\DashboardController::class, 'taskCountPerMember']);
}); 

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth')->get('/user', [AuthController::class, 'user']);
});

Route::prefix('approval-app')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware([ApprovalAppAuth::class])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'user']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/outlet-food-good-receives', [OutletFoodGoodReceiveController::class, 'apiIndex']);
        Route::get('/outlet-food-good-receives/available-dos', [OutletFoodGoodReceiveController::class, 'availableDOs']);
        Route::get('/outlet-food-good-receives/do-detail/{doId}', [OutletFoodGoodReceiveController::class, 'doDetail']);
        Route::post('/outlet-food-good-receives/resolve-barcode', [OutletFoodGoodReceiveController::class, 'resolveBarcode']);
        Route::get('/outlet-food-good-receives/{id}', [OutletFoodGoodReceiveController::class, 'apiShow']);
        Route::post('/outlet-food-good-receives', [OutletFoodGoodReceiveController::class, 'store']);
        Route::delete('/outlet-food-good-receives/{id}', [OutletFoodGoodReceiveController::class, 'destroy']);

        Route::get('/outlet-supplier-good-receives', [GoodReceiveOutletSupplierController::class, 'apiIndex']);
        Route::get('/outlet-supplier-good-receives/available-ros', [GoodReceiveOutletSupplierController::class, 'apiAvailableROs']);
        Route::get('/outlet-supplier-good-receives/available-dos', [GoodReceiveOutletSupplierController::class, 'apiAvailableDOs']);
        Route::get('/outlet-supplier-good-receives/ro-detail/{roSupplierId}', [GoodReceiveOutletSupplierController::class, 'apiRoDetail']);
        Route::get('/outlet-supplier-good-receives/do-detail/{doId}', [GoodReceiveOutletSupplierController::class, 'apiDoDetail']);
        Route::get('/outlet-supplier-good-receives/{id}', [GoodReceiveOutletSupplierController::class, 'apiShow']);
        Route::post('/outlet-supplier-good-receives', [GoodReceiveOutletSupplierController::class, 'apiStore']);
        Route::delete('/outlet-supplier-good-receives/{id}', [GoodReceiveOutletSupplierController::class, 'destroy']);

        // Food Good Receive serial routes (approval-app token auth)
        Route::get('/food-good-receive/{id}/serial-summary', [\App\Http\Controllers\FoodGoodReceiveController::class, 'serialSummary']);
        Route::get('/food-good-receive-items/{id}/serial-units', [\App\Http\Controllers\FoodGoodReceiveController::class, 'serialUnits']);
        Route::post('/food-good-receive-items/{id}/generate-serials', [\App\Http\Controllers\FoodGoodReceiveController::class, 'generateSerials']);
        Route::get('/food-good-receive-items/{id}/serials', [\App\Http\Controllers\FoodGoodReceiveController::class, 'serialList']);
        Route::delete('/food-good-receive-items/{id}/serials', [\App\Http\Controllers\FoodGoodReceiveController::class, 'rollbackSerials']);

        Route::get('/retail-warehouse-food/{id}/serial-summary', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'serialSummary']);
        Route::get('/retail-warehouse-food-items/{id}/serial-units', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'serialUnits']);
        Route::post('/retail-warehouse-food-items/{id}/generate-serials', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'generateSerials']);
        Route::get('/retail-warehouse-food-items/{id}/serials', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'serialList']);
        Route::delete('/retail-warehouse-food-items/{id}/serials', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'rollbackSerials']);

        // Delivery Order (approval-app — mirror web /delivery-order + /api/packing-list/…)
        Route::get('/delivery-orders', [\App\Http\Controllers\DeliveryOrderController::class, 'apiIndex']);
        Route::get('/delivery-orders/create-data', [\App\Http\Controllers\DeliveryOrderController::class, 'apiCreateData']);
        Route::get('/delivery-orders/{id}/struk', [\App\Http\Controllers\DeliveryOrderController::class, 'strukData'])->whereNumber('id');
        Route::get('/delivery-orders/{id}', [\App\Http\Controllers\DeliveryOrderController::class, 'apiShow'])->whereNumber('id');
        Route::post('/delivery-orders', [\App\Http\Controllers\DeliveryOrderController::class, 'store']);
        Route::delete('/delivery-orders/{id}', [\App\Http\Controllers\DeliveryOrderController::class, 'destroy'])->whereNumber('id');
        Route::get('/packing-list/{id}/items', [\App\Http\Controllers\DeliveryOrderController::class, 'getPackingListItems']);
        Route::post('/delivery-order/validate-serial', [\App\Http\Controllers\DeliveryOrderController::class, 'validateSerial']);
        Route::post('/delivery-order/resolve-scan', [\App\Http\Controllers\DeliveryOrderController::class, 'resolveScan']);

        // MK Production serial routes
        Route::post('/mk-production/{id}/generate-serials', [\App\Http\Controllers\MKProductionController::class, 'generateSerials']);
        Route::get('/mk-production/{id}/serials', [\App\Http\Controllers\MKProductionController::class, 'serialList']);
        Route::get('/mk-production/{id}/serial-summary', [\App\Http\Controllers\MKProductionController::class, 'serialSummary']);
        Route::delete('/mk-production/{id}/serials', [\App\Http\Controllers\MKProductionController::class, 'rollbackSerials']);
        Route::get('/mk-serial/units', [\App\Http\Controllers\MKProductionController::class, 'getSerialUnits']);

        // Butcher Process API + serial routes
        Route::get('/butcher-processes', [\App\Http\Controllers\ButcherProcessController::class, 'apiIndex']);
        Route::get('/butcher-processes/{id}', [\App\Http\Controllers\ButcherProcessController::class, 'apiShow']);
        Route::get('/butcher-processes/{id}/serial-summary', [\App\Http\Controllers\ButcherProcessController::class, 'serialSummary']);
        Route::post('/butcher-process-items/{id}/generate-serials', [\App\Http\Controllers\ButcherProcessController::class, 'generateSerials']);
        Route::get('/butcher-process-items/{id}/serials', [\App\Http\Controllers\ButcherProcessController::class, 'serialList']);
        Route::delete('/butcher-process-items/{id}/serials', [\App\Http\Controllers\ButcherProcessController::class, 'rollbackSerials']);
        Route::get('/butcher-serial/units', [\App\Http\Controllers\ButcherProcessController::class, 'getSerialUnits']);

        // Repack API + serial routes
        Route::get('/repack', [\App\Http\Controllers\RepackController::class, 'apiIndex']);
        Route::get('/repack/create-data', [\App\Http\Controllers\RepackController::class, 'apiCreateData']);
        Route::get('/repack/item-stocks', [\App\Http\Controllers\RepackController::class, 'itemStocks']);
        Route::post('/repack', [\App\Http\Controllers\RepackController::class, 'apiStore']);
        Route::put('/repack/{id}', [\App\Http\Controllers\RepackController::class, 'apiUpdate']);
        Route::delete('/repack/{id}', [\App\Http\Controllers\RepackController::class, 'apiDestroy']);
        Route::get('/repack/{id}', [\App\Http\Controllers\RepackController::class, 'apiShow']);
        Route::get('/repack/{id}/serial-summary', [\App\Http\Controllers\RepackController::class, 'serialSummary']);
        Route::get('/repack/{id}/serials', [\App\Http\Controllers\RepackController::class, 'serialList']);
        Route::delete('/repack/{id}/serials', [\App\Http\Controllers\RepackController::class, 'rollbackSerials']);

        // Item barcode SKU print (desktop print app)
        Route::get('/item-barcode-print/items', [ItemController::class, 'apiItemBarcodePrintIndex']);
        Route::get('/item-barcode-print/items/{id}', [ItemController::class, 'apiItemBarcodePrintShow'])->whereNumber('id');
    });
});

Route::get('/quotes/{dayOfYear}', [QuoteController::class, 'getQuoteByDay']);

Route::get('items/last-price', [\App\Http\Controllers\PurchaseOrderFoodsController::class, 'getLastPrice']);

Route::get('/items/search-for-warehouse-transfer', [ItemController::class, 'searchForWarehouseTransfer']);
Route::get('/items/search-for-outlet-transfer', [ItemController::class, 'searchForOutletTransfer']);
Route::get('/items/search-for-asset-transfer', [ItemController::class, 'searchForAssetTransfer']);
Route::get('/items/search-for-internal-warehouse-transfer', [ItemController::class, 'searchForInternalWarehouseTransfer']);
Route::get('/items/search-for-pr', [ItemController::class, 'searchForPr']);
Route::get('/items/search-for-outlet-stock-adjustment', [ItemController::class, 'searchForOutletStockAdjustment']);
Route::get('/items/{id}/detail', [ApiItemController::class, 'detail']);
Route::get('/warehouse-outlets/by-outlet', function (Request $request) {
    $outlet_id = $request->get('outlet_id');
    
    $warehouse_outlets = DB::table('warehouse_outlets')
        ->where('outlet_id', $outlet_id)
        ->where('status', 'active')
        ->select('id', 'name', 'outlet_id')
        ->orderBy('name')
        ->get();
    
    return response()->json($warehouse_outlets);
});

Route::get('/warehouse-divisions/by-warehouse', function (Request $request) {
    $warehouse_id = $request->get('warehouse_id');
    
    $warehouse_divisions = DB::table('warehouse_division')
        ->where('warehouse_id', $warehouse_id)
        ->where('status', 'active')
        ->select('id', 'name', 'warehouse_id')
        ->orderBy('name')
        ->get();
    
    return response()->json($warehouse_divisions);
});

Route::get('/fo-schedules/check', [\App\Http\Controllers\FOScheduleController::class, 'check']);

Route::get('fo-schedules/outlet-schedules', [\App\Http\Controllers\FOScheduleController::class, 'getOutletSchedules']);

Route::get('/items/by-fo-khusus', [App\Http\Controllers\ItemController::class, 'getByFOKhusus']);

Route::get('/item-schedules/today', [ItemScheduleController::class, 'getTodaySchedules']);

Route::get('/good-receives/autocomplete', [GoodReceiveController::class, 'autocomplete']);
Route::get('/good-receives/{id}/items', function ($id) {
    $items = DB::table('food_good_receive_items as gri')
        ->join('items as i', 'gri.item_id', '=', 'i.id')
        ->join('units as u', 'gri.unit_id', '=', 'u.id')
        ->join('purchase_order_food_items as poi', 'gri.po_item_id', '=', 'poi.id')
        ->select(
            'gri.id',
            'gri.item_id',
            'i.name',
            'i.sku',
            'gri.qty_received',
            'gri.used_qty as sisa_qty',
            'u.name as unit',
            'gri.unit_id',
            'poi.price as po_price',
            'poi.unit_id as po_unit_id',
            'i.small_unit_id',
            'i.small_conversion_qty'
        )
        ->where('gri.good_receive_id', $id)
        ->get();

    return $items;
});

Route::get('/items/autocomplete-pcs', [ItemController::class, 'autocompletePcs']);

Route::post('/mobile/register', [RegisterController::class, 'register']);
Route::post('/mobile/login', [\App\Http\Controllers\Api\MobileAuthController::class, 'login']);

// Approval App Routes (separate from web and member app)
Route::prefix('approval-app')->group(function () {
    // Auth routes (no auth required)
    Route::post('/auth/login', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'login']);
    
    // Protected routes (require auth via remember_token)
    Route::middleware(['approval.app.auth'])->group(function () {
        Route::get('/auth/me', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'me']);
        Route::post('/auth/logout', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'logout']);
        Route::post('/user/upload-banner', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'uploadBanner']);
        Route::post('/user/upload-avatar', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'uploadAvatar']);
        Route::match(['patch', 'post'], '/user/update-profile', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'updateProfile'])
            ->name('api.approval-app.user.update-profile');
        Route::patch('/user/update-password', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'updatePassword'])
            ->name('api.approval-app.user.update-password');
        Route::post('/user/update-signature', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'updateSignature'])
            ->name('api.approval-app.user.update-signature');
        Route::get('/allowed-menus', [\App\Http\Controllers\Mobile\ApprovalApp\AuthController::class, 'getAllowedMenus']);

        // Announcement & Birthday routes for Approval App
        Route::get('/user-announcements', [AnnouncementController::class, 'getUserAnnouncements']);
        Route::get('/announcements', [AnnouncementController::class, 'apiIndex']);
        Route::get('/announcements/create-data', [AnnouncementController::class, 'apiCreateData']);
        Route::post('/announcements', [AnnouncementController::class, 'apiStore']);
        Route::get('/announcements/{id}', [AnnouncementController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/announcements/{id}', [AnnouncementController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/announcements/{id}', [AnnouncementController::class, 'apiDestroy'])->where('id', '[0-9]+');
        Route::post('/announcements/{id}/publish', [AnnouncementController::class, 'apiPublish'])->where('id', '[0-9]+');
        Route::get('/birthdays', [BirthdayController::class, 'getBirthdays']);

        // Warehouse Transfer (Approval App)
        Route::get('/warehouse-transfers', [WarehouseTransferController::class, 'apiIndex']);
        Route::get('/warehouse-transfers/{id}', [WarehouseTransferController::class, 'apiShow']);
        Route::post('/warehouse-transfers/validate-serial', [WarehouseTransferController::class, 'validateSerialForWT']);
        Route::post('/warehouse-transfers', [WarehouseTransferController::class, 'apiStore']);

        // Internal Warehouse Transfer (Approval App - transfer antar gudang dalam 1 outlet)
        Route::get('/internal-warehouse-transfers', [InternalWarehouseTransferController::class, 'apiIndex']);
        Route::get('/internal-warehouse-transfers/create-data', [InternalWarehouseTransferController::class, 'apiCreateData']);
        Route::post('/internal-warehouse-transfers/validate-serial', [InternalWarehouseTransferController::class, 'validateSerialForIWT']);
        Route::get('/internal-warehouse-transfers/{id}', [InternalWarehouseTransferController::class, 'apiShow']);
        Route::post('/internal-warehouse-transfers', [InternalWarehouseTransferController::class, 'apiStore']);

        // Reservations (Approval App - Reservasi)
        Route::get('/reservations', [\App\Http\Controllers\ReservationController::class, 'apiIndex']);
        Route::get('/reservations/create-data', [\App\Http\Controllers\ReservationController::class, 'apiCreateData']);
        Route::get('/reservations/dp-summary', [\App\Http\Controllers\ReservationController::class, 'apiDpSummary']);
        Route::get('/reservations/validate-dp-code', [\App\Http\Controllers\ReservationController::class, 'apiValidateDpCode']);
        Route::get('/reservations/status-by-number', [\App\Http\Controllers\ReservationController::class, 'apiStatusByNumber']);
        Route::post('/reservations/mark-dp-used', [\App\Http\Controllers\ReservationController::class, 'apiMarkDpUsed']);
        Route::get('/reservations/{id}', [\App\Http\Controllers\ReservationController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/reservations', [\App\Http\Controllers\ReservationController::class, 'apiStore']);
        Route::put('/reservations/{id}', [\App\Http\Controllers\ReservationController::class, 'apiUpdate'])->where('id', '[0-9]+');

        // Retail Food (Approval App - Outlet Retail Food)
        Route::get('/retail-food', [\App\Http\Controllers\RetailFoodController::class, 'apiIndex']);
        Route::get('/retail-food/create-data', [\App\Http\Controllers\RetailFoodController::class, 'apiCreateData']);
        Route::get('/retail-food/lookup-rws', [\App\Http\Controllers\RetailFoodController::class, 'lookupRws']);
        Route::get('/retail-food/get-item-units/{itemId}', [\App\Http\Controllers\RetailFoodController::class, 'getItemUnits']);
        Route::get('/retail-food/{id}', [\App\Http\Controllers\RetailFoodController::class, 'apiShow']);
        Route::post('/retail-food', [\App\Http\Controllers\RetailFoodController::class, 'apiStore']);
        Route::post('/retail-food/validate-item-prices', [\App\Http\Controllers\RetailFoodController::class, 'validateItemPrices']);
        Route::delete('/retail-food/{id}', [\App\Http\Controllers\RetailFoodController::class, 'destroy']);

        // Retail Non Food (Approval App - Outlet Retail Non Food)
        Route::get('/retail-non-food', [\App\Http\Controllers\RetailNonFoodController::class, 'apiIndex']);
        Route::get('/retail-non-food/create-data', [\App\Http\Controllers\RetailNonFoodController::class, 'apiCreateData']);
        Route::get('/retail-non-food/category-budgets', [\App\Http\Controllers\RetailNonFoodController::class, 'getCategoryBudgets']);
        Route::get('/retail-non-food/{id}', [\App\Http\Controllers\RetailNonFoodController::class, 'apiShow']);
        Route::post('/retail-non-food', [\App\Http\Controllers\RetailNonFoodController::class, 'apiStore']);
        Route::delete('/retail-non-food/{id}', [\App\Http\Controllers\RetailNonFoodController::class, 'destroy']);

        // Outlet Food Return (Approval App)
        Route::get('/outlet-food-return', [\App\Http\Controllers\OutletFoodReturnController::class, 'apiIndex']);
        Route::get('/outlet-food-return/create-data', [\App\Http\Controllers\OutletFoodReturnController::class, 'apiCreateData']);
        Route::get('/outlet-food-return/get-warehouse-outlets', [\App\Http\Controllers\OutletFoodReturnController::class, 'getWarehouseOutlets']);
        Route::get('/outlet-food-return/get-good-receives', [\App\Http\Controllers\OutletFoodReturnController::class, 'getGoodReceives']);
        Route::get('/outlet-food-return/get-good-receive-items', [\App\Http\Controllers\OutletFoodReturnController::class, 'getGoodReceiveItems']);
        Route::post('/outlet-food-return/validate-serial', [\App\Http\Controllers\OutletFoodReturnController::class, 'validateSerialForOFR']);
        Route::get('/outlet-food-return/{id}', [\App\Http\Controllers\OutletFoodReturnController::class, 'apiShow']);
        Route::post('/outlet-food-return', [\App\Http\Controllers\OutletFoodReturnController::class, 'store']);
        Route::post('/outlet-food-return/{id}/approve', [\App\Http\Controllers\OutletFoodReturnController::class, 'approve']);
        Route::delete('/outlet-food-return/{id}', [\App\Http\Controllers\OutletFoodReturnController::class, 'destroy']);

        // Kelola Return Outlet / Head Office Return (Approval App - hanya Head Office)
        Route::get('/head-office-return', [\App\Http\Controllers\HeadOfficeReturnController::class, 'apiIndex']);
        Route::get('/head-office-return/{id}', [\App\Http\Controllers\HeadOfficeReturnController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/head-office-return/{id}/approve', [\App\Http\Controllers\HeadOfficeReturnController::class, 'approve'])->where('id', '[0-9]+');
        Route::post('/head-office-return/{id}/reject', [\App\Http\Controllers\HeadOfficeReturnController::class, 'reject'])->where('id', '[0-9]+');

        // Outlet Stock Opname (Approval App) — route statis dulu, {id} terakhir dengan constraint numerik
        Route::get('/stock-opnames', [\App\Http\Controllers\StockOpnameController::class, 'apiIndex']);
        Route::get('/stock-opnames/create-data', [\App\Http\Controllers\StockOpnameController::class, 'apiCreateData']);
        Route::get('/stock-opnames/get-inventory-items', [\App\Http\Controllers\StockOpnameController::class, 'apiGetInventoryItems']);
        Route::get('/stock-opnames/approvers', [\App\Http\Controllers\StockOpnameController::class, 'getApprovers']);
        Route::get('/stock-opnames/pending-approvals', [\App\Http\Controllers\StockOpnameController::class, 'getPendingApprovals']);
        Route::get('/stock-opnames/{id}', [\App\Http\Controllers\StockOpnameController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/stock-opnames', [\App\Http\Controllers\StockOpnameController::class, 'apiStore']);
        Route::put('/stock-opnames/{id}', [\App\Http\Controllers\StockOpnameController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/stock-opnames/{id}', [\App\Http\Controllers\StockOpnameController::class, 'destroy'])->where('id', '[0-9]+');
        Route::post('/stock-opnames/{id}/submit-approval', [\App\Http\Controllers\StockOpnameController::class, 'apiSubmitForApproval'])->where('id', '[0-9]+');
        Route::post('/stock-opnames/{id}/approve', [\App\Http\Controllers\StockOpnameController::class, 'apiApprove'])->where('id', '[0-9]+');
        Route::post('/stock-opnames/{id}/process', [\App\Http\Controllers\StockOpnameController::class, 'apiProcess'])->where('id', '[0-9]+');
        Route::post('/stock-opnames/{id}/void', [\App\Http\Controllers\StockOpnameController::class, 'apiVoidCompleted'])->where('id', '[0-9]+');

        // Warehouse Stock Opname (Approval App - Stock Opname Gudang)
        Route::get('/warehouse-stock-opnames', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'apiIndex']);
        Route::get('/warehouse-stock-opnames/create-data', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'apiCreateData']);
        Route::get('/warehouse-stock-opnames/check-divisions', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'checkWarehouseDivisions']);
        Route::get('/warehouse-stock-opnames/get-items', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'getItems']);
        Route::get('/warehouse-stock-opnames/approvers', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'getApprovers']);
        Route::get('/warehouse-stock-opnames/pending-approvals', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'getPendingApprovals']);
        Route::get('/warehouse-stock-opnames/{id}', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/warehouse-stock-opnames', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'apiStore']);
        Route::put('/warehouse-stock-opnames/{id}', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/warehouse-stock-opnames/{id}', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'destroy'])->where('id', '[0-9]+');
        Route::post('/warehouse-stock-opnames/{id}/submit-approval', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'apiSubmitForApproval'])->where('id', '[0-9]+');
        Route::post('/warehouse-stock-opnames/{id}/approve', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'apiApprove'])->where('id', '[0-9]+');
        Route::post('/warehouse-stock-opnames/{id}/process', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'apiProcess'])->where('id', '[0-9]+');

        // CCTV Access Request (Approval App — pending / approve / reject; IT Manager di controller)
        Route::get('/cctv-access-requests/pending-approvals', [\App\Http\Controllers\CctvAccessRequestController::class, 'getPendingApprovals']);
        Route::get('/cctv-access-requests/{id}', [\App\Http\Controllers\CctvAccessRequestController::class, 'show'])->where('id', '[0-9]+');
        Route::post('/cctv-access-requests/{id}/approve', [\App\Http\Controllers\CctvAccessRequestController::class, 'approve'])->where('id', '[0-9]+');
        Route::post('/cctv-access-requests/{id}/reject', [\App\Http\Controllers\CctvAccessRequestController::class, 'reject'])->where('id', '[0-9]+');

        // Ticketing (Approval App — selaras web /tickets)
        Route::get('/tickets/form-options', [\App\Http\Controllers\TicketController::class, 'apiFormOptions']);
        Route::get('/tickets/by-area/{areaId}', [\App\Http\Controllers\TicketController::class, 'getTicketsByArea'])->where('areaId', '[0-9]+');
        Route::get('/tickets/by-outlet', [\App\Http\Controllers\TicketController::class, 'getTicketsByOutlet']);
        Route::get('/tickets', [\App\Http\Controllers\TicketController::class, 'apiIndex']);
        Route::post('/tickets', [\App\Http\Controllers\TicketController::class, 'store']);
        Route::get('/tickets/{id}', [\App\Http\Controllers\TicketController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/tickets/{id}', [\App\Http\Controllers\TicketController::class, 'update'])->where('id', '[0-9]+');
        Route::match(['patch', 'post'], '/tickets/{id}/status', [\App\Http\Controllers\TicketController::class, 'updateStatus'])->where('id', '[0-9]+');
        Route::patch('/tickets/{id}/work-executor-type', [\App\Http\Controllers\TicketController::class, 'updateWorkExecutorType'])->where('id', '[0-9]+');
        Route::patch('/tickets/{id}/vendor-name', [\App\Http\Controllers\TicketController::class, 'updateVendorName'])->where('id', '[0-9]+');
        Route::delete('/tickets/{id}', [\App\Http\Controllers\TicketController::class, 'destroy'])->where('id', '[0-9]+');
        Route::post('/tickets/{id}/assign-team', [\App\Http\Controllers\TicketController::class, 'assignTeam'])->where('id', '[0-9]+');
        Route::post('/tickets/{id}/share-link', [\App\Http\Controllers\TicketController::class, 'generateShareLink'])->where('id', '[0-9]+');
        Route::get('/tickets/{id}/comments', [\App\Http\Controllers\TicketController::class, 'getComments'])->where('id', '[0-9]+');
        Route::post('/tickets/{id}/comments', [\App\Http\Controllers\TicketController::class, 'addComment'])->where('id', '[0-9]+');

        // Daily Report (Approval App — selaras web /daily-report)
        Route::get('/daily-report/create-data', [\App\Http\Controllers\DailyReportController::class, 'apiCreateFormOptions']);
        Route::get('/daily-report/summary-rating', [\App\Http\Controllers\DailyReportController::class, 'getSummaryRating']);
        Route::get('/daily-report/regions', [\App\Http\Controllers\DailyReportController::class, 'getRegions']);
        Route::get('/daily-report/department-ratings', [\App\Http\Controllers\DailyReportController::class, 'getDepartmentRatings']);
        Route::get('/daily-report/ticket-options', [\App\Http\Controllers\DailyReportController::class, 'getTicketOptions']);
        Route::get('/daily-report/areas', [\App\Http\Controllers\DailyReportController::class, 'getAreas']);
        Route::post('/daily-report/upload-documentation', [\App\Http\Controllers\DailyReportController::class, 'uploadDocumentation']);
        Route::get('/daily-report', [\App\Http\Controllers\DailyReportController::class, 'apiIndex']);
        Route::post('/daily-report', [\App\Http\Controllers\DailyReportController::class, 'store']);
        Route::get('/daily-report/{id}', [\App\Http\Controllers\DailyReportController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::delete('/daily-report/{id}', [\App\Http\Controllers\DailyReportController::class, 'destroy'])->where('id', '[0-9]+');
        Route::get('/daily-report/{id}/inspect', [\App\Http\Controllers\DailyReportController::class, 'apiInspect'])->where('id', '[0-9]+');
        Route::get('/daily-report/{id}/post-inspection', [\App\Http\Controllers\DailyReportController::class, 'apiPostInspection'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/auto-save', [\App\Http\Controllers\DailyReportController::class, 'autoSave'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/save-area', [\App\Http\Controllers\DailyReportController::class, 'saveArea'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/skip-area', [\App\Http\Controllers\DailyReportController::class, 'skipArea'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/complete', [\App\Http\Controllers\DailyReportController::class, 'completeReport'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/force-complete', [\App\Http\Controllers\DailyReportController::class, 'forceCompleteReport'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/save-briefing', [\App\Http\Controllers\DailyReportController::class, 'saveBriefing'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/save-productivity', [\App\Http\Controllers\DailyReportController::class, 'saveProductivity'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/save-visit-table', [\App\Http\Controllers\DailyReportController::class, 'saveVisitTable'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/save-summary', [\App\Http\Controllers\DailyReportController::class, 'saveSummary'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/create-ticket', [\App\Http\Controllers\DailyReportController::class, 'createTicketFromConcern'])->where('id', '[0-9]+');
        Route::get('/daily-report/{id}/comments', [\App\Http\Controllers\DailyReportCommentController::class, 'index'])->where('id', '[0-9]+');
        Route::post('/daily-report/{id}/comments', [\App\Http\Controllers\DailyReportCommentController::class, 'store'])->where('id', '[0-9]+');
        Route::put('/daily-report/comments/{id}', [\App\Http\Controllers\DailyReportCommentController::class, 'update'])->where('id', '[0-9]+');
        Route::delete('/daily-report/comments/{id}', [\App\Http\Controllers\DailyReportCommentController::class, 'destroy'])->where('id', '[0-9]+');

        // IT Work Report (Approval App — selaras web /it-work-reports)
        Route::get('/it-work-reports/create-data', [\App\Http\Controllers\ItWorkReportController::class, 'apiCreateData']);
        Route::get('/it-work-reports/search-tickets', [\App\Http\Controllers\ItWorkReportController::class, 'searchTickets']);
        Route::get('/it-work-reports/reverse-geocode', [\App\Http\Controllers\ItWorkReportController::class, 'reverseGeocode']);
        Route::get('/it-work-reports', [\App\Http\Controllers\ItWorkReportController::class, 'apiIndex']);
        Route::post('/it-work-reports', [\App\Http\Controllers\ItWorkReportController::class, 'apiStore']);
        Route::get('/it-work-reports/{id}', [\App\Http\Controllers\ItWorkReportController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/it-work-reports/{id}', [\App\Http\Controllers\ItWorkReportController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/it-work-reports/{id}', [\App\Http\Controllers\ItWorkReportController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Logbook Driver (Approval App — selaras web /logbook-drivers)
        Route::get('/logbook-drivers/create-data', [\App\Http\Controllers\LogbookDriverController::class, 'apiCreateData']);
        Route::get('/logbook-drivers', [\App\Http\Controllers\LogbookDriverController::class, 'apiIndex']);
        Route::post('/logbook-drivers', [\App\Http\Controllers\LogbookDriverController::class, 'apiStore']);
        Route::get('/logbook-drivers/{id}', [\App\Http\Controllers\LogbookDriverController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/logbook-drivers/{id}', [\App\Http\Controllers\LogbookDriverController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/logbook-drivers/{id}', [\App\Http\Controllers\LogbookDriverController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // QA2 Audits (Approval App — selaras web /qa2-audits)
        Route::get('/qa2-audits/create-data', [\App\Http\Controllers\Qa2AuditController::class, 'apiCreateData']);
        Route::get('/qa2-audits/report-summary', [\App\Http\Controllers\Qa2AuditController::class, 'apiReportSummary']);
        Route::get('/qa2-audits/cap-approvals/pending', [\App\Http\Controllers\Qa2AuditController::class, 'getPendingCapApprovals']);
        Route::get('/qa2-audits', [\App\Http\Controllers\Qa2AuditController::class, 'apiIndex']);
        Route::post('/qa2-audits', [\App\Http\Controllers\Qa2AuditController::class, 'apiStore']);
        Route::get('/qa2-audits/{id}', [\App\Http\Controllers\Qa2AuditController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::get('/qa2-audits/{id}/cap-approval-details', [\App\Http\Controllers\Qa2AuditController::class, 'getCapApprovalDetails'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/submit-cap', [\App\Http\Controllers\Qa2AuditController::class, 'submitCapForApproval'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/cap-approve', [\App\Http\Controllers\Qa2AuditController::class, 'approveCap'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/cap-reject', [\App\Http\Controllers\Qa2AuditController::class, 'rejectCap'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/save-draft', [\App\Http\Controllers\Qa2AuditController::class, 'saveDraft'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/update-auditees', [\App\Http\Controllers\Qa2AuditController::class, 'updateAuditees'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/submit', [\App\Http\Controllers\Qa2AuditController::class, 'apiSubmit'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/share-link', [\App\Http\Controllers\Qa2AuditController::class, 'generateShareLink'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/save-cap', [\App\Http\Controllers\Qa2AuditController::class, 'saveCap'])->where('id', '[0-9]+');
        Route::post('/qa2-audits/{id}/items/{itemId}/media', [\App\Http\Controllers\Qa2AuditController::class, 'uploadItemMedia'])->where('id', '[0-9]+')->where('itemId', '[0-9]+');
        Route::delete('/qa2-audits/{id}/items/{itemId}/media/{mediaId}', [\App\Http\Controllers\Qa2AuditController::class, 'deleteItemMedia'])->where('id', '[0-9]+')->where('itemId', '[0-9]+')->where('mediaId', '[0-9]+');
        Route::post('/qa2-audits/{id}/caps/{capId}/media', [\App\Http\Controllers\Qa2AuditController::class, 'uploadCapMedia'])->where('id', '[0-9]+')->where('capId', '[0-9]+');
        Route::delete('/qa2-audits/{id}', [\App\Http\Controllers\Qa2AuditController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Members (Approval App — selaras web /members)
        Route::get('/members', [\App\Http\Controllers\MemberController::class, 'apiIndex']);
        Route::get('/members/create-data', [\App\Http\Controllers\MemberController::class, 'apiCreateData']);
        Route::post('/members', [\App\Http\Controllers\MemberController::class, 'apiStore']);
        Route::get('/members/{id}', [\App\Http\Controllers\MemberController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/members/{id}', [\App\Http\Controllers\MemberController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/members/{id}', [\App\Http\Controllers\MemberController::class, 'apiDestroy'])->where('id', '[0-9]+');
        Route::patch('/members/{id}/toggle-status', [\App\Http\Controllers\MemberController::class, 'apiToggleStatus'])->where('id', '[0-9]+');
        Route::patch('/members/{id}/verify-email', [\App\Http\Controllers\MemberController::class, 'apiVerifyEmail'])->where('id', '[0-9]+');
        Route::post('/members/verify-all-unverified', [\App\Http\Controllers\MemberController::class, 'apiVerifyAllUnverified']);
        Route::patch('/members/{id}/change-password', [\App\Http\Controllers\MemberController::class, 'apiChangePassword'])->where('id', '[0-9]+');
        Route::get('/members/{id}/transactions', [\App\Http\Controllers\MemberController::class, 'getTransactions'])->where('id', '[0-9]+');
        Route::get('/members/{id}/preferences', [\App\Http\Controllers\MemberController::class, 'getPreferences'])->where('id', '[0-9]+');
        Route::get('/members/{id}/voucher-timeline', [\App\Http\Controllers\MemberController::class, 'getVoucherTimeline'])->where('id', '[0-9]+');

        // Guest Comment OCR (Approval App — selaras web /guest-comment-forms)
        Route::get('/guest-comment-forms/meta', [\App\Http\Controllers\GuestCommentFormApiController::class, 'meta']);
        Route::get('/guest-comment-forms/gsi-dashboard', [\App\Http\Controllers\GuestCommentFormApiController::class, 'gsiDashboard']);
        Route::get('/guest-comment-forms', [\App\Http\Controllers\GuestCommentFormApiController::class, 'index']);
        Route::post('/guest-comment-forms', [\App\Http\Controllers\GuestCommentFormApiController::class, 'store']);
        Route::get('/guest-comment-forms/{guest_comment_form}', [\App\Http\Controllers\GuestCommentFormApiController::class, 'show']);
        Route::put('/guest-comment-forms/{guest_comment_form}', [\App\Http\Controllers\GuestCommentFormApiController::class, 'update']);
        Route::delete('/guest-comment-forms/{guest_comment_form}', [\App\Http\Controllers\GuestCommentFormApiController::class, 'destroy']);

        // Manual Point Injection (Approval App — selaras web /manual-point)
        Route::get('/manual-point/create-data', [ManualPointController::class, 'apiCreateData']);
        Route::get('/manual-point/search-members', [ManualPointController::class, 'apiSearchMembers']);
        Route::get('/manual-point', [ManualPointController::class, 'apiIndex']);
        Route::post('/manual-point', [ManualPointController::class, 'apiStore']);
        Route::get('/manual-point/{id}', [ManualPointController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::delete('/manual-point/{id}', [ManualPointController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Scrapper Google Review (Approval App — native mobile support)
        Route::get('/google-review/workspace', [\App\Http\Controllers\GoogleReviewController::class, 'apiWorkspace']);
        Route::get('/google-review/outlets', [\App\Http\Controllers\GoogleReviewController::class, 'apiOutlets']);
        Route::post('/google-review/fetch', [\App\Http\Controllers\GoogleReviewController::class, 'scrapeReviews']);
        Route::post('/google-review/fetch-apify', [\App\Http\Controllers\GoogleReviewController::class, 'scrapeReviewsApify']);
        Route::get('/google-review/apify/items', [\App\Http\Controllers\GoogleReviewController::class, 'apifyItems']);
        Route::get('/google-review/apify/export', [\App\Http\Controllers\GoogleReviewController::class, 'exportApify']);
        Route::get('/google-review/scraped-reviews', [\App\Http\Controllers\GoogleReviewController::class, 'getScrapedReviews']);
        Route::get('/google-review/dashboard/drilldown/export', [\App\Http\Controllers\GoogleReviewController::class, 'dashboardDrilldownExport']);
        Route::get('/google-review/dashboard/drilldown', [\App\Http\Controllers\GoogleReviewController::class, 'dashboardDrilldown']);
        Route::get('/google-review/manual', [\App\Http\Controllers\GoogleReviewController::class, 'apiManualIndex']);
        Route::post('/google-review/manual', [\App\Http\Controllers\GoogleReviewController::class, 'manualStore']);
        Route::put('/google-review/manual/{id}', [\App\Http\Controllers\GoogleReviewController::class, 'manualUpdate'])->where('id', '[0-9]+');
        Route::delete('/google-review/manual/{id}', [\App\Http\Controllers\GoogleReviewController::class, 'manualDestroy'])->where('id', '[0-9]+');
        Route::post('/google-review/instagram/sync-posts', [\App\Http\Controllers\InstagramReviewController::class, 'syncPosts']);
        Route::post('/google-review/instagram/sync-comments', [\App\Http\Controllers\InstagramReviewController::class, 'syncComments']);
        Route::get('/google-review/instagram/progress', [\App\Http\Controllers\InstagramReviewController::class, 'progress']);
        Route::get('/google-review/instagram/stats', [\App\Http\Controllers\InstagramReviewController::class, 'stats']);
        Route::get('/google-review/instagram/recent-posts', [\App\Http\Controllers\InstagramReviewController::class, 'recentPosts']);
        Route::get('/google-review/ai/reports', [\App\Http\Controllers\GoogleReviewController::class, 'apiAiReportsIndex']);
        Route::post('/google-review/ai/reports', [\App\Http\Controllers\GoogleReviewController::class, 'aiReportStore']);
        Route::get('/google-review/ai/reports/{id}/export', [\App\Http\Controllers\GoogleReviewController::class, 'aiReportExport'])->where('id', '[0-9]+');
        Route::get('/google-review/ai/reports/{id}', [\App\Http\Controllers\GoogleReviewController::class, 'apiAiReportShow'])->where('id', '[0-9]+');
        Route::get('/google-review/ai/reports/{id}/status', [\App\Http\Controllers\GoogleReviewController::class, 'aiReportStatus'])->where('id', '[0-9]+');
        Route::put('/google-review/ai/items/{itemId}/severity', [\App\Http\Controllers\GoogleReviewController::class, 'updateItemSeverity'])->where('itemId', '[0-9]+');
        Route::put('/google-review/ai/items/{itemId}/classification', [\App\Http\Controllers\GoogleReviewController::class, 'updateItemClassification'])->where('itemId', '[0-9]+');

        // Outlet Transfer (Approval App / Pindah Outlet)
        Route::get('/outlet-transfers', [OutletTransferController::class, 'apiIndex']);
        Route::get('/outlet-transfers/pending-approvals', [OutletTransferController::class, 'getPendingApprovals']);
        Route::get('/outlet-transfers/create-data', [OutletTransferController::class, 'apiCreateData']);
        Route::get('/outlet-transfers/{id}', [OutletTransferController::class, 'apiShow']);
        Route::post('/outlet-transfers', [OutletTransferController::class, 'apiStore']);
        Route::post('/outlet-transfers/validate-serial', [OutletTransferController::class, 'validateSerialForTransfer']);
        Route::post('/outlet-transfers/{id}/submit', [OutletTransferController::class, 'submit']);
        Route::post('/outlet-transfers/{id}/approve', [OutletTransferController::class, 'apiApprove']);
        Route::get('/outlet-transfer/approvers', [OutletTransferController::class, 'getApprovers']);

        // Report Invoice Outlet (Approval App - Laporan Invoice Outlet)
        Route::get('/report-invoice-outlet', [\App\Http\Controllers\OutletPaymentController::class, 'apiReportInvoiceOutlet']);
        Route::get('/report/item-engineering', [\App\Http\Controllers\Report\EngineeringReportController::class, 'reportItemEngineering']);
        Route::get('/report/item-engineering-breakdown', [\App\Http\Controllers\Report\EngineeringReportController::class, 'reportItemEngineeringBreakdown']);

        // Stock Cut (Approval App - Potong Stock)
        Route::get('/stock-cut/form-data', [\App\Http\Controllers\StockCutController::class, 'apiFormData']);
        Route::get('/stock-cut/logs', [\App\Http\Controllers\StockCutController::class, 'getLogs']);
        Route::get('/stock-cut/variance-report', [\App\Http\Controllers\StockCutController::class, 'getVarianceReport']);
        Route::post('/stock-cut/variance-report/bulk-adjust', [\App\Http\Controllers\StockCutController::class, 'bulkAdjustVariance']);
        Route::post('/stock-cut/variance-report/bulk-rollback-adjust', [\App\Http\Controllers\StockCutController::class, 'bulkRollbackVarianceAdjust']);
        Route::post('/stock-cut/variance-report/{id}/adjust', [\App\Http\Controllers\StockCutController::class, 'adjustVariance'])->where('id', '[0-9]+');
        Route::post('/stock-cut/variance-report/{id}/rollback-adjust', [\App\Http\Controllers\StockCutController::class, 'rollbackVarianceAdjust'])->where('id', '[0-9]+');
        Route::post('/stock-cut/check-status', [\App\Http\Controllers\StockCutController::class, 'checkStockCutStatus']);
        Route::post('/stock-cut/status', [\App\Http\Controllers\StockCutController::class, 'status']);
        Route::post('/stock-cut/cek-kebutuhan', [\App\Http\Controllers\StockCutController::class, 'cekKebutuhanStockV2']);
        Route::post('/stock-cut/engineering', [\App\Http\Controllers\StockCutController::class, 'engineering']);
        Route::get('/stock-cut/menu-cost', [\App\Http\Controllers\StockCutController::class, 'calculateMenuCost']);
        Route::post('/stock-cut/dispatch', [\App\Http\Controllers\StockCutController::class, 'dispatchStockCut']);
        Route::post('/stock-cut/fix-data', [\App\Http\Controllers\StockCutController::class, 'fixStockCutData']);
        Route::delete('/stock-cut/{id}', [\App\Http\Controllers\StockCutController::class, 'rollback'])->where('id', '[0-9]+');

        // Floor Order (Approval App)
        Route::get('/floor-orders/approvers', [FoodFloorOrderController::class, 'getApprovers']);
        Route::get('/floor-orders', [FoodFloorOrderController::class, 'apiIndex']);
        Route::get('/floor-orders/check-exists', [FoodFloorOrderController::class, 'checkExists']);
        Route::get('/floor-orders/forecast-budget', [FoodFloorOrderController::class, 'forecastBudgetVsInput']);
        Route::get('/floor-orders/supplier-available', [FoodFloorOrderController::class, 'supplierAvailable']);
        Route::get('/floor-orders/{id}', [FoodFloorOrderController::class, 'apiShow']);
        Route::post('/floor-orders', [FoodFloorOrderController::class, 'store']);
        Route::put('/floor-orders/{id}', [FoodFloorOrderController::class, 'update']);
        Route::delete('/floor-orders/{id}', [FoodFloorOrderController::class, 'destroy']);
        Route::post('/floor-orders/{id}/submit', [FoodFloorOrderController::class, 'submit']);
        Route::get('/floor-orders/{id}/export-pdf', [FoodFloorOrderController::class, 'exportPdf']);

        // Categories (Master Data - Approval App)
        Route::get('/categories', [CategoryController::class, 'apiIndex']);
        Route::get('/categories/create-data', [CategoryController::class, 'apiCreateData']);
        Route::get('/categories/{id}', [CategoryController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/categories', [CategoryController::class, 'apiStore']);
        Route::put('/categories/{id}', [CategoryController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::patch('/categories/{id}/toggle-status', [CategoryController::class, 'apiToggleStatus'])->where('id', '[0-9]+');
        Route::delete('/categories/{id}', [CategoryController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Sub Categories (Master Data - Approval App)
        Route::get('/sub-categories', [SubCategoryController::class, 'apiIndex']);
        Route::get('/sub-categories/create-data', [SubCategoryController::class, 'apiCreateData']);
        Route::get('/sub-categories/{id}', [SubCategoryController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/sub-categories', [SubCategoryController::class, 'apiStore']);
        Route::put('/sub-categories/{id}', [SubCategoryController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::patch('/sub-categories/{id}/toggle-status', [SubCategoryController::class, 'apiToggleStatus'])->where('id', '[0-9]+');
        Route::delete('/sub-categories/{id}', [SubCategoryController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Units (Master Data - Approval App)
        Route::get('/units', [UnitController::class, 'apiIndex']);
        Route::get('/units/{id}', [UnitController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/units', [UnitController::class, 'apiStore']);
        Route::put('/units/{id}', [UnitController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::patch('/units/{id}/toggle-status', [UnitController::class, 'apiToggleStatus'])->where('id', '[0-9]+');
        Route::delete('/units/{id}', [UnitController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Data Level (Master Data - Approval App)
        Route::get('/data-levels', [DataLevelController::class, 'apiIndex']);
        Route::get('/data-levels/{id}', [DataLevelController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/data-levels', [DataLevelController::class, 'apiStore']);
        Route::put('/data-levels/{id}', [DataLevelController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::patch('/data-levels/{id}/toggle-status', [DataLevelController::class, 'apiToggleStatus'])->where('id', '[0-9]+');
        Route::delete('/data-levels/{id}', [DataLevelController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Jabatan (Master Data - Approval App)
        Route::get('/jabatans', [JabatanController::class, 'apiIndex']);
        Route::get('/jabatans/create-data', [JabatanController::class, 'apiCreateData']);
        Route::get('/jabatans/{id}', [JabatanController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/jabatans', [JabatanController::class, 'apiStore']);
        Route::put('/jabatans/{id}', [JabatanController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::patch('/jabatans/{id}/toggle-status', [JabatanController::class, 'apiToggleStatus'])->where('id', '[0-9]+');
        Route::delete('/jabatans/{id}', [JabatanController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Items (Master Data - Approval App)
        Route::get('/items', [ItemController::class, 'apiIndex']);
        Route::get('/items/create-data', [ItemController::class, 'apiCreateData']);
        Route::get('/items/{id}', [ItemController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/items', [ItemController::class, 'apiStore']);
        Route::put('/items/{id}', [ItemController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::patch('/items/{id}/toggle-status', [ItemController::class, 'apiToggleStatus'])->where('id', '[0-9]+');
        Route::delete('/items/{id}', [ItemController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Outlet Inventory Stock Position (Approval App)
        Route::get('/outlet-inventory/stock-position', [
            \App\Http\Controllers\OutletInventoryReportController::class,
            'apiStockPosition'
        ]);
        Route::get('/outlet-inventory/stock-card/detail', [
            \App\Http\Controllers\OutletInventoryReportController::class,
            'apiStockCardDetail'
        ]);
        Route::get('/outlet-inventory/stock-card', [
            \App\Http\Controllers\OutletInventoryReportController::class,
            'apiStockCard'
        ]);
        Route::get('/outlet-inventory/stock-card/items', [
            \App\Http\Controllers\OutletInventoryReportController::class,
            'apiStockCardItems'
        ]);
        Route::get('/outlet-inventory/warehouse-outlets', [
            \App\Http\Controllers\OutletInventoryReportController::class,
            'apiWarehouseOutlets'
        ]);
        Route::get('/outlet-inventory/stock', function (Request $request) {
            $item_id = $request->get('item_id');
            $warehouse_outlet_id = $request->get('warehouse_outlet_id');
            if (!$item_id || !$warehouse_outlet_id) {
                return response()->json(['qty_small' => 0, 'qty_medium' => 0, 'qty_large' => 0, 'unit_small' => '', 'unit_medium' => '', 'unit_large' => ''], 400);
            }
            $stock = DB::table('outlet_food_inventory_stocks as ofis')
                ->join('outlet_food_inventory_items as ofii', 'ofis.inventory_item_id', '=', 'ofii.id')
                ->join('items as i', 'ofii.item_id', '=', 'i.id')
                ->leftJoin('units as u_small', 'i.small_unit_id', '=', 'u_small.id')
                ->leftJoin('units as u_medium', 'i.medium_unit_id', '=', 'u_medium.id')
                ->leftJoin('units as u_large', 'i.large_unit_id', '=', 'u_large.id')
                ->where('ofii.item_id', $item_id)
                ->where('ofis.warehouse_outlet_id', $warehouse_outlet_id)
                ->select(
                    'ofis.qty_small', 'ofis.qty_medium', 'ofis.qty_large',
                    'ofis.last_cost_small', 'ofis.last_cost_medium', 'ofis.last_cost_large',
                    'u_small.name as unit_small', 'u_medium.name as unit_medium', 'u_large.name as unit_large',
                    'i.small_conversion_qty', 'i.medium_conversion_qty'
                )
                ->first();
            if (!$stock) {
                return response()->json([
                    'qty_small' => 0, 'qty_medium' => 0, 'qty_large' => 0,
                    'unit_small' => '', 'unit_medium' => '', 'unit_large' => '',
                    'small_conversion_qty' => 1, 'medium_conversion_qty' => 1,
                ]);
            }
            return response()->json((array) $stock);
        });

        // Outlet Stock Adjustment (Approval App)
        Route::get('/outlet-food-inventory-adjustments', [
            \App\Http\Controllers\OutletFoodInventoryAdjustmentController::class,
            'apiIndex'
        ]);
        Route::get('/outlet-food-inventory-adjustments/{id}', [
            \App\Http\Controllers\OutletFoodInventoryAdjustmentController::class,
            'apiShow'
        ]);
        Route::post('/outlet-food-inventory-adjustments', [
            \App\Http\Controllers\OutletFoodInventoryAdjustmentController::class,
            'apiStore'
        ]);
        Route::post('/outlet-food-inventory-adjustment/validate-items', [
            \App\Http\Controllers\OutletFoodInventoryAdjustmentController::class,
            'validateAdjustmentItems'
        ]);
        Route::get('/outlet-food-inventory-adjustment/warehouse-outlets', [
            \App\Http\Controllers\OutletFoodInventoryAdjustmentController::class,
            'getWarehouseOutlets'
        ]);
        Route::get('/outlet-food-inventory-adjustment/approvers', [
            \App\Http\Controllers\OutletFoodInventoryAdjustmentController::class,
            'getApprovers'
        ]);

        // Outlet WIP Production (approval app)
        Route::get('/outlet-wip', [\App\Http\Controllers\OutletWIPController::class, 'apiIndex']);
        Route::get('/outlet-wip/create-data', [\App\Http\Controllers\OutletWIPController::class, 'apiCreateData']);
        Route::post('/outlet-wip/bom', [\App\Http\Controllers\OutletWIPController::class, 'getBomAndStock']);
        Route::post('/outlet-wip', [\App\Http\Controllers\OutletWIPController::class, 'store']);
        Route::post('/outlet-wip/store-and-submit', [\App\Http\Controllers\OutletWIPController::class, 'storeAndSubmit']);
        Route::post('/outlet-wip/{id}/submit', [\App\Http\Controllers\OutletWIPController::class, 'submit']);
        Route::get('/outlet-wip/{id}', [\App\Http\Controllers\OutletWIPController::class, 'apiShow']);
        Route::delete('/outlet-wip/{id}', [\App\Http\Controllers\OutletWIPController::class, 'destroy']);
        Route::get('/outlet-wip-report', [\App\Http\Controllers\OutletWIPController::class, 'apiReport']);

        // Upselling Sales Achievement (mobile app)
        Route::get('/upselling-sales-achievement', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'apiIndex']);
        Route::get('/upselling-sales-achievement/create-data/{id?}', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'apiCreateData'])->where('id', '[0-9]+');
        Route::get('/upselling-sales-achievement/search-items', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'apiSearchItems']);
        Route::post('/upselling-sales-achievement', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'apiStore']);
        Route::post('/upselling-sales-achievement/{id}/duplicate', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'apiDuplicate'])->where('id', '[0-9]+');
        Route::get('/upselling-sales-achievement/{id}', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/upselling-sales-achievement/{id}', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/upselling-sales-achievement/{id}', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Employee Coaching (mobile app)
        Route::get('/employee-coaching', [\App\Http\Controllers\EmployeeCoachingController::class, 'apiIndex']);
        Route::get('/employee-coaching/create-data/{id?}', [\App\Http\Controllers\EmployeeCoachingController::class, 'apiCreateData'])->where('id', '[0-9]+');
        Route::get('/employee-coaching/search-employees', [\App\Http\Controllers\EmployeeCoachingController::class, 'apiSearchEmployees']);
        Route::post('/employee-coaching', [\App\Http\Controllers\EmployeeCoachingController::class, 'apiStore']);
        Route::get('/employee-coaching/{id}', [\App\Http\Controllers\EmployeeCoachingController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/employee-coaching/{id}', [\App\Http\Controllers\EmployeeCoachingController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/employee-coaching/{id}', [\App\Http\Controllers\EmployeeCoachingController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // F&B Product Calibration (mobile app)
        Route::get('/fb-product-calibration', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiIndex']);
        Route::get('/fb-product-calibration/create-data/{id?}', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiCreateData'])->where('id', '[0-9]+');
        Route::get('/fb-product-calibration/search-conductors', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiSearchConductors']);
        Route::get('/fb-product-calibration/search-participants', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiSearchParticipants']);
        Route::get('/fb-product-calibration/search-products', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiSearchProducts']);
        Route::post('/fb-product-calibration', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiStore']);
        Route::get('/fb-product-calibration/{id}/conduct-data', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiConductData'])->where('id', '[0-9]+');
        Route::post('/fb-product-calibration/{id}/conduct', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiStoreConduct'])->where('id', '[0-9]+');
        Route::get('/fb-product-calibration/{id}', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/fb-product-calibration/{id}', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/fb-product-calibration/{id}', [\App\Http\Controllers\FbProductCalibrationController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // F&B Product Calibration Report (mobile app)
        Route::get('/fb-product-calibration-report/filters', [\App\Http\Controllers\Report\FbProductCalibrationReportController::class, 'apiFilters']);
        Route::get('/fb-product-calibration-report', [\App\Http\Controllers\Report\FbProductCalibrationReportController::class, 'apiReport']);
        Route::get('/fb-product-calibration-report/export', [\App\Http\Controllers\Report\FbProductCalibrationReportController::class, 'apiExport']);

        // NPD Service Calibration (mobile app)
        Route::get('/npd-service-calibration', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiIndex']);
        Route::get('/npd-service-calibration/create-data/{id?}', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiCreateData'])->where('id', '[0-9]+');
        Route::get('/npd-service-calibration/search-conductors', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiSearchConductors']);
        Route::get('/npd-service-calibration/search-participants', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiSearchParticipants']);
        Route::get('/npd-service-calibration/search-products', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiSearchProducts']);
        Route::post('/npd-service-calibration', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiStore']);
        Route::get('/npd-service-calibration/{id}/conduct-data', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiConductData'])->where('id', '[0-9]+');
        Route::post('/npd-service-calibration/{id}/conduct', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiStoreConduct'])->where('id', '[0-9]+');
        Route::get('/npd-service-calibration/{id}', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/npd-service-calibration/{id}', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/npd-service-calibration/{id}', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // NPD Service Calibration Report (mobile app)
        Route::get('/npd-service-calibration-report/filters', [\App\Http\Controllers\Report\NpdServiceCalibrationReportController::class, 'apiFilters']);
        Route::get('/npd-service-calibration-report', [\App\Http\Controllers\Report\NpdServiceCalibrationReportController::class, 'apiReport']);
        Route::get('/npd-service-calibration-report/export', [\App\Http\Controllers\Report\NpdServiceCalibrationReportController::class, 'apiExport']);

        // NPD Plan & Report (mobile app)
        Route::get('/npd-plan-report', [\App\Http\Controllers\NpdPlanReportController::class, 'apiIndex']);
        Route::get('/npd-plan-report/pending-approvals', [\App\Http\Controllers\NpdPlanReportController::class, 'apiPendingApprovals']);
        Route::get('/npd-plan-report/search-approvers', [\App\Http\Controllers\NpdPlanReportController::class, 'apiSearchApprovers']);
        Route::get('/npd-plan-report/create-data/{id?}', [\App\Http\Controllers\NpdPlanReportController::class, 'apiCreateData'])->where('id', '[0-9]+');
        Route::post('/npd-plan-report', [\App\Http\Controllers\NpdPlanReportController::class, 'apiStore']);
        Route::get('/npd-plan-report/{id}', [\App\Http\Controllers\NpdPlanReportController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/npd-plan-report/{id}', [\App\Http\Controllers\NpdPlanReportController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/npd-plan-report/{id}', [\App\Http\Controllers\NpdPlanReportController::class, 'apiDestroy'])->where('id', '[0-9]+');
        Route::post('/npd-plan-report/{id}/approve', [\App\Http\Controllers\NpdPlanReportController::class, 'apiApprove'])->where('id', '[0-9]+');

        // NPD Plan & Report — Laporan (mobile app)
        Route::get('/npd-plan-report-report/filters', [\App\Http\Controllers\Report\NpdPlanReportReportController::class, 'apiFilters']);
        Route::get('/npd-plan-report-report', [\App\Http\Controllers\Report\NpdPlanReportReportController::class, 'apiReport']);
        Route::get('/npd-plan-report-report/export', [\App\Http\Controllers\Report\NpdPlanReportReportController::class, 'apiExport']);

        // Competitor Benchmark Report (mobile app)
        Route::get('/competitor-benchmark-report', [\App\Http\Controllers\CompetitorBenchmarkReportController::class, 'apiIndex']);
        Route::get('/competitor-benchmark-report/search-pic-users', [\App\Http\Controllers\CompetitorBenchmarkReportController::class, 'apiSearchPicUsers']);
        Route::get('/competitor-benchmark-report/create-data/{id?}', [\App\Http\Controllers\CompetitorBenchmarkReportController::class, 'apiCreateData'])->where('id', '[0-9]+');
        Route::post('/competitor-benchmark-report', [\App\Http\Controllers\CompetitorBenchmarkReportController::class, 'apiStore']);
        Route::get('/competitor-benchmark-report/{id}', [\App\Http\Controllers\CompetitorBenchmarkReportController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/competitor-benchmark-report/{id}', [\App\Http\Controllers\CompetitorBenchmarkReportController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/competitor-benchmark-report/{id}', [\App\Http\Controllers\CompetitorBenchmarkReportController::class, 'apiDestroy'])->where('id', '[0-9]+');

        // Competitor Benchmark Report — Laporan (mobile app)
        Route::get('/competitor-benchmark-report-report', [\App\Http\Controllers\Report\CompetitorBenchmarkReportReportController::class, 'apiReport']);
        Route::get('/competitor-benchmark-report-report/export', [\App\Http\Controllers\Report\CompetitorBenchmarkReportReportController::class, 'apiExport']);

        // Employee Onboarding (mobile app)
        Route::get('/employee-onboarding', [\App\Http\Controllers\EmployeeOnboardingController::class, 'apiIndex']);
        Route::get('/employee-onboarding/my-tasks', [\App\Http\Controllers\EmployeeOnboardingController::class, 'apiMyTasks']);
        Route::get('/employee-onboarding/pending-approvals', [\App\Http\Controllers\EmployeeOnboardingController::class, 'apiPendingApprovals']);
        Route::get('/employee-onboarding/search-users', [\App\Http\Controllers\EmployeeOnboardingController::class, 'apiSearchUsers']);
        Route::get('/employee-onboarding/{id}', [\App\Http\Controllers\EmployeeOnboardingController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::post('/employee-onboarding/{id}/items', [\App\Http\Controllers\EmployeeOnboardingController::class, 'apiUpdateItems'])->where('id', '[0-9]+');
        Route::post('/employee-onboarding/{id}/submit-week', [\App\Http\Controllers\EmployeeOnboardingController::class, 'apiSubmitWeek'])->where('id', '[0-9]+');
        Route::post('/employee-onboarding/{id}/approve', [\App\Http\Controllers\EmployeeOnboardingController::class, 'apiApprove'])->where('id', '[0-9]+');

        // SOP Development Completion (mobile app)
        Route::get('/sop-development-completion', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiIndex']);
        Route::get('/sop-development-completion/pending-approvals', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiPendingApprovals']);
        Route::get('/sop-development-completion/search-approvers', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiSearchApprovers']);
        Route::post('/sop-development-completion', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiStore']);
        Route::get('/sop-development-completion/{id}', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiShow'])->where('id', '[0-9]+');
        Route::put('/sop-development-completion/{id}', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiUpdate'])->where('id', '[0-9]+');
        Route::delete('/sop-development-completion/{id}', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiDestroy'])->where('id', '[0-9]+');
        Route::post('/sop-development-completion/{id}/submit-approval', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiSubmitForApproval'])->where('id', '[0-9]+');
        Route::post('/sop-development-completion/{id}/approve', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiApprove'])->where('id', '[0-9]+');
        Route::post('/sop-development-completion/{id}/reject', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiReject'])->where('id', '[0-9]+');
        Route::get('/sop-development-completion/{id}/file', [\App\Http\Controllers\SopDevelopmentCompletionController::class, 'apiServeFile'])->where('id', '[0-9]+');

        // MK Production (mobile app)
        Route::get('/mk-production', [\App\Http\Controllers\MKProductionController::class, 'apiIndex']);
        Route::get('/mk-production/create-data', [\App\Http\Controllers\MKProductionController::class, 'apiCreateData']);
        Route::post('/mk-production/bom', [\App\Http\Controllers\MKProductionController::class, 'getBomAndStock']);
        Route::post('/mk-production', [\App\Http\Controllers\MKProductionController::class, 'store']);
        Route::get('/mk-production/{id}', [\App\Http\Controllers\MKProductionController::class, 'apiShow']);
        Route::delete('/mk-production/{id}', [\App\Http\Controllers\MKProductionController::class, 'destroy']);

        // Penjualan Warehouse Retail (mobile app) - specific routes before {id}
        Route::get('/retail-warehouse-sale', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'apiIndex']);
        Route::get('/retail-warehouse-sale/create-data', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'apiCreate']);
        Route::get('/retail-warehouse-sale/item-price', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'getItemPrice']);
        Route::get('/retail-warehouse-sale/{id}', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'apiShow']);
        Route::delete('/retail-warehouse-sale/{id}', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'apiDestroy']);

        // Penjualan Antar Gudang (Warehouse Sales - mobile app)
        Route::get('/warehouse-sales', [\App\Http\Controllers\WarehouseSaleController::class, 'apiIndex']);
        Route::get('/warehouse-sales/create-data', [\App\Http\Controllers\WarehouseSaleController::class, 'apiCreate']);
        Route::get('/warehouse-sales/item-price', [\App\Http\Controllers\WarehouseSaleController::class, 'getItemPrice']);
        Route::get('/warehouse-sales/search-items', [\App\Http\Controllers\WarehouseSaleController::class, 'apiSearchItems']);
        Route::post('/warehouse-sales/validate-serial', [\App\Http\Controllers\WarehouseSaleController::class, 'validateSerialForWHS']);
        Route::get('/warehouse-sales/{id}', [\App\Http\Controllers\WarehouseSaleController::class, 'apiShow']);
        Route::post('/warehouse-sales', [\App\Http\Controllers\WarehouseSaleController::class, 'apiStore']);
        Route::delete('/warehouse-sales/{id}', [\App\Http\Controllers\WarehouseSaleController::class, 'apiDestroy']);

        // Outlet Rejection (mobile app)
        Route::get('/outlet-rejections', [\App\Http\Controllers\OutletRejectionController::class, 'apiIndex']);
        Route::get('/outlet-rejections/create-data', [\App\Http\Controllers\OutletRejectionController::class, 'apiCreate']);
        Route::get('/outlet-rejections/delivery-orders', [\App\Http\Controllers\OutletRejectionController::class, 'getFilteredDeliveryOrders']);
        Route::get('/outlet-rejections/delivery-order-items', [\App\Http\Controllers\OutletRejectionController::class, 'getDeliveryOrderItems']);
        Route::get('/outlet-rejections/items', [\App\Http\Controllers\OutletRejectionController::class, 'getItems']);
        Route::post('/outlet-rejections/validate-serial', [\App\Http\Controllers\OutletRejectionController::class, 'validateSerialForORJ']);
        Route::get('/outlet-rejections/{id}', [\App\Http\Controllers\OutletRejectionController::class, 'apiShow']);
        Route::post('/outlet-rejections', [\App\Http\Controllers\OutletRejectionController::class, 'apiStore']);
        Route::put('/outlet-rejections/{id}', [\App\Http\Controllers\OutletRejectionController::class, 'apiUpdate']);
        Route::delete('/outlet-rejections/{id}', [\App\Http\Controllers\OutletRejectionController::class, 'apiDestroy']);
        Route::post('/outlet-rejections/{id}/cancel', [\App\Http\Controllers\OutletRejectionController::class, 'apiCancel']);
        Route::post('/outlet-rejections/{id}/submit', [\App\Http\Controllers\OutletRejectionController::class, 'apiSubmit']);

        // Warehouse Retail Food (mobile app)
        Route::get('/retail-warehouse-food', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'apiIndex']);
        Route::get('/retail-warehouse-food/create-data', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'apiCreate']);
        Route::get('/retail-warehouse-food/get-item-units/{itemId}', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'getItemUnits']);
        Route::get('/retail-warehouse-food/{id}', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'apiShow']);
        Route::post('/retail-warehouse-food', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'store']);
        Route::post('/retail-warehouse-sale/validate-serial', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'validateSerialForRWS']);
        Route::post('/retail-warehouse-sale', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'store']);
        Route::post('/retail-warehouse-sale/search-items', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'searchItems']);
        Route::post('/retail-warehouse-sale/search-items-by-name', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'searchItemsByName']);
        Route::post('/retail-warehouse-sale/search-customers', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'searchCustomers']);
        Route::post('/retail-warehouse-sale/store-customer', [\App\Http\Controllers\RetailWarehouseSaleController::class, 'storeCustomer']);

        // Device Token routes for Approval App
        Route::post('/device-token/register', [\App\Http\Controllers\Mobile\ApprovalApp\DeviceTokenController::class, 'register'])->name('api.approval-app.device-token.register');
        Route::post('/device-token/unregister', [\App\Http\Controllers\Mobile\ApprovalApp\DeviceTokenController::class, 'unregister'])->name('api.approval-app.device-token.unregister');
        Route::get('/device-token', [\App\Http\Controllers\Mobile\ApprovalApp\DeviceTokenController::class, 'index'])->name('api.approval-app.device-token.index');
        
        // User PIN routes for Approval App
        Route::get('/user/pins', [\App\Http\Controllers\UserPinController::class, 'indexForApprovalApp']);
        Route::post('/user/pins', [\App\Http\Controllers\UserPinController::class, 'storeForApprovalApp']);
        Route::put('/user/pins/{id}', [\App\Http\Controllers\UserPinController::class, 'updateForApprovalApp']);
        Route::delete('/user/pins/{id}', [\App\Http\Controllers\UserPinController::class, 'destroyForApprovalApp']);
        Route::get('/outlets', [\App\Http\Controllers\UserPinController::class, 'getOutletsForApprovalApp']);
        Route::get('/divisions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getDivisions']);
        
        // OPTIMASI: Single endpoint untuk semua pending approvals (mengurangi API calls dari 15+ menjadi 1)
        Route::get('/pending-approvals/all', [\App\Http\Controllers\PendingApprovalController::class, 'getAllPendingApprovals']);
        Route::post('/pending-approvals/clear-cache', [\App\Http\Controllers\PendingApprovalController::class, 'clearCache']);
        
        // Purchase Requisition routes - using existing controller methods
        // IMPORTANT: Specific routes (without {id}) must be defined BEFORE routes with {id} parameter
        Route::get('/purchase-requisitions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'index']);
        Route::get('/purchase-requisitions/pending-approvals', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getPendingApprovals']);
        Route::get('/purchase-requisitions/categories', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getCategories']);
        Route::get('/purchase-requisitions/approvers', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getApprovers']);
        Route::get('/purchase-requisitions/budget-info', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getBudgetInfo']);
        Route::get('/purchase-requisitions/check-kasbon-period', [\App\Http\Controllers\PurchaseRequisitionController::class, 'checkKasbonPeriod']);
        Route::get('/purchase-requisitions/next-number', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getNextPrNumber']);
        Route::get('/purchase-requisitions/attachments/{attachmentId}/view', [\App\Http\Controllers\PurchaseRequisitionController::class, 'viewAttachmentApi']);
        // Routes with {id} parameter must come after specific routes
        Route::get('/purchase-requisitions/{id}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'show']);
        Route::post('/purchase-requisitions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'store']);
        Route::put('/purchase-requisitions/{id}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'update']);
        Route::delete('/purchase-requisitions/{id}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'destroy']);
        Route::post('/purchase-requisitions/{id}/submit', [\App\Http\Controllers\PurchaseRequisitionController::class, 'submit']);
        Route::get('/purchase-requisitions/{id}/approval-details', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getApprovalDetails']);
        Route::post('/purchase-requisitions/{id}/approve', [\App\Http\Controllers\PurchaseRequisitionController::class, 'approve']);
        Route::post('/purchase-requisitions/{id}/reject', [\App\Http\Controllers\PurchaseRequisitionController::class, 'reject']);
        Route::post('/purchase-requisitions/{id}/comments', [\App\Http\Controllers\PurchaseRequisitionController::class, 'addComment']);
        Route::get('/purchase-requisitions/{id}/comments', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getComments']);
        Route::delete('/purchase-requisitions/{id}/comments/{commentId}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'deleteComment']);
        Route::post('/purchase-requisitions/{id}/attachments', [\App\Http\Controllers\PurchaseRequisitionController::class, 'uploadAttachment']);
        
        Route::get('/po-ops/pending-approvals', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'getPendingApprovals']);
        Route::get('/po-ops/{id}', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'show']);
        Route::post('/po-ops/{id}/approve', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'approve']);
        Route::get('/po-ops/attachments/{attachmentId}/view', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'viewAttachmentApi']);
        
        Route::get('/approval/pending', [\App\Http\Controllers\ApprovalController::class, 'getPendingApprovals']);
        Route::get('/approval/pending-hrd', [\App\Http\Controllers\ApprovalController::class, 'getPendingHrdApprovals']);
        Route::get('/approval/leave-summary', [\App\Http\Controllers\ApprovalController::class, 'getLeaveApprovalSummary']);
        Route::get('/approval/pending-supervisor-queue', [\App\Http\Controllers\ApprovalController::class, 'getPendingSupervisorQueue']);
        Route::get('/approval/{id}', [\App\Http\Controllers\ApprovalController::class, 'getApprovalDetails']);
        Route::post('/approval/{id}/approve', [\App\Http\Controllers\ApprovalController::class, 'approve']);
        Route::post('/approval/{id}/reject', [\App\Http\Controllers\ApprovalController::class, 'reject']);
        Route::post('/approval/{id}/hrd-approve', [\App\Http\Controllers\ApprovalController::class, 'hrdApprove']);
        Route::post('/approval/{id}/hrd-reject', [\App\Http\Controllers\ApprovalController::class, 'hrdReject']);
        
        // API endpoints for Outlet Internal Use / Waste (Category Cost)
        // List, item search, detail, store, store-and-submit, and item units
        Route::get('/outlet-internal-use-waste', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'index']);
        Route::get('/outlet-internal-use-waste/items', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'items']);
        Route::get('/outlet-internal-use-waste/stock-cut-items', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getStockCutItems']);
        Route::get('/outlet-internal-use-waste/search-items-with-stock', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'searchItemsWithStock']);
        Route::get('/outlet-internal-use-waste/search-pos-menus', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'searchPosMenus']);
        Route::get('/outlet-internal-use-waste/menu-modifiers/{itemId}', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getMenuModifiers']);
        Route::get('/outlet-internal-use-waste/{id}', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'show']);
        Route::post('/outlet-internal-use-waste', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'store']);
        Route::post('/outlet-internal-use-waste/store-and-submit', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'storeAndSubmit']);
        Route::post('/outlet-internal-use-waste/{id}/submit', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'submit']);
        Route::delete('/outlet-internal-use-waste/{id}', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'destroy']);
        Route::get('/outlet-internal-use-waste/get-item-units/{id}', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getItemUnits']);
        Route::get('/outlet-internal-use-waste/stock', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getStock']);
        Route::get('/outlet-internal-use-waste/approvers', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getApprovers']);

        // Outlet Revenue Targets (Monthly Target & Daily Forecast) — mirror web OutletRevenueTargetController
        Route::get('/outlet-revenue-targets', [\App\Http\Controllers\OutletRevenueTargetController::class, 'apiIndex']);
        Route::post('/outlet-revenue-targets', [\App\Http\Controllers\OutletRevenueTargetController::class, 'apiStore']);
        Route::post('/outlet-revenue-targets/suggest', [\App\Http\Controllers\OutletRevenueTargetController::class, 'suggest']);
        Route::post('/outlet-revenue-targets/generate-historical', [\App\Http\Controllers\OutletRevenueTargetController::class, 'generateHistorical']);
        Route::get('/outlet-revenue-targets/historical-month-detail', [\App\Http\Controllers\OutletRevenueTargetController::class, 'historicalMonthDetail']);
        Route::get('/company-holidays', [\App\Http\Controllers\CalendarController::class, 'getHolidays']);

        Route::get('/floor-order-vs-forecast', [\App\Http\Controllers\FloorOrderVsForecastReportController::class, 'apiIndex']);
        Route::get('/floor-order-vs-forecast/export', [\App\Http\Controllers\FloorOrderVsForecastReportController::class, 'apiExport']);

        // Marketing Visit Checklist (approval app — mirror web + multipart foto per baris)
        Route::get('/marketing-visit-checklist/create-data', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiCreateData']);
        Route::get('/marketing-visit-checklist', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiIndex']);
        Route::post('/marketing-visit-checklist/draft', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiStoreDraft']);
        Route::post('/marketing-visit-checklist', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiStore']);
        Route::get('/marketing-visit-checklist/{id}', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiShow']);
        Route::post('/marketing-visit-checklist/{id}/autosave', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiAutosave']);
        Route::post('/marketing-visit-checklist/{id}/finalize', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiFinalize']);
        Route::post('/marketing-visit-checklist/{id}/update', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiUpdate']);
        Route::delete('/marketing-visit-checklist/{id}', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'apiDestroy']);

        // Approval-related endpoints (existing)
        Route::get('/outlet-internal-use-waste/approvals/pending', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getPendingApprovals']);
        Route::get('/outlet-internal-use-waste/{id}/approval-details', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getApprovalDetails']);
        Route::post('/outlet-internal-use-waste/{id}/approve', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'approve']);
        Route::post('/outlet-internal-use-waste/{id}/reject', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'reject']);

        // Lost & Breakage (approval-app)
        Route::get('/lost-breakage', [\App\Http\Controllers\LostBreakageController::class, 'index']);
        Route::get('/lost-breakage/items', [\App\Http\Controllers\LostBreakageController::class, 'apiGetAssetItems']);
        Route::get('/lost-breakage/approvers', [\App\Http\Controllers\LostBreakageController::class, 'getApprovers']);
        Route::get('/lost-breakage/item-units/{id}', [\App\Http\Controllers\LostBreakageController::class, 'getItemUnits']);
        Route::get('/lost-breakage/form-meta', [\App\Http\Controllers\LostBreakageController::class, 'apiFormMeta']);
        Route::get('/lost-breakage/replacement-backlog', [\App\Http\Controllers\LostBreakageController::class, 'apiReplacementBacklog']);
        Route::post('/lost-breakage/replacement-backlog/prepare-pr', [\App\Http\Controllers\LostBreakageController::class, 'apiPreparePrFromBacklog']);
        Route::get('/lost-breakage/pending-approvals', [\App\Http\Controllers\LostBreakageController::class, 'getPendingApprovals']);
        Route::get('/lost-breakage/{id}', [\App\Http\Controllers\LostBreakageController::class, 'apiShow']);
        Route::post('/lost-breakage', [\App\Http\Controllers\LostBreakageController::class, 'store']);
        Route::post('/lost-breakage/{id}/submit', [\App\Http\Controllers\LostBreakageController::class, 'submit']);
        Route::post('/lost-breakage/{id}/approve', [\App\Http\Controllers\LostBreakageController::class, 'approve']);
        Route::post('/lost-breakage/{id}/reject', [\App\Http\Controllers\LostBreakageController::class, 'reject']);
        Route::post('/lost-breakage/upload-photo', [\App\Http\Controllers\LostBreakageController::class, 'uploadPhoto']);
        Route::post('/lost-breakage/{headerId}/details/{detailId}/replacements', [\App\Http\Controllers\LostBreakageController::class, 'storeReplacement']);
        Route::delete('/lost-breakage/{id}', [\App\Http\Controllers\LostBreakageController::class, 'destroy']);
        Route::get('/lost-breakage-report', [\App\Http\Controllers\LostBreakageController::class, 'apiReport']);
        Route::get('/lost-breakage-report/details/{id}', [\App\Http\Controllers\LostBreakageController::class, 'reportDetails']);

        // Serial Tracking (approval-app)
        Route::get('/serial-tracking/meta', [\App\Http\Controllers\SerialTrackingController::class, 'apiMeta']);
        Route::get('/serial-tracking/documents', [\App\Http\Controllers\SerialTrackingController::class, 'searchDocuments']);
        Route::get('/serial-tracking/document-serials', [\App\Http\Controllers\SerialTrackingController::class, 'documentSerials']);
        Route::get('/serial-tracking/pending-outlet-receive', [\App\Http\Controllers\SerialTrackingController::class, 'pendingOutletReceive']);
        Route::get('/serial-tracking/gr-reject-logs', [\App\Http\Controllers\SerialTrackingController::class, 'grRejectLogs']);
        Route::get('/serial-tracking/lookup', [\App\Http\Controllers\SerialTrackingController::class, 'lookupSerial']);

        // Outlet Serial Receive (approval-app)
        Route::get('/outlet-serial-receive', [\App\Http\Controllers\OutletSerialReceiveController::class, 'apiIndex']);
        Route::get('/outlet-serial-receive/{id}', [\App\Http\Controllers\OutletSerialReceiveController::class, 'apiShow']);
        Route::post('/outlet-serial-receive/validate-serial', [\App\Http\Controllers\OutletSerialReceiveController::class, 'validateSerial']);
        Route::post('/outlet-serial-receive/log-reject', [\App\Http\Controllers\OutletSerialReceiveController::class, 'logRejectAttempt']);
        Route::post('/outlet-serial-receive', [\App\Http\Controllers\OutletSerialReceiveController::class, 'apiStore']);
        Route::delete('/outlet-serial-receive/{id}', [\App\Http\Controllers\OutletSerialReceiveController::class, 'apiDestroy']);

        // Warehouse Internal Use & Waste (approval-app)
        Route::get('/internal-use-waste', [\App\Http\Controllers\InternalUseWasteController::class, 'apiIndex']);
        Route::get('/internal-use-waste/create-data', [\App\Http\Controllers\InternalUseWasteController::class, 'apiCreateData']);
        // Route yang terpotong dihapus
        Route::get('/internal-use-waste/item/{id}/units', [\App\Http\Controllers\InternalUseWasteController::class, 'getItemUnits']);
        Route::get('/internal-use-waste/{id}', [\App\Http\Controllers\InternalUseWasteController::class, 'apiShow']);
        Route::post('/internal-use-waste/validate-serial', [\App\Http\Controllers\InternalUseWasteController::class, 'validateSerialForIUW']);
        Route::post('/internal-use-waste', [\App\Http\Controllers\InternalUseWasteController::class, 'apiStore']);
        Route::delete('/internal-use-waste/{id}', [\App\Http\Controllers\InternalUseWasteController::class, 'apiDestroy']);

        Route::get('/outlet-food-inventory-adjustment/pending-approvals', [\App\Http\Controllers\OutletFoodInventoryAdjustmentController::class, 'getPendingApprovals']);
        Route::get('/outlet-food-inventory-adjustment/{id}/approval-details', [\App\Http\Controllers\OutletFoodInventoryAdjustmentController::class, 'getApprovalDetails']);
        Route::post('/outlet-food-inventory-adjustment/{id}/approve', [\App\Http\Controllers\OutletFoodInventoryAdjustmentController::class, 'approve']);
        Route::post('/outlet-food-inventory-adjustment/{id}/reject', [\App\Http\Controllers\OutletFoodInventoryAdjustmentController::class, 'reject']);
        
        Route::get('/food-inventory-adjustment', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'apiIndex']);
        Route::get('/food-inventory-adjustment/warehouses', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'apiWarehouses']);
        Route::get('/food-inventory-adjustment/items/search', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'apiSearchItems']);
        Route::post('/food-inventory-adjustment', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'apiStore']);
        Route::get('/food-inventory-adjustment/pending-approvals', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'getPendingApprovals']);
        Route::get('/food-inventory-adjustment/{id}/approval-details', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'getApprovalDetails']);
        Route::post('/food-inventory-adjustment/{id}/approve', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'approve']);
        Route::post('/food-inventory-adjustment/{id}/reject', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'reject']);
        
        Route::get('/outlet-transfer/pending-approvals', [OutletTransferController::class, 'getPendingApprovals']);
        Route::get('/contra-bon', [\App\Http\Controllers\ContraBonController::class, 'apiIndex']);
        Route::get('/contra-bon/pending-approvals', [\App\Http\Controllers\ContraBonController::class, 'getPendingApprovals']);
        Route::get('/contra-bon/form/po-with-gr', [\App\Http\Controllers\ContraBonController::class, 'getPOWithApprovedGR']);
        Route::get('/contra-bon/form/po-gr-detail', [\App\Http\Controllers\ContraBonController::class, 'getPOGRDetail']);
        Route::get('/contra-bon/form/retail-food', [\App\Http\Controllers\ContraBonController::class, 'getRetailFoodContraBon']);
        Route::get('/contra-bon/form/retail-food-detail/{id}', [\App\Http\Controllers\ContraBonController::class, 'getRetailFoodContraBonDetail']);
        Route::get('/contra-bon/form/warehouse-retail-food', [\App\Http\Controllers\ContraBonController::class, 'getWarehouseRetailFoodContraBon']);
        Route::get('/contra-bon/form/warehouse-retail-food-detail/{id}', [\App\Http\Controllers\ContraBonController::class, 'getWarehouseRetailFoodContraBonDetail']);
        Route::get('/contra-bon/form/retail-non-food', [\App\Http\Controllers\ContraBonController::class, 'apiGetRetailNonFoodForCreate']);
        Route::get('/contra-bon/form/retail-non-food-items/{id}', [\App\Http\Controllers\ContraBonController::class, 'apiGetRetailNonFoodItems']);
        Route::post('/contra-bon', [\App\Http\Controllers\ContraBonController::class, 'store']);
        Route::get('/contra-bon/{id}', [\App\Http\Controllers\ContraBonController::class, 'getDetail']);
        Route::post('/contra-bon/{id}/approve', [\App\Http\Controllers\ContraBonController::class, 'approve']);
        Route::post('/contra-bon/{id}/reject', [\App\Http\Controllers\ContraBonController::class, 'reject']);
        
        Route::get('/employee-movements/pending-approvals', [\App\Http\Controllers\EmployeeMovementController::class, 'getPendingApprovals']);
        Route::get('/employee-movements/{id}/approval-details', [\App\Http\Controllers\EmployeeMovementController::class, 'getApprovalDetails']);
        Route::post('/employee-movements/{id}/approve', [\App\Http\Controllers\EmployeeMovementController::class, 'approve']);
        Route::post('/employee-movements/{id}/reject', function(\Illuminate\Http\Request $request, $id) {
            $request->merge(['status' => 'rejected']);
            return app(\App\Http\Controllers\EmployeeMovementController::class)->approve($request, $id);
        });
        
        Route::get('/coaching/pending-approvals', [\App\Http\Controllers\CoachingController::class, 'getPendingApprovals']);
        Route::get('/coaching/{id}', [\App\Http\Controllers\CoachingController::class, 'getDetail']);
        Route::post('/coaching/{id}/approve', [\App\Http\Controllers\CoachingController::class, 'approve']);
        Route::post('/coaching/{id}/reject', [\App\Http\Controllers\CoachingController::class, 'reject']);
        
        Route::get('/schedule-attendance-correction', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'index'])->name('api.approval-app.schedule-attendance-correction.index');
        Route::post('/schedule-attendance-correction/schedule', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'updateSchedule'])->name('api.approval-app.schedule-attendance-correction.schedule');
        Route::post('/schedule-attendance-correction/attendance', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'updateAttendance'])->name('api.approval-app.schedule-attendance-correction.attendance');
        Route::post('/schedule-attendance-correction/manual-attendance', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'submitManualAttendance'])->name('api.approval-app.schedule-attendance-correction.manual-attendance');
        Route::get('/schedule-attendance-correction/check-manual-limit', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'checkManualAttendanceLimit'])->name('api.approval-app.schedule-attendance-correction.check-manual-limit');
        Route::get('/schedule-attendance-correction/pending-approvals', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'getPendingApprovals']);
        Route::get('/schedule-attendance-correction/{id}', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'getApprovalDetail']);
        Route::post('/schedule-attendance-correction/{id}/approve', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'approveCorrection']);
        Route::post('/schedule-attendance-correction/{id}/reject', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'rejectCorrection']);
        
        // Food Payment routes
        Route::get('/food-payment/pending-approvals', [\App\Http\Controllers\FoodPaymentController::class, 'getPendingApprovals']);
        Route::get('/food-payment/{id}', [\App\Http\Controllers\FoodPaymentController::class, 'getDetail']);
        Route::post('/food-payment/{id}/approve', [\App\Http\Controllers\FoodPaymentController::class, 'approve']); // approve dengan approved=true/false
        
        // Non Food Payment routes
        Route::get('/non-food-payment/pending-approvals', [\App\Http\Controllers\NonFoodPaymentController::class, 'getPendingApprovals']);
        Route::get('/non-food-payment/{id}', [\App\Http\Controllers\NonFoodPaymentController::class, 'getDetail']);
        Route::post('/non-food-payment/{id}/approve', [\App\Http\Controllers\NonFoodPaymentController::class, 'approve']);
        Route::post('/non-food-payment/{id}/reject', [\App\Http\Controllers\NonFoodPaymentController::class, 'reject']);
        
        // PR Food approval routes (multiple approval levels) - keep inside approval-app prefix
        Route::get('/pr-food/pending-approvals', [\App\Http\Controllers\PrFoodController::class, 'getPendingApprovals']);
        Route::get('/pr-food/{id}', [\App\Http\Controllers\PrFoodController::class, 'getDetail']);
        Route::post('/pr-food/{id}/approve-assistant-ssd-manager', [\App\Http\Controllers\PrFoodController::class, 'approveAssistantSsdManager']);
        Route::post('/pr-food/{id}/approve-ssd-manager', [\App\Http\Controllers\PrFoodController::class, 'approveSsdManager']);
        Route::post('/pr-food/{id}/approve-vice-coo', [\App\Http\Controllers\PrFoodController::class, 'approveViceCoo']);
        
        // PO Food routes (multiple approval levels)
        Route::get('/po-food/pending-approvals', [\App\Http\Controllers\PurchaseOrderFoodsController::class, 'getPendingApprovals']);
        Route::get('/po-food/{id}', [\App\Http\Controllers\PurchaseOrderFoodsController::class, 'getDetail']);
        Route::post('/po-food/{id}/approve-purchasing-manager', [\App\Http\Controllers\PurchaseOrderFoodsController::class, 'approvePurchasingManager']);
        Route::post('/po-food/{id}/approve-gm-finance', [\App\Http\Controllers\PurchaseOrderFoodsController::class, 'approveGMFinance']);
        Route::post('/po-food/{id}/reject', [\App\Http\Controllers\PurchaseOrderFoodsController::class, 'approvePurchasingManager']); // Reject uses same method with approved=false
        
        // Inventory stock route for approval app
        Route::get('/inventory/stock', [\App\Http\Controllers\ItemController::class, 'getStock']);
        // Laporan Stok Akhir Warehouse (approval app)
        Route::get('/inventory/stock-position', [\App\Http\Controllers\InventoryReportController::class, 'apiStockPosition']);
        // Laporan Kartu Stok Gudang (approval app)
        Route::get('/inventory/stock-card', [\App\Http\Controllers\InventoryReportController::class, 'apiStockCard']);
        Route::get('/inventory/stock-card/items', [\App\Http\Controllers\InventoryReportController::class, 'apiStockCardItems']);

        // Item search route for approval app (FO/RO)
        Route::get('/items/search', [ItemController::class, 'search']);

        // Menu Type / Modifiers / Modifier Options (approval app)
        Route::get('/menu-types', [\App\Http\Controllers\MenuTypeController::class, 'apiIndex']);
        Route::post('/menu-types', [\App\Http\Controllers\MenuTypeController::class, 'apiStore']);
        Route::put('/menu-types/{id}', [\App\Http\Controllers\MenuTypeController::class, 'apiUpdate']);
        Route::delete('/menu-types/{id}', [\App\Http\Controllers\MenuTypeController::class, 'apiDestroy']);
        Route::patch('/menu-types/{id}/toggle-status', [\App\Http\Controllers\MenuTypeController::class, 'apiToggleStatus']);

        Route::get('/modifiers', [\App\Http\Controllers\ModifierController::class, 'apiIndex']);
        Route::post('/modifiers', [\App\Http\Controllers\ModifierController::class, 'apiStore']);
        Route::put('/modifiers/{id}', [\App\Http\Controllers\ModifierController::class, 'apiUpdate']);
        Route::delete('/modifiers/{id}', [\App\Http\Controllers\ModifierController::class, 'apiDestroy']);

        Route::get('/modifier-options/create-data', [\App\Http\Controllers\ModifierOptionController::class, 'apiCreateData']);
        Route::get('/modifier-options', [\App\Http\Controllers\ModifierOptionController::class, 'apiIndex']);
        Route::post('/modifier-options', [\App\Http\Controllers\ModifierOptionController::class, 'apiStore']);
        Route::put('/modifier-options/{id}', [\App\Http\Controllers\ModifierOptionController::class, 'apiUpdate']);
        Route::delete('/modifier-options/{id}', [\App\Http\Controllers\ModifierOptionController::class, 'apiDestroy']);

        // Promos (approval app)
        Route::get('/promos/create-data', [\App\Http\Controllers\PromoController::class, 'apiCreateData']);
        Route::get('/promos', [\App\Http\Controllers\PromoController::class, 'apiIndex']);
        Route::get('/promos/{id}', [\App\Http\Controllers\PromoController::class, 'apiShow']);
        Route::post('/promos', [\App\Http\Controllers\PromoController::class, 'apiStore']);
        Route::put('/promos/{id}', [\App\Http\Controllers\PromoController::class, 'apiUpdate']);
        Route::patch('/promos/{id}/toggle-status', [\App\Http\Controllers\PromoController::class, 'apiToggleStatus']);
        Route::delete('/promos/{id}', [\App\Http\Controllers\PromoController::class, 'apiDestroy']);

        // Warehouses + Warehouse Outlets (master data for app)
        Route::get('/warehouse-master/warehouses', [\App\Http\Controllers\WarehouseController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/warehouses', [\App\Http\Controllers\WarehouseController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/warehouses/{id}', [\App\Http\Controllers\WarehouseController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/warehouses/{id}', [\App\Http\Controllers\WarehouseController::class, 'apiMasterDestroy']);
        Route::patch('/warehouse-master/warehouses/{id}/toggle-status', [\App\Http\Controllers\WarehouseController::class, 'apiMasterToggleStatus']);

        Route::get('/warehouse-master/warehouse-outlets/create-data', [\App\Http\Controllers\WarehouseOutletController::class, 'apiMasterCreateData']);
        Route::get('/warehouse-master/warehouse-outlets', [\App\Http\Controllers\WarehouseOutletController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/warehouse-outlets', [\App\Http\Controllers\WarehouseOutletController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/warehouse-outlets/{id}', [\App\Http\Controllers\WarehouseOutletController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/warehouse-outlets/{id}', [\App\Http\Controllers\WarehouseOutletController::class, 'apiMasterDestroy']);
        Route::patch('/warehouse-master/warehouse-outlets/{id}/toggle-status', [\App\Http\Controllers\WarehouseOutletController::class, 'apiMasterToggleStatus']);

        Route::get('/warehouse-master/warehouse-divisions/create-data', [\App\Http\Controllers\WarehouseDivisionController::class, 'apiMasterCreateData']);
        Route::get('/warehouse-master/warehouse-divisions', [\App\Http\Controllers\WarehouseDivisionController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/warehouse-divisions', [\App\Http\Controllers\WarehouseDivisionController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/warehouse-divisions/{id}', [\App\Http\Controllers\WarehouseDivisionController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/warehouse-divisions/{id}', [\App\Http\Controllers\WarehouseDivisionController::class, 'apiMasterDestroy']);
        Route::patch('/warehouse-master/warehouse-divisions/{id}/toggle-status', [\App\Http\Controllers\WarehouseDivisionController::class, 'apiMasterToggleStatus']);

        Route::get('/warehouse-master/outlets/create-data', [\App\Http\Controllers\OutletController::class, 'apiMasterCreateData']);
        Route::get('/warehouse-master/outlets', [\App\Http\Controllers\OutletController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/outlets', [\App\Http\Controllers\OutletController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/outlets/{id}', [\App\Http\Controllers\OutletController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/outlets/{id}', [\App\Http\Controllers\OutletController::class, 'apiMasterDestroy']);
        Route::patch('/warehouse-master/outlets/{id}/toggle-status', [\App\Http\Controllers\OutletController::class, 'apiMasterToggleStatus']);

        Route::get('/warehouse-master/customers', [\App\Http\Controllers\CustomerController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/customers', [\App\Http\Controllers\CustomerController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/customers/{id}', [\App\Http\Controllers\CustomerController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/customers/{id}', [\App\Http\Controllers\CustomerController::class, 'apiMasterDestroy']);
        Route::patch('/warehouse-master/customers/{id}/toggle-status', [\App\Http\Controllers\CustomerController::class, 'apiMasterToggleStatus']);

        Route::get('/warehouse-master/suppliers', [\App\Http\Controllers\SupplierController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/suppliers', [\App\Http\Controllers\SupplierController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/suppliers/{id}', [\App\Http\Controllers\SupplierController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/suppliers/{id}', [\App\Http\Controllers\SupplierController::class, 'apiMasterDestroy']);
        Route::patch('/warehouse-master/suppliers/{id}/toggle-status', [\App\Http\Controllers\SupplierController::class, 'apiMasterToggleStatus']);

        Route::get('/warehouse-master/regions', [\App\Http\Controllers\RegionController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/regions', [\App\Http\Controllers\RegionController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/regions/{id}', [\App\Http\Controllers\RegionController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/regions/{id}', [\App\Http\Controllers\RegionController::class, 'apiMasterDestroy']);
        Route::patch('/warehouse-master/regions/{id}/toggle-status', [\App\Http\Controllers\RegionController::class, 'apiMasterToggleStatus']);

        Route::get('/warehouse-master/investors/create-data', [\App\Http\Controllers\InvestorController::class, 'apiMasterCreateData']);
        Route::get('/warehouse-master/investors', [\App\Http\Controllers\InvestorController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/investors', [\App\Http\Controllers\InvestorController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/investors/{id}', [\App\Http\Controllers\InvestorController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/investors/{id}', [\App\Http\Controllers\InvestorController::class, 'apiMasterDestroy']);

        Route::get('/warehouse-master/officer-checks/create-data', [\App\Http\Controllers\OfficerCheckController::class, 'apiMasterCreateData']);
        Route::get('/warehouse-master/officer-checks', [\App\Http\Controllers\OfficerCheckController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/officer-checks', [\App\Http\Controllers\OfficerCheckController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/officer-checks/{id}', [\App\Http\Controllers\OfficerCheckController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/officer-checks/{id}', [\App\Http\Controllers\OfficerCheckController::class, 'apiMasterDestroy']);

        Route::get('/warehouse-master/payment-types/create-data', [\App\Http\Controllers\PaymentTypeController::class, 'apiMasterCreateData']);
        Route::get('/warehouse-master/payment-types', [\App\Http\Controllers\PaymentTypeController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/payment-types', [\App\Http\Controllers\PaymentTypeController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/payment-types/{id}', [\App\Http\Controllers\PaymentTypeController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/payment-types/{id}', [\App\Http\Controllers\PaymentTypeController::class, 'apiMasterDestroy']);

        Route::get('/warehouse-master/item-schedules/create-data', [\App\Http\Controllers\ItemScheduleController::class, 'apiMasterCreateData']);
        Route::get('/warehouse-master/item-schedules', [\App\Http\Controllers\ItemScheduleController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/item-schedules', [\App\Http\Controllers\ItemScheduleController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/item-schedules/{id}', [\App\Http\Controllers\ItemScheduleController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/item-schedules/{id}', [\App\Http\Controllers\ItemScheduleController::class, 'apiMasterDestroy']);

        Route::get('/warehouse-master/fo-schedules/create-data', [\App\Http\Controllers\FOScheduleController::class, 'apiMasterCreateData']);
        Route::get('/warehouse-master/fo-schedules', [\App\Http\Controllers\FOScheduleController::class, 'apiMasterIndex']);
        Route::post('/warehouse-master/fo-schedules', [\App\Http\Controllers\FOScheduleController::class, 'apiMasterStore']);
        Route::put('/warehouse-master/fo-schedules/{id}', [\App\Http\Controllers\FOScheduleController::class, 'apiMasterUpdate']);
        Route::delete('/warehouse-master/fo-schedules/{id}', [\App\Http\Controllers\FOScheduleController::class, 'apiMasterDestroy']);
        
        // Warehouses route for approval app
        Route::get('/warehouses', function () {
            $warehouses = \App\Models\Warehouse::where('status', 'active')
                ->orderBy('name')
                ->select('id', 'name', 'status')
                ->get();
            return response()->json($warehouses);
        });
        
        // Warehouse divisions route for approval app
        Route::get('/warehouse-divisions', function (Request $request) {
            $query = \App\Models\WarehouseDivision::where('status', 'active');
            
            if ($request->has('warehouse_id')) {
                $query->where('warehouse_id', $request->warehouse_id);
            }
            
            $divisions = $query->orderBy('name')
                ->select('id', 'name', 'warehouse_id', 'status')
                ->get();
            
            return response()->json($divisions);
        });
        
        // RO Khusus routes
        Route::get('/ro-khusus/pending-approvals', [\App\Http\Controllers\FoodFloorOrderController::class, 'getPendingROKhususApprovals']);
        Route::get('/ro-khusus/{id}', [\App\Http\Controllers\FoodFloorOrderController::class, 'getROKhususDetail']);
        Route::post('/ro-khusus/{id}/approve', [\App\Http\Controllers\FoodFloorOrderController::class, 'approve']); // approve dengan approved=true/false
        Route::post('/ro-khusus/{id}/reject', [\App\Http\Controllers\FoodFloorOrderController::class, 'approve']); // reject menggunakan approve dengan approved=false
        
        // Employee Resignation routes
        Route::get('/employee-resignation/pending-approvals', [\App\Http\Controllers\EmployeeResignationController::class, 'pendingApprovals']);

        // Overtime Submission approval + CRUD (ymsoftapp)
        Route::get('/overtime-submissions', [\App\Http\Controllers\OvertimeSubmissionController::class, 'apiIndex']);
        Route::get('/overtime-submissions/create-meta', [\App\Http\Controllers\OvertimeSubmissionController::class, 'apiCreateMeta']);
        Route::get('/overtime-submissions/search-users', [\App\Http\Controllers\OvertimeSubmissionController::class, 'searchUsers']);
        Route::get('/overtime-submissions/approvers', [\App\Http\Controllers\OvertimeSubmissionController::class, 'getApprovers']);
        Route::post('/overtime-submissions', [\App\Http\Controllers\OvertimeSubmissionController::class, 'store']);
        Route::put('/overtime-submissions/{overtimeSubmission}', [\App\Http\Controllers\OvertimeSubmissionController::class, 'update']);
        Route::get('/overtime-submissions/pending-approvals', [\App\Http\Controllers\OvertimeSubmissionController::class, 'getPendingApprovals']);
        Route::get('/overtime-submissions/{id}/approval-details', [\App\Http\Controllers\OvertimeSubmissionController::class, 'getApprovalDetails']);
        Route::post('/overtime-submissions/{id}/approve', [\App\Http\Controllers\OvertimeSubmissionController::class, 'approve']);
        Route::post('/overtime-submissions/{id}/reject', [\App\Http\Controllers\OvertimeSubmissionController::class, 'reject']);
        Route::delete('/overtime-submissions/{id}', [\App\Http\Controllers\OvertimeSubmissionController::class, 'apiDestroy']);

        // WFH Request approval + CRUD (ymsoftapp)
        Route::get('/wfh-requests', [\App\Http\Controllers\WfhRequestController::class, 'apiIndex']);
        Route::get('/wfh-requests/create-meta', [\App\Http\Controllers\WfhRequestController::class, 'apiCreateMeta']);
        Route::get('/wfh-requests/check-shift', [\App\Http\Controllers\WfhRequestController::class, 'checkShift']);
        Route::get('/wfh-requests/approvers', [\App\Http\Controllers\WfhRequestController::class, 'getApprovers']);
        Route::post('/wfh-requests', [\App\Http\Controllers\WfhRequestController::class, 'store']);
        Route::get('/wfh-requests/pending-approvals', [\App\Http\Controllers\WfhRequestController::class, 'getPendingApprovals']);
        Route::get('/wfh-requests/{id}/approval-details', [\App\Http\Controllers\WfhRequestController::class, 'getApprovalDetails']);
        Route::post('/wfh-requests/{id}/approve', [\App\Http\Controllers\WfhRequestController::class, 'approve']);
        Route::post('/wfh-requests/{id}/reject', [\App\Http\Controllers\WfhRequestController::class, 'reject']);
        Route::delete('/wfh-requests/{id}', [\App\Http\Controllers\WfhRequestController::class, 'apiDestroy']);
        
        // Attendance routes
        Route::get('/attendance/data', [\App\Http\Controllers\AttendanceController::class, 'getAttendanceDataApi'])->name('api.approval-app.attendance.data');
        Route::get('/attendance/calendar-data', [\App\Http\Controllers\AttendanceController::class, 'getCalendarData'])->name('api.approval-app.attendance.calendar-data');
        Route::post('/attendance/absent-request', [\App\Http\Controllers\AttendanceController::class, 'submitAbsentRequest'])->name('api.approval-app.attendance.absent-request');
        Route::get('/attendance/approvers', [\App\Http\Controllers\AttendanceController::class, 'getApprovers'])->name('api.approval-app.attendance.approvers');
        Route::post('/attendance/cancel-leave/{id}', [\App\Http\Controllers\AttendanceController::class, 'cancelLeaveRequest'])->name('api.approval-app.attendance.cancel-leave');
        Route::get('/attendance/correction-form', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'getMyAttendanceCorrectionForm'])->name('api.approval-app.attendance.correction-form');
        Route::post('/attendance/correction-request', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'submitMyAttendanceCorrection'])->name('api.approval-app.attendance.correction-request');
        Route::get('/attendance-report', [\App\Http\Controllers\AttendanceReportController::class, 'index'])->name('api.approval-app.attendance-report');
        Route::get('/attendance-report/filters', [\App\Http\Controllers\AttendanceReportController::class, 'filters'])->name('api.approval-app.attendance-report.filters');
        Route::get('/attendance-report/employees', [\App\Http\Controllers\AttendanceReportController::class, 'getEmployees'])->name('api.approval-app.attendance-report.employees');
        Route::get('/attendance-report/detail', [\App\Http\Controllers\AttendanceReportController::class, 'detail'])->name('api.approval-app.attendance-report.detail');
        Route::get('/attendance-report/shift-info', [\App\Http\Controllers\AttendanceReportController::class, 'shiftInfo'])->name('api.approval-app.attendance-report.shift-info');

        // Just Academy (mobile ymsoftapp)
        Route::prefix('just-academy')->name('api.approval-app.just-academy.')->group(function () {
            Route::get('/dashboard', [\App\Http\Controllers\JustAcademy\ApiController::class, 'dashboard']);
            Route::get('/home-schedules', [\App\Http\Controllers\JustAcademy\ApiController::class, 'homeSchedules']);
            Route::get('/my-schedules', [\App\Http\Controllers\JustAcademy\ApiController::class, 'mySchedules']);
            Route::get('/schedules/{schedule}', [\App\Http\Controllers\JustAcademy\ApiController::class, 'scheduleDetail']);
            Route::get('/schedules/{schedule}/materials', [\App\Http\Controllers\JustAcademy\ApiController::class, 'materials']);
            Route::post('/schedules/{schedule}/materials/{materialId}/complete', [\App\Http\Controllers\JustAcademy\ApiController::class, 'completeMaterial']);
            Route::post('/schedules/{schedule}/quizzes/{quiz}/start', [\App\Http\Controllers\JustAcademy\ApiController::class, 'startQuiz']);
            Route::post('/schedules/{schedule}/quizzes/{quiz}/progress', [\App\Http\Controllers\JustAcademy\ApiController::class, 'syncQuizProgress']);
            Route::post('/schedules/{schedule}/quizzes/{quiz}/submit', [\App\Http\Controllers\JustAcademy\ApiController::class, 'submitQuiz']);
            Route::get('/schedules/{schedule}/feedback', [\App\Http\Controllers\JustAcademy\ApiController::class, 'getFeedback']);
            Route::post('/check-in', [\App\Http\Controllers\JustAcademy\ApiController::class, 'checkIn']);
            Route::post('/check-out', [\App\Http\Controllers\JustAcademy\ApiController::class, 'checkOut']);
            Route::post('/schedules/{schedule}/feedback', [\App\Http\Controllers\JustAcademy\ApiController::class, 'feedback']);
            Route::get('/schedules/{schedule}/attendance', [\App\Http\Controllers\JustAcademy\ApiController::class, 'myAttendance']);
        });

        // Report Kasbon (PR kasbon / cicilan — selaras web)
        Route::get('/report-kasbon', [\App\Http\Controllers\KasbonReportController::class, 'apiIndex'])->name('api.approval-app.report-kasbon');
        Route::get('/report-kasbon/export', [\App\Http\Controllers\KasbonReportController::class, 'exportExcel'])->name('api.approval-app.report-kasbon.export');
        Route::post('/report-kasbon/{id}/installment', [\App\Http\Controllers\KasbonReportController::class, 'recordInstallment'])
            ->whereNumber('id')
            ->name('api.approval-app.report-kasbon.record-installment');
        Route::post('/report-kasbon/{id}/installment/reverse', [\App\Http\Controllers\KasbonReportController::class, 'reverseInstallment'])
            ->whereNumber('id')
            ->name('api.approval-app.report-kasbon.reverse-installment');

        // Payroll slip karyawan (self-service)
        Route::post('/payroll/verify-pin', [\App\Http\Controllers\PayrollReportController::class, 'verifyPayrollPin'])
            ->name('api.approval-app.payroll.verify-pin');
        Route::get('/payroll/user-list', [\App\Http\Controllers\PayrollReportController::class, 'getUserPayrollList'])
            ->name('api.approval-app.payroll.user-list');
        Route::get('/payroll/user-slip-detail', [\App\Http\Controllers\PayrollReportController::class, 'getUserPayrollSlipDetail'])
            ->name('api.approval-app.payroll.user-slip-detail');
        Route::get('/payroll/user-slip-pdf', [\App\Http\Controllers\PayrollReportController::class, 'downloadUserPayrollSlipPdf'])
            ->name('api.approval-app.payroll.user-slip-pdf');
        Route::get('/payroll/user-slip-combined-pdf', [\App\Http\Controllers\PayrollReportController::class, 'downloadUserPayrollCombinedSlipPdf'])
            ->name('api.approval-app.payroll.user-slip-combined-pdf');

        Route::get('/employee-resignation/{id}', [\App\Http\Controllers\EmployeeResignationController::class, 'show']);
        Route::post('/employee-resignation/{id}/approve', [\App\Http\Controllers\EmployeeResignationController::class, 'approve']);
        Route::post('/employee-resignation/{id}/reject', [\App\Http\Controllers\EmployeeResignationController::class, 'reject']);
        
        // Video Tutorial routes
        Route::get('/video-tutorials/gallery', [\App\Http\Controllers\VideoTutorialController::class, 'galleryApi']);
        Route::post('/video-tutorials/{videoTutorial}/share-link', [\App\Http\Controllers\VideoTutorialController::class, 'generateShareLink']);
        Route::get('/video-tutorials/groups', [\App\Http\Controllers\VideoTutorialController::class, 'getGroupsApi']);

        Route::prefix('finance-master')->group(function () {
            Route::prefix('locked-budget-food-categories')->group(function () {
                Route::get('/create-data', [\App\Http\Controllers\LockedBudgetFoodCategoryController::class, 'apiMasterCreateData']);
                Route::get('/index', [\App\Http\Controllers\LockedBudgetFoodCategoryController::class, 'apiMasterIndex']);
                Route::post('/store', [\App\Http\Controllers\LockedBudgetFoodCategoryController::class, 'apiMasterStore']);
                Route::put('/update/{id}', [\App\Http\Controllers\LockedBudgetFoodCategoryController::class, 'apiMasterUpdate']);
                Route::delete('/destroy/{id}', [\App\Http\Controllers\LockedBudgetFoodCategoryController::class, 'apiMasterDestroy']);
            });

            Route::prefix('budget-management')->group(function () {
                Route::get('/create-data', [\App\Http\Controllers\BudgetManagementController::class, 'apiMasterCreateData']);
                Route::get('/index', [\App\Http\Controllers\BudgetManagementController::class, 'apiMasterIndex']);
                Route::post('/store', [\App\Http\Controllers\BudgetManagementController::class, 'apiMasterStore']);
                Route::put('/update/{id}', [\App\Http\Controllers\BudgetManagementController::class, 'apiMasterUpdate']);
                Route::delete('/destroy/{id}', [\App\Http\Controllers\BudgetManagementController::class, 'apiMasterDestroy']);
            });

            Route::prefix('chart-of-accounts')->group(function () {
                Route::get('/create-data', [\App\Http\Controllers\ChartOfAccountController::class, 'apiMasterCreateData']);
                Route::get('/index', [\App\Http\Controllers\ChartOfAccountController::class, 'apiMasterIndex']);
                Route::post('/store', [\App\Http\Controllers\ChartOfAccountController::class, 'apiMasterStore']);
                Route::put('/update/{id}', [\App\Http\Controllers\ChartOfAccountController::class, 'apiMasterUpdate']);
                Route::delete('/destroy/{id}', [\App\Http\Controllers\ChartOfAccountController::class, 'apiMasterDestroy']);
            });

            Route::prefix('bank-accounts')->group(function () {
                Route::get('/create-data', [\App\Http\Controllers\BankAccountController::class, 'apiMasterCreateData']);
                Route::get('/index', [\App\Http\Controllers\BankAccountController::class, 'apiMasterIndex']);
                Route::post('/store', [\App\Http\Controllers\BankAccountController::class, 'apiMasterStore']);
                Route::put('/update/{id}', [\App\Http\Controllers\BankAccountController::class, 'apiMasterUpdate']);
                Route::delete('/destroy/{id}', [\App\Http\Controllers\BankAccountController::class, 'apiMasterDestroy']);
            });
        });
        
        // Sales Outlet Dashboard API
        Route::get('/sales-outlet-dashboard', [\App\Http\Controllers\SalesOutletDashboardController::class, 'dashboardApi']);
        Route::get('/sales-outlet-dashboard/outlet-details', [\App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletDetailsByDate']);
        Route::get('/sales-outlet-dashboard/outlet-daily-revenue', [\App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletDailyRevenue']);
        Route::get('/sales-outlet-dashboard/outlet-lunch-dinner-detail', [\App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletLunchDinnerDetail']);
        Route::get('/sales-outlet-dashboard/outlet-weekend-weekday-detail', [\App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletWeekendWeekdayDetail']);
        Route::get('/sales-outlet-dashboard/holidays', [\App\Http\Controllers\SalesOutletDashboardController::class, 'getHolidays']);
        Route::get('/sales-outlet-dashboard/outlet-orders', [\App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletOrders']);
        
        // Live Support Routes for Approval App
        Route::post('/support/conversations', [\App\Http\Controllers\LiveSupportController::class, 'createConversation'])->name('api.approval-app.support.create-conversation');
        Route::get('/support/conversations', [\App\Http\Controllers\LiveSupportController::class, 'getUserConversations'])->name('api.approval-app.support.get-conversations');
        Route::get('/support/conversations/{id}/messages', [\App\Http\Controllers\LiveSupportController::class, 'getConversationMessages'])->name('api.approval-app.support.get-messages');
        Route::post('/support/conversations/{id}/messages', [\App\Http\Controllers\LiveSupportController::class, 'sendMessage'])->name('api.approval-app.support.send-message');
        Route::get('/support/conversations/{conversationId}/messages/{messageId}/files/{fileIndex}', [\App\Http\Controllers\LiveSupportController::class, 'serveAttachment'])->name('api.approval-app.support.serve-attachment');
        
        // Admin routes for Support
        Route::get('/support/admin/conversations', [\App\Http\Controllers\LiveSupportController::class, 'getAllConversations'])->name('api.approval-app.support.admin.get-conversations');
        Route::get('/support/admin/mention-users', [\App\Http\Controllers\LiveSupportController::class, 'searchMentionUsers'])->name('api.approval-app.support.admin.mention-users');
        Route::post('/support/admin/conversations/{id}/reply', [\App\Http\Controllers\LiveSupportController::class, 'adminReply'])->name('api.approval-app.support.admin.reply');
        Route::put('/support/admin/conversations/{id}/status', [\App\Http\Controllers\LiveSupportController::class, 'updateConversationStatus'])->name('api.approval-app.support.admin.update-status');

        // Omnichannel Inbox (WhatsApp) — YMSoft App
        Route::get('/omnichannel-inbox/bootstrap', [\App\Http\Controllers\OmnichannelInboxController::class, 'apiBootstrap'])->name('api.approval-app.omnichannel-inbox.bootstrap');
        Route::get('/omnichannel-inbox/poll', [\App\Http\Controllers\OmnichannelInboxController::class, 'pollSnapshot'])->name('api.approval-app.omnichannel-inbox.poll');
        Route::get('/omnichannel-inbox/conversations-more', [\App\Http\Controllers\OmnichannelInboxController::class, 'conversationsMore'])->name('api.approval-app.omnichannel-inbox.conversations-more');
        Route::get('/omnichannel-inbox/conversations/{conversation}/messages', [\App\Http\Controllers\OmnichannelInboxController::class, 'messages'])->name('api.approval-app.omnichannel-inbox.messages');
        Route::get('/omnichannel-inbox/messages/{message}/media', [\App\Http\Controllers\OmnichannelInboxController::class, 'messageMedia'])->name('api.approval-app.omnichannel-inbox.message-media');
        Route::patch('/omnichannel-inbox/conversations/{conversation}', [\App\Http\Controllers\OmnichannelInboxController::class, 'update'])->name('api.approval-app.omnichannel-inbox.update');
        Route::post('/omnichannel-inbox/conversations/{conversation}/messages', [\App\Http\Controllers\OmnichannelInboxController::class, 'sendMessage'])->name('api.approval-app.omnichannel-inbox.send');
        Route::post('/omnichannel-inbox/conversations/{conversation}/internal-notes', [\App\Http\Controllers\OmnichannelInboxController::class, 'storeInternalNote'])->name('api.approval-app.omnichannel-inbox.internal-notes');
        Route::post('/omnichannel-inbox/ai-assist', [\App\Http\Controllers\OmnichannelInboxController::class, 'aiAssist'])->name('api.approval-app.omnichannel-inbox.ai-assist');
        Route::post('/omnichannel-inbox/conversations/{conversation}/pause-automation', [\App\Http\Controllers\OmnichannelInboxController::class, 'pauseAutomation'])->name('api.approval-app.omnichannel-inbox.pause-automation');
        Route::post('/omnichannel-inbox/conversations/{conversation}/escalate-to-voice', [\App\Http\Controllers\OmnichannelInboxController::class, 'escalateToCustomerVoice'])->name('api.approval-app.omnichannel-inbox.escalate-to-voice');
        Route::get('/omnichannel-chat-analytics', [\App\Http\Controllers\OmnichannelChatAnalyticsController::class, 'apiIndex'])->name('api.approval-app.omnichannel-chat-analytics');

        // Komentar post IG / FB — YMSoft App
        Route::get('/instagram-comments/bootstrap', [\App\Http\Controllers\InstagramCommentsController::class, 'apiBootstrap'])->name('api.approval-app.instagram-comments.bootstrap');
        Route::get('/instagram-comments/{igAccount}/media', [\App\Http\Controllers\InstagramCommentsController::class, 'media'])->name('api.approval-app.instagram-comments.media');
        Route::get('/instagram-comments/{igAccount}/media/{mediaId}/comments', [\App\Http\Controllers\InstagramCommentsController::class, 'comments'])->name('api.approval-app.instagram-comments.comments');
        Route::post('/instagram-comments/{igAccount}/comments/{commentId}/reply', [\App\Http\Controllers\InstagramCommentsController::class, 'reply'])->name('api.approval-app.instagram-comments.reply');
        Route::get('/instagram-comments/facebook/{pageId}/posts', [\App\Http\Controllers\InstagramCommentsController::class, 'facebookPosts'])->name('api.approval-app.instagram-comments.facebook.posts');
        Route::get('/instagram-comments/facebook/{pageId}/posts/{postId}/comments', [\App\Http\Controllers\InstagramCommentsController::class, 'facebookComments'])->name('api.approval-app.instagram-comments.facebook.comments');
        Route::post('/instagram-comments/facebook/{pageId}/comments/{commentId}/reply', [\App\Http\Controllers\InstagramCommentsController::class, 'facebookReply'])->name('api.approval-app.instagram-comments.facebook.reply');
        
        // User Role Settings routes
        Route::get('/user-roles', [\App\Http\Controllers\UserRoleController::class, 'index'])->name('api.approval-app.user-roles.index');
        Route::put('/user-roles/{id}', [\App\Http\Controllers\UserRoleController::class, 'update'])->name('api.approval-app.user-roles.update');
        Route::post('/user-roles/bulk-assign', [\App\Http\Controllers\UserRoleController::class, 'bulkAssign'])->name('api.approval-app.user-roles.bulk-assign');
        
        // Role Management routes
        Route::get('/roles', [\App\Http\Controllers\RoleController::class, 'index'])->name('api.approval-app.roles.index');
        Route::post('/roles', [\App\Http\Controllers\RoleController::class, 'store'])->name('api.approval-app.roles.store');
        Route::put('/roles/{role}', [\App\Http\Controllers\RoleController::class, 'update'])->name('api.approval-app.roles.update');
        Route::delete('/roles/{role}', [\App\Http\Controllers\RoleController::class, 'destroy'])->name('api.approval-app.roles.destroy');

        // Shared Documents routes
        Route::get('/shared-documents', [\App\Http\Controllers\SharedDocumentController::class, 'apiIndex'])->name('api.approval-app.shared-documents.index');
        Route::post('/shared-documents', [\App\Http\Controllers\SharedDocumentController::class, 'apiStore'])->name('api.approval-app.shared-documents.store');
        Route::get('/shared-documents/{id}', [\App\Http\Controllers\SharedDocumentController::class, 'apiShow'])->name('api.approval-app.shared-documents.show');
        Route::post('/shared-documents/folders', [\App\Http\Controllers\SharedDocumentController::class, 'apiCreateFolder'])->name('api.approval-app.shared-documents.folders.store');
        Route::patch('/shared-documents/folders/{id}/rename', [\App\Http\Controllers\SharedDocumentController::class, 'apiRenameFolder'])->name('api.approval-app.shared-documents.folders.rename');
        Route::patch('/shared-documents/folders/{id}/move', [\App\Http\Controllers\SharedDocumentController::class, 'apiMoveFolder'])->name('api.approval-app.shared-documents.folders.move');
        Route::delete('/shared-documents/folders/{id}', [\App\Http\Controllers\SharedDocumentController::class, 'apiDeleteFolder'])->name('api.approval-app.shared-documents.folders.delete');
        Route::post('/shared-documents/{id}/move', [\App\Http\Controllers\SharedDocumentController::class, 'apiMove'])->name('api.approval-app.shared-documents.move');
        Route::get('/shared-documents/{id}/download', [\App\Http\Controllers\SharedDocumentController::class, 'download'])->name('api.approval-app.shared-documents.download');
        Route::get('/shared-documents/{id}/preview', [\App\Http\Controllers\SharedDocumentController::class, 'preview'])->name('api.approval-app.shared-documents.preview');
        Route::delete('/shared-documents/{id}', [\App\Http\Controllers\SharedDocumentController::class, 'apiDestroy'])->name('api.approval-app.shared-documents.destroy');

        // Customer Voice Command Center routes
        Route::get('/customer-voice-command-center', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'apiIndex'])->name('api.approval-app.customer-voice-command-center.index');
        Route::get('/customer-voice-command-center/archive-cases', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'archiveCasesJson'])->name('api.approval-app.customer-voice-command-center.archive-cases');
        Route::get('/customer-voice-command-center/pending-capa-verifications', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'pendingCapaVerificationsJson'])->name('api.approval-app.customer-voice-command-center.pending-capa-verifications');
        Route::get('/home/cvcc-regional-capa-pending', [\App\Http\Controllers\HomeController::class, 'cvccRegionalCapaPending'])->name('api.approval-app.home.cvcc-regional-capa-pending');
        Route::get('/customer-voice-command-center/cases/{id}/brief', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'caseBriefJson'])->name('api.approval-app.customer-voice-command-center.cases.brief');
        Route::post('/customer-voice-command-center/sync', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'apiSync'])->name('api.approval-app.customer-voice-command-center.sync');
        Route::post('/customer-voice-command-center/cases/{id}/update', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'apiUpdateCase'])->name('api.approval-app.customer-voice-command-center.cases.update');
        Route::post('/customer-voice-command-center/cases/{id}/note', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'apiAddNote'])->name('api.approval-app.customer-voice-command-center.cases.note');
        Route::post('/customer-voice-command-center/cases/{id}/capa', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'apiSaveCapa'])->name('api.approval-app.customer-voice-command-center.cases.capa');
        Route::delete('/customer-voice-command-center/cases/{id}/capa', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'apiDestroyCapa'])->name('api.approval-app.customer-voice-command-center.cases.capa.destroy');
        Route::post('/customer-voice-command-center/cases/{id}/capa/evidence', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'apiUploadCapaEvidence'])->name('api.approval-app.customer-voice-command-center.cases.capa.evidence');
        Route::delete('/customer-voice-command-center/cases/{id}/capa/evidence/{evidenceId}', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'apiDeleteCapaEvidence'])->name('api.approval-app.customer-voice-command-center.cases.capa.evidence.destroy');
        Route::get('/customer-voice-command-center/capa/approvers', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'getCapaApprovers'])->name('api.approval-app.customer-voice-command-center.capa.approvers');
        Route::post('/customer-voice-command-center/cases/{id}/capa/submit-approval', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'submitCapaApproval'])->name('api.approval-app.customer-voice-command-center.cases.capa.submit-approval');
        Route::post('/customer-voice-command-center/cases/{id}/capa/approve', [\App\Http\Controllers\CustomerVoiceCommandCenterController::class, 'approveCapa'])->name('api.approval-app.customer-voice-command-center.cases.capa.approve');

        // Activity Log Report routes
        Route::get('/report/activity-log', [\App\Http\Controllers\ReportController::class, 'reportActivityLog'])->name('api.approval-app.report.activity-log');
        
        // User Shift routes
        Route::get('/user-shifts', [\App\Http\Controllers\UserShiftController::class, 'index'])->name('api.approval-app.user-shifts.index');
        Route::post('/user-shifts', [\App\Http\Controllers\UserShiftController::class, 'store'])->name('api.approval-app.user-shifts.store');
        
        // Notification routes
        Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('api.approval-app.notifications.index');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('api.approval-app.notifications.mark-read');
        Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('api.approval-app.notifications.mark-all-read');
        Route::get('/notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('api.approval-app.notifications.unread-count');
        
        // Food Good Receive routes
        Route::get('/food-good-receives', [\App\Http\Controllers\FoodGoodReceiveController::class, 'index']);
        Route::post('/food-good-receives', [\App\Http\Controllers\FoodGoodReceiveController::class, 'store']);
        Route::get('/food-good-receives/{id}', [\App\Http\Controllers\FoodGoodReceiveController::class, 'show']);
        Route::put('/food-good-receives/{id}', [\App\Http\Controllers\FoodGoodReceiveController::class, 'update']);
        Route::delete('/food-good-receives/{id}', [\App\Http\Controllers\FoodGoodReceiveController::class, 'destroy']);
        Route::post('/food-good-receives/fetch-po', [\App\Http\Controllers\FoodGoodReceiveController::class, 'fetchPO']);
        
        // Asset Good Receive routes
        Route::get('/asset-good-receives', [\App\Http\Controllers\AssetGoodReceiveController::class, 'apiIndex']);
        Route::post('/asset-good-receives/fetch-po', [\App\Http\Controllers\AssetGoodReceiveController::class, 'apiFetchPO']);
        Route::post('/asset-good-receives', [\App\Http\Controllers\AssetGoodReceiveController::class, 'apiStore']);
        Route::get('/asset-good-receives/{id}', [\App\Http\Controllers\AssetGoodReceiveController::class, 'apiShow']);
        Route::put('/asset-good-receives/{id}', [\App\Http\Controllers\AssetGoodReceiveController::class, 'apiUpdate']);
        Route::post('/asset-good-receives/{id}/complete', [\App\Http\Controllers\AssetGoodReceiveController::class, 'apiComplete']);
        Route::delete('/asset-good-receives/{id}', [\App\Http\Controllers\AssetGoodReceiveController::class, 'apiDestroy']);

        // Asset Inventory Transfer routes
        Route::get('/asset-inventory-transfers', [\App\Http\Controllers\AssetInventoryTransferController::class, 'apiIndex']);
        Route::get('/asset-inventory-transfers/create-data', [\App\Http\Controllers\AssetInventoryTransferController::class, 'apiCreateData']);
        Route::post('/asset-inventory-transfers', [\App\Http\Controllers\AssetInventoryTransferController::class, 'apiStore']);
        Route::get('/asset-inventory-transfers/stock', [\App\Http\Controllers\AssetInventoryTransferController::class, 'getStock']);
        Route::get('/asset-inventory-transfer/approvers', [\App\Http\Controllers\AssetInventoryTransferController::class, 'getApprovers']);
        Route::get('/asset-inventory-transfers/{id}', [\App\Http\Controllers\AssetInventoryTransferController::class, 'apiShow']);
        Route::get('/asset-inventory-transfers/{id}/export-pdf', [\App\Http\Controllers\AssetInventoryTransferController::class, 'exportPdf']);
        Route::post('/asset-inventory-transfers/{id}/share-link', [\App\Http\Controllers\AssetInventoryTransferController::class, 'generateShareLink']);
        Route::delete('/asset-inventory-transfers/{id}', [\App\Http\Controllers\AssetInventoryTransferController::class, 'apiDestroy']);
        Route::post('/asset-inventory-transfers/{id}/submit', [\App\Http\Controllers\AssetInventoryTransferController::class, 'submit']);
        Route::post('/asset-inventory-transfers/{id}/approve', [\App\Http\Controllers\AssetInventoryTransferController::class, 'approve']);

        // Asset Owner Transfer (kepemilikan)
        Route::get('/asset-owner-transfers', [\App\Http\Controllers\AssetOwnerTransferController::class, 'apiIndex']);
        Route::get('/asset-owner-transfers/create-data', [\App\Http\Controllers\AssetOwnerTransferController::class, 'apiCreateData']);
        Route::post('/asset-owner-transfers', [\App\Http\Controllers\AssetOwnerTransferController::class, 'apiStore']);
        Route::get('/asset-owner-transfer/approvers', [\App\Http\Controllers\AssetOwnerTransferController::class, 'getApprovers']);
        Route::get('/asset-owner-transfers/{id}', [\App\Http\Controllers\AssetOwnerTransferController::class, 'apiShow']);
        Route::get('/asset-owner-transfers/{id}/export-pdf', [\App\Http\Controllers\AssetOwnerTransferController::class, 'exportPdf']);
        Route::post('/asset-owner-transfers/{id}/share-link', [\App\Http\Controllers\AssetOwnerTransferController::class, 'generateShareLink']);
        Route::delete('/asset-owner-transfers/{id}', [\App\Http\Controllers\AssetOwnerTransferController::class, 'apiDestroy']);
        Route::post('/asset-owner-transfers/{id}/submit', [\App\Http\Controllers\AssetOwnerTransferController::class, 'submit']);
        Route::post('/asset-owner-transfers/{id}/approve', [\App\Http\Controllers\AssetOwnerTransferController::class, 'approve']);

        // Asset Inventory Adjustment
        Route::get('/asset-inventory-adjustments', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'apiIndex']);
        Route::get('/asset-inventory-adjustments/create-data', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'apiCreateData']);
        Route::post('/asset-inventory-adjustments', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'apiStore']);
        Route::get('/asset-inventory-adjustment/approvers', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'getApprovers']);
        Route::get('/asset-inventory-adjustments/{id}', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'apiShow']);
        Route::delete('/asset-inventory-adjustments/{id}', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'apiDestroy']);
        Route::post('/asset-inventory-adjustments/{id}/approve', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'approve']);

        // Asset Service Orders
        Route::get('/asset-service-orders', [\App\Http\Controllers\AssetServiceOrderController::class, 'apiIndex']);
        Route::get('/asset-service-orders/create-data', [\App\Http\Controllers\AssetServiceOrderController::class, 'apiCreateData']);
        Route::post('/asset-service-orders', [\App\Http\Controllers\AssetServiceOrderController::class, 'apiStore']);
        Route::get('/asset-service-order/approvers', [\App\Http\Controllers\AssetServiceOrderController::class, 'getApprovers']);
        Route::get('/asset-service-orders/{id}', [\App\Http\Controllers\AssetServiceOrderController::class, 'apiShow']);
        Route::get('/asset-service-orders/{id}/export-pdf', [\App\Http\Controllers\AssetServiceOrderController::class, 'exportPdf']);
        Route::post('/asset-service-orders/{id}/share-link', [\App\Http\Controllers\AssetServiceOrderController::class, 'generateShareLink']);
        Route::delete('/asset-service-orders/{id}', [\App\Http\Controllers\AssetServiceOrderController::class, 'apiDestroy']);
        Route::post('/asset-service-orders/{id}/approve', [\App\Http\Controllers\AssetServiceOrderController::class, 'approve']);
        Route::post('/asset-service-orders/{id}/receive-return', [\App\Http\Controllers\AssetServiceOrderController::class, 'receiveReturn']);
        Route::post('/asset-service-orders/{id}/vendor-invoice', [\App\Http\Controllers\AssetServiceOrderController::class, 'apiUploadVendorInvoice']);

        // Asset Disposals
        Route::get('/asset-disposals', [\App\Http\Controllers\AssetDisposalController::class, 'apiIndex']);
        Route::get('/asset-disposals/create-data', [\App\Http\Controllers\AssetDisposalController::class, 'apiCreateData']);
        Route::post('/asset-disposals', [\App\Http\Controllers\AssetDisposalController::class, 'apiStore']);
        Route::post('/asset-disposals/upload-photo', [\App\Http\Controllers\AssetDisposalController::class, 'uploadPhoto']);
        Route::get('/asset-disposal/approvers', [\App\Http\Controllers\AssetDisposalController::class, 'getApprovers']);
        Route::get('/asset-disposals/{id}', [\App\Http\Controllers\AssetDisposalController::class, 'apiShow']);
        Route::get('/asset-disposals/{id}/export-pdf', [\App\Http\Controllers\AssetDisposalController::class, 'exportPdf']);
        Route::post('/asset-disposals/{id}/share-link', [\App\Http\Controllers\AssetDisposalController::class, 'generateShareLink']);
        Route::delete('/asset-disposals/{id}', [\App\Http\Controllers\AssetDisposalController::class, 'apiDestroy']);
        Route::delete('/asset-disposals/photo/{id}', [\App\Http\Controllers\AssetDisposalController::class, 'deletePhoto']);
        Route::post('/asset-disposals/{id}/approve', [\App\Http\Controllers\AssetDisposalController::class, 'approve']);

        // Asset pending approvals (for mobile fallback)
        Route::get('/asset-owner-transfers/pending-approvals', [\App\Http\Controllers\AssetOwnerTransferController::class, 'getPendingApprovals']);
        Route::get('/asset-inventory-transfers/pending-approvals', [\App\Http\Controllers\AssetInventoryTransferController::class, 'getPendingApprovals']);
        Route::get('/asset-inventory-adjustments/pending-approvals', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'getPendingApprovals']);
        Route::get('/asset-service-orders/pending-approvals', [\App\Http\Controllers\AssetServiceOrderController::class, 'getPendingApprovals']);
        Route::get('/asset-disposals/pending-approvals', [\App\Http\Controllers\AssetDisposalController::class, 'getPendingApprovals']);
        // POS void item (kasir / HO approvers — sama pola dengan inbox web)
        Route::get('/pos-void-items/pending-approvals', [\App\Http\Controllers\PosVoidItemRequestController::class, 'getPendingApprovals']);
        Route::post('/pos-void-items/{id}/approve', [\App\Http\Controllers\PosVoidItemRequestController::class, 'approve']);
        Route::post('/pos-void-items/{id}/reject', [\App\Http\Controllers\PosVoidItemRequestController::class, 'reject']);

        // Asset Inventory Report
        Route::get('/asset-inventory-report/stock-position', [\App\Http\Controllers\AssetInventoryReportController::class, 'apiStockPosition']);
        Route::get('/asset-inventory-report/stock-card/detail', [\App\Http\Controllers\AssetInventoryReportController::class, 'apiStockCardDetail']);

        // Asset Serial / RFID NTAG
        Route::get('/asset-serials/meta', [\App\Http\Controllers\AssetSerialController::class, 'apiMeta']);
        Route::get('/asset-serials', [\App\Http\Controllers\AssetSerialController::class, 'apiIndex']);
        Route::get('/asset-serials/items-with-stock', [\App\Http\Controllers\AssetSerialController::class, 'apiItemsWithStock']);
        Route::get('/asset-serials/lookup', [\App\Http\Controllers\AssetSerialController::class, 'apiLookup']);
        Route::get('/asset-serials/{id}', [\App\Http\Controllers\AssetSerialController::class, 'apiShow']);
        Route::delete('/asset-serials/{id}', [\App\Http\Controllers\AssetSerialController::class, 'apiDestroy']);
        Route::post('/asset-serials/enable-tracking', [\App\Http\Controllers\AssetSerialController::class, 'apiEnableTracking']);
        Route::post('/asset-serials/prepare-tag', [\App\Http\Controllers\AssetSerialController::class, 'apiPrepareTag']);
        Route::post('/asset-serials/confirm-tag', [\App\Http\Controllers\AssetSerialController::class, 'apiConfirmTag']);

        // Member History routes
        Route::get('/member-history/info', [\App\Http\Controllers\Api\MemberHistoryController::class, 'getMemberInfo']);
        Route::get('/member-history/transactions', [\App\Http\Controllers\Api\MemberHistoryController::class, 'getMemberHistory']);
        Route::get('/member-history/order/{orderId}', [\App\Http\Controllers\Api\MemberHistoryController::class, 'getOrderDetail']);
        Route::get('/member-history/preferences', [\App\Http\Controllers\Api\MemberHistoryController::class, 'getMemberPreferences']);
        Route::get('/member-history/vouchers', [\App\Http\Controllers\Api\MemberHistoryController::class, 'getMemberVouchers']);
        Route::get('/member-history/challenges', [\App\Http\Controllers\Api\MemberHistoryController::class, 'getMemberChallenges']);
    });
});

// Endpoint untuk dropdown jabatan
Route::get('/jabatan', function () {
    return response()->json(DB::table('tbl_data_jabatan')
        ->where('status', 'A')
        ->select('id_jabatan', 'nama_jabatan')
        ->orderBy('nama_jabatan')
        ->get()
    );
});

Route::get('/quotes/of-the-day', [QuoteController::class, 'getQuoteByDayOfYear']);

// Stock card detail endpoint (requires authentication)
Route::middleware('auth:web')->get('/outlet-inventory/stock-card/detail', [\App\Http\Controllers\OutletInventoryReportController::class, 'getStockCardDetail'])->name('api.outlet-inventory.stock-card.detail');

Route::get('/outlet-inventory/stock', function (Request $request) {
    $item_id = $request->get('item_id');
    $warehouse_outlet_id = $request->get('warehouse_outlet_id');
    
    // Get stock with item and unit information
    $stock = DB::table('outlet_food_inventory_stocks as ofis')
        ->join('outlet_food_inventory_items as ofii', 'ofis.inventory_item_id', '=', 'ofii.id')
        ->join('items as i', 'ofii.item_id', '=', 'i.id')
        ->leftJoin('units as u_small', 'i.small_unit_id', '=', 'u_small.id')
        ->leftJoin('units as u_medium', 'i.medium_unit_id', '=', 'u_medium.id')
        ->leftJoin('units as u_large', 'i.large_unit_id', '=', 'u_large.id')
        ->where('ofii.item_id', $item_id)
        ->where('ofis.warehouse_outlet_id', $warehouse_outlet_id)
        ->select(
            'ofis.qty_small',
            'ofis.qty_medium', 
            'ofis.qty_large',
            'ofis.last_cost_small',
            'ofis.last_cost_medium',
            'ofis.last_cost_large',
            'u_small.name as unit_small',
            'u_medium.name as unit_medium',
            'u_large.name as unit_large',
            'i.small_conversion_qty',
            'i.medium_conversion_qty'
        )
        ->first();
    
    if (!$stock) {
        return response()->json([
            'qty_small' => 0,
            'qty_medium' => 0,
            'qty_large' => 0,
            'last_cost_small' => 0,
            'last_cost_medium' => 0,
            'last_cost_large' => 0,
            'unit_small' => '',
            'unit_medium' => '',
            'unit_large' => '',
            'small_conversion_qty' => 1,
            'medium_conversion_qty' => 1
        ]);
    }
    
    return response()->json($stock);
});

Route::get('/items', [ItemController::class, 'apiItemsSimpleList']);

// PR Food routes (CRUD) - for mobile app
Route::middleware(['approval.app.auth'])->group(function () {
    Route::get('/pr-foods', [\App\Http\Controllers\PrFoodController::class, 'index']);
    Route::post('/pr-foods', [\App\Http\Controllers\PrFoodController::class, 'store']);
    Route::get('/pr-foods/{id}', [\App\Http\Controllers\PrFoodController::class, 'show']);
    Route::put('/pr-foods/{id}', [\App\Http\Controllers\PrFoodController::class, 'update']);
    Route::delete('/pr-foods/{id}', [\App\Http\Controllers\PrFoodController::class, 'destroy']);
});

Route::get('/delivery-order/{id}/struk', [\App\Http\Controllers\DeliveryOrderController::class, 'strukData']);
Route::get('/food-good-receive/{id}/struk', [\App\Http\Controllers\FoodGoodReceiveController::class, 'strukData']);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/investors', [InvestorController::class, 'index']);
    Route::post('/investors', [InvestorController::class, 'store']);
    Route::put('/investors/{id}', [InvestorController::class, 'update']);
    Route::delete('/investors/{id}', [InvestorController::class, 'destroy']);
});

// Report JSON APIs moved to routes/web.php (session auth for SPA).
// Keeping these here would 401 because api middleware has no web session by default.

// Investor outlet routes (must be before /outlet routes)
Route::get('/outlets/investor', [InvestorController::class, 'outlets'])->middleware(['auth:sanctum']);

// Outlet routes
Route::get('/outlet', [OutletController::class, 'index']);
Route::get('/outlet/active', [OutletController::class, 'getActiveOutlets']);
Route::get('/outlet/{id}', [OutletController::class, 'show']);
Route::post('/outlet', [OutletController::class, 'store']);
Route::put('/outlet/{id}', [OutletController::class, 'update']);
Route::delete('/outlet/{id}', [OutletController::class, 'destroy']);

// Mobile Member API Routes
Route::prefix('mobile/member')->group(function () {
        // Public routes (no auth required)
        Route::get('/brands', [\App\Http\Controllers\Mobile\Member\BrandController::class, 'index'])->name('api.mobile.member.brands.index');
        Route::get('/brands/{id}', [\App\Http\Controllers\Mobile\Member\BrandController::class, 'show'])->name('api.mobile.member.brands.show');
    Route::get('/rewards', [\App\Http\Controllers\Mobile\Member\RewardController::class, 'index'])->name('api.mobile.member.rewards.index');
    Route::get('/rewards/brands', [\App\Http\Controllers\Mobile\Member\RewardController::class, 'getBrandsForRewards'])->name('api.mobile.member.rewards.brands');
    Route::get('/rewards/brands/{brandId}/outlets', [\App\Http\Controllers\Mobile\Member\RewardController::class, 'getBrandOutletsWithRewards'])->name('api.mobile.member.rewards.brand-outlets');
    Route::post('/rewards/challenge/{challengeId}/claim', [\App\Http\Controllers\Mobile\Member\RewardController::class, 'claimChallengeReward'])->name('api.mobile.member.rewards.claim-challenge')->middleware('auth:sanctum');
    // Serial code validation (read) — still open for POS lookup before key rollout
    Route::post('/rewards/validate-serial', [\App\Http\Controllers\Mobile\Member\RewardController::class, 'validateSerialCode'])->name('api.mobile.member.rewards.validate-serial');
    // Get all member rewards for POS (point rewards, challenge rewards, voucher items)
    Route::get('/rewards/member-pos', [\App\Http\Controllers\Mobile\Member\RewardController::class, 'getMemberRewardsForPos'])->name('api.mobile.member.rewards.member-pos');

    // POS mutate: per-outlet key when enabled
    Route::middleware(['pos.sync.key', 'throttle:60,1'])->group(function () {
        Route::post('/rewards/redeem-serial', [\App\Http\Controllers\Mobile\Member\RewardController::class, 'redeemBySerialCode'])->name('api.mobile.member.rewards.redeem-serial');
        Route::post('/rewards/reset-redeemed', [\App\Http\Controllers\Mobile\Member\RewardController::class, 'resetRedeemedAt'])->name('api.mobile.member.rewards.reset-redeemed');
        Route::post('/vouchers/redeem-serial', [\App\Http\Controllers\Mobile\Member\VoucherController::class, 'redeemBySerialCode'])->name('api.mobile.member.vouchers.redeem-serial');
        Route::post('/vouchers/mark-used', [\App\Http\Controllers\Mobile\Member\VoucherController::class, 'markAsUsed'])->name('api.mobile.member.vouchers.mark-used');
        Route::post('/vouchers/rollback-used', [\App\Http\Controllers\Mobile\Member\VoucherController::class, 'rollbackUsed'])->name('api.mobile.member.vouchers.rollback-used');
        Route::post('/challenges/update-progress', [\App\Http\Controllers\Mobile\Member\ChallengeController::class, 'updateProgressFromPos'])->name('api.mobile.member.challenges.update-progress');
        Route::post('/points/earn', [\App\Http\Controllers\Mobile\Member\PointController::class, 'earn'])->name('api.mobile.member.points.earn');
        Route::post('/points/bonus', [\App\Http\Controllers\Mobile\Member\PointController::class, 'earnBonus'])->name('api.mobile.member.points.bonus');
        Route::post('/points/rollback-redemption', [\App\Http\Controllers\Mobile\Member\PointController::class, 'rollbackPointRedemption'])->name('api.mobile.member.points.rollback-redemption');
    });
    Route::get('/banners', [\App\Http\Controllers\Mobile\Member\BannerController::class, 'index'])->name('api.mobile.member.banners.index');
    Route::get('/challenges', [\App\Http\Controllers\Mobile\Member\ChallengeController::class, 'index'])->name('api.mobile.member.challenges.index');
    Route::get('/challenges/{id}', [\App\Http\Controllers\Mobile\Member\ChallengeController::class, 'show'])->name('api.mobile.member.challenges.show');
    Route::post('/challenges/{id}/start', [\App\Http\Controllers\Mobile\Member\ChallengeController::class, 'start'])->name('api.mobile.member.challenges.start')->middleware('auth:sanctum');
    Route::post('/challenges/{id}/refresh', [\App\Http\Controllers\Mobile\Member\ChallengeController::class, 'refresh'])->name('api.mobile.member.challenges.refresh')->middleware('auth:sanctum');
    // Point history and expiring soon (Auth required)
    Route::get('/points/history', [\App\Http\Controllers\Mobile\Member\PointController::class, 'history'])->name('api.mobile.member.points.history')->middleware('auth:sanctum');
    Route::get('/points/transaction/{transactionId}', [\App\Http\Controllers\Mobile\Member\PointController::class, 'transactionDetail'])->name('api.mobile.member.points.transaction-detail')->middleware('auth:sanctum');
    Route::get('/points/expiring-soon', [\App\Http\Controllers\Mobile\Member\PointController::class, 'expiringSoon'])->name('api.mobile.member.points.expiring-soon')->middleware('auth:sanctum');
    Route::get('/points/expiring-detail', [\App\Http\Controllers\Mobile\Member\PointController::class, 'expiringDetail'])->name('api.mobile.member.points.expiring-detail')->middleware('auth:sanctum');
    Route::get('/faqs', [\App\Http\Controllers\Mobile\Member\FaqController::class, 'index'])->name('api.mobile.member.faqs.index');
    Route::get('/whats-on', [\App\Http\Controllers\Mobile\Member\WhatsOnController::class, 'index'])->name('api.mobile.member.whats-on.index');
    Route::get('/terms-conditions', [\App\Http\Controllers\Mobile\Member\TermConditionController::class, 'index'])->name('api.mobile.member.terms-conditions.index');
    Route::get('/about-us', [\App\Http\Controllers\Mobile\Member\AboutUsController::class, 'index'])->name('api.mobile.member.about-us.index');
    Route::get('/benefits', [\App\Http\Controllers\Mobile\Member\BenefitsController::class, 'index'])->name('api.mobile.member.benefits.index');
    Route::get('/contact-us', [\App\Http\Controllers\Mobile\Member\ContactUsController::class, 'index'])->name('api.mobile.member.contact-us.index');
    
    // App version check (no auth required)
    Route::post('/app/check-version', [\App\Http\Controllers\Mobile\Member\AppVersionController::class, 'checkVersion'])->name('api.mobile.member.app.check-version');
    
    // Auth routes (no auth required)
    Route::get('/auth/member-data', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'getMemberData'])->name('api.mobile.member.auth.member-data');
    Route::post('/auth/register', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'register'])->name('api.mobile.member.auth.register')->middleware('throttle:5,1');
    Route::post('/auth/login', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'login'])->name('api.mobile.member.auth.login');
    Route::post('/auth/forgot-password', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'forgotPassword'])->name('api.mobile.member.auth.forgot-password');
    Route::post('/auth/reset-password', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'resetPassword'])->name('api.mobile.member.auth.reset-password');
    Route::post('/auth/resend-verification', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'resendVerificationEmail'])->name('api.mobile.member.auth.resend-verification');
    Route::get('/auth/occupations', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'getOccupations'])->name('api.mobile.member.auth.occupations');
    
    // Debug route - test token validation (NO AUTH - untuk debugging)
    // Support both GET and OPTIONS (for CORS preflight)
    Route::match(['GET', 'OPTIONS'], '/auth/test-token', function (Request $request) {
        // Handle OPTIONS preflight request
        if ($request->getMethod() === 'OPTIONS') {
            return response()->json([], 200)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, Accept');
        }
        
        try {
            $token = $request->bearerToken();
            $authHeader = $request->header('Authorization');
            $allHeaders = $request->headers->all();
            
            $result = [
                'success' => true,
                'has_token' => $token !== null,
                'token_preview' => $token ? substr($token, 0, 30) . '...' : 'no token',
                'token_length' => $token ? strlen($token) : 0,
                'authorization_header' => $authHeader,
                'authorization_header_raw' => $request->server('HTTP_AUTHORIZATION'),
                'all_headers' => $allHeaders,
            ];
            
            // Try to find token in database
            if ($token) {
                $tokenParts = explode('|', $token);
                if (count($tokenParts) === 2) {
                    $tokenId = $tokenParts[0];
                    
                    $dbToken = \DB::table('personal_access_tokens')
                        ->where('id', $tokenId)
                        ->first();
                    
                    $result['token_parsed'] = true;
                    $result['token_id'] = $tokenId;
                    $result['db_token_found'] = $dbToken !== null;
                    
                    if ($dbToken) {
                        $result['db_token_info'] = [
                            'id' => $dbToken->id,
                            'tokenable_id' => $dbToken->tokenable_id,
                            'tokenable_type' => $dbToken->tokenable_type,
                            'name' => $dbToken->name,
                            'last_used_at' => $dbToken->last_used_at,
                            'expires_at' => $dbToken->expires_at,
                            'created_at' => $dbToken->created_at,
                        ];
                        
                        // Try to get member
                        if ($dbToken->tokenable_type === 'App\\Models\\MemberAppsMember') {
                            $member = \App\Models\MemberAppsMember::find($dbToken->tokenable_id);
                            $result['member_found'] = $member !== null;
                            if ($member) {
                                $result['member_info'] = [
                                    'id' => $member->id,
                                    'member_id' => $member->member_id,
                                    'email' => $member->email,
                                    'nama_lengkap' => $member->nama_lengkap,
                                ];
                            }
                        }
                    }
                } else {
                    $result['token_parsed'] = false;
                    $result['error'] = 'Token format invalid - should be {id}|{hash}';
                }
            }
            
            \Log::info('Test Token Debug', $result);
            
            return response()->json($result, 200);
        } catch (\Exception $e) {
            \Log::error('Test Token Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    });
    
    // Debug route - test dengan auth:sanctum (TEMPORARY - hapus setelah fix)
    Route::get('/auth/test-token-auth', function (Request $request) {
        $token = $request->bearerToken();
        $user = $request->user();
        
        \Log::info('Test Token Debug (With Auth)', [
            'has_token' => $token !== null,
            'token_preview' => $token ? substr($token, 0, 30) . '...' : 'no token',
            'user_authenticated' => $user !== null,
            'user_id' => $user ? $user->id : null,
            'user_email' => $user ? $user->email : null,
        ]);
        
        return response()->json([
            'has_token' => $token !== null,
            'token_preview' => $token ? substr($token, 0, 30) . '...' : 'no token',
            'user_authenticated' => $user !== null,
            'user_id' => $user ? $user->id : null,
            'user_email' => $user ? $user->email : null,
        ]);
    })->middleware('auth:sanctum');
    
    // Protected routes (require auth)
    Route::middleware(['auth:sanctum'])->group(function () {
                // Auth
                Route::post('/auth/logout', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'logout'])->name('api.mobile.member.auth.logout');
                Route::get('/auth/me', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'me'])->name('api.mobile.member.auth.me');
                Route::post('/auth/upload-photo', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'uploadPhoto'])->name('api.mobile.member.auth.upload-photo');
                Route::post('/auth/update-notification-preference', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'updateNotificationPreference'])->name('api.mobile.member.auth.update-notification-preference');
                Route::post('/auth/change-password', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'changePassword'])->name('api.mobile.member.auth.change-password');
                Route::post('/auth/change-mobile-number', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'changeMobileNumber'])->name('api.mobile.member.auth.change-mobile-number');
                Route::put('/auth/update-profile', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'updateProfile'])->name('api.mobile.member.auth.update-profile');
        
        // Device Token Management
        Route::post('/device-token/register', [\App\Http\Controllers\Mobile\Member\DeviceTokenController::class, 'register'])->name('api.mobile.member.device-token.register');
        Route::post('/device-token/unregister', [\App\Http\Controllers\Mobile\Member\DeviceTokenController::class, 'unregister'])->name('api.mobile.member.device-token.unregister');
        Route::get('/device-token', [\App\Http\Controllers\Mobile\Member\DeviceTokenController::class, 'index'])->name('api.mobile.member.device-token.index');
        
        // Notifications
        Route::get('/notifications', [\App\Http\Controllers\Mobile\Member\NotificationController::class, 'index'])->name('api.mobile.member.notifications.index');
        Route::get('/notifications/unread-count', [\App\Http\Controllers\Mobile\Member\NotificationController::class, 'unreadCount'])->name('api.mobile.member.notifications.unread-count');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\Mobile\Member\NotificationController::class, 'markAsRead'])->name('api.mobile.member.notifications.mark-as-read');
        Route::post('/notifications/read-all', [\App\Http\Controllers\Mobile\Member\NotificationController::class, 'markAllAsRead'])->name('api.mobile.member.notifications.mark-all-as-read');
        
        // Member Spending
        Route::get('/spending/rolling-12-month', [\App\Http\Controllers\Mobile\Member\MemberSpendingController::class, 'getRolling12MonthSpending'])->name('api.mobile.member.spending.rolling-12-month');
        Route::get('/spending/monthly-history', [\App\Http\Controllers\Mobile\Member\MemberSpendingController::class, 'getMonthlyHistory'])->name('api.mobile.member.spending.monthly-history');
                Route::get('/vouchers', [\App\Http\Controllers\Mobile\Member\VoucherController::class, 'index'])->name('api.mobile.member.vouchers.index');
                Route::get('/vouchers/store', [\App\Http\Controllers\Mobile\Member\VoucherController::class, 'store'])->name('api.mobile.member.vouchers.store');
                Route::post('/vouchers/purchase', [\App\Http\Controllers\Mobile\Member\VoucherController::class, 'purchase'])->name('api.mobile.member.vouchers.purchase');
                
                // Feedback
                Route::get('/feedback', [\App\Http\Controllers\Mobile\Member\FeedbackController::class, 'index'])->name('api.mobile.member.feedback.index');
                Route::get('/feedback/outlets', [\App\Http\Controllers\Mobile\Member\FeedbackController::class, 'getOutlets'])->name('api.mobile.member.feedback.outlets');
                Route::post('/feedback', [\App\Http\Controllers\Mobile\Member\FeedbackController::class, 'store'])->name('api.mobile.member.feedback.store');
                Route::post('/feedback/{id}/reply', [\App\Http\Controllers\Mobile\Member\FeedbackController::class, 'reply'])->name('api.mobile.member.feedback.reply');
                
                // Outlets
                Route::get('/outlets/nearest', [OutletController::class, 'getNearestOutlets'])->name('api.mobile.member.outlets.nearest');
        
        // TODO: Add more mobile member API routes here
        // - Profile
        // - Points
        // - Vouchers
        // - etc.
    });
});


// POS Order Sync Routes (require shared API key when POS_SYNC_API_KEY is set)
Route::prefix('pos')->middleware(['pos.sync.key', 'throttle:120,1'])->group(function () {
    Route::post('/orders/sync', [PosOrderController::class, 'syncOrder'])->name('api.pos.orders.sync');
    Route::get('/orders/check-exists', [PosOrderController::class, 'checkOrderExists'])->name('api.pos.orders.check-exists');
    Route::post('/orders/rollback-member', [PosOrderController::class, 'rollbackMemberTransaction'])->name('api.pos.orders.rollback-member');
    Route::post('/orders/void', [PosOrderController::class, 'voidOrder'])->name('api.pos.orders.void');
    Route::get('/void/settings', [\App\Http\Controllers\PosVoidItemRequestController::class, 'getSettingsFromPos'])->name('api.pos.void.settings');
    Route::get('/void/item-approvers', [\App\Http\Controllers\PosVoidItemRequestController::class, 'searchApproversForPos'])->name('api.pos.void.item-approvers');
    Route::post('/void/item-request', [\App\Http\Controllers\PosVoidItemRequestController::class, 'storeFromPos'])->name('api.pos.void.item-request');
    Route::post('/void/item-request/reassign-approvers', [\App\Http\Controllers\PosVoidItemRequestController::class, 'reassignApproversFromPos'])->name('api.pos.void.item-request.reassign');
    Route::get('/void/item-request/status', [\App\Http\Controllers\PosVoidItemRequestController::class, 'pollStatusFromPos'])->name('api.pos.void.item-request.status');
});

// POS Dummy Sync Routes (isolated from main pos order controller)
// throttle lebih longgar: sync dummy bisa ratusan order + check-exists
Route::prefix('pos-dummy')->middleware(['pos.sync.key', 'throttle:300,1'])->group(function () {
    Route::post('/orders/sync', [PosDummySyncController::class, 'syncOrder'])->name('api.pos-dummy.orders.sync');
    Route::get('/orders/check-exists', [PosDummySyncController::class, 'checkOrderExists'])->name('api.pos-dummy.orders.check-exists');
    Route::post('/orders/check-exists-batch', [PosDummySyncController::class, 'checkOrderExistsBatch'])->name('api.pos-dummy.orders.check-exists-batch');
});

// Closing Shift Routes (API key wajib jika outlet sudah enabled di POS sync keys)
Route::prefix('closing-shift')->middleware(['pos.sync.key', 'throttle:120,1'])->group(function () {
    Route::post('/sync-order', [ClosingShiftController::class, 'syncOrderToPusat'])->name('api.closing-shift.sync-order');
    Route::get('/today-mtd', [ClosingShiftController::class, 'getTodayAndMTDData'])->name('api.closing-shift.today-mtd');
    Route::get('/investors', [ClosingShiftController::class, 'getInvestorsData'])->name('api.closing-shift.investors');
    Route::get('/summary-report', [ClosingShiftController::class, 'getSummaryReport'])->name('api.closing-shift.summary-report');
    Route::get('/retail-food', [ClosingShiftController::class, 'getRetailFoodByShift'])->name('api.closing-shift.retail-food');
    Route::get('/retail-non-food', [ClosingShiftController::class, 'getRetailNonFoodByShift'])->name('api.closing-shift.retail-non-food');
    Route::get('/unsynced-orders-count', [ClosingShiftController::class, 'checkUnsyncedOrdersCount'])->name('api.closing-shift.unsynced-orders-count');
});

// POS – validasi & mark DP & update status
Route::get('/reservations/validate-dp-code', [\App\Http\Controllers\ReservationController::class, 'apiValidateDpCode']);
Route::get('/reservations/status-by-number', [\App\Http\Controllers\ReservationController::class, 'apiStatusByNumber']);
Route::get('/reservations/availability-layout', [\App\Http\Controllers\ReservationController::class, 'apiAvailabilityLayout']);
Route::get('/reservations/public-settings', [\App\Http\Controllers\ReservationController::class, 'apiPublicSettings']);
// Website reservation submit (same controller as approval-app; public, no auth)
Route::post('/reservations', [\App\Http\Controllers\ReservationController::class, 'apiStore']);
Route::get('/self-order/menu', [\App\Http\Controllers\MenuBookController::class, 'apiSelfOrderMenuByOutlet']);
Route::post('/self-order/checkout', [\App\Http\Controllers\MenuBookController::class, 'apiSelfOrderCheckout']);

// POS reservation mutate — per-outlet key when enabled
Route::middleware(['pos.sync.key', 'throttle:60,1'])->group(function () {
    Route::post('/reservations/mark-dp-used', [\App\Http\Controllers\ReservationController::class, 'apiMarkDpUsed']);
    Route::patch('/reservations/{id}/status', [\App\Http\Controllers\ReservationController::class, 'apiUpdateStatus']);
});

// POS Sync Routes (API key wajib jika outlet sudah enabled di POS sync keys)
Route::prefix('pos/sync')->middleware(['pos.sync.key', 'throttle:120,1'])->group(function () {
    Route::post('/check-changes', [PosSyncController::class, 'checkChanges'])->name('api.pos.sync.check-changes');
    Route::post('/pos-design', [PosDesignSyncController::class, 'syncSnapshot'])
        ->name('api.pos.sync.pos-design');
    Route::get('/users', [PosSyncController::class, 'syncUsers'])->name('api.pos.sync.users');
    Route::get('/categories', [PosSyncController::class, 'syncCategories'])->name('api.pos.sync.categories');
    Route::get('/sub-categories', [PosSyncController::class, 'syncSubCategories'])->name('api.pos.sync.sub-categories');
    Route::get('/units', [PosSyncController::class, 'syncUnits'])->name('api.pos.sync.units');
    Route::get('/items', [PosSyncController::class, 'syncItems'])->name('api.pos.sync.items');
    Route::get('/item-images', [PosSyncController::class, 'syncItemImages'])->name('api.pos.sync.item-images');
    Route::get('/item-prices', [PosSyncController::class, 'syncItemPrices'])->name('api.pos.sync.item-prices');
    Route::get('/modifiers', [PosSyncController::class, 'syncModifiers'])->name('api.pos.sync.modifiers');
    Route::get('/modifier-options', [PosSyncController::class, 'syncModifierOptions'])->name('api.pos.sync.modifier-options');
    Route::get('/item-modifier-options', [PosSyncController::class, 'syncItemModifierOptions'])->name('api.pos.sync.item-modifier-options');
    Route::get('/promos', [PosSyncController::class, 'syncPromos'])->name('api.pos.sync.promos');
    Route::get('/payment-types', [PosSyncController::class, 'syncPaymentTypes'])->name('api.pos.sync.payment-types');
    Route::get('/reservations', [PosSyncController::class, 'syncReservations'])->name('api.pos.sync.reservations');
    Route::get('/self-orders', [PosSyncController::class, 'syncSelfOrders'])->name('api.pos.sync.self-orders');
    Route::get('/investors', [PosSyncController::class, 'syncInvestors'])->name('api.pos.sync.investors');
    Route::get('/officer-checks', [PosSyncController::class, 'syncOfficerChecks'])->name('api.pos.sync.officer-checks');
    Route::get('/retail-food', [PosSyncController::class, 'syncRetailFood'])->name('api.pos.sync.retail-food');
    Route::get('/item-boms', [PosSyncController::class, 'syncItemBoms'])->name('api.pos.sync.item-boms');
    Route::get('/outlet-food-stock', [PosSyncController::class, 'syncOutletFoodStock'])->name('api.pos.sync.outlet-food-stock');
});

// PR Foods routes - moved to web.php for web app usage

// Purchase Order Ops API routes
Route::get('/pr-ops/available', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'getAvailablePR']);

// PR Tracking Report API
Route::get('/pr-tracking-report', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getPRTrackingReport']);

// Organization Chart API routes
Route::get('/organization-chart', [\App\Http\Controllers\OrganizationChartController::class, 'getOrganizationData']);
Route::get('/organization-chart/outlets', [\App\Http\Controllers\OrganizationChartController::class, 'getOutlets']);
Route::get('/organization-chart/outlet/{outletId}', [\App\Http\Controllers\OrganizationChartController::class, 'getOrganizationByOutlet']);
Route::get('/organization-chart/debug', [\App\Http\Controllers\OrganizationChartController::class, 'debugData']);
Route::get('/divisions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getDivisions']);

// Payment API routes

// Daily Report API routes
Route::get('/daily-report/summary-rating', [\App\Http\Controllers\DailyReportController::class, 'getSummaryRating']);
Route::get('/daily-report/regions', [\App\Http\Controllers\DailyReportController::class, 'getRegions']);
Route::get('/daily-report/department-ratings', [\App\Http\Controllers\DailyReportController::class, 'getDepartmentRatings']);

// User Profile Upload Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/user/upload-avatar', [\App\Http\Controllers\UserController::class, 'uploadAvatar'])->name('api.user.upload-avatar');
    Route::post('/user/upload-banner', [\App\Http\Controllers\UserController::class, 'uploadBanner'])->name('api.user.upload-banner');
});

// Live Support Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/support/conversations', [\App\Http\Controllers\LiveSupportController::class, 'createConversation'])->name('api.support.create-conversation');
    Route::get('/support/conversations', [\App\Http\Controllers\LiveSupportController::class, 'getUserConversations'])->name('api.support.get-conversations');
    Route::get('/support/conversations/{id}/messages', [\App\Http\Controllers\LiveSupportController::class, 'getConversationMessages'])->name('api.support.get-messages');
    Route::post('/support/conversations/{id}/messages', [\App\Http\Controllers\LiveSupportController::class, 'sendMessage'])->name('api.support.send-message');
    Route::get('/support/conversations/{conversationId}/messages/{messageId}/files/{fileIndex}', [\App\Http\Controllers\LiveSupportController::class, 'serveAttachment'])->name('api.support.serve-attachment');
    
    // Admin routes
    Route::get('/support/admin/conversations', [\App\Http\Controllers\LiveSupportController::class, 'getAllConversations'])->name('api.support.admin.get-conversations');
    Route::get('/support/admin/mention-users', [\App\Http\Controllers\LiveSupportController::class, 'searchMentionUsers'])->name('api.support.admin.mention-users');
    Route::post('/support/admin/conversations/{id}/reply', [\App\Http\Controllers\LiveSupportController::class, 'adminReply'])->name('api.support.admin.reply');
    Route::put('/support/admin/conversations/{id}/status', [\App\Http\Controllers\LiveSupportController::class, 'updateConversationStatus'])->name('api.support.admin.update-status');
});

// AI Analytics Routes - Moved to web.php for session-based auth
// Route::middleware(['auth:web'])->prefix('ai')->group(function () {
//     Route::get('/insight', [\App\Http\Controllers\AIAnalyticsController::class, 'getAutoInsight'])->name('api.ai.insight');
// });

// Web Profile API Routes (Public - for frontend website)
Route::prefix('web-profile')->group(function () {
    Route::get('/pages', [\App\Http\Controllers\WebProfileController::class, 'apiPages'])->name('api.web-profile.pages');
    Route::get('/pages/{slug}', [\App\Http\Controllers\WebProfileController::class, 'apiPage'])->name('api.web-profile.page');
    Route::get('/pages/{id}/sections', [\App\Http\Controllers\WebProfileController::class, 'apiPageSections'])->name('api.web-profile.page-sections');
    Route::get('/menu', [\App\Http\Controllers\WebProfileController::class, 'apiMenu'])->name('api.web-profile.menu');
    Route::get('/gallery', [\App\Http\Controllers\WebProfileController::class, 'apiGallery'])->name('api.web-profile.gallery');
    Route::get('/banners', [\App\Http\Controllers\WebProfileController::class, 'apiBanners'])->name('api.web-profile.banners');
    Route::get('/promo-slides', [\App\Http\Controllers\WebProfileController::class, 'apiPromoSlides'])->name('api.web-profile.promo-slides');
    Route::get('/brands', [\App\Http\Controllers\WebProfileController::class, 'apiBrands'])->name('api.web-profile.brands');
    Route::get('/home-blocks', [\App\Http\Controllers\WebProfileController::class, 'apiHomeBlocks'])->name('api.web-profile.home-blocks');
    Route::get('/home-service-packages', [\App\Http\Controllers\WebProfileController::class, 'apiHomeServicePackages'])->name('api.web-profile.home-service-packages');
    Route::get('/outlet-landings', [\App\Http\Controllers\WebProfileOutletLandingController::class, 'apiIndex'])->name('api.web-profile.outlet-landings');
    Route::get('/outlet-landings/{slug}', [\App\Http\Controllers\WebProfileOutletLandingController::class, 'apiShow'])->name('api.web-profile.outlet-landings.show');
    Route::get('/justus-apps-page', [\App\Http\Controllers\WebProfileController::class, 'apiJustusAppsPage'])->name('api.web-profile.justus-apps-page');
    Route::get('/about-page', [\App\Http\Controllers\WebProfileController::class, 'apiAboutPage'])->name('api.web-profile.about-page');
    Route::get('/careers-page', [\App\Http\Controllers\WebProfileController::class, 'apiCareersPage'])->name('api.web-profile.careers-page');
    Route::get('/settings', [\App\Http\Controllers\WebProfileController::class, 'apiSettings'])->name('api.web-profile.settings');
    Route::get('/qris-image', [\App\Http\Controllers\WebProfileController::class, 'apiQrisImage'])
        ->middleware('throttle:20,1')
        ->name('api.web-profile.qris-image');
    Route::post('/contact', [\App\Http\Controllers\WebProfileController::class, 'apiContact'])->name('api.web-profile.contact');
});

