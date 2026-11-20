<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    // Menampilkan Dashboard Kasir dengan Data Riil Pesanan, Menu, & Pelanggan
    public function index()
    {
        $orders = Order::with('items.menu')->orderBy('created_at', 'desc')->get();
        $menus = Menu::where('is_active', true)->get(); 
        $customers = User::where('role', 'pelanggan')->get(); 

        return view('cashier.index', compact('orders', 'menus', 'customers'));
    }

    // Menampilkan form pembuatan pesanan langsung oleh Kasir
    public function createOrder()
    {
        $menus = Menu::where('is_active', true)->with('recipes.ingredient')->get();
        return view('cashier.create_order', compact('menus'));
    }

    // Menyimpan pesanan langsung dari Kasir dan memotong stok bahan
    public function storeOrder(Request $request)
    {
        $request->validate([
            'table_number' => 'required|integer|min:1|max:10',
            'payment_method' => 'required|in:Tunai,QRIS',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request) {
            $subtotal = 0;
            $orderItemsData = [];

            foreach ($request->items as $item) {
                $menu = Menu::with('recipes.ingredient')->findOrFail($item['menu_id']);
                
                // Validasi: Menu tidak aktif
                if (!$menu->is_active) {
                    return back()->with('error', "Menu {$menu->name} tidak aktif atau tidak tersedia.")->withInput();
                }

                // Validasi: Menu yang belum memiliki resep tidak dapat dipesan (Aturan Butir 1 / Aturan Bisnis)
                if ($menu->recipes->isEmpty()) {
                    return back()->with('error', "Menu '{$menu->name}' belum memiliki resep dan tidak dapat dipesan.")->withInput();
                }

                // Validasi: Cek kecukupan stok bahan berdasarkan resep
                foreach ($menu->recipes as $recipe) {
                    $requiredStock = $recipe->amount * $item['quantity'];
                    if ($recipe->ingredient->stock < $requiredStock) {
                        return back()->with('error', "Stok bahan '{$recipe->ingredient->name}' tidak mencukupi untuk menu {$menu->name}.")->withInput();
                    }
                }

                $itemSubtotal = $menu->price * $item['quantity'];
                $subtotal += $itemSubtotal;

                $orderItemsData[] = [
                    'menu' => $menu,
                    'quantity' => $item['quantity'],
                    'unit_price' => $menu->price,
                    'subtotal_item' => $itemSubtotal,
                ];
            }

            // Kalkulasi Biaya Layanan (5%) dan Pajak (10%)
            $serviceCharge = $subtotal * 0.05;
            $tax = ($subtotal + $serviceCharge) * 0.10;
            $totalAmount = $subtotal + $serviceCharge + $tax;

            $order = Order::create([
                'order_code' => 'KS-OFF-' . date('Ymd') . '-' . rand(1000, 9999),
                'user_id' => Auth::id(),
                'table_number' => $request->table_number,
                'subtotal' => $subtotal,
                'service_charge' => $serviceCharge,
                'tax' => $tax,
                'total_amount' => $totalAmount,
                'payment_method' => $request->payment_method,
                'status' => 'Baru',
            ]);

            foreach ($orderItemsData as $data) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $data['menu']->id,
                    'quantity' => $data['quantity'],
                    'unit_price' => $data['unit_price'],
                    'subtotal_item' => $data['subtotal_item'],
                ]);

                foreach ($data['menu']->recipes as $recipe) {
                    $ingredient = $recipe->ingredient;
                    $deduction = $recipe->amount * $data['quantity'];
                    
                    $ingredient->stock -= $deduction;
                    $ingredient->save();
                }
            }

            return redirect('/cashier')->with('success', 'Pesanan langsung berhasil dibuat dan stok bahan telah diperbarui.');
        });
    }

    // Menampilkan rincian pesanan untuk modal struk kasir
    public function showOrder(int|string $id)
    {
        $order = Order::with(['items.menu', 'user'])->findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }

    // 1. Ubah Status Pesanan Berjenjang oleh Kasir
    public function updateStatus(Request $request, int|string $id)
    {
        $order = Order::findOrFail($id);
        $currentStatus = $order->status;
        $newStatus = $request->status; 

        if ($currentStatus === 'Baru' && $newStatus === 'Diproses') {
            $order->update(['status' => 'Diproses']);
        } elseif ($currentStatus === 'Diproses' && $newStatus === 'Selesai') {
            $order->update(['status' => 'Selesai']);
        } else {
            return back()->with('error', 'Perubahan status tidak valid (tidak boleh loncat tahap).');
        }

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    // 2. Batalkan Pesanan (Hanya saat status Baru dan stok kembali)
    public function cancelOrder(int|string $id)
    {
        return DB::transaction(function () use ($id) {
            $order = Order::with('items.menu.recipes.ingredient')->findOrFail($id);

            if ($order->status !== 'Baru') {
                return back()->with('error', 'Pesanan hanya dapat dibatalkan jika masih berstatus Baru.');
            }

            foreach ($order->items as $item) {
                foreach ($item->menu->recipes as $recipe) {
                    $ingredient = $recipe->ingredient;
                    $ingredient->stock += ($recipe->amount * $item->quantity);
                    $ingredient->save();
                }
            }

            $order->update(['status' => 'Batal']);

            return back()->with('success', 'Pesanan dibatalkan dan stok bahan telah dikembalikan.');
        });
    }

    // 3. Reset Password Pelanggan oleh Kasir
    public function resetCustomerPassword(Request $request, int|string $id)
    {
        $customer = User::where('id', $id)->where('role', 'pelanggan')->firstOrFail();
        $tempPassword = 'password123'; 

        $customer->update([
            'password' => Hash::make($tempPassword),
            'must_change_password' => true, 
        ]);

        return back()->with('success', 'Password pelanggan berhasil direset menjadi password sementara.');
    }
}