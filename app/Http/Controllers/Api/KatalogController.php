<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** GET /api/katalog — data katalog publik untuk dirender di browser (client-side rendering). */
class KatalogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'nama' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', Rule::in(Item::KATEGORI)],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in([Item::JENIS_HILANG, Item::JENIS_DITEMUKAN])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $items = Item::publik()
            ->filter($filters)
            ->latest('tanggal')->latest('id')
            ->paginate(12)
            ->withQueryString();

        // Jumlah per jenis (untuk chip "Semua / Ditemukan / Hilang"), memakai filter lain kecuali jenis.
        $tanpaJenis = collect($filters)->except(['status', 'page'])->all();
        $perJenis = Item::publik()->filter($tanpaJenis)
            ->selectRaw('jenis, count(*) as jumlah')->groupBy('jenis')->pluck('jumlah', 'jenis');

        return ItemResource::collection($items)
            ->additional(['meta' => [
                'total_publik' => Item::publik()->count(),
                'jumlah' => [
                    'semua' => (int) $perJenis->sum(),
                    'ditemukan' => (int) ($perJenis['ditemukan'] ?? 0),
                    'hilang' => (int) ($perJenis['hilang'] ?? 0),
                ],
            ]]);
    }
}
