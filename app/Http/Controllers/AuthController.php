<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(
            Auth::user()->isAdmin() ? route('admin.dashboard') : route('dashboard')
        );
    }

    public function register(Request $request): RedirectResponse
    {
        // Form publik tidak lagi menampilkan pilihan role; default-nya mahasiswa.
        $request->mergeIfMissing(['role' => User::ROLE_MAHASISWA]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nim' => ['required_if:role,mahasiswa', 'nullable', 'string', 'max:20', 'unique:users,nim'],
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

        return redirect()->route('login')->with('status', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
