<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->enum('jenis', ['persentase', 'nominal', 'gratis_item']);
            $table->decimal('nilai', 10, 2)->default(0);
            $table->unsignedInteger('min_jumlah_item')->nullable();
            $table->unsignedInteger('min_total_belanja')->nullable();
            $table->foreignId('menu_gratis_id')->nullable()->constrained('menu')->nullOnDelete();
            $table->date('berlaku_dari')->nullable();
            $table->date('berlaku_hingga')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo');
    }
};
