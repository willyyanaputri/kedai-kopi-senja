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
        $menus = Menu::with('recipes.ingredient')
            ->where('is_active', true)
            ->get()
            ->map(function ($menu) {
                $isAvailable = $menu->recipes->isNotEmpty();

                if ($isAvailable) {
                    foreach ($menu->recipes as $recipe) {
                        if (!$recipe->ingredient || $recipe->ingredient->stock < $recipe->amount) {
                            $isAvailable = false;
                            break;
                        }
                    }
                }

                return [
                    'id'           => $menu->id,
                    'name'         => $menu->name,
                    'category'     => $menu->category,
                    'price'        => $menu->price,
                    'is_available' => $isAvailable,
                ];
            });

        return response()->json([
            'message' => 'Berhasil mengambil daftar menu.',
            'data'    => $menus,
        ]);
    }

    // 2. Membuat Pesanan Baru dari APK Pelanggan (Termasuk Fitur O2 Happy Hour)
    public function storeOrder(Request $request)
    {
        $customer = $request->user();

        // Aturan Soal: Pelanggan hanya boleh punya SATU pesanan berstatus 'Baru' pada satu waktu
        $activeOrder = Order::where('user_id', $customer->id)
            ->where('status', 'Baru')
            ->exists();

        if ($activeOrder) {
            return response()->json([
                'message' => 'Anda masih memiliki pesanan aktif berstatus Baru. Harap tunggu hingga diproses.'
            ], 422);
        }

        $request->validate([
            'table_number'     => 'required|integer|between:1,10',
            'payment_method'   => 'required|in:Tunai,QRIS',
            'items'            => 'required|array|min:1',
            'items.*.menu_id'  => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request, $customer) {
            $subtotal = 0;
            $ingredientRequirements = [];
            $processedItems = [];

            // Cek apakah waktu saat ini masuk Promo Happy Hour (14:00:00 - 15:59:59)[cite: 40]
            $currentTime = now()->format('H:i:s');
            $isHappyHour = ($currentTime >= '14:00:00' && $currentTime < '16:00:00');

            foreach ($request->items as $itemData) {
                $menu = Menu::with('recipes.ingredient')->findOrFail($itemData['menu_id']);

                if (!$menu->is_active || $menu->recipes->isEmpty()) {
                    return response()->json(['message' => "Menu {$menu->name} tidak tersedia."], 422);
                }

                $quantity = $itemData['quantity'];
                $itemPrice = $menu->price;

                // --- FITUR OPSIONAL O2: PROMO HAPPY HOUR ---
                // Diskon 20% untuk kategori Minuman jika dipesan pukul 14.00 sampai sebelum 16.00[cite: 40]
                if ($isHappyHour && strtolower($menu->category) === 'minuman') {
                    $itemPrice = $itemPrice - ($itemPrice * 0.20);
                }

                $itemSubtotal = $itemPrice * $quantity;
                $subtotal += $itemSubtotal;

                // Akumulasi kebutuhan bahan baku
                foreach ($menu->recipes as $recipe) {
                    $ingId = $recipe->ingredient_id;
                    $needed = $recipe->amount * $quantity;

                    if (!isset($ingredientRequirements[$ingId])) {
                        $ingredientRequirements[$ingId] = [
                            'name'      => $recipe->ingredient->name,
                            'needed'    => 0,
                            'available' => $recipe->ingredient->stock,
                        ];
                    }
                    $ingredientRequirements[$ingId]['needed'] += $needed;
                }

                $processedItems[] = [
                    'menu_id'       => $menu->id,
                    'quantity'      => $quantity,
                    'unit_price'    => $itemPrice,
                    'subtotal_item' => $itemSubtotal,
                    'recipes'       => $menu->recipes,
                ];
            }

            // Validasi kecukupan stok gabungan antar item
            foreach ($ingredientRequirements as $req) {
                if ($req['available'] < $req['needed']) {
                    return response()->json([
                        'message' => "Pesanan ditolak. Bahan '{$req['name']}' tidak mencukupi."
                    ], 422);
                }
            }

            // Perhitungan Keuangan (Service 5% & Pajak 10% dihitung dari subtotal setelah diskon Happy Hour)[cite: 40]
            $serviceCharge = round($subtotal * 0.05, 2);
            $tax = round(($subtotal + $serviceCharge) * 0.10, 2);
            $totalAmount = round($subtotal + $serviceCharge + $tax, 2);

            $order = Order::create([
                'order_code'     => 'KS-APK-' . date('Ymd') . '-' . rand(1000, 9999),
                'user_id'        => $customer->id,
                'table_number'   => $request->table_number,
                'subtotal'       => $subtotal,
                'service_charge' => $serviceCharge,
                'tax'            => $tax,
                'total_amount'   => $totalAmount,
                'payment_method' => $request->payment_method,
                'status'         => 'Baru',
            ]);

            foreach ($processedItems as $item) {
                OrderItem::create([
                    'order_id'      => $order->id,
                    'menu_id'       => $item['menu_id'],
                    'quantity'      => $item['quantity'],
                    'unit_price'    => $item['unit_price'],
                    'subtotal_item' => $item['subtotal_item'],
                ]);

                foreach ($item['recipes'] as $recipe) {
                    $ingredient = $recipe->ingredient;
                    $ingredient->stock -= ($recipe->amount * $item['quantity']);
                    $ingredient->save();
                }
            }

            return response()->json([
                'message' => 'Pesanan berhasil dibuat.',
                'data'    => $order->load('items.menu')
            ], 201);
        });
    }

    // 3. Memantau Status & Struk Pesanan Milik Sendiri di APK
    public function getMyOrders(Request $request)
    {
        $customer = $request->user();

        $orders = Order::where('user_id', $customer->id)
            ->with('items.menu')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($order) {
                return [
                    'id'             => $order->id,
                    'order_code'     => $order->order_code,
                    'table_number'   => $order->table_number,
                    'status'         => $order->status,
                    'payment_method' => $order->payment_method,
                    'subtotal'       => $order->subtotal,
                    'service_charge' => $order->service_charge,
                    'tax'            => $order->tax,
                    'total'          => $order->total_amount,
                    'items'          => $order->items->map(function ($item) {
                        return [
                            'menu_name' => $item->menu->name ?? '-',
                            'quantity'  => $item->quantity,
                            'subtotal'  => $item->subtotal_item,
                        ];
                    }),
                ];
            });

        return response()->json([
            'message' => 'Berhasil mengambil riwayat pesanan.',
            'data'    => $orders,
        ]);
    }
}