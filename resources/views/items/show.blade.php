@extends('layouts.app')
@section('title', $item->nama)
@section('content')
<header class="mb-6 rounded-card bg-navy px-6 py-7 text-white sm:px-8">
    <p class="flex flex-wrap gap-x-3 text-xs font-extrabold uppercase tracking-wide text-mint-strong">
        <a href="{{ route('katalog') }}" class="hover:underline">Katalog barang</a><span aria-hidden="true">/</span><span>Detail</span>
    </p>
    <h1 class="mt-2 text-2xl text-white sm:text-3xl">{{ $item->nama }}</h1>
    <p class="mt-1 text-sm text-white/80">Campus Lost &amp; Found</p>
</header>

<article class="card grid gap-8 sm:p-8 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
    <div class="flex aspect-[4/3] items-center justify-center overflow-hidden rounded-card bg-linear-to-br {{ $item->tone }}">
        @if ($item->foto_url)
            <img src="{{ $item->foto_url }}" alt="Foto {{ $item->nama }}" class="h-full w-full object-cover">
        @else
            <x-icon :name="$item->ikon" class="h-24 w-24 text-primary" />
        @endif
    </div>

    <div>
        <div class="flex flex-wrap gap-2">
            <x-badge :type="$item->jenis" class="px-5" />
            @unless ($item->status === 'terverifikasi')<x-badge :type="$item->status" />@endunless
        </div>
        <h2 class="mt-4 text-2xl">{{ $item->nama }}</h2>
        <dl class="mt-4 grid grid-cols-[96px_1fr] gap-y-3 text-sm sm:text-base">
            <dt class="text-muted">Kategori</dt><dd>{{ $item->kategori }}</dd>
            <dt class="text-muted">Lokasi</dt><dd>{{ $item->lokasi }}</dd>
            <dt class="text-muted">Tanggal</dt><dd>{{ $item->tanggal_label }}</dd>
            @if ($item->deskripsi)
                <dt class="text-muted">Deskripsi</dt><dd>{{ $item->deskripsi }}</dd>
            @endif
        </dl>

        @if ($item->status === 'dikembalikan')
            <p class="mt-5 rounded-input bg-mint px-4 py-3 text-sm font-semibold text-primary">Barang ini sudah kembali ke pemiliknya.</p>
        @elseif ($item->jenis === 'hilang' && $item->isPublik())
            <p class="mt-5 rounded-input bg-canvas px-4 py-3 text-sm text-muted">Menemukan barang ini? <a href="{{ route('laporan.create', ['jenis' => 'ditemukan']) }}" class="font-bold text-primary hover:underline">Laporkan sebagai barang ditemukan</a> supaya admin bisa mempertemukannya.</p>
        @endif

        <div class="mt-6 flex flex-wrap gap-3">
            @if ($item->bisaDiklaim())
                @guest
                    <a href="{{ route('login') }}" class="btn-primary">Masuk untuk mengajukan klaim</a>
                @else
                    @if ($bisaKlaim)
                        <a href="{{ route('klaim.create', $item) }}" class="btn-primary">Ini barangku, ajukan klaim</a>
                    @elseif ($sudahMengklaim)
                        <a href="{{ route('klaim.index') }}" class="btn-mint">Klaim kamu sedang diproses</a>
                    @endif
                @endguest
            @endif
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('katalog') }}" class="btn-secondary min-w-40"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        </div>
    </div>
</article>
@endsection
