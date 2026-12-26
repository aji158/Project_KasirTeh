<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            if (! Schema::hasColumn('transaksi', 'midtrans_order_id')) {
                $table->string('midtrans_order_id', 64)->nullable()->unique()->after('nomor_invoice');
            }
            if (! Schema::hasColumn('transaksi', 'snap_token')) {
                $table->string('snap_token', 255)->nullable()->after('midtrans_order_id');
            }
        });

        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE transaksi MODIFY COLUMN status ENUM('pending', 'lunas', 'batal') NOT NULL DEFAULT 'lunas'");
        } else {
            Schema::table('transaksi', function (Blueprint $table) {
                $table->enum('status', ['pending', 'lunas', 'batal'])->default('lunas')->change();
            });
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE transaksi MODIFY COLUMN status ENUM('lunas') NOT NULL DEFAULT 'lunas'");
        } else {
            Schema::table('transaksi', function (Blueprint $table) {
                $table->enum('status', ['lunas'])->default('lunas')->change();
            });
        }

        Schema::table('transaksi', function (Blueprint $table) {
            if (Schema::hasColumn('transaksi', 'snap_token')) {
                $table->dropColumn('snap_token');
            }
            if (Schema::hasColumn('transaksi', 'midtrans_order_id')) {
                $table->dropUnique(['midtrans_order_id']);
                $table->dropColumn('midtrans_order_id');
            }
        });
    }
};
