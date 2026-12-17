@props(['item', 'iconClass' => 'h-14 w-14'])
{{-- Isi kotak gambar barang. Sama dengan itemVisual() di resources/js/lib/ui.js.
     Ikon tetap ada di belakang foto, jadi kalau foto gagal dimuat (onerror) ikonnya yang terlihat. --}}
<x-icon :name="$item->ikon" class="{{ $iconClass }} text-primary" />
<img src="{{ $item->gambar_url }}" alt="{{ $item->gambar_ilustrasi ? '' : 'Foto '.$item->nama }}"
     class="absolute inset-0 h-full w-full object-cover" loading="lazy" onerror="this.parentNode.querySelector('[data-foto-label]')?.remove(); this.remove()">
@if ($item->gambar_ilustrasi)
    <span data-foto-label class="absolute right-2 bottom-2 rounded-full bg-navy/75 px-2 py-0.5 text-[10px] font-bold text-white" title="Belum ada foto asli dari pelapor">Foto ilustrasi</span>
@endif
