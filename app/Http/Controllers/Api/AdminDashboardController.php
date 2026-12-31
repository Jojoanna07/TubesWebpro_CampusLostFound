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

        return response()->json([
            'stats' => [
                ['label' => 'Laporan menunggu', 'url' => route('admin.barang.index', ['status' => Item::STATUS_MENUNGGU]), 'value' => Item::where('status', Item::STATUS_MENUNGGU)->count()],
                ['label' => 'Klaim menunggu', 'url' => '#klaim', 'value' => Claim::where('status', Claim::STATUS_MENUNGGU)->count()],
                ['label' => 'Di katalog', 'url' => route('admin.barang.index', ['status' => Item::STATUS_TERVERIFIKASI]), 'value' => Item::where('status', Item::STATUS_TERVERIFIKASI)->count()],
                ['label' => 'Selesai', 'url' => route('admin.barang.index', ['status' => Item::STATUS_DIKEMBALIKAN]), 'value' => Item::where('status', Item::STATUS_DIKEMBALIKAN)->count()],
            ],
            'pending' => $pending->map(fn (Item $i) => AdminBarangController::baris($i)),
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
