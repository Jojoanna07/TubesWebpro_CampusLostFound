<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DuaLangkahController;
use App\Http\Controllers\HubungiController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LupaPasswordController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/katalog');

/* ---------- Katalog (publik) ---------- */
Route::get('/katalog', [ItemController::class, 'index'])->name('katalog');
Route::get('/katalog/{item}', [ItemController::class, 'show'])->name('katalog.show');

/* ---------- Auth ---------- */
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');

    // Langkah kedua login admin: kode dari email.
    Route::get('/login/kode', [AuthController::class, 'formKode'])->name('login.kode');
    Route::post('/login/kode', [AuthController::class, 'cekKode'])->middleware('throttle:15,1,kode')->name('login.kode.cek');
    Route::post('/login/kode/ulang', [AuthController::class, 'kirimUlangKode'])->middleware('throttle:5,1,kode-ulang')->name('login.kode.ulang');

    Route::view('/registrasi', 'auth.register')->name('register');
    Route::post('/registrasi', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');

    // Prefix throttle sendiri: percobaan login yang gagal tidak ikut mengunci halaman ini.
    Route::view('/lupa-password', 'auth.lupa-password')->name('password.request');
    Route::post('/lupa-password', [LupaPasswordController::class, 'kirim'])->middleware('throttle:10,1,lupa')->name('password.email');
});
// Di luar grup guest: link reset tetap bisa dibuka walau browsernya masih login.
Route::get('/reset-password/{token}', [LupaPasswordController::class, 'form'])->name('password.reset');
Route::post('/reset-password', [LupaPasswordController::class, 'simpan'])->middleware('throttle:10,1,reset')->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::view('/panduan', 'panduan')->name('panduan');
Route::view('/privasi', 'privasi')->name('privasi');
Route::get('/hubungi', [HubungiController::class, 'form'])->name('hubungi');
Route::post('/hubungi', [HubungiController::class, 'kirim'])->name('hubungi.kirim');

Route::middleware('auth')->group(function () {
    Route::get('/akun', [AkunController::class, 'edit'])->name('akun.edit');
    Route::put('/akun', [AkunController::class, 'update'])->name('akun.update');
});

// Notifikasi: mahasiswa DAN admin, masing-masing hanya melihat notifikasi miliknya sendiri.
Route::view('/notifikasi', 'notifikasi.index')->middleware('auth')->name('notifikasi.index');

/* ---------- Area mahasiswa ---------- */
Route::middleware(['auth', 'role:mahasiswa'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::view('/laporan', 'items.create')->name('laporan.create');
    Route::post('/laporan', [ItemController::class, 'store'])->name('laporan.store');
    Route::get('/status-laporan', [ItemController::class, 'status'])->name('status.index');

    Route::get('/klaim', [ClaimController::class, 'index'])->name('klaim.index');
    Route::get('/klaim/ajukan/{item}', [ClaimController::class, 'create'])->name('klaim.create');
    Route::post('/klaim', [ClaimController::class, 'store'])->name('klaim.store');
});

/* ---------- Area admin ---------- */
Route::middleware(['auth', 'role:admin'])->prefix('akun/dua-langkah')->name('dua-langkah.')->group(function () {
    Route::post('/kirim', [DuaLangkahController::class, 'kirim'])->middleware('throttle:5,1,dua-langkah')->name('kirim');
    Route::post('/aktifkan', [DuaLangkahController::class, 'aktifkan'])->middleware('throttle:15,1,dua-langkah-cek')->name('aktifkan');
    Route::delete('/', [DuaLangkahController::class, 'matikan'])->middleware('throttle:10,1,dua-langkah-mati')->name('matikan');
});
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::view('/barang', 'admin.barang')->name('barang.index');

    Route::get('/pesan', [Admin\PesanController::class, 'index'])->name('pesan.index');
    Route::post('/pesan/{pesan}/balas', [Admin\PesanController::class, 'balas'])->name('pesan.balas');
    Route::post('/pesan/{pesan}/selesai', [Admin\PesanController::class, 'selesai'])->name('pesan.selesai');
    Route::delete('/pesan/{pesan}', [Admin\PesanController::class, 'hapus'])->name('pesan.hapus');

    Route::get('/pengguna', [Admin\PenggunaController::class, 'index'])->name('pengguna.index');
    Route::post('/pengguna/{user}/link-reset', [Admin\PenggunaController::class, 'linkReset'])->name('pengguna.link-reset');
    Route::post('/pengguna/{user}/peran', [Admin\PenggunaController::class, 'ubahPeran'])->name('pengguna.peran');
    Route::delete('/pengguna/{user}', [Admin\PenggunaController::class, 'destroy'])->name('pengguna.hapus');

    Route::post('/laporan/{item}/verifikasi', [Admin\ItemVerificationController::class, 'verify'])->name('laporan.verifikasi');
    Route::post('/laporan/{item}/tolak', [Admin\ItemVerificationController::class, 'reject'])->name('laporan.tolak');
    Route::post('/laporan/{item}/turunkan', [Admin\ItemVerificationController::class, 'takedown'])->name('laporan.turunkan');
    Route::post('/laporan/{item}/tampilkan', [Admin\ItemVerificationController::class, 'republish'])->name('laporan.tampilkan');

    Route::post('/klaim/{claim}/setujui', [Admin\ClaimReviewController::class, 'approve'])->name('klaim.setujui');
    Route::post('/klaim/{claim}/tolak', [Admin\ClaimReviewController::class, 'reject'])->name('klaim.tolak');
    Route::post('/klaim/{claim}/pengambilan', [Admin\ClaimReviewController::class, 'updatePickup'])->name('klaim.pengambilan');
    Route::post('/klaim/{claim}/kembalikan', [Admin\ClaimReviewController::class, 'markReturned'])->name('klaim.kembalikan');
    Route::get('/klaim/{claim}/bukti', [Admin\ClaimReviewController::class, 'proof'])->name('klaim.bukti');
});

/*
|--------------------------------------------------------------------------
| JSON untuk client-side rendering
|--------------------------------------------------------------------------
| Dipanggil oleh resources/js/pages/*.js lewat fetch(). Memakai middleware
| "web" yang sama, jadi login tetap memakai session (cookie) Laravel.
*/
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/katalog', [Api\KatalogController::class, 'index'])->name('katalog');

    Route::middleware(['auth', 'role:mahasiswa'])->group(function () {
        Route::get('/laporan-saya', [Api\MahasiswaController::class, 'laporan'])->name('laporan.saya');
        Route::get('/klaim-saya', [Api\MahasiswaController::class, 'klaim'])->name('klaim.saya');
    });

    // Notifikasi milik user yang login (selalu dibatasi ke user itu di controller).
    Route::middleware('auth')->prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/', [Api\NotifikasiController::class, 'index'])->name('index');
        Route::get('/jumlah', [Api\NotifikasiController::class, 'jumlah'])->name('jumlah');
        Route::post('/baca', [Api\NotifikasiController::class, 'bacaSemua'])->name('baca-semua');
        Route::post('/{id}/baca', [Api\NotifikasiController::class, 'baca'])->name('baca');
    });

    Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', Api\AdminDashboardController::class)->name('dashboard');
        Route::get('/barang', Api\AdminBarangController::class)->name('barang');
        Route::get('/pengguna', Api\PenggunaController::class)->name('pengguna');
    });
});
