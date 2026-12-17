<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** GET /api/admin/dashboard — statistik + antrean verifikasi untuk dashboard admin. */
class AdminDashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $pending = Item::with('pelapor')->where('status', Item::STATUS_MENUNGGU)->oldest()->oldest('id')->get();

        // Klaim menunggu diperiksa + klaim disetujui yang belum dikonfirmasi pengembaliannya.
        $claims = Claim::with(['item', 'pengklaim'])
            ->whereIn('status', [Claim::STATUS_MENUNGGU, Claim::STATUS_DISETUJUI])
            ->whereNull('dikembalikan_at')
            ->oldest()->oldest('id')->get();

        // Barang yang tampil di katalog (bisa diturunkan) + yang sedang diturunkan (bisa ditampilkan lagi).
        $katalog = Item::with('pelapor')->withCount([
            'claims as klaim_menunggu' => fn ($q) => $q->where('status', Claim::STATUS_MENUNGGU),
            'claims as klaim_siap_diambil' => fn ($q) => $q->where('status', Claim::STATUS_DISETUJUI)->whereNull('dikembalikan_at'),
        ])
            ->whereIn('status', [Item::STATUS_TERVERIFIKASI, Item::STATUS_DIKEMBALIKAN, Item::STATUS_DITURUNKAN])
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [Item::STATUS_DITURUNKAN])
            ->latest('updated_at')->latest('id')->get();

        return response()->json([
            'stats' => [
                ['label' => 'Laporan menunggu', 'value' => Item::where('status', Item::STATUS_MENUNGGU)->count()],
                ['label' => 'Klaim menunggu', 'value' => Claim::where('status', Claim::STATUS_MENUNGGU)->count()],
                ['label' => 'Terverifikasi', 'value' => Item::where('status', Item::STATUS_TERVERIFIKASI)->count()],
                ['label' => 'Dikembalikan', 'value' => Item::where('status', Item::STATUS_DIKEMBALIKAN)->count()],
            ],
            'pending' => $pending->map(fn (Item $i) => [
                'id' => $i->id,
                'nama' => $i->nama,
                'jenis' => $i->jenis,
                'kategori' => $i->kategori,
                'lokasi' => $i->lokasi,
                'posisi_barang' => $i->posisi_barang,
                'ikon' => $i->ikon,
                'tone' => $i->tone,
                'gambar_url' => $i->gambar_url,
                'pelapor' => self::orang($i->pelapor),
                'ciri_rahasia' => $i->ciri_rahasia,
                'tanggal_label' => $i->tanggal_label,
                'url' => route('katalog.show', $i),
                'verifikasi_url' => route('admin.laporan.verifikasi', $i),
                'tolak_url' => route('admin.laporan.tolak', $i),
            ]),
            'katalog' => $katalog->map(fn (Item $i) => [
                'id' => $i->id,
                'nama' => $i->nama,
                'jenis' => $i->jenis,
                'status' => $i->status,
                'kategori' => $i->kategori,
                'lokasi' => $i->lokasi,
                'ikon' => $i->ikon,
                'tone' => $i->tone,
                'gambar_url' => $i->gambar_url,
                'pelapor' => self::orang($i->pelapor),
                'alasan' => $i->status === Item::STATUS_DITURUNKAN ? $i->alasan_penolakan : null,
                'klaim_menunggu' => $i->klaim_menunggu,
                'klaim_siap_diambil' => $i->klaim_siap_diambil,
                'url' => route('katalog.show', $i),
                'turunkan_url' => route('admin.laporan.turunkan', $i),
                'tampilkan_url' => route('admin.laporan.tampilkan', $i),
            ]),
            'claims' => $claims->map(fn (Claim $c) => [
                'id' => $c->id,
                'barang' => $c->item->nama,
                'nama' => $c->item->nama,
                'ikon' => $c->item->ikon,
                'tone' => $c->item->tone,
                'gambar_url' => $c->item->gambar_url,
                'posisi_barang' => $c->item->posisi_barang,
                'nama_pemilik' => $c->nama_pemilik,
                'kontak' => $c->kontak,
                'ada_foto' => (bool) $c->bukti_foto,
                'ciri_rahasia' => $c->item->ciri_rahasia,
                'pengklaim' => self::orang($c->pengklaim),
                'bukti_teks' => $c->bukti_teks,
                'bukti_url' => route('admin.klaim.bukti', $c),
                'status' => $c->status,
                'setujui_url' => route('admin.klaim.setujui', $c),
                'tolak_url' => route('admin.klaim.tolak', $c),
                'kembalikan_url' => route('admin.klaim.kembalikan', $c),
                'pengambilan' => $c->pengambilan(),
                'pengambilan_url' => route('admin.klaim.pengambilan', $c),
                'no_hp' => $c->pengklaim->no_hp,
            ]),
        ]);
    }

    private static function orang(User $u): string
    {
        return $u->nim ? "{$u->name} ({$u->nim})" : $u->name;
    }
}
