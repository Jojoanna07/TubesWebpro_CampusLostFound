@extends('layouts.app')
@section('title', 'Kelola Pengguna')
@section('content')
<x-page-title eyebrow="Kelola pengguna" title="Semua akun di satu tempat"
              subtitle="Lihat siapa yang sudah daftar, kapan terakhir login, dan perannya. Bantu juga yang lupa password." />

{{-- Client-side rendering: isi diambil dari /api/admin/pengguna oleh resources/js/pages/pengguna.js --}}
<div data-csr="pengguna" data-endpoint="{{ route('api.admin.pengguna') }}">
    <div class="mb-5 flex flex-col items-center justify-between gap-4 sm:flex-row">
        <div class="flex flex-wrap justify-center gap-2" data-pengguna-filter>
            <button type="button" class="chip chip-active" data-role="" aria-pressed="true">Semua <span data-n="semua"></span></button>
            <button type="button" class="chip" data-role="mahasiswa" aria-pressed="false">Mahasiswa <span data-n="mahasiswa"></span></button>
            <button type="button" class="chip" data-role="admin" aria-pressed="false">Admin <span data-n="admin"></span></button>
            <button type="button" class="chip" data-role="reset" aria-pressed="false">Minta reset password <span data-n="reset"></span></button>
        </div>
        <input type="search" data-pengguna-cari placeholder="Cari nama, email, atau NIM…" aria-label="Cari pengguna" class="input py-2 sm:max-w-72">
    </div>
    <div data-pengguna-list>
        <noscript><p class="card text-center text-sm">Aktifkan JavaScript untuk mengelola pengguna.</p></noscript>
    </div>
</div>
@endsection
