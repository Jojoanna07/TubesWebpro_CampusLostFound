@extends('layouts.app')
@section('title', 'Laporan Barang')
@section('content')
@php $jenis = old('jenis', request('jenis')); @endphp
<x-page-title eyebrow="Laporan barang" title="Ceritakan barangmu. Kami bantu sisanya."
              subtitle="Isi informasi yang kamu ingat agar proses pencarian dan verifikasi lebih mudah.">
    <div class="mt-5 flex gap-2">
        <span class="chip chip-active">Buat laporan</span>
        <a href="{{ route('status.index', ['tab' => 'laporan']) }}" class="chip bg-transparent">Laporan saya</a>
    </div>
</x-page-title>

<div class="grid gap-6 lg:grid-cols-[minmax(0,700px)_minmax(0,1fr)]">
    <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" class="card space-y-5"
          data-validate novalidate>
        @csrf
        <h2 class="text-lg">Informasi barang</h2>

        {{-- Jenis laporan: dua pilihan besar --}}
        <fieldset>
            <legend class="sr-only">Jenis laporan</legend>
            <div class="grid gap-3 sm:grid-cols-2" data-jenis-group>
                @foreach (['hilang' => 'Barang hilang', 'ditemukan' => 'Barang ditemukan'] as $value => $label)
                    <label class="group flex cursor-pointer items-center gap-3 rounded-input border border-transparent bg-canvas px-4 py-3 text-sm font-bold has-[:checked]:border-primary has-[:checked]:bg-mint has-[:checked]:text-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary/30">
                        <input type="radio" name="jenis" value="{{ $value }}" class="sr-only" @checked($jenis === $value) required>
                        <x-icon name="bag" class="h-5 w-5 text-primary group-has-[:checked]:hidden" />
                        <x-icon name="check" class="hidden h-5 w-5 group-has-[:checked]:block" />
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('jenis')<p class="field-error">{{ $message }}</p>@else<p class="field-error" data-error-for="jenis" hidden>Pilih hilang atau ditemukan.</p>@enderror
        </fieldset>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Nama barang" name="nama" placeholder="Contoh: Dompet hitam" maxlength="100" />
            <x-select label="Kategori barang" name="kategori" placeholder="Pilih kategori" :options="\App\Models\Item::KATEGORI" required />
            <x-field label="Lokasi kejadian" name="lokasi" placeholder="Contoh: Perpustakaan" maxlength="150" />
            <x-field label="Tanggal kejadian" name="tanggal" type="date" max="{{ now()->toDateString() }}" />
        </div>

        {{-- Hanya untuk barang ditemukan: posisi barang sekarang (dipakai admin untuk serah terima) --}}
        <div data-only-ditemukan @if ($jenis !== 'ditemukan') hidden @endif>
            <x-field label="Barang sekarang ada di mana?" name="posisi_barang" :required="false" optional maxlength="150"
                     placeholder="Contoh: Dititipkan di pos satpam TULT / masih saya simpan"
                     hint="Admin memakai info ini untuk mengatur pengambilan oleh pemilik." />
        </div>

        <div>
            <label for="deskripsi" class="label">Deskripsi barang</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000" class="input bg-canvas @error('deskripsi') input-error @enderror"
                      placeholder="Warna, merek, dan ciri yang dapat dikenali publik…">{{ old('deskripsi') }}</textarea>
            @error('deskripsi')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <x-field label="Ciri rahasia · hanya dilihat admin" name="ciri_rahasia" :required="false" maxlength="500"
                 placeholder="Contoh: isi dompet atau tanda khusus" />

        {{-- Unggah foto --}}
        <div>
            <label for="foto" class="flex cursor-pointer items-start gap-4 rounded-input border border-dashed border-primary/50 bg-mint/40 p-5 hover:bg-mint/70 @error('foto') border-error bg-error-soft @enderror">
                <x-icon name="upload" class="mt-0.5 h-6 w-6 text-primary" />
                <span>
                    <span class="block text-sm font-bold text-primary" data-file-name>Klik untuk unggah foto barang</span>
                    <span class="mt-1 block text-xs text-muted">Opsional · JPG, PNG, atau WEBP · Maksimal 2 MB</span>
                </span>
            </label>
            <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-max-mb="2">
            @error('foto')<p class="field-error">{{ $message }}</p>@enderror
            <p class="field-error" data-error-for="foto" hidden></p>
        </div>

        <div class="grid gap-3 sm:grid-cols-[1.7fr_1fr]">
            <button class="btn-primary" data-loading-text="Mengirim laporan…">Kirim laporan</button>
            <a href="{{ route('dashboard') }}" class="btn-secondary">Batal</a>
        </div>
    </form>

    <aside class="space-y-5">
        <div class="rounded-card bg-mint p-6">
            <x-icon name="lock" class="h-7 w-7 text-primary" />
            <p class="mt-4 text-lg font-extrabold">Ciri rahasia tetap aman.</p>
            <p class="mt-3 text-sm text-muted">Detail ini hanya terlihat oleh admin untuk memverifikasi kepemilikan barang.</p>
        </div>
        <div class="card">
            <p class="font-extrabold">Laporan yang membantu</p>
            <ol class="mt-4 space-y-3 text-xs text-muted">
                <li>1. Gunakan nama yang jelas.</li>
                <li>2. Tulis lokasi sedetail mungkin.</li>
                <li>3. Tambahkan foto bila ada.</li>
            </ol>
            <p class="mt-4 text-xs text-primary">Admin akan memeriksa laporan sebelum tampil di katalog.</p>
        </div>
    </aside>
</div>
@endsection
