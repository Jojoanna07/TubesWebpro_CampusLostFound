@extends('layouts.app')
@section('title', 'Akun Saya')
@section('content')
<x-page-title eyebrow="Akun saya" title="Data akunmu" subtitle="Nomor HP dipakai admin untuk menghubungimu saat barang siap diambil." />
<form method="POST" action="{{ route('akun.update') }}" class="card mx-auto max-w-2xl space-y-5" data-validate novalidate>
    @csrf
    @method('PUT')
    <x-field label="Nama lengkap" name="name" value="{{ $user->name }}" maxlength="100" />
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="label" for="email_view">Email</label>
            <input id="email_view" class="input bg-canvas text-muted" value="{{ $user->email }}" readonly>
        </div>
        <div>
            <label class="label" for="nim_view">{{ $user->isAdmin() ? 'Peran' : 'NIM' }}</label>
            <input id="nim_view" class="input bg-canvas text-muted" value="{{ $user->isAdmin() ? 'Admin' : $user->nim }}" readonly>
        </div>
    </div>
    <x-field label="No. HP / WhatsApp" name="no_hp" type="tel" value="{{ $user->no_hp }}" placeholder="08xxxxxxxxxx" :required="false" optional />
    <button class="btn-primary w-full" data-loading-text="Menyimpan…">Simpan perubahan</button>
</form>

@if ($user->isAdmin())
    <section class="card mx-auto mt-6 max-w-2xl" aria-labelledby="dua-langkah-judul">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="dua-langkah-judul" class="text-lg">Login dua langkah</h2>
            <span @class(['pill', 'bg-mint text-primary' => $user->butuhKodeLogin(), 'bg-canvas text-muted' => ! $user->butuhKodeLogin()])>{{ $user->butuhKodeLogin() ? 'Aktif' : 'Belum aktif' }}</span>
        </div>
        <p class="mt-3 text-sm text-muted">Setelah password benar, admin harus memasukkan kode 6 angka yang dikirim ke emailnya. Jadi orang yang tahu password-mu tetap tidak bisa masuk.</p>

        @if (! \App\Mail\PesanAkun::aktif())
            <p class="mt-4 rounded-input bg-warning-soft px-4 py-3 text-sm text-warning">Layanan email belum dipasang, jadi fitur ini belum bisa diaktifkan.</p>
        @elseif ($user->dua_langkah_at)
            <form method="POST" action="{{ route('dua-langkah.matikan') }}" class="mt-5 space-y-4" data-validate novalidate>
                @csrf
                @method('DELETE')
                <x-field label="Password sekarang" name="password_sekarang" type="password" autocomplete="current-password" />
                <button class="btn-secondary text-error">Matikan login dua langkah</button>
            </form>
        @else
            @if (\App\Support\KodeEmail::menunggu(\App\Support\KodeEmail::AKTIFKAN))
                <form method="POST" action="{{ route('dua-langkah.aktifkan') }}" class="mt-5 space-y-4" data-validate novalidate>
                    @csrf
                    <x-field label="Kode dari email" name="kode" placeholder="6 angka" inputmode="numeric" pattern="[0-9]{6}" title="Kodenya 6 angka." maxlength="6" autocomplete="one-time-code" />
                    <button class="btn-primary w-full">Aktifkan</button>
                </form>
            @endif
            <form method="POST" action="{{ route('dua-langkah.kirim') }}" class="mt-4">
                @csrf
                <button class="btn-secondary w-full">Kirim kode ke {{ $user->email }}</button>
            </form>
        @endif
    </section>
@endif
@endsection
