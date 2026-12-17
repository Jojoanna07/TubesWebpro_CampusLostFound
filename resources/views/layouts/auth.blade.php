@extends('layouts.base')

@section('body')
<header class="border-b border-line/70 bg-white">
    <div class="flex items-center justify-between gap-4 px-4 py-4 sm:px-7">
        @include('partials.logo')
        <p class="hidden text-sm text-muted md:block">Temukan barangmu. Bantu sesamamu.</p>
        <a href="{{ route('katalog') }}" class="btn-secondary btn-sm sm:px-8 sm:py-3">Jelajahi katalog</a>
    </div>
</header>

<div class="grid min-h-[calc(100vh-73px)] lg:grid-cols-[600px_1fr]">
    {{-- Panel kiri (di HP jadi banner ringkas di atas form) --}}
    <section class="bg-linear-to-br from-navy to-[#1a4a52] px-6 py-10 text-white sm:px-16 lg:py-16">
        <span class="inline-block rounded-md bg-white/10 px-2 py-1 text-xs font-bold uppercase">Dari kampus, untuk kampus</span>
        <h1 class="mt-6 text-4xl font-extrabold leading-tight text-white sm:text-5xl">Yang hilang,<br>bisa kembali.</h1>
        <p class="mt-5 max-w-md text-base text-white/90 sm:text-lg">Satu tempat untuk menemukan barangmu dan membantu teman kampus mendapatkannya kembali.</p>

        <div class="mt-8 hidden max-w-md rounded-[24px] bg-[#1d5a5a]/70 p-6 lg:block">
            <div class="rounded-card bg-white p-5 text-ink">
                <x-icon name="bag" class="h-7 w-7 text-primary" />
                <p class="mt-3 text-lg font-extrabold">Ada yang menemukan.</p>
                <p class="mt-2 text-sm text-muted">Sekarang giliran kami<br>membantu mengembalikan.</p>
                <span class="pill mt-3 rounded-md bg-mint text-primary">Terhubung kembali</span>
            </div>
        </div>

        <ul class="mt-8 hidden space-y-3 text-sm lg:block">
            @foreach (['Laporan terverifikasi oleh admin', 'Detail pribadi tetap terlindungi', 'Proses klaim yang lebih jelas'] as $poin)
                <li class="flex items-center gap-3"><x-icon name="check" class="h-4 w-4" />{{ $poin }}</li>
            @endforeach
        </ul>
        <p class="mt-6 hidden text-xs text-white/80 lg:block">Campus Lost &amp; Found / {{ now()->year }}</p>
    </section>

    <section class="flex items-start justify-center bg-canvas px-4 py-10 sm:px-10 lg:py-16">
        <div class="w-full max-w-[724px]">
            @include('partials.flash')
            <div class="card sm:p-10">
                @yield('content')
            </div>
            <p class="mt-6 text-xs text-muted">Dengan melanjutkan, kamu menyetujui ketentuan dan kebijakan privasi.</p>
        </div>
    </section>
</div>
@endsection
