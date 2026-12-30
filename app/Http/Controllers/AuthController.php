<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\KodeEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::validate($credentials)) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email', 'remember');
        }

        /** @var User $user */
        $user = Auth::getLastAttempted();

        // Admin dengan login dua langkah: password benar saja belum cukup.
        if ($user->butuhKodeLogin()) {
            if ($error = KodeEmail::kirim($user, KodeEmail::LOGIN, $request->boolean('remember'))) {
                return back()->withErrors(['email' => $error])->onlyInput('email', 'remember');
            }

            return redirect()->route('login.kode');
        }

        return $this->masuk($request, $user, $request->boolean('remember'));
    }

    public function formKode(): View|RedirectResponse
    {
        $data = KodeEmail::menunggu(KodeEmail::LOGIN);
        $user = $data ? User::find($data['user']) : null;
        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.kode-login', ['email' => Str::mask($user->email, '*', 2, max(1, strpos($user->email, '@') - 2))]);
    }

    public function cekKode(Request $request): RedirectResponse
    {
        $data = KodeEmail::menunggu(KodeEmail::LOGIN);
        $user = $data ? User::find($data['user']) : null;
        if (! $user) {
            return redirect()->route('login')->with('error', 'Kodenya sudah kedaluwarsa. Masuk lagi untuk mendapat kode baru.');
        }

        $kode = $request->validate(['kode' => ['required', 'digits:6']])['kode'];
        if (! KodeEmail::cocok(KodeEmail::LOGIN, $kode)) {
            return KodeEmail::menunggu(KodeEmail::LOGIN)
                ? back()->withErrors(['kode' => 'Kode salah. Cek lagi email terbaru.'])
                : redirect()->route('login')->with('error', 'Kode salah terlalu sering. Masuk lagi untuk mendapat kode baru.');
        }

        return $this->masuk($request, $user, $data['ingat']);
    }

    public function kirimUlangKode(): RedirectResponse
    {
        $data = KodeEmail::menunggu(KodeEmail::LOGIN);
        $user = $data ? User::find($data['user']) : null;
        if (! $user) {
            return redirect()->route('login')->with('error', 'Kodenya sudah kedaluwarsa. Masuk lagi untuk mendapat kode baru.');
        }

        $error = KodeEmail::kirim($user, KodeEmail::LOGIN, $data['ingat']);

        return back()->with($error ? 'error' : 'status', $error ?? 'Kode baru sudah dikirim.');
    }

    private function masuk(Request $request, User $user, bool $ingat): RedirectResponse
    {
        Auth::login($user, $ingat);
        $request->session()->regenerate();

        // "Ingat saya": selain tetap login (cookie remember bawaan Laravel), emailnya diingat untuk login berikutnya.
        $ingat
            ? Cookie::queue('email_diingat', $user->email, 60 * 24 * 365)
            : Cookie::queue(Cookie::forget('email_diingat'));

        return redirect()->intended(
            $user->isAdmin() ? route('admin.dashboard') : route('dashboard')
        );
    }

    public function register(Request $request): RedirectResponse
    {
        // Form publik tidak lagi menampilkan pilihan role; default-nya mahasiswa.
        $request->mergeIfMissing(['role' => User::ROLE_MAHASISWA]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nim' => ['required_if:role,mahasiswa', 'nullable', 'digits_between:7,15', 'unique:users,nim'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_MAHASISWA, User::ROLE_ADMIN])],
        ]);

        // Akun admin tidak boleh dibuat bebas lewat form publik (lihat config/campus.php).
        if ($data['role'] === User::ROLE_ADMIN && ! config('campus.allow_admin_registration')) {
            return back()
                ->withErrors(['role' => 'Pendaftaran akun admin dinonaktifkan. Hubungi pengelola sistem.'])
                ->onlyInput('name', 'nim', 'no_hp', 'email', 'role');
        }

        $user = new User(collect($data)->only(['name', 'nim', 'no_hp', 'email', 'password'])->all());
        $user->role = $data['role'];
        $user->save();

        return redirect()->route('login')->withInput(['email' => $data['email']])
            ->with('status', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
