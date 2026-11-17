<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Panggil seeder impor CSV dan demo akun di sini
        $this->call([
            InitialDataSeeder::class,
            DemoSeeder::class,
        ]);
    }
}