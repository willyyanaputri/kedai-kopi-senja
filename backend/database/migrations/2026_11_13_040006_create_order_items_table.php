<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('menu_id')->constrained('menus');
            $table->integer('quantity'); // Jumlah porsi menu yang dipesan[cite: 32]
            $table->decimal('unit_price', 12, 2); // Harga jual menu saat transaksi (mengamankan riwayat harga lama)[cite: 32]
            $table->decimal('subtotal_item', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};