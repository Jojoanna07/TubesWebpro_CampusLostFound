<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use App\Notifications\StatusUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimReviewController extends Controller
{
    private const ALASAN_SUDAH_DIKEMBALIKAN = 'Barang sudah dikembalikan kepada pemiliknya.';

    /** Aturan validasi info serah terima (lokasi/jadwal wajib, kontak/catatan opsional). */
    private const ATURAN_PENGAMBILAN = [
        'lokasi_pengambilan' => ['required', 'string', 'max:150'],
        'jadwal_pengambilan' => ['required', 'string', 'max:100'],
        'kontak_pengambilan' => ['nullable', 'string', 'max:100'],
        'catatan_pengambilan' => ['nullable', 'string', 'max:500'],
    ];

    public function approve(Request $request, Claim $claim): JsonResponse|RedirectResponse
    {
        $ambil = $request->validate(self::ATURAN_PENGAMBILAN, [
            'lokasi_pengambilan.required' => 'Isi lokasi pengambilan barang (mis. TULT lantai 6, ruang 6.04).',
            'jadwal_pengambilan.required' => 'Isi jadwal pengambilan (mis. Senin–Jumat 09.00–15.00).',
        ]);

        // Notifikasi dikirim SETELAH transaksi selesai, supaya tidak terkirim kalau proses gagal.
        [$error, $locked] = DB::transaction(function () use ($claim, $ambil) {
            $locked = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Claim::STATUS_MENUNGGU) {
                return ['Klaim ini sudah diproses.', null];
            }

            // Kunci baris barang supaya dua admin tidak bisa menyetujui dua klaim berbeda
            // untuk barang yang sama secara bersamaan.
            Item::whereKey($locked->item_id)->lockForUpdate()->first();

            // Satu barang hanya boleh punya satu klaim yang disetujui.
            $ada = Claim::where('item_id', $locked->item_id)
                ->where('status', Claim::STATUS_DISETUJUI)->exists();
            if ($ada) {
                return ['Barang ini sudah punya klaim yang disetujui.', null];
            }

            $locked->update(['status' => Claim::STATUS_DISETUJUI, 'alasan_penolakan' => null] + $ambil);

            return [null, $locked];
        });

        if ($error) {
            return $this->respond($request, $error, false);
        }

        $locked->loadMissing('item.pelapor', 'pengklaim');
        $locked->pengklaim->notify(StatusUpdated::klaimDisetujui($locked));
        if ($locked->item->jenis === Item::JENIS_DITEMUKAN) {
            $locked->item->pelapor->notify(StatusUpdated::temuanDiklaim($locked));
        }

        return $this->respond($request, 'Klaim disetujui. Info pengambilan sudah dikirim ke pengklaim.');
    }

    /** Ubah info serah terima untuk klaim yang sudah disetujui tapi barangnya belum diambil. */
    public function updatePickup(Request $request, Claim $claim): JsonResponse|RedirectResponse
    {
        $ambil = $request->validate(self::ATURAN_PENGAMBILAN);

        if ($claim->status !== Claim::STATUS_DISETUJUI || $claim->dikembalikan_at) {
            return $this->respond($request, 'Info pengambilan hanya bisa diubah untuk klaim yang disetujui.', false);
        }

        $claim->update($ambil);
        $claim->loadMissing('item', 'pengklaim');
        $claim->pengklaim->notify(StatusUpdated::pengambilanDiubah($claim));

        return $this->respond($request, 'Info pengambilan diperbarui dan dikirim ke pengklaim.');
    }

    public function reject(Request $request, Claim $claim): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']]);

        // Klaim yang masih menunggu, atau yang sudah disetujui tapi barangnya belum diambil
        // (mis. salah setuju / pengklaim tidak datang), boleh ditolak. Kalau tidak, barang
        // akan "macet": klaim lain tidak bisa disetujui selama ada klaim disetujui.
        $bisaDitolak = $claim->status === Claim::STATUS_MENUNGGU
            || ($claim->status === Claim::STATUS_DISETUJUI && ! $claim->dikembalikan_at);

        if (! $bisaDitolak) {
            return $this->respond($request, 'Klaim ini sudah diproses.', false);
        }

        $claim->update(['status' => Claim::STATUS_DITOLAK, 'alasan_penolakan' => $data['alasan']]);

        $claim->loadMissing('item', 'pengklaim');
        $claim->pengklaim->notify(StatusUpdated::klaimDitolak($claim, $data['alasan']));

        return $this->respond($request, 'Klaim ditolak.');
    }

    /** Konfirmasi barang sudah diambil pemiliknya. */
    public function markReturned(Request $request, Claim $claim): JsonResponse|RedirectResponse
    {
        [$error, $locked, $otherClaims] = DB::transaction(function () use ($claim) {
            $locked = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Claim::STATUS_DISETUJUI || $locked->dikembalikan_at) {
                return ['Hanya klaim yang disetujui yang bisa dikonfirmasi pengembaliannya.', null, collect()];
            }

            $locked->update(['dikembalikan_at' => now()]);
            $locked->item()->update(['status' => Item::STATUS_DIKEMBALIKAN]);

            // Klaim lain yang masih menunggu untuk barang ini otomatis ditolak.
            $others = Claim::with(['item', 'pengklaim'])
                ->where('item_id', $locked->item_id)
                ->where('status', Claim::STATUS_MENUNGGU)
                ->get();

            if ($others->isNotEmpty()) {
                Claim::whereIn('id', $others->modelKeys())->update([
                    'status' => Claim::STATUS_DITOLAK,
                    'alasan_penolakan' => self::ALASAN_SUDAH_DIKEMBALIKAN,
                ]);
            }

            return [null, $locked, $others];
        });

        if ($error) {
            return $this->respond($request, $error, false);
        }

        $locked->loadMissing('item.pelapor', 'pengklaim');
        $locked->pengklaim->notify(StatusUpdated::barangDikembalikan($locked));
        if ($locked->item->jenis === Item::JENIS_DITEMUKAN) {
            $locked->item->pelapor->notify(StatusUpdated::temuanDikembalikan($locked));
        }

        // Pengklaim lain yang otomatis ditolak juga perlu tahu.
        foreach ($otherClaims as $other) {
            $other->pengklaim->notify(StatusUpdated::klaimDitolak($other, self::ALASAN_SUDAH_DIKEMBALIKAN));
        }

        return $this->respond($request, 'Pengembalian barang dikonfirmasi.');
    }

    /** Foto bukti kepemilikan (disk privat) — hanya admin. */
    public function proof(Claim $claim): StreamedResponse
    {
        abort_unless($claim->bukti_foto && Storage::disk('local')->exists($claim->bukti_foto), 404);

        return Storage::disk('local')->response($claim->bukti_foto);
    }
}
