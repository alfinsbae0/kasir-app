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
        Schema::create('manage_stores', function (Blueprint $table) {
            $table->id();
            $table->string('store_name');
            $table->string('store_owner');
            $table->string('store_logo')->nullable();
            $table->text('store_description')->nullable();
            $table->text('store_address')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manage_stores');
    }
};
