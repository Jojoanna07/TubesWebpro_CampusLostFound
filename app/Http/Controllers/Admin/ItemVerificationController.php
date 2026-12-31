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

    /**
     * Turunkan laporan yang sudah tampil di katalog (mis. salah verifikasi, barang ternyata
     * bukan barang hilang, atau data tidak pantas). Laporan TIDAK dihapus: pelapor dan admin
     * masih bisa melihatnya, dan admin bisa menampilkannya lagi.
     */
    public function takedown(Request $request, Item $item): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']], [
            'alasan.required' => 'Tulis alasan menurunkan barang ini. Alasannya dikirim ke pelapor.',
        ]);

        [$error, $ditolak] = DB::transaction(function () use ($item, $data) {
            $locked = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if (! $locked->bisaDiturunkan()) {
                return ['Barang ini sedang tidak tampil di katalog.', collect()];
            }

            // Barang yang sudah dijanjikan ke pengklaim jangan diturunkan diam-diam.
            $menungguDiambil = $locked->claims()->where('status', Claim::STATUS_DISETUJUI)
                ->whereNull('dikembalikan_at')->exists();
            if ($menungguDiambil) {
                return ['Barang ini sedang menunggu diambil pemiliknya. Tolak klaim yang disetujui atau konfirmasi pengembaliannya dulu.', collect()];
            }

            $locked->update(['status' => Item::STATUS_DITURUNKAN, 'alasan_penolakan' => $data['alasan']]);

            // Klaim yang masih menunggu untuk barang ini otomatis ditolak.
            $menunggu = Claim::with(['item', 'pengklaim'])->where('item_id', $locked->id)
                ->where('status', Claim::STATUS_MENUNGGU)->get();
            if ($menunggu->isNotEmpty()) {
                Claim::whereIn('id', $menunggu->modelKeys())->update([
                    'status' => Claim::STATUS_DITOLAK,
                    'alasan_penolakan' => self::alasanKlaim($data['alasan']),
                ]);
            }

            return [null, $menunggu];
        });

        if ($error) {
            return $this->respond($request, $error, false);
        }

        $item->refresh();
        $item->pelapor->notify(StatusUpdated::laporanDiturunkan($item, $data['alasan']));
        foreach ($ditolak as $claim) {
            $claim->pengklaim->notify(StatusUpdated::klaimDitolak($claim, self::alasanKlaim($data['alasan'])));
        }

        $pesan = "\"{$item->nama}\" diturunkan dari katalog.";
        if ($ditolak->isNotEmpty()) {
            $pesan .= " {$ditolak->count()} klaim yang menunggu otomatis ditolak.";
        }

        return $this->respond($request, $pesan);
    }

    /** Naikkan ke katalog: laporan yang sebelumnya diturunkan, atau yang terlanjur ditolak. */
    public function republish(Request $request, Item $item): JsonResponse|RedirectResponse
    {
        if (! $item->bisaDinaikkan()) {
            return $this->respond($request, 'Barang ini tidak sedang diturunkan atau ditolak.', false);
        }
        $ditolak = $item->status === Item::STATUS_DITOLAK;

        // Kalau barangnya sudah pernah diserahkan ke pemilik, kembali ke status "Selesai".
        $sudahKembali = $item->claims()->whereNotNull('dikembalikan_at')->exists();
        $item->update([
            'status' => $sudahKembali ? Item::STATUS_DIKEMBALIKAN : Item::STATUS_TERVERIFIKASI,
            'alasan_penolakan' => null,
        ]);

        $item->pelapor->notify($ditolak ? StatusUpdated::laporanDiverifikasi($item) : StatusUpdated::laporanDitampilkanLagi($item));

        return $this->respond($request, "\"{$item->nama}\" sekarang tampil di katalog.");
    }

    private static function alasanKlaim(string $alasan): string
    {
        return "Barang diturunkan dari katalog oleh admin. Alasan: {$alasan}";
    }
}
