@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<x-page-title eyebrow="Notifikasi" title="Kabar terbaru untukmu"
              :subtitle="auth()->user()->isAdmin() ? 'Laporan dan klaim baru yang perlu kamu periksa.' : 'Perubahan status laporan dan klaim milikmu.'" />
{{-- Client-side rendering: isi diambil dari /api/notifikasi oleh resources/js/pages/notifikasi.js --}}
<section class="card mx-auto max-w-3xl" data-csr="notifikasi"
         data-endpoint="{{ route('api.notifikasi.index') }}"
         data-read-all-url="{{ route('api.notifikasi.baca-semua') }}">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg">Notifikasi saya</h2>
        <button type="button" class="btn-secondary btn-sm" data-baca-semua hidden>Tandai semua dibaca</button>
    </div>
    <div data-notif-list>
        <noscript><p class="py-8 text-center text-sm">Aktifkan JavaScript untuk melihat notifikasimu.</p></noscript>
    </div>
</section>
@endsection
