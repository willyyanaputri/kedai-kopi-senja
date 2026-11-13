<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Nama bahan tidak boleh ganda (case-insensitive di handle logic)
            $table->enum('unit', ['g', 'ml', 'pcs']); // Satuan dasar bahan baku
            $table->decimal('stock', 10, 2)->default(0); // Jumlah stok saat ini
            $table->decimal('minimum_stock', 10, 2)->default(0); // Batas minimum untuk bahan menipis[cite: 33]
            $table->decimal('cost_price', 12, 2)->default(0); // Harga beli per satuan dasar dari supplier
            $table->timestamp('last_price_update')->nullable(); // Tanggal pembaruan harga terakhir dari supplier[cite: 33]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};