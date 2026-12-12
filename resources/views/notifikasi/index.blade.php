@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<x-page-title title="Notifikasi" subtitle="Kabar terbaru tentang laporan dan klaimmu" />
{{-- Client-side rendering: isi diambil dari /api/notifikasi oleh resources/js/pages/notifikasi.js --}}
<section class="panel mx-auto max-w-3xl" data-csr="notifikasi"
         data-endpoint="{{ route('api.notifikasi.index') }}"
         data-read-all-url="{{ route('api.notifikasi.baca-semua') }}">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg">Notifikasi Saya</h2>
        <button type="button" class="btn-primary" data-baca-semua hidden>Tandai semua dibaca</button>
    </div>
    <div data-notif-list>
        <noscript><p class="py-8 text-center text-sm">Aktifkan JavaScript untuk melihat notifikasimu.</p></noscript>
    </div>
</section>
@endsection