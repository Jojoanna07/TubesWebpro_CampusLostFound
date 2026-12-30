<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Data demo. Login: admin@campus.test / mahasiswa@campus.test, password: "password". */
    public function run(): void
    {
        // Seeder jalan di setiap deploy: jangan sampai akun demo yang sudah dihapus dari web live dibuat lagi.
        if (User::exists()) {
            return;
        }

        $admin = User::factory()->admin()->create(['name' => 'Admin Kampus', 'email' => 'admin@campus.test']);
        $mhs = User::factory()->create(['name' => 'Mahasiswa Demo', 'nim' => '2210001', 'email' => 'mahasiswa@campus.test']);
        $lain = User::factory()->create(['name' => 'Sari', 'nim' => '2210045', 'email' => 'sari@campus.test']);

        // Data yang sebelumnya dummy di routes/web.php — tampil di katalog.
        $terverifikasi = [
            ['ditemukan', 'Kartu Mahasiswa', 'Dokumen atau Kartu', 'Area Kantin', '2026-10-21', 'Kartu mahasiswa ditemukan di meja area kantin.'],
            ['ditemukan', 'Payung Biru', 'Barang Pribadi', 'Gedung Fakultas Informatika', '2026-10-18', 'Payung lipat warna biru tua.'],
            ['ditemukan', 'Botol Minum Hijau', 'Barang Pribadi', 'Perpustakaan', '2026-10-15', 'Botol minum hijau, tertinggal di rak baca.'],
            ['hilang', 'Dompet Hitam', 'Barang Pribadi', 'Perpustakaan', '2026-10-22', 'Dompet kulit hitam, hilang di sekitar perpustakaan.'],
            ['ditemukan', 'Tas Hitam', 'Barang Pribadi', 'Gedung Fakultas Informatika', '2026-10-17', 'Tas ransel hitam tanpa nama.'],
        ];
        foreach ($terverifikasi as [$jenis, $nama, $kat, $lokasi, $tgl, $desk]) {
            Item::create([
                'user_id' => $lain->id, 'jenis' => $jenis, 'nama' => $nama, 'kategori' => $kat,
                'lokasi' => $lokasi, 'tanggal' => $tgl, 'deskripsi' => $desk,
                'ciri_rahasia' => 'Ciri rahasia contoh untuk '.$nama, 'status' => Item::STATUS_TERVERIFIKASI,
            ]);
        }

        // Dua laporan masih menunggu supaya dashboard admin ada isinya.
        Item::create([
            'user_id' => $mhs->id, 'jenis' => 'hilang', 'nama' => 'Charger Labtop', 'kategori' => 'Elektronik',
            'lokasi' => 'Ruang Kelas', 'tanggal' => '2026-10-23', 'deskripsi' => 'Charger laptop 65W, kabel agak kusut.',
            'ciri_rahasia' => 'Ada stiker kuning di kabel', 'status' => Item::STATUS_MENUNGGU,
        ]);
        Item::create([
            'user_id' => $lain->id, 'jenis' => 'ditemukan', 'nama' => 'Jaket Abu', 'kategori' => 'Aksesoris',
            'lokasi' => 'Gedung Kuliah Umum', 'tanggal' => '2026-10-20', 'deskripsi' => 'Jaket abu ukuran L.',
            'ciri_rahasia' => 'Label nama di kerah', 'status' => Item::STATUS_MENUNGGU,
        ]);
    }
}
