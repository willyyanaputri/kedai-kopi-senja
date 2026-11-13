<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade'); // Bahan yang disesuaikan
            $table->foreignId('user_id')->constrained('users'); // Manajer yang melakukan penyesuaian
            $table->enum('type', ['Tambah', 'Kurang']); // Jenis penyesuaian stok
            $table->decimal('amount', 10, 2); // Jumlah penyesuaian dalam satuan dasar
            $table->text('reason'); // Alasan wajib penyesuaian (rusak, opname, basi, dll.)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};