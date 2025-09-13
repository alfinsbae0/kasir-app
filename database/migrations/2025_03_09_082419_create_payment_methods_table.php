<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_cash_enabled')->default(true);
            $table->boolean('is_bank_transfer_enabled')->default(false);
            $table->json('bank_accounts')->nullable();
            $table->boolean('is_ewallet_enabled')->default(false);
            $table->json('ewallets')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
