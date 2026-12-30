<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** GET /api/admin/pengguna — semua akun untuk halaman Kelola Pengguna. */
class PenggunaController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        // Yang minta reset password di paling atas, lalu yang paling baru daftar.
        $users = User::withCount(['items', 'claims'])
            ->orderByRaw('CASE WHEN reset_diminta_at IS NULL THEN 1 ELSE 0 END')
            ->latest()->latest('id')->get();

        return response()->json([
            'pengguna' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'email' => $u->email,
                'nim' => $u->nim,
                'no_hp' => $u->no_hp,
                'role' => $u->role,
                'laporan' => $u->items_count,
                'klaim' => $u->claims_count,
                'terdaftar' => self::waktu($u->created_at),
                'terakhir_login' => self::waktu($u->terakhir_login_at),
                'minta_reset' => (bool) $u->reset_diminta_at,
                'saya' => $u->is($request->user()),
                'reset_url' => route('admin.pengguna.link-reset', $u),
                'peran_url' => route('admin.pengguna.peran', $u),
                'hapus_url' => route('admin.pengguna.hapus', $u),
            ]),
        ]);
    }

    /** Disimpan dalam UTC, ditampilkan dalam WIB. */
    private static function waktu(?Carbon $waktu): ?string
    {
        return $waktu?->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i');
    }
}
