<?php

namespace App\Support;

use App\Mail\PesanAkun;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Kode 6 angka yang dikirim ke email: langkah kedua login admin, dan saat mengaktifkannya.
 * Hash kode disimpan di session (bukan di URL/form), berlaku 10 menit, maksimal 5 kali salah.
 */
class KodeEmail
{
    public const LOGIN = 'login';

    public const AKTIFKAN = 'aktifkan';

    private const KUNCI = 'kode_email';

    private const MENIT = 10;

    private const MAKS_SALAH = 5;

    private const MAKS_KIRIM_PER_JAM = 5;

    /** Kirim kode baru. Mengembalikan pesan error, atau null kalau terkirim. */
    public static function kirim(User $user, string $tujuan, bool $ingat = false): ?string
    {
        $batas = "kode-email:{$user->id}";
        if (RateLimiter::tooManyAttempts($batas, self::MAKS_KIRIM_PER_JAM)) {
            return 'Kode sudah terlalu sering diminta. Coba lagi '.ceil(RateLimiter::availableIn($batas) / 60).' menit lagi.';
        }
        RateLimiter::hit($batas, 3600);

        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        try {
            PesanAkun::kirim($user, new PesanAkun(
                judul: 'Kode verifikasi: '.$kode,
                nama: $user->name,
                isi: 'ini kode verifikasi untuk akun adminmu:',
                catatan: 'Berlaku '.self::MENIT.' menit. Jangan berikan kode ini ke siapa pun. Kalau kamu tidak sedang masuk, segera ganti password-mu.',
                kode: $kode,
            ));
        } catch (Throwable $e) {
            report($e);

            return 'Kode gagal dikirim ke emailmu. Coba lagi sebentar lagi.';
        }

        session([self::KUNCI => [
            'user' => $user->id, 'tujuan' => $tujuan, 'ingat' => $ingat,
            'hash' => Hash::make($kode), 'sampai' => now()->addMinutes(self::MENIT)->timestamp, 'salah' => 0,
        ]]);

        return null;
    }

    /** Data kode yang sedang ditunggu untuk tujuan ini (null kalau tidak ada / kedaluwarsa). */
    public static function menunggu(string $tujuan): ?array
    {
        $data = session(self::KUNCI);

        return $data && $data['tujuan'] === $tujuan && $data['sampai'] > now()->timestamp ? $data : null;
    }

    /** Cocokkan kode. Benar: kode langsung hangus dan hasilnya true. */
    public static function cocok(string $tujuan, string $kode): bool
    {
        $data = self::menunggu($tujuan);
        if (! $data) {
            return false;
        }
        if (Hash::check($kode, $data['hash'])) {
            self::hapus();

            return true;
        }

        $data['salah']++;
        $data['salah'] >= self::MAKS_SALAH ? self::hapus() : session([self::KUNCI => $data]);

        return false;
    }

    public static function hapus(): void
    {
        session()->forget(self::KUNCI);
    }
}
