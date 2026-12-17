<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dashboard mahasiswa: ringkasan milik user yang login + barang yang baru ditemukan. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'stats' => [
                ['file', $user->items()->count(), 'Laporan saya'],
                ['clock', $user->claims()->whereIn('status', [Claim::STATUS_MENUNGGU, Claim::STATUS_DISETUJUI])
                    ->whereNull('dikembalikan_at')->count(), 'Klaim diproses'],
                ['check', $user->items()->where('status', Item::STATUS_DIKEMBALIKAN)->count()
                    + $user->claims()->whereNotNull('dikembalikan_at')->count(), 'Selesai dikembalikan'],
            ],
            // Klaim disetujui yang barangnya belum diambil: tampilkan info pengambilan di paling atas.
            'siapDiambil' => $user->claims()->with('item')->where('status', Claim::STATUS_DISETUJUI)
                ->whereNull('dikembalikan_at')->latest()->get(),
            'baru' => Item::where('status', Item::STATUS_TERVERIFIKASI)->where('jenis', Item::JENIS_DITEMUKAN)
                ->latest()->latest('id')->limit(3)->get(),
        ]);
    }
}
