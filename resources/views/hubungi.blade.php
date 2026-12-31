@extends('layouts.app')
@section('title', 'Hubungi Admin')
@section('content')
<x-page-title eyebrow="Hubungi admin" title="Ada yang bisa dibantu?"
              subtitle="Tulis pertanyaan, kendala, atau saranmu. Pesannya langsung masuk ke semua admin." />

<form method="POST" action="{{ route('hubungi.kirim') }}" class="card mx-auto max-w-2xl space-y-5" data-validate novalidate>
    @csrf
    @if ($user)
        <p class="rounded-input bg-canvas px-4 py-3 text-sm text-muted">Dikirim sebagai <span class="font-bold text-ink">{{ $user->name }}</span>. Balasannya muncul di notifikasimu.</p>
    @else
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Nama" name="nama" placeholder="Namamu" maxlength="100" autocomplete="name" />
            <x-field label="Email" name="email" type="email" placeholder="nama@email.com" maxlength="150" autocomplete="email" />
        </div>
    @endif
    <x-select label="Tentang apa?" name="topik" placeholder="Pilih topik" :options="\App\Models\PesanKontak::TOPIK" required />
    <div>
        <label for="isi" class="label">Pesan</label>
        <textarea id="isi" name="isi" rows="5" required minlength="10" maxlength="1000" class="input @error('isi') input-error @enderror" placeholder="Ceritakan dengan singkat dan jelas…">{{ old('isi') }}</textarea>
        @error('isi')<p class="field-error">{{ $message }}</p>@enderror
        <p class="hint">Jangan tulis password atau kode verifikasi. Admin tidak akan pernah memintanya.</p>
    </div>
    {{-- Kolom jebakan untuk bot --}}
    <div class="absolute -left-[9999px]" aria-hidden="true">
        <label>Situs web <input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label>
    </div>
    <button class="btn-primary w-full" data-loading-text="Mengirim…">Kirim pesan</button>
    @if (config('campus.kontak_admin'))
        <p class="text-center text-sm text-muted">{{ config('campus.kontak_admin') }}</p>
    @endif
</form>

@if ($pesan->isNotEmpty())
    <section id="pesanmu" class="mx-auto mt-8 max-w-2xl scroll-mt-24">
        <h2 class="mb-4 text-lg">Pesanmu</h2>
        <ul class="space-y-3">
            @foreach ($pesan as $p)
                <li class="card">
                    <p class="text-xs text-muted">{{ $p->topik }} · {{ $p->created_at->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i') }}</p>
                    <p class="mt-2 text-sm break-words whitespace-pre-line">{{ $p->isi }}</p>
                    @if ($p->balasan)
                        <p class="mt-3 rounded-input bg-mint px-4 py-3 text-sm break-words whitespace-pre-line"><span class="font-bold text-primary">Balasan admin:</span> {{ $p->balasan }}</p>
                    @else
                        <p class="mt-3 text-xs font-bold text-muted">{{ $p->selesai_at ? 'Sudah dibaca admin' : 'Menunggu balasan' }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
