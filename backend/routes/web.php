<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Web\CashierController;
use App\Http\Controllers\Web\ManagerController;
use App\Http\Controllers\Auth\LoginController;

Route::get('/', function () {
    return view('welcome');
});

// --- RUTE AUTENTIKASI WEB STAF ---
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');

// --- RUTE LOGOUT ---
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    
    // Diperbarui agar langsung mengarah ke halaman login
    return redirect()->route('login');
})->name('logout');

// --- RUTE KHUSUS KASIR ---
Route::middleware(['auth', 'role:kasir'])->prefix('cashier')->group(function () {
    Route::get('/', [CashierController::class, 'index'])->name('cashier.index');
    
    // PENTING: Rute statis (/orders/create) harus DI ATAS rute dinamis (/orders/{id})
    Route::get('/orders/create', [CashierController::class, 'createOrder'])->name('cashier.orders.create');
    Route::post('/orders', [CashierController::class, 'storeOrder'])->name('cashier.orders.store');
    
    // Rute dinamis diletakkan di bawah rute statis
    Route::get('/orders/{id}', [CashierController::class, 'showOrder']);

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
    Route::patch('/menus/{id}/toggle-status', [ManagerController::class, 'toggleMenuStatus']);
    Route::post('/stock-adjustments', [ManagerController::class, 'storeStockAdjustment']);
});