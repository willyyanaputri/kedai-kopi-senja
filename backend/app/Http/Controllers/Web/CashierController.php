<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CashierController extends Controller
{
    // Menampilkan Dashboard Kasir dengan Data Riil Pesanan & Menu Aktif
    public function index()
    {
        $orders = Order::with('items.menu')->orderBy('created_at', 'desc')->get();
        $menus = Menu::where('is_active', true)->get(); // <-- Ditambahkan untuk kasir
        return view('cashier.index', compact('orders', 'menus'));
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
        $order = Order::with('items.menu.recipes.ingredient')->findOrFail($id);

        if ($order->status !== 'Baru') {
            return back()->with('error', 'Pesanan hanya dapat dibatalkan jika masih berstatus Baru.');
        }

        foreach ($order->items as $item) {
            foreach ($item->menu->recipes as $recipe) {
                $ingredient = $recipe->ingredient;
                // Memperbaiki syntax operator perkalian (*) yang sebelumnya terpotong
                $ingredient->stock += ($recipe->amount * $item->quantity);
                $ingredient->save();
            }
        }

        $order->update(['status' => 'Batal']);

        return back()->with('success', 'Pesanan dibatalkan dan stok bahan telah dikembalikan.');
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