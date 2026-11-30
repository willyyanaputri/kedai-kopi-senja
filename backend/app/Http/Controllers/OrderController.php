<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validasi input dasar (misal: nomor meja 1-10, item pesanan tidak boleh kosong)
        $request->validate([
            'table_number' => 'required|integer|between:1,10',
            'payment_method' => 'required|in:Tunai,QRIS',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.size' => 'nullable|in:Regular,Large,regular,large',
        ]);

        // Gunakan Database Transaction untuk menjaga integritas data (jika ada error, semua dibatalkan)
        return DB::transaction(function () use ($request) {
            $subtotal = 0;
            $ingredientRequirements = []; // Untuk menampung akumulasi kebutuhan bahan gabungan antar item
            $processedItems = []; // Menyimpan hasil kalkulasi item agar konsisten saat disimpan ke DB

            // Cek apakah waktu saat ini masuk Promo Happy Hour (14:00:00 - 15:59:59)
            $currentTime = now()->format('H:i:s');
            $isHappyHour = ($currentTime >= '14:00:00' && $currentTime < '16:00:00');

            // 2. Tahap Pengecekan Stok & Kalkulasi Harga (Validasi Gabungan Antar Item)
            foreach ($request->items as $itemData) {
                $menu = Menu::with('recipes.ingredient')->findOrFail($itemData['menu_id']);

                // Pastikan menu aktif dan memiliki resep
                if (!$menu->is_active || $menu->recipes->isEmpty()) {
                    return response()->json([
                        'message' => "Menu {$menu->name} tidak tersedia."
                    ], 422);
                }

                $quantity = $itemData['quantity'];

                // --- FITUR OPSIONAL 01: UKURAN REGULER & LARGE ---
                $size = $itemData['size'] ?? 'Regular';
                $itemPrice = $menu->price;

                if (strtolower($size) === 'large' && strtolower($menu->category) === 'minuman') {
                    $itemPrice += 5000; // Harga Large ditambah Rp5.000
                }

                // --- FITUR OPSIONAL 02: PROMO HAPPY HOUR ---
                // Diskon 20% untuk kategori Minuman jika dipesan pukul 14.00 sampai sebelum 16.00 (15:59:59)
                if ($isHappyHour && strtolower($menu->category) === 'minuman') {
                    $itemPrice = $itemPrice - ($itemPrice * 0.20); // Diskon 20%
                }

                // Hitung takaran resep dengan memperhitungkan ukuran (Large / Reguler)
                $recipeDeductions = [];
                foreach ($menu->recipes as $recipe) {
                    $ingId = $recipe->ingredient_id;
                    $multiplier = 1.0;

                    // Jika ukuran Large dan satuan bahan 'g' atau 'ml', takaran dikali 1,5
                    if (strtolower($size) === 'large' && in_array($recipe->ingredient->unit, ['g', 'ml'])) {
                        $multiplier = 1.5;
                    }

                    $needed = ($recipe->amount * $multiplier) * $quantity;

                    if (!isset($ingredientRequirements[$ingId])) {
                        $ingredientRequirements[$ingId] = [
                            'name' => $recipe->ingredient->name,
                            'needed' => 0,
                            'available' => $recipe->ingredient->stock,
                        ];
                    }
                    $ingredientRequirements[$ingId]['needed'] += $needed;

                    // Simpan detail bahan yang akan dipotong untuk item ini
                    $recipeDeductions[] = [
                        'ingredient' => $recipe->ingredient,
                        'deduct_amount' => $needed,
                    ];
                }

                $itemSubtotal = $itemPrice * $quantity;
                $subtotal += $itemSubtotal;

                // Simpan data item yang sudah dikalkulasi untuk tahap penyimpanan
                $processedItems[] = [
                    'menu_id' => $menu->id,
                    'size' => ucfirst(strtolower($size)),
                    'quantity' => $quantity,
                    'unit_price' => $itemPrice,
                    'subtotal_item' => $itemSubtotal,
                    'deductions' => $recipeDeductions,
                ];
            }

            // 3. Cek apakah total kebutuhan bahan mencukupi stok di database
            foreach ($ingredientRequirements as $ingId => $req) {
                if ($req['available'] < $req['needed']) {
                    // Aturan Soal: Tolak pesanan dan tampilkan bahan yang kurang
                    return response()->json([
                        'message' => "Pesanan ditolak. Bahan '{$req['name']}' tidak cukup. Dibutuhkan: {$req['needed']}, Stok Tersedia: {$req['available']}."
                    ], 422);
                }
            }

            // 4. Perhitungan Finansial (Service & Pajak dihitung dari subtotal setelah diskon Happy Hour)
            $serviceCharge = round($subtotal * 0.05, 2); // 5% dari subtotal
            $tax = round(($subtotal + $serviceCharge) * 0.10, 2); // 10% dari (subtotal + service)
            $totalAmount = round($subtotal + $serviceCharge + $tax, 2);

            // 5. Simpan Pesanan ke Database
            $order = Order::create([
                'order_code' => 'KS-' . date('Ymd') . '-' . rand(1000, 9999),
                'user_id' => Auth::id(), // ID Kasir atau Pelanggan yang login
                'table_number' => $request->table_number,
                'subtotal' => $subtotal,
                'service_charge' => $serviceCharge,
                'tax' => $tax,
                'total_amount' => $totalAmount,
                'payment_method' => $request->payment_method,
                'status' => 'Baru',
            ]);

            // 6. Simpan Detail Item & Kurangi Stok Bahan Secara Otomatis
            foreach ($processedItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $item['menu_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal_item' => $item['subtotal_item'],
                    // Hapus komentar baris di bawah ini jika tabel order_items memiliki kolom 'size':
                    // 'size' => $item['size'],
                ]);

                // Kurangi stok bahan berdasarkan takaran yang sudah dikali multiplier
                foreach ($item['deductions'] as $deduction) {
                    $ingredient = $deduction['ingredient'];
                    $ingredient->stock -= $deduction['deduct_amount'];
                    $ingredient->save();
                }
            }

            return response()->json([
                'message' => 'Pesanan berhasil dibuat dan stok berhasil dipotong.',
                'data' => $order->load('items.menu')
            ], 201);
        });
    }
}