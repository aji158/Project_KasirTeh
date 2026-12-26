<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->dropForeign(['menu_id']);
        });

        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->foreignId('menu_id')->nullable()->change();
            $table->foreign('menu_id')->references('id')->on('menu')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->dropForeign(['menu_id']);
        });

        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->foreignId('menu_id')->nullable(false)->change();
            $table->foreign('menu_id')->references('id')->on('menu');
        });
    }
};
