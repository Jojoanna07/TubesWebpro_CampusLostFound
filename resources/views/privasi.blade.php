@extends('layouts.app')
@section('title', 'Privasi')
@section('content')
<x-page-title eyebrow="Privasi" title="Datamu dipakai seperlunya"
              subtitle="Apa yang disimpan website ini, siapa yang bisa melihatnya, dan cara menghapusnya." />
@php
    $bagian = [
        ['eye', 'Yang bisa dilihat semua orang', ['Nama barang, kategori, lokasi, tanggal, deskripsi, dan foto dari laporan yang sudah diverifikasi.', 'Nama dan kontak pelapor tidak ditampilkan di katalog.', 'Barang tanpa foto memakai gambar berlabel "Foto ilustrasi", jadi itu bukan foto barang aslinya.']],
        ['lock', 'Yang hanya dilihat admin', ['Ciri rahasia barang, bukti klaim, dan kontakmu, untuk memastikan barang kembali ke pemiliknya.', 'Data akunmu: nama, NIM, email, nomor HP, waktu daftar, dan login terakhir.', 'Pesan yang kamu kirim lewat Hubungi Admin.']],
        ['shield', 'Keamanan akun', ['Password disimpan dalam bentuk teracak, jadi admin pun tidak bisa membacanya.', 'Link password baru hanya bisa dipakai sekali dan ada batas waktunya.', 'Serah terima lewat admin, jadi penemu dan pemilik tidak perlu bertukar nomor.']],
        ['x', 'Menghapus datamu', ['Minta lewat Hubungi Admin kalau akunmu mau dihapus.', 'Laporan, klaim, foto, dan pesan dari akunmu ikut terhapus dan tidak bisa dikembalikan.']],
    ];
@endphp
<div class="mx-auto grid max-w-5xl gap-5 md:grid-cols-2">
    @foreach ($bagian as [$ikon, $judul, $isi])
        <section class="card">
            <h2 class="flex items-center gap-3 text-lg"><x-icon :name="$ikon" class="h-5 w-5 shrink-0 text-primary" />{{ $judul }}</h2>
            <ul class="mt-4 list-disc space-y-2 pl-5 text-sm text-muted">
                @foreach ($isi as $teks)<li>{{ $teks }}</li>@endforeach
            </ul>
        </section>
    @endforeach
</div>
<p class="mt-8 text-center text-sm text-muted">Ada pertanyaan soal datamu? <a href="{{ route('hubungi') }}" class="font-bold text-primary hover:underline">Hubungi admin</a></p>
@endsection
