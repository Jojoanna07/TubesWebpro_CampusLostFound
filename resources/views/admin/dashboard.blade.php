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
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-xl">Laporan menunggu verifikasi</h2>
            <a href="{{ route('admin.barang.index') }}" class="text-sm font-bold text-primary hover:underline">Semua barang</a>
        </div>
        <div class="grid gap-4 lg:grid-cols-2" data-admin-pending></div>
    </section>

    <section id="klaim" class="scroll-mt-24">
        <h2 class="mb-1 text-xl">Klaim &amp; serah terima</h2>
        <p class="mb-4 text-sm text-muted">Saat menyetujui klaim, isi lokasi dan jadwal pengambilan. Pengklaim dan penemu langsung mendapat notifikasi.</p>
        <div class="grid gap-4 lg:grid-cols-2" data-admin-claims></div>
    </section>
</div>
@endsection
