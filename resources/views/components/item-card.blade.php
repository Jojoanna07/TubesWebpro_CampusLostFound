@props(['item'])
{{-- Sama dengan itemCard() di resources/js/lib/ui.js --}}
<article class="card flex flex-col p-4 sm:p-5">
    <div class="relative flex h-36 items-center justify-center overflow-hidden rounded-input bg-linear-to-br {{ $item->tone }}">
        @if ($item->foto_url)
            <img src="{{ $item->foto_url }}" alt="" class="h-full w-full object-cover" loading="lazy">
        @else
            <x-icon :name="$item->ikon" class="h-14 w-14 text-primary" />
        @endif
        <span @class(['pill absolute top-2.5 left-2.5 bg-white', 'text-primary' => $item->jenis === 'ditemukan', 'text-warning' => $item->jenis === 'hilang'])>{{ $item->jenis === 'hilang' ? 'Hilang' : 'Ditemukan' }}</span>
    </div>
    <h3 class="mt-4 text-lg font-extrabold">{{ $item->nama }}</h3>
    <p class="mt-2 text-xs text-muted">{{ $item->kategori }}</p>
    <p class="mt-3 text-xs text-muted">{{ $item->lokasi }}</p>
    <p class="mt-1 text-xs text-muted">{{ $item->tanggal_pendek }}</p>
    <a href="{{ route('katalog.show', $item) }}" class="btn-secondary mt-4">Lihat detail <x-icon name="arrow-right" class="h-4 w-4" /></a>
</article>
