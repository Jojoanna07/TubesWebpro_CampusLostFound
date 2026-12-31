<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** GET /api/admin/barang?status=&cari=&page= — barang per status untuk halaman Kelola Barang. */
class AdminBarangController extends Controller
{
    public const STATUS = [
        Item::STATUS_MENUNGGU, Item::STATUS_TERVERIFIKASI, Item::STATUS_DIKEMBALIKAN, Item::STATUS_DITOLAK, Item::STATUS_DITURUNKAN,
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(self::STATUS)],
            'cari' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $status = $data['status'] ?? Item::STATUS_MENUNGGU;

        $cocok = fn () => Item::query()->when($data['cari'] ?? null, function ($q, $cari) {
            $pola = '%'.addcslashes($cari, '%_\\').'%';
            $q->where(fn ($q) => $q->where('nama', 'like', $pola)->orWhere('lokasi', 'like', $pola)->orWhere('kategori', 'like', $pola)
                ->orWhereHas('pelapor', fn ($q) => $q->where('name', 'like', $pola)->orWhere('nim', 'like', $pola)));
        });

        $jumlah = $cocok()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $query = $cocok()->with('pelapor')->where('status', $status)->withCount([
            'claims as klaim_menunggu' => fn ($q) => $q->where('status', Claim::STATUS_MENUNGGU),
            'claims as klaim_siap_diambil' => fn ($q) => $q->where('status', Claim::STATUS_DISETUJUI)->whereNull('dikembalikan_at'),
        ]);
        // Antrean verifikasi: yang paling lama menunggu dulu. Lainnya: yang terakhir berubah dulu.
        $status === Item::STATUS_MENUNGGU ? $query->oldest()->oldest('id') : $query->latest('updated_at')->latest('id');
        $items = $query->paginate(10);

        return response()->json([
            'data' => $items->getCollection()->map(fn (Item $i) => self::baris($i)),
            'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(), 'total' => $items->total()],
            'jumlah' => collect(self::STATUS)->mapWithKeys(fn ($s) => [$s => (int) ($jumlah[$s] ?? 0)]),
        ]);
    }

    /** Data satu barang untuk admin (dipakai juga oleh dashboard). */
    public static function baris(Item $i): array
    {
        return [
            'id' => $i->id,
            'nama' => $i->nama,
            'jenis' => $i->jenis,
            'status' => $i->status,
            'kategori' => $i->kategori,
            'lokasi' => $i->lokasi,
            'posisi_barang' => $i->posisi_barang,
            'tanggal_label' => $i->tanggal_label,
            'ikon' => $i->ikon,
            'tone' => $i->tone,
            'gambar_url' => $i->gambar_url,
            'pelapor' => $i->pelapor->nim ? "{$i->pelapor->name} ({$i->pelapor->nim})" : $i->pelapor->name,
            'ciri_rahasia' => $i->ciri_rahasia,
            'alasan' => $i->alasan_penolakan,
            'klaim_menunggu' => (int) $i->klaim_menunggu,
            'klaim_siap_diambil' => (int) $i->klaim_siap_diambil,
            'url' => route('katalog.show', $i),
            'verifikasi_url' => route('admin.laporan.verifikasi', $i),
            'tolak_url' => route('admin.laporan.tolak', $i),
            'turunkan_url' => route('admin.laporan.turunkan', $i),
            'tampilkan_url' => route('admin.laporan.tampilkan', $i),
        ];
    }
}
