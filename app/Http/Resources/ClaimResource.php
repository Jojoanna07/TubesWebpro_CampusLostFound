<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Klaim milik mahasiswa yang login (halaman "Klaim Saya").
 *
 * @mixin \App\Models\Claim
 */
class ClaimResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'barang' => $this->item->nama,
            'barang_url' => route('katalog.show', $this->item),
            'barang_ikon' => $this->item->ikon,
            'barang_tone' => $this->item->tone,
            'barang_gambar' => $this->item->gambar_url,
            'barang_lokasi' => $this->item->lokasi,
            'tanggal_label' => $this->tanggal_label,
            'tanggal_pendek' => $this->created_at?->translatedFormat('j M Y'),
            // "dikembalikan" kalau barang sudah diserahkan, selain itu status klaim.
            'status' => $this->dikembalikan_at ? 'dikembalikan' : $this->status,
            'alasan_penolakan' => $this->alasan_penolakan,
            // Lokasi/jadwal/kontak pengambilan, hanya untuk klaim yang disetujui.
            'pengambilan' => $this->status === 'disetujui' ? $this->pengambilan() : null,
        ];
    }
}
