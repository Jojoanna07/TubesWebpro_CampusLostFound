@extends('layouts.auth')
@section('title', 'Kode Verifikasi')
@section('content')
<div class="text-center">
    <p class="eyebrow">Satu langkah lagi</p>
    <h1 class="mt-2 text-2xl sm:text-3xl">Masukkan kode verifikasi</h1>
    <p class="mt-3 text-sm text-muted">Kami mengirim kode 6 angka ke <span class="font-bold text-ink">{{ $email }}</span>. Belum ada? Cek juga folder Spam.</p>
</div>

<form method="POST" action="{{ route('login.kode.cek') }}" class="mt-6 space-y-5 short:mt-4 short:space-y-3.5" data-validate novalidate>
    @csrf
    <x-field label="Kode verifikasi" name="kode" placeholder="6 angka" inputmode="numeric" pattern="[0-9]{6}" title="Kodenya 6 angka." maxlength="6" autocomplete="one-time-code" autofocus class="text-center text-xl font-bold tracking-[0.4em] placeholder:text-sm placeholder:font-normal placeholder:tracking-normal" />
    <button class="btn-primary w-full" data-loading-text="Memeriksa kode…">Masuk</button>
</form>
<div class="mt-5 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm">
    <form method="POST" action="{{ route('login.kode.ulang') }}">@csrf
        <button class="font-bold text-primary hover:underline">Kirim ulang kode</button>
    </form>
    <a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Kembali</a>
</div>
@endsection
