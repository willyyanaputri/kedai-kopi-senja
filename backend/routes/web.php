<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Web\CashierController;
use App\Http\Controllers\Web\ManagerController;

Route::get('/', function () {
    return view('welcome');
});

// --- RUTE LOGOUT ---
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// --- RUTE KHUSUS KASIR ---
Route::middleware(['auth', 'role:kasir'])->prefix('cashier')->group(function () {
    Route::get('/', [CashierController::class, 'index'])->name('cashier.index');
    Route::post('/orders/{id}/status', [CashierController::class, 'updateStatus']);
    Route::post('/orders/{id}/cancel', [CashierController::class, 'cancelOrder']);
    Route::post('/customers/{id}/reset-password', [CashierController::class, 'resetCustomerPassword']);
});

// --- RUTE KHUSUS MANAJER ---
Route::middleware(['auth', 'role:manajer'])->prefix('manager')->group(function () {
    Route::get('/', [ManagerController::class, 'index'])->name('manager.index');
    Route::post('/stock-purchases', [ManagerController::class, 'storeStockPurchase']);
    Route::patch('/ingredients/{id}/minimum-stock', [ManagerController::class, 'updateMinimumStock']);
    Route::get('/supplier/sync', [ManagerController::class, 'syncSupplierPrices']);
});