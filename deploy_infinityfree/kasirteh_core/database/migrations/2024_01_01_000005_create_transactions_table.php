<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_invoice', 20)->unique();
            $table->foreignId('pengguna_id')->constrained('pengguna');
            $table->foreignId('promo_id')->nullable()->constrained('promo')->nullOnDelete();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('total_diskon')->default(0);
            $table->unsignedInteger('total_bayar');
            $table->enum('metode_pembayaran', ['tunai', 'qris']);
            $table->unsignedInteger('jumlah_dibayar')->nullable();
            $table->unsignedInteger('kembalian')->nullable();
            $table->enum('status', ['lunas'])->default('lunas');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
