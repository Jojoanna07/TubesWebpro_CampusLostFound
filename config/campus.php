<?php

return [
    /*
    | Form registrasi punya pilihan role "Admin". Kalau false (default), memilih
    | admin ditolak; akun admin dibuat lewat seeder (php artisan db:seed).
    | Set ALLOW_ADMIN_REGISTRATION=true di .env HANYA untuk demo lokal.
    */
    'allow_admin_registration' => (bool) env('ALLOW_ADMIN_REGISTRATION', false),

    /*
    | Kontak / lokasi pos Lost & Found yang tampil di halaman Panduan, mis.
    | "Ruang Kemahasiswaan TULT lantai 6 · WA 0812xxxx". Kosongkan kalau belum ada.
    */
    'kontak_admin' => env('CAMPUS_KONTAK_ADMIN'),
];
