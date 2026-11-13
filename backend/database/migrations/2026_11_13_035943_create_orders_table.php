<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique(); // Kode unik pesanan
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Pembuat pesanan (Pelanggan/Kasir)
            $table->integer('table_number'); // Nomor meja (validasi rentang 1-10)[cite: 32]
            $table->decimal('subtotal', 12, 2); // Total harga sebelum service & pajak
            $table->decimal('service_charge', 12, 2); // Biaya layanan 5%[cite: 32]
            $table->decimal('tax', 12, 2); // Pajak 10%[cite: 32]
            $table->decimal('total_amount', 12, 2); // Total akhir pembayaran
            $table->enum('payment_method', ['Tunai', 'QRIS']); // Metode pembayaran[cite: 32]
            $table->enum('status', ['Baru', 'Diproses', 'Selesai', 'Batal'])->default('Baru'); // Status pesanan berjenjang[cite: 32]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};