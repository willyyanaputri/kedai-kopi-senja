<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Web\CashierController;
use App\Http\Controllers\Web\ManagerController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Web\ProfileController;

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
    Route::post('/password/update', [ProfileController::class, 'updatePassword'])->name('password.update');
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
    
    // Fitur Kelola Bahan, Menu, Resep, & Harga (Butir 1)
    Route::post('/ingredients', [ManagerController::class, 'storeIngredient'])->name('manager.ingredients.store');
    Route::post('/menus', [ManagerController::class, 'storeMenu'])->name('manager.menus.store');
    Route::patch('/menus/{id}/price', [ManagerController::class, 'updateMenuPrice'])->name('manager.menus.price');
    Route::post('/menus/{menuId}/recipes', [ManagerController::class, 'storeRecipe'])->name('manager.recipes.store');
    Route::delete('/recipes/{recipeId}', [ManagerController::class, 'destroyRecipe'])->name('manager.recipes.destroy');

    // Fitur Stok, Batas Minimum, Supplier, & Penyesuaian
    Route::post('/stock-purchases', [ManagerController::class, 'storeStockPurchase'])->name('manager.purchases.store');
    Route::patch('/ingredients/{id}/minimum-stock', [ManagerController::class, 'updateMinimumStock'])->name('manager.ingredients.minimum');
    Route::post('/supplier/sync', [ManagerController::class, 'syncSupplierPrices'])->name('manager.supplier.sync');
    Route::patch('/menus/{id}/toggle-status', [ManagerController::class, 'toggleMenuStatus'])->name('manager.menus.toggle');
    Route::post('/stock-adjustments', [ManagerController::class, 'storeStockAdjustment'])->name('manager.adjustments.store');
});