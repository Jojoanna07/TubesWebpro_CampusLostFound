<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Jawaban untuk aksi (verifikasi, tolak, setujui, ...).
     * Request dari JavaScript (fetch, Accept: application/json) dapat JSON,
     * form biasa dapat redirect kembali dengan pesan flash.
     */
    protected function respond(Request $request, string $message, bool $ok = true): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'status' : 'error', $message);
    }
}
