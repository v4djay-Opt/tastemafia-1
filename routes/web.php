<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Guest\TableController as Guest;
use App\Http\Controllers\Public\OrderController;
use App\Http\Controllers\Public\SiteController;
use Illuminate\Support\Facades\Route;

// ── Public website ──────────────────────────────────────────────
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/menu', [SiteController::class, 'menu'])->name('menu');
Route::get('/order', [SiteController::class, 'order'])->name('order');
Route::get('/track/{token}', [OrderController::class, 'track'])->name('track');
Route::get('/receipt/{token}', [OrderController::class, 'receipt'])->name('receipt');
Route::get('/receipt/{token}/pdf', [OrderController::class, 'receiptPdf'])->name('receipt.pdf');
Route::get('/{slug}', [SiteController::class, 'page'])->whereIn('slug', ['about', 'offers', 'gallery', 'contact', 'privacy', 'terms', 'refund-policy'])->name('page');

// ── Pickup cart APIs ────────────────────────────────────────────
Route::post('/order/cart/add', [OrderController::class, 'add']);
Route::post('/order/cart/{item}', [OrderController::class, 'update']);
Route::post('/order/cart/offer', [OrderController::class, 'applyOffer']);
Route::get('/order/cart', [OrderController::class, 'show']);
Route::post('/order/submit', [OrderController::class, 'submit']);

// ── Guest table ordering ────────────────────────────────────────
Route::get('/t/{token}', [Guest::class, 'show'])->name('guest.table');
Route::post('/t/{token}/join', [Guest::class, 'join'])->middleware('throttle:10,1');
Route::middleware('guest.device')->prefix('/t/{token}')->group(function () {
    Route::get('/cart', [Guest::class, 'cart']);
    Route::post('/cart/add', [Guest::class, 'cartAdd'])->middleware('throttle:60,1');
    Route::post('/cart/{item}', [Guest::class, 'cartUpdate']);
    Route::post('/orders', [Guest::class, 'submitOrder'])->middleware('throttle:20,1');
    Route::get('/status', [Guest::class, 'status']);
    Route::post('/service-request', [Guest::class, 'serviceRequest'])->middleware('throttle:10,1');
});

// ── JSON APIs ───────────────────────────────────────────────────
Route::prefix('api')->group(function () {
    Route::get('/menu', [ApiController::class, 'menu']);
    Route::post('/guest-pay/{token}/start', [ApiController::class, 'guestPayStart'])->middleware('throttle:10,1');
    Route::post('/visits/join', [ApiController::class, 'joinVisit'])->middleware('throttle:10,1');
    Route::post('/payments/webhook', [ApiController::class, 'paymentsWebhook']); // CSRF-exempt
    Route::post('/print/heartbeat', [ApiController::class, 'printHeartbeat']);
    Route::post('/print/claim', [ApiController::class, 'printClaim']);
    Route::post('/print/{job}/ack', [ApiController::class, 'printAck']);
    Route::middleware('staff')->group(function () {
        Route::post('/payments/start', [ApiController::class, 'paymentsStart']);
        Route::post('/payments/{payment}/reconcile', [ApiController::class, 'paymentReconcile']);
        Route::post('/pos/offline/sync', [ApiController::class, 'offlineSync']);
        Route::post('/shifts/{shift}/close', [ApiController::class, 'shiftClose']);
    });
});

// ── Staff app ───────────────────────────────────────────────────
Route::prefix('admin')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [Admin\AuthController::class, 'login']);
    Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('admin.logout');
    Route::post('/unlock-pin', [Admin\AuthController::class, 'unlockPin'])->middleware('staff');

    Route::middleware('staff')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/pos', [Admin\PosController::class, 'index'])->name('admin.pos');
        Route::post('/pos/orders/{order}/accept', [Admin\PosController::class, 'accept']);
        Route::post('/pos/orders/{order}/reject', [Admin\PosController::class, 'reject']);
        Route::post('/pos/orders/{order}/advance', [Admin\PosController::class, 'advance']);
        Route::post('/pos/orders/manual', [Admin\PosController::class, 'manualOrder']);
        Route::post('/pos/bills/{bill}/settle', [Admin\PosController::class, 'settle']);
        Route::post('/pos/bills/{bill}/lock', [Admin\PosController::class, 'lockBill']);
        Route::post('/pos/bills/{bill}/unlock', [Admin\PosController::class, 'unlockBill']);
        Route::get('/pos/tables', [Admin\PosController::class, 'tables']);

        Route::get('/tables', [Admin\TableManager::class, 'index'])->name('admin.tables');
        Route::post('/tables', [Admin\TableManager::class, 'store']);
        Route::post('/tables/{table}/open', [Admin\TableManager::class, 'openVisit']);
        Route::post('/tables/{table}/rotate', [Admin\TableManager::class, 'rotateQr']);
        Route::get('/tables/{table}/qr.png', [Admin\TableManager::class, 'qrPng']);
        Route::post('/visits/{visit}/close', [Admin\TableManager::class, 'closeVisit']);
        Route::post('/visits/{visit}/transfer', [Admin\TableManager::class, 'transfer']);
        Route::post('/visits/{visit}/merge', [Admin\TableManager::class, 'merge']);
        Route::post('/devices/{device}/approve', [Admin\TableManager::class, 'approveDevice']);
        Route::post('/requests/{sr}/ack', [Admin\TableManager::class, 'ackRequest']);
        Route::post('/requests/{sr}/resolve', [Admin\TableManager::class, 'resolveRequest']);

        Route::get('/catalogue', [Admin\CatalogueController::class, 'index'])->name('admin.catalogue');
        Route::post('/categories', [Admin\CatalogueController::class, 'storeCategory']);
        Route::post('/categories/{category}', [Admin\CatalogueController::class, 'updateCategory']);
        Route::post('/categories/{category}/pause', [Admin\CatalogueController::class, 'pauseCategory']);
        Route::post('/products', [Admin\CatalogueController::class, 'storeProduct']);
        Route::post('/products/{product}', [Admin\CatalogueController::class, 'updateProduct']);
        Route::post('/products/{product}/soldout', [Admin\CatalogueController::class, 'toggleSoldOut']);
        Route::post('/products/{product}/attach-group', [Admin\CatalogueController::class, 'attachGroup']);
        Route::post('/modifier-groups', [Admin\CatalogueController::class, 'storeModifierGroup']);
        Route::post('/modifier-groups/{group}/options', [Admin\CatalogueController::class, 'storeModifier']);

        Route::get('/offers', [Admin\OfferController::class, 'index'])->name('admin.offers');
        Route::post('/offers', [Admin\OfferController::class, 'store']);
        Route::post('/offers/{offer}/toggle', [Admin\OfferController::class, 'toggle']);

        Route::get('/expenses', [Admin\ExpenseController::class, 'index'])->name('admin.expenses');
        Route::post('/expenses', [Admin\ExpenseController::class, 'store']);

        Route::get('/shifts', [Admin\ShiftController::class, 'index'])->name('admin.shifts');
        Route::post('/shifts', [Admin\ShiftController::class, 'open']);
        Route::post('/shifts/{shift}/close', [Admin\ShiftController::class, 'close']);

        Route::get('/customers', [Admin\MiscController::class, 'customers'])->name('admin.customers');
        Route::get('/approvals', [Admin\MiscController::class, 'approvals'])->name('admin.approvals');
        Route::post('/approvals', [Admin\MiscController::class, 'requestApproval']);
        Route::post('/approvals/{approval}/decide', [Admin\MiscController::class, 'decideApproval'])->middleware('staff:owner');
        Route::get('/printers', [Admin\MiscController::class, 'printers'])->name('admin.printers');
        Route::post('/printers', [Admin\MiscController::class, 'storePrinter']);
        Route::post('/print-jobs/{job}/reprint', [Admin\MiscController::class, 'reprint']);
        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('admin.reports');

        Route::middleware('staff:owner')->group(function () {
            Route::get('/cms', [Admin\CmsController::class, 'index'])->name('admin.cms');
            Route::post('/cms/settings', [Admin\CmsController::class, 'saveSettings']);
            Route::post('/cms/hours', [Admin\CmsController::class, 'saveHours']);
            Route::post('/cms/pages/{page}', [Admin\CmsController::class, 'savePage']);
            Route::post('/cms/pages/{page}/sections', [Admin\CmsController::class, 'storeSection']);
            Route::post('/cms/sections/{section}', [Admin\CmsController::class, 'saveSection']);
            Route::post('/cms/media', [Admin\CmsController::class, 'uploadMedia']);
            Route::get('/staff', [Admin\MiscController::class, 'staff'])->name('admin.staff');
            Route::post('/staff', [Admin\MiscController::class, 'storeStaff']);
            Route::post('/staff/{user}/toggle', [Admin\MiscController::class, 'toggleStaff']);
            Route::get('/reports/export.xlsx', [Admin\ReportController::class, 'exportXlsx']);
            Route::get('/reports/export.pdf', [Admin\ReportController::class, 'exportPdf']);
        });
    });
});
