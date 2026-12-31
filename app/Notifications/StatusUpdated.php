<?php

namespace App\Notifications;

use App\Models\Claim;
use App\Models\Item;
use App\Models\PesanKontak;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Notifikasi di dalam aplikasi (disimpan di tabel "notifications") saat status
 * laporan atau klaim milik mahasiswa berubah. Tidak memakai antrean: hanya
 * satu INSERT, jadi langsung tersimpan tanpa perlu `queue:work`.
 *
 * URL disimpan relatif (mis. "/klaim") supaya tidak rusak kalau APP_URL berubah.
 */
class StatusUpdated extends Notification
{
    public const TONE_SUKSES = 'sukses';
    public const TONE_GAGAL = 'gagal';
    public const TONE_INFO = 'info';

    public function __construct(
        public string $judul,
        public string $pesan,
        public string $url,
        public string $tone = self::TONE_INFO,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'url' => $this->url,
            'tone' => $this->tone,
        ];
    }

    /* ---------- Untuk pelapor ---------- */

    public static function laporanDiverifikasi(Item $item): self
    {
        return new self(
            'Laporan diverifikasi',
            "Laporan \"{$item->nama}\" sudah diverifikasi dan sekarang tampil di katalog.",
            route('katalog.show', $item, false),
            self::TONE_SUKSES,
        );
    }

    public static function laporanDitolak(Item $item, string $alasan): self
    {
        return new self(
            'Laporan ditolak',
            "Laporan \"{$item->nama}\" ditolak. Alasan: {$alasan}",
            route('status.index', [], false),
            self::TONE_GAGAL,
        );
    }

    public static function laporanDiturunkan(Item $item, string $alasan): self
    {
        return new self(
            'Laporan diturunkan dari katalog',
            "Laporan \"{$item->nama}\" diturunkan admin dan tidak tampil lagi di katalog. Alasan: {$alasan}",
            route('status.index', [], false),
            self::TONE_GAGAL,
        );
    }

    public static function laporanDitampilkanLagi(Item $item): self
    {
        return new self(
            'Laporan tampil lagi',
            "Laporan \"{$item->nama}\" sudah ditampilkan lagi di katalog oleh admin.",
            route('katalog.show', $item, false),
            self::TONE_SUKSES,
        );
    }

    /* ---------- Untuk pengklaim ---------- */

    public static function klaimDisetujui(Claim $claim): self
    {
        return new self(
            'Klaim disetujui',
            "Klaim kamu untuk \"{$claim->item->nama}\" disetujui. ".self::infoAmbil($claim),
            route('klaim.index', [], false),
            self::TONE_SUKSES,
        );
    }

    public static function pengambilanDiubah(Claim $claim): self
    {
        return new self(
            'Info pengambilan diperbarui',
            "Info pengambilan \"{$claim->item->nama}\" diubah admin. ".self::infoAmbil($claim),
            route('klaim.index', [], false),
            self::TONE_INFO,
        );
    }

    public static function klaimDitolak(Claim $claim, string $alasan): self
    {
        return new self(
            'Klaim ditolak',
            "Klaim kamu untuk \"{$claim->item->nama}\" ditolak. Alasan: {$alasan}",
            route('klaim.index', [], false),
            self::TONE_GAGAL,
        );
    }

    public static function barangDikembalikan(Claim $claim): self
    {
        return new self(
            'Barang sudah dikembalikan',
            "Pengambilan \"{$claim->item->nama}\" sudah dikonfirmasi admin. Terima kasih!",
            route('klaim.index', [], false),
            self::TONE_SUKSES,
        );
    }

    public static function klaimDibatalkan(string $namaBarang): self
    {
        return new self(
            'Klaim dibatalkan',
            "Klaim kamu untuk \"{$namaBarang}\" dibatalkan karena laporan barangnya sudah dihapus.",
            route('klaim.index', [], false),
            self::TONE_GAGAL,
        );
    }

    /* ---------- Untuk penemu (pelapor barang temuan) ---------- */

    public static function temuanDiklaim(Claim $claim): self
    {
        return new self(
            'Barang temuanmu akan diambil pemiliknya',
            "Klaim atas \"{$claim->item->nama}\" sudah disetujui admin. Kamu tidak perlu bertemu pemiliknya. "
                ."Kalau barang masih kamu simpan, titipkan ke {$claim->lokasi_pengambilan} sebelum {$claim->jadwal_pengambilan}.",
            route('status.index', [], false),
            self::TONE_INFO,
        );
    }

    public static function temuanDikembalikan(Claim $claim): self
    {
        return new self(
            'Barang temuanmu sudah kembali',
            "\"{$claim->item->nama}\" sudah diambil pemiliknya. Terima kasih sudah melapor!",
            route('status.index', [], false),
            self::TONE_SUKSES,
        );
    }

    /* ---------- Untuk admin ---------- */

    public static function laporanBaru(Item $item): self
    {
        $jenis = $item->jenis === Item::JENIS_HILANG ? 'barang hilang' : 'barang ditemukan';

        return new self(
            'Laporan baru menunggu verifikasi',
            "{$item->pelapor->name} melaporkan {$jenis}: \"{$item->nama}\" di {$item->lokasi}.",
            route('admin.dashboard', [], false).'#laporan',
            self::TONE_INFO,
        );
    }

    public static function klaimBaru(Claim $claim): self
    {
        return new self(
            'Klaim baru menunggu pemeriksaan',
            "{$claim->pengklaim->name} mengklaim \"{$claim->item->nama}\".",
            route('admin.dashboard', [], false).'#klaim',
            self::TONE_INFO,
        );
    }

    public static function resetDiminta(User $user): self
    {
        return new self(
            'Permintaan reset password',
            "{$user->name} ({$user->email}) lupa password. Buat link reset di halaman Kelola Pengguna.",
            route('admin.pengguna.index', [], false),
            self::TONE_INFO,
        );
    }

    public static function pesanBaru(PesanKontak $pesan): self
    {
        return new self(
            'Pesan baru dari '.$pesan->nama,
            "{$pesan->topik}: ".Str::limit($pesan->isi, 120),
            route('admin.pesan.index', [], false),
            self::TONE_INFO,
        );
    }

    /* ---------- Untuk pengirim pesan ---------- */

    public static function pesanDibalas(PesanKontak $pesan): self
    {
        return new self(
            'Admin membalas pesanmu',
            Str::limit((string) $pesan->balasan, 160),
            route('hubungi', [], false).'#pesanmu',
            self::TONE_SUKSES,
        );
    }

    private static function infoAmbil(Claim $claim): string
    {
        $teks = "Ambil di {$claim->lokasi_pengambilan}, {$claim->jadwal_pengambilan}.";
        if ($claim->kontak_pengambilan) {
            $teks .= " Kontak: {$claim->kontak_pengambilan}.";
        }

        return $teks.' Bawa KTM untuk verifikasi.';
    }
}
