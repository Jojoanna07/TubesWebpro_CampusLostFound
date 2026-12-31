@extends('layouts.base')

@section('body')
<div class="flex min-h-dvh flex-col">
    @include('partials.header')

    <main class="container-page flex flex-1 flex-col justify-center py-6 sm:py-10 short:py-4">
        <div class="mx-auto w-full max-w-5xl">
            @include('partials.flash')
            <div class="grid overflow-hidden rounded-[24px] border border-line/70 bg-white shadow-[0_12px_40px_rgba(20,47,67,.08)] lg:grid-cols-[5fr_6fr]">
                {{-- Panel sambutan (hanya di layar lebar, supaya di HP form langsung terlihat) --}}
                <section class="hidden flex-col items-center justify-center bg-linear-to-br from-navy to-[#1a4a52] px-10 py-10 text-center short:py-6 text-white lg:flex">
                    <span class="flex h-16 w-16 items-center justify-center rounded-card bg-white/10"><x-icon name="bag" class="h-8 w-8 text-mint-strong" /></span>
                    <p class="mt-6 text-4xl font-extrabold leading-tight short:mt-4 short:text-3xl">Yang hilang,<br>bisa kembali.</p>
                    <p class="mt-4 max-w-xs text-balance text-sm text-white/85">Satu tempat untuk menemukan barangmu dan membantu teman kampus mendapatkannya kembali.</p>
                    <ul class="mt-6 space-y-3 short:mt-4 short:space-y-2 text-left text-sm">
                        @foreach (['Laporan terverifikasi oleh admin', 'Detail pribadi tetap terlindungi', 'Proses klaim yang lebih jelas'] as $poin)
                            <li class="flex items-center gap-3"><x-icon name="check" class="h-4 w-4 text-mint-strong" />{{ $poin }}</li>
                        @endforeach
                    </ul>
                </section>

                <section class="flex flex-col justify-center px-5 py-8 sm:px-10 sm:py-10 short:py-6">
                    @yield('content')
                </section>
            </div>
        </div>
    </main>

    @include('partials.footer')
</div>
@endsection
