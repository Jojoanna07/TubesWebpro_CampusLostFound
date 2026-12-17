@extends('layouts.base')

@php
    $user = auth()->user();
    $role = $user?->role ?? 'guest';
    // [label, route, ikon]
    $links = match ($role) {
        'mahasiswa' => [
            ['Dashboard', 'dashboard', 'grid'],
            ['Laporan Barang', 'laporan.create', 'file'],
            ['Katalog Barang', 'katalog', 'search'],
            ['Klaim Barang', 'klaim.index', 'bag'],
            ['Status Laporan', 'status.index', 'clock'],
        ],
        'admin' => [
            ['Dashboard', 'admin.dashboard', 'grid'],
            ['Katalog Barang', 'katalog', 'search'],
            ['Notifikasi', 'notifikasi.index', 'bell'],
        ],
        default => [],
    };
    $isActive = fn (string $route) => request()->routeIs($route)
        || ($route === 'katalog' && request()->routeIs('katalog.*'))
        || ($route === 'klaim.index' && request()->routeIs('klaim.*'));
    $current = collect($links)->first(fn ($l) => $isActive($l[1]))[0] ?? trim($__env->yieldContent('title'));
    // Jumlah notifikasi belum dibaca (titik merah di lonceng; diperbarui JS tiap 60 detik).
    $unread = $user ? $user->unreadNotifications()->count() : 0;
@endphp

@section('body')
@if ($role === 'guest')
    {{-- ================= Tamu: navigasi atas ================= --}}
    <header class="border-b border-line/70 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            @include('partials.logo')
            <nav class="flex items-center gap-2 text-sm font-semibold sm:gap-5" aria-label="Navigasi utama">
                <a href="{{ route('katalog') }}" @class(['hidden sm:inline', 'text-primary' => request()->routeIs('katalog*'), 'text-muted hover:text-ink' => ! request()->routeIs('katalog*')])>Katalog Barang</a>
                <a href="{{ route('laporan.create') }}" class="hidden text-muted hover:text-ink sm:inline">Laporan Barang</a>
                <a href="{{ route('login') }}" class="btn-secondary btn-sm sm:px-6 sm:py-2.5">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary btn-sm sm:px-6 sm:py-2.5">Daftar</a>
            </nav>
        </div>
    </header>
    <main class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
        @include('partials.flash')
        @yield('content')
        @include('partials.footer')
    </main>
@else
    {{-- ================= Sudah login: sidebar + topbar ================= --}}
    <div class="lg:flex">
        {{-- Latar gelap saat sidebar dibuka di HP --}}
        <div class="fixed inset-0 z-30 bg-navy/50 lg:hidden" data-sidebar-overlay hidden></div>

        <aside id="sidebar" data-sidebar
               class="fixed inset-y-0 left-0 z-40 flex w-[264px] -translate-x-full flex-col bg-linear-to-b from-navy to-[#1a4a52] px-5 py-6 text-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex items-center justify-between">
                @include('partials.logo', ['dark' => true])
                <button type="button" class="rounded-input p-2 hover:bg-white/10 lg:hidden" data-sidebar-close aria-label="Tutup menu">
                    <x-icon name="x" />
                </button>
            </div>

            <nav class="mt-10 space-y-2" aria-label="Navigasi utama">
                @foreach ($links as [$label, $route, $icon])
                    <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => $isActive($route)]) @if ($isActive($route)) aria-current="page" @endif>
                        <x-icon :name="$icon" />{{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto space-y-5">
                <div class="rounded-card bg-white/10 p-4">
                    <p class="text-sm font-bold">Saling jaga, saling bantu.</p>
                    <p class="mt-2 text-xs text-white/80">Barang kecil, berarti besar bagi pemiliknya.</p>
                    <a href="{{ route('panduan') }}" class="mt-3 inline-flex items-center gap-1 text-xs font-bold hover:underline">Panduan penggunaan <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                </div>
                <div class="text-xs">
                    <p class="font-bold uppercase tracking-wide text-white/70">{{ $role === 'admin' ? 'Admin' : 'Mahasiswa' }}</p>
                    <div class="mt-2 flex items-center gap-2 text-sm">
                        <a href="{{ route('akun.edit') }}" class="hover:underline">Akun Saya</a>
                        <span aria-hidden="true">·</span>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="hover:underline">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-line/70 bg-white px-4 py-3 sm:px-8 sm:py-4">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" class="rounded-input p-2 text-ink hover:bg-canvas lg:hidden" data-sidebar-open aria-controls="sidebar" aria-label="Buka menu">
                        <x-icon name="menu" />
                    </button>
                    <p class="truncate text-sm text-muted"><span class="hidden sm:inline">Workspace / </span><span class="text-ink">{{ $current }}</span></p>
                </div>
                <div class="flex items-center gap-3 sm:gap-4">
                    <a href="{{ route('notifikasi.index') }}" class="relative rounded-full p-2 text-ink hover:bg-canvas" aria-label="Notifikasi">
                        <x-icon name="bell" />
                        <span data-notif-badge data-endpoint="{{ route('api.notifikasi.jumlah') }}">@if ($unread > 0)<span class="absolute top-1.5 right-1.5 h-2.5 w-2.5 rounded-full bg-[#e5364a] ring-2 ring-white"></span><span class="sr-only">{{ $unread }} belum dibaca</span>@endif</span>
                    </a>
                    <a href="{{ route('akun.edit') }}" class="flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-mint text-sm font-bold text-primary">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span class="hidden text-sm font-bold sm:inline">{{ \Illuminate\Support\Str::words($user->name, 2, '') }}</span>
                    </a>
                </div>
            </header>

            <main class="w-full max-w-[1160px] flex-1 px-4 py-8 sm:px-8 sm:py-10">
                @include('partials.flash')
                @yield('content')
                @include('partials.footer')
            </main>
        </div>
    </div>
@endif
@endsection
