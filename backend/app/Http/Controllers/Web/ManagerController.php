<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Recipe;
use App\Models\StockPurchase;
use App\Models\StockAdjustment;
use App\Models\OrderItem;
use App\Services\SupplierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    // --- FITUR KELOLA BAHAN (BUTIR 1) ---
    public function storeIngredient(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'unit' => 'required|in:g,ml,pcs',
            'stock' => 'required|numeric|min:0',
            'price_per_unit' => 'required|numeric|min:0',
        ]);

        // Aturan bisnis: Nama bahan tidak boleh ganda (mengabaikan huruf besar/kecil dan spasi)
        $cleanName = strtolower(trim($request->name));
        $existing = Ingredient::all()->first(function ($item) use ($cleanName) {
            return strtolower(trim($item->name)) === $cleanName;
        });

        if ($existing) {
            return back()->with('error', 'Bahan dengan nama tersebut sudah terdaftar (tidak boleh ganda).');
        }

        Ingredient::create([
            'name' => trim($request->name),
            'unit' => $request->unit,
            'stock' => $request->stock,
            'price_per_unit' => $request->price_per_unit,
            'minimum_stock' => 0, // Batas minimum awal 0 sesuai aturan
        ]);

        return back()->with('success', 'Bahan baku baru berhasil ditambahkan.');
    }

    // --- FITUR KELOLA MENU (BUTIR 1) ---
    public function storeMenu(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|in:Makanan,Minuman',
            'price' => 'required|numeric|min:0',
        ]);

        Menu::create([
            'name' => $request->name,
            'category' => $request->category,
            'price' => $request->price,
            'is_active' => true,
        ]);

        return back()->with('success', 'Menu baru berhasil ditambahkan. Silakan tambahkan resepnya.');
    }

    // Ubah Harga Jual Menu (transaksi masa lalu tidak berubah, struk lama aman)
    public function updateMenuPrice(Request $request, int|string $id)
    {
        $request->validate([
            'price' => 'required|numeric|min:0',
        ]);

        $menu = Menu::findOrFail($id);
        $menu->update([
            'price' => $request->price
        ]);

        return back()->with('success', "Harga jual menu {$menu->name} berhasil diperbarui.");
    }

    // --- FITUR KELOLA RESEP (BUTIR 1) ---
    public function storeRecipe(Request $request, int|string $menuId)
    {
        $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'quantity' => 'required|numeric|min:0.001',
        ]);

        Recipe::updateOrCreate(
            [
                'menu_id' => $menuId,
                'ingredient_id' => $request->ingredient_id,
            ],
            [
                'amount' => $request->quantity,
            ]
        );

        return back()->with('success', 'Resep menu berhasil diperbarui.');
    }

    public function destroyRecipe(int|string $recipeId)
    {
        $recipe = Recipe::findOrFail($recipeId);
        $recipe->delete();

        return back()->with('success', 'Bahan berhasil dihapus dari resep.');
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

    // 3. Sinkronisasi Harga Bahan dari Supplier (Dengan Notifikasi Flash & Fallback)
    public function syncSupplierPrices(SupplierService $supplierService)
    {
        $result = $supplierService->syncPricesFromSupplier();

        $success = $result['success'] ?? false;
        $message = $result['message'] ?? 'Sinkronisasi selesai.';

        if ($success) {
            return back()->with('success', $message);
        } else {
            return back()->with('error', 'Peringatan Fallback: ' . $message);
        }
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