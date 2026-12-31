@extends('layouts.app')
@section('title', 'Kelola Barang')
@section('content')
<x-page-title eyebrow="Kelola barang" title="Semua barang, rapi per status"
              subtitle="Barang yang diverifikasi, ditolak, diturunkan, atau dinaikkan otomatis pindah ke tab yang sesuai." />

{{-- Client-side rendering: isi diambil dari /api/admin/barang oleh resources/js/pages/barang.js --}}
<div data-csr="barang" data-endpoint="{{ route('api.admin.barang') }}" class="scroll-mt-24">
    <div class="mb-6 flex flex-col items-center justify-between gap-4 lg:flex-row">
        <div class="flex flex-wrap justify-center gap-2" data-barang-tab>
            @foreach (['menunggu' => 'Menunggu', 'terverifikasi' => 'Di katalog', 'dikembalikan' => 'Selesai', 'ditolak' => 'Ditolak', 'diturunkan' => 'Diturunkan'] as $status => $label)
                <button type="button" class="chip" data-status="{{ $status }}">{{ $label }} <span data-n="{{ $status }}"></span></button>
            @endforeach
        </div>
        <input type="search" data-barang-cari placeholder="Cari barang, lokasi, atau pelapor…" aria-label="Cari barang" maxlength="100" class="input py-2 sm:max-w-80">
    </div>
    <div data-barang-list>
        <noscript><p class="card text-center text-sm">Aktifkan JavaScript untuk mengelola barang.</p></noscript>
    </div>
    <nav class="mt-8" data-barang-pager aria-label="Halaman daftar barang"></nav>
</div>
@endsection
