<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('fulfillment_method')->nullable();
            $table->string('courier_name')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('status')->default('menunggu_dp')->change();
        });
    }

    public function down(): void
    {
        DB::table('orders')->where('status', 'dikirim')->update(['status' => 'siap_diambil']);

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', [
                'menunggu_dp',
                'diproses',
                'siap_diambil',
                'selesai',
                'dibatalkan',
            ])->default('menunggu_dp')->change();
            $table->dropColumn(['fulfillment_method', 'courier_name', 'tracking_number']);
        });
    }
};
