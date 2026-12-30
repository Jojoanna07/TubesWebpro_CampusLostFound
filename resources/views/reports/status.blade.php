@extends('layouts.app')
@section('title', 'Status Laporan')
@section('content')
<x-page-title eyebrow="Status laporan" title="Semua progres, dalam satu tempat."
              subtitle="Pantau proses verifikasi laporan, klaim, dan pengembalian barangmu." />

{{-- Client-side rendering: gabungan /api/laporan-saya dan /api/klaim-saya (resources/js/pages/status.js) --}}
<div data-csr="status" data-endpoint="{{ route('api.laporan.saya') }}" data-klaim-endpoint="{{ route('api.klaim.saya') }}"
     data-create-url="{{ route('laporan.create') }}" data-tab="{{ request('tab', 'semua') }}">
    <div class="mb-6 flex flex-wrap justify-center gap-2" data-status-tabs>
        <button type="button" class="chip" data-tab="semua">Semua <span data-n="semua"></span></button>
        <button type="button" class="chip" data-tab="laporan">Laporan saya <span data-n="laporan"></span></button>
        <button type="button" class="chip" data-tab="klaim">Klaim saya <span data-n="klaim"></span></button>
    </div>

    <section class="card overflow-hidden p-0 sm:p-6">
        <div data-status-list>
            <noscript><p class="p-6 text-center text-sm">Aktifkan JavaScript untuk melihat laporanmu.</p></noscript>
        </div>
    </section>

    <section class="card mt-6" data-status-journey hidden></section>
</div>
@endsection
