<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return view('welcome');
    }

    return redirect()->route(auth()->user()->role === 'admin' ? 'dashboard' : 'orders.index');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('admin')->group(function () {
        Route::get('/orders/report', [OrderController::class, 'report'])->name('orders.report');
        Route::get('/orders/report/pdf', [OrderController::class, 'exportReportPdf'])->name('orders.report.pdf');
        Route::resource('materials', MaterialController::class);
        Route::post('/materials/{material}/movements', [MaterialController::class, 'storeMovement'])
            ->name('materials.movements.store');
        Route::resource('products', ProductController::class)->except(['index', 'show']);
        Route::resource('categories', CategoryController::class)->except(['show']);
    });

    Route::resource('products', ProductController::class)->only(['index', 'show']);
    Route::resource('customers', CustomerController::class);
    Route::resource('orders', OrderController::class)->only(['index', 'create', 'store', 'show']);
    Route::put('/orders/{id}/payment', [OrderController::class, 'updatePayment'])
        ->name('orders.payment');
    Route::put('/orders/{id}/pic', [OrderController::class, 'updatePic'])
        ->name('orders.pic');
    Route::put('/orders/{id}/shipping', [OrderController::class, 'updateShipping'])
        ->name('orders.shipping');
    Route::put('/orders/{id}/design', [OrderController::class, 'updateDesign'])
        ->name('orders.design.update');
    Route::get('/orders/{id}/design/download', [OrderController::class, 'downloadDesign'])
        ->name('orders.design.download');
    Route::get('/orders/{id}/invoice', [OrderController::class, 'invoice'])
        ->name('orders.invoice');
    Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus'])
        ->name('orders.status');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profil/nama', [ProfileController::class, 'updateName'])
        ->name('profile.name.update');
    Route::post('/profil/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])
        ->name('push.subscribe');
    Route::delete('/push/unsubscribe', [PushSubscriptionController::class, 'destroy'])
        ->name('push.unsubscribe');
    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'destroy'])
        ->name('push.unsubscribe.post');
    Route::post('/push/test', [PushSubscriptionController::class, 'test'])
        ->name('push.test');
});
