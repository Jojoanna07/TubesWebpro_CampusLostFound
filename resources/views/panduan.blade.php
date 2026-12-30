@extends('layouts.app')
@section('title', 'Panduan')
@section('content')
@php
    $alur = [
        ['01', 'Akses akun', ['Daftar akun (nama, NIM, email, no. HP opsional)', 'Masuk', 'Dashboard mahasiswa atau dashboard admin']],
        ['02', 'Pencarian', ['Katalog publik (tanpa login)', 'Filter nama, kategori, lokasi, jenis', 'Lihat detail barang']],
        ['03', 'Pelaporan', ['Formulir laporan', 'Pilih hilang atau ditemukan', 'Admin memverifikasi', 'Tampil di katalog']],
        ['04', 'Kepemilikan', ['Buka barang ditemukan', 'Ajukan klaim + ciri khusus', 'Admin memeriksa', 'Lokasi & jadwal pengambilan dikirim']],
        ['05', 'Serah terima', ['Penemu menitipkan barang ke lokasi admin', 'Pemilik mengambil dengan KTM', 'Admin konfirmasi pengembalian', 'Status: Selesai']],
        ['06', 'Turunkan dari katalog (admin)', ['Buka detail barang atau dashboard admin', 'Turunkan + tulis alasan', 'Pelapor dapat notifikasi, klaim yang menunggu ditolak', 'Bisa ditampilkan lagi']],
        ['07', 'Lupa password', \App\Mail\PesanAkun::aktif()
            ? ['Klik "Lupa password?" di halaman masuk', 'Tulis email akunmu', 'Buka link yang dikirim ke email itu', 'Buat password baru']
            : ['Klik "Lupa password?" di halaman masuk', 'Admin (atau admin lain, kalau yang lupa admin) membuat link', 'Link dikirim ke WhatsApp atau email yang terdaftar', 'Buat password baru']],
    ];
@endphp
<x-page-title eyebrow="Panduan penggunaan" title="Cara kerja Campus Lost & Found"
              subtitle="Dari laporan sampai barang kembali ke pemiliknya, tanpa harus bertemu langsung dengan penemu." />

<div class="space-y-4">
    @foreach ($alur as [$no, $judul, $langkah])
        <section class="card">
            <h2 class="text-center text-lg"><span class="mr-3 text-muted">{{ $no }}</span>{{ $judul }}</h2>
            <ol class="mt-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-center">
                @foreach ($langkah as $i => $l)
                    <li @class(['rounded-input px-4 py-3 text-center text-sm font-bold', 'bg-primary text-white' => $i === 0, 'border border-line bg-white' => $i > 0])>{{ $l }}</li>
                    @if (! $loop->last)<li aria-hidden="true" class="hidden text-muted sm:block">→</li>@endif
                @endforeach
            </ol>
        </section>
    @endforeach
</div>

<div class="mt-6 grid gap-5 md:grid-cols-2">
    <section class="card" id="notifikasi">
        <h2 class="text-lg">Notifikasi per akun</h2>
        <ul class="mt-4 space-y-2 text-sm text-muted">
            <li><b class="text-ink">Pelapor</b> mendapat kabar saat laporannya diverifikasi, ditolak, diturunkan dari katalog, atau ditampilkan lagi.</li>
            <li><b class="text-ink">Pengklaim</b> mendapat kabar saat klaim disetujui (beserta lokasi, jadwal, dan kontak pengambilan) atau ditolak.</li>
            <li><b class="text-ink">Penemu</b> diberi tahu saat barang temuannya diklaim dan saat sudah kembali.</li>
            <li><b class="text-ink">Admin</b> mendapat kabar setiap ada laporan baru atau klaim baru.</li>
            <li>Setiap akun hanya melihat notifikasinya sendiri.</li>
        </ul>
    </section>
    <section class="card" id="privasi">
        <h2 class="text-lg">Privasi</h2>
        <ul class="mt-4 space-y-2 text-sm text-muted">
            <li>Ciri rahasia barang dan bukti klaim hanya dilihat admin.</li>
            <li>Nama dan kontak pelapor tidak tampil di katalog.</li>
            <li>Barang tanpa foto memakai foto ilustrasi (diberi label "Foto ilustrasi"), jadi bukan foto barang aslinya.</li>
            <li>Serah terima lewat admin, jadi penemu dan pemilik tidak perlu bertukar nomor.</li>
        </ul>
    </section>
    <section class="card text-center md:col-span-2" id="kontak">
        <h2 class="text-lg">Hubungi admin</h2>
        <p class="mt-3 text-sm text-muted">
            @if (config('campus.kontak_admin'))
                {{ config('campus.kontak_admin') }}
            @else
                Lokasi dan kontak pengambilan barang dikirim admin lewat notifikasi setelah klaimmu disetujui.
            @endif
        </p>
    </section>
</div>
@endsection
