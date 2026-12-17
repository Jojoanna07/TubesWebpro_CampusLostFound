@extends('layouts.app')
@section('title', 'Klaim Barang')
@section('content')
<x-page-title eyebrow="Klaim barang" title="Kenali barangmu. Ajukan klaimnya."
              subtitle="Bantu admin memastikan barang kembali kepada pemilik yang tepat." />

<div class="grid gap-6 lg:grid-cols-[340px_minmax(0,1fr)] lg:items-start">
    <x-item-card :item="$item" />

    <form method="POST" action="{{ route('klaim.store') }}" enctype="multipart/form-data" class="card space-y-5" data-validate novalidate>
        @csrf
        <input type="hidden" name="item_id" value="{{ $item->id }}">
        <div>
            <h2 class="text-lg">Verifikasi kepemilikan</h2>
            <p class="mt-3 text-xs text-muted">{{ $item->nama }} · {{ $item->jenis === 'hilang' ? 'Hilang' : 'Ditemukan' }} di {{ $item->lokasi }}</p>
        </div>

        <x-field label="Nama pemilik barang" name="nama_pemilik" placeholder="Nama sesuai identitas" maxlength="100"
                 value="{{ auth()->user()->name }}" />

        <div>
            <label for="bukti_teks" class="label">Ciri khusus yang kamu ingat</label>
            <textarea id="bukti_teks" name="bukti_teks" rows="3" required maxlength="1000"
                      class="input @error('bukti_teks') input-error @enderror"
                      placeholder="Jelaskan detail yang hanya diketahui pemilik (isi, stiker, goresan, nomor seri)">{{ old('bukti_teks') }}</textarea>
            @error('bukti_teks')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <x-field label="Kontak yang dapat dihubungi" name="kontak" placeholder="Email atau nomor telepon" maxlength="100"
                 value="{{ auth()->user()->no_hp ?: auth()->user()->email }}" />

        <div>
            <label for="bukti_foto" class="label">Foto bukti kepemilikan <span class="font-normal text-muted">· Opsional</span></label>
            <input id="bukti_foto" name="bukti_foto" type="file" accept="image/jpeg,image/png,image/webp" data-max-mb="2"
                   class="input file:mr-3 file:rounded-md file:border-0 file:bg-mint file:px-3 file:py-1 file:text-xs file:font-bold file:text-primary @error('bukti_foto') input-error @enderror">
            <p class="hint">Contoh: foto lama kamu dengan barang ini, atau nota pembelian. Maksimal 2 MB.</p>
            @error('bukti_foto')<p class="field-error">{{ $message }}</p>@enderror
            <p class="field-error" data-error-for="bukti_foto" hidden></p>
        </div>

        <div class="rounded-card bg-mint p-5 text-sm text-primary">
            <x-icon name="lock" class="h-5 w-5" />
            <p class="mt-3">Ciri khusus dan kontak hanya diperiksa oleh admin.</p>
        </div>

        <button class="btn-primary w-full" data-loading-text="Mengirim klaim…">Ajukan klaim</button>
        <p class="text-xs text-muted">Admin akan menghubungimu setelah verifikasi selesai.</p>
    </form>
</div>

<section class="card mt-6">
    <h2 class="text-lg">Setelah mengajukan klaim</h2>
    <ol class="mt-4 flex flex-col gap-2 text-sm text-muted sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
        <li>01 Admin meninjau</li><li aria-hidden="true" class="hidden sm:block">→</li>
        <li>02 Konfirmasi kepemilikan</li><li aria-hidden="true" class="hidden sm:block">→</li>
        <li>03 Ambil barang di lokasi yang ditentukan admin</li>
    </ol>
</section>
@endsection
