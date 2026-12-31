# Campus Lost & Found

Sistem informasi barang hilang dan ditemukan di lingkungan kampus (Tugas Besar Pemrograman Web).

- **Backend:** Laravel 12 (PHP 8.2+), login berbasis session, database SQLite (bisa diganti MySQL)
- **Frontend:** Blade + Tailwind CSS 4 (Vite)
- **Client-side rendering:** katalog, Status Laporan, Klaim Saya, dan Dashboard Admin dirender di browser dengan JavaScript dari data JSON (lihat bagian di bawah)

## Cara menjalankan

```bash
composer install
npm install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate --seed    # buat tabel + data demo (SQLite: jawab "yes" untuk membuat file database)
php artisan storage:link      # supaya foto barang bisa tampil
npm run build                 # atau `npm run dev` saat mengembangkan
php artisan serve
```

Buka http://localhost:8000.

Untuk MySQL (mis. XAMPP), ubah di `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=campus_lostfound
DB_USERNAME=root
DB_PASSWORD=
```

lalu buat database `campus_lostfound` dan jalankan `php artisan migrate:fresh --seed`.

### Akun demo (dari seeder)

Hanya dibuat kalau database masih kosong, untuk mencoba di komputer sendiri. Untuk web live: daftarkan akun
dengan email asli, jadikan admin lewat Kelola Pengguna, aktifkan login dua langkah di Akun Saya, lalu hapus akun
admin demo. Email dan password asli jangan pernah ditulis di repo ini.

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@campus.test | password |
| Mahasiswa | mahasiswa@campus.test | password |
| Mahasiswa | sari@campus.test | password |

Akun admin dibuat lewat seeder atau tombol "Ubah peran" di Kelola Pengguna. Form registrasi selalu membuat akun mahasiswa
(pilihan role hanya muncul kalau `ALLOW_ADMIN_REGISTRATION=true` di `.env`, untuk demo lokal).

## Pembaruan desain (Desember 2026)

- Satu navbar di atas untuk semua halaman (logo, menu, notifikasi + akun); di layar kecil menunya pindah ke tombol ☰.
- Konten selalu di tengah dan menyesuaikan ukuran jendela maupun zoom browser; footer ringkas berisi slogan dan tautan bantuan.
- Notifikasi per akun: mahasiswa (status laporan/klaim) dan admin (laporan/klaim baru).
- Serah terima lewat admin: saat menyetujui klaim, admin mengisi lokasi + jadwal pengambilan (kontak opsional);
  pengklaim dan penemu mendapat notifikasi. Penjelasan alur lengkap ada di halaman `/panduan`.
- Halaman baru: Dashboard mahasiswa, Akun Saya (`/akun`), Panduan (`/panduan`).
- Opsional di `.env`: `CAMPUS_KONTAK_ADMIN="Ruang ... · WA 08..."` untuk ditampilkan di halaman Panduan.
- Foto ilustrasi: barang tanpa foto (atau yang file fotonya hilang setelah redeploy) memakai foto dari Pexels
  sesuai jenis barangnya (`app/Support/Foto.php`), dengan label "Foto ilustrasi".
- Turunkan dari katalog: admin bisa menurunkan barang yang sudah tampil (wajib alasan) dari halaman detail
  atau dashboard admin, lalu menampilkannya lagi. Pelapor mendapat notifikasi; klaim yang menunggu otomatis ditolak.

## Layanan email

Lupa password dan login dua langkah mengirim email lewat Google Apps Script (`docs/kirim-email.gs`), karena Railway
paket Free memblokir SMTP. Gratis, 100 penerima per hari. Pasang script-nya di Gmail pengirim (langkahnya ada di
file itu), lalu isi `GMAIL_SCRIPT_URL` dan `GMAIL_SCRIPT_SECRET` di Railway Variables. Selama belum diisi, lupa
password dibantu admin dan login admin hanya memakai password. Kalau email bermasalah dan admin tidak bisa masuk,
hapus sementara kedua variabel itu.

## Fitur

| Fitur | Siapa | Keterangan |
| --- | --- | --- |
| Registrasi, login, logout | semua | Password di-hash, session di-regenerate saat login, middleware `auth` + `role` |
| Katalog + pencarian | publik | Hanya laporan terverifikasi/dikembalikan. Filter nama, kategori, lokasi, jenis; tanpa reload |
| Detail barang | publik | Ciri rahasia tidak pernah ditampilkan |
| Laporan barang | mahasiswa | Hilang/ditemukan, foto opsional, ciri rahasia; status awal `menunggu` |
| Status Laporan | mahasiswa | Laporan milik sendiri + alasan penolakan |
| Klaim barang | mahasiswa | Hanya barang *ditemukan* yang terverifikasi, bukan milik sendiri, tidak ganda; wajib bukti teks + foto |
| Lupa password | semua | Link sekali pakai dikirim ke email akun itu sendiri (berlaku 1 jam). Tanpa layanan email, admin membuat link di Kelola Pengguna dan mengirimnya (berlaku 24 jam). Jalan terakhir dari server: `php artisan app:link-reset email@akun` |
| Ingat saya | semua | Dicentang: tetap login walau sesi habis atau browser ditutup, dan emailnya terisi lagi setelah logout |
| Login dua langkah | admin | Setelah password benar, admin memasukkan kode 6 angka dari email (berlaku 10 menit). Diaktifkan sendiri di Akun Saya |
| Kelola barang | admin | `/admin/barang`: barang dipisah per status (menunggu, di katalog, selesai, ditolak, diturunkan) dengan jumlah, pencarian, dan halaman. Barang yang ditolak atau diturunkan bisa dinaikkan ke katalog |
| Hubungi admin | semua | Form di `/hubungi`; email admin tidak ditampilkan. Semua admin saat itu mendapat notifikasi + email, lalu membalas di `/admin/pesan` (mahasiswa lewat notifikasi, tamu lewat email). Dibatasi per akun/IP dan ada kolom jebakan bot |
| Kelola pengguna | admin | `/admin/pengguna`: lihat semua akun, peran, waktu daftar, dan login terakhir; cari/filter, ubah peran, buat link reset password, hapus akun (beserta laporan dan klaimnya). Akun sendiri dan akun dengan serah terima yang belum selesai tidak bisa dihapus |
| Dashboard admin | admin | Statistik, verifikasi/tolak laporan, setujui/tolak klaim, konfirmasi pengembalian, lihat foto bukti (privat), turunkan/tampilkan lagi barang di katalog |

Alur status:

- Laporan: `menunggu` → `terverifikasi` (tampil di katalog) atau `ditolak` (+ alasan) → `dikembalikan`.
  Admin bisa mengubah `terverifikasi`/`dikembalikan` menjadi `diturunkan` (+ alasan) dan mengembalikannya lagi.
- Klaim: `menunggu` → `disetujui` atau `ditolak`. Saat pengembalian dikonfirmasi, barang menjadi
  `dikembalikan` dan klaim lain yang masih menunggu otomatis ditolak.

## Database

| Tabel | Kolom penting |
| --- | --- |
| `users` | name, nim (unik), email (unik), password (hash), role (`mahasiswa`/`admin`), reset_diminta_at (penanda minta reset password), terakhir_login_at |
| `items` | user_id → users, jenis, nama, kategori, tanggal, lokasi, deskripsi, foto, ciri_rahasia, status, alasan_penolakan |
| `claims` | item_id → items, user_id → users, bukti_teks, bukti_foto, status, alasan_penolakan, dikembalikan_at |
| `pesan_kontak` | user_id → users (kosong = tamu), nama, email, topik, isi, balasan, selesai_at |
| `sessions` | session login (driver `database`) |

## Client-side rendering

Halaman berikut dikirim server sebagai "kerangka" HTML. Isinya diambil dengan `fetch()` dari endpoint
JSON lalu dirender oleh JavaScript di browser:

| Halaman | Endpoint JSON | File JS |
| --- | --- | --- |
| `/katalog` | `GET /api/katalog?nama=&kategori=&lokasi=&status=&page=` | `resources/js/pages/katalog.js` |
| `/status-laporan` | `GET /api/laporan-saya` | `resources/js/pages/status.js` |
| `/klaim` | `GET /api/klaim-saya` | `resources/js/pages/klaim.js` |
| `/admin` | `GET /api/admin/dashboard` + `POST` aksi admin | `resources/js/pages/admin.js` |
| `/admin/barang` | `GET /api/admin/barang?status=&cari=&page=` + `POST` aksi admin | `resources/js/pages/barang.js` |
| `/admin/pengguna` | `GET /api/admin/pengguna` + `POST`/`DELETE` aksi admin | `resources/js/pages/pengguna.js` |

- Endpoint `/api/*` memakai middleware `web`, jadi tetap memakai **session login** yang sama (cookie), plus `auth` dan `role`.
- Aksi admin (Verifikasi, Tolak, Setujui, Konfirmasi pengembalian) dikirim lewat `fetch` dengan token CSRF,
  server menjawab JSON, lalu dashboard dirender ulang tanpa reload.
- Semua teks dari server di-escape (`esc()` di `resources/js/lib/ui.js`) sebelum masuk ke HTML untuk mencegah XSS.
- Data publik (`ItemResource`) tidak berisi ciri rahasia maupun data pelapor.

## Testing

```bash
php artisan test
```
