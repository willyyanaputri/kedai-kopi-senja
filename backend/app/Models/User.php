<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // Penting untuk autentikasi token API ke APK Flutter
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'phone',
        'password',
        'role',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    // Relasi: Satu user (pelanggan/kasir) bisa memiliki banyak pesanan
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Relasi: Satu user (manajer) bisa mencatat banyak pembelian stok
    public function stockPurchases(): HasMany
    {
        return $this->hasMany(StockPurchase::class);
    }
}