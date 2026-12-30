<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Lupa password lewat admin (web ini belum punya layanan email):
 * 1. user mengirim emailnya, admin mendapat notifikasi
 * 2. admin membuat link reset di Kelola Pengguna lalu mengirimnya ke WhatsApp/email user
 * 3. user membuka link itu dan membuat password baru (token Laravel: sekali pakai, 24 jam)
 *
 * Admin yang lupa password dibantu admin lain dengan cara yang sama. Kalau admin cuma satu, link-nya
 * dibuat dari server: php artisan app:link-reset email@admin (tidak pernah lewat halaman publik).
 */
class LupaPasswordController extends Controller
{
    public function kirim(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $data['email'])->first();

        // Permintaan yang masih menunggu tidak mengirim notifikasi berulang ke admin.
        if ($user && ! $user->reset_diminta_at) {
            $user->forceFill(['reset_diminta_at' => now()])->save();
            Notification::send(User::admins()->except($user->id), StatusUpdated::resetDiminta($user));
        }

        // Jawaban selalu sama, supaya orang lain tidak bisa mengecek email mana yang terdaftar.
        return back()->with('status', 'Permintaan terkirim. Kalau email itu terdaftar, admin akan mengirim link password baru ke WhatsApp atau email akunmu.');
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
