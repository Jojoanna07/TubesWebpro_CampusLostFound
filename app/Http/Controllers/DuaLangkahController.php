<?php

namespace App\Http\Controllers;

use App\Mail\PesanAkun;
use App\Support\KodeEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Login dua langkah untuk admin (di halaman Akun Saya).
 * Baru aktif setelah admin memasukkan kode dari emailnya, jadi email palsu tidak mungkin mengunci akun.
 */
class DuaLangkahController extends Controller
{
    public function kirim(Request $request): RedirectResponse
    {
        abort_unless(PesanAkun::aktif(), 404);

        $error = KodeEmail::kirim($request->user(), KodeEmail::AKTIFKAN);

        return back()->with($error ? 'error' : 'status', $error ?? 'Kode dikirim ke '.$request->user()->email.'. Masukkan kodenya di bawah.');
    }

    public function aktifkan(Request $request): RedirectResponse
    {
        $kode = $request->validate(['kode' => ['required', 'digits:6']])['kode'];

        $menunggu = KodeEmail::menunggu(KodeEmail::AKTIFKAN);
        if ($menunggu === null || $menunggu['user'] !== $request->user()->id || ! KodeEmail::cocok(KodeEmail::AKTIFKAN, $kode)) {
            return back()->withErrors(['kode' => 'Kode salah atau kedaluwarsa.']);
        }

        $request->user()->forceFill(['dua_langkah_at' => now()])->save();

        return back()->with('status', 'Login dua langkah aktif. Mulai sekarang, masuk butuh kode dari emailmu.');
    }

    public function matikan(Request $request): RedirectResponse
    {
        $request->validate(['password_sekarang' => ['required', 'current_password']], [
            'password_sekarang.current_password' => 'Password salah.',
        ]);

        $request->user()->forceFill(['dua_langkah_at' => null])->save();

        return back()->with('status', 'Login dua langkah dimatikan.');
    }
}
