<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Kembalikan isi web ke data demo awal (DatabaseSeeder):
 * semua akun, laporan, klaim, notifikasi, dan foto unggahan dihapus, lalu data demo dibuat lagi.
 * Dipakai sebelum web dicoba asprak/asdos/dosen.
 */
class ResetDemo extends Command
{
    protected $signature = 'app:reset-demo {--force : Jalankan tanpa konfirmasi (mis. di server)}';

    protected $description = 'Hapus semua data lalu isi ulang dengan data demo awal';

    /** Urutan aman: anak dulu, baru induk. */
    private const TABEL = ['notifications', 'pesan_kontak', 'claims', 'items', 'sessions', 'password_reset_tokens', 'users'];

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Semua data akan dihapus dan diganti data demo. Lanjut?')) {
            return self::FAILURE;
        }

        Schema::disableForeignKeyConstraints();
        foreach (self::TABEL as $tabel) {
            if (Schema::hasTable($tabel)) {
                DB::table($tabel)->truncate();
            }
        }
        Schema::enableForeignKeyConstraints();

        Storage::disk('public')->deleteDirectory('barang');
        Storage::disk('local')->deleteDirectory('bukti-klaim');

        $this->call('db:seed', ['--force' => true]);
        $this->info('Data kembali ke data demo awal.');

        return self::SUCCESS;
    }
}
