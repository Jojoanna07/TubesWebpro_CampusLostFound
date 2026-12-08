@extends('layouts.app')
@section('title', 'Katalog Barang')
@section('content')
<x-page-title title="Katalog Dan Pencarian" subtitle="Cari barang yang hilang atau ditemukan di lingkungan kampus" />

{{-- Client-side rendering: daftar barang diambil dari /api/katalog oleh resources/js/pages/katalog.js --}}
<div data-csr="katalog" data-endpoint="{{ route('api.katalog') }}">
    <form method="GET" action="{{ route('katalog') }}" class="panel mb-6" data-katalog-form role="search">
        <h2 class="mb-4 text-xl">Cari Barang</h2>
        <div class="space-y-4">
            <x-field label="Nama Barang" name="nama" placeholder="contoh: Dompet hitam" :required="false" value="{{ request('nama') }}" />
            <div class="grid gap-4 md:grid-cols-3">
                <x-select label="Kategori Barang" name="kategori" placeholder="Pilih Kategori" :options="$kategori" />
                <x-field label="Lokasi Kejadian" name="lokasi" placeholder="contoh : perpustakaan kampus" :required="false" value="{{ request('lokasi') }}" />
                <x-select label="Status Barang" name="status" placeholder="Destinasi Umum untuk katalog"
                    :options="['hilang' => 'Barang Hilang', 'ditemukan' => 'Barang Ditemukan']" />
            </div>
            <div class="flex flex-wrap gap-3">
                <button class="btn-primary w-full sm:w-64">Cari Barang</button>
                <a href="{{ route('katalog') }}" class="btn-muted w-full sm:w-64" data-katalog-reset>Reset Filter</a>
            </div>
        </div>
    </form>

    <section class="panel">
        <div class="mb-3 flex items-baseline justify-between">
            <h2 class="text-xl">Daftar Barang</h2>
            <span class="text-xs text-neutral-500" data-katalog-count aria-live="polite"></span>
        </div>
        <p class="mb-5 border-l-4 border-navy bg-blue-100 px-4 py-3 text-sm font-semibold">Katalog menampilkan laporan yang sudah terverifikasi atau sudah dikembalikan</p>

        <div data-katalog-list>
            <noscript><p class="py-10 text-center text-sm">Aktifkan JavaScript untuk melihat katalog.</p></noscript>
        </div>
        <nav class="mt-6" data-katalog-pager aria-label="Halaman katalog"></nav>
    </section>
</div>
@endsection
