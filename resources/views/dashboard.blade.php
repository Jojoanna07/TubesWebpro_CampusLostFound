@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<x-page-title eyebrow="Dashboard" :title="'Halo, '.\Illuminate\Support\Str::words(auth()->user()->name, 1, '').'.'"
              subtitle="Mari bantu barang yang hilang menemukan jalan pulang." />

@foreach ($siapDiambil as $claim)
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-card border border-primary/30 bg-mint p-5">
        <div class="flex items-start gap-3">
            <x-icon name="pin" class="mt-0.5 h-6 w-6 text-primary" />
            <div>
                <p class="font-extrabold">"{{ $claim->item->nama }}" siap diambil</p>
                <p class="mt-1 text-sm text-muted">{{ $claim->lokasi_pengambilan }} · {{ $claim->jadwal_pengambilan }}@if ($claim->kontak_pengambilan) · {{ $claim->kontak_pengambilan }}@endif</p>
            </div>
        </div>
        <a href="{{ route('klaim.index') }}" class="btn-primary btn-sm">Lihat detail</a>
    </div>
@endforeach

<section class="flex flex-col gap-5 rounded-card bg-linear-to-r from-navy to-[#1a5a56] p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
    <div>
        <h2 class="text-xl text-white sm:text-2xl">Kehilangan atau menemukan sesuatu?</h2>
        <p class="mt-2 text-sm text-white/85">Buat laporan, lalu biarkan komunitas kampus membantu.</p>
    </div>
    <a href="{{ route('laporan.create') }}" class="btn-mint sm:min-w-60"><x-icon name="plus" class="h-4 w-4" /> Buat laporan</a>
</section>

<div class="mt-6 grid gap-4 sm:grid-cols-3">
    @foreach ($stats as [$icon, $value, $label])
        <div class="card text-center">
            <div class="flex items-center justify-center gap-3">
                <x-icon :name="$icon" class="h-6 w-6 text-primary" />
                <p class="text-3xl font-extrabold">{{ str_pad($value, 2, '0', STR_PAD_LEFT) }}</p>
            </div>
            <p class="mt-4 text-sm text-muted">{{ $label }}</p>
        </div>
    @endforeach
</div>

<div class="mt-10 mb-5 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
    <h2 class="text-xl">Baru ditemukan</h2>
    <a href="{{ route('katalog', ['status' => 'ditemukan']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline">Lihat semua barang <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
</div>
@if ($baru->isEmpty())
    <p class="card text-center text-sm text-muted">Belum ada barang temuan yang terverifikasi.</p>
@else
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($baru as $item)
            <x-item-card :item="$item" />
        @endforeach
    </div>
@endif
@endsection
