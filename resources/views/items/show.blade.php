@extends('layouts.app')
@section('title', $item['nama'])
@section('content')
<x-page-title title="Detail Barang" subtitle="Informasi lengkap laporan" />
<article class="panel mx-auto max-w-2xl">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <h2 class="text-2xl">{{ $item['nama'] }}</h2>
        <x-badge :type="$item['tipe']" />
    </div>
    @if ($item->foto_url)
        <img src="{{ $item->foto_url }}" alt="Foto {{ $item->nama }}" class="mt-4 h-64 w-full rounded-lg object-contain bg-field">
    @else
        <div class="mt-4 flex h-48 items-center justify-center rounded-lg bg-field text-sm text-neutral-400">Tidak ada foto</div>
    @endif
    <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="font-display font-bold italic">Kategori</dt><dd>{{ $item['kategori'] }}</dd></div>
        <div><dt class="font-display font-bold italic">Lokasi kejadian</dt><dd>{{ $item['lokasi'] }}</dd></div>
        <div><dt class="font-display font-bold italic">Tanggal</dt><dd>{{ $item->tanggal_label }}</dd></div>
        <div class="sm:col-span-2"><dt class="font-display font-bold italic">Deskripsi</dt><dd>{{ $item['deskripsi'] }}</dd></div>
    </dl>
    <div class="mt-6 flex flex-wrap gap-3">
        @if ($item->bisaDiklaim())
            @guest
                <a href="{{ route('login') }}" class="btn-primary">Login untuk mengajukan klaim</a>
            @else
                @if ($bisaKlaim)
                    <a href="{{ route('klaim.create', $item) }}" class="btn-primary">Ajukan klaim</a>
                @elseif ($sudahMengklaim)
                    <span class="text-sm font-semibold">Klaim kamu sedang diproses.</span>
                @endif
            @endguest
        @endif
        <a href="{{ route('katalog') }}" class="btn-muted">Kembali ke katalog</a>
    </div>
</article>
@endsection
