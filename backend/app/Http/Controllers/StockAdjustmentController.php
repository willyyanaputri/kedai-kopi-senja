<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class StockAdjustmentController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'type' => 'required|in:Tambah,Kurang',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|min:5', // Alasan wajib diisi dan jelas
        ]);

        return DB::transaction(function () use ($request) {
            $ingredient = Ingredient::findOrFail($request->ingredient_id);

            // Hitung perubahan stok
            if ($request->type === 'Tambah') {
                $ingredient->stock += $request->amount;
            } else {
                if ($ingredient->stock < $request->amount) {
                    return response()->json([
                        'message' => 'Stok tidak mencukupi untuk dikurangi sebesar jumlah tersebut.'
                    ], 422);
                }
                $ingredient->stock -= $request->amount;
            }
            $ingredient->save();

            // Catat riwayat penyesuaian
            $adjustment = StockAdjustment::create([
                'ingredient_id' => $ingredient->id,
                'user_id' => Auth::id(),
                'type' => $request->type,
                'amount' => $request->amount,
                'reason' => $request->reason,
            ]);

            return response()->json([
                'message' => 'Penyesuaian stok berhasil disimpan.',
                'data' => $adjustment
            ], 201);
        });
    }
}