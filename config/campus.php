<?php

return [
    /*
    | Form registrasi punya pilihan role "Admin". Kalau false (default), memilih
    | admin ditolak; akun admin dibuat lewat seeder (php artisan db:seed).
    | Set ALLOW_ADMIN_REGISTRATION=true di .env HANYA untuk demo lokal.
    */
    'allow_admin_registration' => (bool) env('ALLOW_ADMIN_REGISTRATION', false),
];
