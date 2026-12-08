<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClaimResource;
use App\Http\Resources\ItemResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Data milik mahasiswa yang sedang login (dibaca dari session). */
class MahasiswaController extends Controller
{
    /** GET /api/laporan-saya — untuk halaman Status Laporan. */
    public function laporan(Request $request): AnonymousResourceCollection
    {
        return ItemResource::collection($request->user()->items()->latest()->latest('id')->get());
    }

    /** GET /api/klaim-saya — untuk halaman Klaim Barang. */
    public function klaim(Request $request): AnonymousResourceCollection
    {
        return ClaimResource::collection(
            $request->user()->claims()->with('item')->latest()->latest('id')->get()
        );
    }
}
