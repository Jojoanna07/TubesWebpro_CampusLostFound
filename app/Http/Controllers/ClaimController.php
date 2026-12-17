<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClaimController extends Controller
{
    /** "Klaim Saya": daftar diambil dari GET /api/klaim-saya (client-side rendering). */
    public function index(): View
    {
        return view('claims.index');
    }

    public function create(Request $request, Item $item): View|RedirectResponse
    {
        if ($blocked = $this->blockReason($request, $item)) {
            return redirect()->route('katalog.show', $item)->with('error', $blocked);
        }

        return view('claims.create', compact('item'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'nama_pemilik' => ['required', 'string', 'max:100'],
            'bukti_teks' => ['required', 'string', 'max:1000'],
            'kontak' => ['required', 'string', 'max:100'],
            'bukti_foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $item = Item::findOrFail($data['item_id']);

        if ($blocked = $this->blockReason($request, $item)) {
            return redirect()->route('katalog.show', $item)->with('error', $blocked);
        }

        // Bukti kepemilikan disimpan di disk privat (bukan /storage publik).
        $path = $request->file('bukti_foto')?->store('bukti-klaim', 'local');

        $claim = $item->claims()->create([
            'user_id' => $request->user()->id,
            'nama_pemilik' => $data['nama_pemilik'],
            'bukti_teks' => $data['bukti_teks'],
            'kontak' => $data['kontak'],
            'bukti_foto' => $path,
            'status' => Claim::STATUS_MENUNGGU,
        ]);

        Notification::send(User::admins(), StatusUpdated::klaimBaru($claim->load('item', 'pengklaim')));

        return redirect()->route('klaim.index')
            ->with('status', 'Klaim berhasil diajukan dan sedang ditinjau admin.');
    }

    /** Alasan klaim tidak boleh diajukan, atau null jika boleh. */
    private function blockReason(Request $request, Item $item): ?string
    {
        if (! $item->bisaDiklaim()) {
            return 'Barang ini tidak bisa diklaim.';
        }
        if ($item->user_id === $request->user()->id) {
            return 'Kamu tidak bisa mengklaim barang yang kamu laporkan sendiri.';
        }
        $sudah = $item->claims()->where('user_id', $request->user()->id)
            ->whereIn('status', [Claim::STATUS_MENUNGGU, Claim::STATUS_DISETUJUI])->exists();

        return $sudah ? 'Kamu sudah mengajukan klaim untuk barang ini.' : null;
    }
}
