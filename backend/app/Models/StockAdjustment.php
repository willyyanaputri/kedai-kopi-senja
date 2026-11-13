<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustment extends Model
{
    protected $fillable = [
        'ingredient_id',
        'user_id',
        'type',
        'amount',
        'reason',
    ];

    // Relasi ke bahan baku
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    // Relasi ke pengguna (Manajer) yang mencatat penyesuaian
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}