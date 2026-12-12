<?php

namespace App\Notifications;

use App\Models\Claim;
use App\Models\Item;
use Illuminate\Notifications\Notification;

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

    /* ---------- Untuk pengklaim ---------- */

    public static function klaimDisetujui(Claim $claim): self
    {
        return new self(
            'Klaim disetujui',
            "Klaim kamu untuk \"{$claim->item->nama}\" disetujui. Admin akan menghubungimu untuk pengambilan barang.",
            route('klaim.index', [], false),
            self::TONE_SUKSES,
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
}
