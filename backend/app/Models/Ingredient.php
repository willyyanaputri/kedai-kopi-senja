<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $fillable = [
        'name', 'unit', 'stock', 'minimum_stock', 'cost_price', 'last_price_update'
    ];

    // Relasi: Satu bahan bisa dipakai di banyak resep (tabel recipes)
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    // Relasi: Satu bahan bisa memiliki banyak catatan penyesuaian stok (Fitur Opsional 03)
    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }
}