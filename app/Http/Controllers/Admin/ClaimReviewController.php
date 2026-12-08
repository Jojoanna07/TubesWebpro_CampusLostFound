<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimReviewController extends Controller
{
    public function approve(Request $request, Claim $claim): JsonResponse|RedirectResponse
    {
        return DB::transaction(function () use ($request, $claim) {
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($claim->status !== Claim::STATUS_MENUNGGU) {
                return $this->respond($request, 'Klaim ini sudah diproses.', false);
            }
            // Satu barang hanya boleh punya satu klaim yang disetujui.
            $ada = Claim::where('item_id', $claim->item_id)
                ->where('status', Claim::STATUS_DISETUJUI)->exists();
            if ($ada) {
                return $this->respond($request, 'Barang ini sudah punya klaim yang disetujui.', false);
            }

            $claim->update(['status' => Claim::STATUS_DISETUJUI, 'alasan_penolakan' => null]);

            return $this->respond($request, 'Klaim disetujui. Hubungi pengklaim untuk pengambilan barang.');
        });
    }

    public function reject(Request $request, Claim $claim): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']]);

        if ($claim->status !== Claim::STATUS_MENUNGGU) {
            return $this->respond($request, 'Klaim ini sudah diproses.', false);
        }

        $claim->update(['status' => Claim::STATUS_DITOLAK, 'alasan_penolakan' => $data['alasan']]);

        return $this->respond($request, 'Klaim ditolak.');
    }

    /** Konfirmasi barang sudah diambil pemiliknya. */
    public function markReturned(Request $request, Claim $claim): JsonResponse|RedirectResponse
    {
        return DB::transaction(function () use ($request, $claim) {
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($claim->status !== Claim::STATUS_DISETUJUI || $claim->dikembalikan_at) {
                return $this->respond($request, 'Hanya klaim yang disetujui yang bisa dikonfirmasi pengembaliannya.', false);
            }

            $claim->update(['dikembalikan_at' => now()]);
            $claim->item()->update(['status' => Item::STATUS_DIKEMBALIKAN]);

            // Klaim lain yang masih menunggu untuk barang ini otomatis ditolak.
            Claim::where('item_id', $claim->item_id)
                ->where('status', Claim::STATUS_MENUNGGU)
                ->update([
                    'status' => Claim::STATUS_DITOLAK,
                    'alasan_penolakan' => 'Barang sudah dikembalikan kepada pemiliknya.',
                ]);

            return $this->respond($request, 'Pengembalian barang dikonfirmasi.');
        });
    }

    /** Foto bukti kepemilikan (disk privat) — hanya admin. */
    public function proof(Claim $claim): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($claim->bukti_foto), 404);

        return Storage::disk('local')->response($claim->bukti_foto);
    }
}
