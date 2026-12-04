<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 20)->unique();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('promo_id')->nullable()->constrained('promos')->nullOnDelete();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedInteger('total');
            $table->enum('payment_method', ['tunai', 'qris']);
            $table->unsignedInteger('amount_paid')->nullable();
            $table->unsignedInteger('change_amount')->nullable();
            $table->enum('status', ['lunas'])->default('lunas');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
