<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Claim extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'item_id', 'user_id', 'nama_pemilik', 'bukti_teks', 'kontak', 'bukti_foto', 'status', 'alasan_penolakan', 'dikembalikan_at',
        'lokasi_pengambilan', 'jadwal_pengambilan', 'kontak_pengambilan', 'catatan_pengambilan',
    ];

    protected function casts(): array
    {
        return ['dikembalikan_at' => 'datetime'];
    }

    protected function tanggalLabel(): Attribute
    {
        return Attribute::get(fn () => $this->created_at?->translatedFormat('j F Y'));
    }

    /** Info serah terima untuk pengklaim (null kalau belum diisi admin). */
    public function pengambilan(): ?array
    {
        if (! $this->lokasi_pengambilan) {
            return null;
        }

        return [
            'lokasi' => $this->lokasi_pengambilan,
            'jadwal' => $this->jadwal_pengambilan,
            'kontak' => $this->kontak_pengambilan,
            'catatan' => $this->catatan_pengambilan,
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function pengklaim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
