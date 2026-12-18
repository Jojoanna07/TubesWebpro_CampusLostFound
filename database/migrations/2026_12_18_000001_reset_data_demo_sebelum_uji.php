<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Sekali jalan saat deploy (18 Des 2026): kembalikan data web live ke data demo awal
 * sebelum dicoba asprak/asdos. Database yang masih kosong (instalasi baru, tes) dilewati.
 * Untuk reset lagi nanti cukup jalankan: php artisan app:reset-demo
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || ! DB::table('users')->exists()) {
            return;
        }

        Artisan::call('app:reset-demo', ['--force' => true]);
    }

    public function down(): void
    {
        // Data yang sudah dihapus tidak bisa dikembalikan.
    }
};
