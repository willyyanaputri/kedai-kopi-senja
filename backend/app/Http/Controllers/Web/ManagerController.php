<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\StockPurchase;
use App\Services\SupplierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ManagerController extends Controller
{
    // Menampilkan Dashboard Manajer dengan Data Riil Inventaris Bahan
    public function index()
    {
        $ingredients = Ingredient::all();
        return view('manager.index', compact('ingredients'));
    }

    // 1. Pencatatan Stok Masuk / Pembelian Bahan oleh Manajer
    public function storeStockPurchase(Request $request)
    {
        $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'amount' => 'required|numeric|min:0.01',
            'purchase_date' => 'required|date',
        ]);

        StockPurchase::create([
            'ingredient_id' => $request->ingredient_id,
            'user_id' => Auth::id(),
            'amount' => $request->amount,
            'purchase_date' => $request->purchase_date,
        ]);

        $ingredient = Ingredient::findOrFail($request->ingredient_id);
        $ingredient->stock += $request->amount;
        $ingredient->save();

        return back()->with('success', 'Stok masuk berhasil dicatat dan stok bertambah.');
    }

    // 2. Mengatur Batas Minimum Bahan (Bahan Menipis)
    public function updateMinimumStock(Request $request, int|string $id)
    {
        $request->validate([
            'minimum_stock' => 'required|numeric|min:0',
        ]);

        $ingredient = Ingredient::findOrFail($id);
        $ingredient->update([
            'minimum_stock' => $request->minimum_stock
        ]);

        return back()->with('success', 'Batas minimum bahan berhasil diperbarui.');
    }

    // 3. Sinkronisasi Harga Bahan dari Supplier (API Manajer)
    public function syncSupplierPrices(SupplierService $supplierService)
    {
        $result = $supplierService->syncPricesFromSupplier();
        return response()->json($result);
    }
}