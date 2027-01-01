<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\RepackController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\UserDeviceController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UiShowcaseController;
use App\Http\Controllers\ClusterCutoffController;
use App\Http\Controllers\MobileMenuController;
use App\Http\Controllers\ProfileController;

// ============================================================
// 1. PUBLIC AUTHENTICATION ROUTES (GUEST ONLY)
// ============================================================
Route::get('/consignment-photos/{month}/{file}', function (string $month, string $file) {
    abort_unless(
        preg_match('/^\d{6}$/', $month) === 1
        && preg_match('/^[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp)$/i', $file) === 1,
        404
    );
    $candidates = [
        storage_path("app/public/consignments/{$month}/{$file}"),
        public_path("uploads/consignments/{$month}/{$file}"),
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            return response()->file($path, ['Cache-Control' => 'public, max-age=604800']);
        }
    }
    abort(404);
})->name('consignments.photo');

Route::get('/user-signatures/{file}', function (string $file) {
    abort_unless(
        preg_match('/^[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp)$/i', $file) === 1,
        404
    );
    $candidates = [
        storage_path("app/public/signatures/{$file}"),
        public_path("uploads/signatures/{$file}"),
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            return response()->file($path, ['Cache-Control' => 'public, max-age=604800']);
        }
    }
    abort(404);
})->name('users.signature.file');

Route::middleware(['guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// ============================================================
// 2. PROTECTED ENTERPRISE ERP ROUTES (WAJIB LOGIN / AUTH)
// ============================================================
Route::middleware(['auth', 'single.session'])->group(function () {
    // Sesi, Profil & Switch Area / Cluster
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword'])->name('profile.change-password');
    Route::post('/switch-tap', [AuthController::class, 'switchTap'])->name('switch-tap');
    Route::post('/switch-cluster', [AuthController::class, 'switchCluster'])->name('switch-cluster');

    // Dashboard Utama
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Master Data & Organization (semua mutasi POST/PUT/DELETE otomatis diaudit via AuditMasterMutations)
    Route::prefix('master')->name('master.')->middleware([\App\Http\Middleware\AuditMasterMutations::class])->group(function () {
        // View Master Data (hanya butuh master.view)
        Route::middleware(['perm:master.view'])->group(function () {
            Route::get('/organization', [MasterController::class, 'organization'])->name('organization');
            Route::get('/products', [MasterController::class, 'products'])->name('products');
            Route::get('/programs', [MasterController::class, 'programs'])->name('programs');
            Route::get('/warehouses', [MasterController::class, 'warehouses'])->name('warehouses');
            Route::get('/sales-team', [MasterController::class, 'sales'])->name('sales-team');
            Route::get('/customers', [MasterController::class, 'customers'])->name('customers');
            Route::get('/customers/{customerId}/rs-numbers', [MasterController::class, 'getRsNumbers'])->name('customers.rs-numbers');
            Route::get('/pjp', [MasterController::class, 'pjp'])->name('pjp');
            Route::get('/pjp/template', [MasterController::class, 'downloadPjpTemplate'])->name('pjp.template');
            Route::get('/banks', [MasterController::class, 'banks'])->name('banks');
            Route::get('/vendors', [MasterController::class, 'vendors'])->name('vendors');
            Route::get('/price-profiles', [MasterController::class, 'priceProfiles'])->name('price-profiles');
            Route::get('/customer-segments', [MasterController::class, 'customerSegments'])->name('customer-segments');
            Route::get('/territories', [MasterController::class, 'territories'])->name('territories');
            Route::get('/approval-rules', [MasterController::class, 'approvalRules'])->name('approval-rules');
            Route::get('/cluster-cutoffs', [ClusterCutoffController::class, 'index'])->name('cluster-cutoffs.index');
            Route::get('/so-descriptions', [\App\Http\Controllers\SoDescriptionController::class, 'index'])->name('so-descriptions.index');
            Route::get('/mobile-menus', [MobileMenuController::class, 'index'])->name('mobile-menus.index');
            Route::get('/programs/template', [MasterController::class, 'downloadProgramItemsTemplate'])->name('programs.template');
        });

        Route::get('/export/{entity}', [\App\Http\Controllers\MasterExportController::class, 'export'])->middleware('perm:master.view|roles.manage')->name('export');
        Route::get('/users', [MasterController::class, 'users'])->middleware('perm:master.view|roles.manage')->name('users');
        Route::get('/users/{id}/mapping', [MasterController::class, 'userMapping'])->middleware('perm:roles.manage|master.edit')->name('users.mapping');
        Route::post('/users/{id}/mapping', [MasterController::class, 'saveUserMapping'])->middleware('perm:roles.manage|master.edit')->name('users.save-mapping');
        Route::post('/users/{id}/force-logout', [MasterController::class, 'forceLogoutUser'])->middleware('perm:users.force_logout')->name('users.force-logout');

        // Create Master Data (wajib master.create)
        Route::middleware(['perm:master.create'])->group(function () {
            Route::post('/products', [MasterController::class, 'storeProduct'])->name('products.store');
            Route::post('/product-types', [MasterController::class, 'storeProductType'])->name('product-types.store');
            Route::post('/product-prices', [MasterController::class, 'storeProductPrice'])->name('product-prices.store');
            Route::post('/programs', [MasterController::class, 'storeProgram'])->name('programs.store');
            Route::post('/program-items', [MasterController::class, 'storeProgramItem'])->name('program-items.store');
            Route::post('/program-items/preview-upload', [MasterController::class, 'previewProgramItemsUpload'])->name('program-items.preview-upload');
            Route::post('/program-items/confirm-upload', [MasterController::class, 'confirmProgramItemsUpload'])->name('program-items.confirm-upload');
            Route::post('/warehouses', [MasterController::class, 'storeWarehouse'])->name('warehouses.store');
            Route::post('/sales-team', [MasterController::class, 'storeSales'])->name('sales-team.store');
            Route::post('/sales-types', [MasterController::class, 'storeSalesType'])->name('sales-types.store');
            Route::post('/sales-levels', [MasterController::class, 'storeSalesLevel'])->name('sales-levels.store');
            Route::post('/customers', [MasterController::class, 'storeCustomer'])->name('customers.store');
            Route::post('/customers/rs-numbers', [MasterController::class, 'storeRsNumber'])->name('customers.rs-numbers.store');
            Route::post('/pjp', [MasterController::class, 'storePjp'])->name('pjp.store');
            Route::post('/pjp/preview-upload', [MasterController::class, 'previewPjpUpload'])->name('pjp.preview-upload');
            Route::post('/pjp/confirm-upload', [MasterController::class, 'confirmPjpUpload'])->name('pjp.confirm-upload');
            Route::post('/users', [MasterController::class, 'storeUser'])->name('users.store');
            Route::post('/banks', [MasterController::class, 'storeBank'])->name('banks.store');
            Route::post('/vendors', [MasterController::class, 'storeVendor'])->name('vendors.store');
            Route::post('/price-profiles', [MasterController::class, 'storePriceProfile'])->name('price-profiles.store');
            Route::post('/so-descriptions', [\App\Http\Controllers\SoDescriptionController::class, 'store'])->name('so-descriptions.store');
            Route::post('/mobile-menus/headers', [MobileMenuController::class, 'storeHeader'])->name('mobile-menus.headers.store');
            Route::post('/mobile-menus/details', [MobileMenuController::class, 'storeDetail'])->name('mobile-menus.details.store');
        });

        // Edit / Update / Delete / Toggle Master Data (wajib master.edit)
        Route::middleware(['perm:master.edit'])->group(function () {
            Route::post('/products/update/{id}', [MasterController::class, 'updateProduct'])->name('products.update');
            Route::post('/product-types/update/{id}', [MasterController::class, 'updateProductType'])->name('product-types.update');
            Route::post('/product-prices/update/{id}', [MasterController::class, 'updateProductPrice'])->name('product-prices.update');
            Route::post('/product-prices/delete/{id}', [MasterController::class, 'deleteProductPrice'])->name('product-prices.delete');
            Route::post('/programs/update/{id}', [MasterController::class, 'updateProgram'])->name('programs.update');
            Route::post('/program-items/update/{id}', [MasterController::class, 'updateProgramItem'])->name('program-items.update');
            Route::post('/program-items/delete/{id}', [MasterController::class, 'deleteProgramItem'])->name('program-items.delete');
            Route::post('/warehouses/update/{id}', [MasterController::class, 'updateWarehouse'])->name('warehouses.update');
            Route::post('/sales-team/update/{id}', [MasterController::class, 'updateSales'])->name('sales-team.update');
            Route::post('/sales-team/{id}/assign-team', [MasterController::class, 'assignSpvTeam'])->name('sales-team.assign-team');
            Route::post('/sales-team/bulk-mapping', [MasterController::class, 'bulkSaveSpvMapping'])->name('sales-team.bulk-mapping');
            Route::post('/sales-types/update/{id}', [MasterController::class, 'updateSalesType'])->name('sales-types.update');
            Route::post('/sales-types/delete/{id}', [MasterController::class, 'deleteSalesType'])->name('sales-types.delete');
            Route::post('/sales-levels/update/{id}', [MasterController::class, 'updateSalesLevel'])->name('sales-levels.update');
            Route::post('/sales-levels/delete/{id}', [MasterController::class, 'deleteSalesLevel'])->name('sales-levels.delete');
            Route::post('/customers/update/{id}', [MasterController::class, 'updateCustomer'])->name('customers.update');
            Route::post('/customers/rs-numbers/update/{id}', [MasterController::class, 'updateRsNumber'])->name('customers.rs-numbers.update');
            Route::post('/customers/rs-numbers/delete/{id}', [MasterController::class, 'deleteRsNumber'])->name('customers.rs-numbers.delete');
            Route::post('/customers/rs-numbers/set-primary/{id}', [MasterController::class, 'setPrimaryRsNumber'])->name('customers.rs-numbers.set-primary');
            Route::post('/pjp/update/{id}', [MasterController::class, 'updatePjp'])->name('pjp.update');
            Route::post('/pjp/delete/{id}', [MasterController::class, 'deletePjp'])->name('pjp.delete');
            Route::post('/users/update/{id}', [MasterController::class, 'updateUser'])->name('users.update');
            Route::post('/toggle-status', [MasterController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/clusters/update-doc-code/{id}', [MasterController::class, 'updateClusterDocCode'])->name('clusters.update-doc-code');
            Route::post('/cluster-cutoffs/mobile-print-settings', [ClusterCutoffController::class, 'updateMobilePrintSettings'])->name('cluster-cutoffs.mobile-print-settings');
            Route::post('/cluster-cutoffs/{id}', [ClusterCutoffController::class, 'update'])->name('cluster-cutoffs.update');
            Route::post('/cluster-cutoffs/{id}/toggle-force', [ClusterCutoffController::class, 'toggleForceClose'])->name('cluster-cutoffs.toggle-force');
            Route::post('/so-descriptions/void/{id}', [\App\Http\Controllers\SoDescriptionController::class, 'void'])->name('so-descriptions.void');
            Route::post('/mobile-menus/headers/update/{id}', [MobileMenuController::class, 'updateHeader'])->name('mobile-menus.headers.update');
            Route::post('/mobile-menus/headers/toggle/{id}', [MobileMenuController::class, 'toggleHeaderActive'])->name('mobile-menus.headers.toggle');
            Route::post('/mobile-menus/headers/delete/{id}', [MobileMenuController::class, 'deleteHeader'])->name('mobile-menus.headers.delete');
            Route::post('/mobile-menus/details/update/{id}', [MobileMenuController::class, 'updateDetail'])->name('mobile-menus.details.update');
            Route::post('/mobile-menus/details/toggle/{id}', [MobileMenuController::class, 'toggleDetailActive'])->name('mobile-menus.details.toggle');
            Route::post('/mobile-menus/details/delete/{id}', [MobileMenuController::class, 'deleteDetail'])->name('mobile-menus.details.delete');
        });

        // Approval Pengajuan Outlet Baru dari Mobile (permission khusus: master.customers.approve)
        Route::middleware(['perm:master.customers.approve'])->group(function () {
            Route::post('/customers/requests/{id}/approve', [MasterController::class, 'approveCustomerRequest'])->name('customers.requests.approve');
            Route::post('/customers/requests/{id}/reject', [MasterController::class, 'rejectCustomerRequest'])->name('customers.requests.reject');
        });

        // Manajemen Matriks Role & Permissions (Spatie - wajib roles.manage)
        Route::middleware(['perm:roles.manage'])->group(function () {
            Route::get('/roles-matrix', [\App\Http\Controllers\RolePermissionController::class, 'index'])->name('roles.matrix');
            Route::post('/roles-matrix/toggle', [\App\Http\Controllers\RolePermissionController::class, 'togglePermission'])->name('roles.matrix.toggle');
            Route::post('/roles-matrix/toggle-module', [\App\Http\Controllers\RolePermissionController::class, 'toggleModule'])->name('roles.matrix.toggle-module');
            Route::post('/roles/store', [\App\Http\Controllers\RolePermissionController::class, 'storeRole'])->name('roles.store');
            Route::post('/roles/update/{id}', [\App\Http\Controllers\RolePermissionController::class, 'updateRole'])->name('roles.update');
            Route::post('/roles/delete/{id}', [\App\Http\Controllers\RolePermissionController::class, 'deleteRole'])->name('roles.delete');
        });
    });

    // Public API route for APK SO status
    Route::get('/api/cluster-cutoffs/{id}/status', [ClusterCutoffController::class, 'getStatusApi'])->name('api.cluster-cutoffs.status');

    // Procurement (PO & GR)
    Route::prefix('procurement')->name('procurement.')->group(function () {
        Route::get('/', [ProcurementController::class, 'index'])->middleware('perm:po.view|gr.view')->name('index');
        Route::get('/returns', [ProcurementController::class, 'returns'])->middleware('perm:po.view')->name('returns');
        Route::post('/store-po', [ProcurementController::class, 'storePo'])->middleware(['perm:po.create', \App\Http\Middleware\JsonFlashResponse::class])->name('store-po');
        Route::post('/void-po/{id}', [ProcurementController::class, 'voidPo'])->middleware(['perm:po.void', \App\Http\Middleware\JsonFlashResponse::class])->name('void-po');
        Route::get('/gr/{id}', [ProcurementController::class, 'createGr'])->middleware('perm:gr.create')->name('create-gr');
        Route::get('/download-iccid-template', [ProcurementController::class, 'downloadIccidTemplate'])->middleware('perm:gr.create')->name('download-iccid-template');
        Route::get('/do-attachment', [ProcurementController::class, 'downloadDoAttachment'])->middleware('perm:po.view|gr.view')->name('do-attachment');
        Route::post('/process-gr/{id}', [ProcurementController::class, 'processGr'])->middleware('perm:gr.create')->name('process-gr');
    });

    // Stock Movement (SM - Transfer Antar Gudang)
    Route::prefix('stock-movement')->name('stock-movement.')->group(function () {
        Route::get('/', [StockMovementController::class, 'index'])->middleware('perm:stock_movement.view')->name('index');
        Route::post('/store', [StockMovementController::class, 'store'])->middleware('perm:stock_movement.create')->name('store');
        Route::get('/download-template', [StockMovementController::class, 'downloadTemplate'])->middleware('perm:stock_movement.multi|stock_movement.create')->name('download-template');
        Route::get('/download-multi-template', [StockMovementController::class, 'downloadMultiTemplate'])->middleware('perm:stock_movement.multi|stock_movement.create')->name('download-multi-template');
        Route::post('/preview-multi', [StockMovementController::class, 'previewMulti'])->middleware('perm:stock_movement.multi')->name('preview-multi');
        Route::post('/store-multi', [StockMovementController::class, 'storeMulti'])->middleware('perm:stock_movement.multi')->name('store-multi');
    });

    // Inventory (Stock, ICCID, SM, Repack)
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->middleware('perm:inventory.view')->name('index');
        Route::get('/mutations-data', [InventoryController::class, 'mutationsData'])->middleware('perm:inventory.view')->name('mutations-data');
        Route::get('/export-mutations', [InventoryController::class, 'exportMutations'])->middleware('perm:inventory.view')->name('export-mutations');
        Route::get('/export-balances', [InventoryController::class, 'exportBalances'])->middleware('perm:inventory.view')->name('export-balances');
        Route::get('/stock-requests', [\App\Http\Controllers\StockRequestController::class, 'index'])->middleware('perm:stock_request.view|approvals.stock_request|approvals.manage')->name('stock-requests');
        Route::post('/stock-requests/{id}/send', [\App\Http\Controllers\StockRequestController::class, 'send'])->middleware('perm:stock_movement.create|approvals.stock_request|approvals.manage')->name('stock-requests.send');
        Route::post('/stock-requests/{id}/reject', [\App\Http\Controllers\StockRequestController::class, 'reject'])->middleware('perm:stock_movement.create|approvals.stock_request|approvals.manage')->name('stock-requests.reject');
        Route::get('/iccids', [InventoryController::class, 'iccids'])->middleware('perm:inventory.view')->name('iccids');
        Route::get('/adjustment', [InventoryController::class, 'adjustment'])->middleware('perm:stock_opname.view|inventory.view')->name('adjustment');
        Route::get('/adjustment/sku-reference', [InventoryController::class, 'downloadAdjustmentSkuReference'])->middleware('perm:stock_opname.view|stock_opname.create|inventory.view')->name('adjustment.sku-reference');
        Route::post('/adjustment', [InventoryController::class, 'storeAdjustment'])->middleware('perm:stock_opname.create')->name('adjustment.store');
        Route::post('/adjustment/multi-warehouse', [InventoryController::class, 'storeMultiWarehouseAdjustment'])->middleware('perm:stock_opname.create')->name('adjustment.store-multi-warehouse');
        Route::post('/adjustment/void/{id}', [InventoryController::class, 'voidAdjustment'])->middleware('perm:stock_opname.create')->name('adjustment.void');
        Route::get('/adjustment/print/{id}', [InventoryController::class, 'printAdjustmentBeritaAcara'])->middleware('perm:stock_opname.view|inventory.view')->name('adjustment.print');
        Route::get('/repack', [RepackController::class, 'index'])->middleware('perm:inventory.view|stock_movement.view')->name('repack');
        Route::post('/repack/store-ro', [RepackController::class, 'storeRo'])->middleware('perm:stock_opname.create|stock_movement.create')->name('repack.store-ro');
        Route::post('/repack/store-ri', [RepackController::class, 'storeRi'])->middleware('perm:stock_opname.create|stock_movement.create')->name('repack.store-ri');
        Route::post('/repack/void/{id}', [RepackController::class, 'void'])->middleware('perm:stock_opname.create|stock_movement.create')->name('repack.void');
        Route::get('/repack/download-template', [RepackController::class, 'downloadTemplate'])->middleware('perm:inventory.view|stock_movement.view')->name('repack.download-template');
        Route::post('/quick-sm', [InventoryController::class, 'quickSm'])->middleware('perm:stock_movement.create')->name('quick-sm');
    });

    // Sales (SO, Approval, GD, Cetak Nota, Retur, Target & Komisi, Deposit LA/FINPAY)
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SalesController::class, 'index'])->middleware('perm:so.view|delivery.view')->name('index');
        Route::get('/consignments', [\App\Http\Controllers\ConsignmentWebController::class, 'index'])->middleware('perm:consignment.view')->name('consignments');
        Route::get('/deposits', [\App\Http\Controllers\DepositController::class, 'index'])->middleware('perm:deposit.view')->name('deposits');
        Route::post('/deposits/void/{id}', [\App\Http\Controllers\DepositController::class, 'void'])->middleware('perm:deposit.void')->name('deposits.void');
        Route::get('/returns', [SalesController::class, 'returnsIndex'])->middleware('perm:so.view|delivery.view')->name('returns');
        Route::get('/targets', [SalesController::class, 'targets'])->middleware('perm:so.view')->name('targets');
        Route::post('/store', [SalesController::class, 'store'])->middleware('perm:so.create')->name('store');
        Route::post('/update-description/{id}', [SalesController::class, 'updateDescription'])->middleware('perm:so.create|so.approve|approvals.manage')->name('update-description');
        Route::post('/void/{id}', [SalesController::class, 'void'])->middleware('perm:so.void')->name('void');
        Route::get('/customer-credit/{customerId}', [SalesController::class, 'getCustomerCreditInfo'])->middleware('perm:so.view|so.create')->name('customer-credit');
        Route::post('/approve/{id}', [SalesController::class, 'approve'])->middleware('perm:so.approve|approvals.manage')->name('approve');
        Route::post('/reject/{id}', [SalesController::class, 'reject'])->middleware('perm:so.approve|approvals.manage')->name('reject');
        Route::post('/deliver/{id}', [SalesController::class, 'deliver'])->middleware('perm:delivery.create')->name('deliver');
        Route::get('/print-nota/{id}', [SalesController::class, 'printNota'])->middleware('perm:so.view|delivery.view')->name('print-nota');
        Route::post('/return', [SalesController::class, 'storeReturn'])->middleware('perm:so.create|delivery.void')->name('return');
    });

    // Finance (AR, TTK, BBM)
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/', [FinanceController::class, 'index'])->middleware('perm:finance.view')->name('index');
        Route::post('/store-ttk', [FinanceController::class, 'storeTtk'])->middleware('perm:finance.create_ttk')->name('store-ttk');
        Route::post('/void-ttk/{id}', [FinanceController::class, 'voidTtk'])->middleware('perm:finance.void_payment')->name('void-ttk');
        Route::post('/store-bbm-tunai', [FinanceController::class, 'storeBbmTunai'])->middleware('perm:finance.create_bbm')->name('store-bbm-tunai');
        Route::post('/void-bbm/{id}', [FinanceController::class, 'voidBbm'])->middleware('perm:finance.void_payment')->name('void-bbm');
        Route::get('/print-kwitansi/{id}', [FinanceController::class, 'printKwitansi'])->middleware('perm:finance.view')->name('print-kwitansi');
    });

    // Reports & Export Center (Excel & PDF)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->middleware('perm:reports.view')->name('index');
        Route::get('/audit', [AuditLogController::class, 'index'])->middleware('perm:audit.view')->name('audit');
        Route::get('/devices', [UserDeviceController::class, 'index'])->middleware('perm:devices.view')->name('devices');
        Route::get('/export-excel', [ReportController::class, 'exportExcel'])->middleware('perm:reports.view')->name('export-excel');
        Route::get('/print-pdf', [ReportController::class, 'printPdf'])->middleware('perm:reports.view')->name('print-pdf');
    });

    // Tracking & Informasi Sales Force
    Route::prefix('tracking')->name('tracking.')->middleware('perm:tracking.view')->group(function () {
        Route::get('/locations', [TrackingController::class, 'locations'])->name('locations');
        Route::get('/pjp', [TrackingController::class, 'pjp'])->name('pjp');
        Route::get('/devices', [TrackingController::class, 'devices'])->name('devices');
    });

    // Approval Center (Pusat Persetujuan Terpadu)
    Route::prefix('approvals')->name('approvals.')->middleware('perm:approvals.manage|approvals.stock_request|approvals.stock_movement|approvals.sales_order|approvals.credit_limit|approvals.purchase_order|so.approve|stock_movement.approve')->group(function () {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');
        Route::get('/pending-count', [ApprovalController::class, 'getPendingCount'])->name('pending-count');
        Route::post('/process', [ApprovalController::class, 'process'])->name('process');
    });

    // Manajemen Rilis & Force Update APK Velo Force (Khusus IT-DEV)
    Route::prefix('admin/app-releases')->name('admin.app-releases.')->group(function () {
        Route::get('/', [AppReleaseController::class, 'index'])->name('index');
        Route::post('/', [AppReleaseController::class, 'store'])->name('store');
        Route::post('/{id}/activate', [AppReleaseController::class, 'activate'])->name('activate');
        Route::post('/{id}/toggle-force', [AppReleaseController::class, 'toggleForce'])->name('toggle-force');
        Route::post('/{id}/delete', [AppReleaseController::class, 'destroy'])->name('destroy');
    });

    // AI Assistant Copilot (Nisa)
    Route::post('/ai/chat', [AiAssistantController::class, 'chat'])->name('ai.chat');

    // Master UI Components Showcase & Testing Lab
    Route::get('/ui-showcase', [UiShowcaseController::class, 'index'])->name('ui.showcase');
    Route::post('/ui-showcase/trigger-alert', [UiShowcaseController::class, 'triggerAlert'])->name('ui.showcase.trigger-alert');
});
