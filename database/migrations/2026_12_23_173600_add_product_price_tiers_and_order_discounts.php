<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('min_qty');
            $table->unsignedBigInteger('unit_price');
            $table->timestamps();
            $table->unique(['product_id', 'min_qty']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->string('discount_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'discount_note']);
        });

        Schema::dropIfExists('product_price_tiers');
    }
};
