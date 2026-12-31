<?php

namespace App\Models;

use App\Mail\PesanAkun;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MAHASISWA = 'mahasiswa';

    public const ROLE_ADMIN = 'admin';

    /**
     * `role` sengaja TIDAK mass-assignable supaya tidak bisa diubah lewat request.
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'nim', 'no_hp', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'reset_diminta_at' => 'datetime',
            'terakhir_login_at' => 'datetime',
            'dua_langkah_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Login admin butuh kode dari email? Hanya kalau admin sudah mengaktifkannya (jadi emailnya terbukti
     * bisa menerima kode) dan layanan email masih terpasang, supaya tidak ada admin yang terkunci.
     */
    public function butuhKodeLogin(): bool
    {
        return $this->isAdmin() && $this->dua_langkah_at !== null && PesanAkun::aktif();
    }

    /** Semua admin (penerima notifikasi laporan/klaim baru). */
    public static function admins()
    {
        return static::where('role', self::ROLE_ADMIN)->get();
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanKontak::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }
}
