{{-- Satu navigasi untuk semua halaman dan semua peran (tidak ada sidebar terpisah).
     Kiri: logo. Tengah: menu halaman. Kanan: notifikasi + menu akun.
     Di bawah lebar 1024 px, menu halaman pindah ke tombol ☰. --}}
@php
    $user = auth()->user();
    // [label, route, pola route yang dianggap aktif]
    $links = match ($user?->role) {
        'mahasiswa' => [
            ['Dashboard', 'dashboard', ['dashboard']],
            ['Katalog', 'katalog', ['katalog', 'katalog.*', 'klaim.create']],
            ['Buat Laporan', 'laporan.create', ['laporan.*']],
            ['Status Laporan', 'status.index', ['status.*']],
            ['Klaim Saya', 'klaim.index', ['klaim.index']],
        ],
        'admin' => [
            ['Dashboard', 'admin.dashboard', ['admin.dashboard']],
            ['Barang', 'admin.barang.index', ['admin.barang.*']],
            ['Pengguna', 'admin.pengguna.index', ['admin.pengguna.*']],
            ['Pesan', 'admin.pesan.index', ['admin.pesan.*']],
            ['Katalog', 'katalog', ['katalog', 'katalog.*']],
        ],
        default => [
            ['Katalog', 'katalog', ['katalog', 'katalog.*']],
            ['Buat Laporan', 'laporan.create', ['laporan.*']],
            ['Panduan', 'panduan', ['panduan']],
        ],
    };
    // Titik merah di lonceng; diperbarui JS tiap 60 detik (resources/js/lib/notif.js).
    $unread = $user ? $user->unreadNotifications()->count() : 0;
@endphp
<header class="sticky top-0 z-30 border-b tiny:static border-line/70 bg-white" data-nav>
    <div class="container-page flex h-[4.5rem] short:h-16 items-center justify-between gap-4">
        <div class="lg:flex-1">@include('partials.logo')</div>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            @foreach ($links as [$label, $route, $pola])
                <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs(...$pola)]) @if (request()->routeIs(...$pola)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="flex items-center justify-end gap-2 lg:flex-1">
            @if ($user)
                <a href="{{ route('notifikasi.index') }}" @class(['relative rounded-full p-2 hover:bg-canvas', 'bg-mint text-primary' => request()->routeIs('notifikasi.*'), 'text-ink' => ! request()->routeIs('notifikasi.*')]) aria-label="Notifikasi" title="Notifikasi">
                    <x-icon name="bell" />
                    <span data-notif-badge data-endpoint="{{ route('api.notifikasi.jumlah') }}">@if ($unread > 0)<span class="absolute top-1.5 right-1.5 h-2.5 w-2.5 rounded-full bg-[#e5364a] ring-2 ring-white"></span><span class="sr-only">{{ $unread }} belum dibaca</span>@endif</span>
                </a>
                <details class="relative" data-menu>
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full p-1 hover:bg-canvas sm:pr-3 [&::-webkit-details-marker]:hidden" aria-label="Menu akun">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-mint text-sm font-bold text-primary">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span class="hidden max-w-36 truncate text-sm font-bold sm:inline">{{ \Illuminate\Support\Str::words($user->name, 2, '') }}</span>
                        <x-icon name="chevron-down" class="hidden h-4 w-4 text-muted sm:block" />
                    </summary>
                    <div class="absolute right-0 z-10 mt-2 w-60 rounded-card border border-line bg-white p-2 shadow-[0_12px_32px_rgba(20,47,67,.14)]">
                        <div class="border-b border-line/70 px-3 pt-1 pb-3">
                            <p class="truncate text-sm font-bold">{{ $user->name }}</p>
                            <p class="mt-0.5 text-xs text-muted">{{ $user->isAdmin() ? 'Admin' : 'Mahasiswa' }}</p>
                        </div>
                        <a href="{{ route('akun.edit') }}" class="menu-item mt-2">Akun Saya</a>
                        <a href="{{ route('panduan') }}" class="menu-item">Panduan</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="menu-item w-full text-left text-error">Keluar</button>
                        </form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" class="btn-secondary btn-sm sm:px-5">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary btn-sm hidden sm:inline-flex sm:px-5">Daftar</a>
            @endif
            <button type="button" class="rounded-input p-2 text-ink hover:bg-canvas lg:hidden" data-nav-toggle aria-controls="menu-hp" aria-expanded="false" aria-label="Buka menu">
                <x-icon name="menu" />
            </button>
        </div>
    </div>

    {{-- Menu halaman untuk HP / tablet / jendela kecil --}}
    <nav id="menu-hp" class="border-t border-line/70 max-h-[calc(100dvh-4.5rem)] overflow-y-auto bg-white lg:hidden tiny:max-h-none" aria-label="Navigasi utama" data-nav-panel hidden>
        <div class="container-page grid gap-1 py-3">
            @foreach ($links as [$label, $route, $pola])
                <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs(...$pola)]) @if (request()->routeIs(...$pola)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            @guest
                <a href="{{ route('register') }}" class="btn-primary mt-2 sm:hidden">Daftar</a>
            @endguest
        </div>
    </nav>
</header>
