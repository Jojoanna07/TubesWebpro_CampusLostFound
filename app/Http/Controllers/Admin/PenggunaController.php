<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LupaPasswordController;
use App\Models\Claim;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Kelola Pengguna: lihat semua akun dan perannya, ubah peran, buat link reset password, hapus akun. */
class PenggunaController extends Controller
{
    /** Kerangka halaman; isi diambil dari GET /api/admin/pengguna (client-side rendering). */
    public function index(): View
    {
        return view('admin.pengguna');
    }

    /** Buat link password baru. Token hanya ada di jawaban ini; di database tersimpan hash-nya. */
    public function linkReset(User $user): JsonResponse
    {
        $link = LupaPasswordController::link($user);
        $user->forceFill(['reset_diminta_at' => null])->save();

        return response()->json([
            'message' => "Link password baru untuk {$user->name} sudah dibuat. Kirim ke kontak yang terdaftar.",
            'link' => $link,
            'berlaku' => LupaPasswordController::masaBerlaku(),
        ]);
    }

    /**
     * Jadikan admin / kembalikan jadi mahasiswa. Dengan dua admin, admin yang lupa password
     * bisa dibantu admin lainnya. Peran sendiri tidak bisa diubah, jadi selalu ada minimal satu admin.
     */
    public function ubahPeran(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in([User::ROLE_MAHASISWA, User::ROLE_ADMIN])]]);

        if ($user->is($request->user())) {
            return $this->respond($request, 'Kamu tidak bisa mengubah peranmu sendiri.', false);
        }
        // Admin tidak boleh memverifikasi laporan atau klaimnya sendiri.
        if ($data['role'] === User::ROLE_ADMIN && ($user->items()->exists() || $user->claims()->exists())) {
            return $this->respond($request, 'Akun ini sudah punya laporan atau klaim. Pakai akun baru untuk admin.', false);
        }

        $user->forceFill(['role' => $data['role']])->save();

        return $this->respond($request, $user->isAdmin() ? "{$user->name} sekarang admin." : "{$user->name} sekarang mahasiswa.");
    }

    /**
     * Hapus akun beserta laporan, klaim, foto, dan notifikasinya.
     * Ditolak kalau akun masih terlibat serah terima yang belum selesai.
     */
    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->is($request->user())) {
            return $this->respond($request, 'Kamu tidak bisa menghapus akunmu sendiri.', false);
        }

        [$error, $klaimBatal, $fotoBarang, $fotoBukti] = DB::transaction(function () use ($user) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            // Klaim milik user ini + klaim orang lain atas barang yang dilaporkan user ini.
            $klaim = Claim::with(['item', 'pengklaim'])
                ->where(fn ($q) => $q->where('user_id', $user->id)
                    ->orWhereHas('item', fn ($q) => $q->where('user_id', $user->id)))
                ->lockForUpdate()->get();

            if ($klaim->contains(fn (Claim $c) => $c->status === Claim::STATUS_DISETUJUI && ! $c->dikembalikan_at)) {
                return ['Akun ini masih punya serah terima barang yang belum selesai. Selesaikan atau tolak klaimnya dulu di dashboard.', collect(), [], []];
            }

            $batal = $klaim->filter(fn (Claim $c) => $c->status === Claim::STATUS_MENUNGGU && $c->user_id !== $user->id);
            $fotoBarang = $user->items()->whereNotNull('foto')->pluck('foto')->all();
            $fotoBukti = $klaim->pluck('bukti_foto')->filter()->values()->all();

            $user->notifications()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete(); // laporan dan klaim ikut terhapus (cascadeOnDelete)

            return [null, $batal, $fotoBarang, $fotoBukti];
        });

        if ($error) {
            return $this->respond($request, $error, false);
        }

        Storage::disk('public')->delete($fotoBarang);
        Storage::disk('local')->delete($fotoBukti);
        foreach ($klaimBatal as $claim) {
            $claim->pengklaim->notify(StatusUpdated::klaimDibatalkan($claim->item->nama));
        }

        return $this->respond($request, "Akun {$user->name} dihapus.");
    }
}
