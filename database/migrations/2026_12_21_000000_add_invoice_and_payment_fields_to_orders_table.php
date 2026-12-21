<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('invoice_number')->nullable()->unique();
            $table->timestamp('invoice_generated_at')->nullable();
            $table->enum('payment_status', ['belum_lunas', 'dp', 'lunas'])->default('belum_lunas');
            $table->string('payment_method')->nullable();
            $table->unsignedBigInteger('nominal_dp')->default(0);
            $table->date('payment_date')->nullable();
            $table->unsignedBigInteger('ongkos_kirim')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['invoice_number']);
            $table->dropColumn([
                'invoice_number',
                'invoice_generated_at',
                'payment_status',
                'payment_method',
                'nominal_dp',
                'payment_date',
                'ongkos_kirim',
            ]);
        });
    }
};
