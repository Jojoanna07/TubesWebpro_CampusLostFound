@extends('layouts.auth')
@section('title', 'Lupa Password')
@section('content')
@php($email = \App\Mail\PesanAkun::aktif())
<div class="text-center">
    <p class="eyebrow">Lupa password</p>
    <h1 class="mt-2 text-2xl sm:text-3xl">Minta link password baru</h1>
    <p class="mt-3 text-sm text-muted">{{ $email
        ? 'Tulis email akunmu. Kami langsung mengirim link untuk membuat password baru ke email itu.'
        : 'Tulis email akunmu. Admin akan mengirim link untuk membuat password baru ke WhatsApp atau email yang terdaftar di akunmu.' }}</p>
</div>

<form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5 short:mt-4 short:space-y-3.5" data-validate novalidate>
    @csrf
    <x-field label="Email" name="email" type="email" placeholder="nama@email.com" autocomplete="username" />
    <button class="btn-primary w-full" data-loading-text="Mengirim…">{{ $email ? 'Kirim link ke emailku' : 'Kirim permintaan' }}</button>
    @unless ($email)
        <p class="rounded-input bg-canvas px-4 py-3 text-xs text-muted"><span class="font-bold text-ink">Kamu admin?</span> Permintaanmu masuk ke admin lain. Kalau tidak ada admin lain, minta pengelola server membuat link-nya.</p>
    @endunless
    @if (config('campus.kontak_admin'))
        <p class="text-center text-sm text-muted">Butuh cepat? Hubungi admin: {{ config('campus.kontak_admin') }}</p>
    @endif
    <p class="text-center text-sm text-muted">Ingat password-mu? <a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Kembali masuk</a></p>
</form>
@endsection
