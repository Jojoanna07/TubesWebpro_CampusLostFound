@extends('layouts.auth')
@section('title', 'Lupa Password')
@section('content')
<div class="text-center">
    <p class="eyebrow">Lupa password</p>
    <h1 class="mt-2 text-2xl sm:text-3xl">Minta link password baru</h1>
    <p class="mt-3 text-sm text-muted">Tulis email akunmu. Admin akan mengirim link untuk membuat password baru ke WhatsApp atau email yang terdaftar di akunmu.</p>
</div>

<form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" data-validate novalidate>
    @csrf
    <x-field label="Email kampus" name="email" type="email" placeholder="nama@kampus.ac.id" autocomplete="email" />
    <button class="btn-primary w-full" data-loading-text="Mengirim permintaan…">Kirim permintaan</button>
    @if (config('campus.kontak_admin'))
        <p class="text-center text-sm text-muted">Butuh cepat? Hubungi admin: {{ config('campus.kontak_admin') }}</p>
    @endif
    <p class="text-center text-sm text-muted">Ingat password-mu? <a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Kembali masuk</a></p>
</form>
@endsection
