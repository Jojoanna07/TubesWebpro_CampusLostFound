<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('bukti_teks');
            $table->string('bukti_foto');                // path di disk privat "local"
            $table->string('status', 20)->default('menunggu'); // menunggu | disetujui | ditolak
            $table->text('alasan_penolakan')->nullable();
            $table->timestamp('dikembalikan_at')->nullable();
            $table->timestamps();

            $table->index(['item_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
