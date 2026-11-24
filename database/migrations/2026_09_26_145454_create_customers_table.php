<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('instansi_komunitas', 100)->default('Umum');
            $table->string('email', 100)->unique();
            $table->string('nomor_telepon', 20);
            $table->text('alamat');
            $table->enum('tier', ['reguler', 'komunitas'])->default('reguler');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
