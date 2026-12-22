<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\OperatorsController;
use App\Http\Controllers\OrdersController;
use App\Http\Controllers\QrFileController;
use App\Http\Controllers\QcController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// Main
Route::get('/', [MainController::class, 'index'])->name('main.index');
Route::get('/lacak', [MainController::class, 'lacak'])->name('main.lacak');
Route::get('/dashboard', [MainController::class, 'dashboard'])->middleware('auth.custom')->name('main.dashboard');

// Auth
Route::match(['get', 'post'], '/auth/login', [AuthController::class, 'login'])->name('auth.login');
Route::get('/auth/logout', [AuthController::class, 'logout'])->middleware('auth.custom')->name('auth.logout');

// Orders
Route::middleware(['auth.custom', 'role:admin,online'])->prefix('orders')->group(function () {
    Route::get('/', [OrdersController::class, 'index'])->name('orders.index');
    Route::get('/history', [OrdersController::class, 'history'])->name('orders.history');
    Route::match(['get', 'post'], '/create', [OrdersController::class, 'create'])->name('orders.create');
    Route::match(['get', 'post'], '/{orderId}/edit', [OrdersController::class, 'edit'])->name('orders.edit');
    Route::get('/{orderId}/qr', [OrdersController::class, 'qr'])->name('orders.qr');
});
Route::middleware('auth.custom')->prefix('orders')->group(function () {
    Route::get('/{orderId}', [OrdersController::class, 'detail'])->name('orders.detail');
    Route::get('/{orderId}/download-qr', [OrdersController::class, 'downloadQr'])->name('orders.download_qr');
});

// Operators
Route::middleware('auth.custom')->prefix('operators')->group(function () {
    Route::get('/history', [OperatorsController::class, 'history'])->name('operators.history');
    Route::get('/{productType}', [OperatorsController::class, 'queue'])
        ->middleware('operator.product:productType')
        ->name('operators.queue');
    Route::post('/orders/{orderId}/start', [OperatorsController::class, 'startProduction'])->name('operators.start_production');
    Route::post('/orders/{orderId}/finish', [OperatorsController::class, 'finishProduction'])->name('operators.finish_production');
});

// QC
Route::middleware(['auth.custom', 'role:admin,qc'])->prefix('qc')->group(function () {
    Route::get('/', [QcController::class, 'dashboard'])->name('qc.dashboard');
    Route::post('/orders/{orderId}/start-inspect', [QcController::class, 'startInspect'])->name('qc.start_inspect');
    Route::post('/orders/{orderId}/submit', [QcController::class, 'submitInspection'])->name('qc.submit_inspection');
    Route::get('/history', [QcController::class, 'history'])->name('qc.history');
});

// Admin
Route::middleware(['auth.custom', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::match(['get', 'post'], '/users', [AdminController::class, 'users'])->name('admin.users');
    Route::post('/users/{userId}/toggle-status', [AdminController::class, 'toggleUser'])->name('admin.toggle_user');
    Route::post('/users/{userId}/reset-password', [AdminController::class, 'resetPassword'])->name('admin.reset_password');
    Route::post('/users/{userId}/delete', [AdminController::class, 'deleteUser'])->name('admin.delete_user');
    Route::get('/history', [AdminController::class, 'history'])->name('admin.history');
});

// QR Code publik (file dibuat di storage/app/qrcodes, tetap diakses lewat URL /static/qrcodes/...)
Route::get('/static/qrcodes/{filename}', [QrFileController::class, 'show'])
    ->where('filename', '[A-Za-z0-9_-]+\.png')
    ->name('qrcodes.show');

// Tracking (public)
Route::prefix('tracking')->group(function () {
    Route::get('/search', [TrackingController::class, 'search'])->name('tracking.search');
    Route::get('/{token}/download-qr', [TrackingController::class, 'downloadQr'])->name('tracking.download_qr');
    Route::get('/{token}', [TrackingController::class, 'view'])->name('tracking.view');
});

// Custom
Route::middleware(['auth.custom', 'role.custom'])->prefix('custom')->group(function () {
    Route::get('/dashboard', [CustomController::class, 'dashboard'])->name('custom.dashboard');
    Route::post('/orders/{orderId}/start', [CustomController::class, 'startProduction'])->name('custom.start_production');
    Route::post('/orders/{orderId}/finish', [CustomController::class, 'finishProduction'])->name('custom.finish_production');
    Route::post('/orders/{orderId}/complete', [CustomController::class, 'completeOrder'])->name('custom.complete_order');
});
Route::middleware(['auth.custom', 'role:custom'])->prefix('custom')->group(function () {
    Route::get('/history', [CustomController::class, 'history'])->name('custom.history');
});
Route::middleware(['auth.custom', 'role:admin'])->prefix('custom')->group(function () {
    Route::get('/queue', [CustomController::class, 'queue'])->name('custom.queue');
});
