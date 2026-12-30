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
            <label class="label" for="email_view">Email kampus</label>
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
@endsection
