<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $fillable = ['name', 'category', 'price', 'is_active'];

    // Relasi: Satu menu memiliki banyak komponen bahan lewat resep
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    // Logika untuk menghitung HPP (Harga Pokok Penjualan) berdasarkan resep & cost_price bahan
    public function calculateHpp(): float
    {
        $hpp = 0;
        foreach ($this->recipes as $recipe) {
            // HPP = jumlah takaran resep * harga beli bahan per satuan dasar
            $hpp += $recipe->amount * $recipe->ingredient->cost_price;
        }
        return $hpp;
    }

    // Logika untuk menghitung Margin (Harga Jual - HPP)
    public function calculateMargin(): float
    {
        return $this->price - $this->calculateHpp();
    }
}