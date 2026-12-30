@extends('layouts.auth')
@section('title', 'Registrasi')
@section('content')
<div class="text-center">
<p class="eyebrow">Mulai dari sini</p>
<h1 class="mt-2 text-2xl sm:text-3xl">Buat akun kampusmu</h1>
<p class="mt-3 text-sm text-muted">Bersama, kita bantu barang kembali ke pemiliknya.</p>
</div>

<form method="POST" action="{{ route('register.post') }}" class="mt-6 space-y-5" data-validate novalidate>
    @csrf
    <x-field label="Nama lengkap" name="name" placeholder="Masukkan nama lengkap" autocomplete="name" />

    {{-- Akun admin dibuat lewat seeder. Pilihan "Admin" hanya muncul kalau ALLOW_ADMIN_REGISTRATION=true (demo lokal). --}}
    @if (config('campus.allow_admin_registration'))
        <x-select label="Peran akun" name="role" placeholder="Pilih peran akun" :options="['mahasiswa' => 'Mahasiswa', 'admin' => 'Admin']" required />
    @else
        <div>
            <label for="role_view" class="label">Peran akun</label>
            <input id="role_view" class="input bg-canvas text-muted" value="Mahasiswa" readonly>
            <input type="hidden" name="role" value="mahasiswa">
            <p class="hint">Akun admin dibuat oleh pengelola sistem.</p>
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <x-field label="NIM" name="nim" placeholder="Contoh: 1301220001" inputmode="numeric" pattern="[0-9]{7,15}" title="NIM hanya angka, 7 sampai 15 digit." maxlength="15" :required="! config('campus.allow_admin_registration')" />
        <x-field label="Email" name="email" type="email" placeholder="nama@email.com" autocomplete="username" />
        <x-field label="Password" name="password" type="password" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" />
        <x-field label="Konfirmasi password" name="password_confirmation" type="password" placeholder="Ulangi password" data-match="password" autocomplete="new-password" />
    </div>
    <x-field label="No. HP / WhatsApp" name="no_hp" type="tel" placeholder="08xxxxxxxxxx" :required="false" optional
             hint="Dipakai admin untuk menghubungimu saat barang siap diambil." />

    <button class="btn-primary w-full" data-loading-text="Membuat akun…">Buat akun</button>
    <p class="text-center text-sm text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Masuk sekarang</a></p>
</form>
@endsection
