<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerOrderController extends Controller
{
    // 1. Menampilkan Daftar Menu Aktif untuk Pelanggan di APK
    public function getMenus()
    {
        // Pelanggan hanya melihat menu aktif (tanpa HPP dan margin)[cite: 31, 33]
        $menus = Menu::where('is_active', true)->select('id', 'name', 'category', 'price')->get();
        
        return response()->json([
            'message' => 'Berhasil mengambil daftar menu.',
            'data' => $menus
        ]);
    }

    // 2. Membuat Pesanan Baru dari APK Pelanggan
    public function storeOrder(Request $request)
    {
        $customer = $request->user();

        // Aturan Soal: Pelanggan hanya boleh punya SATU pesanan berstatus 'Baru' pada satu waktu[cite: 32]
        $activeOrder = Order::where('user_id', $customer->id)
            ->where('status', 'Baru')
            ->exists();

        if ($activeOrder) {
            return response()->json([
                'message' => 'Anda masih memiliki pesanan aktif berstatus Baru. Harap tunggu hingga diproses.'
            ], 422);
        }

        $request->validate([
            'table_number' => 'required|integer|between:1,10', // Nomor meja wajib 1 sampai 10[cite: 32]
            'payment_method' => 'required|in:Tunai,QRIS', // Metode pembayaran[cite: 32]
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request, $customer) {
            $subtotal = 0;
            $ingredientRequirements = [];

            // Pengecekan stok & akumulasi bahan (mirip dengan logika kasir)
            foreach ($request->items as $itemData) {
                $menu = Menu::with('recipes.ingredient')->findOrFail($itemData['menu_id']);

                if (!$menu->is_active || $menu->recipes->isEmpty()) {
                    return response()->json(['message' => "Menu {$menu->name} tidak tersedia."], 422);
                }

                $quantity = $itemData['quantity'];

                foreach ($menu->recipes as $recipe) {
                    $ingId = $recipe->ingredient_id;
                    $needed = $recipe->amount * $quantity;

                    if (!isset($ingredientRequirements[$ingId])) {
                        $ingredientRequirements[$ingId] = [
                            'name' => $recipe->ingredient->name,
                            'needed' => 0,
                            'available' => $recipe->ingredient->stock,
                        ];
                    }
                    $ingredientRequirements[$ingId]['needed'] += $needed;
                }

                $subtotal += $menu->price * $quantity;
            }

            // Validasi kecukupan stok
            foreach ($ingredientRequirements as $req) {
                if ($req['available'] < $req['needed']) {
                    return response()->json([
                        'message' => "Pesanan ditolak. Bahan '{$req['name']}' tidak mencukupi."
                    ], 422);
                }
            }

            // Perhitungan Keuangan (Service 5% & Pajak 10%)[cite: 32]
            $serviceCharge = $subtotal * 0.05;
            $tax = ($subtotal + $serviceCharge) * 0.10;
            $totalAmount = $subtotal + $serviceCharge + $tax;

            // Simpan Pesanan
            $order = Order::create([
                'order_code' => 'KS-APK-' . date('Ymd') . '-' . rand(1000, 9999),
                'user_id' => $customer->id,
                'table_number' => $request->table_number,
                'subtotal' => $subtotal,
                'service_charge' => $serviceCharge,
                'tax' => $tax,
                'total_amount' => $totalAmount,
                'payment_method' => $request->payment_method,
                'status' => 'Baru',
            ]);

            // Simpan Item & Potong Stok
            foreach ($request->items as $itemData) {
                $menu = Menu::with('recipes.ingredient')->findOrFail($itemData['menu_id']);
                $quantity = $itemData['quantity'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $menu->id,
                    'quantity' => $quantity,
                    'unit_price' => $menu->price,
                    'subtotal_item' => $menu->price * $quantity,
                ]);

                foreach ($menu->recipes as $recipe) {
                    $ingredient = $recipe->ingredient;
                    $ingredient->stock -= ($recipe->amount * $quantity);
                    $ingredient->save();
                }
            }

            return response()->json([
                'message' => 'Pesanan berhasil dibuat.',
                'data' => $order->load('items.menu')
            ], 201);
        });
    }

    // 3. Memantau Status & Struk Pesanan Milik Sendiri di APK
    public function getMyOrders(Request $request)
    {
        $customer = $request->user();

        // Pelanggan hanya dapat melihat data pesanannya sendiri[cite: 32]
        $orders = Order::where('user_id', $customer->id)
            ->with('items.menu')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'message' => 'Berhasil mengambil riwayat pesanan.',
            'data' => $orders
        ]);
    }
}