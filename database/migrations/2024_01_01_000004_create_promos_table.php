<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('type', ['percent', 'fixed', 'free_item']);
            $table->decimal('value', 10, 2);
            $table->unsignedInteger('min_qty')->nullable();
            $table->unsignedInteger('min_total')->nullable();
            $table->foreignId('free_menu_id')->nullable()->constrained('menus')->nullOnDelete();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promos');
    }
};
