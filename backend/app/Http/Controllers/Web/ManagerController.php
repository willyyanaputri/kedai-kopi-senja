<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\StockPurchase;
use App\Models\StockAdjustment;
use App\Models\OrderItem;
use App\Services\SupplierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ManagerController extends Controller
{
    // Menampilkan Dashboard Manajer dengan Data Riil Inventaris, Menu, Laporan, & Log
    public function index()
    {
        $ingredients = Ingredient::all();
        $menus = Menu::with('recipes.ingredient')->get(); 
        $stockAdjustments = StockAdjustment::with(['ingredient', 'user'])->latest()->get(); 
        $stockPurchases = StockPurchase::with(['ingredient', 'user'])->latest()->get(); 

        // 1. Laporan Daftar Bahan Menipis (stok <= minimum_stock)
        $lowStockIngredients = Ingredient::whereColumn('stock', '<=', 'minimum_stock')->get();

        // 2. Laporan Penjualan per Menu (total kuantitas terjual & total pendapatan)
        $salesReport = OrderItem::select('menu_id', 
                DB::raw('SUM(quantity) as total_qty'), 
                DB::raw('SUM(subtotal_item) as total_revenue'))
            ->groupBy('menu_id')
            ->with('menu')
            ->get();

        return view('manager.index', compact(
            'ingredients', 
            'menus', 
            'stockAdjustments', 
            'stockPurchases', 
            'lowStockIngredients', 
            'salesReport'
        ));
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

    // 4. Mengaktifkan/Menonaktifkan Menu
    public function toggleMenuStatus(int|string $id)
    {
        $menu = Menu::findOrFail($id);
        $menu->is_active = !$menu->is_active;
        $menu->save();
        
        return back()->with('success', "Status menu {$menu->name} berhasil diperbarui.");
    }

    // 5. Pencatatan Penyesuaian Stok / Opname Fisik oleh Manajer
    public function storeStockAdjustment(Request $request)
    {
        $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'type' => 'required|in:Tambah,Kurang',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|min:5',
        ]);

        return DB::transaction(function () use ($request) {
            $ingredient = Ingredient::findOrFail($request->ingredient_id);

            if ($request->type === 'Tambah') {
                $ingredient->stock += $request->amount;
            } else {
                if ($ingredient->stock < $request->amount) {
                    return back()->with('error', 'Stok tidak mencukupi untuk dikurangi sebesar jumlah tersebut.');
                }
                $ingredient->stock -= $request->amount;
            }
            $ingredient->save();

            StockAdjustment::create([
                'ingredient_id' => $ingredient->id,
                'user_id' => Auth::id(),
                'type' => $request->type,
                'amount' => $request->amount,
                'reason' => $request->reason,
            ]);

            return back()->with('success', 'Penyesuaian stok berhasil dicatat dan inventaris telah diperbarui.');
        });
    }
}