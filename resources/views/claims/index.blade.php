@extends('layouts.app')
@section('title', 'Klaim Saya')
@section('content')
<x-page-title eyebrow="Klaim barang" title="Klaim saya" subtitle="Pantau klaim kepemilikan dan info pengambilan barangmu.">
    <a href="{{ route('katalog', ['status' => 'ditemukan']) }}" class="btn-primary mt-5"><x-icon name="search" class="h-4 w-4" /> Cari barang untuk diklaim</a>
</x-page-title>

{{-- Client-side rendering: isi diambil dari /api/klaim-saya oleh resources/js/pages/klaim.js --}}
<section data-csr="klaim" data-endpoint="{{ route('api.klaim.saya') }}" data-katalog-url="{{ route('katalog', ['status' => 'ditemukan']) }}">
    <div data-klaim-list>
        <noscript><p class="card text-center text-sm">Aktifkan JavaScript untuk melihat klaimmu.</p></noscript>
    </div>
</section>

<section class="card mt-6">
    <h2 class="text-center text-lg">Bagaimana barang diserahkan?</h2>
    <ol class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
        <li class="rounded-input bg-canvas p-4 text-center"><p class="font-bold">1. Admin meninjau</p><p class="mt-1 text-muted">Admin mencocokkan ciri khusus dengan ciri rahasia dari penemu.</p></li>
        <li class="rounded-input bg-canvas p-4 text-center"><p class="font-bold">2. Lokasi pengambilan</p><p class="mt-1 text-muted">Kalau disetujui, admin mengirim lokasi, jadwal, dan kontak lewat notifikasi.</p></li>
        <li class="rounded-input bg-canvas p-4 text-center"><p class="font-bold">3. Ambil barang</p><p class="mt-1 text-muted">Datang ke lokasi, tunjukkan KTM. Kamu tidak perlu bertemu penemunya.</p></li>
    </ol>
</section>
@endsection
