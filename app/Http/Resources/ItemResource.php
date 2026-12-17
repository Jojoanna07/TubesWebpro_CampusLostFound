<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data laporan yang aman untuk publik / pemiliknya.
 * Sengaja TIDAK berisi ciri_rahasia maupun data pelapor.
 *
 * @mixin \App\Models\Item
 */
class ItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'jenis' => $this->jenis,
            'kategori' => $this->kategori,
            'lokasi' => $this->lokasi,
            'tanggal' => $this->tanggal?->toDateString(),
            'tanggal_label' => $this->tanggal_label,
            'tanggal_pendek' => $this->tanggal_pendek,
            'ikon' => $this->ikon,
            'tone' => $this->tone,
            'deskripsi' => $this->deskripsi,
            'foto_url' => $this->foto_url,
            'gambar_url' => $this->gambar_url,
            'gambar_ilustrasi' => $this->gambar_ilustrasi,
            'status' => $this->status,
            'alasan_penolakan' => $this->alasan_penolakan,
            'url' => route('katalog.show', $this->resource),
        ];
    }
}
