<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_poin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('member');
            $table->foreignId('transaksi_id')->nullable()->constrained('transaksi')->nullOnDelete();
            $table->enum('jenis', ['masuk', 'keluar', 'koreksi']);
            $table->integer('jumlah_poin');
            $table->unsignedInteger('poin_sebelum');
            $table->unsignedInteger('poin_sesudah');
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_poin');
    }
};
