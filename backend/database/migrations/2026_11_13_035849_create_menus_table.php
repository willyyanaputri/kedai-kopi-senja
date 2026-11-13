<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Nama menu (misal: Latte)
            $table->string('category'); // Kategori menu (Kopi, Non-Kopi, dll.)
            $table->decimal('price', 12, 2); // Harga jual menu
            $table->boolean('is_active')->default(true); // Status aktif, manajer bisa menonaktifkan menu[cite: 32]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};