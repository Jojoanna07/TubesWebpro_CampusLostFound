@extends('layouts.app')
@section('title', $item->nama)
@section('content')
<nav class="mb-5 flex flex-wrap items-center gap-x-2 text-sm text-muted" aria-label="Breadcrumb">
    <a href="{{ route('katalog') }}" class="font-semibold text-primary hover:underline">Katalog</a><span aria-hidden="true">/</span><span>{{ $item->nama }}</span>
</nav>

<article class="card grid gap-8 sm:p-8 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
    <div class="relative flex aspect-[4/3] items-center justify-center overflow-hidden rounded-card bg-linear-to-br {{ $item->tone }}">
        <x-item-gambar :item="$item" icon-class="h-24 w-24" />
    </div>

    <div>
        <div class="flex flex-wrap gap-2">
            <x-badge :type="$item->jenis" class="px-5" />
            @unless ($item->status === 'terverifikasi')<x-badge :type="$item->status" />@endunless
        </div>
        <h1 class="mt-4 text-2xl sm:text-3xl">{{ $item->nama }}</h1>
        <dl class="mt-4 grid grid-cols-[96px_1fr] gap-y-3 text-sm sm:text-base">
            <dt class="text-muted">Kategori</dt><dd>{{ $item->kategori }}</dd>
            <dt class="text-muted">Lokasi</dt><dd>{{ $item->lokasi }}</dd>
            <dt class="text-muted">Tanggal</dt><dd>{{ $item->tanggal_label }}</dd>
            @if ($item->deskripsi)
                <dt class="text-muted">Deskripsi</dt><dd>{{ $item->deskripsi }}</dd>
            @endif
        </dl>

        @if ($item->status === 'diturunkan')
            <p class="mt-5 rounded-input bg-canvas px-4 py-3 text-sm text-muted"><span class="font-bold text-ink">Diturunkan dari katalog oleh admin.</span> Alasan: {{ $item->alasan_penolakan }}</p>
        @endif
        @if ($item->status === 'ditolak' && auth()->user()?->isAdmin())
            <p class="mt-5 rounded-input bg-canvas px-4 py-3 text-sm text-muted"><span class="font-bold text-ink">Ditolak admin.</span> Alasan: {{ $item->alasan_penolakan }}</p>
        @endif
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

        @if (auth()->user()?->isAdmin() && ($item->bisaDiturunkan() || $item->bisaDinaikkan()))
            {{-- Panel admin: turunkan dari katalog / tampilkan lagi --}}
            <section class="mt-8 rounded-card border border-line p-5" aria-labelledby="kelola-judul">
                <h3 id="kelola-judul" class="flex items-center gap-2 text-base"><x-icon name="shield" class="h-5 w-5 text-primary" /> Kelola sebagai admin</h3>
                @if ($item->bisaDinaikkan())
                    <p class="mt-2 text-sm text-muted">Barang ini tidak tampil di katalog. Naikkan kalau alasannya sudah tidak berlaku. Pelapor mendapat notifikasi.</p>
                    <form method="POST" action="{{ route('admin.laporan.tampilkan', $item) }}" class="mt-4">
                        @csrf
                        <button class="btn-primary"><x-icon name="eye" class="h-4 w-4" /> {{ $item->status === 'ditolak' ? 'Naikkan ke katalog' : 'Tampilkan lagi di katalog' }}</button>
                    </form>
                @elseif ($menungguDiambil)
                    <p class="mt-2 rounded-input bg-warning-soft px-4 py-3 text-sm text-warning">Barang ini sedang menunggu diambil pemiliknya, jadi belum bisa diturunkan. Tolak dulu klaim yang disetujui di <a href="{{ route('admin.dashboard') }}#klaim" class="font-bold underline">dashboard</a>.</p>
                @else
                    <p class="mt-2 text-sm text-muted">Salah verifikasi atau datanya tidak pantas? Turunkan dari katalog. Laporan tidak dihapus, pelapor mendapat notifikasi berisi alasanmu, dan barang bisa ditampilkan lagi nanti.</p>
                    <form method="POST" action="{{ route('admin.laporan.turunkan', $item) }}" class="mt-4 space-y-3">
                        @csrf
                        <x-field name="alasan" label="Alasan diturunkan" placeholder="Mis. salah verifikasi, barang sudah diambil langsung" required maxlength="500" />
                        @if ($klaimMenunggu > 0)
                            <p class="text-sm text-warning">{{ $klaimMenunggu }} klaim yang masih menunggu akan otomatis ditolak.</p>
                        @endif
                        <button class="btn-danger"><x-icon name="eye-off" class="h-4 w-4" /> Turunkan dari katalog</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
</article>
@endsection
