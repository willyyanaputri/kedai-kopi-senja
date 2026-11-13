<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade'); // Bahan yang dibeli
            $table->foreignId('user_id')->constrained('users'); // Manajer yang mencatat pembelian
            $table->decimal('amount', 10, 2); // Jumlah bahan yang ditambahkan
            $table->date('purchase_date'); // Tanggal pembelian
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_purchases');
    }
};