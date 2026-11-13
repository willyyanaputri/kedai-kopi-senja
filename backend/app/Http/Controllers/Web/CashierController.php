<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CashierController extends Controller
{
    // 1. Ubah Status Pesanan Berjenjang oleh Kasir
    public function updateStatus(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $currentStatus = $order->status;
        $newStatus = $request->status; // 'Diproses' atau 'Selesai'

        // Aturan: Status berjenjang, loncat tahap ditolak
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
    public function cancelOrder($id)
    {
        $order = Order::with('items.menu.recipes.ingredient')->findOrFail($id);

        if ($order->status !== 'Baru') {
            return back()->with('error', 'Pesanan hanya dapat dibatalkan jika masih berstatus Baru.');
        }

        DB::transaction(function () use ($order) {
            // Kembalikan stok bahan
            foreach ($order->items as $item) {
                foreach ($item->menu->recipes as $recipe) {
                    $ingredient = $recipe->ingredient;
                    $ingredient->stock += ($recipe->amount * $item->quantity);
                    $ingredient->save();
                }
            }

            $order->update(['status' => 'Batal']);
        });

        return back()->with('success', 'Pesanan dibatalkan dan stok bahan telah dikembalikan.');
    }

    // 3. Reset Password Pelanggan oleh Kasir
    public function resetCustomerPassword(Request $request, $id)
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