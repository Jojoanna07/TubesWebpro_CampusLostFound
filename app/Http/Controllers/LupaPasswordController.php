<?php

namespace App\Http\Controllers;

use App\Mail\PesanAkun;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Lupa password, sama untuk mahasiswa dan admin (token Laravel, sekali pakai):
 * - layanan email terpasang: link langsung dikirim ke email akun itu sendiri, tanpa bantuan admin
 * - belum terpasang atau gagal: admin (lain) mendapat notifikasi, membuat link di Kelola Pengguna, lalu
 *   mengirimnya sendiri. Jalan terakhir dari server: php artisan app:link-reset email@akun
 */
class LupaPasswordController extends Controller
{
    public function kirim(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $data['email'])->first();

        // Jawaban di bawah selalu sama, supaya orang lain tidak bisa mengecek email mana yang terdaftar.
        if (! PesanAkun::aktif()) {
            if ($user) {
                $this->mintaBantuanAdmin($user);
            }

            return back()->with('status', 'Permintaan terkirim. Kalau email itu terdaftar, admin akan mengirim link password baru ke WhatsApp atau email akunmu.');
        }

        // Maksimal 3 email per jam per akun. Dikirim setelah halaman tampil, supaya lama proses tidak membocorkan apa pun.
        if ($user && RateLimiter::attempt("lupa-password:{$user->id}", 3, fn () => true, 3600)) {
            $link = self::link($user);
            dispatch(fn () => $this->emailkanLink($user, $link))->afterResponse();
        }

        return back()->with('status', 'Kalau email itu terdaftar, link password baru sudah dikirim ke sana. Cek juga folder Spam.');
    }

    public static function link(User $user): string
    {
        return route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email]);
    }

    /** Lama link berlaku, untuk ditulis di pesan. */
    public static function masaBerlaku(): string
    {
        return config('auth.passwords.users.expire') / 60 .' jam';
    }

    private function emailkanLink(User $user, string $link): void
    {
        try {
            PesanAkun::kirim($user, new PesanAkun(
                judul: 'Buat password baru',
                nama: $user->name,
                isi: 'kami menerima permintaan untuk membuat password baru akunmu. Klik tombol di bawah untuk melanjutkan.',
                catatan: 'Link berlaku '.self::masaBerlaku().' dan hanya bisa dipakai sekali. Kalau kamu tidak memintanya, abaikan email ini; password-mu tidak berubah.',
                link: $link,
            ));
        } catch (Throwable $e) {
            report($e);
            $this->mintaBantuanAdmin($user); // email gagal: kembali ke cara lama, link dibuatkan admin
        }
    }

    private function mintaBantuanAdmin(User $user): void
    {
        // Permintaan yang masih menunggu tidak mengirim notifikasi berulang ke admin.
        if ($user->reset_diminta_at) {
            return;
        }
        $user->forceFill(['reset_diminta_at' => now()])->save();
        Notification::send(User::admins()->except($user->id), StatusUpdated::resetDiminta($user));
    }

    public function form(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $hasil = Password::reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                'reset_diminta_at' => null,
            ])->save();

            // Keluarkan semua perangkat yang masih login dengan password lama.
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        if ($hasil !== Password::PASSWORD_RESET) {
            return back()->withInput(['email' => $data['email']])
                ->with('error', 'Link ini sudah dipakai atau kedaluwarsa. Minta link baru lewat "Lupa password".');
        }

        // Link boleh dibuka saat browser masih login; keluarkan dulu supaya masuk lagi dengan password baru.
        if (Auth::check()) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->withInput(['email' => $data['email']])->with('status', 'Password baru tersimpan. Silakan masuk.');
    }
}
