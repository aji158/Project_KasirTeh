<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->foreignId('hadiah_poin_id')
                ->nullable()
                ->after('member_id')
                ->constrained('hadiah_poin')
                ->nullOnDelete();
            $table->unsignedInteger('poin_dipakai')->default(0)->after('hadiah_poin_id');
            $table->unsignedInteger('diskon_poin')->default(0)->after('total_diskon');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hadiah_poin_id');
            $table->dropColumn(['poin_dipakai', 'diskon_poin']);
        });
    }
};
