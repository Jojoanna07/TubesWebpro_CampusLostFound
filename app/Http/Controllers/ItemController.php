<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    /**
     * Katalog publik. Halaman ini hanya "kerangka"; daftar barang diambil dari
     * GET /api/katalog dan dirender di browser (resources/js/pages/katalog.js).
     */
    public function index(): View
    {
        return view('items.index', [
            'kategori' => Item::KATEGORI,
            'lokasi' => Item::publik()->distinct()->orderBy('lokasi')->pluck('lokasi'),
        ]);
    }

    public function show(Request $request, Item $item): View
    {
        $user = $request->user();

        // Laporan yang belum/tidak lolos verifikasi hanya boleh dilihat pemilik dan admin.
        abort_unless(
            $item->isPublik() || ($user && ($user->isAdmin() || $user->id === $item->user_id)),
            404
        );

        $sudahMengklaim = $user && ! $user->isAdmin()
            && $item->claims()->where('user_id', $user->id)
                ->whereIn('status', ['menunggu', 'disetujui'])->exists();

        return view('items.show', [
            'item' => $item,
            'bisaKlaim' => $item->bisaDiklaim()
                && $user?->role === 'mahasiswa'
                && $user->id !== $item->user_id
                && ! $sudahMengklaim,
            'sudahMengklaim' => $sudahMengklaim,
            // Untuk panel admin: barang yang sudah dijanjikan ke pengklaim tidak bisa langsung diturunkan.
            'menungguDiambil' => $user?->isAdmin() && $item->claims()
                ->where('status', 'disetujui')->whereNull('dikembalikan_at')->exists(),
            'klaimMenunggu' => $user?->isAdmin() ? $item->claims()->where('status', 'menunggu')->count() : 0,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in([Item::JENIS_HILANG, Item::JENIS_DITEMUKAN])],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(Item::KATEGORI)],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'lokasi' => ['required', 'string', 'max:150'],
            'posisi_barang' => ['nullable', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'ciri_rahasia' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['jenis'] !== Item::JENIS_DITEMUKAN) {
            $data['posisi_barang'] = null;
        }

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('barang', 'public');
        }

        $item = $request->user()->items()->create($data + ['status' => Item::STATUS_MENUNGGU]);

        // Semua admin dapat notifikasi (masing-masing tersimpan untuk akun admin itu sendiri).
        Notification::send(User::admins(), StatusUpdated::laporanBaru($item));

        return redirect()->route('status.index')
            ->with('status', 'Laporan terkirim dan menunggu verifikasi admin.');
    }

    /** "Status Laporan": daftar diambil dari GET /api/laporan-saya (client-side rendering). */
    public function status(): View
    {
        return view('reports.status');
    }
}
