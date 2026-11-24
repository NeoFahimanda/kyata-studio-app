<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('products', ProductController::class);
    Route::resource('customers', CustomerController::class);
    Route::get('/orders/report', [OrderController::class, 'report'])->name('orders.report');
    Route::resource('orders', OrderController::class)->only(['index', 'create', 'store', 'show']);
    Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus'])
        ->name('orders.status');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profil/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    Route::middleware('admin')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::prefix('admin')->group(function () {
            Route::get('/info', function () {
                return 'Halaman Informasi Admin Kyata Art Studio';
            })->name('admin.info');
        });
    });
});
