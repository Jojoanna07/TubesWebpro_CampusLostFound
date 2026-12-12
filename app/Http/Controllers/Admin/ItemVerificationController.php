<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Notifications\StatusUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ItemVerificationController extends Controller
{
    public function verify(Request $request, Item $item): JsonResponse|RedirectResponse
    {
        if ($item->status !== Item::STATUS_MENUNGGU) {
            return $this->respond($request, 'Laporan ini sudah diproses.', false);
        }

        $item->update(['status' => Item::STATUS_TERVERIFIKASI, 'alasan_penolakan' => null]);

        $item->pelapor->notify(StatusUpdated::laporanDiverifikasi($item));

        return $this->respond($request, "Laporan \"{$item->nama}\" diverifikasi.");
    }

    public function reject(Request $request, Item $item): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']]);

        if ($item->status !== Item::STATUS_MENUNGGU) {
            return $this->respond($request, 'Laporan ini sudah diproses.', false);
        }

        $item->update(['status' => Item::STATUS_DITOLAK, 'alasan_penolakan' => $data['alasan']]);

        $item->pelapor->notify(StatusUpdated::laporanDitolak($item, $data['alasan']));

        return $this->respond($request, "Laporan \"{$item->nama}\" ditolak.");
    }
}
