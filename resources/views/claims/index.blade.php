@extends('layouts.app')
@section('title', 'Klaim Barang')
@section('content')
<x-page-title title="Klaim Barang" subtitle="Pantau klaim kepemilikan yang kamu ajukan" />
{{-- Client-side rendering: isi diambil dari /api/klaim-saya oleh resources/js/pages/klaim.js --}}
<section class="panel mx-auto max-w-3xl" data-csr="klaim" data-endpoint="{{ route('api.klaim.saya') }}">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg">Klaim Saya</h2>
        <a href="{{ route('katalog', ['status' => 'ditemukan']) }}" class="btn-primary">Cari barang untuk diklaim</a>
    </div>
    <div class="overflow-x-auto" data-klaim-list>
        <noscript><p class="py-8 text-center text-sm">Aktifkan JavaScript untuk melihat klaimmu.</p></noscript>
    </div>
</section>
@endsection
