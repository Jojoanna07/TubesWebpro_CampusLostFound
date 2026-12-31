<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pesan dari form "Hubungi Admin" (dari tamu atau mahasiswa yang login). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_kontak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = tamu
            $table->string('nama', 100);
            $table->string('email', 150);
            $table->string('topik', 50);
            $table->text('isi');
            $table->text('balasan')->nullable();
            $table->timestamp('selesai_at')->nullable()->index(); // sudah dibalas / ditandai selesai
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_kontak');
    }
};
