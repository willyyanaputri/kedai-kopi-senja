<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerOrderController;

// --- AUTHENTICATION PELANGGAN (APK) ---
Route::post('/register', [CustomerAuthController::class, 'register']);
Route::post('/login', [CustomerAuthController::class, 'login']);

// --- ENDPOINT YANG DILINDUNGI SANCTUM ---
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [CustomerAuthController::class, 'logout']);
    Route::post('/change-password', [CustomerAuthController::class, 'changePassword']);
    
    // Fitur Pelanggan (Menu & Pesanan)
    Route::get('/menus', [CustomerOrderController::class, 'getMenus']);
    Route::post('/orders', [CustomerOrderController::class, 'storeOrder']);
    Route::get('/orders/my', [CustomerOrderController::class, 'getMyOrders']);
});