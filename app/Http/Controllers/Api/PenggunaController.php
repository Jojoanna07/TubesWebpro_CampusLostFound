<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/admin/pengguna — semua akun untuk halaman Kelola Pengguna. */
class PenggunaController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        // Yang minta reset password di paling atas, lalu urut nama.
        $users = User::withCount(['items', 'claims'])
            ->orderByRaw('CASE WHEN reset_diminta_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('name')->orderBy('id')->get();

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
                'terdaftar' => $u->created_at?->translatedFormat('j M Y'),
                'minta_reset' => (bool) $u->reset_diminta_at,
                'saya' => $u->is($request->user()),
                'reset_url' => route('admin.pengguna.link-reset', $u),
                'hapus_url' => route('admin.pengguna.hapus', $u),
            ]),
        ]);
    }
}
