@extends('layouts.app')
@section('title', 'Katalog Barang')
@section('content')
<x-page-title eyebrow="Katalog barang" title="Mungkin, barangmu ada di sini."
              subtitle="Cari laporan barang hilang dan ditemukan yang sudah terverifikasi." />

{{-- Client-side rendering: daftar barang diambil dari /api/katalog oleh resources/js/pages/katalog.js --}}
<div data-csr="katalog" data-endpoint="{{ route('api.katalog') }}">
    <form method="GET" action="{{ route('katalog') }}" class="card mb-6" data-katalog-form role="search">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1.6fr_1fr_1fr_auto] lg:items-end">
            <x-field label="Nama barang" name="nama" placeholder="Cari nama atau ciri barang…" :required="false" value="{{ request('nama') }}" />
            <x-select label="Kategori" name="kategori" placeholder="Semua kategori" :options="$kategori" />
            <x-select label="Lokasi" name="lokasi" placeholder="Semua lokasi" :options="$lokasi->all()" />
            <button class="btn-primary lg:min-w-44">Cari barang</button>
        </div>
        {{-- Jenis dipilih lewat chip di bawah --}}
        <input type="hidden" name="status" value="{{ request('status') }}" data-katalog-jenis>
    </form>

    <div class="mb-6 flex flex-wrap items-center justify-center gap-2" data-katalog-chips>
        <button type="button" class="chip" data-jenis="">Semua barang <span data-n="semua"></span></button>
        <button type="button" class="chip" data-jenis="ditemukan">Ditemukan <span data-n="ditemukan"></span></button>
        <button type="button" class="chip" data-jenis="hilang">Hilang <span data-n="hilang"></span></button>
        <span class="ml-2 text-xs text-muted" data-katalog-count aria-live="polite"></span>
    </div>

    <div data-katalog-list>
        <noscript>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach (\App\Models\Item::publik()->latest('tanggal')->limit(9)->get() as $item)
                    <x-item-card :item="$item" />
                @endforeach
            </div>
        </noscript>
    </div>
    <nav class="mt-8" data-katalog-pager aria-label="Halaman katalog"></nav>
</div>
@endsection
