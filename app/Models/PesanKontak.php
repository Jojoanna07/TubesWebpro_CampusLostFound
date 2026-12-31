<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanKontak extends Model
{
    public const TOPIK = ['Akun atau login', 'Laporan atau klaim', 'Saran', 'Lainnya'];

    protected $table = 'pesan_kontak';

    protected $fillable = ['user_id', 'nama', 'email', 'topik', 'isi', 'balasan', 'selesai_at'];

    protected function casts(): array
    {
        return ['selesai_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
