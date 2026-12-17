@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<x-page-title title="Dashboard Admin" subtitle="Verifikasi laporan, periksa klaim, dan konfirmasi pengembalian" />

{{-- Client-side rendering: isi diambil dari /api/admin/dashboard, aksi dikirim lewat fetch (resources/js/pages/admin.js) --}}
<div data-csr="admin" data-endpoint="{{ route('api.admin.dashboard') }}">
    <noscript><p class="panel mx-auto mb-6 max-w-5xl text-center text-sm">Aktifkan JavaScript untuk memakai dashboard admin.</p></noscript>

    <div class="mx-auto mb-6 grid max-w-5xl gap-4 sm:grid-cols-2 lg:grid-cols-4" data-admin-stats aria-live="polite"></div>

    <section id="laporan" class="panel mx-auto mb-6 max-w-5xl">
        <h2 class="mb-4 text-lg">Laporan menunggu verifikasi</h2>
        <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b border-neutral-300 font-display italic"><th class="py-2">Barang</th><th>Jenis</th><th>Pelapor</th><th>Ciri rahasia</th><th class="text-right">Aksi</th></tr></thead>
            <tbody data-admin-pending></tbody>
        </table>
        </div>
    </section>

    <section id="klaim" class="panel mx-auto max-w-5xl">
        <h2 class="mb-4 text-lg">Klaim menunggu pemeriksaan</h2>
        <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b border-neutral-300 font-display italic"><th class="py-2">Barang</th><th>Pengklaim</th><th>Bukti klaim</th><th class="text-right">Aksi</th></tr></thead>
            <tbody data-admin-claims></tbody>
        </table>
        </div>
    </section>
</div>
@endsection
