@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<x-page-title eyebrow="Dashboard admin" :title="'Halo, '.\Illuminate\Support\Str::words(auth()->user()->name, 1, '').'.'"
              subtitle="Verifikasi laporan, periksa klaim, dan atur serah terima barang." />

{{-- Client-side rendering: isi diambil dari /api/admin/dashboard, aksi dikirim lewat fetch (resources/js/pages/admin.js) --}}
<div data-csr="admin" data-endpoint="{{ route('api.admin.dashboard') }}">
    <noscript><p class="card mb-6 text-center text-sm">Aktifkan JavaScript untuk memakai dashboard admin.</p></noscript>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-admin-stats aria-live="polite"></div>

    <section id="laporan" class="mb-8 scroll-mt-24">
        <h2 class="mb-4 text-xl">Laporan menunggu verifikasi</h2>
        <div class="grid gap-4 lg:grid-cols-2" data-admin-pending></div>
    </section>

    <section id="klaim" class="scroll-mt-24">
        <h2 class="mb-1 text-xl">Klaim &amp; serah terima</h2>
        <p class="mb-4 text-sm text-muted">Saat menyetujui klaim, isi lokasi dan jadwal pengambilan. Pengklaim dan penemu langsung mendapat notifikasi.</p>
        <div class="grid gap-4 lg:grid-cols-2" data-admin-claims></div>
    </section>

    <section id="katalog" class="mt-8 scroll-mt-24">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="mb-1 text-xl">Barang di katalog</h2>
                <p class="text-sm text-muted">Salah verifikasi atau datanya tidak pantas? Turunkan dari katalog. Laporan tidak dihapus dan bisa ditampilkan lagi.</p>
            </div>
            <input type="search" data-admin-katalog-cari placeholder="Cari barang…" aria-label="Cari barang di katalog" class="input max-w-64 py-2 text-sm">
        </div>
        <div data-admin-katalog></div>
    </section>
</div>
@endsection
