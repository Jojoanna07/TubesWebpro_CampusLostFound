<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('jenis', 20);                 // hilang | ditemukan
            $table->string('nama', 100);
            $table->string('kategori', 50);
            $table->date('tanggal');
            $table->string('lokasi', 150);
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();          // path di disk "public"
            $table->text('ciri_rahasia')->nullable();    // hanya untuk admin
            $table->string('status', 20)->default('menunggu'); // menunggu | terverifikasi | ditolak | dikembalikan
            $table->text('alasan_penolakan')->nullable();
            $table->timestamps();

            $table->index(['status', 'jenis']);
            $table->index('kategori');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
