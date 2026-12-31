@extends('layouts.auth')
@section('title', 'Password Baru')
@section('content')
<div class="text-center">
    <p class="eyebrow">Password baru</p>
    <h1 class="mt-2 text-2xl sm:text-3xl">Buat password baru</h1>
    <p class="mt-3 text-sm text-muted">Link ini hanya bisa dipakai sekali. Setelah disimpan, masuk dengan password barumu.</p>
</div>

<form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5 short:mt-4 short:space-y-3.5" data-validate novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field label="Email" name="email" type="email" value="{{ $email }}" readonly class="bg-canvas text-muted" autocomplete="username" />
    <x-field label="Password baru" name="password" type="password" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" />
    <x-field label="Ulangi password baru" name="password_confirmation" type="password" placeholder="Ulangi password" data-match="password" autocomplete="new-password" />
    <button class="btn-primary w-full" data-loading-text="Menyimpan…">Simpan password baru</button>
    <p class="text-center text-sm text-muted">Link tidak berfungsi? <a href="{{ route('password.request') }}" class="font-bold text-primary hover:underline">Minta link baru</a></p>
</form>
@endsection
