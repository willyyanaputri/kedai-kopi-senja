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

    // 2. Membuat Pesanan Baru dari APK Pelanggan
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
                            'name'      => $recipe->ingredient->name,
                            'needed'    => 0,
                            'available' => $recipe->ingredient->stock,
                        ];
                    }
                    $ingredientRequirements[$ingId]['needed'] += $needed;
                }

                $subtotal += $menu->price * $quantity;
            }

            foreach ($ingredientRequirements as $req) {
                if ($req['available'] < $req['needed']) {
                    return response()->json([
                        'message' => "Pesanan ditolak. Bahan '{$req['name']}' tidak mencukupi."
                    ], 422);
                }
            }

            // Perhitungan Keuangan (Service 5% & Pajak 10% dari subtotal + service)
            $serviceCharge = $subtotal * 0.05;
            $tax = ($subtotal + $serviceCharge) * 0.10;
            $totalAmount = $subtotal + $serviceCharge + $tax;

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

            foreach ($request->items as $itemData) {
                $menu = Menu::with('recipes.ingredient')->findOrFail($itemData['menu_id']);
                $quantity = $itemData['quantity'];

                OrderItem::create([
                    'order_id'      => $order->id,
                    'menu_id'       => $menu->id,
                    'quantity'      => $quantity,
                    'unit_price'    => $menu->price,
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