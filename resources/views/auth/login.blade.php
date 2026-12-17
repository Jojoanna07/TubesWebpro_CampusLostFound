@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
<p class="eyebrow">Selamat datang kembali</p>
<h2 class="mt-3 text-3xl">Masuk ke akunmu</h2>
<p class="mt-4 text-sm text-muted">Lanjutkan pencarian dan pantau laporanmu.</p>

<form method="POST" action="{{ route('login.post') }}" class="mt-6 space-y-5" data-validate novalidate>
    @csrf
    <x-field label="Email kampus" name="email" type="email" placeholder="nama@kampus.ac.id" autocomplete="email" />
    <x-field label="Password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="current-password" />
    <label class="flex items-center gap-3 text-sm text-muted">
        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-line accent-primary"> Ingat saya
    </label>
    <button class="btn-primary w-full" data-loading-text="Memeriksa akun…">Masuk ke akun</button>
    <p class="text-sm text-primary">Belum punya akun? <a href="{{ route('register') }}" class="font-bold hover:underline">Daftar sekarang</a></p>
</form>
@endsection
