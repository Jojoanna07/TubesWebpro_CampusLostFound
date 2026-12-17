@props(['type' => 'menunggu'])
@php
    // Sama dengan BADGES di resources/js/lib/ui.js
    $map = [
        'ditemukan'    => ['Ditemukan', 'bg-mint text-primary'],
        'hilang'       => ['Hilang', 'bg-warning-soft text-warning'],
        'menunggu'     => ['Menunggu verifikasi', 'bg-warning-soft text-warning'],
        'terverifikasi'=> ['Tampil di katalog', 'bg-mint text-primary'],
        'peninjauan'   => ['Dalam peninjauan', 'bg-warning-soft text-warning'],
        'disetujui'    => ['Siap diambil', 'bg-primary text-white'],
        'ditolak'      => ['Ditolak', 'bg-error-soft text-error'],
        'dikembalikan' => ['Selesai', 'bg-mint text-primary'],
        'diturunkan'   => ['Diturunkan', 'bg-canvas text-muted'],
    ];
    [$text, $cls] = $map[$type] ?? [ucfirst($type), 'bg-canvas text-muted'];
@endphp
<span {{ $attributes->merge(['class' => "pill $cls"]) }}>{{ $text }}</span>
