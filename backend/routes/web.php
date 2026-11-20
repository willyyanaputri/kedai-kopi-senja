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
    
    return redirect()->route('login');
})->name('logout');

// --- RUTE PROFIL & GANTI PASSWORD STAF (KASIR & MANAJER) ---
Route::middleware(['auth'])->group(function () {
    Route::post('/password/update', [\App\Http\Controllers\Web\ProfileController::class, 'updatePassword'])->name('password.update');
});

// --- RUTE KHUSUS KASIR ---
Route::middleware(['auth', 'role:kasir'])->prefix('cashier')->group(function () {
    Route::get('/', [CashierController::class, 'index'])->name('cashier.index');
    Route::get('/orders/create', [CashierController::class, 'createOrder'])->name('cashier.orders.create');
    Route::post('/orders', [CashierController::class, 'storeOrder'])->name('cashier.orders.store');
    Route::get('/orders/{id}', [CashierController::class, 'showOrder']);
    Route::post('/orders/{id}/status', [CashierController::class, 'updateStatus']);
    Route::post('/orders/{id}/cancel', [CashierController::class, 'cancelOrder']);
    Route::post('/customers/{id}/reset-password', [CashierController::class, 'resetCustomerPassword']);
});

// --- RUTE KHUSUS MANAJER ---
Route::middleware(['auth', 'role:manajer'])->prefix('manager')->group(function () {
    Route::get('/', [ManagerController::class, 'index'])->name('manager.index');
    
    // Fitur Tambahan Kelola Bahan, Menu, Resep, & Harga (Butir 1)
    Route::post('/ingredients', [ManagerController::class, 'storeIngredient']);
    Route::post('/menus', [ManagerController::class, 'storeMenu']);
    Route::patch('/menus/{id}/price', [ManagerController::class, 'updateMenuPrice']);
    Route::post('/menus/{menuId}/recipes', [ManagerController::class, 'storeRecipe']);
    Route::delete('/recipes/{recipeId}', [ManagerController::class, 'destroyRecipe']);

    // Fitur Stok & Lainnya
    Route::post('/stock-purchases', [ManagerController::class, 'storeStockPurchase']);
    Route::patch('/ingredients/{id}/minimum-stock', [ManagerController::class, 'updateMinimumStock']);
    Route::get('/supplier/sync', [ManagerController::class, 'syncSupplierPrices']);
    Route::patch('/menus/{id}/toggle-status', [ManagerController::class, 'toggleMenuStatus']);
    Route::post('/stock-adjustments', [ManagerController::class, 'storeStockAdjustment']);
});