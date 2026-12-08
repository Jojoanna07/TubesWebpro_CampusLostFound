@extends('layouts.app')
@section('title', 'Status Laporan')
@section('content')
<x-page-title title="Status Laporan" subtitle="Pantau laporan dan klaim milikmu" />
{{-- Client-side rendering: isi diambil dari /api/laporan-saya oleh resources/js/pages/status.js --}}
<section class="panel mx-auto max-w-3xl" data-csr="status" data-endpoint="{{ route('api.laporan.saya') }}" data-create-url="{{ route('laporan.create') }}">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg">Laporan Saya</h2>
        <a href="{{ route('klaim.index') }}" class="text-sm font-bold underline">Lihat klaim saya</a>
    </div>
    <div data-status-list>
        <noscript><p class="py-8 text-center text-sm">Aktifkan JavaScript untuk melihat laporanmu.</p></noscript>
    </div>
</section>
@endsection
