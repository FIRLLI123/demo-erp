<?php

use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileConsignmentController;
use App\Http\Controllers\Api\MobileDepositController;
use App\Http\Controllers\Api\MobileOrderController;
use App\Http\Controllers\Api\MobileOutletRequestController;
use App\Http\Controllers\Api\MobileReceivableController;
use App\Http\Controllers\Api\MobileStatsController;
use App\Http\Controllers\Api\MobileStockMovementController;
use App\Http\Controllers\Api\MobileStockMutationController;
use App\Http\Controllers\Api\MobileStockRequestController;
use App\Http\Controllers\Api\MobileVisitController;
use App\Http\Middleware\MobileTokenAuth;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->group(function () {
    Route::post('/login', [MobileAuthController::class, 'login']);
    Route::get('/app-version', [AppReleaseController::class, 'latestVersion']);
    Route::get('/app-version/download/{id}', [AppReleaseController::class, 'download']);

    Route::middleware([MobileTokenAuth::class])->group(function () {
        Route::get('/me', [MobileAuthController::class, 'me']);
        Route::get('/dashboard', [MobileAuthController::class, 'me']);
        Route::get('/scope-filters', [MobileAuthController::class, 'scopeFilters']);
        Route::get('/menus', [MobileAuthController::class, 'menus']);
        Route::post('/change-password', [MobileAuthController::class, 'changePassword']);
        Route::post('/logout', [MobileAuthController::class, 'logout']);

        // Modul Order Fisik, Pencarian & Dashboard Customer, Check-in/Checkout, dan Aktivitas Sales
        Route::get('/order/init', [MobileOrderController::class, 'initOrderFlow']);
        Route::get('/customers/search', [MobileOrderController::class, 'searchCustomers'])->middleware('throttle:30,1');
        Route::get('/outlets', [MobileOrderController::class, 'outletList'])->middleware('throttle:30,1');
        Route::get('/customers/{id}/dashboard', [MobileOrderController::class, 'customerDashboard']);
        Route::post('/checkins/check-in', [MobileOrderController::class, 'checkIn']);
        Route::post('/checkins/checkout', [MobileOrderController::class, 'checkOut']);
        Route::get('/orders/catalog', [MobileOrderController::class, 'orderCatalog']);
        Route::post('/orders/submit', [MobileOrderController::class, 'submitOrder']);
        Route::get('/orders/history', [MobileOrderController::class, 'orderHistory']);
        Route::get('/activities', [MobileOrderController::class, 'activities']);

        // Modul Order Deposit (LA & FINPAY) + Riwayat Deposit Mobile
        Route::get('/deposits/init', [MobileDepositController::class, 'initDeposit']);
        Route::post('/deposits/submit', [MobileDepositController::class, 'submitDeposit']);
        Route::get('/deposits/history', [MobileDepositController::class, 'depositHistory']);

        // Modul Request Stok Sales & Approval SPV
        Route::get('/stock-requests/products', [MobileStockRequestController::class, 'products']);
        Route::get('/stock-requests/my', [MobileStockRequestController::class, 'myRequests']);
        Route::post('/stock-requests/submit', [MobileStockRequestController::class, 'submit']);
        Route::post('/stock-requests/{id}/resubmit', [MobileStockRequestController::class, 'resubmit']);
        Route::post('/stock-requests/{id}/cancel', [MobileStockRequestController::class, 'cancel']);
        Route::get('/stock-requests/spv-list', [MobileStockRequestController::class, 'spvList']);
        Route::post('/stock-requests/{id}/spv-action', [MobileStockRequestController::class, 'spvAction']);

        // Modul Pengajuan Outlet Baru (Khusus SALES -> Pending -> Approval Web)
        Route::get('/outlet-requests/provinces', [MobileOutletRequestController::class, 'provinces']);
        Route::get('/outlet-requests/cities', [MobileOutletRequestController::class, 'cities']);
        Route::get('/outlet-requests/districts', [MobileOutletRequestController::class, 'districts']);
        Route::get('/outlet-requests/my', [MobileOutletRequestController::class, 'myRequests']);
        Route::post('/outlet-requests/submit', [MobileOutletRequestController::class, 'submit']);

        // Modul Kunjungan (Call Plan / PJP + Rekap Tim SPV/BM/GM)
        Route::get('/visits/call-plan', [MobileVisitController::class, 'callPlan'])->middleware('throttle:30,1');

        // Modul Mutasi Stok & Cek Stok Gudang (Scoped SALES / SPV / BM / GM)
        Route::get('/stock-mutations/filters', [MobileStockMutationController::class, 'filters']);
        Route::get('/stock-mutations', [MobileStockMutationController::class, 'index'])->middleware('throttle:30,1');
        Route::get('/stock-balances', [MobileStockMutationController::class, 'balances'])->middleware('throttle:30,1');

        // Modul Piutang / Outstanding AR (Scoped SALES / SPV / BM / GM)
        Route::get('/receivables', [MobileReceivableController::class, 'index'])->middleware('throttle:30,1');

        // Modul Statistik Tab Mobile (Scoped SALES / SPV / BM / GM)
        Route::get('/stats', [MobileStatsController::class, 'index'])->middleware('throttle:30,1');

        // Modul Movement Stok antar Sales 1 TAP & Approval Stok Masuk (Khusus SALES)
        Route::get('/stock-movements/init', [MobileStockMovementController::class, 'initForm']);
        Route::get('/stock-movements', [MobileStockMovementController::class, 'index'])->middleware('throttle:30,1');
        Route::post('/stock-movements/send', [MobileStockMovementController::class, 'send']);
        Route::post('/stock-movements/{id}/approve', [MobileStockMovementController::class, 'approve']);
        Route::post('/stock-movements/{id}/reject', [MobileStockMovementController::class, 'reject']);
        Route::post('/stock-movements/{id}/cancel', [MobileStockMovementController::class, 'cancel']);

        // Modul Konsinyasi (KN / SO Konsinyasi / Auto-Retur RK)
        Route::get('/consignments', [MobileConsignmentController::class, 'index'])->middleware('throttle:30,1');
        Route::get('/consignments/create-init', [MobileConsignmentController::class, 'createInit']);
        Route::post('/consignments/submit', [MobileConsignmentController::class, 'submit']);
        Route::get('/consignments/{id}/settle-init', [MobileConsignmentController::class, 'settleInit']);
        Route::post('/consignments/{id}/settle', [MobileConsignmentController::class, 'settle']);
    });
});
