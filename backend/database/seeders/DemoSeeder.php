<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. KONDISI WAJIB SOAL: Mengubah stok Susu UHT menjadi 0,3 liter (300 ml)
        // Menyesuaikan dengan normalisasi satuan (jika menggunakan ml, 0.3 liter = 300 ml)
        $susuUht = Ingredient::where('name', 'LIKE', '%Susu UHT%')->first();
        
        if ($susuUht) {
            // Jika satuan bahan di database adalah 'ml' (hasil konversi normalisasi)
            $targetStock = ($susuUht->unit === 'ml') ? 300 : 0.3;
            
            $susuUht->update([
                'stock' => $targetStock,
                'minimum_stock' => 50, // Mengatur batas minimum agar fitur bahan menipis bisa diuji saat demo
            ]);
        }

        // 2. MENYIAPKAN AKUN PENGUJI / DEMO UNTUK SETIAP PERAN
        // Akun Manajer
        User::updateOrCreate(
            ['phone' => '081234567890'],
            [
                'name' => 'Manajer Kedai',
                'password' => Hash::make('password123'),
                'role' => 'manajer',
                'must_change_password' => false,
            ]
        );

        // Akun Kasir
        User::updateOrCreate(
            ['phone' => '081234567891'],
            [
                'name' => 'Kasir Jaga',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'must_change_password' => false,
            ]
        );

        // Akun Pelanggan Demo (untuk login di APK)
        User::updateOrCreate(
            ['phone' => '081234567892'],
            [
                'name' => 'Pelanggan Setia',
                'password' => Hash::make('password123'),
                'role' => 'pelanggan',
                'must_change_password' => false,
            ]
        );
    }
}