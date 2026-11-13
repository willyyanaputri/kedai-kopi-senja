<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            // Menghubungkan ke tabel menus; jika menu dihapus, resep ikut terhapus (cascade)
            $table->foreignId('menu_id')->constrained('menus')->onDelete('cascade');
            // Menghubungkan ke tabel ingredients
            $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade');
            $table->decimal('amount', 10, 2); // Takaran bahan dalam satuan dasar (g/ml/pcs) per 1 porsi[cite: 32]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};