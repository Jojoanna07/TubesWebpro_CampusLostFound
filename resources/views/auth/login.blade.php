@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
<div class="text-center">
<p class="eyebrow">Selamat datang kembali</p>
<h1 class="mt-2 text-2xl sm:text-3xl">Masuk ke akunmu</h1>
<p class="mt-3 text-sm text-muted">Lanjutkan pencarian dan pantau laporanmu.</p>
</div>

<form method="POST" action="{{ route('login.post') }}" class="mt-6 space-y-5" data-validate novalidate>
    @csrf
    <x-field label="Email" name="email" type="email" placeholder="nama@email.com" autocomplete="username" value="{{ request()->cookie('email_diingat') }}" />
    <x-field label="Password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="current-password" />
    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <label class="flex items-center gap-3 text-muted">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-line accent-primary" @checked(old('remember', request()->cookie('email_diingat')))> Ingat saya
        </label>
        <a href="{{ route('password.request') }}" class="font-bold text-primary hover:underline">Lupa password?</a>
    </div>
    <p class="hint">"Ingat saya" membuatmu tetap masuk di perangkat ini. Kalau browser menawarkan "Simpan sandi", pilih Simpan supaya email dan password terisi sendiri. Jangan dipakai di komputer umum.</p>
    <button class="btn-primary w-full" data-loading-text="Memeriksa akun…">Masuk ke akun</button>
    <p class="text-center text-sm text-muted">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-primary hover:underline">Daftar sekarang</a></p>
</form>
@endsection
