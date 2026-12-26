<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE menu MODIFY COLUMN kategori VARCHAR(50) NOT NULL');
        } else {
            Schema::table('menu', function (Blueprint $table) {
                $table->string('kategori', 50)->change();
            });
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE menu MODIFY COLUMN kategori ENUM('ES TEH', 'KLETIKAN', 'SUSU', 'SNACK') NOT NULL");
        } else {
            Schema::table('menu', function (Blueprint $table) {
                $table->enum('kategori', ['ES TEH', 'KLETIKAN', 'SUSU', 'SNACK'])->change();
            });
        }
    }
};
