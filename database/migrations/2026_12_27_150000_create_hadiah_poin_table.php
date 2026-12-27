<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hadiah_poin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->unique()->constrained('menu')->cascadeOnDelete();
            $table->unsignedInteger('poin_dibutuhkan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hadiah_poin');
    }
};
