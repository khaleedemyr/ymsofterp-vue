<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\MaintenanceOrderController;
use App\Http\Controllers\ActionPlanController;
use App\Http\Controllers\MaintenanceTaskController;
use App\Http\Controllers\MaintenancePurchaseRequisitionController;
use App\Http\Controllers\MaintenanceBAController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\MaintenancePurchaseOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MTPOPaymentController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\DataLevelController;
use App\Http\Controllers\BpjsKategoriController;
use App\Http\Controllers\KpiKeyStrategyController;
use App\Http\Controllers\KpiParameterController;
use App\Http\Controllers\KpiTemplateController;
use App\Http\Controllers\KpiEvaluationController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\DivisiController;
use App\Http\Controllers\ManPowerOutletController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\WarehouseDivisionController;
use App\Http\Controllers\MenuTypeController;
use App\Http\Controllers\OutletMapDashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ModifierController;
use App\Http\Controllers\ModifierOptionController;
use App\Http\Controllers\PrFoodController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseOrderFoodsController;
use App\Http\Controllers\ItemBarcodeController;
use App\Http\Controllers\FoodGoodReceiveController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\ContraBonController;
use App\Http\Controllers\ContraBonPoVarianceReportController;
use App\Http\Controllers\FoodPaymentController;
use App\Http\Controllers\WarehouseTransferController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use App\Http\Controllers\FoodFloorOrderController;
use App\Http\Controllers\FoodStockBalanceController;
use App\Http\Controllers\RepackController;
use App\Http\Controllers\ButcherProcessController;
use App\Http\Controllers\MKProductionController;
use App\Http\Controllers\GoogleReviewController;
use App\Http\Controllers\GuestCommentFormController;
use App\Http\Controllers\ManualCsComplaintController;
use App\Http\Controllers\InstagramReviewController;
use App\Http\Controllers\CustomerVoiceCommandCenterController;
use App\Http\Controllers\ButcherReportController;
use App\Http\Controllers\StockCostReportController;
use App\Http\Controllers\ButcherAnalysisReportController;
use App\Http\Controllers\InternalUseWasteController;
use App\Http\Controllers\DeliveryOrderController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MenuBookController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\OpsKitchen\ActionPlanGuestReviewController;
use App\Http\Controllers\CostControlController;
use App\Http\Controllers\WarehouseSaleController;
use App\Http\Controllers\OutletFoodInventoryAdjustmentController;
use App\Http\Controllers\OutletInventoryReportController;
use App\Http\Controllers\OutletStockBalanceController;
use App\Http\Controllers\OutletInternalUseWasteController;
use App\Http\Controllers\RetailFoodController;
use App\Http\Controllers\RetailWarehouseFoodController;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\OutletFoodGoodReceiveController;
use App\Http\Controllers\GoodReceiveOutletSupplierController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\OutletPaymentController;
use App\Http\Controllers\NonFoodPaymentController;
use App\Http\Controllers\OutletPaymentSupplierController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\InvestorPageController;
use App\Http\Controllers\OfficerCheckController;
use App\Http\Controllers\WarehouseOutletController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\PaymentTypeController;
use App\Http\Controllers\RetailWarehouseSaleController;
use App\Http\Controllers\StockCutController;
use App\Http\Controllers\OutletDashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EmployeeLeaveBalanceReportController;
use App\Http\Controllers\LeaveTransactionReportController;
use App\Http\Controllers\UserPinController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\UserShiftController;
use App\Http\Controllers\ScheduleAttendanceCorrectionController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\VideoTutorialController;
use App\Http\Controllers\VideoTutorialGroupController;
use App\Http\Controllers\LmsController;
use App\Http\Controllers\LmsCategoryController;
// use App\Http\Controllers\LmsLessonController; // REMOVED - using sessions instead
use App\Http\Controllers\LmsEnrollmentController;
use App\Http\Controllers\LmsQuizController;
use App\Http\Controllers\LmsAssignmentController;
use App\Http\Controllers\LmsCertificateController;
use App\Http\Controllers\LmsDiscussionController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberReportsController;
use App\Http\Controllers\PointManagementController;
use App\Http\Controllers\SharedDocumentController;
use App\Http\Controllers\FoodGoodReceiveReportController;
use App\Http\Controllers\TrainingScheduleController;
use App\Http\Controllers\LmsCurriculumController;
use App\Http\Controllers\JabatanTrainingController;
use App\Http\Controllers\TrainingComplianceController;
use App\Http\Controllers\LeaveManagementController;
use App\Http\Controllers\CctvAccessRequestController;
use App\Http\Controllers\SopDevelopmentCompletionController;
use App\Http\Controllers\PosDesignSyncMonitorController;


Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Kebijakan Privasi (public, untuk link Play Store & kebijakan aplikasi)
Route::get('/privacy-policy', function () {
    return response()->view('privacy-policy')->header('Content-Type', 'text/html; charset=UTF-8');
})->name('privacy-policy');

Route::get('/kebijakan-privasi', function () {
    return response()->view('privacy-policy')->header('Content-Type', 'text/html; charset=UTF-8');
})->name('kebijakan-privasi');

// Ticket share — publik tanpa login
Route::get('/tickets/share/{token}', [\App\Http\Controllers\TicketController::class, 'publicShow'])
    ->name('tickets.public.show');

// Daily Report share — publik tanpa login
Route::get('/daily-report/share/{token}', [\App\Http\Controllers\DailyReportController::class, 'publicShow'])
    ->name('daily-report.public.show');

// Customer Voice case share — publik tanpa login
Route::get('/customer-voice/share/{token}', [CustomerVoiceCommandCenterController::class, 'publicShow'])
    ->name('customer-voice-command-center.public.show');

// QA2 Audit share — publik tanpa login
Route::get('/qa2-audits/share/{token}', [\App\Http\Controllers\Qa2AuditController::class, 'publicShow'])
    ->name('qa2-audits.public.show');

// Asset PDF share — temporary signed URL (tanpa login)
Route::get('/shared/asset-inventory-transfers/{id}/pdf', [\App\Http\Controllers\AssetInventoryTransferController::class, 'exportPdfShared'])
    ->middleware('signed')
    ->name('asset-inventory-transfers.shared-pdf');
Route::get('/shared/asset-owner-transfers/{id}/pdf', [\App\Http\Controllers\AssetOwnerTransferController::class, 'exportPdfShared'])
    ->middleware('signed')
    ->name('asset-owner-transfers.shared-pdf');
Route::get('/shared/asset-service-orders/{id}/pdf', [\App\Http\Controllers\AssetServiceOrderController::class, 'exportPdfShared'])
    ->middleware('signed')
    ->name('asset-service-orders.shared-pdf');
Route::get('/shared/asset-disposals/{id}/pdf', [\App\Http\Controllers\AssetDisposalController::class, 'exportPdfShared'])
    ->middleware('signed')
    ->name('asset-disposals.shared-pdf');

Route::get('/external/login', [\App\Http\Controllers\ExternalAuthController::class, 'showLogin'])
    ->name('external.login');
Route::post('/external/login', [\App\Http\Controllers\ExternalAuthController::class, 'login'])
    ->name('external.login.store');

// Alias login external untuk menghindari redirect rule pada path /external/*
Route::get('/login-external', [\App\Http\Controllers\ExternalAuthController::class, 'showLogin'])
    ->name('external.login.alias');
Route::post('/login-external', [\App\Http\Controllers\ExternalAuthController::class, 'login'])
    ->name('external.login.store.alias');

Route::middleware('auth:external')->group(function () {
    Route::get('/external/report-sales-simple', [\App\Http\Controllers\ExternalAuthController::class, 'salesReport'])
        ->name('external.sales-report');
    Route::get('/external/api/report/sales-simple', [\App\Http\Controllers\ExternalAuthController::class, 'salesSimpleReportApi'])
        ->name('external.api.report.sales-simple');
    Route::get('/external/api/outlets', [\App\Http\Controllers\ExternalAuthController::class, 'outlets'])
        ->name('external.api.outlets');
    Route::post('/external/logout', [\App\Http\Controllers\ExternalAuthController::class, 'logout'])
        ->name('external.logout');
});

Route::get('/dashboard', function () {
    return redirect('/home');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', function() {
        return redirect()->route('dashboard');
    })->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::patch('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.update-avatar');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar']);
    Route::post('/profile/banner', [ProfileController::class, 'updateBanner'])->name('profile.update-banner');
    Route::patch('/profile/documents', [ProfileController::class, 'updateDocuments'])->name('profile.update-documents');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/home', [\App\Http\Controllers\HomeController::class, 'show'])->name('home');
    Route::get('/home/regional-visit-summary', [\App\Http\Controllers\HomeController::class, 'regionalVisitSummary'])->name('home.regional-visit-summary');
    Route::get('/home/cvcc-regional-capa-pending', [\App\Http\Controllers\HomeController::class, 'cvccRegionalCapaPending'])->name('home.cvcc-regional-capa-pending');

    // Google Review scraper routes
    Route::get('/google-review', [GoogleReviewController::class, 'index'])->name('google-review.index');
    Route::get('/google-review/dashboard', [GoogleReviewController::class, 'dashboard'])->name('google-review.dashboard');
    Route::get('/google-review/dashboard/drilldown', [GoogleReviewController::class, 'dashboardDrilldown'])->name('google-review.dashboard.drilldown');
    Route::get('/google-review/dashboard/drilldown/export', [GoogleReviewController::class, 'dashboardDrilldownExport'])->name('google-review.dashboard.drilldown.export');
    Route::post('/google-review/fetch', [GoogleReviewController::class, 'scrapeReviews'])->name('google-review.fetch');
    Route::post('/google-review/fetch-apify', [GoogleReviewController::class, 'scrapeReviewsApify'])->name('google-review.fetch-apify');
    Route::get('/google-review/manual', [GoogleReviewController::class, 'manualIndex'])->name('google-review.manual.index');
    Route::post('/google-review/manual', [GoogleReviewController::class, 'manualStore'])->name('google-review.manual.store');
    Route::put('/google-review/manual/{id}', [GoogleReviewController::class, 'manualUpdate'])->name('google-review.manual.update');
    Route::delete('/google-review/manual/{id}', [GoogleReviewController::class, 'manualDestroy'])->name('google-review.manual.destroy');
    Route::get('/google-review/apify/items', [GoogleReviewController::class, 'apifyItems'])->name('google-review.apify.items');
    Route::get('/google-review/apify/export', [GoogleReviewController::class, 'exportApify'])->name('google-review.apify.export');
    Route::get('/scraped-reviews', [GoogleReviewController::class, 'getScrapedReviews'])->name('google-review.scraped');
    Route::get('/google-review/ai/reports', [GoogleReviewController::class, 'aiReportsIndex'])->name('google-review.ai.reports.index');
    Route::post('/google-review/ai/reports', [GoogleReviewController::class, 'aiReportStore'])->name('google-review.ai.reports.store');
    Route::get('/google-review/ai/reports/{id}', [GoogleReviewController::class, 'aiReportShow'])->name('google-review.ai.reports.show');
    Route::get('/google-review/ai/reports/{id}/status', [GoogleReviewController::class, 'aiReportStatus'])->name('google-review.ai.reports.status');
    Route::get('/google-review/ai/reports/{id}/export', [GoogleReviewController::class, 'aiReportExport'])->name('google-review.ai.reports.export');
    Route::put('/google-review/ai/items/{itemId}/severity', [GoogleReviewController::class, 'updateItemSeverity'])->name('google-review.ai.items.update-severity');
    Route::put('/google-review/ai/items/{itemId}/classification', [GoogleReviewController::class, 'updateItemClassification'])->name('google-review.ai.items.update-classification');

    Route::post('/google-review/instagram/sync-posts', [InstagramReviewController::class, 'syncPosts'])->name('google-review.instagram.sync-posts');
    Route::post('/google-review/instagram/sync-comments', [InstagramReviewController::class, 'syncComments'])->name('google-review.instagram.sync-comments');
    Route::get('/google-review/instagram/progress', [InstagramReviewController::class, 'progress'])->name('google-review.instagram.progress');
    Route::get('/google-review/instagram/stats', [InstagramReviewController::class, 'stats'])->name('google-review.instagram.stats');
    Route::get('/google-review/instagram/recent-posts', [InstagramReviewController::class, 'recentPosts'])->name('google-review.instagram.recent-posts');

    // Customer Voice Command Center (menu terpisah)
    Route::get('/customer-voice-command-center', [CustomerVoiceCommandCenterController::class, 'index'])
        ->name('customer-voice-command-center.index');
    Route::get('/customer-voice-command-center/archive-cases', [CustomerVoiceCommandCenterController::class, 'archiveCasesJson'])
        ->name('customer-voice-command-center.archive-cases');
    Route::get('/customer-voice-command-center/pending-capa-verifications', [CustomerVoiceCommandCenterController::class, 'pendingCapaVerificationsJson'])
        ->name('customer-voice-command-center.pending-capa-verifications');
    Route::get('/customer-voice-command-center/cases/{id}/brief', [CustomerVoiceCommandCenterController::class, 'caseBriefJson'])
        ->name('customer-voice-command-center.cases.brief');
    Route::get('/customer-voice-command-center/export-pdf', [CustomerVoiceCommandCenterController::class, 'exportPdf'])
        ->name('customer-voice-command-center.export-pdf');
    Route::get('/customer-voice-command-center/export-excel', [CustomerVoiceCommandCenterController::class, 'exportExcel'])
        ->name('customer-voice-command-center.export-excel');
    Route::get('/customer-voice-command-center/cases/{id}/capa/export-pdf', [CustomerVoiceCommandCenterController::class, 'exportCapaPdf'])
        ->name('customer-voice-command-center.cases.capa.export-pdf');
    Route::get('/customer-voice-command-center/cases/{id}/capa/export-excel', [CustomerVoiceCommandCenterController::class, 'exportCapaExcel'])
        ->name('customer-voice-command-center.cases.capa.export-excel');
    Route::post('/customer-voice-command-center/sync', [CustomerVoiceCommandCenterController::class, 'sync'])
        ->name('customer-voice-command-center.sync');
    Route::post('/customer-voice-command-center/cases/{id}/update', [CustomerVoiceCommandCenterController::class, 'updateCase'])
        ->name('customer-voice-command-center.cases.update');
    Route::post('/customer-voice-command-center/cases/{id}/regional', [CustomerVoiceCommandCenterController::class, 'assignRegionalUsers'])
        ->name('customer-voice-command-center.cases.regional');
    Route::post('/customer-voice-command-center/cases/{id}/note', [CustomerVoiceCommandCenterController::class, 'addNote'])
        ->name('customer-voice-command-center.cases.note');
    Route::post('/customer-voice-command-center/cases/{id}/capa', [CustomerVoiceCommandCenterController::class, 'saveCapa'])
        ->name('customer-voice-command-center.cases.capa');
    Route::delete('/customer-voice-command-center/cases/{id}/capa', [CustomerVoiceCommandCenterController::class, 'destroyCapa'])
        ->name('customer-voice-command-center.cases.capa.destroy');
    Route::post('/customer-voice-command-center/cases/{id}/capa/evidence', [CustomerVoiceCommandCenterController::class, 'uploadCapaEvidence'])
        ->name('customer-voice-command-center.cases.capa.evidence');
    Route::delete('/customer-voice-command-center/cases/{id}/capa/evidence/{evidenceId}', [CustomerVoiceCommandCenterController::class, 'deleteCapaEvidence'])
        ->name('customer-voice-command-center.cases.capa.evidence.destroy');
    Route::get('/customer-voice-command-center/capa/approvers', [CustomerVoiceCommandCenterController::class, 'getCapaApprovers'])
        ->name('customer-voice-command-center.capa.approvers');
    Route::post('/customer-voice-command-center/cases/{id}/capa/submit-approval', [CustomerVoiceCommandCenterController::class, 'submitCapaApproval'])
        ->name('customer-voice-command-center.cases.capa.submit-approval');
    Route::post('/customer-voice-command-center/cases/{id}/capa/approve', [CustomerVoiceCommandCenterController::class, 'approveCapa'])
        ->name('customer-voice-command-center.cases.capa.approve');
    Route::post('/customer-voice-command-center/cases/{id}/share-link', [CustomerVoiceCommandCenterController::class, 'generateShareLink'])
        ->name('customer-voice-command-center.cases.share-link');

    // Backward-compatibility for old menu/link path
    Route::redirect('/scrapper-google-review', '/google-review')->name('scrapper-google-review.index');

    Route::get('/guest-comment-forms', [GuestCommentFormController::class, 'index'])->name('guest-comment-forms.index');
    Route::get('/guest-comment-forms/gsi-dashboard', [GuestCommentFormController::class, 'gsiDashboard'])->name('guest-comment-forms.gsi-dashboard');
    Route::get('/guest-comment-forms/create', [GuestCommentFormController::class, 'create'])->name('guest-comment-forms.create');
    Route::post('/guest-comment-forms', [GuestCommentFormController::class, 'store'])->name('guest-comment-forms.store');
    Route::get('/guest-comment-forms/{guest_comment_form}', [GuestCommentFormController::class, 'show'])->name('guest-comment-forms.show');
    Route::get('/guest-comment-forms/{guest_comment_form}/verify', [GuestCommentFormController::class, 'verify'])->name('guest-comment-forms.verify');
    Route::put('/guest-comment-forms/{guest_comment_form}', [GuestCommentFormController::class, 'update'])->name('guest-comment-forms.update');
    Route::delete('/guest-comment-forms/{guest_comment_form}', [GuestCommentFormController::class, 'destroy'])->name('guest-comment-forms.destroy');

    Route::get('/manual-cs-complaints', [ManualCsComplaintController::class, 'index'])->name('manual-cs-complaints.index');
    Route::get('/manual-cs-complaints/create', [ManualCsComplaintController::class, 'create'])->name('manual-cs-complaints.create');
    Route::post('/manual-cs-complaints', [ManualCsComplaintController::class, 'store'])->name('manual-cs-complaints.store');
    Route::post('/manual-cs-complaints/{manualCsComplaint}/sync', [ManualCsComplaintController::class, 'sync'])->name('manual-cs-complaints.sync');
    Route::delete('/manual-cs-complaints/{manualCsComplaint}', [ManualCsComplaintController::class, 'destroy'])->name('manual-cs-complaints.destroy');
    
    // OPTIMASI: Single endpoint untuk semua pending approvals (mengurangi API calls dari 15+ menjadi 1)
    Route::get('/api/pending-approvals/all', [\App\Http\Controllers\PendingApprovalController::class, 'getAllPendingApprovals'])->name('pending-approvals.all');
    Route::post('/api/pending-approvals/clear-cache', [\App\Http\Controllers\PendingApprovalController::class, 'clearCache'])->name('pending-approvals.clear-cache');
    
    // API route for user announcements
    Route::get('/api/user-announcements', [AnnouncementController::class, 'getUserAnnouncements'])->name('api.user-announcements');
    
    // API routes for user pins
    Route::get('/api/user-pins', [\App\Http\Controllers\UserPinController::class, 'index'])->name('api.user-pins');
    Route::post('/api/user-pins', [\App\Http\Controllers\UserPinController::class, 'store'])->name('api.user-pins.store');
    Route::put('/api/user-pins/{id}', [\App\Http\Controllers\UserPinController::class, 'update'])->name('api.user-pins.update');
    Route::delete('/api/user-pins/{id}', [\App\Http\Controllers\UserPinController::class, 'destroy'])->name('api.user-pins.destroy');
    Route::get('/api/outlets', [\App\Http\Controllers\UserPinController::class, 'getOutlets'])->name('api.outlets');
    
    // Quiz API routes
    Route::post('/api/quiz/start-attempt', [\App\Http\Controllers\QuizController::class, 'startAttempt'])->name('api.quiz.start-attempt');
    Route::post('/api/quiz/submit-attempt', [\App\Http\Controllers\QuizController::class, 'submitAttempt'])->name('api.quiz.submit-attempt');
    Route::get('/api/quiz/results/{attemptId}', [\App\Http\Controllers\QuizController::class, 'getResults'])->name('api.quiz.results');
    
    // Quiz attempt view routes
    Route::get('/lms/quiz/{quizId}/attempt/{attemptId}', [\App\Http\Controllers\QuizController::class, 'showAttempt'])->name('lms.quiz.attempt');
    Route::get('/lms/quiz/results/{attemptId}', [\App\Http\Controllers\QuizController::class, 'showResults'])->name('lms.quiz.results');
    
    // Material file viewer routes
    Route::get('/lms/material/{materialId}/view/{fileId}', [\App\Http\Controllers\TrainingScheduleController::class, 'viewMaterialFile'])->name('lms.material.view');
    
    // Training review routes
    Route::post('/lms/training/review', [\App\Http\Controllers\TrainingScheduleController::class, 'submitReview'])->name('lms.training.review');
    Route::get('/lms/training/{trainingScheduleId}/reviews', [\App\Http\Controllers\TrainingScheduleController::class, 'getTrainingReviews'])->name('lms.training.reviews');
    
    // Questionnaire API routes
    Route::post('/api/questionnaire/start-response', [\App\Http\Controllers\QuestionnaireController::class, 'startResponse'])->name('api.questionnaire.start-response');
    Route::post('/api/questionnaire/submit-response', [\App\Http\Controllers\QuestionnaireController::class, 'submitResponse'])->name('api.questionnaire.submit-response');
    Route::get('/api/questionnaire/results/{responseId}', [\App\Http\Controllers\QuestionnaireController::class, 'getResults'])->name('api.questionnaire.results');
    
    // Training Feedback API routes
    Route::post('/api/training/feedback', [\App\Http\Controllers\FeedbackController::class, 'submitFeedback'])->name('api.training.feedback');
    Route::get('/api/training/feedback/{scheduleId}', [\App\Http\Controllers\FeedbackController::class, 'getFeedback'])->name('api.training.feedback.get');
    Route::get('/api/training/feedback/{scheduleId}/stats', [\App\Http\Controllers\FeedbackController::class, 'getFeedbackStats'])->name('api.training.feedback.stats');
    
    // Training History API routes
    Route::post('/api/training/checkout', [\App\Http\Controllers\TrainingScheduleController::class, 'checkoutTraining'])->name('api.training.checkout');
    Route::get('/api/training/history', [\App\Http\Controllers\TrainingScheduleController::class, 'getUserTrainingHistory'])->name('api.training.history');
    Route::get('/api/training/history/{historyId}', [\App\Http\Controllers\TrainingScheduleController::class, 'getTrainingHistoryDetails'])->name('api.training.history.details');
    
    // Training Material Completion API routes
    Route::post('/api/training/material/complete', [\App\Http\Controllers\TrainingScheduleController::class, 'markMaterialCompleted'])->name('api.training.material.complete');
    
    // Tambahkan route untuk Maintenance Order
    Route::get('/maintenance-order', function () {
        return Inertia::render('MaintenanceOrder/index');
    })->name('maintenance-order');

    // Route untuk Maintenance Order List View
    Route::get('/maintenance-order/list', function () {
        return Inertia::render('MaintenanceOrder/List');
    })->name('maintenance-order.list');

    // Route untuk Maintenance Order Detail
    Route::get('/maintenance-order/{id}', function ($id) {
        return Inertia::render('MaintenanceOrder/Detail', ['id' => $id]);
    })->name('maintenance-order.detail');

    // Route untuk Maintenance Order Edit
    Route::get('/maintenance-order/{id}/edit', function ($id) {
        return Inertia::render('MaintenanceOrder/Edit', ['id' => $id]);
    })->name('maintenance-order.edit');

    Route::post('/signature', [SignatureController::class, 'store'])->name('signature.store');

    Route::get('/dashboard-maintenance', function () {
        return Inertia::render('Dashboard/index');
    })->name('dashboard.maintenance');

    Route::post('/announcement/{id}/publish', [AnnouncementController::class, 'publish'])->name('announcement.publish');

    Route::resource('marketing-visit-checklist', \App\Http\Controllers\MarketingVisitChecklistController::class);
    Route::get('marketing-visit-checklist/{id}/export', [\App\Http\Controllers\MarketingVisitChecklistController::class, 'export'])->name('marketing-visit-checklist.export');
    
    // Coaching routes
    Route::resource('coaching', \App\Http\Controllers\CoachingController::class);
    Route::get('coaching/search-users', [\App\Http\Controllers\CoachingController::class, 'searchUsers'])->name('coaching.search-users');
    Route::post('coaching/{coaching}/approve', [\App\Http\Controllers\CoachingController::class, 'approve'])->name('coaching.approve');
    Route::post('coaching/{coaching}/reject', [\App\Http\Controllers\CoachingController::class, 'reject'])->name('coaching.reject');

    // Monitoring sync POS Design (snapshot per outlet + histori)
    Route::get('/admin/pos-design-sync-monitor', [PosDesignSyncMonitorController::class, 'index'])
        ->name('admin.pos-design-sync-monitor.index');

    // Viewer layout POS Design hasil sinkronisasi
    Route::get('/admin/pos-design-sync-layout', [PosDesignSyncMonitorController::class, 'layout'])
        ->name('admin.pos-design-sync-layout.index');

    // Update setting reservasi meja hasil sinkronisasi
    Route::post('/admin/pos-design-sync-layout/reservation-setting', [PosDesignSyncMonitorController::class, 'updateReservationSetting'])
        ->name('admin.pos-design-sync-layout.reservation-setting');
});

// API routes for coaching (outside middleware group)
Route::get('/api/coaching/user-sanctions', [\App\Http\Controllers\CoachingController::class, 'getUserActiveSanctions'])->name('coaching.user-sanctions');
Route::get('/api/coaching/pending-approvals', [\App\Http\Controllers\CoachingController::class, 'getPendingApprovals'])->name('coaching.pending-approvals');

// Action Plan Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/api/action-plans', [ActionPlanController::class, 'store']);
    Route::get('/api/action-plans/task/{taskId}', [ActionPlanController::class, 'getByTask']);
    Route::delete('/api/action-plans/media/{mediaId}', [ActionPlanController::class, 'deleteMedia']);
});

Route::post('/maintenance-tasks/{task}/update-status', [MaintenanceTaskController::class, 'updateStatus'])->name('maintenance-tasks.update-status');

Route::get('/api/maintenance-tasks/{task}/timeline', [MaintenanceTaskController::class, 'timeline']);

Route::get('/api/maintenance-tasks/{task}/purchase-requisitions', [MaintenanceTaskController::class, 'purchaseRequisitions']);
Route::post('/api/maintenance-tasks/{task}/purchase-requisitions', [MaintenanceTaskController::class, 'storePurchaseRequisition']);

Route::get('/api/maintenance-purchase-requisitions/generate-number', [MaintenanceTaskController::class, 'generatePrNumber']);

Route::get('/api/units', [MaintenanceTaskController::class, 'getUnits']);

Route::delete('/api/maintenance-purchase-requisitions/{id}', [MaintenanceTaskController::class, 'deletePurchaseRequisition']);

// PR Approval Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/api/maintenance-purchase-requisitions/{id}/approve', [MaintenancePurchaseRequisitionController::class, 'approve']);
    Route::get('/api/maintenance-purchase-requisitions/{id}/approval-status', [MaintenancePurchaseRequisitionController::class, 'getApprovalStatus']);
});

Route::get('/maintenance-ba/{id}/preview', [MaintenanceBAController::class, 'preview'])
    ->middleware(['auth'])
    ->name('maintenance.ba.preview');

Route::get('/maintenance-pr/{id}/preview', [MaintenancePurchaseRequisitionController::class, 'preview'])
    ->middleware(['auth'])
    ->name('maintenance.pr.preview');

Route::get('/maintenance-po/{id}/preview', [MaintenancePurchaseOrderController::class, 'preview'])
    ->middleware(['auth'])
    ->name('maintenance.po.preview');

Route::post('/api/maintenance-tasks/{task}/bidding-items-pdf', [\App\Http\Controllers\MaintenanceTaskController::class, 'exportBiddingItemsPdf']);

Route::post('/api/maintenance-tasks/bidding-offers', [\App\Http\Controllers\MaintenanceTaskController::class, 'storeBiddingOffer']);

Route::get('/api/maintenance-tasks/bidding-offers', [\App\Http\Controllers\MaintenanceTaskController::class, 'getBiddingOffers']);

Route::post('/api/maintenance-tasks/create-po-from-bidding', [\App\Http\Controllers\MaintenanceTaskController::class, 'createPOFromBidding']);

Route::get('/api/maintenance-tasks/bidding-history', [\App\Http\Controllers\MaintenanceTaskController::class, 'getBiddingHistory']);

// MT PO Payment Routes
Route::middleware(['auth', 'verified'])->prefix('mt-po-payment')->name('mt-po-payment.')->group(function () {
    Route::get('/', [MTPOPaymentController::class, 'index'])->name('index');
    Route::get('/history', [MTPOPaymentController::class, 'history'])->name('history');
    // Route lain jika perlu
});

Route::get('/maintenance-schedule', [MaintenanceTaskController::class, 'schedule']);

Route::get('/maintenance-order/schedule-calendar', fn() => inertia('MaintenanceOrder/ScheduleCalendar'));

Route::middleware(['auth'])->group(function () {
    Route::get('/announcement', [AnnouncementController::class, 'index'])->name('announcement.index');
    Route::get('/announcement/create', [AnnouncementController::class, 'create'])->name('announcement.create');
    Route::post('/announcement', [AnnouncementController::class, 'store'])->name('announcement.store');
    Route::get('/announcement/{id}', [AnnouncementController::class, 'show'])->name('announcement.show');
    Route::get('/announcement/{id}/edit', [AnnouncementController::class, 'edit'])->name('announcement.edit');
    Route::put('/announcement/{id}', [AnnouncementController::class, 'update'])->name('announcement.update');
    Route::delete('/announcement/{id}', [AnnouncementController::class, 'destroy'])->name('announcement.destroy');
    Route::resource('categories', CategoryController::class);
    Route::resource('chart-of-accounts', App\Http\Controllers\ChartOfAccountController::class);
    // API endpoint for COA dropdown used by Non Food Payment form
    Route::get('/api/chart-of-accounts/dropdown', [App\Http\Controllers\ChartOfAccountController::class, 'dropdown'])->name('chart-of-accounts.dropdown');
    Route::patch('chart-of-accounts/{id}/toggle-status', [App\Http\Controllers\ChartOfAccountController::class, 'toggleStatus'])->name('chart-of-accounts.toggle-status');
    Route::resource('jurnal', App\Http\Controllers\JurnalController::class);
    Route::post('jurnal/{id}/post', [App\Http\Controllers\JurnalController::class, 'post'])->name('jurnal.post');
    Route::post('jurnal/{id}/cancel', [App\Http\Controllers\JurnalController::class, 'cancel'])->name('jurnal.cancel');
    
    Route::patch('/categories/{id}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');

    // Master Report routes
    Route::get('/master-report', [\App\Http\Controllers\MasterReportController::class, 'index'])->name('master-report.index');
    Route::post('/master-report', [\App\Http\Controllers\MasterReportController::class, 'store'])->name('master-report.store');
    Route::put('/master-report/{id}', [\App\Http\Controllers\MasterReportController::class, 'update'])->name('master-report.update');
    Route::delete('/master-report/{id}', [\App\Http\Controllers\MasterReportController::class, 'destroy'])->name('master-report.destroy');
    Route::patch('/master-report/{id}/toggle-status', [\App\Http\Controllers\MasterReportController::class, 'toggleStatus'])->name('master-report.toggle-status');
    Route::get('/master-report/next-area-code', [\App\Http\Controllers\MasterReportController::class, 'getNextAreaCode'])->name('master-report.next-area-code');

    // Daily Report routes
    Route::get('/daily-report', [\App\Http\Controllers\DailyReportController::class, 'index'])->name('daily-report.index');
    Route::get('/daily-report/create', [\App\Http\Controllers\DailyReportController::class, 'create'])->name('daily-report.create');
    Route::post('/daily-report', [\App\Http\Controllers\DailyReportController::class, 'store'])->name('daily-report.store');
    Route::get('/daily-report/areas', [\App\Http\Controllers\DailyReportController::class, 'getAreas'])->name('daily-report.areas');
    Route::post('/daily-report/upload-documentation', [\App\Http\Controllers\DailyReportController::class, 'uploadDocumentation'])->name('daily-report.upload-documentation');
    Route::get('/daily-report/{id}', [\App\Http\Controllers\DailyReportController::class, 'show'])->name('daily-report.show');
    Route::post('/daily-report/{id}/share-link', [\App\Http\Controllers\DailyReportController::class, 'generateShareLink'])->name('daily-report.share-link');
    Route::get('/daily-report/{id}/inspect', [\App\Http\Controllers\DailyReportController::class, 'inspect'])->name('daily-report.inspect');
    Route::post('/daily-report/{id}/auto-save', [\App\Http\Controllers\DailyReportController::class, 'autoSave'])->name('daily-report.auto-save');
    Route::post('/daily-report/{id}/save-area', [\App\Http\Controllers\DailyReportController::class, 'saveArea'])->name('daily-report.save-area');
    Route::post('/daily-report/{id}/skip-area', [\App\Http\Controllers\DailyReportController::class, 'skipArea'])->name('daily-report.skip-area');
    Route::post('/daily-report/{id}/complete', [\App\Http\Controllers\DailyReportController::class, 'completeReport'])->name('daily-report.complete');
    Route::post('/daily-report/{id}/force-complete', [\App\Http\Controllers\DailyReportController::class, 'forceCompleteReport'])->name('daily-report.force-complete');
    Route::get('/daily-report/{id}/post-inspection', [\App\Http\Controllers\DailyReportController::class, 'postInspection'])->name('daily-report.post-inspection');
    Route::post('/daily-report/{id}/save-briefing', [\App\Http\Controllers\DailyReportController::class, 'saveBriefing'])->name('daily-report.save-briefing');
    Route::post('/daily-report/{id}/save-productivity', [\App\Http\Controllers\DailyReportController::class, 'saveProductivity'])->name('daily-report.save-productivity');
    Route::post('/daily-report/{id}/save-visit-table', [\App\Http\Controllers\DailyReportController::class, 'saveVisitTable'])->name('daily-report.save-visit-table');
    Route::post('/daily-report/{id}/save-summary', [\App\Http\Controllers\DailyReportController::class, 'saveSummary'])->name('daily-report.save-summary');
    Route::delete('/daily-report/{id}', [\App\Http\Controllers\DailyReportController::class, 'destroy'])->name('daily-report.destroy');

    // Daily Report Comments routes
    Route::get('/daily-report/{id}/comments', [\App\Http\Controllers\DailyReportCommentController::class, 'index'])->name('daily-report.comments.index');
    Route::post('/daily-report/{id}/comments', [\App\Http\Controllers\DailyReportCommentController::class, 'store'])->name('daily-report.comments.store');
    Route::put('/daily-report/comments/{id}', [\App\Http\Controllers\DailyReportCommentController::class, 'update'])->name('daily-report.comments.update');
    Route::delete('/daily-report/comments/{id}', [\App\Http\Controllers\DailyReportCommentController::class, 'destroy'])->name('daily-report.comments.destroy');
    
    // Daily Report Ticket Integration
    Route::post('/daily-report/{id}/create-ticket', [\App\Http\Controllers\DailyReportController::class, 'createTicketFromConcern'])->name('daily-report.create-ticket');
    Route::post('/daily-report/{id}/convert-to-ticket', [\App\Http\Controllers\DailyReportController::class, 'convertToTicket'])->name('daily-report.convert-to-ticket');
    Route::get('/daily-report/ticket-options', [\App\Http\Controllers\DailyReportController::class, 'getTicketOptions'])->name('daily-report.ticket-options');

    // Ticketing System routes
    Route::get('/tickets', [\App\Http\Controllers\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/dashboard', [\App\Http\Controllers\TicketController::class, 'dashboard'])->name('tickets.dashboard');
    Route::get('/tickets/dashboard/expense-detail', [\App\Http\Controllers\TicketController::class, 'dashboardExpenseDetail'])->name('tickets.dashboard.expense-detail');
    Route::get('/tickets/calendar', [\App\Http\Controllers\TicketController::class, 'calendar'])->name('tickets.calendar');
    Route::get('/tickets/report', [\App\Http\Controllers\TicketController::class, 'downloadReport'])->name('tickets.report');
    Route::get('/tickets/report-per-categories', [\App\Http\Controllers\TicketController::class, 'reportPerCategories'])->name('tickets.report-per-categories');
    Route::get('/tickets/report-per-categories/export', [\App\Http\Controllers\TicketController::class, 'exportReportPerCategories'])->name('tickets.report-per-categories.export');
    Route::get('/tickets/report-per-outlet', [\App\Http\Controllers\TicketController::class, 'reportPerOutlet'])->name('tickets.report-per-outlet');
    Route::get('/tickets/report-per-outlet/export', [\App\Http\Controllers\TicketController::class, 'exportReportPerOutlet'])->name('tickets.report-per-outlet.export');
    Route::get('/tickets/report-external-vendor', [\App\Http\Controllers\TicketController::class, 'reportExternalVendor'])->name('tickets.report-external-vendor');
    Route::get('/tickets/report-external-vendor/export', [\App\Http\Controllers\TicketController::class, 'exportReportExternalVendor'])->name('tickets.report-external-vendor.export');
    Route::get('/tickets/timeline', function () {
        return redirect()->route('tickets.calendar', request()->query());
    })->name('tickets.timeline');
    Route::get('/tickets/import/template', [\App\Http\Controllers\TicketController::class, 'downloadImportTemplate'])->name('tickets.import.template');
    Route::get('/tickets/team-settings', [\App\Http\Controllers\TicketTeamSettingController::class, 'index'])->name('tickets.team-settings.index');
    Route::get('/tickets/team-settings/create', [\App\Http\Controllers\TicketTeamSettingController::class, 'create'])->name('tickets.team-settings.create');
    Route::post('/tickets/team-settings', [\App\Http\Controllers\TicketTeamSettingController::class, 'store'])->name('tickets.team-settings.store');
    Route::get('/tickets/team-settings/{id}/edit', [\App\Http\Controllers\TicketTeamSettingController::class, 'edit'])->name('tickets.team-settings.edit');
    Route::put('/tickets/team-settings/{id}', [\App\Http\Controllers\TicketTeamSettingController::class, 'update'])->name('tickets.team-settings.update');
    Route::delete('/tickets/team-settings/{id}', [\App\Http\Controllers\TicketTeamSettingController::class, 'destroy'])->name('tickets.team-settings.destroy');
    Route::post('/tickets/import', [\App\Http\Controllers\TicketController::class, 'importFromExcel'])->name('tickets.import');
    Route::get('/tickets/create', [\App\Http\Controllers\TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [\App\Http\Controllers\TicketController::class, 'store'])->name('tickets.store');
    Route::post('/tickets/from-daily-report', [\App\Http\Controllers\TicketController::class, 'createFromDailyReport'])->name('tickets.from-daily-report');
    
    // Ticket Comments routes
    Route::post('/tickets/{id}/comments', [\App\Http\Controllers\TicketController::class, 'addComment'])->name('tickets.comments.store');
    Route::get('/tickets/{id}/comments', [\App\Http\Controllers\TicketController::class, 'getComments'])->name('tickets.comments.index');
    Route::put('/tickets/comments/{id}', [\App\Http\Controllers\TicketController::class, 'updateComment'])->name('tickets.comments.update');
    Route::delete('/tickets/comments/{id}', [\App\Http\Controllers\TicketController::class, 'deleteComment'])->name('tickets.comments.destroy');
    
    // Ticket API endpoints
    Route::get('/tickets/categories', [\App\Http\Controllers\TicketController::class, 'getCategories'])->name('tickets.categories');
    Route::get('/tickets/priorities', [\App\Http\Controllers\TicketController::class, 'getPriorities'])->name('tickets.priorities');
    Route::get('/tickets/by-area/{areaId}', [\App\Http\Controllers\TicketController::class, 'getTicketsByArea'])->name('tickets.by-area');
    Route::get('/tickets/by-outlet', [\App\Http\Controllers\TicketController::class, 'getTicketsByOutlet'])->name('tickets.by-outlet');

    Route::get('/tickets/{id}', [\App\Http\Controllers\TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{id}/share-link', [\App\Http\Controllers\TicketController::class, 'generateShareLink'])->name('tickets.share-link');
    Route::get('/tickets/{id}/edit', [\App\Http\Controllers\TicketController::class, 'edit'])->name('tickets.edit');
    Route::put('/tickets/{id}', [\App\Http\Controllers\TicketController::class, 'update'])->name('tickets.update');
    Route::delete('/tickets/{id}', [\App\Http\Controllers\TicketController::class, 'destroy'])->name('tickets.destroy');
    Route::post('/tickets/{id}/assign-team', [\App\Http\Controllers\TicketController::class, 'assignTeam'])->name('tickets.assign-team');
    Route::match(['patch', 'post'], '/tickets/{id}/status', [\App\Http\Controllers\TicketController::class, 'updateStatus'])->name('tickets.update-status');
    Route::patch('/tickets/{id}/work-executor-type', [\App\Http\Controllers\TicketController::class, 'updateWorkExecutorType'])->name('tickets.update-work-executor-type');
    Route::patch('/tickets/{id}/vendor-name', [\App\Http\Controllers\TicketController::class, 'updateVendorName'])->name('tickets.update-vendor-name');

    // Purchase Requisition API endpoints (must be before resource routes)
    Route::get('/purchase-requisitions/categories', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getCategories'])->name('purchase-requisitions.categories')->middleware('auth');
    Route::get('/purchase-requisitions/tickets', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getTickets'])->name('purchase-requisitions.tickets')->middleware('auth');
    Route::get('/purchase-requisitions/search-tickets', [\App\Http\Controllers\PurchaseRequisitionController::class, 'searchTickets'])->name('purchase-requisitions.search-tickets')->middleware('auth');
    Route::get('/purchase-requisitions/budget-info', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getBudgetInfo'])->name('purchase-requisitions.budget-info')->middleware('auth');
    Route::get('/purchase-requisitions/approvers', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getApprovers'])->name('purchase-requisitions.approvers')->middleware('auth');
    Route::get('/purchase-requisitions/check-kasbon-period', [\App\Http\Controllers\PurchaseRequisitionController::class, 'checkKasbonPeriod'])->name('purchase-requisitions.check-kasbon-period')->middleware('auth');
    
    // Purchase Requisition Print (must be before resource routes)
    Route::get('/purchase-requisitions/print-preview', [\App\Http\Controllers\PurchaseRequisitionController::class, 'printPreview'])->name('purchase-requisitions.print-preview')->middleware('auth');
Route::get('/api/purchase-requisitions/pending-approvals', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getPendingApprovals'])->name('purchase-requisitions.pending-approvals')->middleware('auth');
Route::get('/api/purchase-requisitions/{id}/approval-details', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getApprovalDetails'])->name('purchase-requisitions.approval-details')->middleware('auth');
Route::get('/api/purchase-requisitions/payment-tracker', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getPaymentTracker'])->middleware('auth');

    // PR Tracking Report (must be before resource routes)
    Route::get('/purchase-requisitions/tracking-report', function() {
        return inertia('PurchaseRequisition/PRTrackingReport');
    })->name('purchase-requisitions.tracking-report');
    
    // Payment Tracker (must be before resource routes)
    Route::get('/purchase-requisitions/payment-tracker', function() {
        return inertia('PurchaseRequisition/PaymentTracker');
    })->name('purchase-requisitions.payment-tracker');

    // Purchase Requisition Ops routes
    Route::get('/purchase-requisitions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'index'])->name('purchase-requisitions.index');
    Route::get('/purchase-requisitions/create', [\App\Http\Controllers\PurchaseRequisitionController::class, 'create'])->name('purchase-requisitions.create');
    Route::post('/purchase-requisitions', [\App\Http\Controllers\PurchaseRequisitionController::class, 'store'])->name('purchase-requisitions.store');
    
    // Test route for debugging
    Route::get('/test-print', function() {
        return response()->json(['message' => 'Test route works']);
    });
    
    // Test print method
    Route::get('/purchase-requisitions/test-print', [\App\Http\Controllers\PurchaseRequisitionController::class, 'testPrint'])->name('purchase-requisitions.test-print');
    
    // Purchase Requisition Actions (must be before resource routes with same pattern)
    Route::post('/purchase-requisitions/{purchaseRequisition}/submit', [\App\Http\Controllers\PurchaseRequisitionController::class, 'submit'])->name('purchase-requisitions.submit');
    Route::post('/purchase-requisitions/{purchaseRequisition}/approve', [\App\Http\Controllers\PurchaseRequisitionController::class, 'approve'])->name('purchase-requisitions.approve');
    Route::post('/purchase-requisitions/{purchaseRequisition}/reject', [\App\Http\Controllers\PurchaseRequisitionController::class, 'reject'])->name('purchase-requisitions.reject');
    Route::post('/purchase-requisitions/{purchaseRequisition}/process', [\App\Http\Controllers\PurchaseRequisitionController::class, 'process'])->name('purchase-requisitions.process');
    Route::post('/purchase-requisitions/{purchaseRequisition}/complete', [\App\Http\Controllers\PurchaseRequisitionController::class, 'complete'])->name('purchase-requisitions.complete');
    Route::post('/purchase-requisitions/{purchaseRequisition}/hold', [\App\Http\Controllers\PurchaseRequisitionController::class, 'hold'])->name('purchase-requisitions.hold');
    Route::post('/purchase-requisitions/{purchaseRequisition}/release', [\App\Http\Controllers\PurchaseRequisitionController::class, 'release'])->name('purchase-requisitions.release');
    
    // Purchase Requisition Resource routes
    Route::get('/purchase-requisitions/{purchaseRequisition}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'show'])->name('purchase-requisitions.show');
    Route::get('/purchase-requisitions/{purchaseRequisition}/edit', [\App\Http\Controllers\PurchaseRequisitionController::class, 'edit'])->name('purchase-requisitions.edit');
    Route::put('/purchase-requisitions/{purchaseRequisition}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'update'])->name('purchase-requisitions.update');
    Route::delete('/purchase-requisitions/{purchaseRequisition}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'destroy'])->name('purchase-requisitions.destroy');
    
    // Purchase Requisition Comments
    Route::get('/purchase-requisitions/{purchaseRequisition}/comments', [\App\Http\Controllers\PurchaseRequisitionController::class, 'getComments'])->name('purchase-requisitions.comments.index');
    Route::post('/purchase-requisitions/{purchaseRequisition}/comments', [\App\Http\Controllers\PurchaseRequisitionController::class, 'addComment'])->name('purchase-requisitions.comments.store');
    Route::put('/purchase-requisitions/{purchaseRequisition}/comments/{commentId}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'updateComment'])->name('purchase-requisitions.comments.update');
    Route::delete('/purchase-requisitions/{purchaseRequisition}/comments/{commentId}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'deleteComment'])->name('purchase-requisitions.comments.destroy');
    
    // Purchase Requisition Attachments
    Route::post('/purchase-requisitions/{purchaseRequisition}/attachments', [\App\Http\Controllers\PurchaseRequisitionController::class, 'uploadAttachment'])->name('purchase-requisitions.attachments.store');
    Route::delete('/purchase-requisitions/attachments/{attachment}', [\App\Http\Controllers\PurchaseRequisitionController::class, 'deleteAttachment'])->name('purchase-requisitions.attachments.destroy');
    Route::get('/purchase-requisitions/attachments/{attachment}/download', [\App\Http\Controllers\PurchaseRequisitionController::class, 'downloadAttachment'])->name('purchase-requisitions.attachments.download');
    Route::get('/purchase-requisitions/attachments/{attachment}/view', [\App\Http\Controllers\PurchaseRequisitionController::class, 'viewAttachment'])->name('purchase-requisitions.attachments.view');

    // Budget Management routes
    Route::prefix('budget-management')->name('budget-management.')->group(function () {
        Route::get('/', [\App\Http\Controllers\BudgetManagementController::class, 'index'])->name('index');
        Route::get('/category/create', [\App\Http\Controllers\BudgetManagementController::class, 'createCategory'])->name('create-category');
        Route::post('/category', [\App\Http\Controllers\BudgetManagementController::class, 'storeCategory'])->name('store-category');
        Route::get('/category/{id}/edit', [\App\Http\Controllers\BudgetManagementController::class, 'editCategory'])->name('edit-category');
        Route::put('/category/{id}', [\App\Http\Controllers\BudgetManagementController::class, 'updateCategory'])->name('update-category');
        Route::patch('/category/{id}/show-on-retail', [\App\Http\Controllers\BudgetManagementController::class, 'toggleShowOnRetail'])->name('toggle-show-on-retail');
        Route::delete('/category/{id}', [\App\Http\Controllers\BudgetManagementController::class, 'deleteCategory'])->name('delete-category');
        Route::get('/category/delete', [\App\Http\Controllers\BudgetManagementController::class, 'deleteCategoryPage'])->name('delete-category-page');
        Route::get('/category/{categoryId}/outlet-budgets', [\App\Http\Controllers\BudgetManagementController::class, 'manageOutletBudgets'])->name('manage-outlet-budgets');
        Route::post('/category/{categoryId}/outlet-budgets', [\App\Http\Controllers\BudgetManagementController::class, 'storeOutletBudget'])->name('store-outlet-budget');
        Route::put('/category/{categoryId}/outlet-budgets/{budgetId}', [\App\Http\Controllers\BudgetManagementController::class, 'updateOutletBudget'])->name('update-outlet-budget');
        Route::delete('/category/{categoryId}/outlet-budgets/{budgetId}', [\App\Http\Controllers\BudgetManagementController::class, 'deleteOutletBudget'])->name('delete-outlet-budget');
        Route::post('/category/{categoryId}/bulk-create', [\App\Http\Controllers\BudgetManagementController::class, 'bulkCreateOutletBudgets'])->name('bulk-create-outlet-budgets');
        Route::get('/budget-summary', [\App\Http\Controllers\BudgetManagementController::class, 'getBudgetSummary'])->name('budget-summary');
    });

    // Payment routes
    Route::resource('payments', \App\Http\Controllers\PaymentController::class);
    
    // Payment Attachments
    Route::post('/payments/{payment}/attachments', [\App\Http\Controllers\PaymentController::class, 'uploadAttachment'])->name('payments.attachments.store');
    Route::delete('/payments/attachments/{attachment}', [\App\Http\Controllers\PaymentController::class, 'deleteAttachment'])->name('payments.attachments.destroy');
    Route::get('/payments/attachments/{attachment}/download', [\App\Http\Controllers\PaymentController::class, 'downloadAttachment'])->name('payments.attachments.download');
    Route::get('/payments/attachments/{attachment}/view', [\App\Http\Controllers\PaymentController::class, 'viewAttachment'])->name('payments.attachments.view');

    // Purchase Order Ops routes
    Route::get('/po-ops', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'index'])->name('po-ops.index');
    Route::get('/po-ops/report', [\App\Http\Controllers\PurchaseOrderOpsReportController::class, 'index'])->name('po-ops.report');
    Route::get('/po-ops/report/export', [\App\Http\Controllers\PurchaseOrderOpsReportController::class, 'exportExcel'])->name('po-ops.report.export');
    
    // Purchase Requisition Ops Report routes
    Route::get('/pr-ops/report', [\App\Http\Controllers\PurchaseRequisitionOpsReportController::class, 'index'])->name('pr-ops.report');
    Route::get('/pr-ops/report/export', [\App\Http\Controllers\PurchaseRequisitionOpsReportController::class, 'exportExcel'])->name('pr-ops.report.export');
    Route::get('/pr-ops/report/category/{categoryId}', [\App\Http\Controllers\PurchaseRequisitionOpsReportController::class, 'getCategoryDetail'])->name('pr-ops.report.category-detail');
    Route::get('/pr-ops/report/outlet/{outletId}', [\App\Http\Controllers\PurchaseRequisitionOpsReportController::class, 'getOutletDetail'])->name('pr-ops.report.outlet-detail');
    Route::get('/pr-ops/report/division/{divisionId}', [\App\Http\Controllers\PurchaseRequisitionOpsReportController::class, 'getDivisionDetail'])->name('pr-ops.report.division-detail');
    Route::get('/po-ops/report/supplier/{supplierId}', [\App\Http\Controllers\PurchaseOrderOpsReportController::class, 'getSupplierDetail'])->name('po-ops.report.supplier-detail');
    Route::get('/po-ops/report/item-detail', [\App\Http\Controllers\PurchaseOrderOpsReportController::class, 'getItemDetail'])->name('po-ops.report.item-detail');
    Route::get('/po-ops/report/outlet/{outletId}', [\App\Http\Controllers\PurchaseOrderOpsReportController::class, 'getOutletDetail'])->name('po-ops.report.outlet-detail');
    Route::get('/po-ops/report/category/{categoryId}', [\App\Http\Controllers\PurchaseOrderOpsReportController::class, 'getCategoryDetail'])->name('po-ops.report.category-detail');
      Route::get('/po-ops/approvers', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'getApprovers'])->name('po-ops.approvers');
    Route::get('/po-ops/create', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'create'])->name('po-ops.create');
    Route::post('/po-ops/generate', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'generatePO'])->name('po-ops.generate');
    Route::get('/po-ops/approvers', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'getApprovers'])->name('po-ops.approvers');
    Route::get('/po-ops/pending-approvals', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'getPendingApprovals'])->name('po-ops.pending-approvals');
    Route::get('/po-ops/pending-approvals/page', function() {
        return inertia('PurchaseOrderOps/PendingApprovals');
    })->name('po-ops.pending-approvals-page');
    
    // Purchase Order Ops Print (must be before {id} routes)
    Route::get('/po-ops/print-preview', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'printPreview'])->name('po-ops.print-preview')->middleware('auth');
    
    Route::get('/po-ops/{id}', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'show'])->name('po-ops.show');
    Route::get('/po-ops/{id}/edit', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'edit'])->name('po-ops.edit');
    Route::put('/po-ops/{id}', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'update'])->name('po-ops.update');
    Route::delete('/po-ops/{id}', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'destroy'])->name('po-ops.destroy');
    
    // Purchase Order Ops Actions
    Route::post('/po-ops/{id}/approve-pm', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'approvePurchasingManager'])->name('po-ops.approve-pm');
    Route::post('/po-ops/{id}/approve-gm', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'approveGMFinance'])->name('po-ops.approve-gm');
    
    // Purchase Order Ops Attachments
    Route::post('/po-ops/{purchaseOrderOps}/attachments', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'uploadAttachment'])->name('po-ops.attachments.store');
    Route::delete('/po-ops/attachments/{attachment}', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'deleteAttachment'])->name('po-ops.attachments.destroy');
    Route::get('/po-ops/attachments/{attachment}/download', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'downloadAttachment'])->name('po-ops.attachments.download');
    Route::get('/po-ops/attachments/{attachment}/view', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'viewAttachment'])->name('po-ops.attachments.view');
    Route::post('/po-ops/{id}/mark-printed', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'markPrinted'])->name('po-ops.mark-printed');
    
    // Purchase Order Ops Approval Flow
    Route::post('/po-ops/{id}/submit-approval', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'submitForApproval'])->name('po-ops.submit-approval');
    Route::post('/po-ops/{id}/approve', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'approve'])->name('po-ops.approve');

    // Asset Good Receive
    Route::get('/asset-good-receives', [\App\Http\Controllers\AssetGoodReceiveController::class, 'index'])->name('asset-good-receives.index')->middleware('auth');
    Route::get('/asset-good-receives/create', [\App\Http\Controllers\AssetGoodReceiveController::class, 'create'])->name('asset-good-receives.create')->middleware('auth');
    Route::post('/asset-good-receives', [\App\Http\Controllers\AssetGoodReceiveController::class, 'store'])->name('asset-good-receives.store')->middleware('auth');
    Route::get('/asset-good-receives/{id}', [\App\Http\Controllers\AssetGoodReceiveController::class, 'show'])->name('asset-good-receives.show')->middleware('auth');
    Route::get('/asset-good-receives/{id}/edit', [\App\Http\Controllers\AssetGoodReceiveController::class, 'edit'])->name('asset-good-receives.edit')->middleware('auth');
    Route::put('/asset-good-receives/{id}', [\App\Http\Controllers\AssetGoodReceiveController::class, 'update'])->name('asset-good-receives.update')->middleware('auth');
    Route::post('/asset-good-receives/{id}/complete', [\App\Http\Controllers\AssetGoodReceiveController::class, 'complete'])->name('asset-good-receives.complete')->middleware('auth');
    Route::delete('/asset-good-receives/{id}', [\App\Http\Controllers\AssetGoodReceiveController::class, 'destroy'])->name('asset-good-receives.destroy')->middleware('auth');

    // Asset Inventory Transfer
    Route::get('/asset-inventory-transfers', [\App\Http\Controllers\AssetInventoryTransferController::class, 'index'])->name('asset-inventory-transfers.index');
    Route::get('/asset-inventory-transfers/create', [\App\Http\Controllers\AssetInventoryTransferController::class, 'create'])->name('asset-inventory-transfers.create');
    Route::post('/asset-inventory-transfers', [\App\Http\Controllers\AssetInventoryTransferController::class, 'store'])->name('asset-inventory-transfers.store');
    Route::get('/asset-inventory-transfers/{id}', [\App\Http\Controllers\AssetInventoryTransferController::class, 'show'])->name('asset-inventory-transfers.show');
    Route::get('/asset-inventory-transfers/{id}/export-pdf', [\App\Http\Controllers\AssetInventoryTransferController::class, 'exportPdf'])->name('asset-inventory-transfers.export-pdf');
    Route::post('/asset-inventory-transfers/{id}/share-link', [\App\Http\Controllers\AssetInventoryTransferController::class, 'generateShareLink'])->name('asset-inventory-transfers.share-link');
    Route::delete('/asset-inventory-transfers/{id}', [\App\Http\Controllers\AssetInventoryTransferController::class, 'destroy'])->name('asset-inventory-transfers.destroy');
    Route::post('/asset-inventory-transfers/{id}/submit', [\App\Http\Controllers\AssetInventoryTransferController::class, 'submit'])->name('asset-inventory-transfers.submit');
    Route::post('/asset-inventory-transfers/{id}/approve', [\App\Http\Controllers\AssetInventoryTransferController::class, 'approve'])->name('asset-inventory-transfers.approve');
    Route::get('/asset-inventory-transfer/approvers', [\App\Http\Controllers\AssetInventoryTransferController::class, 'getApprovers'])->name('asset-inventory-transfers.approvers');

    // Asset Owner Transfer (kepemilikan)
    Route::get('/asset-owner-transfers', [\App\Http\Controllers\AssetOwnerTransferController::class, 'index'])->name('asset-owner-transfers.index');
    Route::get('/asset-owner-transfers/create', [\App\Http\Controllers\AssetOwnerTransferController::class, 'create'])->name('asset-owner-transfers.create');
    Route::post('/asset-owner-transfers', [\App\Http\Controllers\AssetOwnerTransferController::class, 'store'])->name('asset-owner-transfers.store');
    Route::get('/asset-owner-transfers/{id}', [\App\Http\Controllers\AssetOwnerTransferController::class, 'show'])->name('asset-owner-transfers.show');
    Route::get('/asset-owner-transfers/{id}/export-pdf', [\App\Http\Controllers\AssetOwnerTransferController::class, 'exportPdf'])->name('asset-owner-transfers.export-pdf');
    Route::post('/asset-owner-transfers/{id}/share-link', [\App\Http\Controllers\AssetOwnerTransferController::class, 'generateShareLink'])->name('asset-owner-transfers.share-link');
    Route::delete('/asset-owner-transfers/{id}', [\App\Http\Controllers\AssetOwnerTransferController::class, 'destroy'])->name('asset-owner-transfers.destroy');
    Route::post('/asset-owner-transfers/{id}/submit', [\App\Http\Controllers\AssetOwnerTransferController::class, 'submit'])->name('asset-owner-transfers.submit');
    Route::post('/asset-owner-transfers/{id}/approve', [\App\Http\Controllers\AssetOwnerTransferController::class, 'approve'])->name('asset-owner-transfers.approve');
    Route::get('/asset-owner-transfer/approvers', [\App\Http\Controllers\AssetOwnerTransferController::class, 'getApprovers'])->name('asset-owner-transfers.approvers');

    // Asset Inventory Adjustment
    Route::get('/asset-inventory-adjustments', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'index'])->name('asset-inventory-adjustments.index');
    Route::get('/asset-inventory-adjustments/create', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'create'])->name('asset-inventory-adjustments.create');
    Route::post('/asset-inventory-adjustments', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'store'])->name('asset-inventory-adjustments.store');
    Route::get('/asset-inventory-adjustments/{id}', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'show'])->name('asset-inventory-adjustments.show');
    Route::delete('/asset-inventory-adjustments/{id}', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'destroy'])->name('asset-inventory-adjustments.destroy');
    Route::post('/asset-inventory-adjustments/{id}/approve', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'approve'])->name('asset-inventory-adjustments.approve');
    Route::get('/asset-inventory-adjustment/approvers', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'getApprovers'])->name('asset-inventory-adjustments.approvers');

    // Asset Service Orders
    Route::get('/asset-service-orders', [\App\Http\Controllers\AssetServiceOrderController::class, 'index'])->name('asset-service-orders.index');
    Route::get('/asset-service-orders/create', [\App\Http\Controllers\AssetServiceOrderController::class, 'create'])->name('asset-service-orders.create');
    Route::post('/asset-service-orders', [\App\Http\Controllers\AssetServiceOrderController::class, 'store'])->name('asset-service-orders.store');
    Route::get('/asset-service-orders/{id}', [\App\Http\Controllers\AssetServiceOrderController::class, 'show'])->name('asset-service-orders.show');
    Route::get('/asset-service-orders/{id}/export-pdf', [\App\Http\Controllers\AssetServiceOrderController::class, 'exportPdf'])->name('asset-service-orders.export-pdf');
    Route::post('/asset-service-orders/{id}/share-link', [\App\Http\Controllers\AssetServiceOrderController::class, 'generateShareLink'])->name('asset-service-orders.share-link');
    Route::delete('/asset-service-orders/{id}', [\App\Http\Controllers\AssetServiceOrderController::class, 'destroy'])->name('asset-service-orders.destroy');
    Route::post('/asset-service-orders/{id}/approve', [\App\Http\Controllers\AssetServiceOrderController::class, 'approve'])->name('asset-service-orders.approve');
    Route::post('/asset-service-orders/{id}/receive-return', [\App\Http\Controllers\AssetServiceOrderController::class, 'receiveReturn'])->name('asset-service-orders.receive-return');
    Route::post('/asset-service-orders/{id}/vendor-invoice', [\App\Http\Controllers\AssetServiceOrderController::class, 'uploadVendorInvoice'])->name('asset-service-orders.vendor-invoice');
    Route::get('/asset-service-order/approvers', [\App\Http\Controllers\AssetServiceOrderController::class, 'getApprovers'])->name('asset-service-orders.approvers');

    // Asset Disposals
    Route::get('/asset-disposals', [\App\Http\Controllers\AssetDisposalController::class, 'index'])->name('asset-disposals.index');
    Route::get('/asset-disposals/create', [\App\Http\Controllers\AssetDisposalController::class, 'create'])->name('asset-disposals.create');
    Route::post('/asset-disposals', [\App\Http\Controllers\AssetDisposalController::class, 'store'])->name('asset-disposals.store');
    Route::post('/asset-disposals/upload-photo', [\App\Http\Controllers\AssetDisposalController::class, 'uploadPhoto'])->name('asset-disposals.upload-photo');
    Route::get('/asset-disposals/{id}', [\App\Http\Controllers\AssetDisposalController::class, 'show'])->name('asset-disposals.show');
    Route::get('/asset-disposals/{id}/export-pdf', [\App\Http\Controllers\AssetDisposalController::class, 'exportPdf'])->name('asset-disposals.export-pdf');
    Route::post('/asset-disposals/{id}/share-link', [\App\Http\Controllers\AssetDisposalController::class, 'generateShareLink'])->name('asset-disposals.share-link');
    Route::delete('/asset-disposals/{id}', [\App\Http\Controllers\AssetDisposalController::class, 'destroy'])->name('asset-disposals.destroy');
    Route::delete('/asset-disposals/photo/{id}', [\App\Http\Controllers\AssetDisposalController::class, 'deletePhoto'])->name('asset-disposals.delete-photo');
    Route::post('/asset-disposals/{id}/approve', [\App\Http\Controllers\AssetDisposalController::class, 'approve'])->name('asset-disposals.approve');
    Route::get('/asset-disposal/approvers', [\App\Http\Controllers\AssetDisposalController::class, 'getApprovers'])->name('asset-disposals.approvers');

    // Asset Inventory Report
    Route::get('/asset-inventory-report/stock-position', [\App\Http\Controllers\AssetInventoryReportController::class, 'stockPosition'])->name('asset-inventory-report.stock-position');
    Route::get('/asset-inventory-report/stock-card/detail', [\App\Http\Controllers\AssetInventoryReportController::class, 'stockCardDetail'])->name('asset-inventory-report.stock-card.detail');
    Route::get('/asset-inventory-report/stock-position/export', [\App\Http\Controllers\AssetInventoryReportController::class, 'exportStockPosition'])->name('asset-inventory-report.stock-position.export');

    // Asset Serial / Nomor Seri
    Route::get('/asset-serials', [\App\Http\Controllers\AssetSerialController::class, 'index'])->name('asset-serials.index');
    Route::get('/asset-serials/create', [\App\Http\Controllers\AssetSerialController::class, 'create'])->name('asset-serials.create');
    Route::post('/asset-serials', [\App\Http\Controllers\AssetSerialController::class, 'store'])->name('asset-serials.store');
    Route::get('/asset-serials/items-with-stock', [\App\Http\Controllers\AssetSerialController::class, 'itemsWithStock'])->name('asset-serials.items-with-stock');
    Route::get('/asset-serials/{id}', [\App\Http\Controllers\AssetSerialController::class, 'show'])->name('asset-serials.show');
    Route::delete('/asset-serials/{id}', [\App\Http\Controllers\AssetSerialController::class, 'destroy'])->name('asset-serials.destroy');

    // Saldo Awal Stock Asset
    Route::get('/asset-stock-balances', [\App\Http\Controllers\AssetStockBalanceController::class, 'index'])->name('asset-stock-balances.index');
    Route::post('/asset-stock-balances', [\App\Http\Controllers\AssetStockBalanceController::class, 'store'])->name('asset-stock-balances.store');
    Route::put('/asset-stock-balances/{id}', [\App\Http\Controllers\AssetStockBalanceController::class, 'update'])->name('asset-stock-balances.update');
    Route::delete('/asset-stock-balances/{id}', [\App\Http\Controllers\AssetStockBalanceController::class, 'destroy'])->name('asset-stock-balances.destroy');
    Route::post('/asset-stock-balances/import', [\App\Http\Controllers\AssetStockBalanceController::class, 'import'])->name('asset-stock-balances.import');
    Route::post('/asset-stock-balances/preview-import', [\App\Http\Controllers\AssetStockBalanceController::class, 'previewImport'])->name('asset-stock-balances.preview-import');
    Route::get('/asset-stock-balances/download-template', [\App\Http\Controllers\AssetStockBalanceController::class, 'downloadTemplate'])->name('asset-stock-balances.download-template');

});

// Test route outside middleware
Route::get('/test-approvers', [\App\Http\Controllers\PurchaseOrderOpsController::class, 'getApprovers'])->name('test-approvers');

// Sub Category resource route
    Route::resource('sub-categories', SubCategoryController::class);
    Route::put('/sub-categories/{id}', [SubCategoryController::class, 'update']);
    Route::patch('/sub-categories/{id}', [SubCategoryController::class, 'update']);
    Route::post('/sub-categories/{id}', [SubCategoryController::class, 'update'])->name('sub-categories.update');
    Route::patch('/sub-categories/{id}/toggle-status', [SubCategoryController::class, 'toggleStatus'])->name('sub-categories.toggle-status');

    Route::resource('units', UnitController::class);
    Route::put('/units/{id}', [UnitController::class, 'update']);
    Route::patch('/units/{id}', [UnitController::class, 'update']);
    Route::post('/units/{id}', [UnitController::class, 'update'])->name('units.update');
    Route::patch('/units/{id}/toggle-status', [UnitController::class, 'toggleStatus'])->name('units.toggle-status');

    // Data Level routes
    Route::resource('data-levels', DataLevelController::class);
    Route::put('/data-levels/{id}', [DataLevelController::class, 'update']);
    Route::patch('/data-levels/{id}', [DataLevelController::class, 'update']);
    Route::post('/data-levels/{id}', [DataLevelController::class, 'update'])->name('data-levels.update');
    Route::patch('/data-levels/{id}/toggle-status', [DataLevelController::class, 'toggleStatus'])->name('data-levels.toggle-status');

    Route::resource('bpjs-kategori', BpjsKategoriController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::put('/bpjs-kategori/{id}', [BpjsKategoriController::class, 'update']);
    Route::patch('/bpjs-kategori/{id}', [BpjsKategoriController::class, 'update']);
    Route::post('/bpjs-kategori/{id}', [BpjsKategoriController::class, 'update'])->name('bpjs-kategori.update');
    Route::patch('/bpjs-kategori/{id}/toggle-status', [BpjsKategoriController::class, 'toggleStatus'])->name('bpjs-kategori.toggle-status');

    // KPI Master Data
    Route::resource('kpi-parameters', KpiParameterController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/kpi-parameters/{kpiParameter}', [KpiParameterController::class, 'show'])->name('kpi-parameters.show');
    Route::put('/kpi-parameters/{kpiParameter}', [KpiParameterController::class, 'update']);
    Route::patch('/kpi-parameters/{kpiParameter}', [KpiParameterController::class, 'update']);
    Route::post('/kpi-parameters/{kpiParameter}', [KpiParameterController::class, 'update'])->name('kpi-parameters.update');
    Route::patch('/kpi-parameters/{kpiParameter}/toggle-status', [KpiParameterController::class, 'toggleStatus'])->name('kpi-parameters.toggle-status');

    Route::resource('kpi-key-strategies', KpiKeyStrategyController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::put('/kpi-key-strategies/{kpiKeyStrategy}', [KpiKeyStrategyController::class, 'update']);
    Route::patch('/kpi-key-strategies/{kpiKeyStrategy}', [KpiKeyStrategyController::class, 'update']);
    Route::post('/kpi-key-strategies/{kpiKeyStrategy}', [KpiKeyStrategyController::class, 'update'])->name('kpi-key-strategies.update');
    Route::patch('/kpi-key-strategies/{kpiKeyStrategy}/toggle-status', [KpiKeyStrategyController::class, 'toggleStatus'])->name('kpi-key-strategies.toggle-status');

    Route::resource('kpi-templates', KpiTemplateController::class);
    Route::post('/kpi-templates/{kpiTemplate}/publish', [KpiTemplateController::class, 'publish'])->name('kpi-templates.publish');

    Route::get('/kpi-evaluations/preview-employee', [KpiEvaluationController::class, 'previewEmployee'])->name('kpi-evaluations.preview-employee');
    Route::get('/kpi-evaluations/{kpiEvaluation}/export-pdf', [KpiEvaluationController::class, 'exportPdf'])->name('kpi-evaluations.export-pdf');
    Route::get('/kpi-evaluations/{kpiEvaluation}/outlet-breakdowns', [KpiEvaluationController::class, 'bulkOutletBreakdowns'])->name('kpi-evaluations.outlet-breakdowns');
    Route::get('/kpi-evaluations/{kpiEvaluation}/items/{item}/outlet-breakdown', [KpiEvaluationController::class, 'itemOutletBreakdown'])->name('kpi-evaluations.items.outlet-breakdown');
    Route::get('/kpi-evaluations/{kpiEvaluation}/erp-diagnostics', [KpiEvaluationController::class, 'erpDiagnostics'])->name('kpi-evaluations.erp-diagnostics');
    Route::post('/kpi-evaluations/{kpiEvaluation}/refresh-erp', [KpiEvaluationController::class, 'refreshErp'])->name('kpi-evaluations.refresh-erp');
    Route::post('/kpi-evaluations/{kpiEvaluation}/recalculate', [KpiEvaluationController::class, 'recalculate'])->name('kpi-evaluations.recalculate');
    Route::post('/kpi-evaluations/{kpiEvaluation}/submit', [KpiEvaluationController::class, 'submit'])->name('kpi-evaluations.submit');
    Route::resource('kpi-evaluations', KpiEvaluationController::class);

    // Jabatan dropdown and debug routes (PASTIKAN INI DI ATAS resource!)
    Route::get('/jabatans/dropdown-data', [JabatanController::class, 'getDropdownData'])->name('jabatans.dropdown-data');
    Route::get('/jabatans/test-dropdown', function() {
        try {
            $jabatans = \App\Models\Jabatan::where('status', 'A')->count();
            $divisis = \App\Models\Divisi::where('status', 'A')->count();
            $subDivisis = \App\Models\SubDivisi::where('status', 'A')->count();
            $levels = \App\Models\DataLevel::where('status', 'A')->count();
            
            return response()->json([
                'message' => 'Test successful',
                'counts' => [
                    'jabatans' => $jabatans,
                    'divisis' => $divisis,
                    'subDivisis' => $subDivisis,
                    'levels' => $levels
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    })->name('jabatans.test-dropdown');
    Route::get('/jabatans/debug-database', [JabatanController::class, 'debugDatabase'])->name('jabatans.debug-database');

    // Resource route harus SETELAH custom route!
    Route::resource('jabatans', JabatanController::class);
    Route::put('/jabatans/{id}', [JabatanController::class, 'update']);
    Route::patch('/jabatans/{id}', [JabatanController::class, 'update']);
    Route::post('/jabatans/{id}', [JabatanController::class, 'update'])->name('jabatans.update');
    Route::patch('/jabatans/{id}/toggle-status', [JabatanController::class, 'toggleStatus'])->name('jabatans.toggle-status');

    // Divisi routes
    Route::resource('divisis', DivisiController::class);
    Route::patch('/divisis/{id}/toggle-status', [DivisiController::class, 'toggleStatus'])->name('divisis.toggle-status');

    // Man Power Outlet Report
    Route::get('/man-power-outlet', [ManPowerOutletController::class, 'index'])->name('man-power-outlet.index');

    // Region routes
    Route::get('/regions', [RegionController::class, 'index'])->name('regions.index');
    Route::post('/regions', [RegionController::class, 'store'])->name('regions.store');
    Route::put('/regions/{id}', [RegionController::class, 'update'])->name('regions.update');
    Route::post('/regions/{id}', [RegionController::class, 'update'])->name('regions.update');
    Route::delete('/regions/{region}', [RegionController::class, 'destroy'])->name('regions.destroy');
    Route::patch('/regions/{region}/toggle-status', [RegionController::class, 'toggleStatus'])->name('regions.toggle-status');

    // Warehouse routes
    Route::get('/warehouses', [WarehouseController::class, 'index'])->name('warehouses.index');
    Route::post('/warehouses', [WarehouseController::class, 'store'])->name('warehouses.store');
    Route::put('/warehouses/{id}', [WarehouseController::class, 'update'])->name('warehouses.update');
    Route::post('/warehouses/{id}', [WarehouseController::class, 'update'])->name('warehouses.update');
    Route::delete('/warehouses/{id}', [WarehouseController::class, 'destroy'])->name('warehouses.destroy');
    Route::patch('/warehouses/{id}/toggle-status', [WarehouseController::class, 'toggleStatus'])->name('warehouses.toggle-status');

    // Outlet dropdown and debug routes (PASTIKAN INI DI ATAS resource!)
    Route::get('/outlets/dropdown-data', [OutletController::class, 'getDropdownData'])->name('outlets.dropdown-data');
    Route::get('/outlets/debug-database', [OutletController::class, 'debugDatabase'])->name('outlets.debug-database');

    // Outlet routes
    Route::get('/outlets', [OutletController::class, 'index'])->name('outlets.index');
    Route::get('/outlets/pos-sync-keys', [App\Http\Controllers\PosOutletSyncKeyController::class, 'index'])->name('pos-outlet-sync-keys.index');
    Route::post('/outlets/pos-sync-keys/generate', [App\Http\Controllers\PosOutletSyncKeyController::class, 'generate'])->name('pos-outlet-sync-keys.generate');
    Route::post('/outlets/pos-sync-keys/toggle', [App\Http\Controllers\PosOutletSyncKeyController::class, 'toggle'])->name('pos-outlet-sync-keys.toggle');
    Route::get('/api/outlets', [\App\Http\Controllers\OutletController::class, 'apiList'])->name('outlets.list');
    Route::get('/api/outlets/report', [\App\Http\Controllers\Report\ReportHelperController::class, 'apiOutlets'])->middleware(['auth']);
    Route::get('/api/regions', [\App\Http\Controllers\Report\ReportHelperController::class, 'apiRegions'])->middleware(['auth']);
    
    // Activity Log Report
    Route::get('/report/activity-log', [\App\Http\Controllers\Report\ReportHelperController::class, 'reportActivityLog'])->middleware(['auth'])->name('report.activity-log');
    Route::get('/api/outlets/investor', [\App\Http\Controllers\InvestorController::class, 'outlets'])->middleware(['auth:sanctum']);
    Route::get('/api/outlets/{id}', [\App\Http\Controllers\OutletController::class, 'apiShow'])->name('outlets.show');
    Route::post('/outlets', [OutletController::class, 'store'])->name('outlets.store');
    Route::put('/outlets/{id}', [OutletController::class, 'update'])->name('outlets.update');
    Route::post('/outlets/{id}', [OutletController::class, 'update'])->name('outlets.update');
    Route::delete('/outlets/{id}', [OutletController::class, 'destroy'])->name('outlets.destroy');
    Route::patch('/outlets/{id}/toggle-status', [OutletController::class, 'toggleStatus'])->name('outlets.toggle-status');
    Route::get('/outlets/{id}/download-qr', [OutletController::class, 'downloadQr'])->name('outlets.download-qr');
   

    // Customer routes
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{id}', [CustomerController::class, 'update'])->name('customers.update');
    Route::post('/customers/{id}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::patch('/customers/{id}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');

    // Warehouse Division routes
    Route::get('/warehouse-divisions', [WarehouseDivisionController::class, 'index'])->name('warehouse-divisions.index');
    Route::post('/warehouse-divisions', [WarehouseDivisionController::class, 'store'])->name('warehouse-divisions.store');
    Route::put('/warehouse-divisions/{id}', [WarehouseDivisionController::class, 'update'])->name('warehouse-divisions.update');
    Route::post('/warehouse-divisions/{id}', [WarehouseDivisionController::class, 'update'])->name('warehouse-divisions.update');
    Route::delete('/warehouse-divisions/{id}', [WarehouseDivisionController::class, 'destroy'])->name('warehouse-divisions.destroy');
    Route::patch('/warehouse-divisions/{id}/toggle-status', [WarehouseDivisionController::class, 'toggleStatus'])->name('warehouse-divisions.toggle-status');

    // Menu Type routes
    Route::get('/menu-types', [MenuTypeController::class, 'index'])->name('menu-types.index');
    Route::post('/menu-types', [MenuTypeController::class, 'store'])->name('menu-types.store');
    Route::put('/menu-types/{id}', [MenuTypeController::class, 'update'])->name('menu-types.update');
    Route::post('/menu-types/{id}', [MenuTypeController::class, 'update'])->name('menu-types.update');
    Route::delete('/menu-types/{id}', [MenuTypeController::class, 'destroy'])->name('menu-types.destroy');
    Route::patch('/menu-types/{id}/toggle-status', [MenuTypeController::class, 'toggleStatus'])->name('menu-types.toggle-status');

    Route::get('/dashboard-outlet', [OutletMapDashboardController::class, 'index'])->name('dashboard.outlet');
    Route::get('/api/outlets/active', [OutletMapDashboardController::class, 'activeOutlets'])->name('api.outlets.active');

    // Purchase Order Foods routes
    Route::get('/po-foods', [PurchaseOrderFoodsController::class, 'index'])->name('po-foods.index');
    Route::get('/po-foods/create', [PurchaseOrderFoodsController::class, 'create'])->name('po-foods.create');
    Route::get('/po-foods/approvers', [PurchaseOrderFoodsController::class, 'getApprovers'])->name('po-foods.approvers');
    Route::get('/po-foods/{id}', [PurchaseOrderFoodsController::class, 'show'])->name('po-foods.show');
    Route::get('/po-foods/{id}/export-pdf', [PurchaseOrderFoodsController::class, 'exportPdf'])->name('po-foods.export-pdf');
    Route::get('/po-foods/{id}/edit', [PurchaseOrderFoodsController::class, 'edit'])->name('po-foods.edit');
    Route::put('/po-foods/{id}', [PurchaseOrderFoodsController::class, 'update'])->name('po-foods.update');
    Route::post('/po-foods/{id}/approve', [PurchaseOrderFoodsController::class, 'approvePurchasingManager'])->name('po-foods.approve');
    Route::post('/po-foods/{id}/approve-gm-finance', [PurchaseOrderFoodsController::class, 'approveGMFinance'])->name('po-foods.approve-gm-finance');
    Route::delete('/po-foods/{id}', [PurchaseOrderFoodsController::class, 'destroy'])->name('po-foods.destroy');
    Route::post('/po-foods/{id}/mark-printed', [\App\Http\Controllers\PurchaseOrderFoodsController::class, 'markPrinted'])->name('po-foods.mark-printed');
    Route::get('/api/po-food/pending-approvals', [PurchaseOrderFoodsController::class, 'getPendingApprovals']);
    Route::get('/api/po-food/{id}', [PurchaseOrderFoodsController::class, 'getDetail']);

    // PO Report routes
    Route::get('/po-report', [\App\Http\Controllers\PurchaseOrderReportController::class, 'index'])->name('po-report.index');
    Route::get('/po-report/export', [\App\Http\Controllers\PurchaseOrderReportController::class, 'export'])->name('po-report.export');
    Route::get('/po-report/export-pdf', [\App\Http\Controllers\PurchaseOrderReportController::class, 'exportPdf'])->name('po-report.export-pdf');
    
    // Debt Report
    Route::get('/debt-report', [\App\Http\Controllers\DebtReportController::class, 'index'])->name('debt-report.index');
    Route::get('/debt-report/export', [\App\Http\Controllers\DebtReportController::class, 'export'])->name('debt-report.export');

    // Partner Ledger (Hutang & Piutang)
    Route::get('/partner-ledger', [\App\Http\Controllers\PartnerLedgerController::class, 'index'])->name('partner-ledger.index');
    Route::get('/partner-ledger/{partnerSubLedger}', [\App\Http\Controllers\PartnerLedgerController::class, 'show'])->name('partner-ledger.show');
    Route::post('/partner-ledger/opening-balance', [\App\Http\Controllers\PartnerLedgerController::class, 'storeOpeningBalance'])->name('partner-ledger.opening-balance');
    Route::post('/partner-ledger/{partnerSubLedger}/settlement', [\App\Http\Controllers\PartnerLedgerController::class, 'storeManualSettlement'])->name('partner-ledger.settlement');
    Route::delete('/partner-ledger/entries/{partnerLedgerEntry}', [\App\Http\Controllers\PartnerLedgerController::class, 'destroyOpeningBalance'])->name('partner-ledger.opening-balance.destroy');
    
    // Travel & Kasbon Report
    Route::get('/travel-kasbon-report', [\App\Http\Controllers\TravelKasbonReportController::class, 'index'])->name('travel-kasbon-report.index');

    // Report Kasbon (cicilan / pr_kasbons)
    Route::get('/report-kasbon', [\App\Http\Controllers\KasbonReportController::class, 'index'])->name('report-kasbon.index');
    Route::get('/report-kasbon/export', [\App\Http\Controllers\KasbonReportController::class, 'exportExcel'])->name('report-kasbon.export');
    Route::post('/report-kasbon/{id}/installment', [\App\Http\Controllers\KasbonReportController::class, 'recordInstallment'])
        ->whereNumber('id')
        ->name('report-kasbon.record-installment');
    Route::post('/report-kasbon/{id}/installment/reverse', [\App\Http\Controllers\KasbonReportController::class, 'reverseInstallment'])
        ->whereNumber('id')
        ->name('report-kasbon.reverse-installment');

    // Good Receive routes
    Route::get('/food-good-receive', [FoodGoodReceiveController::class, 'index'])->name('food-good-receive.index');
    Route::post('/food-good-receive/fetch-po', [FoodGoodReceiveController::class, 'fetchPO'])->name('food-good-receive.fetch-po');
    Route::post('/food-good-receive/store', [FoodGoodReceiveController::class, 'store'])->name('food-good-receive.store');
    Route::get('/food-good-receive/{id}', [FoodGoodReceiveController::class, 'show'])->name('food-good-receive.show');
    Route::put('/food-good-receive/{id}', [FoodGoodReceiveController::class, 'update'])->name('food-good-receive.update');
    Route::delete('/food-good-receive/{id}', [FoodGoodReceiveController::class, 'destroy'])->name('food-good-receive.destroy');
Route::get('/api/food-good-receive/{id}/serial-summary', [FoodGoodReceiveController::class, 'serialSummary'])->name('food-good-receive.serial-summary');
Route::get('/api/food-good-receive-items/{id}/serial-units', [FoodGoodReceiveController::class, 'serialUnits'])->name('food-good-receive.serial-units');
Route::post('/api/food-good-receive-items/{id}/generate-serials', [FoodGoodReceiveController::class, 'generateSerials'])->name('food-good-receive.generate-serials');
Route::get('/api/food-good-receive-items/{id}/serials', [FoodGoodReceiveController::class, 'serialList'])->name('food-good-receive.serial-list');
Route::delete('/api/food-good-receive-items/{id}/serials', [FoodGoodReceiveController::class, 'rollbackSerials'])->name('food-good-receive.rollback-serials');
Route::get('/api/fgr-serial/units', [FoodGoodReceiveController::class, 'getSerialUnits'])->name('fgr-serial.units');

Route::get('/api/retail-warehouse-food/{id}/serial-summary', [RetailWarehouseFoodController::class, 'serialSummary'])->name('retail-warehouse-food.serial-summary');
Route::get('/api/retail-warehouse-food-items/{id}/serial-units', [RetailWarehouseFoodController::class, 'serialUnits'])->name('retail-warehouse-food.serial-units');
Route::post('/api/retail-warehouse-food-items/{id}/generate-serials', [RetailWarehouseFoodController::class, 'generateSerials'])->name('retail-warehouse-food.generate-serials');
Route::get('/api/retail-warehouse-food-items/{id}/serials', [RetailWarehouseFoodController::class, 'serialList'])->name('retail-warehouse-food.serial-list');
Route::delete('/api/retail-warehouse-food-items/{id}/serials', [RetailWarehouseFoodController::class, 'rollbackSerials'])->name('retail-warehouse-food.rollback-serials');

    // Food Good Receive Report routes
    Route::get('/food-good-receive-report', [\App\Http\Controllers\FoodGoodReceiveReportController::class, 'index'])->name('food-good-receive.report');
    Route::get('/food-good-receive-report/export', [\App\Http\Controllers\FoodGoodReceiveReportController::class, 'export'])->name('food-good-receive.report.export');
    Route::get('/food-good-receive-report-supplier-spending', [\App\Http\Controllers\FoodGoodReceiveReportController::class, 'reportSupplierSpending'])->name('food-good-receive.report-supplier-spending');
    Route::get('/food-good-receive-report-supplier-spending/export', [\App\Http\Controllers\FoodGoodReceiveReportController::class, 'exportSupplierSpending'])->name('food-good-receive.report-supplier-spending.export');

    // Delivery Orders Not Received Report routes
    Route::get('/delivery-orders-not-received', [\App\Http\Controllers\FoodGoodReceiveReportController::class, 'deliveryOrdersNotReceived'])->name('delivery-orders-not-received.report');
    Route::get('/delivery-orders-not-received/export', [\App\Http\Controllers\FoodGoodReceiveReportController::class, 'exportDeliveryOrdersNotReceived'])->name('delivery-orders-not-received.export');

    // Food Payment
    Route::get('/food-payments', [\App\Http\Controllers\FoodPaymentController::class, 'index'])->name('food-payments.index');
    Route::get('/food-payments/create', [\App\Http\Controllers\FoodPaymentController::class, 'create'])->name('food-payments.create');
    Route::get('/food-payments/export-bulk-pdf', [\App\Http\Controllers\FoodPaymentController::class, 'exportBulkPdf'])->name('food-payments.export-bulk-pdf');
    Route::get('/food-payments/export-bulk-excel', [\App\Http\Controllers\FoodPaymentController::class, 'exportBulkExcel'])->name('food-payments.export-bulk-excel');
    Route::post('/food-payments/selections', [\App\Http\Controllers\FoodPaymentController::class, 'updateSelections'])->name('food-payments.selections.update');
    Route::post('/food-payments/selections/clear', [\App\Http\Controllers\FoodPaymentController::class, 'clearSelections'])->name('food-payments.selections.clear');
    Route::post('/food-payments', [\App\Http\Controllers\FoodPaymentController::class, 'store'])->name('food-payments.store');
    Route::get('/food-payments/{id}', [\App\Http\Controllers\FoodPaymentController::class, 'show'])->name('food-payments.show');
    Route::get('/food-payments/{id}/export-pdf', [\App\Http\Controllers\FoodPaymentController::class, 'exportPdf'])->name('food-payments.export-pdf');
    Route::get('/food-payments/{id}/edit', [\App\Http\Controllers\FoodPaymentController::class, 'edit'])->name('food-payments.edit');
    Route::put('/food-payments/{id}', [\App\Http\Controllers\FoodPaymentController::class, 'update'])->name('food-payments.update');
    Route::post('/food-payments/{id}/approve', [\App\Http\Controllers\FoodPaymentController::class, 'approve'])->name('food-payments.approve');
    Route::post('/food-payments/{id}/mark-as-paid', [\App\Http\Controllers\FoodPaymentController::class, 'markAsPaid'])->name('food-payments.mark-as-paid');
    Route::get('/api/food-payments/contra-bon-unpaid', [\App\Http\Controllers\FoodPaymentController::class, 'getContraBonUnpaid']);
    Route::get('/api/food-payment/pending-approvals', [\App\Http\Controllers\FoodPaymentController::class, 'getPendingApprovals']);
    Route::get('/api/food-payment/{id}', [\App\Http\Controllers\FoodPaymentController::class, 'getDetail']);
    Route::delete('/food-payments/{id}', [\App\Http\Controllers\FoodPaymentController::class, 'destroy'])->name('food-payments.destroy');

Route::get('/items/import/template', [ItemController::class, 'downloadImportTemplate'])->name('items.import.template');
Route::get('/api/items/for-modifier-bom', [App\Http\Controllers\ItemController::class, 'apiForModifierBom']);
Route::get('/api/items/categories-by-region-outlet', [App\Http\Controllers\ItemController::class, 'getCategoriesByRegionOutlet']);
Route::get('/items/bom/import/template', [ItemController::class, 'downloadBomImportTemplate'])->name('items.bom.import.template');
Route::post('/items/import/preview', [ItemController::class, 'previewImport'])->name('items.import.preview');
Route::post('/items/bom/import/preview', [ItemController::class, 'previewBomImport'])->name('items.bom.import.preview');
Route::post('/items/import/excel', [ItemController::class, 'importExcel'])->name('items.import.excel');
Route::post('/items/bom/import/excel', [ItemController::class, 'importBom'])->name('items.bom.import.excel');
Route::get('/items/export/excel', [ItemController::class, 'exportExcel'])->name('items.export.excel');
Route::get('/items/export/pdf', [ItemController::class, 'exportPdf'])->name('items.export.pdf');
Route::get('/api/items/search', [ItemController::class, 'search']);
Route::get('/api/items/last-price', [\App\Http\Controllers\PurchaseOrderFoodsController::class, 'getLastPrice']);
Route::get('/api/inventory/stock', [\App\Http\Controllers\ItemController::class, 'getStock']);
Route::get('/api/items/by-fo-khusus', [App\Http\Controllers\ItemController::class, 'getByFOKhusus']);
Route::get('/api/items/autocomplete-pcs', [ItemController::class, 'autocompletePcs']);
Route::get('/api/items/by-supplier', [ItemController::class, 'bySupplier']);
Route::get('/api/items/search-for-pr', [ItemController::class, 'searchForPr']);
Route::post('/items/{id}/toggle-status', [ItemController::class, 'toggleStatus'])->name('items.toggleStatus');
Route::post('/items/{id}/toggle-is-pcs', [ItemController::class, 'toggleIsPcs'])->name('items.toggleIsPcs');

Route::middleware(['auth'])->group(function () {
    Route::get('/api/items/non-pos-pricing', [ItemController::class, 'nonPosBulkPricesData'])->name('items.non-pos-pricing.data');
    Route::get('/api/items/non-pos-pricing/template', [ItemController::class, 'nonPosPricingTemplateDownload'])->name('items.non-pos-pricing.template');
    Route::post('/api/items/non-pos-pricing', [ItemController::class, 'nonPosBulkPricesSave'])->name('items.non-pos-pricing.save');
    Route::post('/api/items/non-pos-pricing/import', [ItemController::class, 'nonPosPricingImport'])->name('items.non-pos-pricing.import');
});

Route::get('/api/items/{id}', [App\Http\Controllers\ItemController::class, 'show']);
Route::get('/items/{id}/detail', [App\Http\Controllers\ItemController::class, 'showDetail'])->name('items.detail');
Route::get('/api/items/{id}/detail', [App\Http\Controllers\ItemController::class, 'apiDetail']);
Route::get('/api/items/{id}/barcodes', [App\Http\Controllers\ItemController::class, 'getItemBarcodes']);

Route::get('/master-moq', [\App\Http\Controllers\MasterMoqController::class, 'index'])->name('master-moq.index');
Route::get('/api/master-moq', [\App\Http\Controllers\MasterMoqController::class, 'list'])->name('master-moq.list');
Route::get('/api/master-moq/items', [\App\Http\Controllers\MasterMoqController::class, 'searchItems'])->name('master-moq.items');
Route::get('/api/master-moq/items/{itemId}/units', [\App\Http\Controllers\MasterMoqController::class, 'itemUnits'])->name('master-moq.item-units');
Route::post('/api/master-moq', [\App\Http\Controllers\MasterMoqController::class, 'store'])->name('master-moq.store');
Route::put('/api/master-moq/{id}', [\App\Http\Controllers\MasterMoqController::class, 'update'])->name('master-moq.update');
Route::delete('/api/master-moq/{id}', [\App\Http\Controllers\MasterMoqController::class, 'destroy'])->name('master-moq.destroy');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/api/upselling-sales-achievement/search-items', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'searchItems'])
        ->name('upselling-sales-achievement.search-items');
    Route::post('/upselling-sales-achievement/{upselling_sales_achievement}/duplicate', [\App\Http\Controllers\UpsellingSalesAchievementController::class, 'duplicate'])
        ->name('upselling-sales-achievement.duplicate');
    Route::resource('upselling-sales-achievement', \App\Http\Controllers\UpsellingSalesAchievementController::class);

    Route::get('/api/employee-coaching/search-employees', [\App\Http\Controllers\EmployeeCoachingController::class, 'searchEmployees'])
        ->name('employee-coaching.search-employees');
    Route::resource('employee-coaching', \App\Http\Controllers\EmployeeCoachingController::class);

    Route::get('/onboarding-templates/search-users', [\App\Http\Controllers\OnboardingTemplateController::class, 'searchUsers'])->name('onboarding-templates.search-users');
    Route::resource('onboarding-templates', \App\Http\Controllers\OnboardingTemplateController::class)->except(['show']);

    Route::get('/employee-onboarding/search-employees', [\App\Http\Controllers\EmployeeOnboardingController::class, 'searchEmployees'])->name('employee-onboarding.search-employees');
    Route::get('/employee-onboarding/search-users', [\App\Http\Controllers\EmployeeOnboardingController::class, 'searchUsers'])->name('employee-onboarding.search-users');
    Route::get('/employee-onboarding/pending-approvals', [\App\Http\Controllers\EmployeeOnboardingController::class, 'getPendingApprovals'])->name('employee-onboarding.pending-approvals');
    Route::get('/employee-onboarding/template/{templateId}/structure', [\App\Http\Controllers\EmployeeOnboardingController::class, 'getTemplateStructure'])->name('employee-onboarding.template-structure');
    Route::post('/employee-onboarding/{employeeOnboarding}/items', [\App\Http\Controllers\EmployeeOnboardingController::class, 'updateItems'])->name('employee-onboarding.update-items');
    Route::post('/employee-onboarding/{employeeOnboarding}/bulk-assign-pic', [\App\Http\Controllers\EmployeeOnboardingController::class, 'bulkAssignPic'])->name('employee-onboarding.bulk-assign-pic');
    Route::post('/employee-onboarding/{employeeOnboarding}/submit-week', [\App\Http\Controllers\EmployeeOnboardingController::class, 'submitWeek'])->name('employee-onboarding.submit-week');
    Route::post('/employee-onboarding/{employeeOnboarding}/approve', [\App\Http\Controllers\EmployeeOnboardingController::class, 'approve'])->name('employee-onboarding.approve');
    Route::resource('employee-onboarding', \App\Http\Controllers\EmployeeOnboardingController::class)->except(['edit', 'update']);

    Route::get('/overtime-submissions/search-users', [\App\Http\Controllers\OvertimeSubmissionController::class, 'searchUsers'])->name('overtime-submissions.search-users');
    Route::get('/overtime-submissions/approvers', [\App\Http\Controllers\OvertimeSubmissionController::class, 'getApprovers'])->name('overtime-submissions.approvers');
    Route::resource('overtime-submissions', \App\Http\Controllers\OvertimeSubmissionController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
    Route::post('/overtime-submissions/{id}/approve', [\App\Http\Controllers\OvertimeSubmissionController::class, 'approve'])->name('overtime-submissions.approve');
    Route::post('/overtime-submissions/{id}/reject', [\App\Http\Controllers\OvertimeSubmissionController::class, 'reject'])->name('overtime-submissions.reject');

    Route::get('/wfh-requests/approvers', [\App\Http\Controllers\WfhRequestController::class, 'getApprovers'])->name('wfh-requests.approvers');
    Route::get('/wfh-requests/check-shift', [\App\Http\Controllers\WfhRequestController::class, 'checkShift'])->name('wfh-requests.check-shift');
    Route::resource('wfh-requests', \App\Http\Controllers\WfhRequestController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::post('/wfh-requests/{id}/approve', [\App\Http\Controllers\WfhRequestController::class, 'approve'])->name('wfh-requests.approve');
    Route::post('/wfh-requests/{id}/reject', [\App\Http\Controllers\WfhRequestController::class, 'reject'])->name('wfh-requests.reject');

    Route::get('/marcomm-trackers/dashboard', [\App\Http\Controllers\MarcommTrackerController::class, 'dashboard'])->name('marcomm-trackers.dashboard');
    Route::get('/marcomm-trackers/approvers', [\App\Http\Controllers\MarcommTrackerController::class, 'getApprovers'])->name('marcomm-trackers.approvers');
    Route::get('/marcomm-trackers/pic-users', [\App\Http\Controllers\MarcommTrackerController::class, 'getPicUsers'])->name('marcomm-trackers.pic-users');
    Route::resource('marcomm-trackers', \App\Http\Controllers\MarcommTrackerController::class);
    Route::post('/marcomm-trackers/{id}/approve', [\App\Http\Controllers\MarcommTrackerController::class, 'approve'])->name('marcomm-trackers.approve');
    Route::post('/marcomm-trackers/{id}/reject', [\App\Http\Controllers\MarcommTrackerController::class, 'reject'])->name('marcomm-trackers.reject');

    Route::get('/content-plans/dashboard', [\App\Http\Controllers\ContentPlanController::class, 'dashboard'])->name('content-plans.dashboard');
    Route::get('/content-plans/approvers', [\App\Http\Controllers\ContentPlanController::class, 'getApprovers'])->name('content-plans.approvers');
    Route::get('/content-plans/pic-colors', [\App\Http\Controllers\ContentPlanController::class, 'picColors'])->name('content-plans.pic-colors');
    Route::post('/content-plans/pic-colors', [\App\Http\Controllers\ContentPlanController::class, 'savePicColors'])->name('content-plans.pic-colors.save');
    Route::resource('content-plans', \App\Http\Controllers\ContentPlanController::class);
    Route::post('/content-plans/{id}/pic-update', [\App\Http\Controllers\ContentPlanController::class, 'updatePic'])->name('content-plans.pic-update');
    Route::post('/content-plans/{id}/mark-done', [\App\Http\Controllers\ContentPlanController::class, 'markDone'])->name('content-plans.mark-done');
    Route::post('/content-plans/{id}/approve', [\App\Http\Controllers\ContentPlanController::class, 'approve'])->name('content-plans.approve');
    Route::post('/content-plans/{id}/reject', [\App\Http\Controllers\ContentPlanController::class, 'reject'])->name('content-plans.reject');

    Route::get('/sales-leads/dashboard', [\App\Http\Controllers\SalesLeadController::class, 'dashboard'])->name('sales-leads.dashboard');
    Route::post('/sales-leads/targets', [\App\Http\Controllers\SalesLeadController::class, 'saveTargets'])->name('sales-leads.targets');
    Route::post('/sales-leads/outlet-targets', [\App\Http\Controllers\SalesLeadController::class, 'saveOutletTargets'])->name('sales-leads.outlet-targets');
    Route::post('/sales-leads/{id}/actual', [\App\Http\Controllers\SalesLeadController::class, 'updateActual'])->name('sales-leads.actual');

    Route::get('/sales-leads/reo/approvers', [\App\Http\Controllers\SalesLeadReoController::class, 'getApprovers'])->name('sales-leads.reo.approvers');
    Route::get('/api/sales-lead-reos/pending-approvals', [\App\Http\Controllers\SalesLeadReoController::class, 'getPendingApprovals'])->name('sales-leads.reo.pending-approvals');
    Route::get('/api/sales-lead-reos/{id}/approval-details', [\App\Http\Controllers\SalesLeadReoController::class, 'getApprovalDetails'])->name('sales-leads.reo.approval-details');
    Route::get('/sales-leads/{salesLeadId}/reo', [\App\Http\Controllers\SalesLeadReoController::class, 'createOrShow'])->name('sales-leads.reo.open');
    Route::post('/sales-leads/{salesLeadId}/reo', [\App\Http\Controllers\SalesLeadReoController::class, 'store'])->name('sales-leads.reo.store');
    Route::get('/sales-lead-reos/{id}', [\App\Http\Controllers\SalesLeadReoController::class, 'show'])->name('sales-leads.reo.show');
    Route::get('/sales-lead-reos/{id}/edit', [\App\Http\Controllers\SalesLeadReoController::class, 'edit'])->name('sales-leads.reo.edit');
    Route::put('/sales-lead-reos/{id}', [\App\Http\Controllers\SalesLeadReoController::class, 'update'])->name('sales-leads.reo.update');
    Route::delete('/sales-lead-reos/{id}', [\App\Http\Controllers\SalesLeadReoController::class, 'destroy'])->name('sales-leads.reo.destroy');
    Route::post('/sales-lead-reos/{id}/submit', [\App\Http\Controllers\SalesLeadReoController::class, 'submit'])->name('sales-leads.reo.submit');
    Route::post('/sales-lead-reos/{id}/approve', [\App\Http\Controllers\SalesLeadReoController::class, 'approve'])->name('sales-leads.reo.approve');
    Route::post('/sales-lead-reos/{id}/reject', [\App\Http\Controllers\SalesLeadReoController::class, 'reject'])->name('sales-leads.reo.reject');
    Route::get('/sales-lead-reos/{id}/pdf', [\App\Http\Controllers\SalesLeadReoController::class, 'exportPdf'])->name('sales-leads.reo.pdf');

    Route::resource('sales-leads', \App\Http\Controllers\SalesLeadController::class);

    Route::get('/one-plus-one-submissions/search-users', [\App\Http\Controllers\OnePlusOneSubmissionController::class, 'searchUsers'])->name('one-plus-one-submissions.search-users');
    Route::resource('one-plus-one-submissions', \App\Http\Controllers\OnePlusOneSubmissionController::class)->only(['index', 'create', 'store', 'destroy']);

    Route::get('/api/fb-product-calibration/search-conductors', [\App\Http\Controllers\FbProductCalibrationController::class, 'searchConductors'])
        ->name('fb-product-calibration.search-conductors');
    Route::get('/api/fb-product-calibration/search-participants', [\App\Http\Controllers\FbProductCalibrationController::class, 'searchParticipants'])
        ->name('fb-product-calibration.search-participants');
    Route::get('/api/fb-product-calibration/search-products', [\App\Http\Controllers\FbProductCalibrationController::class, 'searchProducts'])
        ->name('fb-product-calibration.search-products');
    Route::get('/fb-product-calibration/{fb_product_calibration}/conduct', [\App\Http\Controllers\FbProductCalibrationController::class, 'conduct'])
        ->name('fb-product-calibration.conduct');
    Route::post('/fb-product-calibration/{fb_product_calibration}/conduct', [\App\Http\Controllers\FbProductCalibrationController::class, 'storeConduct'])
        ->name('fb-product-calibration.conduct.store');
    Route::resource('fb-product-calibration', \App\Http\Controllers\FbProductCalibrationController::class);

    Route::get('/api/npd-service-calibration/search-conductors', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'searchConductors'])
        ->name('npd-service-calibration.search-conductors');
    Route::get('/api/npd-service-calibration/search-participants', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'searchParticipants'])
        ->name('npd-service-calibration.search-participants');
    Route::get('/api/npd-service-calibration/search-products', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'searchProducts'])
        ->name('npd-service-calibration.search-products');
    Route::get('/npd-service-calibration/{npd_service_calibration}/conduct', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'conduct'])
        ->name('npd-service-calibration.conduct');
    Route::post('/npd-service-calibration/{npd_service_calibration}/conduct', [\App\Http\Controllers\NpdServiceCalibrationController::class, 'storeConduct'])
        ->name('npd-service-calibration.conduct.store');
    Route::resource('npd-service-calibration', \App\Http\Controllers\NpdServiceCalibrationController::class);

    Route::get('/it-work-reports/export', [\App\Http\Controllers\ItWorkReportController::class, 'export'])->name('it-work-reports.export');
    Route::get('/it-work-reports/search-tickets', [\App\Http\Controllers\ItWorkReportController::class, 'searchTickets'])->name('it-work-reports.search-tickets');
    Route::get('/it-work-reports/reverse-geocode', [\App\Http\Controllers\ItWorkReportController::class, 'reverseGeocode'])->name('it-work-reports.reverse-geocode');
    Route::resource('it-work-reports', \App\Http\Controllers\ItWorkReportController::class);

    Route::resource('logbook-drivers', \App\Http\Controllers\LogbookDriverController::class);

    Route::get('/sop-development-completion', [SopDevelopmentCompletionController::class, 'indexPage'])->name('sop-development-completion.index');
    Route::get('/sop-development-completion/{sopDevelopmentCompletion}/file', [SopDevelopmentCompletionController::class, 'serveFile'])->name('sop-development-completion.file');

    Route::prefix('api/sop-development-completion')->group(function () {
        Route::get('/pending-approvals', [SopDevelopmentCompletionController::class, 'getPendingApprovals'])->name('api.sop-development-completion.pending-approvals');
        Route::get('/approvers', [SopDevelopmentCompletionController::class, 'getApprovers'])->name('api.sop-development-completion.approvers');
        Route::post('/', [SopDevelopmentCompletionController::class, 'store'])->name('api.sop-development-completion.store');
        Route::get('/{sopDevelopmentCompletion}', [SopDevelopmentCompletionController::class, 'show'])->name('api.sop-development-completion.show');
        Route::put('/{sopDevelopmentCompletion}', [SopDevelopmentCompletionController::class, 'update'])->name('api.sop-development-completion.update');
        Route::delete('/{sopDevelopmentCompletion}', [SopDevelopmentCompletionController::class, 'destroy'])->name('api.sop-development-completion.destroy');
        Route::post('/{sopDevelopmentCompletion}/submit-approval', [SopDevelopmentCompletionController::class, 'submitForApproval'])->name('api.sop-development-completion.submit-approval');
        Route::post('/{sopDevelopmentCompletion}/approve', [SopDevelopmentCompletionController::class, 'approve'])->name('api.sop-development-completion.approve');
        Route::post('/{sopDevelopmentCompletion}/reject', [SopDevelopmentCompletionController::class, 'reject'])->name('api.sop-development-completion.reject');
    });

    Route::get('/npd-plan-report/approvers', [\App\Http\Controllers\NpdPlanReportController::class, 'getApprovers'])->name('npd-plan-report.approvers');
    Route::get('/npd-plan-report/pending-approvals', [\App\Http\Controllers\NpdPlanReportController::class, 'getPendingApprovals'])->name('npd-plan-report.pending-approvals');
    Route::post('/npd-plan-report/{npdPlanReport}/submit-approval', [\App\Http\Controllers\NpdPlanReportController::class, 'submitForApproval'])->name('npd-plan-report.submit-approval');
    Route::post('/npd-plan-report/{npdPlanReport}/approve', [\App\Http\Controllers\NpdPlanReportController::class, 'approve'])->name('npd-plan-report.approve');
    Route::resource('npd-plan-report', \App\Http\Controllers\NpdPlanReportController::class);

    Route::get('/competitor-benchmark-report/pic-users', [\App\Http\Controllers\CompetitorBenchmarkReportController::class, 'getPicUsers'])->name('competitor-benchmark-report.pic-users');
    Route::resource('competitor-benchmark-report', \App\Http\Controllers\CompetitorBenchmarkReportController::class);

    Route::get('/manual-cogs-deviation-catcost/template/download', [\App\Http\Controllers\ManualCogsDeviationCatcostController::class, 'downloadTemplate'])->name('manual-cogs-deviation-catcost.template.download');
    Route::post('/manual-cogs-deviation-catcost/template/import', [\App\Http\Controllers\ManualCogsDeviationCatcostController::class, 'importFromExcel'])->name('manual-cogs-deviation-catcost.template.import');
    Route::resource('manual-cogs-deviation-catcost', \App\Http\Controllers\ManualCogsDeviationCatcostController::class);

    Route::resource('asset-manual-monthly-lost-breakage', \App\Http\Controllers\AssetManualMonthlyLostBreakageController::class)
        ->parameters(['asset-manual-monthly-lost-breakage' => 'ammlb']);

    Route::get('/manual-monthly-labor-cost/template/download', [\App\Http\Controllers\ManualMonthlyLaborCostController::class, 'downloadTemplate'])->name('manual-monthly-labor-cost.template.download');
    Route::post('/manual-monthly-labor-cost/template/import', [\App\Http\Controllers\ManualMonthlyLaborCostController::class, 'importFromExcel'])->name('manual-monthly-labor-cost.template.import');
    Route::resource('manual-monthly-labor-cost', \App\Http\Controllers\ManualMonthlyLaborCostController::class);

    Route::resource('manual-monthly-google-review', \App\Http\Controllers\ManualMonthlyGoogleReviewController::class);
});

Route::get('/items/search-for-warehouse-transfer', [ItemController::class, 'searchForWarehouseTransfer']);
Route::get('/api/items/by-fo-schedule/{fo_schedule_id}', [App\Http\Controllers\ItemController::class, 'getByFOSchedule']);
Route::get('/items/search-for-outlet-transfer', [ItemController::class, 'searchForOutletTransfer']);
Route::get('/items/search-for-asset-transfer', [ItemController::class, 'searchForAssetTransfer']);
Route::get('/items/search-for-outlet-stock-adjustment', [ItemController::class, 'searchForOutletStockAdjustment']);
Route::get('/items/search-for-internal-warehouse-transfer', [ItemController::class, 'searchForInternalWarehouseTransfer']);

Route::resource('items', ItemController::class);
Route::get('/items/import/template', [ItemController::class, 'downloadImportTemplate'])->name('items.import.template');
Route::post('/items/import/preview', [ItemController::class, 'previewImport'])->name('items.import.preview');
Route::post('/items/import/excel', [ItemController::class, 'importExcel'])->name('items.import.excel');
Route::get('/items/bom/import/template', [ItemController::class, 'downloadBomImportTemplate'])->name('items.bom.import.template');
Route::post('/items/bom/import/preview', [ItemController::class, 'previewBomImport'])->name('items.bom.import.preview');
Route::post('/items/bom/import/excel', [ItemController::class, 'importBom'])->name('items.bom.import.excel');
Route::get('/items/price-update/template', [ItemController::class, 'downloadPriceUpdateTemplate'])->name('items.price-update.template');
Route::post('/items/price-update/preview', [ItemController::class, 'previewPriceUpdate'])->name('items.price-update.preview');
Route::post('/items/price-update/import', [ItemController::class, 'importPriceUpdate'])->name('items.price-update.import');
Route::resource('modifiers', ModifierController::class);
Route::resource('modifier-options', ModifierOptionController::class);

// Menu Book routes
Route::get('/menu-book', [MenuBookController::class, 'index'])->name('menu-book.index');
Route::post('/menu-book', [MenuBookController::class, 'storeBook'])->name('menu-book.store-book');
Route::put('/menu-book/{menuBook}', [MenuBookController::class, 'updateBook'])->name('menu-book.update-book');
Route::post('/menu-book/{menuBook}', [MenuBookController::class, 'updateBook'])->name('menu-book.update-book');
Route::delete('/menu-book/{menuBook}', [MenuBookController::class, 'destroyBook'])->name('menu-book.destroy-book');

// Menu Book Pages routes
Route::get('/menu-book/{menuBook}', [MenuBookController::class, 'show'])->name('menu-book.show');
Route::post('/menu-book/{menuBook}/page', [MenuBookController::class, 'store'])->name('menu-book.page.store');
Route::put('/menu-book/page/{menuBookPage}', [MenuBookController::class, 'update'])->name('menu-book.page.update');
Route::post('/menu-book/page/{menuBookPage}', [MenuBookController::class, 'update'])->name('menu-book.page.update');
Route::delete('/menu-book/page/{menuBookPage}', [MenuBookController::class, 'destroy'])->name('menu-book.page.destroy');
Route::post('/menu-book/page/update-order', [MenuBookController::class, 'updateOrder'])->name('menu-book.page.update-order');
// PR Foods specific routes MUST come BEFORE resource route to avoid conflicts
Route::get('/pr-foods/available', [PurchaseOrderFoodsController::class, 'getAvailablePR']);
Route::post('/pr-foods/items', [PurchaseOrderFoodsController::class, 'getPRItems']);

Route::resource('pr-foods', PrFoodController::class);
Route::post('pr-foods/{id}/approve-assistant-ssd-manager', [PrFoodController::class, 'approveAssistantSsdManager'])->name('pr-foods.approve-assistant-ssd-manager');
Route::post('pr-foods/{id}/approve-ssd-manager', [PrFoodController::class, 'approveSsdManager'])->name('pr-foods.approve-ssd-manager');
Route::post('pr-foods/{id}/approve-vice-coo', [PrFoodController::class, 'approveViceCoo'])->name('pr-foods.approve-vice-coo');
Route::get('/api/pr-food/pending-approvals', [PrFoodController::class, 'getPendingApprovals']);
Route::get('/api/pr-food/{id}', [PrFoodController::class, 'getDetail']);

Route::resource('suppliers', SupplierController::class);
Route::patch('suppliers/{id}/toggle-status', [SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');
Route::get('/suppliers/import/template', [SupplierController::class, 'downloadImportTemplate'])->name('suppliers.import.template');
Route::post('/suppliers/import/preview', [SupplierController::class, 'previewImport'])->name('suppliers.import.preview');
Route::post('/suppliers/import/excel', [SupplierController::class, 'importExcel'])->name('suppliers.import.excel');

Route::get('/api/suppliers/{id}', [\App\Http\Controllers\Api\SupplierController::class, 'show']);

// PO Foods Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/po-foods', [PurchaseOrderFoodsController::class, 'index'])->name('po-foods.index');
    Route::get('/po-foods/create', [PurchaseOrderFoodsController::class, 'create'])->name('po-foods.create');
    Route::get('/api/po-foods', [PurchaseOrderFoodsController::class, 'getPOList'])->name('po-foods.list');
    // PR Foods routes moved to api.php
    Route::post('/api/po-foods/generate', [PurchaseOrderFoodsController::class, 'generatePO'])->name('po-foods.generate');
    Route::get('/api/po-foods/spec-suggestions', [PurchaseOrderFoodsController::class, 'specSuggestions'])->name('po-foods.spec-suggestions');
    Route::get('/api/po-foods/pending-gm-finance', [PurchaseOrderFoodsController::class, 'getPendingGMFINANCEPOs'])->name('po-foods.pending-gm-finance');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/items/{item}/barcodes', [ItemBarcodeController::class, 'store'])->name('items.barcodes.store');
    Route::delete('/items/{item}/barcodes/{barcode}', [ItemBarcodeController::class, 'destroy'])->name('items.barcodes.destroy');
    Route::get('/items/{item}/barcodes', [ItemBarcodeController::class, 'index'])->name('items.barcodes.index');
});

// Laporan Stok Akhir
Route::get('/inventory/stock-position', [\App\Http\Controllers\InventoryReportController::class, 'stockPosition'])->name('inventory.stock-position');
Route::get('/inventory/stock-position/export', [\App\Http\Controllers\InventoryReportController::class, 'exportStockPosition'])->name('inventory.stock-position.export');
Route::get('/inventory/stock-card/detail', [\App\Http\Controllers\InventoryReportController::class, 'getStockCardDetail'])->name('inventory.stock-card.detail');

// Laporan Kartu Stok
Route::get('/inventory/stock-card', [\App\Http\Controllers\InventoryReportController::class, 'stockCard'])->name('inventory.stock-card');

// Laporan Penerimaan Barang
Route::get('/inventory/goods-received-report', [\App\Http\Controllers\InventoryReportController::class, 'goodsReceivedReport'])->name('inventory.goods-received-report');

// Laporan Nilai Persediaan
Route::get('/inventory/inventory-value-report', [\App\Http\Controllers\InventoryReportController::class, 'inventoryValueReport'])->name('inventory.inventory-value-report');

// Laporan Riwayat Perubahan Harga Pokok
Route::get('/inventory/cost-history-report', [\App\Http\Controllers\InventoryReportController::class, 'costHistoryReport'])->name('inventory.cost-history-report');

// Laporan Stok Minimum
Route::get('/inventory/minimum-stock-report', [\App\Http\Controllers\InventoryReportController::class, 'minimumStockReport'])->name('inventory.minimum-stock-report');

// Laporan Rekap Persediaan per Kategori
Route::get('/inventory/category-recap-report', [\App\Http\Controllers\InventoryReportController::class, 'categoryRecapReport'])->name('inventory.category-recap-report');

// Laporan Aging Report
Route::get('/inventory/aging-report', [InventoryReportController::class, 'agingReport'])->name('inventory.aging-report');

// Laporan Stok dan Cost
Route::get('/inventory/stock-cost-report', [\App\Http\Controllers\StockCostReportController::class, 'index'])->name('inventory.stock-cost-report');

// Outlet Stock Report
Route::get('/outlet-stock-report', [\App\Http\Controllers\OutletStockReportController::class, 'index'])->name('outlet-stock-report.index');
Route::get('/outlet-stock-report/export', [\App\Http\Controllers\OutletStockReportController::class, 'export'])->name('outlet-stock-report.export');

// Cost Report (outlet + begin inventory total MAC)
Route::get('/cost-report', [\App\Http\Controllers\CostReportController::class, 'index'])->name('cost-report.index');
Route::get('/cost-report/tab-data', [\App\Http\Controllers\CostReportController::class, 'tabData'])->name('cost-report.tab-data');
Route::get('/cost-report/begin-inventory-detail', [\App\Http\Controllers\CostReportController::class, 'beginInventoryDetail'])->name('cost-report.begin-inventory-detail');
Route::get('/cost-report/official-cost-detail', [\App\Http\Controllers\CostReportController::class, 'officialCostDetail'])->name('cost-report.official-cost-detail');
Route::get('/cost-report/official-cost-summary', [\App\Http\Controllers\CostReportController::class, 'officialCostSummary'])->name('cost-report.official-cost-summary');
Route::get('/cost-report/official-cost-transactions', [\App\Http\Controllers\CostReportController::class, 'officialCostTransactions'])->name('cost-report.official-cost-transactions');
Route::get('/cost-report/official-cost-transaction-items', [\App\Http\Controllers\CostReportController::class, 'officialCostTransactionItems'])->name('cost-report.official-cost-transaction-items');
Route::get('/cost-report/outlet-transfer-transactions', [\App\Http\Controllers\CostReportController::class, 'outletTransferTransactions'])->name('cost-report.outlet-transfer-transactions');
Route::get('/cost-report/outlet-transfer-transaction-items', [\App\Http\Controllers\CostReportController::class, 'outletTransferTransactionItems'])->name('cost-report.outlet-transfer-transaction-items');
Route::get('/cost-report/export', [\App\Http\Controllers\CostReportController::class, 'export'])->name('cost-report.export');
Route::get('/cost-report/export-day1-cutoff-without-ib', [\App\Http\Controllers\CostReportController::class, 'exportDay1CutoffWithoutIb'])->name('cost-report.export-day1-cutoff-without-ib');
Route::post('/cost-report/clear-cache', [\App\Http\Controllers\CostReportController::class, 'clearCache'])->name('cost-report.clear-cache');

// Cost Report HO (warehouse + division, begin inventory dari food_inventory_*)
Route::get('/cost-report-ho', [\App\Http\Controllers\CostReportHoController::class, 'index'])->name('cost-report-ho.index');
Route::get('/cost-report-ho/tab-data', [\App\Http\Controllers\CostReportHoController::class, 'tabData'])->name('cost-report-ho.tab-data');
Route::post('/cost-report-ho/clear-cache', [\App\Http\Controllers\CostReportHoController::class, 'clearCache'])->name('cost-report-ho.clear-cache');
Route::get('/cost-report-ho/trace-begin', [\App\Http\Controllers\CostReportHoController::class, 'traceBegin'])->name('cost-report-ho.trace-begin');
Route::get('/cost-report-ho/trace-begin/view', [\App\Http\Controllers\CostReportHoController::class, 'traceBeginView'])->name('cost-report-ho.trace-begin.view');
Route::get('/cost-report-ho/mac-lineage', [\App\Http\Controllers\CostReportHoController::class, 'macLineage'])->name('cost-report-ho.mac-lineage');

Route::get('/internal-use-waste-report', [\App\Http\Controllers\InternalUseWasteReportController::class, 'index'])->name('internal-use-waste-report.index');
Route::get('/internal-use-waste-report/export', [\App\Http\Controllers\InternalUseWasteReportController::class, 'export'])->name('internal-use-waste-report.export');
Route::get('/internal-use-waste-report/summary', [\App\Http\Controllers\InternalUseWasteReportController::class, 'summary'])->name('internal-use-waste-report.summary');
Route::get('/internal-use-waste-report/summary/export', [\App\Http\Controllers\InternalUseWasteReportController::class, 'exportSummary'])->name('internal-use-waste-report.summary.export');

// Contra Bon routes
Route::middleware(['auth'])->group(function () {
    Route::get('/contra-bon-po-variance-report', [ContraBonPoVarianceReportController::class, 'index'])
        ->name('contra-bon-po-variance-report.index');
    Route::get('/contra-bon-po-variance-report/export', [ContraBonPoVarianceReportController::class, 'export'])
        ->name('contra-bon-po-variance-report.export');
    Route::get('/item-price-spec-report', [\App\Http\Controllers\ItemPriceSpecReportController::class, 'index'])
        ->name('item-price-spec-report.index');
    Route::get('/item-price-spec-report/export-excel', [\App\Http\Controllers\ItemPriceSpecReportController::class, 'exportExcel'])
        ->name('item-price-spec-report.export-excel');
    Route::get('/item-price-spec-report/export-pdf', [\App\Http\Controllers\ItemPriceSpecReportController::class, 'exportPdf'])
        ->name('item-price-spec-report.export-pdf');
    Route::get('/contra-bons', [ContraBonController::class, 'index'])->name('contra-bons.index');
    Route::get('/contra-bons/create', [ContraBonController::class, 'create'])->name('contra-bons.create');
    Route::post('/contra-bons', [ContraBonController::class, 'store'])->name('contra-bons.store');
    Route::get('/contra-bons/{id}/edit', [ContraBonController::class, 'edit'])->name('contra-bons.edit');
    Route::put('/contra-bons/{id}', [ContraBonController::class, 'update'])->name('contra-bons.update');
    Route::post('/contra-bons/{id}/approve', [ContraBonController::class, 'approve'])->name('contra-bons.approve');
    Route::delete('/contra-bons/{id}', [ContraBonController::class, 'destroy'])->name('contra-bons.destroy');
    Route::get('/contra-bons/{id}', [ContraBonController::class, 'show'])->name('contra-bons.show');
    Route::get('/api/contra-bon/approved-good-receives', [\App\Http\Controllers\ContraBonController::class, 'getApprovedGoodReceives']);
    Route::get('/api/contra-bon/test-api', [\App\Http\Controllers\ContraBonController::class, 'testAPI']);
    Route::get('/api/contra-bon/po-with-approved-gr', [\App\Http\Controllers\ContraBonController::class, 'getPOWithApprovedGR']);
    Route::get('/api/contra-bon/po-gr-detail', [\App\Http\Controllers\ContraBonController::class, 'getPOGRDetail']);
    Route::get('/api/contra-bon/test-gr-items/{grId}', [\App\Http\Controllers\ContraBonController::class, 'testPOGRItems']);
    Route::get('/api/contra-bon/retail-food-contra-bon', [\App\Http\Controllers\ContraBonController::class, 'getRetailFoodContraBon']);
    Route::get('/api/contra-bon/retail-food-detail/{id}', [\App\Http\Controllers\ContraBonController::class, 'getRetailFoodContraBonDetail']);
    Route::get('/api/contra-bon/warehouse-retail-food-contra-bon', [\App\Http\Controllers\ContraBonController::class, 'getWarehouseRetailFoodContraBon']);
    Route::get('/api/contra-bon/warehouse-retail-food-detail/{id}', [\App\Http\Controllers\ContraBonController::class, 'getWarehouseRetailFoodContraBonDetail']);
    Route::get('/api/contra-bon/retail-non-food-contra-bon', [\App\Http\Controllers\ContraBonController::class, 'apiGetRetailNonFoodForCreate']);
    Route::get('/api/contra-bon/pending-approvals', [\App\Http\Controllers\ContraBonController::class, 'getPendingApprovals']);
    Route::get('/api/contra-bon/{id}', [\App\Http\Controllers\ContraBonController::class, 'getDetail']);
    Route::get('/api/contra-bon/trace', [\App\Http\Controllers\ContraBonController::class, 'traceContraBon']);
});

// Warehouse Transfer
Route::middleware(['auth'])->group(function () {
    Route::get('/warehouse-transfer', [\App\Http\Controllers\WarehouseTransferController::class, 'index'])->name('warehouse-transfer.index');
    Route::get('/warehouse-transfer/create', [\App\Http\Controllers\WarehouseTransferController::class, 'create'])->name('warehouse-transfer.create');
    Route::post('/warehouse-transfer/validate-serial', [\App\Http\Controllers\WarehouseTransferController::class, 'validateSerialForWT'])->name('warehouse-transfer.validate-serial');
    Route::post('/warehouse-transfer', [\App\Http\Controllers\WarehouseTransferController::class, 'store'])->name('warehouse-transfer.store');
    Route::get('/warehouse-transfer/{id}', [\App\Http\Controllers\WarehouseTransferController::class, 'show'])->name('warehouse-transfer.show');
    Route::delete('/warehouse-transfer/{id}', [\App\Http\Controllers\WarehouseTransferController::class, 'destroy'])->name('warehouse-transfer.destroy');
    Route::get('/warehouse-transfer/{id}/edit', [\App\Http\Controllers\WarehouseTransferController::class, 'edit'])->name('warehouse-transfer.edit');
    Route::put('/warehouse-transfer/{id}', [\App\Http\Controllers\WarehouseTransferController::class, 'update'])->name('warehouse-transfer.update');
    
    // Outlet Transfer Routes
    Route::get('/outlet-transfer', [\App\Http\Controllers\OutletTransferController::class, 'index'])->name('outlet-transfer.index');
    Route::get('/outlet-transfer/report', [\App\Http\Controllers\OutletTransferReportController::class, 'index'])->name('outlet-transfer.report');
    Route::get('/outlet-transfer/report/export-excel', [\App\Http\Controllers\OutletTransferReportController::class, 'exportExcel'])->name('outlet-transfer.report.export-excel');
    Route::get('/outlet-transfer/report/export-pdf', [\App\Http\Controllers\OutletTransferReportController::class, 'exportPdf'])->name('outlet-transfer.report.export-pdf');
    Route::get('/outlet-transfer/create', [\App\Http\Controllers\OutletTransferController::class, 'create'])->name('outlet-transfer.create');
    Route::post('/outlet-transfer', [\App\Http\Controllers\OutletTransferController::class, 'store'])->name('outlet-transfer.store');
    Route::get('/outlet-transfer/{id}/print-pdf', [\App\Http\Controllers\OutletTransferController::class, 'printPdf'])->name('outlet-transfer.print-pdf');
    Route::get('/outlet-transfer/{id}', [\App\Http\Controllers\OutletTransferController::class, 'show'])->name('outlet-transfer.show');
    Route::delete('/outlet-transfer/{id}', [\App\Http\Controllers\OutletTransferController::class, 'destroy'])->name('outlet-transfer.destroy');
    Route::get('/outlet-transfer/{id}/edit', [\App\Http\Controllers\OutletTransferController::class, 'edit'])->name('outlet-transfer.edit');
    Route::put('/outlet-transfer/{id}', [\App\Http\Controllers\OutletTransferController::class, 'update'])->name('outlet-transfer.update');
    Route::post('/outlet-transfer/{id}/submit', [\App\Http\Controllers\OutletTransferController::class, 'submit'])->name('outlet-transfer.submit');
    Route::post('/outlet-transfer/{id}/approve', [\App\Http\Controllers\OutletTransferController::class, 'approve'])->name('outlet-transfer.approve');
    Route::get('/api/outlet-transfer/pending-approvals', [\App\Http\Controllers\OutletTransferController::class, 'getPendingApprovals'])->name('outlet-transfer.pending-approvals');
    Route::get('/api/outlet-transfer/approvers', [\App\Http\Controllers\OutletTransferController::class, 'getApprovers'])->name('outlet-transfer.approvers');
    Route::post('/api/outlet-transfer/validate-serial', [\App\Http\Controllers\OutletTransferController::class, 'validateSerialForTransfer'])->name('outlet-transfer.validate-serial');
    
    // Internal Warehouse Transfer Routes
    Route::get('/internal-warehouse-transfer', [\App\Http\Controllers\InternalWarehouseTransferController::class, 'index'])->name('internal-warehouse-transfer.index');
    Route::get('/internal-warehouse-transfer/create', [\App\Http\Controllers\InternalWarehouseTransferController::class, 'create'])->name('internal-warehouse-transfer.create');
    Route::post('/internal-warehouse-transfer', [\App\Http\Controllers\InternalWarehouseTransferController::class, 'store'])->name('internal-warehouse-transfer.store');
    Route::post('/internal-warehouse-transfer/validate-serial', [\App\Http\Controllers\InternalWarehouseTransferController::class, 'validateSerialForIWT'])->name('internal-warehouse-transfer.validate-serial');
    Route::get('/internal-warehouse-transfer/{id}', [\App\Http\Controllers\InternalWarehouseTransferController::class, 'show'])->name('internal-warehouse-transfer.show');
    Route::delete('/internal-warehouse-transfer/{id}', [\App\Http\Controllers\InternalWarehouseTransferController::class, 'destroy'])->name('internal-warehouse-transfer.destroy');
    Route::get('/internal-warehouse-transfer/{id}/edit', [\App\Http\Controllers\InternalWarehouseTransferController::class, 'edit'])->name('internal-warehouse-transfer.edit');
    Route::put('/internal-warehouse-transfer/{id}', [\App\Http\Controllers\InternalWarehouseTransferController::class, 'update'])->name('internal-warehouse-transfer.update');
});

Route::resource('item-schedules', App\Http\Controllers\ItemScheduleController::class);

// FO Schedule routes
Route::resource('fo-schedules', App\Http\Controllers\FOScheduleController::class);

Route::get('/floor-order', [\App\Http\Controllers\FoodFloorOrderController::class, 'index'])->name('floor-order.index');

Route::get('/floor-order/create', function () {
    $fo_mode = Request::get('fo_mode');
    $input_mode = Request::get('input_mode');
    $user = Auth::user()->load('outlet');
    return Inertia::render('FloorOrder/Form', [
        'fo_mode' => $fo_mode,
        'input_mode' => $input_mode,
        'user' => $user,
    ]);
})->name('floor-order.create');

Route::get('/floor-order/edit/{id}', [FoodFloorOrderController::class, 'edit'])->name('floor-order.edit');
Route::get('/floor-order/{id}', [\App\Http\Controllers\FoodFloorOrderController::class, 'show'])->name('floor-order.show');
Route::get('/floor-order/{id}/export-pdf', [\App\Http\Controllers\FoodFloorOrderController::class, 'exportPdf'])->name('floor-order.export-pdf');
Route::post('/floor-order', [FoodFloorOrderController::class, 'store'])->name('floor-order.store');
Route::put('/floor-order/{id}', [FoodFloorOrderController::class, 'update'])->name('floor-order.update');
Route::delete('/floor-order/{id}', [FoodFloorOrderController::class, 'destroy'])->name('floor-order.destroy');
Route::post('/floor-order/{id}/submit', [FoodFloorOrderController::class, 'submit'])->name('floor-order.submit');
Route::post('/floor-order/{id}/approve', [FoodFloorOrderController::class, 'approve'])->name('floor-order.approve');
Route::get('/api/floor-order/approvers', [FoodFloorOrderController::class, 'getApprovers']);
Route::get('/api/ro-khusus/pending-approvals', [FoodFloorOrderController::class, 'getPendingROKhususApprovals']);
Route::get('/api/ro-khusus/{id}', [FoodFloorOrderController::class, 'getROKhususDetail']);
Route::post('/api/floor-order/check-exists', [\App\Http\Controllers\FoodFloorOrderController::class, 'checkExists']);
Route::get('/api/floor-order/supplier-available', [\App\Http\Controllers\FoodFloorOrderController::class, 'supplierAvailable']);
Route::get('/api/floor-order/forecast-budget', [\App\Http\Controllers\FoodFloorOrderController::class, 'forecastBudgetVsInput']);

Route::resource('packing-list', App\Http\Controllers\PackingListController::class);

// API route untuk mobile app (approval.app.auth agar auth()->id() terisi → created_by tersimpan)
Route::get('/api/packing-list', [\App\Http\Controllers\PackingListController::class, 'apiIndex']);
Route::post('/api/packing-list', [\App\Http\Controllers\PackingListController::class, 'store'])->middleware('approval.app.auth');
Route::get('/api/packing-list/create', [\App\Http\Controllers\PackingListController::class, 'apiCreate']);

Route::get('/api/packing-list/available-items', [\App\Http\Controllers\PackingListController::class, 'availableItems']);
Route::post('/api/packing-list/item-stocks', [\App\Http\Controllers\PackingListController::class, 'itemStocks']);
Route::get('/api/packing-list/summary', [\App\Http\Controllers\PackingListController::class, 'summary']);
Route::get('/api/packing-list/export-summary', [\App\Http\Controllers\PackingListController::class, 'exportSummary']);
Route::get('/api/packing-list/matrix', [\App\Http\Controllers\PackingListController::class, 'matrix']);
Route::get('/api/packing-list/export-matrix', [\App\Http\Controllers\PackingListController::class, 'exportMatrix']);
Route::get('/api/packing-list/warehouse-divisions', [\App\Http\Controllers\PackingListController::class, 'getWarehouseDivisions']);
Route::get('/api/packing-list/test-matrix-data', [\App\Http\Controllers\PackingListController::class, 'testMatrixData']);
Route::get('/api/packing-list/unpicked-floor-orders', [\App\Http\Controllers\PackingListController::class, 'unpickedFloorOrders']);
Route::get('/api/packing-list/export-unpicked-floor-orders', [\App\Http\Controllers\PackingListController::class, 'exportUnpickedFloorOrders']);
Route::get('/api/packing-list/{id}', [\App\Http\Controllers\PackingListController::class, 'apiShow']);
Route::delete('/api/packing-list/{id}', [\App\Http\Controllers\PackingListController::class, 'destroy'])->middleware('approval.app.auth');

// Food Stock Balance Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/food-stock-balances', [FoodStockBalanceController::class, 'index'])->name('food-stock-balances.index');
    Route::post('/food-stock-balances', [FoodStockBalanceController::class, 'store'])->name('food-stock-balances.store');
    Route::put('/food-stock-balances/{stockBalance}', [FoodStockBalanceController::class, 'update'])->name('food-stock-balances.update');
    Route::delete('/food-stock-balances/{stockBalance}', [FoodStockBalanceController::class, 'destroy'])->name('food-stock-balances.destroy');
    Route::get('/food-stock-balances/download-template', [FoodStockBalanceController::class, 'downloadTemplate'])->name('food-stock-balances.download-template');
    Route::post('/food-stock-balances/preview-import', [FoodStockBalanceController::class, 'previewImport'])->name('food-stock-balances.preview-import');
    Route::post('/food-stock-balances/import', [FoodStockBalanceController::class, 'import'])->name('food-stock-balances.import');
});

Route::resource('repack', RepackController::class);

// Repack specific routes
Route::middleware(['auth'])->group(function () {
    // API routes untuk repack
    Route::get('/api/repack/available-items', [RepackController::class, 'availableItems'])->name('repack.available-items');
    Route::get('/api/repack/item-stocks', [RepackController::class, 'itemStocks'])->name('repack.item-stocks');
    Route::post('/api/repack/generate-number', [RepackController::class, 'generateRepackNumber'])->name('repack.generate-number');
    Route::get('/api/repack/{id}/serial-summary', [RepackController::class, 'serialSummary'])->name('repack.serial-summary');
    Route::get('/api/repack/{id}/serials', [RepackController::class, 'serialList'])->name('repack.serial-list');
    Route::delete('/api/repack/{id}/serials', [RepackController::class, 'rollbackSerials'])->name('repack.rollback-serials');
    
    // Approval routes
    Route::post('/repack/{id}/approve', [RepackController::class, 'approve'])->name('repack.approve');
    Route::post('/repack/{id}/reject', [RepackController::class, 'reject'])->name('repack.reject');
    
    // Process routes
    Route::post('/repack/{id}/process', [RepackController::class, 'process'])->name('repack.process');
    Route::post('/repack/{id}/complete', [RepackController::class, 'complete'])->name('repack.complete');
    
    // Report routes
    Route::get('/repack/report', [RepackController::class, 'report'])->name('repack.report');
    Route::get('/repack/export/excel', [RepackController::class, 'exportExcel'])->name('repack.export.excel');
    Route::get('/repack/export/pdf', [RepackController::class, 'exportPdf'])->name('repack.export.pdf');
    Route::get('/repack/{repack}/print-barcodes', [RepackController::class, 'printBarcodes'])->name('repack.print-barcodes');
});

// Butcher Process Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/butcher-processes', [ButcherProcessController::class, 'index'])->name('butcher-processes.index');
    Route::get('/butcher-processes/create', [ButcherProcessController::class, 'create'])->name('butcher-processes.create');
    Route::post('/butcher-processes', [ButcherProcessController::class, 'store'])->name('butcher-processes.store');
    Route::get('/butcher-processes/report', [ButcherReportController::class, 'index'])->name('butcher-processes.report');
    Route::get('/butcher-processes/analysis-report', [\App\Http\Controllers\ButcherAnalysisReportController::class, 'index'])->name('butcher-processes.analysis-report');
    Route::get('/butcher-processes/stock-cost-report', [\App\Http\Controllers\StockCostReportController::class, 'index'])->name('butcher-processes.stock-cost-report');
    Route::get('/butcher-processes/{id}', [ButcherProcessController::class, 'show'])->name('butcher-processes.show');
    Route::delete('/butcher-processes/{id}', [\App\Http\Controllers\ButcherProcessController::class, 'destroy'])->name('butcher-processes.destroy');
    Route::get('/api/butcher-processes/{id}/serial-summary', [\App\Http\Controllers\ButcherProcessController::class, 'serialSummary'])->name('butcher-processes.serial-summary');
    Route::post('/api/butcher-process-items/{id}/generate-serials', [\App\Http\Controllers\ButcherProcessController::class, 'generateSerials'])->name('butcher-processes.generate-serials');
    Route::get('/api/butcher-process-items/{id}/serials', [\App\Http\Controllers\ButcherProcessController::class, 'serialList'])->name('butcher-processes.serial-list');
    Route::delete('/api/butcher-process-items/{id}/serials', [\App\Http\Controllers\ButcherProcessController::class, 'rollbackSerials'])->name('butcher-processes.rollback-serials');
    Route::get('/api/butcher-serial/units', [\App\Http\Controllers\ButcherProcessController::class, 'getSerialUnits'])->name('butcher-serial.units');
});

// MK Production & Outlet WIP Production
Route::middleware(['auth'])->group(function () {
    // MK Production
    Route::get('/mk-production', [\App\Http\Controllers\MKProductionController::class, 'index'])->name('mk-production.index');
    Route::post('/mk-production/bom', [\App\Http\Controllers\MKProductionController::class, 'getBomAndStock'])->name('mk-production.bom');
    Route::post('/mk-production', [\App\Http\Controllers\MKProductionController::class, 'store'])->name('mk-production.store');
    Route::get('/mk-production/create', [\App\Http\Controllers\MKProductionController::class, 'create'])->name('mk-production.create');
    Route::get('/mk-production/report', [\App\Http\Controllers\MKProductionController::class, 'report'])->name('mk-production.report');
    Route::get('/mk-production/{id}', [\App\Http\Controllers\MKProductionController::class, 'show'])->name('mk-production.show');
    Route::delete('/mk-production/{id}', [\App\Http\Controllers\MKProductionController::class, 'destroy'])->name('mk-production.destroy');
    Route::post('/api/mk-production/{id}/generate-serials', [\App\Http\Controllers\MKProductionController::class, 'generateSerials'])->name('mk-production.generate-serials');
    Route::get('/api/mk-production/{id}/serials', [\App\Http\Controllers\MKProductionController::class, 'serialList'])->name('mk-production.serial-list');
    Route::get('/api/mk-production/{id}/serial-summary', [\App\Http\Controllers\MKProductionController::class, 'serialSummary'])->name('mk-production.serial-summary');
    Route::delete('/api/mk-production/{id}/serials', [\App\Http\Controllers\MKProductionController::class, 'rollbackSerials'])->name('mk-production.rollback-serials');
    Route::get('/api/mk-serial/units', [\App\Http\Controllers\MKProductionController::class, 'getSerialUnits'])->name('mk-serial.units');
    Route::get('/mk-production/test/bom-data', [\App\Http\Controllers\MKProductionController::class, 'testBomData'])->name('mk-production.test-bom-data');
    
    // Outlet WIP Production
    Route::get('/outlet-wip', [\App\Http\Controllers\OutletWIPController::class, 'index'])->name('outlet-wip.index');
    Route::post('/outlet-wip/bom', [\App\Http\Controllers\OutletWIPController::class, 'getBomAndStock'])->name('outlet-wip.bom');
    Route::post('/outlet-wip', [\App\Http\Controllers\OutletWIPController::class, 'store'])->name('outlet-wip.store');
    Route::post('/outlet-wip/store-and-submit', [\App\Http\Controllers\OutletWIPController::class, 'storeAndSubmit'])->name('outlet-wip.store-and-submit');
    Route::post('/outlet-wip/{id}/submit', [\App\Http\Controllers\OutletWIPController::class, 'submit'])->name('outlet-wip.submit');
    Route::get('/outlet-wip/create', [\App\Http\Controllers\OutletWIPController::class, 'create'])->name('outlet-wip.create');
    Route::get('/outlet-wip/{id}/edit', [\App\Http\Controllers\OutletWIPController::class, 'edit'])->name('outlet-wip.edit');
    Route::get('/outlet-wip/report', [\App\Http\Controllers\OutletWIPController::class, 'report'])->name('outlet-wip.report');
    Route::get('/outlet-wip/{id}', [\App\Http\Controllers\OutletWIPController::class, 'show'])->name('outlet-wip.show');
    Route::delete('/outlet-wip/{id}', [\App\Http\Controllers\OutletWIPController::class, 'destroy'])->name('outlet-wip.destroy');
});

// Scrapper Google Review

Route::get('/google-review', [GoogleReviewController::class, 'index'])->name('google-review.index');
Route::post('/google-review/fetch', [GoogleReviewController::class, 'scrapeReviews'])->name('google-review.fetch');
Route::get('/scraped-reviews', [GoogleReviewController::class, 'getScrapedReviews']);

Route::get('/internal-use-waste', [InternalUseWasteController::class, 'index'])->name('internal-use-waste.index');
Route::get('/internal-use-waste/report', [App\Http\Controllers\InternalUseWasteController::class, 'report'])->name('internal-use-waste.report');
Route::get('/internal-use-waste/report-waste-spoil', [App\Http\Controllers\InternalUseWasteController::class, 'reportWasteSpoil'])->name('internal-use-waste.report-waste-spoil');
Route::get('/internal-use-waste/create', [InternalUseWasteController::class, 'create'])->name('internal-use-waste.create');
Route::post('/internal-use-waste/validate-serial', [InternalUseWasteController::class, 'validateSerialForIUW'])->name('internal-use-waste.validate-serial');
Route::post('/internal-use-waste', [InternalUseWasteController::class, 'store'])->name('internal-use-waste.store');
Route::get('/internal-use-waste/{id}/edit', [InternalUseWasteController::class, 'edit'])->name('internal-use-waste.edit');
Route::put('/internal-use-waste/{id}', [InternalUseWasteController::class, 'update'])->name('internal-use-waste.update');

Route::get('/internal-use-waste/{id}', [InternalUseWasteController::class, 'show'])->name('internal-use-waste.show');
Route::delete('/internal-use-waste/{id}', [InternalUseWasteController::class, 'destroy'])->name('internal-use-waste.destroy');
Route::get('/internal-use-waste/item/{id}/units', [App\Http\Controllers\InternalUseWasteController::class, 'getItemUnits'])->name('internal-use-waste.item-units');


Route::get('/delivery-order', [DeliveryOrderController::class, 'index'])->name('delivery-order.index');
Route::get('/delivery-order/export', [DeliveryOrderController::class, 'export'])->name('delivery-order.export');
Route::get('/delivery-order/export-summary', [DeliveryOrderController::class, 'exportSummary'])->name('delivery-order.export-summary');
Route::get('/delivery-order/export-detail', [DeliveryOrderController::class, 'exportDetail'])->name('delivery-order.export-detail');
Route::get('/delivery-order/create', [DeliveryOrderController::class, 'create'])->name('delivery-order.create');
Route::post('/delivery-order', [DeliveryOrderController::class, 'store'])->name('delivery-order.store');
Route::get('/delivery-order/{id}', [DeliveryOrderController::class, 'show'])->name('delivery-order.show');
Route::delete('/delivery-order/{id}', [DeliveryOrderController::class, 'destroy'])->name('delivery-order.destroy');

// API untuk fetch item packing list
Route::get('/api/packing-list/{id}/items', [DeliveryOrderController::class, 'getPackingListItems']);
Route::get('/api/ro-supplier-gr/{id}/items', [DeliveryOrderController::class, 'getROSupplierGRItems']);
Route::post('/api/delivery-order/validate-serial', [DeliveryOrderController::class, 'validateSerial']);
Route::post('/api/delivery-order/resolve-scan', [DeliveryOrderController::class, 'resolveScan']);

Route::middleware(['auth'])->group(function () {
    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
});

// Role Management
Route::middleware(['auth'])->group(function () {
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
});

Route::get('/user-roles', [\App\Http\Controllers\UserRoleController::class, 'index']);
Route::put('/user-roles/{id}', [\App\Http\Controllers\UserRoleController::class, 'update']);
Route::post('/user-roles/bulk-assign', [\App\Http\Controllers\UserRoleController::class, 'bulkAssign']);

Route::resource('food-inventory-adjustment', \App\Http\Controllers\FoodInventoryAdjustmentController::class);
Route::post('/food-inventory-adjustment/{id}/approve', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'approve'])->name('food-inventory-adjustment.approve');
Route::post('/food-inventory-adjustment/{id}/reject', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'reject'])->name('food-inventory-adjustment.reject');
Route::get('/api/food-inventory-adjustment/{id}/serial-summary', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'adjustmentSerialSummary'])->name('food-inventory-adjustment.serial-summary');
Route::get('/api/food-inventory-adjustment-items/{id}/serial-units', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'serialUnits'])->name('food-inventory-adjustment-item.serial-units');
Route::post('/api/food-inventory-adjustment-items/{id}/generate-serials', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'generateSerials'])->name('food-inventory-adjustment-item.generate-serials');
Route::get('/api/food-inventory-adjustment-items/{id}/serials', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'serialList'])->name('food-inventory-adjustment-item.serial-list');
Route::delete('/api/food-inventory-adjustment-items/{id}/serials', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'rollbackSerials'])->name('food-inventory-adjustment-item.rollback-serials');

Route::get('/serial-tracking', [\App\Http\Controllers\SerialTrackingController::class, 'index'])->name('serial-tracking.index');
Route::get('/api/serial-tracking/documents', [\App\Http\Controllers\SerialTrackingController::class, 'searchDocuments'])->name('serial-tracking.documents');
Route::get('/api/serial-tracking/document-serials', [\App\Http\Controllers\SerialTrackingController::class, 'documentSerials'])->name('serial-tracking.document-serials');
Route::get('/api/serial-tracking/lookup', [\App\Http\Controllers\SerialTrackingController::class, 'lookupSerial'])->name('serial-tracking.lookup');
Route::get('/api/serial-tracking/pending-outlet-receive', [\App\Http\Controllers\SerialTrackingController::class, 'pendingOutletReceive'])->name('serial-tracking.pending-outlet-receive');
Route::get('/api/serial-tracking/gr-reject-logs', [\App\Http\Controllers\SerialTrackingController::class, 'grRejectLogs'])->name('serial-tracking.gr-reject-logs');

// Dynamic Inspection Routes
Route::resource('dynamic-inspections', \App\Http\Controllers\DynamicInspectionController::class);
Route::post('dynamic-inspections/store-subject', [\App\Http\Controllers\DynamicInspectionController::class, 'storeSubject'])->name('dynamic-inspections.store-subject');
Route::post('dynamic-inspections/{dynamicInspection}/update-subject', [\App\Http\Controllers\DynamicInspectionController::class, 'updateSubject'])->name('dynamic-inspections.update-subject');
Route::post('dynamic-inspections/{dynamicInspection}/complete', [\App\Http\Controllers\DynamicInspectionController::class, 'complete'])->name('dynamic-inspections.complete');

Route::post('/outlet-food-good-receives/scan', [\App\Http\Controllers\OutletFoodGoodReceiveController::class, 'storeScan'])->name('outlet-food-good-receives.scan');
Route::get('/outlet-food-good-receives/available-dos', [\App\Http\Controllers\OutletFoodGoodReceiveController::class, 'availableDOs']);
Route::resource('outlet-food-good-receives', \App\Http\Controllers\OutletFoodGoodReceiveController::class);
Route::get('/outlet-food-good-receives/scan-do', [\App\Http\Controllers\OutletFoodGoodReceiveController::class, 'scanDO'])->name('outlet-food-good-receives.scan-do');
Route::get('/api/delivery-orders/validate', [\App\Http\Controllers\OutletFoodGoodReceiveController::class, 'validateDO']);
Route::get('/outlet-food-good-receives/create-from-do/{delivery_order_id}', [\App\Http\Controllers\OutletFoodGoodReceiveController::class, 'createFromDO'])->name('outlet-food-good-receives.create-from-do');
Route::get('/outlet-food-good-receives/do-detail/{do_id}', [OutletFoodGoodReceiveController::class, 'doDetail']);
Route::post('/outlet-food-good-receives/resolve-barcode', [OutletFoodGoodReceiveController::class, 'resolveBarcode']);
Route::post('/outlet-food-good-receives/{outlet_food_good_receive}/submit', [OutletFoodGoodReceiveController::class, 'submit']);
Route::post('/outlet-food-good-receives/{outlet_food_good_receive}/process-stock', [OutletFoodGoodReceiveController::class, 'processStock']);

// Outlet Serial Receive (CRUD flow)
Route::get('/outlet-serial-receive', [\App\Http\Controllers\OutletSerialReceiveController::class, 'index'])->name('outlet-serial-receive.index');
Route::get('/outlet-serial-receive/create', [\App\Http\Controllers\OutletSerialReceiveController::class, 'create'])->name('outlet-serial-receive.create');
Route::post('/outlet-serial-receive', [\App\Http\Controllers\OutletSerialReceiveController::class, 'store'])->name('outlet-serial-receive.store');
Route::get('/outlet-serial-receive/{id}', [\App\Http\Controllers\OutletSerialReceiveController::class, 'show'])->name('outlet-serial-receive.show');
Route::delete('/outlet-serial-receive/{id}', [\App\Http\Controllers\OutletSerialReceiveController::class, 'destroy'])->name('outlet-serial-receive.destroy');
Route::post('/api/outlet-serial-receive/validate-serial', [\App\Http\Controllers\OutletSerialReceiveController::class, 'validateSerial'])->name('outlet-serial-receive.validate-serial');
Route::post('/api/outlet-serial-receive/log-reject', [\App\Http\Controllers\OutletSerialReceiveController::class, 'logRejectAttempt'])->name('outlet-serial-receive.log-reject');

// Kontrol Suhu Chiller & Freezer
Route::middleware(['auth'])->group(function () {
    Route::get('/chiller-temperature', [\App\Http\Controllers\ChillerTemperatureController::class, 'index'])->name('chiller-temperature.index');
    Route::get('/chiller-temperature/export-excel', [\App\Http\Controllers\ChillerTemperatureController::class, 'exportExcel'])->name('chiller-temperature.export-excel');
    Route::get('/chiller-temperature/export-pdf', [\App\Http\Controllers\ChillerTemperatureController::class, 'exportPdf'])->name('chiller-temperature.export-pdf');
    Route::get('/chiller-temperature/ticket-options', [\App\Http\Controllers\ChillerTemperatureController::class, 'ticketOptions'])->name('chiller-temperature.ticket-options');
    Route::post('/chiller-temperature/create-ticket', [\App\Http\Controllers\ChillerTemperatureController::class, 'createTicket'])->name('chiller-temperature.create-ticket');
    Route::get('/chiller-temperature/create', [\App\Http\Controllers\ChillerTemperatureController::class, 'create'])->name('chiller-temperature.create');
    Route::post('/chiller-temperature', [\App\Http\Controllers\ChillerTemperatureController::class, 'store'])->name('chiller-temperature.store');
    Route::get('/chiller-temperature/lookup-serial', [\App\Http\Controllers\ChillerTemperatureController::class, 'lookupSerial'])->name('chiller-temperature.lookup-serial');
    Route::get('/chiller-temperature/{id}/edit', [\App\Http\Controllers\ChillerTemperatureController::class, 'edit'])->name('chiller-temperature.edit');
    Route::put('/chiller-temperature/{id}', [\App\Http\Controllers\ChillerTemperatureController::class, 'update'])->name('chiller-temperature.update');
    Route::delete('/chiller-temperature/{id}', [\App\Http\Controllers\ChillerTemperatureController::class, 'destroy'])->name('chiller-temperature.destroy');
});

// Cleaning IPAL
Route::middleware(['auth'])->group(function () {
    Route::get('/cleaning-ipal', [\App\Http\Controllers\CleaningIpalController::class, 'index'])->name('cleaning-ipal.index');
    Route::get('/cleaning-ipal/create', [\App\Http\Controllers\CleaningIpalController::class, 'create'])->name('cleaning-ipal.create');
    Route::post('/cleaning-ipal', [\App\Http\Controllers\CleaningIpalController::class, 'store'])->name('cleaning-ipal.store');
    Route::get('/cleaning-ipal/lookup-outlet', [\App\Http\Controllers\CleaningIpalController::class, 'lookupOutlet'])->name('cleaning-ipal.lookup-outlet');
    Route::get('/cleaning-ipal/{id}/edit', [\App\Http\Controllers\CleaningIpalController::class, 'edit'])->name('cleaning-ipal.edit');
    Route::put('/cleaning-ipal/{id}', [\App\Http\Controllers\CleaningIpalController::class, 'update'])->name('cleaning-ipal.update');
    Route::post('/cleaning-ipal/{id}', [\App\Http\Controllers\CleaningIpalController::class, 'update']); // multipart method spoof fallback
    Route::delete('/cleaning-ipal/{id}', [\App\Http\Controllers\CleaningIpalController::class, 'destroy'])->name('cleaning-ipal.destroy');
});

Route::prefix('ops-kitchen')->group(function () {
    Route::get('/action-plan-guest-review', [ActionPlanGuestReviewController::class, 'index'])->name('ops-kitchen.action-plan-guest-review.index');
    Route::get('/action-plan-guest-review/create', [ActionPlanGuestReviewController::class, 'create'])->name('ops-kitchen.action-plan-guest-review.create');
    Route::post('/action-plan-guest-review', [ActionPlanGuestReviewController::class, 'store'])->name('ops-kitchen.action-plan-guest-review.store');
    Route::get('/action-plan-guest-review/{id}', [ActionPlanGuestReviewController::class, 'show'])->name('ops-kitchen.action-plan-guest-review.show');
    Route::get('/action-plan-guest-review/{id}/edit', [ActionPlanGuestReviewController::class, 'edit'])->name('ops-kitchen.action-plan-guest-review.edit');
    Route::put('/action-plan-guest-review/{id}', [ActionPlanGuestReviewController::class, 'update'])->name('ops-kitchen.action-plan-guest-review.update');
    Route::delete('/action-plan-guest-review/{id}', [ActionPlanGuestReviewController::class, 'destroy'])->name('ops-kitchen.action-plan-guest-review.destroy');
});

Route::get('/inventory/po-price-change-report', [CostControlController::class, 'poPriceChangeReport'])->name('po_price_change_report.index');

// Warehouse Sales Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/warehouse-sales', [WarehouseSaleController::class, 'index'])->name('warehouse-sales.index');
    Route::get('/warehouse-sales/create', [WarehouseSaleController::class, 'create'])->name('warehouse-sales.create');
    Route::post('/warehouse-sales/validate-serial', [WarehouseSaleController::class, 'validateSerialForWHS'])->name('warehouse-sales.validate-serial');
    Route::post('/warehouse-sales', [WarehouseSaleController::class, 'store'])->name('warehouse-sales.store');
    Route::get('/warehouse-sales/{warehouseSale}', [WarehouseSaleController::class, 'show'])->name('warehouse-sales.show');
    Route::delete('/warehouse-sales/{warehouseSale}', [WarehouseSaleController::class, 'destroy'])->name('warehouse-sales.destroy');
    Route::get('/api/warehouse-sales/item-price', [WarehouseSaleController::class, 'getItemPrice']);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/butcher-summary-report', [\App\Http\Controllers\ButcherReportController::class, 'summaryReport'])->name('butcher-summary-report.index');
});

// Outlet Food Inventory Adjustment Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/outlet-food-inventory-adjustment', [OutletFoodInventoryAdjustmentController::class, 'index'])->name('outlet-food-inventory-adjustment.index');
    Route::get('/outlet-food-inventory-adjustment/create', [OutletFoodInventoryAdjustmentController::class, 'create'])->name('outlet-food-inventory-adjustment.create');
    Route::post('/outlet-food-inventory-adjustment', [OutletFoodInventoryAdjustmentController::class, 'store'])->name('outlet-food-inventory-adjustment.store');
    Route::post('/api/outlet-food-inventory-adjustment/validate-items', [OutletFoodInventoryAdjustmentController::class, 'validateAdjustmentItems'])->name('outlet-food-inventory-adjustment.validate-items');
    Route::get('/outlet-food-inventory-adjustment/export-detail', [OutletFoodInventoryAdjustmentController::class, 'exportDetail'])->name('outlet-food-inventory-adjustment.export-detail');
    Route::get('/outlet-food-inventory-adjustment/report-universal', [OutletFoodInventoryAdjustmentController::class, 'reportUniversal'])->name('outlet-food-inventory-adjustment.report-universal');
    Route::get('/outlet-food-inventory-adjustment/report-universal/export', [OutletFoodInventoryAdjustmentController::class, 'exportReportUniversal'])->name('outlet-food-inventory-adjustment.report-universal.export');
    Route::get('/api/outlet-food-inventory-adjustment/{id}/report-details', [OutletFoodInventoryAdjustmentController::class, 'getAdjustmentDetailsForReport'])->name('outlet-food-inventory-adjustment.report-details');
    // Routes dengan path spesifik harus didefinisikan sebelum route dengan parameter {id}
    Route::get('/outlet-food-inventory-adjustment/approvers', [OutletFoodInventoryAdjustmentController::class, 'getApprovers'])->name('outlet-food-inventory-adjustment.approvers')->middleware('auth');
    Route::get('/api/outlet-food-inventory-adjustment/warehouse-outlets', [OutletFoodInventoryAdjustmentController::class, 'getWarehouseOutlets'])->name('outlet-food-inventory-adjustment.warehouse-outlets');
    Route::get('/api/outlet-food-inventory-adjustment/pending-approvals', [OutletFoodInventoryAdjustmentController::class, 'getPendingApprovals'])->name('outlet-food-inventory-adjustment.pending-approvals')->middleware('auth');
    Route::get('/api/outlet-food-inventory-adjustment/{id}/approval-details', [OutletFoodInventoryAdjustmentController::class, 'getApprovalDetails'])->name('outlet-food-inventory-adjustment.approval-details')->middleware('auth');
    // Route dengan parameter {id} harus didefinisikan setelah route spesifik
    Route::get('/outlet-food-inventory-adjustment/{id}', [OutletFoodInventoryAdjustmentController::class, 'show'])->name('outlet-food-inventory-adjustment.show');
    Route::post('/outlet-food-inventory-adjustment/{id}/approve', [OutletFoodInventoryAdjustmentController::class, 'approve'])->name('outlet-food-inventory-adjustment.approve');
    Route::post('/outlet-food-inventory-adjustment/{id}/reject', [OutletFoodInventoryAdjustmentController::class, 'reject'])->name('outlet-food-inventory-adjustment.reject');
    Route::delete('/outlet-food-inventory-adjustment/{id}', [OutletFoodInventoryAdjustmentController::class, 'destroy'])->name('outlet-food-inventory-adjustment.destroy');
    
    // Warehouse Stock Adjustment approval routes (for web)
    Route::get('/api/food-inventory-adjustment/pending-approvals', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'getPendingApprovals'])->name('food-inventory-adjustment.pending-approvals')->middleware('auth');
    Route::get('/api/food-inventory-adjustment/{id}/approval-details', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'getApprovalDetails'])->name('food-inventory-adjustment.approval-details')->middleware('auth');
    Route::post('/api/food-inventory-adjustment/{id}/approve', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'approve'])->name('food-inventory-adjustment.approve')->middleware('auth');
    Route::post('/api/food-inventory-adjustment/{id}/reject', [\App\Http\Controllers\FoodInventoryAdjustmentController::class, 'reject'])->name('food-inventory-adjustment.reject')->middleware('auth');
});

// Laporan Stok Akhir Outlet
Route::get('/outlet-inventory/stock-position', [\App\Http\Controllers\OutletInventoryReportController::class, 'stockPosition'])->name('outlet-inventory.stock-position');
Route::get('/outlet-inventory/stock-position/export', [\App\Http\Controllers\OutletInventoryReportController::class, 'exportStockPosition'])->name('outlet-inventory.stock-position.export');

// Saldo Awal Stok Outlet
Route::get('/outlet-stock-balances', [\App\Http\Controllers\OutletStockBalanceController::class, 'index'])->name('outlet-stock-balances.index');
Route::post('/outlet-stock-balances', [\App\Http\Controllers\OutletStockBalanceController::class, 'store'])->name('outlet-stock-balances.store');
Route::put('/outlet-stock-balances/{id}', [\App\Http\Controllers\OutletStockBalanceController::class, 'update'])->name('outlet-stock-balances.update');
Route::delete('/outlet-stock-balances/{id}', [\App\Http\Controllers\OutletStockBalanceController::class, 'destroy'])->name('outlet-stock-balances.destroy');
Route::post('/outlet-stock-balances/import', [\App\Http\Controllers\OutletStockBalanceController::class, 'import'])->name('outlet-stock-balances.import');
Route::post('/outlet-stock-balances/preview-import', [\App\Http\Controllers\OutletStockBalanceController::class, 'previewImport'])->name('outlet-stock-balances.preview-import');
Route::get('/outlet-stock-balances/download-template', [\App\Http\Controllers\OutletStockBalanceController::class, 'downloadTemplate'])->name('outlet-stock-balances.download-template');

Route::get('/outlet-inventory/stock-card', [\App\Http\Controllers\OutletInventoryReportController::class, 'stockCard'])->name('outlet-inventory.stock-card');
Route::get('/outlet-inventory/stock-card/detail', [\App\Http\Controllers\OutletInventoryReportController::class, 'getStockCardDetail'])->name('outlet-inventory.stock-card.detail');
Route::get('/outlet-inventory/inventory-value-report', [\App\Http\Controllers\OutletInventoryReportController::class, 'inventoryValueReport'])->name('outlet-inventory.inventory-value-report');

// Stock Opname Routes (Outlet)
Route::get('/stock-opnames', [\App\Http\Controllers\StockOpnameController::class, 'index'])->name('stock-opnames.index');
Route::get('/stock-opnames/create', [\App\Http\Controllers\StockOpnameController::class, 'create'])->name('stock-opnames.create');
Route::get('/stock-opnames/download-template', [\App\Http\Controllers\StockOpnameController::class, 'downloadTemplate'])->name('stock-opnames.download-template');
Route::post('/stock-opnames/preview-import', [\App\Http\Controllers\StockOpnameController::class, 'previewImport'])->name('stock-opnames.preview-import');
Route::post('/stock-opnames/import', [\App\Http\Controllers\StockOpnameController::class, 'import'])->name('stock-opnames.import');
Route::post('/stock-opnames', [\App\Http\Controllers\StockOpnameController::class, 'store'])->name('stock-opnames.store');
Route::get('/stock-opnames/{id}', [\App\Http\Controllers\StockOpnameController::class, 'show'])->name('stock-opnames.show');
Route::get('/stock-opnames/{id}/export-excel', [\App\Http\Controllers\StockOpnameController::class, 'exportToExcel'])->name('stock-opnames.export-excel');
Route::get('/stock-opnames/{id}/edit', [\App\Http\Controllers\StockOpnameController::class, 'edit'])->name('stock-opnames.edit');
Route::put('/stock-opnames/{id}', [\App\Http\Controllers\StockOpnameController::class, 'update'])->name('stock-opnames.update');
Route::delete('/stock-opnames/{id}', [\App\Http\Controllers\StockOpnameController::class, 'destroy'])->name('stock-opnames.destroy');
Route::post('/stock-opnames/{id}/submit-approval', [\App\Http\Controllers\StockOpnameController::class, 'submitForApproval'])->name('stock-opnames.submit-approval');
Route::post('/stock-opnames/{id}/approve', [\App\Http\Controllers\StockOpnameController::class, 'approve'])->name('stock-opnames.approve');
Route::post('/stock-opnames/{id}/process', [\App\Http\Controllers\StockOpnameController::class, 'process'])->name('stock-opnames.process');
Route::post('/stock-opnames/{id}/void', [\App\Http\Controllers\StockOpnameController::class, 'voidCompleted'])->name('stock-opnames.void');
Route::get('/api/stock-opnames/get-items', [\App\Http\Controllers\StockOpnameController::class, 'getItems'])->name('stock-opnames.get-items');
Route::get('/api/stock-opnames/approvers', [\App\Http\Controllers\StockOpnameController::class, 'getApprovers'])->name('stock-opnames.approvers');
Route::get('/api/stock-opnames/pending-approvals', [\App\Http\Controllers\StockOpnameController::class, 'getPendingApprovals'])->name('stock-opnames.pending-approvals')->middleware('auth');

// Stock Opname Adjustment Report Routes
Route::get('/stock-opname-adjustment-report', [\App\Http\Controllers\StockOpnameAdjustmentReportController::class, 'index'])->name('stock-opname-adjustment-report.index');

// Outlet Stock Opname Report Routes (Only Approved)
Route::get('/outlet-stock-opname-report', [\App\Http\Controllers\OutletStockOpnameReportController::class, 'index'])->name('outlet-stock-opname-report.index');
    Route::get('/outlet-stock-opname-report/{id}', [\App\Http\Controllers\OutletStockOpnameReportController::class, 'show'])->name('outlet-stock-opname-report.show');
    Route::get('/outlet-stock-opname-report/{id}/export-excel', [\App\Http\Controllers\OutletStockOpnameReportController::class, 'exportExcel'])->name('outlet-stock-opname-report.export-excel');
    Route::get('/outlet-stock-opname-report/{id}/export-pdf', [\App\Http\Controllers\OutletStockOpnameReportController::class, 'exportPdf'])->name('outlet-stock-opname-report.export-pdf');

// Warehouse Stock Opname Routes
Route::get('/warehouse-stock-opnames', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'index'])->name('warehouse-stock-opnames.index');
Route::get('/warehouse-stock-opnames/create', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'create'])->name('warehouse-stock-opnames.create');
Route::post('/warehouse-stock-opnames', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'store'])->name('warehouse-stock-opnames.store');
Route::get('/warehouse-stock-opnames/{id}', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'show'])->name('warehouse-stock-opnames.show');
Route::get('/warehouse-stock-opnames/{id}/export-excel', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'exportExcel'])->name('warehouse-stock-opnames.export-excel');
Route::get('/warehouse-stock-opnames/{id}/export-pdf', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'exportPdf'])->name('warehouse-stock-opnames.export-pdf');
Route::get('/warehouse-stock-opnames/{id}/edit', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'edit'])->name('warehouse-stock-opnames.edit');
Route::put('/warehouse-stock-opnames/{id}', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'update'])->name('warehouse-stock-opnames.update');
Route::delete('/warehouse-stock-opnames/{id}', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'destroy'])->name('warehouse-stock-opnames.destroy');
Route::post('/warehouse-stock-opnames/{id}/submit-approval', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'submitForApproval'])->name('warehouse-stock-opnames.submit-approval');
Route::post('/warehouse-stock-opnames/{id}/approve', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'approve'])->name('warehouse-stock-opnames.approve');
Route::post('/warehouse-stock-opnames/{id}/process', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'process'])->name('warehouse-stock-opnames.process');
Route::get('/api/warehouse-stock-opnames/check-divisions', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'checkWarehouseDivisions'])->name('warehouse-stock-opnames.check-divisions');
Route::get('/api/warehouse-stock-opnames/get-items', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'getItems'])->name('warehouse-stock-opnames.get-items');
Route::get('/api/warehouse-stock-opnames/approvers', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'getApprovers'])->name('warehouse-stock-opnames.approvers');
Route::get('/api/warehouse-stock-opnames/pending-approvals', [\App\Http\Controllers\WarehouseStockOpnameController::class, 'getPendingApprovals'])->name('warehouse-stock-opnames.pending-approvals')->middleware('auth');
Route::get('/outlet-inventory/category-recap-report', [\App\Http\Controllers\OutletInventoryReportController::class, 'categoryRecapReport'])->name('outlet-inventory.category-recap-report');

Route::get('/outlet-internal-use-waste', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'index'])->name('outlet-internal-use-waste.index');
Route::get('/outlet-internal-use-waste/create', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'create'])->name('outlet-internal-use-waste.create');
Route::get('/outlet-internal-use-waste/{id}/edit', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'edit'])->name('outlet-internal-use-waste.edit');
Route::post('/outlet-internal-use-waste', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'store'])->name('outlet-internal-use-waste.store');
Route::post('/outlet-internal-use-waste/store-and-submit', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'storeAndSubmit'])->name('outlet-internal-use-waste.store-and-submit');
Route::post('/outlet-internal-use-waste/{id}/submit', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'submit'])->name('outlet-internal-use-waste.submit');
Route::get('/outlet-internal-use-waste/report', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'report'])->name('outlet-internal-use-waste.report');
Route::get('/outlet-internal-use-waste/report-waste-spoil', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'reportWasteSpoil'])->name('outlet-internal-use-waste.report-waste-spoil');
Route::get('/outlet-internal-use-waste/report-universal', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'reportUniversal'])->name('outlet-internal-use-waste.report-universal');
Route::get('/outlet-internal-use-waste/report-universal/export', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'exportReportUniversal'])->name('outlet-internal-use-waste.report-universal.export');
Route::get('/outlet-internal-use-waste/get-item-units/{id}', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getItemUnits'])->name('outlet-internal-use-waste.get-item-units');
Route::get('/outlet-internal-use-waste/stock-cut-items', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getStockCutItems'])->name('outlet-internal-use-waste.stock-cut-items');
Route::get('/outlet-internal-use-waste/search-items-with-stock', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'searchItemsWithStock'])->name('outlet-internal-use-waste.search-items-with-stock');
Route::get('/outlet-internal-use-waste/search-pos-menus', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'searchPosMenus'])->name('outlet-internal-use-waste.search-pos-menus');
Route::get('/outlet-internal-use-waste/menu-modifiers/{itemId}', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getMenuModifiers'])->name('outlet-internal-use-waste.menu-modifiers');
Route::get('/outlet-internal-use-waste/approvers', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getApprovers'])->name('outlet-internal-use-waste.approvers')->middleware('auth');
Route::get('/outlet-internal-use-waste/approvals/pending', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getPendingApprovals'])->name('outlet-internal-use-waste.pending-approvals');
Route::get('/api/outlet-internal-use-waste/{id}/approval-details', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'getApprovalDetails'])->name('outlet-internal-use-waste.approval-details');
Route::post('/outlet-internal-use-waste/{id}/approve', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'approve'])->name('outlet-internal-use-waste.approve');
Route::post('/outlet-internal-use-waste/{id}/reject', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'reject'])->name('outlet-internal-use-waste.reject');
Route::get('/outlet-internal-use-waste/{id}/details', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'details']);
Route::get('/outlet-internal-use-waste/{id}', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'show'])->name('outlet-internal-use-waste.show');
Route::delete('/outlet-internal-use-waste/{id}', [\App\Http\Controllers\OutletInternalUseWasteController::class, 'destroy'])->name('outlet-internal-use-waste.destroy');

Route::get('/outlet-revenue-targets', [\App\Http\Controllers\OutletRevenueTargetController::class, 'index'])->name('outlet-revenue-targets.index');
Route::post('/outlet-revenue-targets', [\App\Http\Controllers\OutletRevenueTargetController::class, 'store'])->name('outlet-revenue-targets.store');
Route::get('/outlet-revenue-targets/template/download', [\App\Http\Controllers\OutletRevenueTargetController::class, 'downloadTemplate'])->name('outlet-revenue-targets.template.download');
Route::post('/outlet-revenue-targets/template/import', [\App\Http\Controllers\OutletRevenueTargetController::class, 'importFromExcel'])->name('outlet-revenue-targets.template.import');
Route::post('/outlet-revenue-targets/suggest', [\App\Http\Controllers\OutletRevenueTargetController::class, 'suggest'])->name('outlet-revenue-targets.suggest');
Route::post('/outlet-revenue-targets/generate-historical', [\App\Http\Controllers\OutletRevenueTargetController::class, 'generateHistorical'])->name('outlet-revenue-targets.generate-historical');
Route::get('/outlet-revenue-targets/historical-month-detail', [\App\Http\Controllers\OutletRevenueTargetController::class, 'historicalMonthDetail'])->name('outlet-revenue-targets.historical-month-detail');
Route::get('/reports/floor-order-vs-forecast', [\App\Http\Controllers\FloorOrderVsForecastReportController::class, 'index'])->name('reports.floor-order-vs-forecast');
Route::get('/reports/floor-order-vs-forecast/export', [\App\Http\Controllers\FloorOrderVsForecastReportController::class, 'export'])->name('reports.floor-order-vs-forecast.export');
Route::get('/reports/modal-engineering', [\App\Http\Controllers\ModalEngineeringReportController::class, 'index'])->name('reports.modal-engineering');
Route::get('/reports/modal-engineering/export', [\App\Http\Controllers\ModalEngineeringReportController::class, 'export'])->name('reports.modal-engineering.export');
Route::get('/reports/rekap-pb1-outlet', [\App\Http\Controllers\RekapPb1OutletController::class, 'index'])->name('reports.rekap-pb1-outlet');
Route::get('/reports/rekap-pb1-outlet/export', [\App\Http\Controllers\RekapPb1OutletController::class, 'export'])->name('reports.rekap-pb1-outlet.export');

// Active Users Monitoring
Route::get('/monitoring/active-users', [\App\Http\Controllers\ActiveUsersMonitorController::class, 'index'])->name('monitoring.active-users');
Route::get('/api/monitoring/active-users/stats', [\App\Http\Controllers\ActiveUsersMonitorController::class, 'getStats'])->name('api.monitoring.active-users.stats');

// Server Performance Monitoring
Route::middleware('auth')->group(function () {
    Route::get('/monitoring/server-performance', [\App\Http\Controllers\MonitoringController::class, 'index'])->name('monitoring.server-performance');
    Route::get('/api/monitoring/mysql-status', [\App\Http\Controllers\MonitoringController::class, 'getMySQLStatus'])->name('api.monitoring.mysql-status');
    Route::get('/api/monitoring/mysql-processes', [\App\Http\Controllers\MonitoringController::class, 'getMySQLProcesses'])->name('api.monitoring.mysql-processes');
    Route::get('/api/monitoring/slow-queries', [\App\Http\Controllers\MonitoringController::class, 'getSlowQueries'])->name('api.monitoring.slow-queries');
    Route::get('/api/monitoring/slow-queries-summary', [\App\Http\Controllers\MonitoringController::class, 'getSlowQueriesSummary'])->name('api.monitoring.slow-queries-summary');
    Route::get('/api/monitoring/table-stats', [\App\Http\Controllers\MonitoringController::class, 'getTableAccessStats'])->name('api.monitoring.table-stats');
    Route::get('/api/monitoring/active-users', [\App\Http\Controllers\MonitoringController::class, 'getActiveUsers'])->name('api.monitoring.active-users');
    Route::post('/api/monitoring/kill-process', [\App\Http\Controllers\MonitoringController::class, 'killProcess'])->name('api.monitoring.kill-process');
});

// Regional Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/regional/visit-report', [\App\Http\Controllers\RegionalVisitReportController::class, 'index'])->name('regional.visit-report.index');
    Route::get('/api/regional-visit-report/outlet-detail', [\App\Http\Controllers\RegionalVisitReportController::class, 'outletDetail'])->name('api.regional-visit-report.outlet-detail');
    Route::get('/regional', [\App\Http\Controllers\RegionalController::class, 'index'])->name('regional.index');
    Route::get('/regional/create', [\App\Http\Controllers\RegionalController::class, 'create'])->name('regional.create');
    Route::post('/regional', [\App\Http\Controllers\RegionalController::class, 'store'])->name('regional.store');
    Route::get('/regional/{id}/edit', [\App\Http\Controllers\RegionalController::class, 'edit'])->name('regional.edit');
    Route::put('/regional/{id}', [\App\Http\Controllers\RegionalController::class, 'update'])->name('regional.update');
    Route::delete('/regional/{id}', [\App\Http\Controllers\RegionalController::class, 'destroy'])->name('regional.destroy');
        Route::get('/api/regional/user-regional/{userId}', [\App\Http\Controllers\RegionalController::class, 'getUserRegional'])->name('regional.user-regional');
        Route::get('/api/regional/search-users', [\App\Http\Controllers\RegionalController::class, 'searchUsers'])->name('regional.search-users');
        Route::get('/api/regional/search-outlets', [\App\Http\Controllers\RegionalController::class, 'searchOutlets'])->name('regional.search-outlets');
        Route::get('/api/regional/search-supervisor-positions', [\App\Http\Controllers\RegionalController::class, 'searchSupervisorPositions'])->name('regional.search-supervisor-positions');
});

// Outlet Rejection Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/outlet-rejections', [\App\Http\Controllers\OutletRejectionController::class, 'index'])->name('outlet-rejections.index');
    Route::get('/outlet-rejections/create', [\App\Http\Controllers\OutletRejectionController::class, 'create'])->name('outlet-rejections.create');
    Route::post('/outlet-rejections/validate-serial', [\App\Http\Controllers\OutletRejectionController::class, 'validateSerialForORJ'])->name('outlet-rejections.validate-serial');
    Route::post('/outlet-rejections', [\App\Http\Controllers\OutletRejectionController::class, 'store'])->name('outlet-rejections.store');
    Route::get('/outlet-rejections/{outletRejection}', [\App\Http\Controllers\OutletRejectionController::class, 'show'])->name('outlet-rejections.show');
    Route::get('/outlet-rejections/{outletRejection}/edit', [\App\Http\Controllers\OutletRejectionController::class, 'edit'])->name('outlet-rejections.edit');
    Route::put('/outlet-rejections/{outletRejection}', [\App\Http\Controllers\OutletRejectionController::class, 'update'])->name('outlet-rejections.update');
    Route::delete('/outlet-rejections/{outletRejection}', [\App\Http\Controllers\OutletRejectionController::class, 'destroy'])->name('outlet-rejections.destroy');
    
    // Workflow actions
    Route::post('/outlet-rejections/{outletRejection}/approve-assistant-ssd-manager', [\App\Http\Controllers\OutletRejectionController::class, 'approveAssistantSsdManager'])->name('outlet-rejections.approve-assistant-ssd-manager');
Route::post('/outlet-rejections/{outletRejection}/approve-ssd-manager', [\App\Http\Controllers\OutletRejectionController::class, 'approveSsdManager'])->name('outlet-rejections.approve-ssd-manager');
Route::post('/outlet-rejections/{outletRejection}/cancel', [\App\Http\Controllers\OutletRejectionController::class, 'cancel'])->name('outlet-rejections.cancel');
    
    // API endpoints
    Route::get('/outlet-rejections/api/items', [\App\Http\Controllers\OutletRejectionController::class, 'getItems'])->name('outlet-rejections.api.items');
    Route::get('/outlet-rejections/api/delivery-order-items', [\App\Http\Controllers\OutletRejectionController::class, 'getDeliveryOrderItems'])->name('outlet-rejections.api.delivery-order-items');
    Route::get('/outlet-rejections/api/filtered-delivery-orders', [\App\Http\Controllers\OutletRejectionController::class, 'getFilteredDeliveryOrders'])->name('outlet-rejections.api.filtered-delivery-orders');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('retail-food/export', [\App\Http\Controllers\RetailFoodController::class, 'export'])->name('retail-food.export');
    Route::get('report-retail-food', [\App\Http\Controllers\RetailFoodController::class, 'report'])->name('retail-food.report');
    Route::get('report-retail-food/export', [\App\Http\Controllers\RetailFoodController::class, 'exportReport'])->name('retail-food.report.export');
    Route::get('retail-food/report-supplier', [\App\Http\Controllers\RetailFoodController::class, 'reportSupplier'])->name('retail-food.report-supplier');
    Route::get('retail-food/report-supplier/export', [\App\Http\Controllers\RetailFoodController::class, 'exportSupplierReport'])->name('retail-food.report-supplier.export');
    Route::get('retail-food/lookup-rws', [\App\Http\Controllers\RetailFoodController::class, 'lookupRws'])->name('retail-food.lookup-rws');
    Route::resource('retail-food', RetailFoodController::class);
    Route::get('retail-food/get-item-units/{itemId}', [\App\Http\Controllers\RetailFoodController::class, 'getItemUnits']);
    Route::post('retail-food/get-budget-info', [\App\Http\Controllers\RetailFoodController::class, 'getBudgetInfo']);
    Route::post('retail-food/validate-item-prices', [\App\Http\Controllers\RetailFoodController::class, 'validateItemPrices']);
    Route::post('retail-food/debug-budget-query', [\App\Http\Controllers\RetailFoodController::class, 'debugBudgetQuery']);

    Route::resource('retail-warehouse-food', RetailWarehouseFoodController::class);
    Route::get('retail-warehouse-food/get-item-units/{itemId}', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'getItemUnits']);
    Route::get('retail-warehouse-food/daily-total', [\App\Http\Controllers\RetailWarehouseFoodController::class, 'dailyTotal']);

    // Routes harus didefinisikan SEBELUM resource route untuk menghindari konflik
    Route::get('retail-non-food/daily-total', [\App\Http\Controllers\RetailNonFoodController::class, 'dailyTotal']);
    Route::get('retail-non-food/category-budgets', [\App\Http\Controllers\RetailNonFoodController::class, 'getCategoryBudgets']);
    Route::post('retail-non-food/get-budget-info', [\App\Http\Controllers\RetailNonFoodController::class, 'getBudgetInfo']);
    Route::resource('retail-non-food', \App\Http\Controllers\RetailNonFoodController::class);
    
    // Retail Non Food Payment
    Route::get('retail-non-food-payment', [\App\Http\Controllers\RetailNonFoodPaymentController::class, 'index'])->name('retail-non-food-payment.index');
    Route::post('retail-non-food-payment', [\App\Http\Controllers\RetailNonFoodPaymentController::class, 'store'])->name('retail-non-food-payment.store');
    Route::post('retail-non-food-payment/rollback', [\App\Http\Controllers\RetailNonFoodPaymentController::class, 'rollback'])->name('retail-non-food-payment.rollback');
    
    // Outlet Food Return
    Route::post('outlet-food-return/validate-serial', [\App\Http\Controllers\OutletFoodReturnController::class, 'validateSerialForOFR'])->name('outlet-food-return.validate-serial');
    Route::resource('outlet-food-return', \App\Http\Controllers\OutletFoodReturnController::class);
    Route::get('outlet-food-return/get-warehouse-outlets', [\App\Http\Controllers\OutletFoodReturnController::class, 'getWarehouseOutlets'])->name('outlet-food-return.get-warehouse-outlets');
    Route::get('outlet-food-return/get-good-receives', [\App\Http\Controllers\OutletFoodReturnController::class, 'getGoodReceives'])->name('outlet-food-return.get-good-receives');
    Route::get('outlet-food-return/get-good-receive-items', [\App\Http\Controllers\OutletFoodReturnController::class, 'getGoodReceiveItems'])->name('outlet-food-return.get-good-receive-items');
    Route::post('outlet-food-return/{id}/approve', [\App\Http\Controllers\OutletFoodReturnController::class, 'approve'])->name('outlet-food-return.approve');
    
    // Head Office Return Management
    Route::resource('head-office-return', \App\Http\Controllers\HeadOfficeReturnController::class);
    Route::post('head-office-return/{id}/approve', [\App\Http\Controllers\HeadOfficeReturnController::class, 'approve'])->name('head-office-return.approve');
    Route::post('head-office-return/{id}/reject', [\App\Http\Controllers\HeadOfficeReturnController::class, 'reject'])->name('head-office-return.reject');
});

Route::resource('item-supplier', \App\Http\Controllers\ItemSupplierController::class);

// API autocomplete untuk Item Supplier
Route::get('/api/suppliers', [\App\Http\Controllers\Api\SupplierController::class, 'index']);
Route::get('/api/items', [\App\Http\Controllers\Api\ItemController::class, 'index']);

Route::get('/test-email', function() {
    try {
        Mail::raw('Test email dari YM Soft ERP', function($message) {
            $message->to('ymsofterp@gmail.com')
                   ->subject('Test Email');
        });
        return 'Email berhasil dikirim!';
    } catch (\Exception $e) {
        return 'Error: ' . $e->getMessage();
    }
});



// Index, create, store, show, delete, fetch RO, dsb
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/good-receive-outlet-supplier', [GoodReceiveOutletSupplierController::class, 'index'])->name('good-receive-outlet-supplier.index');
Route::get('/good-receive-outlet-supplier/create', [GoodReceiveOutletSupplierController::class, 'create'])->name('good-receive-outlet-supplier.create');

// MAC Report Routes
Route::get('/mac-report', [App\Http\Controllers\MacReportController::class, 'index'])->name('mac-report.index');
Route::post('/mac-report/export', [App\Http\Controllers\MacReportController::class, 'export'])->name('mac-report.export');
Route::get('/mac-anomaly-tracking', [App\Http\Controllers\MacAnomalyTrackingController::class, 'index'])->name('mac-anomaly-tracking.index');
Route::get('/api/mac-anomaly-tracking/options', [App\Http\Controllers\MacAnomalyTrackingController::class, 'options'])->name('mac-anomaly-tracking.options');
Route::get('/api/mac-anomaly-tracking/scan', [App\Http\Controllers\MacAnomalyTrackingController::class, 'scan'])->name('mac-anomaly-tracking.scan');
Route::get('/api/mac-anomaly-tracking/reference-modules', [App\Http\Controllers\MacAnomalyTrackingController::class, 'referenceModules'])->name('mac-anomaly-tracking.reference-modules');
Route::get('/api/mac-anomaly-tracking', [App\Http\Controllers\MacAnomalyTrackingController::class, 'data'])->name('mac-anomaly-tracking.data');
Route::get('/warehouse-mac-anomaly-tracking', [App\Http\Controllers\WarehouseMacAnomalyTrackingController::class, 'index'])->name('warehouse-mac-anomaly-tracking.index');
Route::get('/api/warehouse-mac-anomaly-tracking/options', [App\Http\Controllers\WarehouseMacAnomalyTrackingController::class, 'options'])->name('warehouse-mac-anomaly-tracking.options');
Route::get('/api/warehouse-mac-anomaly-tracking/scan', [App\Http\Controllers\WarehouseMacAnomalyTrackingController::class, 'scan'])->name('warehouse-mac-anomaly-tracking.scan');
Route::get('/api/warehouse-mac-anomaly-tracking/reference-modules', [App\Http\Controllers\WarehouseMacAnomalyTrackingController::class, 'referenceModules'])->name('warehouse-mac-anomaly-tracking.reference-modules');
Route::get('/api/warehouse-mac-anomaly-tracking', [App\Http\Controllers\WarehouseMacAnomalyTrackingController::class, 'data'])->name('warehouse-mac-anomaly-tracking.data');

Route::get('/warehouse-cost-health-dashboard', [App\Http\Controllers\WarehouseCostHealthDashboardController::class, 'index'])->name('warehouse-cost-health-dashboard.index');
Route::get('/api/warehouse-cost-health-dashboard/snapshot', [App\Http\Controllers\WarehouseCostHealthDashboardController::class, 'snapshot'])->name('warehouse-cost-health-dashboard.snapshot');
Route::get('/api/warehouse-cost-health-dashboard/transactions', [App\Http\Controllers\WarehouseCostHealthDashboardController::class, 'transactions'])->name('warehouse-cost-health-dashboard.transactions');
Route::get('/api/warehouse-cost-health-dashboard/transaction-detail', [App\Http\Controllers\WarehouseCostHealthDashboardController::class, 'transactionDetail'])->name('warehouse-cost-health-dashboard.transaction-detail');
Route::get('/warehouse-mac-tracking', [App\Http\Controllers\WarehouseMacTrackingController::class, 'index'])->name('warehouse-mac-tracking.index');
Route::get('/api/warehouse-mac-tracking/options', [App\Http\Controllers\WarehouseMacTrackingController::class, 'options'])->name('warehouse-mac-tracking.options');
Route::get('/api/warehouse-mac-tracking', [App\Http\Controllers\WarehouseMacTrackingController::class, 'data'])->name('warehouse-mac-tracking.data');
Route::get('/outlet-mac-tracking', [App\Http\Controllers\OutletMacTrackingController::class, 'index'])->name('outlet-mac-tracking.index');
Route::get('/api/outlet-mac-tracking/options', [App\Http\Controllers\OutletMacTrackingController::class, 'options'])->name('outlet-mac-tracking.options');
Route::get('/api/outlet-mac-tracking', [App\Http\Controllers\OutletMacTrackingController::class, 'data'])->name('outlet-mac-tracking.data');
    Route::get('/good-receive-outlet-supplier/{id}', [GoodReceiveOutletSupplierController::class, 'show'])->name('good-receive-outlet-supplier.show');
    Route::post('/good-receive-outlet-supplier', [GoodReceiveOutletSupplierController::class, 'store'])->name('good-receive-outlet-supplier.store');
    Route::delete('/good-receive-outlet-supplier/{id}', [GoodReceiveOutletSupplierController::class, 'destroy'])->name('good-receive-outlet-supplier.destroy');
    Route::post('/good-receive-outlet-supplier/fetch-ro', [GoodReceiveOutletSupplierController::class, 'fetchRO'])->name('good-receive-outlet-supplier.fetch-ro');
Route::get('/good-receive-outlet-supplier/available-delivery-orders', [GoodReceiveOutletSupplierController::class, 'getAvailableDeliveryOrders'])->name('good-receive-outlet-supplier.available-delivery-orders');
Route::get('/good-receive-outlet-supplier/create-from-do/{delivery_order_id}', [GoodReceiveOutletSupplierController::class, 'createFromDeliveryOrder'])->name('good-receive-outlet-supplier.create-from-do');
Route::post('/good-receive-outlet-supplier/store-from-do', [GoodReceiveOutletSupplierController::class, 'storeFromDeliveryOrder'])->name('good-receive-outlet-supplier.store-from-do');
});

// API untuk dropdown RO Supplier (jika perlu)
Route::get('/api/ro-suppliers', [GoodReceiveOutletSupplierController::class, 'getROSuppliers']);
Route::get('/api/delivery-orders-ro-supplier', [GoodReceiveOutletSupplierController::class, 'getAvailableDeliveryOrders']);

Route::middleware(['auth', 'verified'])->group(function () {
    // Jurnal Report Routes
    Route::get('/report-jurnal-buku-besar', [\App\Http\Controllers\Report\JurnalReportController::class, 'bukuBesar'])->name('report.jurnal-buku-besar');
    Route::get('/report-jurnal-neraca-saldo', [\App\Http\Controllers\Report\JurnalReportController::class, 'neracaSaldo'])->name('report.jurnal-neraca-saldo');
    Route::get('/report-arus-kas', [\App\Http\Controllers\Report\JurnalReportController::class, 'arusKas'])->name('report.arus-kas');
    
    Route::get('/report-sales-per-category', [\App\Http\Controllers\Report\SalesReportController::class, 'reportSalesPerCategory'])->name('report.sales-per-category');
    Route::get('/report-sales-per-tanggal', [\App\Http\Controllers\Report\SalesReportController::class, 'reportSalesPerTanggal'])->name('report.sales-per-tanggal');
    Route::get('/report-sales-all-item-all-outlet', [\App\Http\Controllers\Report\SalesReportController::class, 'reportSalesAllItemAllOutlet'])->name('report.sales-all-item-all-outlet');
    Route::get('/report-sales-all-item-all-outlet/export', [\App\Http\Controllers\Report\SalesReportController::class, 'exportSalesAllItemAllOutlet'])->name('report.sales-all-item-all-outlet.export');
    Route::get('/report-warehouse-item-sales', [\App\Http\Controllers\Report\WarehouseReportController::class, 'reportWarehouseItemSales'])->name('report.warehouse-item-sales');
    Route::get('/report-warehouse-item-sales/export', [\App\Http\Controllers\Report\WarehouseReportController::class, 'exportWarehouseItemSales'])->name('report.warehouse-item-sales.export');
    Route::get('/report-sales-pivot-per-outlet-sub-category', [\App\Http\Controllers\Report\SalesReportController::class, 'reportSalesPivotPerOutletSubCategory'])->name('report.sales-pivot-per-outlet-sub-category');
Route::get('/report-sales-pivot-per-outlet-sub-category/export', [\App\Http\Controllers\Report\SalesReportController::class, 'exportSalesPivotPerOutletSubCategory'])->name('report.sales-pivot-per-outlet-sub-category.export');
    Route::get('/report-sales-pivot-special', [\App\Http\Controllers\Report\SalesReportController::class, 'reportSalesPivotSpecial'])->name('report.sales-pivot-special');
Route::get('/report-sales-pivot-special/export', [\App\Http\Controllers\Report\SalesReportController::class, 'exportSalesPivotSpecial'])->name('report.sales-pivot-special.export');
Route::get('/report-rekap-fj', [\App\Http\Controllers\Report\SalesReportController::class, 'reportSalesPivotSpecial'])->name('report.rekap-fj');
Route::get('/report-rekap-fj/export', [\App\Http\Controllers\Report\SalesReportController::class, 'exportSalesPivotSpecial'])->name('report.rekap-fj.export');
    Route::get('/report-rekap-diskon', [ReportController::class, 'reportRekapDiskon'])->name('report.rekap-diskon');
    Route::get('/api/report-rekap-diskon/order/{order_id}', [ReportController::class, 'getOrderDetailRekapDiskon'])->name('report.rekap-diskon.order-detail');
    Route::get('/report-rekap-diskon/export-promo', [ReportController::class, 'exportRekapDiskonPromo'])->name('report.rekap-diskon.export-promo');
    Route::get('/report-rekap-diskon/export-global', [ReportController::class, 'exportRekapDiskonGlobal'])->name('report.rekap-diskon.export-global');
    Route::get('/report-rekap-diskon/export-orphan', [ReportController::class, 'exportRekapDiskonOrphan'])->name('report.rekap-diskon.export-orphan');
    Route::get('/report-bank-transaction', [\App\Http\Controllers\Report\BankTransactionReportController::class, 'index'])->name('report.bank-transaction');
    Route::get('/report-bank-transaction/export', [\App\Http\Controllers\Report\BankTransactionReportController::class, 'export'])->name('report.bank-transaction.export');
    Route::get('/report-good-receive-outlet', [\App\Http\Controllers\Report\WarehouseReportController::class, 'reportGoodReceiveOutlet'])->name('report.good-receive-outlet');
    Route::get('/report-good-receive-outlet/export', [\App\Http\Controllers\Report\WarehouseReportController::class, 'exportGoodReceiveOutlet'])->name('report.good-receive-outlet.export');
    Route::get('/report-receiving-sheet', [\App\Http\Controllers\Report\WarehouseReportController::class, 'reportReceivingSheet'])->name('report.receiving-sheet');
    Route::get('/report-receiving-sheet/export', [\App\Http\Controllers\Report\WarehouseReportController::class, 'exportReceivingSheet'])->name('report.receiving-sheet.export');
    Route::get('/api/report/receiving-sheet-detail', [\App\Http\Controllers\Report\WarehouseReportController::class, 'receivingSheetDetail'])->name('report.receiving-sheet-detail');
    Route::get('/report-petty-cash', [\App\Http\Controllers\ReportPettyCashController::class, 'index'])->name('report.petty-cash');
    Route::get('/api/report/petty-cash-detail', [\App\Http\Controllers\ReportPettyCashController::class, 'detail'])->name('report.petty-cash-detail');
    Route::post('/report/sales-pivot-outlet-detail', [\App\Http\Controllers\Report\SalesReportController::class, 'salesPivotOutletDetail'])->name('report.sales-pivot-outlet-detail');
    Route::post('/report/retail-sales-detail', [\App\Http\Controllers\Report\RetailReportController::class, 'retailSalesDetail'])->name('report.retail-sales-detail');
Route::post('/report/warehouse-sales-detail', [\App\Http\Controllers\Report\WarehouseReportController::class, 'warehouseSalesDetail'])->name('report.warehouse-sales-detail');
    Route::post('/api/report/fj-detail', [\App\Http\Controllers\Report\WarehouseReportController::class, 'fjDetail'])->name('report.fj-detail');
    Route::post('/api/report/fj-detail-pdf', [\App\Http\Controllers\Report\WarehouseReportController::class, 'fjDetailPdf'])->name('report.fj-detail-pdf');
    Route::post('/api/report/fj-detail-excel', [\App\Http\Controllers\Report\WarehouseReportController::class, 'fjDetailExcel'])->name('report.fj-detail-excel');
    Route::post('/api/report/retail-detail-pdf', [\App\Http\Controllers\Report\RetailReportController::class, 'retailDetailPdf'])->name('report.retail-detail-pdf');
    Route::post('/api/report/warehouse-detail-pdf', [\App\Http\Controllers\Report\WarehouseReportController::class, 'warehouseDetailPdf'])->name('report.warehouse-detail-pdf');
    Route::post('/api/report/retail-detail-excel', [\App\Http\Controllers\Report\RetailReportController::class, 'retailDetailExcel'])->name('report.retail-detail-excel');
    Route::post('/api/report/warehouse-detail-excel', [\App\Http\Controllers\Report\WarehouseReportController::class, 'warehouseDetailExcel'])->name('report.warehouse-detail-excel');
});

// Outlet Payments
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/outlet-payments', [OutletPaymentController::class, 'index'])->name('outlet-payments.index');
    Route::get('/outlet-payments/create', [\App\Http\Controllers\OutletPaymentController::class, 'create'])->name('outlet-payments.create');
    Route::post('/outlet-payments', [OutletPaymentController::class, 'store'])->name('outlet-payments.store');
    Route::get('/outlet-payments/unpaid-gr', [\App\Http\Controllers\OutletPaymentController::class, 'unpaidGR'])->name('outlet-payments.unpaid-gr');
    Route::get('/outlet-payments/gr-items/{grId}', [\App\Http\Controllers\OutletPaymentController::class, 'getGrItems'])->name('outlet-payments.gr-items');
    Route::get('/outlet-payments/gsr-items/{gsrId}', [\App\Http\Controllers\OutletPaymentController::class, 'getGsrItems'])->name('outlet-payments.gsr-items');
    Route::get('/outlet-payments/gr-list', [\App\Http\Controllers\OutletPaymentController::class, 'getGrList'])->name('outlet-payments.gr-list');
    Route::get('/outlet-payments/paid-list', [\App\Http\Controllers\OutletPaymentController::class, 'getPaidList'])->name('outlet-payments.paid-list');
    Route::get('/outlet-payments/retail-sales-list', [\App\Http\Controllers\OutletPaymentController::class, 'getRetailSalesList'])->name('outlet-payments.retail-sales-list');
    Route::get('/outlet-payments/retail-sales-items/{retailId}', [\App\Http\Controllers\OutletPaymentController::class, 'getRetailSalesItems'])->name('outlet-payments.retail-sales-items');
    Route::get('/outlet-payments/debug', [\App\Http\Controllers\OutletPaymentController::class, 'debug'])->name('outlet-payments.debug');
    Route::put('/outlet-payments/{outletPayment}', [OutletPaymentController::class, 'update'])->name('outlet-payments.update');
    Route::put('/outlet-payments/{outletPayment}/status', [OutletPaymentController::class, 'updateStatus'])->name('outlet-payments.status');
    Route::post('/outlet-payments/bulk-confirm', [OutletPaymentController::class, 'bulkConfirm'])->name('outlet-payments.bulk-confirm');
    Route::get('/outlet-payments/{outletPayment}', [OutletPaymentController::class, 'show'])->name('outlet-payments.show');
  
    Route::delete('/outlet-payments/{outletPayment}', [OutletPaymentController::class, 'destroy'])->name('outlet-payments.destroy');
});

// Cashflow Outlet Dashboard
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/cashflow-outlet-dashboard', [\App\Http\Controllers\CashflowOutletDashboardController::class, 'index'])->name('cashflow-outlet-dashboard.index');
    Route::get('/cashflow-outlet-dashboard/detail', [\App\Http\Controllers\CashflowOutletDashboardController::class, 'getDetail'])->name('cashflow-outlet-dashboard.detail');
});

// Non Food Payments
Route::middleware(['auth', 'verified'])->group(function () {
    // Print preview + bulk export must be before resource routes
    Route::get('non-food-payments/print-preview', [\App\Http\Controllers\NonFoodPaymentController::class, 'printPreview'])->name('non-food-payments.print-preview');
    Route::get('non-food-payments/export-bulk-pdf', [\App\Http\Controllers\NonFoodPaymentController::class, 'exportBulkPdf'])->name('non-food-payments.export-bulk-pdf');
    Route::get('non-food-payments/export-bulk-excel', [\App\Http\Controllers\NonFoodPaymentController::class, 'exportBulkExcel'])->name('non-food-payments.export-bulk-excel');
    Route::get('non-food-payments/create-from-asset-service/{assetServiceOrder}', [\App\Http\Controllers\NonFoodPaymentController::class, 'createFromAssetService'])->name('non-food-payments.create-from-asset-service');
    Route::resource('non-food-payments', \App\Http\Controllers\NonFoodPaymentController::class);
    Route::get('non-food-payments/po-items/{poId}', [\App\Http\Controllers\NonFoodPaymentController::class, 'getPOItems'])->name('non-food-payments.po-items');
    Route::get('non-food-payments/pr-items/{prId}', [\App\Http\Controllers\NonFoodPaymentController::class, 'getPRItems'])->name('non-food-payments.pr-items');
    Route::get('non-food-payments/retail-non-food-items/{retailNonFoodId}', [\App\Http\Controllers\NonFoodPaymentController::class, 'getRetailNonFoodItems'])->name('non-food-payments.retail-non-food-items');
    Route::get('/api/non-food-payments/payment-info/{poId}', [\App\Http\Controllers\NonFoodPaymentController::class, 'getPaymentInfo'])->name('api.non-food-payments.payment-info');
    Route::post('non-food-payments/{nonFoodPayment}/approve', [\App\Http\Controllers\NonFoodPaymentController::class, 'approve'])->name('non-food-payments.approve');
    Route::post('non-food-payments/{nonFoodPayment}/reject', [\App\Http\Controllers\NonFoodPaymentController::class, 'reject'])->name('non-food-payments.reject');
    Route::get('/api/non-food-payment/pending-approvals', [\App\Http\Controllers\NonFoodPaymentController::class, 'getPendingApprovals']);
    Route::get('/api/non-food-payment/{id}', [\App\Http\Controllers\NonFoodPaymentController::class, 'getDetail']);
    Route::post('non-food-payments/{nonFoodPayment}/mark-as-paid', [\App\Http\Controllers\NonFoodPaymentController::class, 'markAsPaid'])->name('non-food-payments.mark-as-paid');
    Route::post('non-food-payments/{nonFoodPayment}/cancel', [\App\Http\Controllers\NonFoodPaymentController::class, 'cancel'])->name('non-food-payments.cancel');
    
    // OPEX Report
    Route::get('opex-report', [\App\Http\Controllers\OpexReportController::class, 'index'])->name('opex-report.index');
    
    // OPEX By Category Report
    Route::get('opex-by-category', [\App\Http\Controllers\OpexByCategoryController::class, 'index'])->name('opex-by-category.index');
    Route::get('opex-by-category/export', [\App\Http\Controllers\OpexByCategoryController::class, 'export'])->name('opex-by-category.export');

    Route::get('mamp-report', [\App\Http\Controllers\MampReportController::class, 'index'])->name('mamp-report.index');
    Route::get('mamp-report/row-items', [\App\Http\Controllers\MampReportController::class, 'rowItems'])->name('mamp-report.row-items');
    Route::get('mamp-report/export', [\App\Http\Controllers\MampReportController::class, 'export'])->name('mamp-report.export');
  
});

// Employee Upload Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/employee-upload', [\App\Http\Controllers\EmployeeUploadController::class, 'upload'])->name('employee-upload.upload');
    Route::get('/employee-upload/template', [\App\Http\Controllers\EmployeeUploadController::class, 'downloadTemplate'])->name('employee-upload.template');
});
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/promos', [PromoController::class, 'index'])->name('promos.index');
    Route::get('/promos/create', [PromoController::class, 'create'])->name('promos.create');
    Route::post('/promos', [PromoController::class, 'store'])->name('promos.store');
    Route::get('/promos/{promo}', [PromoController::class, 'show'])->name('promos.show');
    Route::get('/promos/{promo}/edit', [PromoController::class, 'edit'])->name('promos.edit');
    Route::put('/promos/{promo}', [PromoController::class, 'update'])->name('promos.update');
    Route::patch('/promos/{promo}/toggle-status', [PromoController::class, 'toggleStatus'])->name('promos.toggle-status');
    Route::delete('/promos/{promo}', [PromoController::class, 'destroy'])->name('promos.destroy');

    Route::get('/payment-types', [PaymentTypeController::class, 'index'])->name('payment-types.index');
    Route::get('/payment-types/create', [PaymentTypeController::class, 'create'])->name('payment-types.create');
    Route::post('/payment-types', [PaymentTypeController::class, 'store'])->name('payment-types.store');
    Route::get('/payment-types/{paymentType}', [PaymentTypeController::class, 'show'])->name('payment-types.show');
    Route::get('/payment-types/{paymentType}/edit', [PaymentTypeController::class, 'edit'])->name('payment-types.edit');
    Route::put('/payment-types/{paymentType}', [PaymentTypeController::class, 'update'])->name('payment-types.update');
    Route::delete('/payment-types/{paymentType}', [PaymentTypeController::class, 'destroy'])->name('payment-types.destroy');
    Route::get('/payment-types/{paymentType}/manage-banks', [PaymentTypeController::class, 'manageBanks'])->name('payment-types.manage-banks');
    Route::post('/payment-types/{paymentType}/store-bank', [PaymentTypeController::class, 'storeBank'])->name('payment-types.store-bank');
    Route::post('/payment-types/{paymentType}/delete-bank', [PaymentTypeController::class, 'deleteBank'])->name('payment-types.delete-bank');
});
// Outlet Payment Supplier
Route::get('/outlet-payment-suppliers', [\App\Http\Controllers\OutletPaymentSupplierController::class, 'index'])->name('outlet-payment-suppliers.index');
Route::get('/outlet-payment-suppliers/create', [\App\Http\Controllers\OutletPaymentSupplierController::class, 'create'])->name('outlet-payment-suppliers.create');
Route::post('/outlet-payment-suppliers', [\App\Http\Controllers\OutletPaymentSupplierController::class, 'store'])->name('outlet-payment-suppliers.store');
Route::get('/outlet-payment-suppliers/unpaid-gr', [\App\Http\Controllers\OutletPaymentSupplierController::class, 'unpaidGR'])->name('outlet-payment-suppliers.unpaid-gr');
Route::get('/outlet-payment-suppliers/{outletPaymentSupplier}', [\App\Http\Controllers\OutletPaymentSupplierController::class, 'show'])->name('outlet-payment-suppliers.show');
Route::put('/outlet-payment-suppliers/{outletPaymentSupplier}', [\App\Http\Controllers\OutletPaymentSupplierController::class, 'update'])->name('outlet-payment-suppliers.update');
Route::put('/outlet-payment-suppliers/{outletPaymentSupplier}/status', [\App\Http\Controllers\OutletPaymentSupplierController::class, 'updateStatus'])->name('outlet-payment-suppliers.status');
Route::delete('/outlet-payment-suppliers/{outletPaymentSupplier}', [\App\Http\Controllers\OutletPaymentSupplierController::class, 'destroy'])->name('outlet-payment-suppliers.destroy');

Route::middleware(['auth'])->group(function () {
    // Halaman utama Data Investor Outlet (Inertia)
    Route::get('/investors', [InvestorPageController::class, 'index']);
});

Route::get('/officer-check', [\App\Http\Controllers\OfficerCheckController::class, 'index']);
Route::get('/api/officer-check', [\App\Http\Controllers\OfficerCheckController::class, 'getOCs']);
Route::post('/api/officer-check', [\App\Http\Controllers\OfficerCheckController::class, 'store']);
Route::put('/api/officer-check/{id}', [\App\Http\Controllers\OfficerCheckController::class, 'update']);
Route::delete('/api/officer-check/{id}', [\App\Http\Controllers\OfficerCheckController::class, 'destroy']);
Route::get('/api/officer-check/users', [\App\Http\Controllers\OfficerCheckController::class, 'users']);

Route::middleware(['auth'])->group(function () {
    Route::resource('warehouse-outlets', WarehouseOutletController::class);
    Route::post('/warehouse-outlets/{warehouseOutlet}', [WarehouseOutletController::class, 'update'])->name('warehouse-outlets.update');
    Route::patch('warehouse-outlets/{warehouseOutlet}/toggle-status', [WarehouseOutletController::class, 'toggleStatus'])->name('warehouse-outlets.toggle-status');
});

// Route API untuk fetch warehouse outlet (dropdown, dsb)
Route::get('/api/warehouse-outlets', [\App\Http\Controllers\WarehouseOutletController::class, 'apiListByOutlet']);
Route::get('/api/warehouse-outlets/by-outlet/{outletId}', [\App\Http\Controllers\WarehouseOutletController::class, 'getByOutletId']);

// Route API untuk outlet food return (auth only, no verified middleware)
Route::middleware(['auth'])->group(function () {
    Route::get('/api/outlet-food-return/get-good-receives', [\App\Http\Controllers\OutletFoodReturnController::class, 'getGoodReceives'])->name('api.outlet-food-return.get-good-receives');
    Route::get('/api/outlet-food-return/get-good-receive-items', [\App\Http\Controllers\OutletFoodReturnController::class, 'getGoodReceiveItems'])->name('api.outlet-food-return.get-good-receive-items');
});

Route::post('promos/api-item-prices', [App\Http\Controllers\PromoController::class, 'apiItemPrices'])->name('promos.apiItemPrices');

// Reservation Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/export', [ReservationController::class, 'export'])->name('reservations.export');
    Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
    Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::get('/reservations/{reservation}/menu-file', [ReservationController::class, 'downloadMenuFile'])->name('reservations.menu-file');
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::get('/reservations/{reservation}/edit', [ReservationController::class, 'edit'])->name('reservations.edit');
    Route::put('/reservations/{reservation}', [ReservationController::class, 'update'])->name('reservations.update');
    Route::patch('/reservations/{reservation}/status', [ReservationController::class, 'updateStatus'])->name('reservations.update-status');
    Route::delete('/reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');
});

// Retail Warehouse Sales
Route::get('/retail-warehouse-sale', [App\Http\Controllers\RetailWarehouseSaleController::class, 'index'])->name('retail-warehouse-sale.index');
Route::get('/retail-warehouse-sale/create', [App\Http\Controllers\RetailWarehouseSaleController::class, 'create'])->name('retail-warehouse-sale.create');
Route::post('/retail-warehouse-sale/validate-serial', [App\Http\Controllers\RetailWarehouseSaleController::class, 'validateSerialForRWS'])->name('retail-warehouse-sale.validate-serial');
Route::post('/retail-warehouse-sale', [App\Http\Controllers\RetailWarehouseSaleController::class, 'store'])->name('retail-warehouse-sale.store');
Route::get('/retail-warehouse-sale/{id}', [App\Http\Controllers\RetailWarehouseSaleController::class, 'show'])->name('retail-warehouse-sale.show');
Route::get('/retail-warehouse-sale/{id}/print', [App\Http\Controllers\RetailWarehouseSaleController::class, 'print'])->name('retail-warehouse-sale.print');

// Report RWS belum diterima di Retail Food (semua outlet)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/report-rws-unreceived', [\App\Http\Controllers\RwsUnreceivedReportController::class, 'index'])->name('report-rws-unreceived.index');
    Route::get('/report-rws-unreceived/export', [\App\Http\Controllers\RwsUnreceivedReportController::class, 'export'])->name('report-rws-unreceived.export');
    Route::get('/report-rws-received', [\App\Http\Controllers\RwsReceivedReportController::class, 'index'])->name('report-rws-received.index');
    Route::get('/report-rws-received/export', [\App\Http\Controllers\RwsReceivedReportController::class, 'export'])->name('report-rws-received.export');
});

// Sales Outlet Dashboard Routes
Route::get('/sales-outlet-dashboard', [App\Http\Controllers\SalesOutletDashboardController::class, 'index'])->name('sales-outlet-dashboard.index');
Route::get('/sales-outlet-dashboard/section', [App\Http\Controllers\SalesOutletDashboardController::class, 'getSection'])->name('sales-outlet-dashboard.section');
Route::get('/sales-trend-dashboard', [App\Http\Controllers\SalesTrendDashboardController::class, 'index'])->name('sales-trend-dashboard.index');
Route::get('/sales-trend-dashboard/outlet-trend', [App\Http\Controllers\SalesTrendDashboardController::class, 'outletTrend'])->name('sales-trend-dashboard.outlet-trend');
Route::get('/outlet-analyzer', [App\Http\Controllers\OutletAnalyzerController::class, 'index'])->name('outlet-analyzer.index');
Route::get('/opex-outlet-dashboard', [App\Http\Controllers\OpexOutletDashboardController::class, 'index'])->name('opex-outlet-dashboard.index');
Route::get('/opex-outlet-dashboard/section', [App\Http\Controllers\OpexOutletDashboardController::class, 'getSection'])->name('opex-outlet-dashboard.section');
Route::get('/opex-outlet-dashboard/category-detail', [App\Http\Controllers\OpexOutletDashboardController::class, 'getCategoryDetail'])->name('opex-outlet-dashboard.category-detail');
Route::get('/opex-outlet-dashboard/card-detail', [App\Http\Controllers\OpexOutletDashboardController::class, 'getCardDetail'])->name('opex-outlet-dashboard.card-detail');
Route::get('/opex-outlet-dashboard/category-cost-detail', [App\Http\Controllers\OpexOutletDashboardController::class, 'getCategoryCostCellDetail'])->name('opex-outlet-dashboard.category-cost-detail');
Route::get('/opex-outlet-dashboard/stock-cut-detail', [App\Http\Controllers\OpexOutletDashboardController::class, 'getStockCutCellDetail'])->name('opex-outlet-dashboard.stock-cut-detail');
Route::get('/opex-outlet-dashboard/revenue-hourly', [App\Http\Controllers\OpexOutletDashboardController::class, 'getRevenueHourly'])->name('opex-outlet-dashboard.revenue-hourly');
Route::get('/opex-outlet-dashboard/revenue-engineering', [App\Http\Controllers\OpexOutletDashboardController::class, 'getRevenueEngineering'])->name('opex-outlet-dashboard.revenue-engineering');
Route::get('/opex-outlet-dashboard/food-by-category', [App\Http\Controllers\OpexOutletDashboardController::class, 'getFoodByCategory'])->name('opex-outlet-dashboard.food-by-category');
Route::get('/opex-outlet-dashboard/food-category-items', [App\Http\Controllers\OpexOutletDashboardController::class, 'getFoodCategoryItems'])->name('opex-outlet-dashboard.food-category-items');
Route::get('/sales-outlet-dashboard/menu-region', [App\Http\Controllers\SalesOutletDashboardController::class, 'getMenuRegionData'])->name('sales-outlet-dashboard.menu-region');
Route::get('/sales-outlet-dashboard/outlet-details', [App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletDetailsByDate'])->name('sales-outlet-dashboard.outlet-details');

// Master Soal Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/master-soal', [App\Http\Controllers\MasterSoalController::class, 'index'])->name('master-soal.index');
    Route::get('/master-soal/create', [App\Http\Controllers\MasterSoalController::class, 'create'])->name('master-soal.create');
    Route::post('/master-soal', [App\Http\Controllers\MasterSoalController::class, 'store'])->name('master-soal.store');
    Route::get('/master-soal/{masterSoal}', [App\Http\Controllers\MasterSoalController::class, 'show'])->name('master-soal.show');
    Route::get('/master-soal/{masterSoal}/edit', [App\Http\Controllers\MasterSoalController::class, 'edit'])->name('master-soal.edit');
    Route::put('/master-soal/{masterSoal}', [App\Http\Controllers\MasterSoalController::class, 'update'])->name('master-soal.update');
    Route::delete('/master-soal/{masterSoal}', [App\Http\Controllers\MasterSoalController::class, 'destroy'])->name('master-soal.destroy');
    Route::patch('/master-soal/{masterSoal}/toggle-status', [App\Http\Controllers\MasterSoalController::class, 'toggleStatus'])->name('master-soal.toggle-status');
    
    // Test route
    Route::get('/master-soal-test', function () {
        return inertia('MasterSoal/Test');
    })->name('master-soal.test');
});

// Master Soal New Routes (Struktur yang benar)
Route::middleware(['auth'])->group(function () {
    Route::get('/master-soal-new', [App\Http\Controllers\MasterSoalNewController::class, 'index'])->name('master-soal-new.index');
    Route::get('/master-soal-new/create', [App\Http\Controllers\MasterSoalNewController::class, 'create'])->name('master-soal-new.create');
    Route::post('/master-soal-new', [App\Http\Controllers\MasterSoalNewController::class, 'store'])->name('master-soal-new.store');
    Route::get('/master-soal-new/{masterSoal}', [App\Http\Controllers\MasterSoalNewController::class, 'show'])->name('master-soal-new.show');
    Route::get('/master-soal-new/{masterSoal}/edit', [App\Http\Controllers\MasterSoalNewController::class, 'edit'])->name('master-soal-new.edit');
    Route::put('/master-soal-new/{masterSoal}', [App\Http\Controllers\MasterSoalNewController::class, 'update'])->name('master-soal-new.update');
    Route::delete('/master-soal-new/{masterSoal}', [App\Http\Controllers\MasterSoalNewController::class, 'destroy'])->name('master-soal-new.destroy');
    Route::patch('/master-soal-new/{masterSoal}/toggle-status', [App\Http\Controllers\MasterSoalNewController::class, 'toggleStatus'])->name('master-soal-new.toggle-status');
    Route::get('/master-soal-new/{masterSoal}/duplicate', [App\Http\Controllers\MasterSoalNewController::class, 'duplicate'])->name('master-soal-new.duplicate');
});

// Enroll Test Routes
Route::middleware(['auth'])->group(function () {
    // Admin routes
    Route::get('/enroll-test', [App\Http\Controllers\EnrollTestController::class, 'index'])->name('enroll-test.index');
    Route::get('/enroll-test/create', [App\Http\Controllers\EnrollTestController::class, 'create'])->name('enroll-test.create');
    Route::post('/enroll-test', [App\Http\Controllers\EnrollTestController::class, 'store'])->name('enroll-test.store');
    Route::get('/enroll-test/{enrollTest}', [App\Http\Controllers\EnrollTestController::class, 'show'])->name('enroll-test.show');
    Route::get('/enroll-test/{enrollTest}/edit', [App\Http\Controllers\EnrollTestController::class, 'edit'])->name('enroll-test.edit');
    Route::put('/enroll-test/{enrollTest}', [App\Http\Controllers\EnrollTestController::class, 'update'])->name('enroll-test.update');
    Route::delete('/enroll-test/{enrollTest}', [App\Http\Controllers\EnrollTestController::class, 'destroy'])->name('enroll-test.destroy');
    Route::post('/enroll-test/{enrollTest}/cancel', [App\Http\Controllers\EnrollTestController::class, 'cancel'])->name('enroll-test.cancel');
    Route::post('/enroll-test/{enrollTest}/expire', [App\Http\Controllers\EnrollTestController::class, 'expire'])->name('enroll-test.expire');
    
    // User routes
    Route::get('/my-tests', [App\Http\Controllers\EnrollTestController::class, 'myTests'])->name('enroll-test.my-tests');
    Route::post('/enroll-test/{enrollTest}/start', [App\Http\Controllers\EnrollTestController::class, 'startTest'])->name('enroll-test.start');
           Route::get('/enroll-test/{enrollTest}/take', [App\Http\Controllers\EnrollTestController::class, 'takeTest'])->name('enroll-test.take');
           Route::post('/enroll-test/{enrollTest}/next', [App\Http\Controllers\EnrollTestController::class, 'nextQuestion'])->name('enroll-test.next');
           Route::post('/enroll-test/{enrollTest}/submit', [App\Http\Controllers\EnrollTestController::class, 'submitTest'])->name('enroll-test.submit');
    Route::get('/test-result/{testResult}', [App\Http\Controllers\EnrollTestController::class, 'result'])->name('enroll-test.result');
    
    // Report routes
    Route::get('/enroll-test-report', [App\Http\Controllers\EnrollTestController::class, 'report'])->name('enroll-test.report');
    Route::post('/test-answer/{testAnswer}/update-essay-score', [App\Http\Controllers\EnrollTestController::class, 'updateEssayScore'])->name('enroll-test.update-essay-score');
    Route::post('/enroll-test/bulk-update-essay-scores', [App\Http\Controllers\EnrollTestController::class, 'bulkUpdateEssayScores'])->name('enroll-test.bulk-update-essay-scores');
    Route::post('/enroll-test/recalculate-all-scores', [App\Http\Controllers\EnrollTestController::class, 'recalculateAllScores'])->name('enroll-test.recalculate-all-scores');
});
Route::get('/sales-outlet-dashboard/outlet-daily-revenue', [App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletDailyRevenue'])->name('sales-outlet-dashboard.outlet-daily-revenue');
Route::get('/sales-outlet-dashboard/outlet-lunch-dinner-detail', [App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletLunchDinnerDetail'])->name('sales-outlet-dashboard.outlet-lunch-dinner-detail');
Route::get('/sales-outlet-dashboard/outlet-weekend-weekday-detail', [App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletWeekendWeekdayDetail'])->name('sales-outlet-dashboard.outlet-weekend-weekday-detail');
Route::get('/sales-outlet-dashboard/holidays', [App\Http\Controllers\SalesOutletDashboardController::class, 'getHolidays'])->name('sales-outlet-dashboard.holidays');
Route::get('/sales-outlet-dashboard/outlet-orders', [App\Http\Controllers\SalesOutletDashboardController::class, 'getOutletOrders'])->name('sales-outlet-dashboard.outlet-orders');
Route::get('/sales-outlet-dashboard/bank-promo-discount-transactions', [App\Http\Controllers\SalesOutletDashboardController::class, 'getBankPromoDiscountTransactions'])->name('sales-outlet-dashboard.bank-promo-discount-transactions');
Route::get('/sales-outlet-dashboard/export-bank-promo-discount-transactions', [App\Http\Controllers\SalesOutletDashboardController::class, 'exportBankPromoDiscountTransactions'])->name('sales-outlet-dashboard.export-bank-promo-discount-transactions');
Route::get('/sales-outlet-dashboard/non-promo-bank-discount-transactions', [App\Http\Controllers\SalesOutletDashboardController::class, 'getNonPromoBankDiscountTransactions'])->name('sales-outlet-dashboard.non-promo-bank-discount-transactions');
Route::get('/sales-outlet-dashboard/export-non-promo-bank-discount-transactions', [App\Http\Controllers\SalesOutletDashboardController::class, 'exportNonPromoBankDiscountTransactions'])->name('sales-outlet-dashboard.export-non-promo-bank-discount-transactions');
Route::get('/sales-outlet-dashboard/promo-usage-by-outlet', [App\Http\Controllers\SalesOutletDashboardController::class, 'getPromoUsageByOutlet'])->name('sales-outlet-dashboard.promo-usage-by-outlet');
Route::get('/sales-outlet-dashboard/ai/insight', [App\Http\Controllers\AIAnalyticsController::class, 'getAutoInsight'])->name('sales-outlet-dashboard.ai.insight');

// Marketing Dashboard - Customer Behavior Analysis & Strategy
Route::get('/marketing/dashboard', [App\Http\Controllers\MarketingDashboardController::class, 'index'])->name('marketing.dashboard');
Route::get('/api/marketing/behavior-analysis', [App\Http\Controllers\MarketingDashboardController::class, 'getBehaviorAnalysis'])->name('api.marketing.behavior-analysis');
Route::get('/api/marketing/strategies', [App\Http\Controllers\MarketingDashboardController::class, 'getStrategies'])->name('api.marketing.strategies');
Route::get('/api/marketing/rfm-segmentation', [App\Http\Controllers\MarketingDashboardController::class, 'getRFMSegmentation'])->name('api.marketing.rfm-segmentation');
Route::get('/api/marketing/rfm-detail', [App\Http\Controllers\MarketingDashboardController::class, 'getRFMDetail'])->name('api.marketing.rfm-detail');
Route::get('/api/marketing/churn-risk', [App\Http\Controllers\MarketingDashboardController::class, 'getChurnRisk'])->name('api.marketing.churn-risk');
Route::get('/api/marketing/product-preferences', [App\Http\Controllers\MarketingDashboardController::class, 'getProductPreferences'])->name('api.marketing.product-preferences');
Route::get('/api/marketing/time-patterns', [App\Http\Controllers\MarketingDashboardController::class, 'getTimePatterns'])->name('api.marketing.time-patterns');
Route::get('/api/marketing/promo-transactions', [App\Http\Controllers\MarketingDashboardController::class, 'getPromoTransactions'])->name('api.marketing.promo-transactions');
Route::get('/api/marketing/manual-discount-transactions', [App\Http\Controllers\MarketingDashboardController::class, 'getManualDiscountTransactions'])->name('api.marketing.manual-discount-transactions');
Route::get('/api/marketing/export-report', [App\Http\Controllers\MarketingDashboardController::class, 'exportReport'])->name('api.marketing.export-report');
Route::get('/api/marketing/customer-lifetime-value', [App\Http\Controllers\MarketingDashboardController::class, 'getCustomerLifetimeValue'])->name('api.marketing.customer-lifetime-value');
Route::get('/api/marketing/repeat-purchase-rate', [App\Http\Controllers\MarketingDashboardController::class, 'getRepeatPurchaseRate'])->name('api.marketing.repeat-purchase-rate');
Route::get('/api/marketing/average-days-between-orders', [App\Http\Controllers\MarketingDashboardController::class, 'getAverageDaysBetweenOrders'])->name('api.marketing.average-days-between-orders');
Route::get('/api/marketing/basket-analysis', [App\Http\Controllers\MarketingDashboardController::class, 'getBasketAnalysis'])->name('api.marketing.basket-analysis');
Route::get('/api/marketing/peak-hours-day-analysis', [App\Http\Controllers\MarketingDashboardController::class, 'getPeakHoursDayAnalysis'])->name('api.marketing.peak-hours-day-analysis');
Route::get('/api/marketing/customer-acquisition-trends', [App\Http\Controllers\MarketingDashboardController::class, 'getCustomerAcquisitionTrends'])->name('api.marketing.customer-acquisition-trends');
Route::get('/api/marketing/analysis-by-region', [App\Http\Controllers\MarketingDashboardController::class, 'getAnalysisByRegion'])->name('api.marketing.analysis-by-region');
Route::get('/api/marketing/analysis-by-outlet', [App\Http\Controllers\MarketingDashboardController::class, 'getAnalysisByOutlet'])->name('api.marketing.analysis-by-outlet');
// POST route untuk ask question - HARUS di atas GET handler untuk prioritas
Route::post('/sales-outlet-dashboard/ai/ask', [App\Http\Controllers\AIAnalyticsController::class, 'askQuestion'])->name('sales-outlet-dashboard.ai.ask');
// GET routes untuk chat history - HARUS di atas GET handler untuk /ai/ask
Route::get('/sales-outlet-dashboard/ai/chat-history', [App\Http\Controllers\AIAnalyticsController::class, 'getChatHistory'])->name('sales-outlet-dashboard.ai.chat-history');
Route::get('/sales-outlet-dashboard/ai/all-chat-history', [App\Http\Controllers\AIAnalyticsController::class, 'getAllChatHistory'])->name('sales-outlet-dashboard.ai.all-chat-history');
Route::delete('/sales-outlet-dashboard/ai/chat-history', [App\Http\Controllers\AIAnalyticsController::class, 'clearChatHistory'])->name('sales-outlet-dashboard.ai.clear-chat-history');
// Handle GET request untuk route ask (HARUS di bawah route chat-history untuk menghindari konflik)
// Hanya handle jika benar-benar GET request ke /ai/ask (bukan /ai/chat-history)
Route::get('/sales-outlet-dashboard/ai/ask', function(\Illuminate\Http\Request $request) {
    // Log untuk investigasi root cause redirect
    \Illuminate\Support\Facades\Log::warning('AI Analytics: GET route handler called - Investigating POST to GET redirect', [
        'request_method' => $request->method(),
        'server_request_method' => $_SERVER['REQUEST_METHOD'] ?? 'NOT_SET',
        'http_method_override' => $request->header('X-HTTP-Method-Override'),
        'all_headers' => $request->headers->all(),
        'server_vars' => [
            'REQUEST_URI' => $_SERVER['REQUEST_URI'] ?? null,
            'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'] ?? null,
            'HTTP_X_HTTP_METHOD_OVERRIDE' => $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? null,
            'REDIRECT_STATUS' => $_SERVER['REDIRECT_STATUS'] ?? null,
            'REDIRECT_URL' => $_SERVER['REDIRECT_URL'] ?? null,
        ]
    ]);
    
    // Cek apakah ini sebenarnya POST request yang di-redirect menjadi GET
    $hasPostHeaders = $request->header('content-type') === 'application/json' || 
                      $request->header('x-csrf-token') !== null ||
                      ($request->header('content-length') !== null && (int)$request->header('content-length') > 0);
    
    // Untuk GET request, Laravel tidak membaca body secara default
    // Kita perlu membaca dari php://input secara manual
    // PENTING: php://input hanya bisa dibaca sekali! Baca sekali dan simpan.
    $bodyContent = '';
    $contentLength = (int)$request->header('content-length', 0);
    
    // Baca php://input SEKALI dan simpan (jangan baca lagi untuk logging!)
    $phpInputContent = '';
    if ($contentLength > 0) {
        // Baca php://input sekali saja
        $phpInputContent = file_get_contents('php://input');
    }
    
    if ($contentLength > 0) {
        // Coba beberapa cara untuk membaca body
        // 1. Coba dari request->getContent() dulu (untuk POST yang di-redirect)
        $bodyContent = $request->getContent();
        
        // 2. Jika kosong, gunakan php://input yang sudah dibaca
        if (empty($bodyContent) && !empty($phpInputContent)) {
            $bodyContent = $phpInputContent;
        }
        
        // 3. Jika masih kosong, coba dari $_POST (jika ada)
        if (empty($bodyContent) && !empty($_POST)) {
            $bodyContent = json_encode($_POST);
        }
        
        // Log menggunakan nilai yang sudah disimpan (jangan baca php://input lagi!)
        \Illuminate\Support\Facades\Log::info('AI Analytics: Body reading attempt', [
            'content_length_header' => $contentLength,
            'getContent_length' => strlen($request->getContent()),
            'php_input_length' => strlen($phpInputContent),
            'final_body_length' => strlen($bodyContent),
            'has_POST' => !empty($_POST),
            'body_preview' => substr($bodyContent, 0, 200)
        ]);
    }
    
    $hasBody = !empty($bodyContent) || $request->has('question');
    
    \Illuminate\Support\Facades\Log::warning('AI Analytics: GET request detected to /ai/ask', [
        'url' => $request->fullUrl(),
        'path' => $request->path(),
        'method' => $request->method(),
        'has_body' => $hasBody,
        'has_post_headers' => $hasPostHeaders,
        'content_type' => $request->header('content-type'),
        'content_length' => $request->header('content-length'),
        'body_length' => strlen($bodyContent),
        'has_csrf_token' => $request->header('x-csrf-token') !== null,
        'referer' => $request->header('referer'),
        'ip' => $request->ip(),
        'user_agent' => $request->userAgent(),
        'query_params' => $request->query(),
        'body_preview' => substr($bodyContent, 0, 100)
    ]);
    
    // WORKAROUND: Jika ada body atau POST headers, kemungkinan ini POST yang di-redirect
    // Forward ke controller POST sebagai workaround
    if ($hasBody || $hasPostHeaders) {
        \Illuminate\Support\Facades\Log::warning('AI Analytics: POST request was redirected to GET - Forwarding to POST handler', [
            'original_method' => 'POST (detected from headers)',
            'received_method' => 'GET',
            'body_length' => strlen($bodyContent),
            'body_content' => $bodyContent
        ]);
        
        // Parse body jika ada
        $bodyData = null;
        if (!empty($bodyContent)) {
            $bodyData = json_decode($bodyContent, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                \Illuminate\Support\Facades\Log::error('AI Analytics: Failed to parse JSON body', [
                    'json_error' => json_last_error_msg(),
                    'body_preview' => substr($bodyContent, 0, 200)
                ]);
            }
        }
        
        // Jika body data berhasil di-parse, merge ke request
        if ($bodyData && is_array($bodyData)) {
            // Merge body data ke request menggunakan merge() dan juga set langsung
            foreach ($bodyData as $key => $value) {
                $request->merge([$key => $value]);
                // Juga set langsung ke request untuk memastikan
                $request->request->set($key, $value);
            }
            
            \Illuminate\Support\Facades\Log::info('AI Analytics: Parsed and merged body data', [
                'keys' => array_keys($bodyData),
                'has_question' => isset($bodyData['question']),
                'question_preview' => isset($bodyData['question']) ? substr($bodyData['question'], 0, 50) : null,
                'request_has_question' => $request->has('question'),
                'request_get_question' => $request->get('question', 'NOT_FOUND')
            ]);
        } else {
            \Illuminate\Support\Facades\Log::warning('AI Analytics: Body data is empty or invalid', [
                'body_length' => strlen($bodyContent),
                'body_preview' => substr($bodyContent, 0, 200),
                'parsed_data' => $bodyData,
                'content_length_header' => $request->header('content-length')
            ]);
        }
        
        // Jika body data ada, buat request baru dengan method POST
        if ($bodyData && is_array($bodyData) && isset($bodyData['question'])) {
            // Pastikan bodyContent adalah JSON string yang valid
            if (empty($bodyContent) || !json_decode($bodyContent, true)) {
                $bodyContent = json_encode($bodyData);
            }
            
            // Buat request baru dengan method POST dan data dari body
            $newRequest = \Illuminate\Http\Request::create(
                $request->url(),
                'POST',
                $bodyData, // parameters - ini akan masuk ke request->request
                $request->cookies->all(),
                $request->files->all(),
                $request->server->all(),
                $bodyContent // content (raw body) - ini untuk JSON parsing
            );
            
            // Copy headers penting
            $newRequest->headers->replace($request->headers->all());
            $newRequest->headers->set('Content-Type', 'application/json');
            
            // Set method secara eksplisit
            $newRequest->setMethod('POST');
            
            // Pastikan data juga di-set ke request->request secara eksplisit
            foreach ($bodyData as $key => $value) {
                $newRequest->request->set($key, $value);
                $newRequest->merge([$key => $value]);
            }
            
            \Illuminate\Support\Facades\Log::info('AI Analytics: Created new POST request', [
                'method' => $newRequest->method(),
                'has_question' => $newRequest->has('question'),
                'question_value' => $newRequest->get('question', 'NOT_FOUND'),
                'question_in_request' => $newRequest->request->has('question') ? substr($newRequest->request->get('question'), 0, 50) : 'NOT_IN_REQUEST',
                'all_keys' => array_keys($newRequest->all()),
                'request_keys' => array_keys($newRequest->request->all()),
                'body_content_preview' => substr($bodyContent, 0, 200)
            ]);
            
            // Forward ke controller dengan request baru
            $controller = app(\App\Http\Controllers\AIAnalyticsController::class);
            return $controller->askQuestion($newRequest);
        } else {
            // Body data tidak bisa dibaca - kemungkinan body hilang saat redirect
            \Illuminate\Support\Facades\Log::error('AI Analytics: Body data invalid or empty - Cannot read request body', [
                'body_data' => $bodyData,
                'has_question_in_body' => isset($bodyData['question']),
                'body_content_length' => strlen($bodyContent),
                'content_length_header' => $contentLength,
                'php_input_available' => !empty($phpInputContent),
                'possible_cause' => 'POST request was redirected to GET and body was lost. Check middleware or server configuration.',
                'query_params' => $request->query(),
                'all_request_data' => $request->all()
            ]);
            
            // Coba ambil dari query parameters sebagai last resort (tidak ideal tapi bisa membantu debug)
            $questionFromQuery = $request->query('question');
            
            if ($questionFromQuery) {
                \Illuminate\Support\Facades\Log::warning('AI Analytics: Using question from query parameters (fallback)', [
                    'question_preview' => substr($questionFromQuery, 0, 50)
                ]);
                
                $request->merge(['question' => $questionFromQuery]);
                $request->request->set('question', $questionFromQuery);
                
                $controller = app(\App\Http\Controllers\AIAnalyticsController::class);
                $request->setMethod('POST');
                return $controller->askQuestion($request);
            }
            
            // Jika tidak ada data sama sekali, return error yang jelas
            return response()->json([
                'success' => false,
                'message' => 'Request body tidak dapat dibaca. POST request mungkin di-redirect menjadi GET dan body hilang. Silakan coba lagi atau hubungi administrator.',
                'debug_info' => [
                    'received_method' => $request->method(),
                    'content_length_header' => $contentLength,
                    'body_length' => strlen($bodyContent),
                    'has_post_headers' => $hasPostHeaders
                ]
            ], 400);
        }
    }
    
    return response()->json([
        'success' => false,
        'message' => 'Method GET tidak didukung untuk endpoint ini. Silakan gunakan POST method untuk mengirim pertanyaan. Pastikan request menggunakan method POST. Jika Anda menggunakan POST, kemungkinan ada redirect yang mengubah method menjadi GET.',
        'debug_info' => [
            'received_method' => $request->method(),
            'has_body' => $hasBody,
            'has_post_headers' => $hasPostHeaders,
            'content_type' => $request->header('content-type')
        ]
    ], 405);
})->name('sales-outlet-dashboard.ai.ask.get');
Route::get('/sales-outlet-dashboard/ai/usage-statistics', [App\Http\Controllers\AIAnalyticsController::class, 'getUsageStatistics'])->name('sales-outlet-dashboard.ai.usage-statistics');
Route::delete('/retail-warehouse-sale/{id}', [App\Http\Controllers\RetailWarehouseSaleController::class, 'destroy'])->name('retail-warehouse-sale.destroy');
Route::post('/retail-warehouse-sale/search-items', [App\Http\Controllers\RetailWarehouseSaleController::class, 'searchItems'])->name('retail-warehouse-sale.search-items');
Route::post('/retail-warehouse-sale/search-items-by-name', [App\Http\Controllers\RetailWarehouseSaleController::class, 'searchItemsByName'])->name('retail-warehouse-sale.search-items-by-name');
Route::post('/retail-warehouse-sale/search-customers', [App\Http\Controllers\RetailWarehouseSaleController::class, 'searchCustomers'])->name('retail-warehouse-sale.search-customers');
Route::post('/retail-warehouse-sale/store-customer', [App\Http\Controllers\RetailWarehouseSaleController::class, 'storeCustomer'])->name('retail-warehouse-sale.store-customer');
Route::get('/api/retail-warehouse-sale/item-price', [App\Http\Controllers\RetailWarehouseSaleController::class, 'getItemPrice']);

Route::get('/report-invoice-outlet', [App\Http\Controllers\OutletPaymentController::class, 'reportInvoiceOutlet'])->name('report-invoice-outlet');
Route::get('/report-invoice-outlet/export', [App\Http\Controllers\OutletPaymentController::class, 'exportInvoiceOutlet'])->name('report-invoice-outlet.export');

Route::post('/stock-cut/order-items', [\App\Http\Controllers\StockCutController::class, 'potongStockOrderItems']);
Route::post('/stock-cut/engineering', [\App\Http\Controllers\StockCutController::class, 'engineering']);
Route::post('/stock-cut/check-status', [\App\Http\Controllers\StockCutController::class, 'checkStockCutStatus']);
Route::post('/stock-cut/cek-kebutuhan', [\App\Http\Controllers\StockCutController::class, 'cekKebutuhanStockV2']);
Route::post('/stock-cut/dispatch', [\App\Http\Controllers\StockCutController::class, 'dispatchStockCut']);
Route::post('/stock-cut/status', [\App\Http\Controllers\StockCutController::class, 'status']);
Route::post('/stock-cut/fix-data', [\App\Http\Controllers\StockCutController::class, 'fixStockCutData']);

Route::get('/stock-cut', function () {
    return Inertia::render('StockCut');
})->middleware(['auth', 'verified'])->name('stock-cut.index');

Route::get('/stock-cut/menu-cost', function () {
    return Inertia::render('StockCut/MenuCost');
})->middleware(['auth', 'verified'])->name('stock-cut.menu-cost');

Route::get('/stock-cut/variance-report', function () {
    return Inertia::render('StockCut/VarianceReport');
})->middleware(['auth', 'verified'])->name('stock-cut.variance-report');

Route::get('/api/stock-cut/logs', [\App\Http\Controllers\StockCutController::class, 'getLogs']);
Route::get('/api/stock-cut/variance-report', [\App\Http\Controllers\StockCutController::class, 'getVarianceReport']);
Route::post('/api/stock-cut/variance-report/{id}/adjust', [\App\Http\Controllers\StockCutController::class, 'adjustVariance']);
Route::post('/api/stock-cut/variance-report/{id}/rollback-adjust', [\App\Http\Controllers\StockCutController::class, 'rollbackVarianceAdjust']);
Route::post('/api/stock-cut/variance-report/bulk-adjust', [\App\Http\Controllers\StockCutController::class, 'bulkAdjustVariance']);
Route::post('/api/stock-cut/variance-report/bulk-rollback-adjust', [\App\Http\Controllers\StockCutController::class, 'bulkRollbackVarianceAdjust']);
Route::post('/api/stock-cut/variance-report/normalize-negative-stocks', [\App\Http\Controllers\StockCutController::class, 'normalizeNegativeOutletStocks']);
Route::delete('/stock-cut/{id}', [\App\Http\Controllers\StockCutController::class, 'rollback']);
Route::get('/api/stock-cut/menu-cost', [\App\Http\Controllers\StockCutController::class, 'calculateMenuCost']);
Route::get('/stock-cut/recipe-checker', [\App\Http\Controllers\RecipeCheckerController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('stock-cut.recipe-checker');
Route::get('/api/stock-cut/recipe-checker/search-materials', [\App\Http\Controllers\RecipeCheckerController::class, 'searchMaterials'])
    ->middleware(['auth', 'verified']);
Route::get('/api/stock-cut/recipe-checker/search-targets', [\App\Http\Controllers\RecipeCheckerController::class, 'searchTargets'])
    ->middleware(['auth', 'verified']);
Route::get('/api/stock-cut/recipe-checker/search-outlets', [\App\Http\Controllers\RecipeCheckerController::class, 'searchOutlets'])
    ->middleware(['auth', 'verified']);
Route::get('/api/stock-cut/recipe-checker/search-menus', [\App\Http\Controllers\RecipeCheckerController::class, 'searchMenus'])
    ->middleware(['auth', 'verified']);
Route::get('/api/stock-cut/recipe-checker/by-material', [\App\Http\Controllers\RecipeCheckerController::class, 'checkByMaterial'])
    ->middleware(['auth', 'verified']);
Route::get('/api/stock-cut/recipe-checker/by-target', [\App\Http\Controllers\RecipeCheckerController::class, 'checkByTarget'])
    ->middleware(['auth', 'verified']);
Route::get('/api/stock-cut/recipe-checker/menu-availability', [\App\Http\Controllers\RecipeCheckerController::class, 'checkMenuAvailability'])
    ->middleware(['auth', 'verified']);

Route::get('/stock-cut/form', function () {
    $user = auth()->user();
    
    // Ambil data outlet untuk dropdown
    // Jika user id_outlet != 1, hanya ambil outlet user sendiri
    $outletsQuery = \App\Models\Outlet::select('id_outlet', 'nama_outlet');
    
    if ($user && $user->id_outlet && $user->id_outlet != 1) {
        $outletsQuery->where('id_outlet', $user->id_outlet);
    }
    
    $outlets = $outletsQuery->get()
        ->map(function($o) {
            return [
                'id' => $o->id_outlet,
                'name' => $o->nama_outlet,
            ];
        });
    
    // Ambil outlet_name dari tabel outlet jika user punya id_outlet
    $outletName = '';
    if ($user && $user->id_outlet) {
        $outlet = \App\Models\Outlet::where('id_outlet', $user->id_outlet)->first();
        $outletName = $outlet ? $outlet->nama_outlet : '';
    }
    
    return Inertia::render('StockCut/Form', [
        'outlets' => $outlets,
        'user' => [
            'id_outlet' => $user->id_outlet ?? null,
            'outlet_name' => $outletName
        ]
    ]);
})->middleware(['auth'])->name('stock-cut.form');

// Route API untuk data dashboard outlet
Route::get('/api/outlet-dashboard', [\App\Http\Controllers\OutletDashboardController::class, 'index']);
Route::get('/api/outlet-dashboard/rolling-forecast', [\App\Http\Controllers\OutletDashboardController::class, 'rollingForecast']);
// Route page inertia untuk dashboard outlet
Route::get('/outlet-dashboard', function () {
    return Inertia::render('OutletDashboard');
});

Route::get('/report-sales-simple', function () {
    return Inertia::render('Report/ReportSalesSimple');
})->middleware(['auth']);

Route::get('/report-daily-outlet-revenue', function () {
    return Inertia::render('Report/ReportDailyOutletRevenue');
})->middleware(['auth']);

Route::get('/report-weekly-outlet-fb-revenue', function () {
    return Inertia::render('Report/ReportWeeklyOutletFbRevenue');
})->middleware(['auth']);

Route::get('/report-daily-revenue-forecast', function () {
    return Inertia::render('Report/ReportDailyRevenueForecast');
})->middleware(['auth']);

Route::get('/report-monthly-fb-revenue-performance', function () {
    return Inertia::render('Report/ReportMonthlyFbRevenuePerformance');
})->middleware(['auth']);

// Report JSON APIs must live on web routes (session auth). api.php auth:web returns 401 for SPA.
Route::middleware(['auth'])->group(function () {
    Route::get('/api/report/daily-outlet-revenue', [\App\Http\Controllers\ReportDailyOutletRevenueController::class, 'index']);
    Route::get('/api/report/daily-outlet-revenue/export', [\App\Http\Controllers\ReportDailyOutletRevenueController::class, 'exportExcel']);
    Route::get('/api/report/weekly-outlet-fb-revenue', [\App\Http\Controllers\ReportWeeklyOutletFbRevenueController3::class, 'index']);
    Route::post('/api/report/weekly-outlet-fb-revenue/budget', [\App\Http\Controllers\ReportWeeklyOutletFbRevenueController3::class, 'storeBudget']);
    Route::get('/api/report/daily-revenue-forecast', [\App\Http\Controllers\ReportDailyRevenueForecastController::class, 'index']);
    Route::post('/api/report/daily-revenue-forecast/settings', [\App\Http\Controllers\ReportDailyRevenueForecastController::class, 'storeForecastSettings']);
    Route::get('/api/report/monthly-fb-revenue-performance', [\App\Http\Controllers\ReportMonthlyFbRevenuePerformanceController::class, 'index']);
});

Route::get('/api/report/sales-simple', [\App\Http\Controllers\Report\SalesReportController::class, 'reportSalesSimple']);
Route::get('/api/outlet-expenses', [App\Http\Controllers\Report\EngineeringReportController::class, 'apiOutletExpenses']);
Route::get('/api/reservations/dp-summary', [\App\Http\Controllers\ReservationController::class, 'apiDpSummary']);

Route::get('/api/my-outlet-qr', [\App\Http\Controllers\Report\ReportHelperController::class, 'myOutletQr']);

// API untuk item engineering
Route::get('/api/report/item-engineering', [\App\Http\Controllers\Report\EngineeringReportController::class, 'reportItemEngineering']);
Route::get('/api/report/item-engineering-breakdown', [\App\Http\Controllers\Report\EngineeringReportController::class, 'reportItemEngineeringBreakdown']);
Route::get('/api/report/outlet-revenue-recap', [\App\Http\Controllers\Report\OutletRevenueRecapController::class, 'report']);
Route::get('/api/report/fb-product-calibration', [\App\Http\Controllers\Report\FbProductCalibrationReportController::class, 'report']);
Route::get('/report/fb-product-calibration/export', [\App\Http\Controllers\Report\FbProductCalibrationReportController::class, 'export'])
    ->middleware(['auth'])
    ->name('report.fb-product-calibration.export');
Route::get('/report/fb-product-calibration', [\App\Http\Controllers\Report\FbProductCalibrationReportController::class, 'index'])->middleware(['auth']);

Route::get('/api/report/npd-service-calibration', [\App\Http\Controllers\Report\NpdServiceCalibrationReportController::class, 'report']);
Route::get('/report/npd-service-calibration/export', [\App\Http\Controllers\Report\NpdServiceCalibrationReportController::class, 'export'])
    ->middleware(['auth'])
    ->name('report.npd-service-calibration.export');
Route::get('/report/npd-service-calibration', [\App\Http\Controllers\Report\NpdServiceCalibrationReportController::class, 'index'])->middleware(['auth']);

Route::get('/api/report/npd-plan-report', [\App\Http\Controllers\Report\NpdPlanReportReportController::class, 'report']);
Route::get('/report/npd-plan-report/export', [\App\Http\Controllers\Report\NpdPlanReportReportController::class, 'export'])
    ->middleware(['auth'])
    ->name('report.npd-plan-report.export');
Route::get('/report/npd-plan-report', [\App\Http\Controllers\Report\NpdPlanReportReportController::class, 'index'])
    ->middleware(['auth'])
    ->name('report.npd-plan-report.index');
Route::get('/api/report/competitor-benchmark-report', [\App\Http\Controllers\Report\CompetitorBenchmarkReportReportController::class, 'report']);
Route::get('/report/competitor-benchmark-report/export', [\App\Http\Controllers\Report\CompetitorBenchmarkReportReportController::class, 'export'])
    ->middleware(['auth'])
    ->name('report.competitor-benchmark-report.export');
Route::get('/report/competitor-benchmark-report', [\App\Http\Controllers\Report\CompetitorBenchmarkReportReportController::class, 'index'])
    ->middleware(['auth'])
    ->name('report.competitor-benchmark-report.index');
Route::get('/report/outlet-revenue-recap/export', [\App\Http\Controllers\Report\OutletRevenueRecapController::class, 'export'])
    ->middleware(['auth'])
    ->name('report.outlet-revenue-recap.export');
Route::get('/report/outlet-revenue-recap', [\App\Http\Controllers\Report\OutletRevenueRecapController::class, 'index'])->middleware(['auth']);
// Web route untuk halaman
Route::get('/item-engineering', function () {
    return Inertia::render('Report/ItemEngineering');
})->middleware(['auth']);
Route::get('/item-engineering-breakdown', function () {
    return Inertia::render('Report/ItemEngineeringBreakdown');
})->middleware(['auth']);

Route::get('/report/product-sales-pivot', [\App\Http\Controllers\Report\ProductSalesPivotReportController::class, 'index'])
    ->middleware(['auth'])
    ->name('report.product-sales-pivot.index');
Route::get('/api/report/product-sales-pivot', [\App\Http\Controllers\Report\ProductSalesPivotReportController::class, 'report'])
    ->middleware(['auth'])
    ->name('report.product-sales-pivot.data');
Route::get('/api/report/product-sales-pivot/products', [\App\Http\Controllers\Report\ProductSalesPivotReportController::class, 'productOptions'])
    ->middleware(['auth'])
    ->name('report.product-sales-pivot.products');
Route::get('/report/product-sales-pivot/export', [\App\Http\Controllers\Report\ProductSalesPivotReportController::class, 'export'])
    ->middleware(['auth'])
    ->name('report.product-sales-pivot.export');

    // Attendance Report per Outlet (summary)
    Route::get('/attendance-report/outlet-summary', [AttendanceReportController::class, 'outletSummary'])->name('attendance-report.outlet-summary');
    Route::get('/attendance-report/outlet-summary/export', [AttendanceReportController::class, 'exportOutletSummary'])->name('attendance-report.outlet-summary.export');

Route::get('/users/dropdown-data', [UserController::class, 'getDropdownData'])->name('users.dropdown-data');

// Export route must be before resource route to avoid conflicts
Route::middleware(['auth'])->group(function () {
    Route::get('users/export', [UserController::class, 'export'])->name('users.export');
    Route::get('users/leave-balance-report', [EmployeeLeaveBalanceReportController::class, 'index'])->name('users.leave-balance-report');
    Route::get('users/leave-balance-report/export', [EmployeeLeaveBalanceReportController::class, 'export'])->name('users.leave-balance-report.export');
    Route::get('users/leave-transaction-report', [LeaveTransactionReportController::class, 'index'])->name('users.leave-transaction-report');
});

Route::resource('users', UserController::class);
Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
Route::post('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
Route::get('/external-report-users', [\App\Http\Controllers\ExternalReportUserController::class, 'index'])->name('external-report-users.index');
Route::get('/external-report-users/create', [\App\Http\Controllers\ExternalReportUserController::class, 'create'])->name('external-report-users.create');
Route::post('/external-report-users', [\App\Http\Controllers\ExternalReportUserController::class, 'store'])->name('external-report-users.store');

// API routes for user saldo management
Route::middleware(['auth'])->group(function () {
    Route::post('/api/users/{userId}/update-saldo', [UserController::class, 'updateSaldo'])->name('api.users.update-saldo');
    Route::get('/api/users/{userId}/extra-off-balance', [UserController::class, 'getExtraOffBalance'])->name('api.users.extra-off-balance');
    Route::get('/api/users/{userId}/public-holiday-balance', [UserController::class, 'getPublicHolidayBalance'])->name('api.users.public-holiday-balance');
});

// QA Categories Routes
Route::resource('qa-categories', \App\Http\Controllers\QaCategoryController::class);
Route::patch('qa-categories/{qaCategory}/toggle-status', [\App\Http\Controllers\QaCategoryController::class, 'toggleStatus'])->name('qa-categories.toggle-status');

// QA Parameters Routes
Route::resource('qa-parameters', \App\Http\Controllers\QaParameterController::class);
Route::patch('qa-parameters/{qaParameter}/toggle-status', [\App\Http\Controllers\QaParameterController::class, 'toggleStatus'])->name('qa-parameters.toggle-status');

// QA Guidance Routes
Route::resource('qa-guidances', \App\Http\Controllers\QaGuidanceController::class);
Route::patch('qa-guidances/{qaGuidance}/toggle-status', [\App\Http\Controllers\QaGuidanceController::class, 'toggleStatus'])->name('qa-guidances.toggle-status');

// QA2 Template Routes
Route::get('qa2-templates', [\App\Http\Controllers\Qa2TemplateController::class, 'index'])->name('qa2-templates.index');
Route::get('qa2-templates/create', [\App\Http\Controllers\Qa2TemplateController::class, 'create'])->name('qa2-templates.create');
Route::post('qa2-templates', [\App\Http\Controllers\Qa2TemplateController::class, 'store'])->name('qa2-templates.store');
Route::get('qa2-templates/{id}/edit', [\App\Http\Controllers\Qa2TemplateController::class, 'edit'])->name('qa2-templates.edit');
Route::put('qa2-templates/{id}', [\App\Http\Controllers\Qa2TemplateController::class, 'update'])->name('qa2-templates.update');
Route::delete('qa2-templates/{id}', [\App\Http\Controllers\Qa2TemplateController::class, 'destroy'])->name('qa2-templates.destroy');
Route::patch('qa2-templates/{id}/toggle-status', [\App\Http\Controllers\Qa2TemplateController::class, 'toggleStatus'])->name('qa2-templates.toggle-status');

// QA2 Category Routes
Route::get('qa2-categories', [\App\Http\Controllers\Qa2CategoryController::class, 'index'])->name('qa2-categories.index');
Route::get('qa2-categories/create', [\App\Http\Controllers\Qa2CategoryController::class, 'create'])->name('qa2-categories.create');
Route::post('qa2-categories', [\App\Http\Controllers\Qa2CategoryController::class, 'store'])->name('qa2-categories.store');
Route::get('qa2-categories/{id}/edit', [\App\Http\Controllers\Qa2CategoryController::class, 'edit'])->name('qa2-categories.edit');
Route::put('qa2-categories/{id}', [\App\Http\Controllers\Qa2CategoryController::class, 'update'])->name('qa2-categories.update');
Route::delete('qa2-categories/{id}', [\App\Http\Controllers\Qa2CategoryController::class, 'destroy'])->name('qa2-categories.destroy');
Route::patch('qa2-categories/{id}/toggle-status', [\App\Http\Controllers\Qa2CategoryController::class, 'toggleStatus'])->name('qa2-categories.toggle-status');

// QA2 Subcategory Routes
Route::get('qa2-subcategories', [\App\Http\Controllers\Qa2SubcategoryController::class, 'index'])->name('qa2-subcategories.index');
Route::get('qa2-subcategories/create', [\App\Http\Controllers\Qa2SubcategoryController::class, 'create'])->name('qa2-subcategories.create');
Route::post('qa2-subcategories', [\App\Http\Controllers\Qa2SubcategoryController::class, 'store'])->name('qa2-subcategories.store');
Route::get('qa2-subcategories/{id}/edit', [\App\Http\Controllers\Qa2SubcategoryController::class, 'edit'])->name('qa2-subcategories.edit');
Route::put('qa2-subcategories/{id}', [\App\Http\Controllers\Qa2SubcategoryController::class, 'update'])->name('qa2-subcategories.update');
Route::delete('qa2-subcategories/{id}', [\App\Http\Controllers\Qa2SubcategoryController::class, 'destroy'])->name('qa2-subcategories.destroy');
Route::patch('qa2-subcategories/{id}/toggle-status', [\App\Http\Controllers\Qa2SubcategoryController::class, 'toggleStatus'])->name('qa2-subcategories.toggle-status');

// QA2 Parameter Routes
Route::get('qa2-parameters', [\App\Http\Controllers\Qa2ParameterController::class, 'index'])->name('qa2-parameters.index');
Route::get('qa2-parameters/create', [\App\Http\Controllers\Qa2ParameterController::class, 'create'])->name('qa2-parameters.create');
Route::post('qa2-parameters', [\App\Http\Controllers\Qa2ParameterController::class, 'store'])->name('qa2-parameters.store');
Route::get('qa2-parameters/{id}/edit', [\App\Http\Controllers\Qa2ParameterController::class, 'edit'])->name('qa2-parameters.edit');
Route::put('qa2-parameters/{id}', [\App\Http\Controllers\Qa2ParameterController::class, 'update'])->name('qa2-parameters.update');
Route::delete('qa2-parameters/{id}', [\App\Http\Controllers\Qa2ParameterController::class, 'destroy'])->name('qa2-parameters.destroy');
Route::patch('qa2-parameters/{id}/toggle-status', [\App\Http\Controllers\Qa2ParameterController::class, 'toggleStatus'])->name('qa2-parameters.toggle-status');

// QA2 Audit Routes
Route::get('qa2-audits', [\App\Http\Controllers\Qa2AuditController::class, 'index'])->name('qa2-audits.index');
Route::get('qa2-audits/report-summary', [\App\Http\Controllers\Qa2AuditController::class, 'reportSummary'])->name('qa2-audits.report-summary');
Route::get('qa2-audits/report-summary/export', [\App\Http\Controllers\Qa2AuditController::class, 'exportReportSummary'])->name('qa2-audits.report-summary.export');
Route::get('qa2-audits/report-nc-detail', [\App\Http\Controllers\Qa2AuditController::class, 'reportNcDetail'])->name('qa2-audits.report-nc-detail');
Route::get('qa2-audits/report-nc-detail/export', [\App\Http\Controllers\Qa2AuditController::class, 'exportReportNcDetail'])->name('qa2-audits.report-nc-detail.export');
Route::get('qa2-audits/report-nc-dashboard', [\App\Http\Controllers\Qa2AuditController::class, 'reportNcDashboard'])->name('qa2-audits.report-nc-dashboard');
Route::get('qa2-audits/report-nc-dashboard/export', [\App\Http\Controllers\Qa2AuditController::class, 'exportReportNcDashboard'])->name('qa2-audits.report-nc-dashboard.export');
Route::get('qa2-audits/report-nc-dashboard/export-detail', [\App\Http\Controllers\Qa2AuditController::class, 'exportReportNcDashboardDetail'])->name('qa2-audits.report-nc-dashboard.export-detail');
Route::get('qa2-audits/create', [\App\Http\Controllers\Qa2AuditController::class, 'create'])->name('qa2-audits.create');
Route::post('qa2-audits', [\App\Http\Controllers\Qa2AuditController::class, 'store'])->name('qa2-audits.store');
Route::get('qa2-audits/{id}/edit', [\App\Http\Controllers\Qa2AuditController::class, 'edit'])->name('qa2-audits.edit');
Route::get('qa2-audits/{id}/pdf', [\App\Http\Controllers\Qa2AuditController::class, 'downloadPdf'])->name('qa2-audits.pdf');
Route::post('qa2-audits/{id}/share-link', [\App\Http\Controllers\Qa2AuditController::class, 'generateShareLink'])->name('qa2-audits.share-link');
Route::post('qa2-audits/{id}/save-draft', [\App\Http\Controllers\Qa2AuditController::class, 'saveDraft'])->name('qa2-audits.save-draft');
Route::post('qa2-audits/{id}/update-auditees', [\App\Http\Controllers\Qa2AuditController::class, 'updateAuditees'])->name('qa2-audits.update-auditees');
Route::post('qa2-audits/{id}/submit', [\App\Http\Controllers\Qa2AuditController::class, 'submit'])->name('qa2-audits.submit');
Route::post('qa2-audits/{id}/items/{itemId}/media', [\App\Http\Controllers\Qa2AuditController::class, 'uploadItemMedia'])->name('qa2-audits.items.upload-media');
Route::delete('qa2-audits/{id}/items/{itemId}/media/{mediaId}', [\App\Http\Controllers\Qa2AuditController::class, 'deleteItemMedia'])->name('qa2-audits.items.delete-media');
Route::post('qa2-audits/{id}/save-cap', [\App\Http\Controllers\Qa2AuditController::class, 'saveCap'])->name('qa2-audits.save-cap');
Route::post('qa2-audits/{id}/submit-cap', [\App\Http\Controllers\Qa2AuditController::class, 'submitCapForApproval'])->name('qa2-audits.submit-cap');
Route::get('qa2-audits/cap-approvals/pending', [\App\Http\Controllers\Qa2AuditController::class, 'getPendingCapApprovals'])->name('qa2-audits.cap-approvals.pending');
Route::get('api/qa2-audits/{id}/cap-approval-details', [\App\Http\Controllers\Qa2AuditController::class, 'getCapApprovalDetails'])->name('qa2-audits.cap-approval-details');
Route::post('qa2-audits/{id}/cap-approve', [\App\Http\Controllers\Qa2AuditController::class, 'approveCap'])->name('qa2-audits.cap-approve');
Route::post('qa2-audits/{id}/cap-reject', [\App\Http\Controllers\Qa2AuditController::class, 'rejectCap'])->name('qa2-audits.cap-reject');
Route::post('qa2-audits/{id}/caps/{capId}/media', [\App\Http\Controllers\Qa2AuditController::class, 'uploadCapMedia'])->name('qa2-audits.cap.upload-media');
Route::delete('qa2-audits/{id}', [\App\Http\Controllers\Qa2AuditController::class, 'destroy'])->name('qa2-audits.destroy');

// Inspection Routes
Route::resource('inspections', \App\Http\Controllers\InspectionController::class);
Route::get('inspections/{inspection}/add-finding', [\App\Http\Controllers\InspectionController::class, 'addFinding'])->name('inspections.add-finding');
Route::post('inspections/{inspection}/store-finding', [\App\Http\Controllers\InspectionController::class, 'storeFinding'])->name('inspections.store-finding');
Route::patch('inspections/{inspection}/complete', [\App\Http\Controllers\InspectionController::class, 'complete'])->name('inspections.complete');
Route::delete('inspections/{inspection}/delete-finding/{finding}', [\App\Http\Controllers\InspectionController::class, 'deleteFinding'])->name('inspections.delete-finding');
Route::get('inspections/{inspection}/cpa', [\App\Http\Controllers\InspectionController::class, 'cpa'])->name('inspections.cpa');
Route::post('inspections/{inspection}/cpa', [\App\Http\Controllers\InspectionController::class, 'storeCPA'])->name('inspections.cpa.store');

// Debug route
Route::get('debug-inspection', function() {
    try {
        $outlets = \App\Models\Outlet::select('id_outlet', 'nama_outlet')->get();
        $guidances = \App\Models\QaGuidance::where('status', 'A')->get();
        $inspections = \App\Models\Inspection::with(['outlet', 'guidance', 'createdByUser'])->get();
        return response()->json([
            'outlets' => $outlets,
            'guidances' => $guidances,
            'inspections' => $inspections,
            'message' => 'Database connection works'
        ]);
    } catch(\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

// Debug route untuk cek inspections
Route::get('debug-inspections', function() {
    try {
        $inspections = \App\Models\Inspection::all();
        $inspectionsWithRelations = \App\Models\Inspection::with(['outlet', 'guidance', 'createdByUser'])->get();
        return response()->json([
            'total_inspections' => $inspections->count(),
            'inspections' => $inspections->toArray(),
            'inspections_with_relations' => $inspectionsWithRelations->toArray()
        ]);
    } catch(\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

// Debug route untuk cek guidance points
Route::get('debug-guidance-points', function() {
    try {
        $inspection = \App\Models\Inspection::with('guidance.guidanceCategories.parameters.details')->first();
        
        if (!$inspection) {
            return response()->json(['error' => 'No inspections found'], 404);
        }
        
        $guidanceTotalPoints = 0;
        if ($inspection->guidance && $inspection->guidance->guidanceCategories) {
            foreach ($inspection->guidance->guidanceCategories as $guidanceCategory) {
                if ($guidanceCategory->parameters) {
                    foreach ($guidanceCategory->parameters as $parameter) {
                        if ($parameter->details) {
                            foreach ($parameter->details as $detail) {
                                $guidanceTotalPoints += $detail->point;
                            }
                        }
                    }
                }
            }
        }
        
        return response()->json([
            'inspection_id' => $inspection->id,
            'guidance_id' => $inspection->guidance_id,
            'guidance_title' => $inspection->guidance ? $inspection->guidance->title : 'No guidance',
            'guidance_categories_count' => $inspection->guidance ? $inspection->guidance->guidanceCategories->count() : 0,
            'calculated_total_points' => $guidanceTotalPoints,
            'accessor_total_points' => $inspection->guidance_total_points,
            'guidance_data' => $inspection->guidance ? $inspection->guidance->toArray() : null
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});

// Debug route untuk test index data
Route::get('test-index-data', function() {
    $guidances = \App\Models\QaGuidance::with([
        'guidanceCategories.category',
        'guidanceCategories.parameters.details.parameter'
    ])->get();
    
    $firstGuidance = $guidances->first();
    $firstGuidanceCategories = $firstGuidance ? $firstGuidance->guidanceCategories : collect();
    
    return response()->json([
        'guidances_count' => $guidances->count(),
        'first_guidance_id' => $firstGuidance ? $firstGuidance->id : null,
        'first_guidance_title' => $firstGuidance ? $firstGuidance->title : null,
        'guidance_categories_count' => $firstGuidanceCategories->count(),
        'first_category_name' => $firstGuidanceCategories->first() ? $firstGuidanceCategories->first()->category->categories : null,
        'parameters_count' => $firstGuidanceCategories->first() ? $firstGuidanceCategories->first()->parameters->count() : 0,
        'raw_data' => $firstGuidance ? $firstGuidance->toArray() : null
    ]);
});

// Debug route untuk test data langsung
Route::get('test-simple-data', function() {
    $guidance = \App\Models\QaGuidance::first();
    $guidanceCategories = \App\Models\QaGuidanceCategory::where('guidance_id', $guidance->id)->get();
    $categoryParameters = \App\Models\QaGuidanceCategoryParameter::whereIn('guidance_category_id', $guidanceCategories->pluck('id'))->get();
    
    return response()->json([
        'guidance' => $guidance,
        'guidanceCategories' => $guidanceCategories,
        'categoryParameters' => $categoryParameters,
        'counts' => [
            'guidance' => \App\Models\QaGuidance::count(),
            'guidanceCategories' => \App\Models\QaGuidanceCategory::count(),
            'categoryParameters' => \App\Models\QaGuidanceCategoryParameter::count(),
            'parameterDetails' => \App\Models\QaGuidanceParameterDetail::count()
        ]
    ]);
});




// Employee Movement Routes
Route::get('employee-movements/search/employee', [\App\Http\Controllers\EmployeeMovementController::class, 'searchEmployee'])->name('employee-movements.search-employee');
Route::get('employee-movements/employee/{id}', [\App\Http\Controllers\EmployeeMovementController::class, 'getEmployeeDetails'])->name('employee-movements.employee-details');
Route::get('employee-movements/dropdown-data', [\App\Http\Controllers\EmployeeMovementController::class, 'getDropdownData'])->name('employee-movements.dropdown-data');
Route::get('employee-movements/approvers', [\App\Http\Controllers\EmployeeMovementController::class, 'getApprovers'])->name('employee-movements.approvers');
Route::middleware(['auth', 'verified'])->get('employee-movements/pending-approvals', [\App\Http\Controllers\EmployeeMovementController::class, 'pendingApprovals'])->name('employee-movements.pending-approvals');
Route::middleware(['auth', 'verified'])->get('employee-movements/{id}/debug', [\App\Http\Controllers\EmployeeMovementController::class, 'debugMovement'])->name('employee-movements.debug');
Route::post('employee-movements/{id}/approve', [\App\Http\Controllers\EmployeeMovementController::class, 'approve'])->name('employee-movements.approve');
Route::put('employee-movements/{id}/salary', [\App\Http\Controllers\EmployeeMovementController::class, 'updateSalary'])->name('employee-movements.update-salary');
Route::post('employee-movements/{id}/execute', [\App\Http\Controllers\EmployeeMovementController::class, 'executeMovement'])->name('employee-movements.execute');
Route::resource('employee-movements', \App\Http\Controllers\EmployeeMovementController::class);

// Employee Resignation Routes
Route::get('employee-resignations/get-employees', [\App\Http\Controllers\EmployeeResignationController::class, 'getEmployeesByOutlet'])->name('employee-resignations.get-employees');
Route::get('employee-resignations/approvers', [\App\Http\Controllers\EmployeeResignationController::class, 'getApprovers'])->name('employee-resignations.approvers');
Route::get('/api/employee-resignations/pending-approvals', [\App\Http\Controllers\EmployeeResignationController::class, 'pendingApprovals'])->name('employee-resignations.pending-approvals')->middleware('auth');
Route::get('/api/overtime-submissions/pending-approvals', [\App\Http\Controllers\OvertimeSubmissionController::class, 'getPendingApprovals'])->name('overtime-submissions.pending-approvals')->middleware('auth');
Route::get('/api/overtime-submissions/{id}/approval-details', [\App\Http\Controllers\OvertimeSubmissionController::class, 'getApprovalDetails'])->name('overtime-submissions.approval-details')->middleware('auth');
Route::post('/api/overtime-submissions/{id}/approve', [\App\Http\Controllers\OvertimeSubmissionController::class, 'approve'])->name('api.overtime-submissions.approve')->middleware('auth');
Route::post('/api/overtime-submissions/{id}/reject', [\App\Http\Controllers\OvertimeSubmissionController::class, 'reject'])->name('api.overtime-submissions.reject')->middleware('auth');
Route::get('/api/wfh-requests/pending-approvals', [\App\Http\Controllers\WfhRequestController::class, 'getPendingApprovals'])->name('wfh-requests.pending-approvals')->middleware('auth');
Route::get('/api/wfh-requests/{id}/approval-details', [\App\Http\Controllers\WfhRequestController::class, 'getApprovalDetails'])->name('wfh-requests.approval-details')->middleware('auth');
Route::post('/api/wfh-requests/{id}/approve', [\App\Http\Controllers\WfhRequestController::class, 'approve'])->name('api.wfh-requests.approve')->middleware('auth');
Route::post('/api/wfh-requests/{id}/reject', [\App\Http\Controllers\WfhRequestController::class, 'reject'])->name('api.wfh-requests.reject')->middleware('auth');

Route::get('/api/marcomm-trackers/pending-approvals', [\App\Http\Controllers\MarcommTrackerController::class, 'getPendingApprovals'])->name('marcomm-trackers.pending-approvals')->middleware('auth');
Route::get('/api/marcomm-trackers/{id}/approval-details', [\App\Http\Controllers\MarcommTrackerController::class, 'getApprovalDetails'])->name('marcomm-trackers.approval-details')->middleware('auth');
Route::post('/api/marcomm-trackers/{id}/approve', [\App\Http\Controllers\MarcommTrackerController::class, 'approve'])->name('api.marcomm-trackers.approve')->middleware('auth');
Route::post('/api/marcomm-trackers/{id}/reject', [\App\Http\Controllers\MarcommTrackerController::class, 'reject'])->name('api.marcomm-trackers.reject')->middleware('auth');

Route::get('/api/content-plans/pending-approvals', [\App\Http\Controllers\ContentPlanController::class, 'getPendingApprovals'])->name('content-plans.pending-approvals')->middleware('auth');
Route::get('/api/content-plans/{id}/approval-details', [\App\Http\Controllers\ContentPlanController::class, 'getApprovalDetails'])->name('content-plans.approval-details')->middleware('auth');
Route::post('/api/content-plans/{id}/approve', [\App\Http\Controllers\ContentPlanController::class, 'approve'])->name('api.content-plans.approve')->middleware('auth');
Route::post('/api/content-plans/{id}/reject', [\App\Http\Controllers\ContentPlanController::class, 'reject'])->name('api.content-plans.reject')->middleware('auth');
Route::get('/api/sop-development-completion/pending-approvals', [SopDevelopmentCompletionController::class, 'getPendingApprovals'])->name('sop-development-completion.pending-approvals')->middleware('auth');
Route::get('/api/sop-development-completion/{sopDevelopmentCompletion}', [SopDevelopmentCompletionController::class, 'show'])->name('sop-development-completion.show')->middleware('auth');
Route::post('/api/sop-development-completion/{sopDevelopmentCompletion}/approve', [SopDevelopmentCompletionController::class, 'approve'])->name('sop-development-completion.approve')->middleware('auth');
Route::post('/api/sop-development-completion/{sopDevelopmentCompletion}/reject', [SopDevelopmentCompletionController::class, 'reject'])->name('sop-development-completion.reject')->middleware('auth');
Route::post('employee-resignations/{employeeResignation}/approve', [\App\Http\Controllers\EmployeeResignationController::class, 'approve'])->name('employee-resignations.approve');
Route::post('employee-resignations/{employeeResignation}/reject', [\App\Http\Controllers\EmployeeResignationController::class, 'reject'])->name('employee-resignations.reject');
Route::resource('employee-resignations', \App\Http\Controllers\EmployeeResignationController::class);

// Roulette download template (no auth required)
Route::get('/roulette/import/template', [\App\Http\Controllers\RouletteController::class, 'downloadTemplate'])->name('roulette.download-template');

// Roulette Game (no auth required) - harus di atas route resource
Route::get('roulette/game', [\App\Http\Controllers\RouletteController::class, 'game'])->name('roulette.game');
Route::get('roulette/grid', [\App\Http\Controllers\RouletteController::class, 'grid'])->name('roulette.grid');
Route::get('roulette/slot', [\App\Http\Controllers\RouletteController::class, 'slot'])->name('roulette.slot');
Route::get('roulette/lottery', [\App\Http\Controllers\RouletteController::class, 'lottery'])->name('roulette.lottery');

// Roulette Routes
Route::middleware(['auth'])->group(function () {
    Route::delete('roulette/destroy-all', [\App\Http\Controllers\RouletteController::class, 'destroyAll'])->name('roulette.destroy-all');
    Route::post('roulette/import', [\App\Http\Controllers\RouletteController::class, 'import'])->name('roulette.import');
    Route::resource('roulette', \App\Http\Controllers\RouletteController::class);
});



// Member Routes
Route::middleware(['auth'])->group(function () {
    // Bind member parameter to MemberAppsMember model
    Route::bind('member', function ($value) {
        return \App\Models\MemberAppsMember::findOrFail($value);
    });
    
    Route::get('members/export', [MemberController::class, 'export'])->name('members.export');
    Route::resource('members', MemberController::class);
    Route::patch('members/{member}/toggle-status', [MemberController::class, 'toggleStatus'])->name('members.toggle-status');
    Route::patch('members/{member}/verify-email', [MemberController::class, 'verifyEmailManual'])->name('members.verify-email');
    Route::post('members/verify-all-unverified', [MemberController::class, 'verifyAllUnverified'])->name('members.verify-all-unverified');
    Route::patch('members/{member}/change-password', [MemberController::class, 'changePasswordManual'])->name('members.change-password');
                    Route::patch('members/{member}/toggle-block', [MemberController::class, 'toggleBlock'])->name('members.toggle-block');
    
    // Member Migration Routes
    Route::get('member-migration', [\App\Http\Controllers\MemberMigrationController::class, 'index'])->name('member-migration.index');
    Route::get('member-migration/export-csv', [\App\Http\Controllers\MemberMigrationController::class, 'exportCsv'])->name('member-migration.export-csv');
    Route::get('member-migration/get-ready-customers', [\App\Http\Controllers\MemberMigrationController::class, 'getReadyCustomers'])->name('member-migration.get-ready-customers');
    Route::post('member-migration/{customerId}/migrate', [\App\Http\Controllers\MemberMigrationController::class, 'migrate'])->name('member-migration.migrate');
    Route::post('member-migration/migrate-multiple', [\App\Http\Controllers\MemberMigrationController::class, 'migrateMultiple'])->name('member-migration.migrate-multiple');
    
    // Member Notification Routes
    Route::get('member-notification', [\App\Http\Controllers\MemberNotificationController::class, 'index'])->name('member-notification.index');
    Route::get('member-notification/create', [\App\Http\Controllers\MemberNotificationController::class, 'create'])->name('member-notification.create');
    Route::get('member-notification/search-members', [\App\Http\Controllers\MemberNotificationController::class, 'searchMembers'])->name('member-notification.search-members');
    Route::get('member-notification/get-members', [\App\Http\Controllers\MemberNotificationController::class, 'getMembers'])->name('member-notification.get-members');
    Route::post('member-notification/send', [\App\Http\Controllers\MemberNotificationController::class, 'send'])->name('member-notification.send');
    Route::get('member-notification/{id}', [\App\Http\Controllers\MemberNotificationController::class, 'show'])->name('member-notification.show');
    
    // Manual Point Injection Routes
    Route::get('manual-point', [\App\Http\Controllers\ManualPointController::class, 'index'])->name('manual-point.index');
    Route::get('manual-point/create', [\App\Http\Controllers\ManualPointController::class, 'create'])->name('manual-point.create');
    Route::get('manual-point/search-members', [\App\Http\Controllers\ManualPointController::class, 'searchMembers'])->name('manual-point.search-members');
    Route::post('manual-point', [\App\Http\Controllers\ManualPointController::class, 'store'])->name('manual-point.store');
    Route::get('manual-point/{id}', [\App\Http\Controllers\ManualPointController::class, 'show'])->name('manual-point.show');
    Route::delete('manual-point/{id}', [\App\Http\Controllers\ManualPointController::class, 'destroy'])->name('manual-point.destroy');
    
    // Web Profile Routes — specific paths BEFORE resource to avoid {web_profile} conflicts
    Route::prefix('web-profile/reservation-settings')->name('web-profile.reservation-settings.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'reservationSettingsIndex'])->name('index');
        Route::patch('/', [\App\Http\Controllers\WebProfileController::class, 'reservationSettingsUpdate'])->name('update');
    });
    Route::get('web-profile/security-monitoring', [\App\Http\Controllers\WebProfileController::class, 'securityMonitoringIndex'])
        ->name('web-profile.security-monitoring.index');

    Route::resource('web-profile', \App\Http\Controllers\WebProfileController::class)->except(['show']);
    
    // Web Profile Pages Routes
    Route::prefix('web-profile/pages')->name('web-profile.pages.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'pagesIndex'])->name('index');
    });
    
    // Web Profile Banners Routes
    Route::prefix('web-profile/banners')->name('web-profile.banners.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'bannersIndex'])->name('index');
        Route::get('/create', [\App\Http\Controllers\WebProfileController::class, 'bannersCreate'])->name('create');
        Route::post('/', [\App\Http\Controllers\WebProfileController::class, 'bannersStore'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\WebProfileController::class, 'bannersEdit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\WebProfileController::class, 'bannersUpdate'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\WebProfileController::class, 'bannersDestroy'])->name('destroy');
    });

    Route::prefix('web-profile/promo-slides')->name('web-profile.promo-slides.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'promoSlidesIndex'])->name('index');
        Route::get('/create', [\App\Http\Controllers\WebProfileController::class, 'promoSlidesCreate'])->name('create');
        Route::post('/', [\App\Http\Controllers\WebProfileController::class, 'promoSlidesStore'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\WebProfileController::class, 'promoSlidesEdit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\WebProfileController::class, 'promoSlidesUpdate'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\WebProfileController::class, 'promoSlidesDestroy'])->name('destroy');
    });

    // Web Profile Brands Routes
    Route::prefix('web-profile/brands')->name('web-profile.brands.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'brandsIndex'])->name('index');
        Route::get('/create', [\App\Http\Controllers\WebProfileController::class, 'brandsCreate'])->name('create');
        Route::post('/', [\App\Http\Controllers\WebProfileController::class, 'brandsStore'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\WebProfileController::class, 'brandsEdit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\WebProfileController::class, 'brandsUpdate'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\WebProfileController::class, 'brandsDestroy'])->name('destroy');
    });

    Route::prefix('web-profile/home-blocks')->name('web-profile.home-blocks.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'homeBlocksIndex'])->name('index');
        Route::get('/create', [\App\Http\Controllers\WebProfileController::class, 'homeBlocksCreate'])->name('create');
        Route::post('/', [\App\Http\Controllers\WebProfileController::class, 'homeBlocksStore'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\WebProfileController::class, 'homeBlocksEdit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\WebProfileController::class, 'homeBlocksUpdate'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\WebProfileController::class, 'homeBlocksDestroy'])->name('destroy');
    });

    Route::prefix('web-profile/home-service-landing')->name('web-profile.home-service-landing.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'homeServiceLandingEdit'])->name('edit');
        Route::post('/update', [\App\Http\Controllers\WebProfileController::class, 'homeServiceLandingUpdate'])->name('update');
    });

    Route::prefix('web-profile/outlet-landings')->name('web-profile.outlet-landings.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileOutletLandingController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\WebProfileOutletLandingController::class, 'updateSettings'])->name('settings');
        Route::get('/{outletId}/edit', [\App\Http\Controllers\WebProfileOutletLandingController::class, 'edit'])->name('edit')->whereNumber('outletId');
        Route::match(['put', 'post'], '/{outletId}', [\App\Http\Controllers\WebProfileOutletLandingController::class, 'update'])->name('update')->whereNumber('outletId');
    });

    Route::prefix('web-profile/home-service-packages')->name('web-profile.home-service-packages.')->group(function () {
        Route::post('/hero', [\App\Http\Controllers\WebProfileController::class, 'homeServiceHeroStore'])->name('hero');
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'homeServicePackagesIndex'])->name('index');
        Route::get('/create', [\App\Http\Controllers\WebProfileController::class, 'homeServicePackagesCreate'])->name('create');
        Route::post('/', [\App\Http\Controllers\WebProfileController::class, 'homeServicePackagesStore'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\WebProfileController::class, 'homeServicePackagesEdit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\WebProfileController::class, 'homeServicePackagesUpdate'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\WebProfileController::class, 'homeServicePackagesDestroy'])->name('destroy');
    });

    Route::prefix('web-profile/justus-apps')->name('web-profile.justus-apps.')->group(function () {
        Route::post('/settings', [\App\Http\Controllers\WebProfileController::class, 'justusAppsSettingsStore'])->name('settings');
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'justusAppsIndex'])->name('index');
        Route::get('/create', [\App\Http\Controllers\WebProfileController::class, 'justusAppsCreate'])->name('create');
        Route::post('/', [\App\Http\Controllers\WebProfileController::class, 'justusAppsStore'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\WebProfileController::class, 'justusAppsEdit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\WebProfileController::class, 'justusAppsUpdate'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\WebProfileController::class, 'justusAppsDestroy'])->name('destroy');
    });

    Route::prefix('web-profile/about-page')->name('web-profile.about-page.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'aboutPageIndex'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\WebProfileController::class, 'aboutPageStore'])->name('settings');
    });
    Route::prefix('web-profile/careers-page')->name('web-profile.careers-page.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'careersPageIndex'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\WebProfileController::class, 'careersPageStore'])->name('settings');
    });

    Route::prefix('web-profile/payment-settings')->name('web-profile.payment-settings.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WebProfileController::class, 'paymentSettingsIndex'])->name('index');
        Route::get('/create', [\App\Http\Controllers\WebProfileController::class, 'paymentSettingsCreate'])->name('create');
        Route::get('/edit', [\App\Http\Controllers\WebProfileController::class, 'paymentSettingsEdit'])->name('edit');
        Route::post('/', [\App\Http\Controllers\WebProfileController::class, 'paymentSettingsStore'])->name('store');
        Route::post('/qris', [\App\Http\Controllers\WebProfileController::class, 'paymentSettingsStore'])->name('qris.store');
        Route::post('/qris/approve', [\App\Http\Controllers\WebProfileController::class, 'paymentSettingsApprove'])->name('qris.approve');
        Route::post('/delete', [\App\Http\Controllers\WebProfileController::class, 'paymentSettingsDestroy'])->name('delete');
        Route::delete('/', [\App\Http\Controllers\WebProfileController::class, 'paymentSettingsDestroy'])->name('destroy');
    });
                Route::get('api/members/{id}/transactions', [MemberController::class, 'getTransactions'])->name('members.transactions');
                Route::post('api/members/{memberId}/transactions/{transactionId}/void', [MemberController::class, 'voidTransaction'])->name('members.transactions.void');
                Route::get('api/members/{id}/preferences', [MemberController::class, 'getPreferences'])->name('members.preferences');
                Route::get('api/members/{id}/voucher-timeline', [MemberController::class, 'getVoucherTimeline'])->name('members.voucher-timeline');
    
    // Push Notification Routes
    Route::get('push-notification', [\App\Http\Controllers\PushNotificationController::class, 'index'])->name('push-notification.index');
    Route::get('push-notification/create', [\App\Http\Controllers\PushNotificationController::class, 'create'])->name('push-notification.create');
    Route::post('push-notification', [\App\Http\Controllers\PushNotificationController::class, 'store'])->name('push-notification.store');
    Route::post('push-notification/{id}/send', [\App\Http\Controllers\PushNotificationController::class, 'send'])->name('push-notification.send');
    Route::post('push-notification/test', [\App\Http\Controllers\PushNotificationController::class, 'test'])->name('push-notification.test');
    Route::get('push-notification/search-members', [\App\Http\Controllers\PushNotificationController::class, 'searchMembers'])->name('push-notification.search-members');
});

// Shared Documents Routes
Route::middleware(['auth'])->group(function () {
    Route::get('shared-documents/scope-options', [SharedDocumentController::class, 'getScopeOptions'])->name('shared-documents.scope-options');
    Route::post('shared-documents/folders', [SharedDocumentController::class, 'createFolder'])->name('shared-documents.folders.store');
    Route::patch('shared-documents/folders/{id}/move', [SharedDocumentController::class, 'moveFolder'])->name('shared-documents.folders.move');
    Route::patch('shared-documents/folders/{id}/rename', [SharedDocumentController::class, 'renameFolder'])->name('shared-documents.folders.rename');
    Route::delete('shared-documents/folders/{id}', [SharedDocumentController::class, 'deleteFolder'])->name('shared-documents.folders.delete');
    Route::get('shared-documents/folders/{id}/permissions', [SharedDocumentController::class, 'getFolderPermissions'])->name('shared-documents.folders.permissions.get');
    Route::post('shared-documents/folders/{id}/permissions', [SharedDocumentController::class, 'updateFolderPermissions'])->name('shared-documents.folders.permissions.update');
    Route::patch('shared-documents/{id}/move', [SharedDocumentController::class, 'moveDocument'])->name('shared-documents.move');
    Route::patch('shared-documents/bulk-move', [SharedDocumentController::class, 'bulkMoveDocuments'])->name('shared-documents.bulk-move');
    Route::resource('shared-documents', SharedDocumentController::class);
    Route::get('shared-documents/{id}/download', [SharedDocumentController::class, 'download'])->name('shared-documents.download');
    Route::get('shared-documents/{id}/preview', [SharedDocumentController::class, 'preview'])->name('shared-documents.preview');
    Route::post('shared-documents/{document}/share', [SharedDocumentController::class, 'share'])->name('shared-documents.share');
    Route::delete('shared-documents/{document}/remove-share', [SharedDocumentController::class, 'removeShare'])->name('shared-documents.remove-share');
    
    // Enhanced permission management
    Route::post('shared-documents/{document}/permissions', [SharedDocumentController::class, 'updatePermissions'])->name('shared-documents.permissions.update');
    Route::get('shared-documents/{document}/permissions', [SharedDocumentController::class, 'getPermissions'])->name('shared-documents.permissions.get');

    // User search endpoints
    Route::get('shared-documents/users/search', [SharedDocumentController::class, 'searchUsers'])->name('shared-documents.users.search');
    Route::get('shared-documents/users/dropdown', [SharedDocumentController::class, 'getDropdownData'])->name('shared-documents.users.dropdown');
});

// Leave Management Routes
Route::middleware(['auth'])->group(function () {
    Route::prefix('leave-management')->name('leave-management.')->group(function () {
        Route::get('/', [LeaveManagementController::class, 'index'])->name('index');
        Route::get('/history/{userId}', [LeaveManagementController::class, 'showHistory'])->name('history');
        Route::post('/manual-adjustment', [LeaveManagementController::class, 'manualAdjustment'])->name('manual-adjustment');
        Route::post('/use-leave', [LeaveManagementController::class, 'useLeave'])->name('use-leave');
        Route::post('/process-monthly-credit', [LeaveManagementController::class, 'processMonthlyCredit'])->name('process-monthly-credit');
        Route::post('/process-burning', [LeaveManagementController::class, 'processBurning'])->name('process-burning');
        Route::get('/statistics', [LeaveManagementController::class, 'getStatistics'])->name('statistics');
        Route::get('/balance-template', [LeaveManagementController::class, 'downloadBalanceTemplate'])->name('balance-template');
        Route::post('/balance-import', [LeaveManagementController::class, 'importBalanceReplace'])->name('balance-import');
    });
});

// CRM Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/crm/dashboard', [App\Http\Controllers\CrmDashboardController::class, 'index'])->name('crm.dashboard');
    Route::get('/api/crm/chart-data', [App\Http\Controllers\CrmDashboardController::class, 'getChartData'])->name('crm.chart-data');
    Route::get('/api/crm/redeem-details', [App\Http\Controllers\CrmDashboardController::class, 'getRedeemDetails'])->name('crm.redeem-details');
    Route::get('/api/crm/contribution-by-outlet', [App\Http\Controllers\CrmDashboardController::class, 'getContributionByOutlet'])->name('crm.contribution-by-outlet');
    Route::get('/api/crm/member-transactions', [App\Http\Controllers\CrmDashboardController::class, 'getMemberTransactions'])->name('crm.member-transactions');
    Route::get('/api/crm/member-vouchers', [App\Http\Controllers\CrmDashboardController::class, 'getMemberVouchers'])->name('crm.member-vouchers');
    Route::get('/api/crm/member-point-redemptions', [App\Http\Controllers\CrmDashboardController::class, 'getMemberPointRedemptions'])->name('crm.member-point-redemptions');
    
    // Customer Analytics Routes
    Route::get('/crm/customer-analytics', [App\Http\Controllers\CustomerAnalyticsController::class, 'index'])->name('crm.customer-analytics');
    Route::get('/crm/customer-analytics/transactions', [App\Http\Controllers\CustomerAnalyticsController::class, 'getCustomerTransactions'])->name('crm.customer-transactions');
    
    // Member Reports Routes
    Route::get('/crm/member-reports', [App\Http\Controllers\MemberReportsController::class, 'index'])->name('crm.member-reports');

    // Member Transaction Report (point earn/redeem ledger)
    Route::get('/crm/member-transaction-report', [App\Http\Controllers\MemberTransactionReportController::class, 'index'])
        ->name('crm.member-transaction-report');
    Route::get('/crm/member-transaction-report/export', [App\Http\Controllers\MemberTransactionReportController::class, 'export'])
        ->name('crm.member-transaction-report.export');
    Route::get('/crm/member-transaction-report/{orderId}/order-details', [App\Http\Controllers\MemberTransactionReportController::class, 'orderDetails'])
        ->where('orderId', '.*')
        ->name('crm.member-transaction-report.order-details');

    // Member Visit Frequency & Repeat Ratio
    Route::get('/crm/member-visit-frequency-report', [App\Http\Controllers\MemberVisitFrequencyReportController::class, 'index'])
        ->name('crm.member-visit-frequency-report');
    Route::get('/crm/member-visit-frequency-report/export', [App\Http\Controllers\MemberVisitFrequencyReportController::class, 'export'])
        ->name('crm.member-visit-frequency-report.export');
    Route::get('/crm/member-visit-frequency-report/export-detail', [App\Http\Controllers\MemberVisitFrequencyReportController::class, 'exportDetail'])
        ->name('crm.member-visit-frequency-report.export-detail');
    Route::get('/crm/member-visit-frequency-report/bucket-members', [App\Http\Controllers\MemberVisitFrequencyReportController::class, 'bucketMembers'])
        ->name('crm.member-visit-frequency-report.bucket-members');
    Route::get('/crm/member-visit-frequency-report/outlet-members', [App\Http\Controllers\MemberVisitFrequencyReportController::class, 'outletMembers'])
        ->name('crm.member-visit-frequency-report.outlet-members');

    // Member Visit Conversion (marketing → guest/member visits)
    Route::get('/crm/member-visit-conversion-report', [App\Http\Controllers\MemberVisitConversionReportController::class, 'index'])
        ->name('crm.member-visit-conversion-report');
    
    // Point Management Routes
    Route::get('/crm/point-management', [App\Http\Controllers\PointManagementController::class, 'index'])->name('crm.point-management');
    Route::post('/crm/point-management', [App\Http\Controllers\PointManagementController::class, 'store'])->name('crm.point-management.store');
    Route::delete('/crm/point-management/{id}', [App\Http\Controllers\PointManagementController::class, 'destroy'])->name('crm.point-management.destroy');
    Route::get('/crm/point-management/search-customers', [App\Http\Controllers\PointManagementController::class, 'searchCustomers'])->name('crm.point-management.search-customers');
    Route::get('/crm/point-management/cabang-list', [App\Http\Controllers\PointManagementController::class, 'getCabangList'])->name('crm.point-management.cabang-list');

    Route::get('/crm/instagram-comments', [App\Http\Controllers\InstagramCommentsController::class, 'index'])->name('crm.instagram-comments.index');
    Route::get('/crm/instagram-comments/{igAccount}/media', [App\Http\Controllers\InstagramCommentsController::class, 'media'])
        ->where('igAccount', '[0-9]+')
        ->name('crm.instagram-comments.media');
    Route::get('/crm/instagram-comments/{igAccount}/media/{mediaId}/comments', [App\Http\Controllers\InstagramCommentsController::class, 'comments'])
        ->where(['igAccount' => '[0-9]+', 'mediaId' => '[0-9_]+'])
        ->name('crm.instagram-comments.comments');
    Route::post('/crm/instagram-comments/{igAccount}/comments/{commentId}/reply', [App\Http\Controllers\InstagramCommentsController::class, 'reply'])
        ->where(['igAccount' => '[0-9]+', 'commentId' => '[0-9_]+'])
        ->name('crm.instagram-comments.reply');

    Route::get('/crm/instagram-comments/facebook/{pageId}/posts', [App\Http\Controllers\InstagramCommentsController::class, 'facebookPosts'])
        ->where('pageId', '[0-9]+')
        ->name('crm.instagram-comments.facebook.posts');
    Route::get('/crm/instagram-comments/facebook/{pageId}/posts/{postId}/comments', [App\Http\Controllers\InstagramCommentsController::class, 'facebookComments'])
        ->where(['pageId' => '[0-9]+', 'postId' => '[0-9_]+'])
        ->name('crm.instagram-comments.facebook.comments');
    Route::post('/crm/instagram-comments/facebook/{pageId}/comments/{commentId}/reply', [App\Http\Controllers\InstagramCommentsController::class, 'facebookReply'])
        ->where(['pageId' => '[0-9]+', 'commentId' => '[0-9_]+'])
        ->name('crm.instagram-comments.facebook.reply');

    Route::get('/crm/omnichannel-chat-analytics', [App\Http\Controllers\OmnichannelChatAnalyticsController::class, 'index'])->name('crm.omnichannel-chat-analytics.index');

    Route::get('/crm/social-performance', [App\Http\Controllers\SocialPerformanceController::class, 'index'])->name('crm.social-performance.index');
    Route::post('/crm/social-performance/sync', [App\Http\Controllers\SocialPerformanceController::class, 'sync'])->name('crm.social-performance.sync');
    Route::get('/crm/social-performance/export.csv', [App\Http\Controllers\SocialPerformanceController::class, 'exportCsv'])->name('crm.social-performance.export');

    Route::get('/crm/omnichannel-inbox', [App\Http\Controllers\OmnichannelInboxController::class, 'index'])->name('crm.omnichannel-inbox.index');
    Route::get('/crm/omnichannel-inbox/poll', [App\Http\Controllers\OmnichannelInboxController::class, 'pollSnapshot'])->name('crm.omnichannel-inbox.poll');
    Route::get('/crm/omnichannel-inbox/conversations-more', [App\Http\Controllers\OmnichannelInboxController::class, 'conversationsMore'])->name('crm.omnichannel-inbox.conversations-more');
    Route::patch('/crm/omnichannel-inbox/conversations/{conversation}', [App\Http\Controllers\OmnichannelInboxController::class, 'update'])->name('crm.omnichannel-inbox.update');
    Route::get('/crm/omnichannel-inbox/conversations/{conversation}/messages', [App\Http\Controllers\OmnichannelInboxController::class, 'messages'])->name('crm.omnichannel-inbox.messages');
    Route::get('/crm/omnichannel-inbox/messages/{message}/media', [App\Http\Controllers\OmnichannelInboxController::class, 'messageMedia'])->name('crm.omnichannel-inbox.message-media');
    Route::post('/crm/omnichannel-inbox/conversations/{conversation}/messages', [App\Http\Controllers\OmnichannelInboxController::class, 'sendMessage'])->name('crm.omnichannel-inbox.send');
    Route::post('/crm/omnichannel-inbox/conversations/{conversation}/internal-notes', [App\Http\Controllers\OmnichannelInboxController::class, 'storeInternalNote'])->name('crm.omnichannel-inbox.internal-notes');
    Route::post('/crm/omnichannel-inbox/ai-assist', [App\Http\Controllers\OmnichannelInboxController::class, 'aiAssist'])->name('crm.omnichannel-inbox.ai-assist');

    Route::put('/crm/omnichannel-teams/full-access-users', [App\Http\Controllers\OmnichannelTeamSettingsController::class, 'updateFullAccessUsers'])->name('crm.omnichannel-teams.full-access');
    Route::get('/crm/omnichannel-teams', [App\Http\Controllers\OmnichannelTeamSettingsController::class, 'index'])->name('crm.omnichannel-teams.index');
    Route::post('/crm/omnichannel-teams', [App\Http\Controllers\OmnichannelTeamSettingsController::class, 'store'])->name('crm.omnichannel-teams.store');
    Route::patch('/crm/omnichannel-teams/{team}', [App\Http\Controllers\OmnichannelTeamSettingsController::class, 'update'])->name('crm.omnichannel-teams.update');
    Route::delete('/crm/omnichannel-teams/{team}', [App\Http\Controllers\OmnichannelTeamSettingsController::class, 'destroy'])->name('crm.omnichannel-teams.destroy');
    Route::post('/crm/omnichannel-teams/message-templates/upload-media', [App\Http\Controllers\OmnichannelMessageTemplateController::class, 'uploadMedia'])->name('crm.omnichannel-teams.message-templates.upload-media');
    Route::post('/crm/omnichannel-teams/message-templates', [App\Http\Controllers\OmnichannelMessageTemplateController::class, 'store'])->name('crm.omnichannel-teams.message-templates.store');
    Route::patch('/crm/omnichannel-teams/message-templates/{messageTemplate}', [App\Http\Controllers\OmnichannelMessageTemplateController::class, 'update'])->name('crm.omnichannel-teams.message-templates.update');
    Route::delete('/crm/omnichannel-teams/message-templates/{messageTemplate}', [App\Http\Controllers\OmnichannelMessageTemplateController::class, 'destroy'])->name('crm.omnichannel-teams.message-templates.destroy');

    Route::get('/crm/omnichannel-flows', [App\Http\Controllers\OmnichannelFlowController::class, 'index'])->name('crm.omnichannel-flows.index');
    Route::get('/crm/omnichannel-flows/create', [App\Http\Controllers\OmnichannelFlowController::class, 'create'])->name('crm.omnichannel-flows.create');
    Route::post('/crm/omnichannel-flows/upload-media', [App\Http\Controllers\OmnichannelFlowController::class, 'uploadFlowMedia'])->name('crm.omnichannel-flows.upload-media');
    Route::post('/crm/omnichannel-flows', [App\Http\Controllers\OmnichannelFlowController::class, 'store'])->name('crm.omnichannel-flows.store');
    Route::get('/crm/omnichannel-flows/{flow}/edit', [App\Http\Controllers\OmnichannelFlowController::class, 'edit'])->name('crm.omnichannel-flows.edit');
    Route::patch('/crm/omnichannel-flows/{flow}', [App\Http\Controllers\OmnichannelFlowController::class, 'update'])->name('crm.omnichannel-flows.update');
    Route::patch('/crm/omnichannel-flows/{flow}/toggle-active', [App\Http\Controllers\OmnichannelFlowController::class, 'toggleActive'])->name('crm.omnichannel-flows.toggle-active');
    Route::delete('/crm/omnichannel-flows/{flow}', [App\Http\Controllers\OmnichannelFlowController::class, 'destroy'])->name('crm.omnichannel-flows.destroy');
    Route::post('/crm/omnichannel-inbox/conversations/{conversation}/pause-automation', [App\Http\Controllers\OmnichannelInboxController::class, 'pauseAutomation'])->name('crm.omnichannel-inbox.pause-automation');
    Route::post('/crm/omnichannel-inbox/conversations/{conversation}/escalate-to-voice', [App\Http\Controllers\OmnichannelInboxController::class, 'escalateToCustomerVoice'])->name('crm.omnichannel-inbox.escalate-to-voice');

    Route::get('/crm/wa-broadcast', [App\Http\Controllers\WaBroadcastController::class, 'index'])->name('crm.wa-broadcast.index');
    Route::get('/crm/wa-broadcast/create', [App\Http\Controllers\WaBroadcastController::class, 'create'])->name('crm.wa-broadcast.create');
    Route::post('/crm/wa-broadcast/preview-recipients', [App\Http\Controllers\WaBroadcastController::class, 'previewRecipients'])->name('crm.wa-broadcast.preview');
    Route::get('/crm/wa-broadcast/templates', [App\Http\Controllers\WaBroadcastController::class, 'templates'])->name('crm.wa-broadcast.templates');
    Route::post('/crm/wa-broadcast/templates', [App\Http\Controllers\WaBroadcastController::class, 'storeTemplate'])->name('crm.wa-broadcast.templates.store');
    Route::post('/crm/wa-broadcast/campaigns', [App\Http\Controllers\WaBroadcastController::class, 'store'])->name('crm.wa-broadcast.store');
    Route::post('/crm/wa-broadcast/campaigns/{campaign}/start', [App\Http\Controllers\WaBroadcastController::class, 'start'])->name('crm.wa-broadcast.start');
    Route::post('/crm/wa-broadcast/campaigns/{campaign}/pause', [App\Http\Controllers\WaBroadcastController::class, 'pause'])->name('crm.wa-broadcast.pause');
    Route::get('/crm/wa-broadcast/campaigns/{campaign}', [App\Http\Controllers\WaBroadcastController::class, 'show'])->name('crm.wa-broadcast.show');
});

// Video Tutorial Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('video-tutorials/gallery', [VideoTutorialController::class, 'gallery'])->name('video-tutorials.gallery');
    Route::post('video-tutorials/{videoTutorial}/share-link', [VideoTutorialController::class, 'generateShareLink'])->name('video-tutorials.share-link');
    Route::resource('video-tutorials', VideoTutorialController::class);
    Route::patch('video-tutorials/{videoTutorial}/toggle-status', [VideoTutorialController::class, 'toggleStatus'])->name('video-tutorials.toggle-status');
    
    Route::resource('video-tutorial-groups', VideoTutorialGroupController::class);
    Route::patch('video-tutorial-groups/{videoTutorialGroup}/toggle-status', [VideoTutorialGroupController::class, 'toggleStatus'])->name('video-tutorial-groups.toggle-status');
});

// Test route for dropdown data
Route::get('/test/users-dropdown', function() {
    return app('App\Http\Controllers\UserController')->getDropdownData();
})->name('test.users-dropdown');

// Test route for user data
Route::get('/test/user-data', function () {
    $user = auth()->user();
    if (!$user) {
        return response()->json(['error' => 'Not authenticated'], 401);
    }
    
    return response()->json([
        'success' => true,
        'user' => $user->toArray(),
        'user_fields' => array_keys($user->getAttributes()),
    ]);
})->middleware('auth');

Route::middleware(['auth'])->group(function () {
    // Admin routes for managing user pins (must be before the user-specific routes)
    Route::get('admin/users/{userId}/pins', [UserPinController::class, 'getUserPins'])->name('users.pins.admin.index');
    Route::post('admin/users/{userId}/pins', [UserPinController::class, 'storeUserPin'])->name('users.pins.admin.store');
    Route::put('admin/user-pins/{id}', [UserPinController::class, 'updateUserPin'])->name('users.pins.admin.update');
    Route::delete('admin/user-pins/{id}', [UserPinController::class, 'destroyUserPin'])->name('users.pins.admin.destroy');
    
    // User-specific routes (for authenticated users managing their own pins)
    Route::prefix('users/{user}')->group(function () {
        Route::get('pins', [UserPinController::class, 'index'])->name('users.pins.index');
        Route::post('pins', [UserPinController::class, 'store'])->name('users.pins.store');
    });
    Route::put('user-pins/{id}', [UserPinController::class, 'update'])->name('users.pins.update');
    Route::delete('user-pins/{id}', [UserPinController::class, 'destroy'])->name('users.pins.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::resource('shifts', ShiftController::class);
    Route::get('api/divisions', [ShiftController::class, 'apiDivisions']);
});

Route::middleware(['auth'])->group(function () {
    Route::get('user-shifts/calendar', [UserShiftController::class, 'calendarView'])->name('user-shifts.calendar');
    Route::resource('user-shifts', UserShiftController::class)->only(['index', 'store']);
    
    // Organization Chart Routes
    Route::get('organization-chart', [App\Http\Controllers\OrganizationChartController::class, 'index'])->name('organization-chart.index');
    Route::get('api/organization-chart', [App\Http\Controllers\OrganizationChartController::class, 'getOrganizationData'])->name('organization-chart.data');
    Route::get('api/organization-chart/outlets', [App\Http\Controllers\OrganizationChartController::class, 'getOutlets'])->name('organization-chart.outlets');
    Route::get('api/organization-chart/outlet/{outletId}', [App\Http\Controllers\OrganizationChartController::class, 'getOrganizationByOutlet'])->name('organization-chart.outlet');
    Route::get('api/organization-chart/debug', [App\Http\Controllers\OrganizationChartController::class, 'debugData'])->name('organization-chart.debug');
    
    // Schedule/Attendance Correction Routes
    Route::get('schedule-attendance-correction', [ScheduleAttendanceCorrectionController::class, 'index'])->name('schedule-attendance-correction.index');
    Route::post('schedule-attendance-correction/schedule', [ScheduleAttendanceCorrectionController::class, 'updateSchedule'])->name('schedule-attendance-correction.schedule');
    Route::post('schedule-attendance-correction/attendance', [ScheduleAttendanceCorrectionController::class, 'updateAttendance'])->name('schedule-attendance-correction.attendance');
    Route::post('schedule-attendance-correction/manual-attendance', [ScheduleAttendanceCorrectionController::class, 'submitManualAttendance'])->name('schedule-attendance-correction.manual-attendance');
    Route::get('api/schedule-attendance-correction/check-manual-limit', [ScheduleAttendanceCorrectionController::class, 'checkManualAttendanceLimit'])->name('schedule-attendance-correction.check-manual-limit');
    Route::get('schedule-attendance-correction/history', [ScheduleAttendanceCorrectionController::class, 'getCorrectionHistory'])->name('schedule-attendance-correction.history');
    
    // Report Routes
    Route::get('schedule-attendance-correction/report', [ScheduleAttendanceCorrectionController::class, 'report'])->name('schedule-attendance-correction.report');
    Route::get('api/schedule-attendance-correction/report-data', [ScheduleAttendanceCorrectionController::class, 'getReportData'])->name('schedule-attendance-correction.report-data');
    Route::get('schedule-attendance-correction/export-report', [ScheduleAttendanceCorrectionController::class, 'exportReport'])->name('schedule-attendance-correction.export-report');
    
    // Approval Routes
    Route::get('api/schedule-attendance-correction/pending-approvals', [ScheduleAttendanceCorrectionController::class, 'getPendingApprovals'])->name('schedule-attendance-correction.pending-approvals');
    Route::post('api/schedule-attendance-correction/approve/{id}', [ScheduleAttendanceCorrectionController::class, 'approveCorrection'])->name('schedule-attendance-correction.approve');
    Route::post('api/schedule-attendance-correction/reject/{id}', [ScheduleAttendanceCorrectionController::class, 'rejectCorrection'])->name('schedule-attendance-correction.reject');
});

Route::get('/user-shifts/calendar/export-excel', [\App\Http\Controllers\UserShiftController::class, 'exportCalendarExcel'])->name('user-shifts.calendar.export-excel');

Route::resource('kalender-perusahaan', App\Http\Controllers\KalenderPerusahaanController::class);

Route::get('attendance-report', [App\Http\Controllers\AttendanceReportController::class, 'index']);
Route::get('attendance-report/detail', [App\Http\Controllers\AttendanceReportController::class, 'detail']);
Route::get('/attendance-report/shift-info', [\App\Http\Controllers\AttendanceReportController::class, 'shiftInfo']);
Route::get('/api/attendance-report/employees', [\App\Http\Controllers\AttendanceReportController::class, 'getEmployees']);
Route::get('attendance-report/export', [App\Http\Controllers\AttendanceReportController::class, 'exportExcel'])->name('attendance-report.export');
Route::get('attendance-report/employee-summary', [App\Http\Controllers\AttendanceReportController::class, 'employeeSummary'])->name('attendance-report.employee-summary');
Route::get('attendance-report/employee-summary/export', [App\Http\Controllers\AttendanceReportController::class, 'exportEmployeeSummary'])->name('attendance-report.employee-summary.export');
Route::get('attendance-report/employee-summary-attendance', [App\Http\Controllers\AttendanceReportController::class, 'employeeSummaryAttendance'])->name('attendance-report.employee-summary-attendance');
Route::post('attendance-report/employee-summary-attendance/export', [App\Http\Controllers\AttendanceReportController::class, 'exportEmployeeSummaryAttendance'])->name('attendance-report.employee-summary-attendance.export');

Route::get('/report/sales-simple/export-order-detail', [\App\Http\Controllers\Report\EngineeringReportController::class, 'exportOrderDetail'])->name('report.sales-simple.export-order-detail');
Route::get('/report/item-engineering/export', [\App\Http\Controllers\Report\EngineeringReportController::class, 'exportItemEngineering'])->name('report.item-engineering.export');

Route::get('/api/items/search-for-pr', [ItemController::class, 'searchForPr']);

// Job Vacancy Admin Panel
Route::prefix('admin/job-vacancy')->middleware(['auth'])->group(function () {
    Route::get('/', [\App\Http\Controllers\JobVacancyController::class, 'index']);
    Route::get('/applications', [\App\Http\Controllers\JobVacancyController::class, 'applicationsIndex']);
    Route::get('/recruitment-dashboard', [\App\Http\Controllers\JobVacancyController::class, 'recruitmentDashboard']);
    Route::get('/users/search', [\App\Http\Controllers\JobVacancyController::class, 'searchUsers']);
    Route::patch('/applications/{id}/progress', [\App\Http\Controllers\JobVacancyController::class, 'applicationUpdateProgress']);
    Route::patch('/{id}/recruitment-config', [\App\Http\Controllers\JobVacancyController::class, 'updateRecruitmentConfig']);
    Route::post('/', [\App\Http\Controllers\JobVacancyController::class, 'store']);
    Route::put('/{id}', [\App\Http\Controllers\JobVacancyController::class, 'update']);
    Route::delete('/{id}', [\App\Http\Controllers\JobVacancyController::class, 'destroy']);
    Route::patch('/{id}/set-active', [\App\Http\Controllers\JobVacancyController::class, 'setActive']);
    Route::get('/{id}', [\App\Http\Controllers\JobVacancyController::class, 'show']);
});

// Job Vacancy Public List (Landing Page)
Route::get('/job-vacancies', fn() => inertia('Landing/JobVacancyList'));
Route::get('/api/job-vacancies', [\App\Http\Controllers\JobVacancyController::class, 'publicList']);
Route::post('/api/job-vacancies/{id}/apply', [\App\Http\Controllers\JobVacancyController::class, 'applyPublic']);

// Menu Book Public Routes (Customer View - No Auth Required)
Route::get('/menu', [MenuBookController::class, 'customerIndex'])->name('menu.customer.index');
Route::get('/menu/outlet/{outlet}', [MenuBookController::class, 'customerOutlet'])->name('menu.customer.outlet');
Route::get('/menu/book/{menuBook}', [MenuBookController::class, 'customerShow'])->name('menu.customer.show');
Route::get('/menu/book/{menuBook}/self-order', [MenuBookController::class, 'customerSelfOrder'])->name('menu.customer.self-order');
Route::post('/menu/book/{menuBook}/self-order/checkout', [MenuBookController::class, 'customerSelfOrderCheckout'])->name('menu.customer.self-order.checkout');

Route::get('/payroll/master', [PayrollController::class, 'index'])->name('payroll.master');
Route::post('/payroll/master', [PayrollController::class, 'store'])->name('payroll.master.store');
Route::get('/payroll/master/template', [PayrollController::class, 'downloadTemplate'])->name('payroll.master.template');
Route::post('/payroll/master/import', [PayrollController::class, 'importExcel'])->name('payroll.master.import');

// Payroll Report Routes
Route::get('/payroll/finance-report', [App\Http\Controllers\PayrollFinanceReportController::class, 'index'])->name('payroll.finance-report');
Route::get('/payroll/finance-report/export', [App\Http\Controllers\PayrollFinanceReportController::class, 'export'])->name('payroll.finance-report.export');
Route::post('/payroll/finance-report/pay', [App\Http\Controllers\PayrollFinanceReportController::class, 'pay'])->name('payroll.finance-report.pay');
Route::post('/payroll/finance-report/rollback-payment', [App\Http\Controllers\PayrollFinanceReportController::class, 'rollbackPayment'])->name('payroll.finance-report.rollback-payment');
Route::get('/payroll/rekap', [App\Http\Controllers\PayrollRecapController::class, 'index'])->name('payroll.rekap');
Route::get('/payroll/rekap/export', [App\Http\Controllers\PayrollRecapController::class, 'export'])->name('payroll.rekap.export');
Route::get('/payroll/report', [App\Http\Controllers\PayrollReportController::class, 'index'])->name('payroll.report');
Route::get('/payroll/report/service-charge', [App\Http\Controllers\PayrollReportController::class, 'getServiceCharge'])->name('payroll.report.service-charge');
Route::get('/payroll/report/city-ledger-amount', [App\Http\Controllers\PayrollReportController::class, 'getCityLedgerAmount'])->name('payroll.report.city-ledger-amount');
Route::get('/payroll/report/export', [App\Http\Controllers\PayrollReportController::class, 'export'])->name('payroll.report.export');
Route::get('/payroll/report/attendance-detail', [App\Http\Controllers\PayrollReportController::class, 'getAttendanceDetail'])->name('payroll.report.attendance-detail');

// Custom Payroll Items Routes
Route::post('/payroll/report/custom-item/add', [App\Http\Controllers\PayrollReportController::class, 'addCustomItem'])->name('payroll.report.custom-item.add');
Route::delete('/payroll/report/custom-item/delete', [App\Http\Controllers\PayrollReportController::class, 'deleteCustomItem'])->name('payroll.report.custom-item.delete');
Route::get('/payroll/report/custom-items', [App\Http\Controllers\PayrollReportController::class, 'getCustomItems'])->name('payroll.report.custom-items');

// Print Payroll Route
Route::get('/payroll/report/print', [App\Http\Controllers\PayrollReportController::class, 'printPayroll'])->name('payroll.report.print');
Route::get('/payroll/report/show', [App\Http\Controllers\PayrollReportController::class, 'showPayroll'])->name('payroll.report.show');
Route::post('/payroll/report/generate', [App\Http\Controllers\PayrollReportController::class, 'generatePayroll'])->name('payroll.report.generate');
Route::post('/payroll/report/edit', [App\Http\Controllers\PayrollReportController::class, 'editPayroll'])->name('payroll.report.edit');
Route::post('/payroll/report/update-payment-method', [App\Http\Controllers\PayrollReportController::class, 'updatePaymentMethod'])->name('payroll.report.update-payment-method');
Route::post('/payroll/report/rollback', [App\Http\Controllers\PayrollReportController::class, 'rollbackPayroll'])->name('payroll.report.rollback');
Route::get('/payroll/report/status', [App\Http\Controllers\PayrollReportController::class, 'getPayrollStatus'])->name('payroll.report.status');
Route::post('/payroll/verify-pin', [App\Http\Controllers\PayrollReportController::class, 'verifyPayrollPin'])->name('payroll.verify-pin');
Route::get('/payroll/user-list', [App\Http\Controllers\PayrollReportController::class, 'getUserPayrollList'])->name('payroll.user-list');
Route::get('/payroll/user-slip-detail', [App\Http\Controllers\PayrollReportController::class, 'getUserPayrollSlipDetail'])->name('payroll.user-slip-detail');


// LMS Routes
Route::middleware(['auth'])->prefix('lms')->name('lms.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [App\Http\Controllers\LmsController::class, 'dashboard'])->name('dashboard');
    
    // Courses
    Route::get('/courses', [App\Http\Controllers\LmsController::class, 'courses'])->name('courses.index');
    Route::get('/courses/archived', [App\Http\Controllers\LmsController::class, 'archivedCourses'])->name('courses.archived');
    Route::post('/courses', [App\Http\Controllers\LmsController::class, 'storeCourse'])->name('courses.store');
    Route::get('/courses/{course}', [App\Http\Controllers\LmsController::class, 'showCourse'])->name('courses.show');
    Route::get('/courses/{course}/edit', [App\Http\Controllers\LmsController::class, 'editCourse'])->name('courses.edit');
    Route::put('/courses/{course}', [App\Http\Controllers\LmsController::class, 'updateCourse'])->name('courses.update');
    Route::put('/courses/{course}/archive', [App\Http\Controllers\LmsController::class, 'archiveCourse'])->name('courses.archive');
    Route::put('/courses/{course}/publish', [App\Http\Controllers\LmsController::class, 'publishCourse'])->name('courses.publish');
    Route::post('/courses/{course}/enroll', [App\Http\Controllers\LmsController::class, 'enroll'])->name('courses.enroll');
    Route::get('/courses/{course}/trainer-ratings', [App\Http\Controllers\LmsController::class, 'getCourseTrainerRatings'])->name('courses.trainer-ratings');
Route::get('/trainer-report', [App\Http\Controllers\LmsController::class, 'getTrainerReport'])->name('trainer-report');
Route::get('/trainer-report-page', function () {
    return Inertia::render('Lms/TrainerReport');
})->name('trainer-report-page');

// Training Report
Route::get('/training-report', [App\Http\Controllers\LmsController::class, 'getTrainingReport'])->name('training-report');
Route::get('/training-report-page', function () {
    return Inertia::render('Lms/TrainingReport');
})->name('training-report-page');


// Available trainings API
Route::get('/available-trainings', [App\Http\Controllers\LmsController::class, 'getAvailableTrainings'])->name('available-trainings');
Route::get('/employee-training-report', [App\Http\Controllers\LmsController::class, 'getEmployeeTrainingReport'])->name('employee-training-report');
Route::get('/employee-training-report-page', [App\Http\Controllers\LmsController::class, 'employeeTrainingReportPage'])->name('employee-training-report-page');

    
    // My Courses
    Route::get('/my-courses', [App\Http\Controllers\LmsController::class, 'myCourses'])->name('my-courses');
    
    // Reports
    Route::get('/reports', [App\Http\Controllers\LmsController::class, 'reports'])->name('reports');
    
    // File Management
    Route::post('/cleanup-files', [App\Http\Controllers\LmsController::class, 'cleanupInvalidFiles'])->name('cleanup-files');
    
    // Categories
    Route::resource('categories', App\Http\Controllers\LmsCategoryController::class);
    
    // Lessons - REMOVED - using sessions instead
    // Route::resource('lessons', App\Http\Controllers\LmsLessonController::class);
    
    // Enrollments
    Route::resource('enrollments', App\Http\Controllers\LmsEnrollmentController::class);
    
        // Quizzes
    Route::resource('quizzes', App\Http\Controllers\LmsQuizController::class);
    Route::resource('quizzes.questions', App\Http\Controllers\LmsQuizQuestionController::class)->except(['show']);
    
    // Questionnaire routes
    Route::resource('questionnaires', App\Http\Controllers\LmsQuestionnaireController::class);
    Route::resource('questionnaires.questions', App\Http\Controllers\LmsQuestionnaireQuestionController::class)->except(['show']);
    
    // Course Quiz and Questionnaire Management
    Route::post('/courses/{course}/quizzes/attach', [App\Http\Controllers\LmsController::class, 'attachQuiz'])->name('courses.quizzes.attach');
    Route::post('/courses/{course}/questionnaires/attach', [App\Http\Controllers\LmsController::class, 'attachQuestionnaire'])->name('courses.questionnaires.attach');
    
    // Course Curriculum
    Route::get('/courses/{course}/curriculum', [App\Http\Controllers\LmsController::class, 'showCourse'])->name('courses.curriculum');
    
    // Assignments
    Route::resource('assignments', App\Http\Controllers\LmsAssignmentController::class);
    
    // Certificates
    Route::resource('certificates', App\Http\Controllers\LmsCertificateController::class);
    
    // Certificate Templates
    Route::resource('certificate-templates', App\Http\Controllers\CertificateTemplateController::class);
    Route::get('/certificate-templates/{template}/preview', [App\Http\Controllers\CertificateTemplateController::class, 'preview'])
        ->name('certificate-templates.preview');
    
    // Certificate Download
    Route::get('/certificates/{certificate}/download', [App\Http\Controllers\LmsCertificateController::class, 'download'])
        ->name('certificates.download');
    
    // Certificate Preview
    Route::get('/certificates/{certificate}/preview', [App\Http\Controllers\LmsCertificateController::class, 'preview'])
        ->name('certificates.preview');
    
    // Issue certificates for a training schedule (attended participants)
    Route::post('/schedules/{schedule}/issue-certificates', [TrainingScheduleController::class, 'issueCertificates'])
        ->name('schedules.issue-certificates');
    
    // Discussions
    Route::resource('discussions', App\Http\Controllers\LmsDiscussionController::class);
    
    // Quiz Report
    Route::get('/quiz-report', [App\Http\Controllers\LmsController::class, 'getQuizReport'])->name('quiz-report');
    Route::get('/quiz-report-page', function () {
        return Inertia::render('Lms/QuizReport');
    })->name('quiz-report-page');
});

// Training Schedule Routes
Route::middleware(['auth', 'verified'])->prefix('lms')->name('lms.')->group(function () {
    // Training Schedules
    Route::get('/schedules', [TrainingScheduleController::class, 'index'])->name('schedules.index');
    Route::get('/schedules/create', [TrainingScheduleController::class, 'create'])->name('schedules.create');
    Route::post('/schedules', [TrainingScheduleController::class, 'store'])->name('schedules.store');
    Route::get('/schedules/{schedule}', [TrainingScheduleController::class, 'show'])->name('schedules.show');
    Route::get('/schedules/{schedule}/edit', [TrainingScheduleController::class, 'edit'])->name('schedules.edit');
    Route::put('/schedules/{schedule}', [TrainingScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{schedule}', [TrainingScheduleController::class, 'destroy'])->name('schedules.destroy');
    
    // Invitations
    Route::post('/schedules/{schedule}/invite', [TrainingScheduleController::class, 'inviteParticipants'])->name('schedules.invite');
    Route::delete('/schedules/{schedule}/participants/{invitation}', [TrainingScheduleController::class, 'removeParticipant'])->name('schedules.remove-participant');
Route::put('/schedules/{schedule}/participants/{invitation}/mark-attended', [TrainingScheduleController::class, 'markAttended'])->name('schedules.mark-attended');
    
    // QR Code Check-in/out
    Route::post('/check-in', [TrainingScheduleController::class, 'checkIn'])->name('check-in');
    Route::post('/check-out', [TrainingScheduleController::class, 'checkOut'])->name('check-out');
    
    // Auto complete
    Route::post('/auto-complete', [TrainingScheduleController::class, 'autoComplete'])->name('auto-complete');
    
    // Export attendance
    Route::get('/schedules/{schedule}/export-attendance', [TrainingScheduleController::class, 'exportAttendance'])->name('schedules.export-attendance');
    
        // Flexible trainer management
        Route::post('/schedules/{schedule}/assign-trainer', [TrainingScheduleController::class, 'assignTrainer'])->name('schedules.assign-trainer');
        Route::delete('/schedules/{schedule}/trainers/{trainer}', [TrainingScheduleController::class, 'removeTrainer'])->name('schedules.remove-trainer');
        Route::put('/schedules/{schedule}/trainers/{trainer}/hours', [TrainingScheduleController::class, 'updateTrainerHours'])->name('schedules.update-trainer-hours');
        Route::get('/schedules/{schedule}/trainers', [TrainingScheduleController::class, 'getScheduleTrainers'])->name('schedules.trainers');
        Route::get('/schedules/{schedule}/relevant-participants', [TrainingScheduleController::class, 'getRelevantParticipants'])->name('schedules.relevant-participants');
        
        // Trainer invitation management
        Route::post('/schedules/{schedule}/invite-trainers', [TrainingScheduleController::class, 'inviteTrainers'])->name('schedules.invite-trainers');
        Route::put('/schedules/{schedule}/set-primary-trainer/{trainer}', [TrainingScheduleController::class, 'setPrimaryTrainer'])->name('schedules.set-primary-trainer');
        
        // Training notifications
        Route::get('/training-notifications', [TrainingScheduleController::class, 'getTrainingNotifications'])->name('training-notifications');
        Route::get('/training-history', [TrainingScheduleController::class, 'getTrainingHistory'])->name('training-history');
        Route::put('/schedules/{id}/status', [TrainingScheduleController::class, 'updateTrainingStatus'])->name('schedules.update-status');
        Route::post('/schedules/{id}/generate-certificates', [TrainingScheduleController::class, 'generateCertificatesForCompletedTraining'])->name('schedules.generate-certificates');
        Route::get('/schedules/{id}/reviews', [TrainingScheduleController::class, 'getTrainingReviews'])->name('schedules.reviews');
        Route::get('/schedules/{id}/trainer-ratings', [TrainingScheduleController::class, 'getTrainerRatings'])->name('schedules.trainer-ratings');
});

// LMS Curriculum Routes
Route::middleware(['auth', 'verified'])->prefix('lms/courses/{course}/curriculum')->name('lms.curriculum.')->group(function () {
    Route::get('/', [LmsCurriculumController::class, 'index'])->name('index');
    
    // Curriculum Sessions
    Route::post('/sessions', [LmsCurriculumController::class, 'storeSession'])->name('sessions.store');
    Route::put('/sessions/{item}', [LmsCurriculumController::class, 'updateSession'])->name('sessions.update');
    Route::delete('/sessions/{item}', [LmsCurriculumController::class, 'destroySession'])->name('sessions.destroy');
    Route::post('/reorder', [LmsCurriculumController::class, 'reorderItems'])->name('reorder');
    
    // Curriculum Materials
    Route::post('/sessions/{item}/materials', [LmsCurriculumController::class, 'storeMaterial'])->name('materials.store');
    Route::put('/sessions/{item}/materials/{material}', [LmsCurriculumController::class, 'updateMaterial'])->name('materials.update');
    Route::delete('/sessions/{item}/materials/{material}', [LmsCurriculumController::class, 'destroyMaterial'])->name('materials.destroy');
});

// LMS Curriculum Page Route
Route::middleware(['auth', 'verified'])->get('/lms/courses/{course}/curriculum-page', function ($course) {
    $courseData = \App\Models\LmsCourse::findOrFail($course);
    return Inertia::render('Lms/Courses/Curriculum/Index', ['course' => $courseData]);
})->name('lms.courses.curriculum');

// Training Compliance Routes
Route::middleware(['auth', 'verified'])->prefix('training')->name('training.')->group(function () {
    // Compliance Dashboard
    Route::get('/compliance/dashboard', [TrainingComplianceController::class, 'dashboard'])->name('compliance.dashboard');
    
    // Compliance Reports
    Route::get('/compliance/report', [TrainingComplianceController::class, 'complianceReport'])->name('compliance.report');
    Route::get('/compliance/user/{user}', [TrainingComplianceController::class, 'userCompliance'])->name('compliance.user');
    
    // Trainer Reports
    Route::get('/compliance/trainer-report', [TrainingComplianceController::class, 'trainerReport'])->name('compliance.trainer-report');
    Route::get('/compliance/trainer/{trainer}', [TrainingComplianceController::class, 'trainerDetail'])->name('compliance.trainer');
    
    // Course Reports
    Route::get('/compliance/course-report', [TrainingComplianceController::class, 'courseReport'])->name('compliance.course-report');
    
    // Export
    Route::get('/compliance/export', [TrainingComplianceController::class, 'exportComplianceReport'])->name('compliance.export');
});

// Jabatan Training Management Routes
Route::middleware(['auth', 'verified'])->prefix('jabatan-training')->name('jabatan-training.')->group(function () {
    Route::get('/', [JabatanTrainingController::class, 'index'])->name('index');
    Route::get('/create', [JabatanTrainingController::class, 'create'])->name('create');
    Route::post('/', [JabatanTrainingController::class, 'store'])->name('store');
    Route::get('/{jabatanTraining}', [JabatanTrainingController::class, 'show'])->name('show');
    Route::get('/{jabatanTraining}/edit', [JabatanTrainingController::class, 'edit'])->name('edit');
    Route::put('/{jabatanTraining}', [JabatanTrainingController::class, 'update'])->name('update');
    Route::delete('/{jabatanTraining}', [JabatanTrainingController::class, 'destroy'])->name('destroy');
    
    // Bulk operations
    Route::post('/bulk-assign', [JabatanTrainingController::class, 'bulkAssign'])->name('bulk-assign');
    
    // API endpoints
    Route::get('/api/jabatan/{jabatan}/trainings', [JabatanTrainingController::class, 'getTrainingsForJabatan'])->name('api.jabatan.trainings');
    Route::get('/api/jabatan/{jabatan}/users', [JabatanTrainingController::class, 'getUsersForJabatan'])->name('api.jabatan.users');
});

  // Attendance Routes
  Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/attendance-tracking', [\App\Http\Controllers\AttendanceTrackingController::class, 'index'])->name('attendance-tracking.index');
    Route::get('/api/attendance-tracking/outlet-detail', [\App\Http\Controllers\AttendanceTrackingController::class, 'outletDetail'])->name('api.attendance-tracking.outlet-detail');
    Route::get('/attendance', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/api/attendance/data', [\App\Http\Controllers\AttendanceController::class, 'getAttendanceDataApi'])->name('api.attendance.data');
    Route::get('/api/attendance/calendar-data', [\App\Http\Controllers\AttendanceController::class, 'getCalendarData'])->name('api.attendance.calendar-data');
    Route::post('/api/attendance/absent-request', [\App\Http\Controllers\AttendanceController::class, 'submitAbsentRequest'])->name('api.attendance.absent-request');
    Route::get('/api/attendance/approvers', [\App\Http\Controllers\AttendanceController::class, 'getApprovers'])->name('api.attendance.approvers');
    Route::post('/api/attendance/cancel-leave/{id}', [\App\Http\Controllers\AttendanceController::class, 'cancelLeaveRequest'])->name('api.attendance.cancel-leave');
    Route::get('/api/attendance/correction-form', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'getMyAttendanceCorrectionForm'])->name('api.attendance.correction-form');
    Route::post('/api/attendance/correction-request', [\App\Http\Controllers\ScheduleAttendanceCorrectionController::class, 'submitMyAttendanceCorrection'])->name('api.attendance.correction-request');
    
    // Absent Report Routes
    Route::get('/attendance/report', [\App\Http\Controllers\AttendanceController::class, 'report'])->name('attendance.report');
    Route::get('/attendance/report/data', [\App\Http\Controllers\AttendanceController::class, 'getReportData'])->name('attendance.report.data');
    Route::get('/attendance/report/export', [\App\Http\Controllers\AttendanceController::class, 'exportReport'])->name('attendance.report.export');
  });

// Approval Routes
// Notification routes (must be before approval routes to avoid conflict)
Route::middleware(['auth'])->prefix('api')->group(function () {
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('api.notifications');
    Route::get('/notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('api.notifications.unread-count');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('api.notifications.mark-read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('api.notifications.mark-all-read');
    
    // Web Device Token Routes (for web browser push notifications)
    Route::post('/web/device-token/register', [\App\Http\Controllers\Api\WebDeviceTokenController::class, 'register'])->name('api.web.device-token.register');
    Route::post('/web/device-token/unregister', [\App\Http\Controllers\Api\WebDeviceTokenController::class, 'unregister'])->name('api.web.device-token.unregister');
});

Route::middleware(['auth', 'verified'])->prefix('api/approval')->group(function () {
    Route::get('/pending', [\App\Http\Controllers\ApprovalController::class, 'getPendingApprovals'])->name('api.approval.pending');
    Route::get('/pending-hrd', [\App\Http\Controllers\ApprovalController::class, 'getPendingHrdApprovals'])->name('api.approval.pending-hrd');
    Route::get('/leave-summary', [\App\Http\Controllers\ApprovalController::class, 'getLeaveApprovalSummary'])->name('api.approval.leave-summary');
    Route::get('/pending-supervisor-queue', [\App\Http\Controllers\ApprovalController::class, 'getPendingSupervisorQueue'])->name('api.approval.pending-supervisor-queue');
    Route::get('/stats', [\App\Http\Controllers\ApprovalController::class, 'getApprovalStats'])->name('api.approval.stats');
    Route::get('/my-requests', [\App\Http\Controllers\ApprovalController::class, 'getMyRequests'])->name('api.approval.my-requests');
    Route::get('/notifications', [\App\Http\Controllers\ApprovalController::class, 'getNotifications'])->name('api.approval.notifications');
    Route::post('/notifications/{id}/mark-read', [\App\Http\Controllers\ApprovalController::class, 'markNotificationAsRead'])->name('api.approval.notifications.mark-read');
    Route::get('/{id}', [\App\Http\Controllers\ApprovalController::class, 'getApprovalDetails'])->name('api.approval.details');
    Route::post('/{id}/approve', [\App\Http\Controllers\ApprovalController::class, 'approve'])->name('api.approval.approve');
    Route::post('/{id}/reject', [\App\Http\Controllers\ApprovalController::class, 'reject'])->name('api.approval.reject');
    Route::post('/{id}/hrd-approve', [\App\Http\Controllers\ApprovalController::class, 'hrdApprove'])->name('api.approval.hrd-approve');
    Route::post('/{id}/hrd-reject', [\App\Http\Controllers\ApprovalController::class, 'hrdReject'])->name('api.approval.hrd-reject');
});

// CCTV Access Request Routes
Route::middleware(['auth', 'verified'])->group(function () {
    // Frontend page route
    Route::get('/cctv-access-requests', [\App\Http\Controllers\CctvAccessRequestController::class, 'indexPage'])->name('cctv-access-requests.index');
    Route::get('/cctv-access-requests/{id}/playback/{fileIndex}', [\App\Http\Controllers\CctvAccessRequestController::class, 'servePlaybackFile'])->name('cctv-access-requests.playback');
    
    // API routes
    Route::prefix('api/cctv-access-requests')->group(function () {
        Route::get('/', [\App\Http\Controllers\CctvAccessRequestController::class, 'index'])->name('api.cctv-access-requests.index');
        Route::get('/pending-approvals', [\App\Http\Controllers\CctvAccessRequestController::class, 'getPendingApprovals'])->name('api.cctv-access-requests.pending-approvals');
        Route::post('/{id}/upload-playback', [\App\Http\Controllers\CctvAccessRequestController::class, 'uploadPlayback'])->name('api.cctv-access-requests.upload-playback');
        Route::get('/my-requests', [\App\Http\Controllers\CctvAccessRequestController::class, 'getMyRequests'])->name('api.cctv-access-requests.my-requests');
        Route::get('/stats', [\App\Http\Controllers\CctvAccessRequestController::class, 'getStats'])->name('api.cctv-access-requests.stats');
        Route::post('/', [\App\Http\Controllers\CctvAccessRequestController::class, 'store'])->name('api.cctv-access-requests.store');
        Route::get('/{id}', [\App\Http\Controllers\CctvAccessRequestController::class, 'show'])->name('api.cctv-access-requests.show');
        Route::put('/{id}', [\App\Http\Controllers\CctvAccessRequestController::class, 'update'])->name('api.cctv-access-requests.update');
        Route::delete('/{id}', [\App\Http\Controllers\CctvAccessRequestController::class, 'destroy'])->name('api.cctv-access-requests.destroy');
        Route::post('/{id}/approve', [\App\Http\Controllers\CctvAccessRequestController::class, 'approve'])->name('api.cctv-access-requests.approve');
        Route::post('/{id}/reject', [\App\Http\Controllers\CctvAccessRequestController::class, 'reject'])->name('api.cctv-access-requests.reject');
        Route::post('/{id}/revoke', [\App\Http\Controllers\CctvAccessRequestController::class, 'revoke'])->name('api.cctv-access-requests.revoke');
    });
});

// Holiday Attendance Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/holiday-attendance', [\App\Http\Controllers\HolidayAttendanceController::class, 'index'])->name('holiday-attendance.index');
    Route::post('/api/holiday-attendance/process', [\App\Http\Controllers\HolidayAttendanceController::class, 'processHoliday'])->name('api.holiday-attendance.process');
    Route::post('/api/holiday-attendance/inject-manual-ph', [\App\Http\Controllers\HolidayAttendanceController::class, 'injectManualSaldoPh'])->name('api.holiday-attendance.inject-manual-ph');
    Route::get('/api/holiday-attendance/workers', [\App\Http\Controllers\HolidayAttendanceController::class, 'getHolidayWorkers'])->name('api.holiday-attendance.workers');
    Route::get('/api/holiday-attendance/employee-history/{userId}', [\App\Http\Controllers\HolidayAttendanceController::class, 'getEmployeeHistory'])->name('api.holiday-attendance.employee-history');
    Route::post('/api/holiday-attendance/use-extra-off', [\App\Http\Controllers\HolidayAttendanceController::class, 'useExtraOffDay'])->name('api.holiday-attendance.use-extra-off');
    Route::get('/api/holiday-attendance/my-extra-off-days', [\App\Http\Controllers\HolidayAttendanceController::class, 'getMyExtraOffDays'])->name('api.holiday-attendance.my-extra-off-days');
    Route::post('/api/holiday-attendance/use-partial-balance', [\App\Http\Controllers\HolidayAttendanceController::class, 'usePartialPublicHolidayBalance'])->name('api.holiday-attendance.use-partial-balance');
    Route::post('/api/holiday-attendance/use-balance-auto', [\App\Http\Controllers\HolidayAttendanceController::class, 'usePublicHolidayBalanceAuto'])->name('api.holiday-attendance.use-balance-auto');
    Route::get('/api/holiday-attendance/statistics', [\App\Http\Controllers\HolidayAttendanceController::class, 'getStatistics'])->name('api.holiday-attendance.statistics');
    Route::get('/holiday-attendance/export', [\App\Http\Controllers\HolidayAttendanceController::class, 'export'])->name('holiday-attendance.export');
    
    // Extra Off Report Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/extra-off-report', [\App\Http\Controllers\ExtraOffReportController::class, 'index'])->name('extra-off-report.index');
    Route::get('/api/extra-off-report/data', [\App\Http\Controllers\ExtraOffReportController::class, 'getReportData'])->name('api.extra-off-report.data');
    Route::get('/api/extra-off-report/export', [\App\Http\Controllers\ExtraOffReportController::class, 'export'])->name('api.extra-off-report.export');
    Route::get('/api/users', [\App\Http\Controllers\ExtraOffReportController::class, 'getUsers'])->name('api.users');
    
    // Delete routes
    Route::delete('/api/extra-off-report/extra-off/{id}', [\App\Http\Controllers\ExtraOffReportController::class, 'deleteExtraOff'])->name('api.extra-off-report.delete-extra-off');
    Route::delete('/api/extra-off-report/public-holiday/{id}', [\App\Http\Controllers\ExtraOffReportController::class, 'deletePublicHoliday'])->name('api.extra-off-report.delete-public-holiday');
    Route::delete('/api/extra-off-report/extra-off-multiple', [\App\Http\Controllers\ExtraOffReportController::class, 'multipleDeleteExtraOff'])->name('api.extra-off-report.multiple-delete-extra-off');
    Route::delete('/api/extra-off-report/public-holiday-multiple', [\App\Http\Controllers\ExtraOffReportController::class, 'multipleDeletePublicHoliday'])->name('api.extra-off-report.multiple-delete-public-holiday');
});

// Extra Off API Routes
    Route::prefix('api/extra-off')->group(function () {
        // User routes (authenticated users)
        Route::get('/balance', [\App\Http\Controllers\ExtraOffController::class, 'getBalance'])->name('api.extra-off.balance');
        Route::get('/transactions', [\App\Http\Controllers\ExtraOffController::class, 'getTransactions'])->name('api.extra-off.transactions');
        Route::post('/use', [\App\Http\Controllers\ExtraOffController::class, 'useExtraOff'])->name('api.extra-off.use');
        
        // Admin routes (require authentication only for now)
        Route::post('/adjust', [\App\Http\Controllers\ExtraOffController::class, 'adjustBalance'])->name('api.extra-off.adjust');
        Route::post('/detect', [\App\Http\Controllers\ExtraOffController::class, 'detect'])->name('api.extra-off.detect');
        Route::get('/detect', [\App\Http\Controllers\ExtraOffController::class, 'detectUnscheduledWork'])->name('api.extra-off.detect.get');
        Route::get('/statistics', [\App\Http\Controllers\ExtraOffController::class, 'getStatistics'])->name('api.extra-off.statistics');
        Route::post('/initialize', [\App\Http\Controllers\ExtraOffController::class, 'initializeBalances'])->name('api.extra-off.initialize');
        Route::get('/balances', [\App\Http\Controllers\ExtraOffController::class, 'getAllBalances'])->name('api.extra-off.balances');
        Route::get('/all-transactions', [\App\Http\Controllers\ExtraOffController::class, 'getAllTransactionsSimple'])->name('api.extra-off.all-transactions');
        Route::post('/update-descriptions', [\App\Http\Controllers\ExtraOffController::class, 'updateTransactionDescriptions'])->name('api.extra-off.update-descriptions');
    });
});

// Calendar API routes
Route::middleware(['auth'])->group(function () {
    Route::get('/api/holidays', [App\Http\Controllers\CalendarController::class, 'getHolidays']);
    Route::get('/api/reminders', [App\Http\Controllers\CalendarController::class, 'getReminders']);
    Route::post('/api/reminders', [App\Http\Controllers\CalendarController::class, 'storeReminder']);
    Route::delete('/api/reminders/{id}', [App\Http\Controllers\CalendarController::class, 'deleteReminder']);
    Route::get('/api/users/data', [App\Http\Controllers\CalendarController::class, 'getUsersData']);
    Route::get('/api/just-academy/home-schedules', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'homeSchedules']);
});

// Notes API routes
Route::middleware(['auth'])->group(function () {
    Route::get('/api/notes', [App\Http\Controllers\NotesController::class, 'index']);
    Route::post('/api/notes', [App\Http\Controllers\NotesController::class, 'store']);
    Route::delete('/api/notes/{id}', [App\Http\Controllers\NotesController::class, 'destroy']);
});

// Live Support API routes
Route::middleware(['auth'])->group(function () {
    // User routes
    Route::get('/api/support/conversations', [App\Http\Controllers\LiveSupportController::class, 'getUserConversations']);
    Route::post('/api/support/conversations', [App\Http\Controllers\LiveSupportController::class, 'createConversation']);
    Route::get('/api/support/conversations/{id}/messages', [App\Http\Controllers\LiveSupportController::class, 'getConversationMessages']);
    Route::post('/api/support/conversations/{id}/messages', [App\Http\Controllers\LiveSupportController::class, 'sendMessage']);
    Route::post('/api/support/conversations/{id}/mark-read', [App\Http\Controllers\LiveSupportController::class, 'markMessagesAsRead']);
    
    // Admin routes
    Route::get('/api/support/admin/conversations', [App\Http\Controllers\LiveSupportController::class, 'getAllConversations']);
    Route::get('/api/support/admin/mention-users', [App\Http\Controllers\LiveSupportController::class, 'searchMentionUsers']);
    Route::post('/api/support/admin/conversations/{id}/reply', [App\Http\Controllers\LiveSupportController::class, 'adminReply']);
    Route::put('/api/support/admin/conversations/{id}/status', [App\Http\Controllers\LiveSupportController::class, 'updateConversationStatus']);
});

// Support Admin Panel
Route::middleware(['auth'])->group(function () {
    Route::get('/support/admin', [App\Http\Controllers\SupportAdminController::class, 'index'])->name('support.admin');
});

// Birthday API routes
Route::middleware(['auth'])->group(function () {
    Route::get('/api/birthdays', [App\Http\Controllers\BirthdayController::class, 'getBirthdays']);
});

// Locked Budget Food Categories routes
Route::middleware(['auth'])->group(function () {
    Route::resource('locked-budget-food-categories', App\Http\Controllers\LockedBudgetFoodCategoryController::class);
});

// Employee Survey routes
Route::middleware(['auth'])->group(function () {
    Route::resource('employee-survey', App\Http\Controllers\EmployeeSurveyController::class);
    Route::get('/employee-survey-report', [App\Http\Controllers\EmployeeSurveyController::class, 'report'])->name('employee-survey.report');
});

// Bank Account routes
Route::middleware(['auth'])->group(function () {
    Route::resource('bank-accounts', App\Http\Controllers\BankAccountController::class);
    Route::get('/bank-accounts/by-outlet', [App\Http\Controllers\BankAccountController::class, 'getByOutlet'])->name('bank-accounts.by-outlet');
});

// Bank Book routes
Route::middleware(['auth'])->group(function () {
    // Export route must be defined before resource route to avoid route conflict
    Route::get('/bank-books/export', [App\Http\Controllers\BankBookController::class, 'export'])->name('bank-books.export');
    Route::get('/bank-books/opening-balance/preview', [App\Http\Controllers\BankBookController::class, 'openingBalancePreview'])->name('bank-books.opening-balance.preview');
    Route::post('/bank-books/opening-balance', [App\Http\Controllers\BankBookController::class, 'storeOpeningBalance'])->name('bank-books.opening-balance.store');
    // Show route must be defined after create/edit routes to avoid route conflict
    Route::get('/bank-books/{bank_book}', [App\Http\Controllers\BankBookController::class, 'show'])->name('bank-books.show')->where('bank_book', '[0-9]+');
    Route::resource('bank-books', App\Http\Controllers\BankBookController::class)->except(['show']);
});

// Asset Management routes
Route::middleware(['auth'])->prefix('asset-management')->name('asset-management.')->group(function () {
    // Asset Categories
    Route::resource('categories', App\Http\Controllers\AssetManagement\AssetCategoryController::class);
    Route::patch('categories/{id}/toggle-status', [App\Http\Controllers\AssetManagement\AssetCategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
    
    // Assets
    Route::resource('assets', App\Http\Controllers\AssetManagement\AssetController::class);
    Route::get('assets/{id}/qr-code', [App\Http\Controllers\AssetManagement\AssetController::class, 'generateQrCode'])->name('assets.qr-code');
    Route::post('assets/{id}/generate-qr-code', [App\Http\Controllers\AssetManagement\AssetController::class, 'generateQrCodeImage'])->name('assets.generate-qr-code');
    Route::post('assets/create-brand', [App\Http\Controllers\AssetManagement\AssetController::class, 'createBrand'])->name('assets.create-brand');
    
    // Asset Transfers
    Route::resource('transfers', App\Http\Controllers\AssetManagement\AssetTransferController::class);
    Route::post('transfers/{id}/approve', [App\Http\Controllers\AssetManagement\AssetTransferController::class, 'approve'])->name('transfers.approve');
    Route::post('transfers/{id}/reject', [App\Http\Controllers\AssetManagement\AssetTransferController::class, 'reject'])->name('transfers.reject');
    Route::post('transfers/{id}/complete', [App\Http\Controllers\AssetManagement\AssetTransferController::class, 'complete'])->name('transfers.complete');
    
    // Asset Maintenance Schedules
    Route::resource('maintenance-schedules', App\Http\Controllers\AssetManagement\AssetMaintenanceScheduleController::class);
    Route::patch('maintenance-schedules/{id}/toggle-status', [App\Http\Controllers\AssetManagement\AssetMaintenanceScheduleController::class, 'toggleStatus'])->name('maintenance-schedules.toggle-status');
    
    // Asset Maintenances
    Route::resource('maintenances', App\Http\Controllers\AssetManagement\AssetMaintenanceController::class);
    Route::post('maintenances/{id}/complete', [App\Http\Controllers\AssetManagement\AssetMaintenanceController::class, 'complete'])->name('maintenances.complete');
    
    // Asset Disposals
    Route::resource('disposals', App\Http\Controllers\AssetManagement\AssetDisposalController::class);
    Route::post('disposals/{id}/approve', [App\Http\Controllers\AssetManagement\AssetDisposalController::class, 'approve'])->name('disposals.approve');
    Route::post('disposals/{id}/reject', [App\Http\Controllers\AssetManagement\AssetDisposalController::class, 'reject'])->name('disposals.reject');
    Route::post('disposals/{id}/complete', [App\Http\Controllers\AssetManagement\AssetDisposalController::class, 'complete'])->name('disposals.complete');
    
    // Asset Documents
    Route::resource('documents', App\Http\Controllers\AssetManagement\AssetDocumentController::class);
    Route::get('documents/{id}/download', [App\Http\Controllers\AssetManagement\AssetDocumentController::class, 'download'])->name('documents.download');
    
    // Asset Depreciation
    Route::get('depreciations/{asset_id}', [App\Http\Controllers\AssetManagement\AssetDepreciationController::class, 'show'])->name('depreciations.show');
    Route::post('depreciations/{asset_id}/calculate', [App\Http\Controllers\AssetManagement\AssetDepreciationController::class, 'calculate'])->name('depreciations.calculate');
    Route::get('depreciations/{asset_id}/history', [App\Http\Controllers\AssetManagement\AssetDepreciationController::class, 'history'])->name('depreciations.history');
    
    // Reports & Dashboard
    Route::get('dashboard', [App\Http\Controllers\AssetManagement\AssetDashboardController::class, 'index'])->name('dashboard.index');
    Route::get('reports/asset-register', [App\Http\Controllers\AssetManagement\AssetReportController::class, 'assetRegister'])->name('reports.asset-register');
    Route::get('reports/asset-by-outlet', [App\Http\Controllers\AssetManagement\AssetReportController::class, 'assetByOutlet'])->name('reports.asset-by-outlet');
    Route::get('reports/asset-by-category', [App\Http\Controllers\AssetManagement\AssetReportController::class, 'assetByCategory'])->name('reports.asset-by-category');
    Route::get('reports/maintenance-history', [App\Http\Controllers\AssetManagement\AssetReportController::class, 'maintenanceHistory'])->name('reports.maintenance-history');
    Route::get('reports/transfer-history', [App\Http\Controllers\AssetManagement\AssetReportController::class, 'transferHistory'])->name('reports.transfer-history');
    Route::get('reports/depreciation', [App\Http\Controllers\AssetManagement\AssetReportController::class, 'depreciation'])->name('reports.depreciation');
    Route::get('reports/asset-value', [App\Http\Controllers\AssetManagement\AssetReportController::class, 'assetValue'])->name('reports.asset-value');
});

// Member Apps Settings routes
Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::get('/member-apps-settings', [App\Http\Controllers\MemberAppsSettingsController::class, 'index'])->name('member-apps-settings.index');
    
    // Banner routes
    Route::post('/member-apps-settings/banner', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeBanner'])->name('member-apps-settings.banner.store');
    Route::put('/member-apps-settings/banner/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateBanner'])->name('member-apps-settings.banner.update');
    Route::delete('/member-apps-settings/banner/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteBanner'])->name('member-apps-settings.banner.delete');
    
    // Reward routes
    Route::post('/member-apps-settings/reward', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeReward'])->name('member-apps-settings.reward.store');
    Route::put('/member-apps-settings/reward/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateReward'])->name('member-apps-settings.reward.update');
    Route::delete('/member-apps-settings/reward/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteReward'])->name('member-apps-settings.reward.delete');
    Route::get('/member-apps-settings/items', [App\Http\Controllers\MemberAppsSettingsController::class, 'getItems'])->name('member-apps-settings.items');
    
    // Challenge routes
    Route::get('/challenges', [App\Http\Controllers\ChallengeController::class, 'index'])->name('challenges.index');
    Route::get('/challenges/create', [App\Http\Controllers\ChallengeController::class, 'create'])->name('challenges.create');
    Route::post('/challenges', [App\Http\Controllers\ChallengeController::class, 'store'])->name('challenges.store');
    Route::get('/challenges/{challenge}', [App\Http\Controllers\ChallengeController::class, 'show'])->name('challenges.show');
    Route::get('/challenges/{challenge}/edit', [App\Http\Controllers\ChallengeController::class, 'edit'])->name('challenges.edit');
    Route::put('/challenges/{challenge}', [App\Http\Controllers\ChallengeController::class, 'update'])->name('challenges.update');
    Route::delete('/challenges/{challenge}', [App\Http\Controllers\ChallengeController::class, 'destroy'])->name('challenges.destroy');
    Route::patch('/challenges/{challenge}/toggle-status', [App\Http\Controllers\ChallengeController::class, 'toggleStatus'])->name('challenges.toggle-status');
    
    // Challenge API routes
    Route::get('/api/challenge-items', [App\Http\Controllers\ChallengeController::class, 'getChallengeItems'])->name('api.challenge-items');
    Route::get('/api/challenge-type-config', [App\Http\Controllers\ChallengeController::class, 'getChallengeTypeConfig'])->name('api.challenge-type-config');
    
    // Legacy challenge routes (keep for backward compatibility)
    Route::get('/member-apps-settings/challenge/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'showChallenge'])->name('member-apps-settings.challenge.show');
    Route::post('/member-apps-settings/challenge', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeChallenge'])->name('member-apps-settings.challenge.store');
    Route::put('/member-apps-settings/challenge/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateChallenge'])->name('member-apps-settings.challenge.update');
    Route::delete('/member-apps-settings/challenge/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteChallenge'])->name('member-apps-settings.challenge.delete');
    
    // Whats On routes
    Route::post('/member-apps-settings/whats-on', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeWhatsOn'])->name('member-apps-settings.whats-on.store');
    Route::put('/member-apps-settings/whats-on/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateWhatsOn'])->name('member-apps-settings.whats-on.update');
    Route::delete('/member-apps-settings/whats-on/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteWhatsOn'])->name('member-apps-settings.whats-on.delete');
    
// Whats On Category routes
Route::post('/member-apps-settings/whats-on-category', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeWhatsOnCategory'])->name('member-apps-settings.whats-on-category.store');
Route::put('/member-apps-settings/whats-on-category/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateWhatsOnCategory'])->name('member-apps-settings.whats-on-category.update');
Route::delete('/member-apps-settings/whats-on-category/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteWhatsOnCategory'])->name('member-apps-settings.whats-on-category.delete');

    // FAQ routes
    Route::post('/member-apps-settings/faq', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeFaq'])->name('member-apps-settings.faq.store');
    Route::put('/member-apps-settings/faq/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateFaq'])->name('member-apps-settings.faq.update');
    Route::delete('/member-apps-settings/faq/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteFaq'])->name('member-apps-settings.faq.delete');
    
    // Terms & Conditions routes
    Route::post('/member-apps-settings/term-condition', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeTermCondition'])->name('member-apps-settings.term-condition.store');
    Route::put('/member-apps-settings/term-condition/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateTermCondition'])->name('member-apps-settings.term-condition.update');
    Route::delete('/member-apps-settings/term-condition/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteTermCondition'])->name('member-apps-settings.term-condition.delete');
    
    // About Us routes
    Route::post('/member-apps-settings/about-us', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeAboutUs'])->name('member-apps-settings.about-us.store');
    Route::put('/member-apps-settings/about-us/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateAboutUs'])->name('member-apps-settings.about-us.update');
    Route::delete('/member-apps-settings/about-us/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteAboutUs'])->name('member-apps-settings.about-us.delete');
    
    // Benefits routes
    Route::post('/member-apps-settings/benefits', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeBenefits'])->name('member-apps-settings.benefits.store');
    Route::put('/member-apps-settings/benefits/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateBenefits'])->name('member-apps-settings.benefits.update');
    Route::delete('/member-apps-settings/benefits/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteBenefits'])->name('member-apps-settings.benefits.delete');
    
    // Contact Us routes
    Route::post('/member-apps-settings/contact-us', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeContactUs'])->name('member-apps-settings.contact-us.store');
    Route::put('/member-apps-settings/contact-us/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateContactUs'])->name('member-apps-settings.contact-us.update');
    Route::delete('/member-apps-settings/contact-us/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteContactUs'])->name('member-apps-settings.contact-us.delete');
    
    // Voucher routes
    Route::post('/member-apps-settings/voucher', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeVoucher'])->name('member-apps-settings.voucher.store');
    Route::get('/member-apps-settings/members/search', [App\Http\Controllers\MemberAppsSettingsController::class, 'searchMembers'])->name('member-apps-settings.members.search');
    Route::post('/member-apps-settings/voucher/{id}/distribute', [App\Http\Controllers\MemberAppsSettingsController::class, 'distributeVoucher'])->name('member-apps-settings.voucher.distribute');
    Route::get('/member-apps-settings/voucher/{id}/members', [App\Http\Controllers\MemberAppsSettingsController::class, 'getVoucherMembers'])->name('member-apps-settings.voucher.members');
    Route::delete('/member-apps-settings/voucher/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteVoucher'])->name('member-apps-settings.voucher.delete');
    
    // Push Notification routes
    Route::post('/member-apps-settings/push-notification', [App\Http\Controllers\MemberAppsSettingsController::class, 'sendPushNotification'])->name('member-apps-settings.push-notification.send');
    
    // Feedback routes
    Route::post('/member-apps-settings/feedback/{id}/reply', [App\Http\Controllers\MemberAppsSettingsController::class, 'replyFeedback'])->name('member-apps-settings.feedback.reply');
    Route::put('/member-apps-settings/feedback/{id}/status', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateFeedbackStatus'])->name('member-apps-settings.feedback.status');
    
    // Brand routes
    Route::post('/member-apps-settings/brand', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeBrand'])->name('member-apps-settings.brand.store');
    Route::put('/member-apps-settings/brand/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateBrand'])->name('member-apps-settings.brand.update');
    Route::delete('/member-apps-settings/brand/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteBrand'])->name('member-apps-settings.brand.delete');
    
    // Brands Table routes (for brands table, not member_apps_brands)
    Route::post('/member-apps-settings/brand-table', [App\Http\Controllers\MemberAppsSettingsController::class, 'storeBrandTable'])->name('member-apps-settings.brand-table.store');
    Route::put('/member-apps-settings/brand-table/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'updateBrandTable'])->name('member-apps-settings.brand-table.update');
    Route::delete('/member-apps-settings/brand-table/{id}', [App\Http\Controllers\MemberAppsSettingsController::class, 'deleteBrandTable'])->name('member-apps-settings.brand-table.delete');
});

// Reset password landing page (public route)
Route::get('/reset-password', function () {
    return view('reset-password');
})->name('reset-password');

// Email verification landing page (public route)
Route::get('/member/verify-email/{id}/{token}', [\App\Http\Controllers\Mobile\Member\AuthController::class, 'verifyEmail'])->name('member.verify-email');

// Lost & Breakage
Route::get('/lost-breakage', [\App\Http\Controllers\LostBreakageController::class, 'index'])->name('lost-breakage.index');
Route::get('/lost-breakage/replacement-backlog', [\App\Http\Controllers\LostBreakageController::class, 'replacementBacklog'])->name('lost-breakage.replacement-backlog');
Route::post('/lost-breakage/replacement-backlog/prepare-pr', [\App\Http\Controllers\LostBreakageController::class, 'preparePrFromBacklog'])->name('lost-breakage.replacement-backlog.prepare-pr');
Route::get('/lost-breakage/create', [\App\Http\Controllers\LostBreakageController::class, 'create'])->name('lost-breakage.create');
Route::get('/lost-breakage/approvers', [\App\Http\Controllers\LostBreakageController::class, 'getApprovers'])->name('lost-breakage.approvers');
Route::get('/lost-breakage/get-item-units/{id}', [\App\Http\Controllers\LostBreakageController::class, 'getItemUnits'])->name('lost-breakage.get-item-units');
Route::get('/lost-breakage/asset-items-json', [\App\Http\Controllers\LostBreakageController::class, 'assetItemsJson'])->name('lost-breakage.asset-items-json');
Route::post('/lost-breakage/{headerId}/details/{detailId}/replacements', [\App\Http\Controllers\LostBreakageController::class, 'storeReplacement'])->name('lost-breakage.replacements.store');
Route::post('/lost-breakage', [\App\Http\Controllers\LostBreakageController::class, 'store'])->name('lost-breakage.store');
Route::post('/lost-breakage/upload-photo', [\App\Http\Controllers\LostBreakageController::class, 'uploadPhoto'])->name('lost-breakage.upload-photo');
Route::get('/lost-breakage/{id}/edit', [\App\Http\Controllers\LostBreakageController::class, 'edit'])->name('lost-breakage.edit');
Route::post('/lost-breakage/{id}/submit', [\App\Http\Controllers\LostBreakageController::class, 'submit'])->name('lost-breakage.submit');
Route::post('/lost-breakage/{id}/approve', [\App\Http\Controllers\LostBreakageController::class, 'approve'])->name('lost-breakage.approve');
Route::post('/lost-breakage/{id}/reject', [\App\Http\Controllers\LostBreakageController::class, 'reject'])->name('lost-breakage.reject');
Route::get('/lost-breakage/{id}', [\App\Http\Controllers\LostBreakageController::class, 'show'])->name('lost-breakage.show');
Route::delete('/lost-breakage/{id}', [\App\Http\Controllers\LostBreakageController::class, 'destroy'])->name('lost-breakage.destroy');
Route::get('/lost-breakage-approvals/pending', [\App\Http\Controllers\LostBreakageController::class, 'getPendingApprovals'])->name('lost-breakage.approvals.pending');
Route::get('/api/lost-breakage/{id}/approval-details', [\App\Http\Controllers\LostBreakageController::class, 'getApprovalDetails'])->name('lost-breakage.approval-details');

// Asset Transfer, Adjustment, Service pending approvals
Route::get('/asset-transfer-approvals/pending', [\App\Http\Controllers\AssetInventoryTransferController::class, 'getPendingApprovals'])->name('asset-transfer.approvals.pending');
Route::get('/api/asset-transfer/{id}/approval-details', [\App\Http\Controllers\AssetInventoryTransferController::class, 'getApprovalDetails'])->name('asset-transfer.approval-details');
Route::get('/asset-adjustment-approvals/pending', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'getPendingApprovals'])->name('asset-adjustment.approvals.pending');
Route::get('/api/asset-adjustment/{id}/approval-details', [\App\Http\Controllers\AssetInventoryAdjustmentController::class, 'getApprovalDetails'])->name('asset-adjustment.approval-details');
Route::get('/asset-service-approvals/pending', [\App\Http\Controllers\AssetServiceOrderController::class, 'getPendingApprovals'])->name('asset-service.approvals.pending');
Route::get('/api/asset-service/{id}/approval-details', [\App\Http\Controllers\AssetServiceOrderController::class, 'getApprovalDetails'])->name('asset-service.approval-details');
Route::get('/asset-disposal-approvals/pending', [\App\Http\Controllers\AssetDisposalController::class, 'getPendingApprovals'])->name('asset-disposal.approvals.pending');
Route::get('/api/asset-disposal/{id}/approval-details', [\App\Http\Controllers\AssetDisposalController::class, 'getApprovalDetails'])->name('asset-disposal.approval-details');
Route::get('/asset-owner-transfer-approvals/pending', [\App\Http\Controllers\AssetOwnerTransferController::class, 'getPendingApprovals'])->name('asset-owner-transfer.approvals.pending');
Route::get('/api/asset-owner-transfer/{id}/approval-details', [\App\Http\Controllers\AssetOwnerTransferController::class, 'getApprovalDetails'])->name('asset-owner-transfer.approval-details');
Route::get('/lost-breakage-report', [\App\Http\Controllers\LostBreakageController::class, 'report'])->name('lost-breakage.report');
Route::get('/lost-breakage-report/details/{id}', [\App\Http\Controllers\LostBreakageController::class, 'reportDetails'])->name('lost-breakage.report.details');
Route::get('/lost-breakage-report/export', [\App\Http\Controllers\LostBreakageController::class, 'exportReport'])->name('lost-breakage.report.export');

// Laporan void bill / item / order dari POS (HO + outlet)
Route::get('/pos-void-bill-report', [\App\Http\Controllers\PosVoidItemRequestController::class, 'reportPage'])->name('pos-void-bill.report');
Route::get('/pos-void-bill-report/export', [\App\Http\Controllers\PosVoidItemRequestController::class, 'exportReport'])->name('pos-void-bill.report.export');

// POS void item (approval di Home / session auth — sama pola lost-breakage)
Route::get('/pos-void-item-approvals/pending', [\App\Http\Controllers\PosVoidItemRequestController::class, 'getPendingApprovals'])->name('pos-void-item.approvals.pending');
Route::post('/pos-void-item-requests/{id}/approve', [\App\Http\Controllers\PosVoidItemRequestController::class, 'approve'])->name('pos-void-item.approve');
Route::post('/pos-void-item-requests/{id}/reject', [\App\Http\Controllers\PosVoidItemRequestController::class, 'reject'])->name('pos-void-item.reject');

// Just Academy
Route::middleware(['auth', 'verified'])->prefix('just-academy')->name('just-academy.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\JustAcademy\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/check-in', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'checkInPage'])->name('check-in');

    Route::get('/categories', [\App\Http\Controllers\JustAcademy\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [\App\Http\Controllers\JustAcademy\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [\App\Http\Controllers\JustAcademy\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{id}', [\App\Http\Controllers\JustAcademy\CategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

    Route::get('/materials', [\App\Http\Controllers\JustAcademy\MaterialController::class, 'index'])->name('materials.index');
    Route::get('/materials/create', [\App\Http\Controllers\JustAcademy\MaterialController::class, 'create'])->name('materials.create');
    Route::post('/materials', [\App\Http\Controllers\JustAcademy\MaterialController::class, 'store'])->name('materials.store');
    Route::get('/materials/{material}/edit', [\App\Http\Controllers\JustAcademy\MaterialController::class, 'edit'])->name('materials.edit');
    Route::put('/materials/{material}', [\App\Http\Controllers\JustAcademy\MaterialController::class, 'update'])->name('materials.update');
    Route::delete('/materials/{id}', [\App\Http\Controllers\JustAcademy\MaterialController::class, 'destroy'])->whereNumber('id')->name('materials.destroy');

    Route::get('/quizzes', [\App\Http\Controllers\JustAcademy\QuizController::class, 'index'])->name('quizzes.index');
    Route::get('/quizzes/create', [\App\Http\Controllers\JustAcademy\QuizController::class, 'create'])->name('quizzes.create');
    Route::post('/quizzes', [\App\Http\Controllers\JustAcademy\QuizController::class, 'store'])->name('quizzes.store');
    Route::get('/quizzes/template/download', [\App\Http\Controllers\JustAcademy\QuizController::class, 'downloadTemplate'])->name('quizzes.template.download');
    Route::post('/quizzes/template/import', [\App\Http\Controllers\JustAcademy\QuizController::class, 'importFromExcel'])->name('quizzes.template.import');
    Route::get('/quizzes/{quiz}/edit', [\App\Http\Controllers\JustAcademy\QuizController::class, 'edit'])->name('quizzes.edit');
    Route::put('/quizzes/{quiz}', [\App\Http\Controllers\JustAcademy\QuizController::class, 'update'])->name('quizzes.update');
    Route::delete('/quizzes/{id}', [\App\Http\Controllers\JustAcademy\QuizController::class, 'destroy'])->whereNumber('id')->name('quizzes.destroy');

    Route::get('/programs', [\App\Http\Controllers\JustAcademy\ProgramController::class, 'index'])->name('programs.index');
    Route::get('/programs/create', [\App\Http\Controllers\JustAcademy\ProgramController::class, 'create'])->name('programs.create');
    Route::post('/programs', [\App\Http\Controllers\JustAcademy\ProgramController::class, 'store'])->name('programs.store');
    Route::get('/programs/{program}/edit', [\App\Http\Controllers\JustAcademy\ProgramController::class, 'edit'])->name('programs.edit');
    Route::put('/programs/{program}', [\App\Http\Controllers\JustAcademy\ProgramController::class, 'update'])->name('programs.update');
    Route::put('/programs/{program}/curriculum', [\App\Http\Controllers\JustAcademy\ProgramController::class, 'syncCurriculum'])->name('programs.curriculum.sync');
    Route::delete('/programs/{id}', [\App\Http\Controllers\JustAcademy\ProgramController::class, 'destroy'])->whereNumber('id')->name('programs.destroy');

    Route::get('/schedules', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'index'])->name('schedules.index');
    Route::get('/schedules/create', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'create'])->name('schedules.create');
    Route::post('/schedules', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'store'])->name('schedules.store');
    Route::get('/schedules/{schedule}', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'show'])->name('schedules.show');
    Route::get('/schedules/{schedule}/quiz-attempts/{attempt}', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'quizAttemptDetail'])->whereNumber('attempt')->name('schedules.quiz-attempts.show');
    Route::get('/schedules/{schedule}/edit', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'edit'])->name('schedules.edit');
    Route::put('/schedules/{schedule}', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{id}', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'destroy'])->whereNumber('id')->name('schedules.destroy');
    Route::post('/schedules/{schedule}/invite', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'invite'])->name('schedules.invite');
    Route::delete('/schedules/{schedule}/participants/{participantId}', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'removeParticipant'])->name('schedules.participants.destroy');
    Route::post('/schedules/{schedule}/trainers', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'assignTrainer'])->name('schedules.trainers.store');
    Route::post('/schedules/{schedule}/attendance/manual', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'markAttendance'])->name('schedules.attendance.manual');

    Route::get('/my-training', [\App\Http\Controllers\JustAcademy\MyTrainingController::class, 'index'])->name('my-training.index');
    Route::get('/my-training/{schedule}', [\App\Http\Controllers\JustAcademy\MyTrainingController::class, 'show'])->name('my-training.show');
    Route::post('/my-training/{schedule}/check-in', [\App\Http\Controllers\JustAcademy\MyTrainingController::class, 'checkIn'])->name('my-training.check-in');
    Route::post('/my-training/{schedule}/materials/{materialId}/complete', [\App\Http\Controllers\JustAcademy\MyTrainingController::class, 'completeMaterial'])->name('my-training.materials.complete');
    Route::post('/my-training/{schedule}/quizzes/{quizId}/start', [\App\Http\Controllers\JustAcademy\MyTrainingController::class, 'startQuiz'])->name('my-training.quizzes.start');
    Route::post('/my-training/{schedule}/quizzes/{quizId}/submit', [\App\Http\Controllers\JustAcademy\MyTrainingController::class, 'submitQuiz'])->name('my-training.quizzes.submit');
    Route::post('/my-training/{schedule}/quizzes/{quizId}/progress', [\App\Http\Controllers\JustAcademy\MyTrainingController::class, 'syncQuizProgress'])->name('my-training.quizzes.progress');
    Route::post('/my-training/{schedule}/feedback', [\App\Http\Controllers\JustAcademy\MyTrainingController::class, 'submitFeedback'])->name('my-training.feedback');

    Route::get('/reports', [\App\Http\Controllers\JustAcademy\ReportController::class, 'index'])->name('reports.index');
    Route::get('/attendance-recap', [\App\Http\Controllers\JustAcademy\AttendanceRecapController::class, 'index'])->name('attendance-recap.index');
    Route::get('/attendance-recap/export', [\App\Http\Controllers\JustAcademy\AttendanceRecapController::class, 'export'])->name('attendance-recap.export');

    Route::get('/negative-comment-radar', [\App\Http\Controllers\JustAcademy\NegativeCommentRadarController::class, 'index'])
        ->name('negative-comment-radar.index');
    Route::post('/negative-comment-radar/analyze', [\App\Http\Controllers\JustAcademy\NegativeCommentRadarController::class, 'analyze'])
        ->name('negative-comment-radar.analyze');

    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/users/search', [\App\Http\Controllers\JustAcademy\LookupController::class, 'searchUsers'])->name('users.search');
        Route::get('/jabatan', [\App\Http\Controllers\JustAcademy\LookupController::class, 'jabatan'])->name('jabatan');
        Route::get('/divisi', [\App\Http\Controllers\JustAcademy\LookupController::class, 'divisi'])->name('divisi');
        Route::get('/outlets', [\App\Http\Controllers\JustAcademy\LookupController::class, 'outlets'])->name('outlets');
        Route::get('/home-schedules', [\App\Http\Controllers\JustAcademy\ScheduleController::class, 'homeSchedules'])->name('home-schedules');
    });
});

require __DIR__.'/auth.php';


