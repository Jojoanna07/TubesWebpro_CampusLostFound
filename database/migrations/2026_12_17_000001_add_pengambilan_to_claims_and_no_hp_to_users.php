<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Serah terima barang setelah klaim disetujui:
 * admin menentukan lokasi, jadwal, dan kontak pengambilan, sehingga pengklaim
 * tidak perlu bertemu langsung dengan penemu (barang dititipkan ke admin/pos).
 * Nomor HP (opsional) di akun dipakai sebagai kontak cadangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->string('lokasi_pengambilan', 150)->nullable()->after('alasan_penolakan');
            $table->string('jadwal_pengambilan', 100)->nullable()->after('lokasi_pengambilan');
            $table->string('kontak_pengambilan', 100)->nullable()->after('jadwal_pengambilan');
            $table->text('catatan_pengambilan')->nullable()->after('kontak_pengambilan');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('no_hp', 20)->nullable()->after('nim');
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn(['lokasi_pengambilan', 'jadwal_pengambilan', 'kontak_pengambilan', 'catatan_pengambilan']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('no_hp');
        });
    }
};
