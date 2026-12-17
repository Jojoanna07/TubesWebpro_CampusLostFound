<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan dari desain baru (Figma):
 * - items.posisi_barang: untuk barang ditemukan, di mana barang disimpan sekarang
 *   (mis. "Dititipkan di pos satpam TULT"), membantu admin mengatur serah terima.
 * - claims.nama_pemilik + claims.kontak: form "Verifikasi kepemilikan".
 *   Foto bukti klaim sekarang opsional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('posisi_barang', 150)->nullable()->after('lokasi');
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->string('nama_pemilik', 100)->nullable()->after('user_id');
            $table->string('kontak', 100)->nullable()->after('bukti_teks');
            $table->string('bukti_foto')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('posisi_barang');
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn(['nama_pemilik', 'kontak']);
        });
    }
};
