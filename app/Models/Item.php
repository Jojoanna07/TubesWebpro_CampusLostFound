<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\Foto;
use App\Support\Icon;
use Illuminate\Support\Facades\Storage;

class Item extends Model
{
    use HasFactory;

    public const JENIS_HILANG = 'hilang';
    public const JENIS_DITEMUKAN = 'ditemukan';

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_TERVERIFIKASI = 'terverifikasi';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DIKEMBALIKAN = 'dikembalikan';
    /** Sempat tampil di katalog, lalu diturunkan admin (alasannya di alasan_penolakan). */
    public const STATUS_DITURUNKAN = 'diturunkan';

    public const KATEGORI = ['Elektronik', 'Dokumen atau Kartu', 'Aksesoris', 'Barang Pribadi', 'Lainnya'];

    protected $fillable = [
        'user_id', 'jenis', 'nama', 'kategori', 'tanggal', 'lokasi', 'posisi_barang',
        'deskripsi', 'foto', 'ciri_rahasia', 'status', 'alasan_penolakan',
    ];

    /** ciri_rahasia tidak ikut ter-serialize (mis. ke JSON) secara tidak sengaja. */
    protected $hidden = ['ciri_rahasia'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    /* ---------- Accessor yang dipakai view ---------- */

    /** Alias `jenis` => `tipe`, karena komponen <x-badge>/<x-item-card> memakai $item['tipe']. */
    protected function tipe(): Attribute
    {
        return Attribute::get(fn () => $this->jenis);
    }

    /** Contoh: "21 Oktober 2026" (mengikuti APP_LOCALE). */
    protected function tanggalLabel(): Attribute
    {
        return Attribute::get(fn () => $this->tanggal?->translatedFormat('j F Y'));
    }

    /** Warna latar ikon barang di kartu (bergiliran supaya katalog tidak monoton). */
    public const TONES = [
        'from-[#dff3ec] to-[#f0faf6]', 'from-[#e1ebf8] to-[#f2f6fc]', 'from-[#f6ead6] to-[#fdf6ea]',
        'from-[#e8e3f7] to-[#f5f2fc]', 'from-[#f8e2da] to-[#fdf2ec]', 'from-[#dcefed] to-[#eff5f7]',
    ];

    protected function ikon(): Attribute
    {
        return Attribute::get(fn () => Icon::forItem($this->nama ?? '', $this->kategori ?? ''));
    }

    protected function tone(): Attribute
    {
        return Attribute::get(fn () => self::TONES[($this->id ?? 0) % count(self::TONES)]);
    }

    /** Contoh: "21 Okt 2026" (versi singkat untuk kartu). */
    protected function tanggalPendek(): Attribute
    {
        return Attribute::get(fn () => $this->tanggal?->translatedFormat('j M Y'));
    }

    /** Foto unggahan pelapor. Null kalau tidak ada atau filenya sudah hilang (mis. setelah redeploy). */
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->foto && Storage::disk('public')->exists($this->foto)
            ? Storage::disk('public')->url($this->foto)
            : null)->shouldCache();
    }

    /** Gambar yang ditampilkan: foto unggahan kalau ada, kalau tidak foto ilustrasi sesuai jenis barang. */
    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn () => $this->foto_url ?? Foto::ilustrasi($this->ikon));
    }

    protected function gambarIlustrasi(): Attribute
    {
        return Attribute::get(fn () => $this->foto_url === null);
    }

    /* ---------- Scopes ---------- */

    /** Yang tampil di katalog publik: sudah terverifikasi atau sudah dikembalikan. */
    public function scopePublik(Builder $q): Builder
    {
        return $q->whereIn('status', [self::STATUS_TERVERIFIKASI, self::STATUS_DIKEMBALIKAN]);
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['nama'] ?? null, fn ($q, $v) => $q->where('nama', 'like', '%'.self::escapeLike($v).'%'))
            ->when($f['kategori'] ?? null, fn ($q, $v) => $q->where('kategori', $v))
            ->when($f['lokasi'] ?? null, fn ($q, $v) => $q->where('lokasi', 'like', '%'.self::escapeLike($v).'%'))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('jenis', $v));
    }

    private static function escapeLike(string $v): string
    {
        return addcslashes($v, '%_\\');
    }

    /* ---------- State ---------- */

    /** Barang yang sedang tampil di katalog dan boleh diturunkan admin. */
    public function bisaDiturunkan(): bool
    {
        return $this->isPublik();
    }

    /** Barang yang diturunkan atau ditolak, dan boleh dinaikkan (lagi) ke katalog oleh admin. */
    public function bisaDinaikkan(): bool
    {
        return in_array($this->status, [self::STATUS_DITURUNKAN, self::STATUS_DITOLAK], true);
    }

    public function isPublik(): bool
    {
        return in_array($this->status, [self::STATUS_TERVERIFIKASI, self::STATUS_DIKEMBALIKAN], true);
    }

    /** Barang temuan yang sudah diverifikasi dan masih bisa diklaim. */
    public function bisaDiklaim(): bool
    {
        return $this->jenis === self::JENIS_DITEMUKAN && $this->status === self::STATUS_TERVERIFIKASI;
    }

    /* ---------- Relasi ---------- */

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }
}
