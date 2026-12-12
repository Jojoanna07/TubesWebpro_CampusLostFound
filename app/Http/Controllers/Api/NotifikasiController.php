<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/** Notifikasi milik user yang sedang login. Selalu dibatasi ke $request->user(). */
class NotifikasiController extends Controller
{
    /** GET /api/notifikasi — 30 notifikasi terbaru + jumlah yang belum dibaca. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'data' => $user->notifications()->latest()->limit(30)->get()
                ->map(fn (DatabaseNotification $n) => [
                    'id' => $n->id,
                    'judul' => $n->data['judul'] ?? '',
                    'pesan' => $n->data['pesan'] ?? '',
                    'url' => $n->data['url'] ?? null,
                    'tone' => $n->data['tone'] ?? 'info',
                    'dibaca' => $n->read_at !== null,
                    'waktu' => $n->created_at?->diffForHumans(),
                ]),
        ]);
    }

    /** GET /api/notifikasi/jumlah — ringan, dipakai badge di navbar. */
    public function jumlah(Request $request): JsonResponse
    {
        return $this->count($request);
    }

    /** POST /api/notifikasi/{id}/baca — tandai satu notifikasi (milik sendiri) sudah dibaca. */
    public function baca(Request $request, string $id): JsonResponse
    {
        $request->user()->unreadNotifications()->where('id', $id)->update(['read_at' => now()]);

        return $this->count($request);
    }

    /** POST /api/notifikasi/baca — tandai semua sudah dibaca. */
    public function bacaSemua(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->count($request);
    }

    private function count(Request $request): JsonResponse
    {
        return response()->json(['unread_count' => $request->user()->unreadNotifications()->count()]);
    }
}
