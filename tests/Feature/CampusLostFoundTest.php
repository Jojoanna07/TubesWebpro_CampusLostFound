<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampusLostFoundTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(): User { return User::factory()->create(); }
    private function admin(): User { return User::factory()->admin()->create(); }

    /* ---------- Auth ---------- */

    public function test_register_membuat_mahasiswa(): void
    {
        $this->post('/registrasi', [
            'name' => 'Budi', 'nim' => '2210001', 'email' => 'budi@campus.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'budi@campus.test', 'role' => 'mahasiswa']);
    }

    public function test_register_admin_ditolak_secara_default(): void
    {
        $this->post('/registrasi', [
            'name' => 'Jahat', 'email' => 'x@campus.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'x@campus.test']);
    }

    public function test_register_admin_boleh_jika_dikonfigurasi(): void
    {
        config(['campus.allow_admin_registration' => true]);

        $this->post('/registrasi', [
            'name' => 'Adm', 'email' => 'adm@campus.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'adm@campus.test', 'role' => 'admin']);
    }

    public function test_login_mengarahkan_sesuai_role(): void
    {
        $m = $this->mahasiswa();
        $a = $this->admin();

        $this->post('/login', ['email' => $m->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        auth()->logout();
        $this->post('/login', ['email' => $a->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_gagal(): void
    {
        $m = $this->mahasiswa();
        $this->from('/login')->post('/login', ['email' => $m->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_halaman_terproteksi_butuh_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
    }

    /* ---------- Katalog ---------- */

    public function test_halaman_katalog_memuat_kerangka_csr(): void
    {
        $this->get('/katalog')->assertOk()
            ->assertSee('data-csr="katalog"', false)
            ->assertSee(route('api.katalog'), false);
    }

    public function test_api_katalog_hanya_menampilkan_laporan_publik(): void
    {
        Item::factory()->terverifikasi()->create(['nama' => 'Payung Biru']);
        Item::factory()->dikembalikan()->create(['nama' => 'Botol Hijau']);
        Item::factory()->create(['nama' => 'Masih Menunggu']);
        Item::factory()->create(['nama' => 'Ditolak Item', 'status' => 'ditolak']);

        $this->getJson('/api/katalog')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total_publik', 2)
            ->assertSee('Payung Biru')->assertSee('Botol Hijau')
            ->assertDontSee('Masih Menunggu')->assertDontSee('Ditolak Item');
    }

    public function test_api_katalog_filter(): void
    {
        Item::factory()->terverifikasi()->hilang()->create(['nama' => 'Dompet Hitam', 'kategori' => 'Barang Pribadi', 'lokasi' => 'Perpustakaan']);
        Item::factory()->terverifikasi()->ditemukan()->create(['nama' => 'Charger', 'kategori' => 'Elektronik', 'lokasi' => 'Kantin']);

        $this->getJson('/api/katalog?nama=dompet')->assertSee('Dompet Hitam')->assertDontSee('Charger');
        $this->getJson('/api/katalog?kategori=Elektronik')->assertSee('Charger')->assertDontSee('Dompet Hitam');
        $this->getJson('/api/katalog?lokasi=kantin')->assertSee('Charger')->assertDontSee('Dompet Hitam');
        $this->getJson('/api/katalog?status=hilang')->assertSee('Dompet Hitam')->assertDontSee('Charger');
        $this->getJson('/api/katalog?kategori=Ngawur')->assertStatus(422);
    }

    public function test_api_katalog_tidak_membocorkan_ciri_rahasia_dan_pelapor(): void
    {
        $item = Item::factory()->terverifikasi()->create(['ciri_rahasia' => 'RAHASIA-123']);

        $this->getJson('/api/katalog')->assertOk()
            ->assertDontSee('RAHASIA-123')
            ->assertDontSee($item->pelapor->email)
            ->assertJsonMissingPath('data.0.ciri_rahasia');
    }

    public function test_detail_tidak_membocorkan_ciri_rahasia(): void
    {
        $item = Item::factory()->terverifikasi()->create(['ciri_rahasia' => 'RAHASIA-123']);
        $this->get(route('katalog.show', $item))->assertOk()->assertDontSee('RAHASIA-123');
    }

    public function test_detail_laporan_belum_terverifikasi_hanya_untuk_pemilik_dan_admin(): void
    {
        $item = Item::factory()->create();

        $this->actingAs($this->mahasiswa())->get(route('katalog.show', $item))->assertNotFound();
        $this->actingAs($this->mahasiswa())->get(route('katalog.show', $item))->assertNotFound();
        $this->actingAs($item->pelapor)->get(route('katalog.show', $item))->assertOk();
        $this->actingAs($this->admin())->get(route('katalog.show', $item))->assertOk();
    }

    /* ---------- Laporan ---------- */

    public function test_mahasiswa_membuat_laporan_dengan_status_menunggu(): void
    {
        Storage::fake('public');
        $m = $this->mahasiswa();

        $this->actingAs($m)->post('/laporan', [
            'jenis' => 'hilang', 'nama' => 'Dompet Hitam', 'kategori' => 'Barang Pribadi',
            'tanggal' => now()->toDateString(), 'lokasi' => 'Perpustakaan',
            'ciri_rahasia' => 'Ada foto KTP', 'foto' => UploadedFile::fake()->image('dompet.jpg'),
        ])->assertRedirect(route('status.index'));

        $item = Item::firstWhere('nama', 'Dompet Hitam');
        $this->assertSame('menunggu', $item->status);
        $this->assertSame($m->id, $item->user_id);
        Storage::disk('public')->assertExists($item->foto);
    }

    public function test_status_tidak_bisa_diisi_dari_request(): void
    {
        $m = $this->mahasiswa();
        $this->actingAs($m)->post('/laporan', [
            'jenis' => 'hilang', 'nama' => 'X', 'kategori' => 'Lainnya', 'tanggal' => now()->toDateString(),
            'lokasi' => 'Y', 'status' => 'terverifikasi', 'user_id' => 999,
        ]);

        $this->assertDatabaseHas('items', ['nama' => 'X', 'status' => 'menunggu', 'user_id' => $m->id]);
    }

    public function test_validasi_laporan(): void
    {
        $this->actingAs($this->mahasiswa())->post('/laporan', [
            'jenis' => 'aneh', 'kategori' => 'Tidak Ada', 'tanggal' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['jenis', 'nama', 'kategori', 'tanggal', 'lokasi']);
    }

    public function test_guest_dan_admin_tidak_bisa_membuat_laporan(): void
    {
        $data = ['jenis' => 'hilang', 'nama' => 'X', 'kategori' => 'Lainnya', 'tanggal' => now()->toDateString(), 'lokasi' => 'Y'];

        $this->post('/laporan', $data)->assertRedirect(route('login'));
        $this->actingAs($this->admin())->post('/laporan', $data)->assertForbidden();
    }

    public function test_api_laporan_saya_hanya_milik_sendiri_dan_menampilkan_alasan(): void
    {
        $m = $this->mahasiswa();
        Item::factory()->for($m, 'pelapor')->create(['nama' => 'Milik Saya', 'status' => 'ditolak', 'alasan_penolakan' => 'Foto buram']);
        Item::factory()->create(['nama' => 'Milik Orang Lain']);

        $this->actingAs($m)->get('/status-laporan')->assertOk()->assertSee('data-csr="status"', false);
        $this->actingAs($m)->getJson('/api/laporan-saya')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Milik Saya')
            ->assertJsonPath('data.0.alasan_penolakan', 'Foto buram')
            ->assertDontSee('Milik Orang Lain');
    }

    public function test_api_mahasiswa_butuh_login_dan_role(): void
    {
        $this->getJson('/api/laporan-saya')->assertUnauthorized();
        $this->getJson('/api/klaim-saya')->assertUnauthorized();
        $this->actingAs($this->admin())->getJson('/api/laporan-saya')->assertForbidden();
    }

    /* ---------- Klaim ---------- */

    private function klaimPayload(Item $item): array
    {
        return [
            'item_id' => $item->id,
            'nama_pemilik' => 'Budi',
            'bukti_teks' => 'Ada stiker bintang di dalam',
            'kontak' => '081234567890',
            'bukti_foto' => UploadedFile::fake()->image('bukti.jpg'),
        ];
    }

    public function test_mahasiswa_mengajukan_klaim(): void
    {
        Storage::fake('local');
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $m = $this->mahasiswa();

        $this->actingAs($m)->post('/klaim', $this->klaimPayload($item))->assertRedirect(route('klaim.index'));

        $claim = Claim::first();
        $this->assertSame('menunggu', $claim->status);
        Storage::disk('local')->assertExists($claim->bukti_foto);
    }

    public function test_klaim_tidak_bisa_untuk_barang_sendiri_belum_terverifikasi_atau_ganda(): void
    {
        Storage::fake('local');
        $m = $this->mahasiswa();

        $milikSendiri = Item::factory()->ditemukan()->terverifikasi()->for($m, 'pelapor')->create();
        $belumVerif = Item::factory()->ditemukan()->create();
        $hilang = Item::factory()->hilang()->terverifikasi()->create();
        $ok = Item::factory()->ditemukan()->terverifikasi()->create();

        foreach ([$milikSendiri, $belumVerif, $hilang] as $item) {
            $this->actingAs($m)->post('/klaim', $this->klaimPayload($item));
        }
        $this->assertSame(0, Claim::count());

        $this->actingAs($m)->post('/klaim', $this->klaimPayload($ok));
        $this->actingAs($m)->post('/klaim', $this->klaimPayload($ok));
        $this->assertSame(1, Claim::count());
    }

    public function test_klaim_wajib_bukti(): void
    {
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $this->actingAs($this->mahasiswa())->post('/klaim', ['item_id' => $item->id])
            ->assertSessionHasErrors(['nama_pemilik', 'bukti_teks', 'kontak']);
    }

    public function test_klaim_tanpa_foto_tetap_bisa(): void
    {
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $payload = $this->klaimPayload($item);
        unset($payload['bukti_foto']);

        $this->actingAs($this->mahasiswa())->post('/klaim', $payload)->assertRedirect(route('klaim.index'));
        $this->assertNull(Claim::first()->bukti_foto);
        $this->assertSame('081234567890', Claim::first()->kontak);
    }

    public function test_halaman_utama_tampil_untuk_semua_peran(): void
    {
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $m = $this->mahasiswa();

        foreach (['/katalog', "/katalog/{$item->id}", '/login', '/registrasi', '/panduan'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/dashboard', '/laporan', '/status-laporan', '/klaim', "/klaim/ajukan/{$item->id}", '/notifikasi', '/akun', '/panduan', '/katalog'] as $url) {
            $this->actingAs($m)->get($url)->assertOk();
        }
        foreach (['/admin', '/notifikasi', '/akun', '/katalog'] as $url) {
            $this->actingAs($this->admin())->get($url)->assertOk();
        }
    }

    public function test_akun_bisa_mengubah_nomor_hp(): void
    {
        $m = $this->mahasiswa();
        $this->actingAs($m)->put('/akun', ['name' => 'Nama Baru', 'no_hp' => '0812 3456 7890'])->assertSessionHas('status');
        $this->assertSame('0812 3456 7890', $m->fresh()->no_hp);
    }

    /* ---------- Admin ---------- */

    public function test_mahasiswa_tidak_bisa_mengakses_admin(): void
    {
        $item = Item::factory()->create();
        $m = $this->mahasiswa();

        $this->actingAs($m)->get('/admin')->assertForbidden();
        $this->actingAs($m)->post(route('admin.laporan.verifikasi', $item))->assertForbidden();
        $this->assertSame('menunggu', $item->fresh()->status);
    }

    public function test_admin_verifikasi_dan_tolak_laporan(): void
    {
        $admin = $this->admin();
        $a = Item::factory()->create();
        $b = Item::factory()->create();

        $this->actingAs($admin)->post(route('admin.laporan.verifikasi', $a))->assertRedirect();
        $this->assertSame('terverifikasi', $a->fresh()->status);

        $this->actingAs($admin)->post(route('admin.laporan.tolak', $b), [])->assertSessionHasErrors('alasan');
        $this->actingAs($admin)->post(route('admin.laporan.tolak', $b), ['alasan' => 'Kurang jelas']);
        $this->assertSame('ditolak', $b->fresh()->status);
        $this->assertSame('Kurang jelas', $b->fresh()->alasan_penolakan);
    }

    public function test_admin_menurunkan_barang_dari_katalog_lalu_menampilkannya_lagi(): void
    {
        $admin = $this->admin();
        $item = Item::factory()->ditemukan()->terverifikasi()->create(['nama' => 'Payung Biru']);
        $klaim = Claim::factory()->for($item)->create();

        // Alasan wajib, dan mahasiswa tidak boleh menurunkan.
        $this->actingAs($admin)->post(route('admin.laporan.turunkan', $item), [])->assertSessionHasErrors('alasan');
        $this->actingAs($this->mahasiswa())->post(route('admin.laporan.turunkan', $item), ['alasan' => 'x'])->assertForbidden();

        $this->actingAs($admin)->post(route('admin.laporan.turunkan', $item), ['alasan' => 'Salah verifikasi'])
            ->assertSessionHas('status');
        $item->refresh();
        $this->assertSame('diturunkan', $item->status);
        $this->assertSame('Salah verifikasi', $item->alasan_penolakan);
        $this->assertSame('ditolak', $klaim->fresh()->status);

        // Hilang dari katalog publik, tapi pelapor dan admin masih bisa membukanya.
        $this->getJson(route('api.katalog'))->assertJsonCount(0, 'data');
        $this->actingAs($this->mahasiswa())->get(route('katalog.show', $item))->assertNotFound();
        $this->actingAs($item->pelapor)->get(route('katalog.show', $item))->assertOk()->assertSee('Salah verifikasi');
        $this->actingAs($admin)->get(route('katalog.show', $item))->assertOk()->assertSee('Tampilkan lagi di katalog');

        // Pelapor dan pengklaim diberi tahu.
        $this->assertSame('Laporan diturunkan dari katalog', $item->pelapor->notifications()->first()->data['judul']);
        $this->assertSame('Klaim ditolak', $klaim->pengklaim->notifications()->first()->data['judul']);

        $this->actingAs($admin)->post(route('admin.laporan.tampilkan', $item))->assertSessionHas('status');
        $this->assertSame('terverifikasi', $item->fresh()->status);
        $this->assertNull($item->fresh()->alasan_penolakan);
        $this->getJson(route('api.katalog'))->assertJsonCount(1, 'data');
    }

    public function test_barang_yang_menunggu_diambil_tidak_bisa_diturunkan(): void
    {
        $admin = $this->admin();
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $klaim = Claim::factory()->for($item)->create();
        $this->actingAs($admin)->post(route('admin.klaim.setujui', $klaim), ['lokasi_pengambilan' => 'TULT lt. 6', 'jadwal_pengambilan' => 'Senin 10.00']);

        $this->actingAs($admin)->post(route('admin.laporan.turunkan', $item), ['alasan' => 'x'])->assertSessionHas('error');
        $this->assertSame('terverifikasi', $item->fresh()->status);

        // Laporan yang belum diverifikasi juga tidak bisa "diturunkan".
        $menunggu = Item::factory()->create();
        $this->actingAs($admin)->postJson(route('admin.laporan.turunkan', $menunggu), ['alasan' => 'x'])->assertStatus(422);
    }

    public function test_barang_selesai_yang_ditampilkan_lagi_kembali_ke_status_selesai(): void
    {
        $admin = $this->admin();
        $item = Item::factory()->ditemukan()->dikembalikan()->create();
        Claim::factory()->for($item)->create(['status' => 'disetujui', 'dikembalikan_at' => now()]);

        $this->actingAs($admin)->post(route('admin.laporan.turunkan', $item), ['alasan' => 'Sudah lama']);
        $this->assertSame('diturunkan', $item->fresh()->status);
        $this->actingAs($admin)->post(route('admin.laporan.tampilkan', $item));
        $this->assertSame('dikembalikan', $item->fresh()->status);
    }

    public function test_barang_tanpa_foto_memakai_foto_ilustrasi(): void
    {
        $item = Item::factory()->terverifikasi()->create(['nama' => 'Payung Biru', 'foto' => null]);
        $hilang = Item::factory()->terverifikasi()->create(['nama' => 'Dompet Hitam', 'foto' => 'laporan/sudah-hilang.jpg']);

        $data = collect($this->getJson(route('api.katalog'))->json('data'))->keyBy('id');
        $this->assertStringContainsString('images.pexels.com/photos/9055353', $data[$item->id]['gambar_url']);
        $this->assertTrue($data[$item->id]['gambar_ilustrasi']);
        // File foto yang sudah tidak ada (mis. hilang setelah redeploy) diganti ilustrasi, bukan gambar rusak.
        $this->assertNull($data[$hilang->id]['foto_url']);
        $this->assertStringContainsString('photos/7085787', $data[$hilang->id]['gambar_url']);

        $this->get(route('katalog.show', $item))->assertSee('Foto ilustrasi');
    }

    public function test_alur_klaim_setujui_lalu_kembalikan(): void
    {
        $admin = $this->admin();
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $c1 = Claim::factory()->for($item)->create();
        $c2 = Claim::factory()->for($item)->create();

        $this->actingAs($admin)->post(route('admin.klaim.kembalikan', $c1))->assertSessionHas('error'); // belum disetujui
        $this->actingAs($admin)->post(route('admin.klaim.setujui', $c1), ['lokasi_pengambilan' => 'TULT lantai 6', 'jadwal_pengambilan' => 'Senin 10.00']);
        $this->assertSame('disetujui', $c1->fresh()->status);

        // klaim kedua tidak boleh ikut disetujui
        $this->actingAs($admin)->post(route('admin.klaim.setujui', $c2), ['lokasi_pengambilan' => 'TULT lantai 6', 'jadwal_pengambilan' => 'Senin 10.00'])->assertSessionHas('error');
        $this->assertSame('menunggu', $c2->fresh()->status);

        $this->actingAs($admin)->post(route('admin.klaim.kembalikan', $c1));
        $this->assertSame('dikembalikan', $item->fresh()->status);
        $this->assertNotNull($c1->fresh()->dikembalikan_at);
        $this->assertSame('ditolak', $c2->fresh()->status);
    }

    public function test_foto_bukti_hanya_untuk_admin(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti-klaim/a.jpg', 'x');
        $claim = Claim::factory()->create(['bukti_foto' => 'bukti-klaim/a.jpg']);

        $this->actingAs($this->mahasiswa())->get(route('admin.klaim.bukti', $claim))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.klaim.bukti', $claim))->assertOk();
    }

    public function test_api_klaim_saya(): void
    {
        $m = $this->mahasiswa();
        $item = Item::factory()->ditemukan()->terverifikasi()->create(['nama' => 'Payung Biru']);
        Claim::factory()->for($item)->for($m, 'pengklaim')->create(['status' => 'ditolak', 'alasan_penolakan' => 'Bukti kurang']);
        Claim::factory()->create();

        $this->actingAs($m)->getJson('/api/klaim-saya')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.barang', 'Payung Biru')
            ->assertJsonPath('data.0.status', 'ditolak')
            ->assertJsonPath('data.0.alasan_penolakan', 'Bukti kurang');
    }

    public function test_api_dashboard_admin(): void
    {
        Item::factory()->count(2)->create();
        Item::factory()->terverifikasi()->create();
        Claim::factory()->create();

        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('data-csr="admin"', false);
        $this->actingAs($this->admin())->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.0.label', 'Laporan menunggu')
            ->assertJsonPath('stats.0.value', 2)
            ->assertJsonPath('stats.1.value', 1)
            ->assertJsonCount(2, 'pending')
            ->assertJsonCount(1, 'claims');

        $this->actingAs($this->mahasiswa())->getJson('/api/admin/dashboard')->assertForbidden();
    }

    public function test_aksi_admin_lewat_fetch_mengembalikan_json(): void
    {
        $admin = $this->admin();
        $a = Item::factory()->create(['nama' => 'Jaket Abu']);
        $b = Item::factory()->create();

        $this->actingAs($admin)->postJson(route('admin.laporan.verifikasi', $a))
            ->assertOk()->assertJsonPath('message', 'Laporan "Jaket Abu" diverifikasi.');
        $this->actingAs($admin)->postJson(route('admin.laporan.verifikasi', $a))
            ->assertStatus(422)->assertJsonPath('message', 'Laporan ini sudah diproses.');
        $this->actingAs($admin)->postJson(route('admin.laporan.tolak', $b), [])
            ->assertStatus(422)->assertJsonValidationErrors('alasan');
        $this->actingAs($admin)->postJson(route('admin.laporan.tolak', $b), ['alasan' => 'Kurang jelas'])->assertOk();
        $this->assertSame('ditolak', $b->fresh()->status);
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $this->actingAs($this->mahasiswa())->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_register_menolak_email_dan_nim_yang_sudah_dipakai(): void
    {
        $ada = $this->mahasiswa();

        $this->post('/registrasi', [
            'name' => 'Dobel', 'nim' => $ada->nim, 'email' => $ada->email,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['email', 'nim']);
    }

    public function test_user_yang_sudah_login_diarahkan_dari_halaman_login(): void
    {
        $this->actingAs($this->admin())->get('/login')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->mahasiswa())->get('/login')->assertRedirect(route('dashboard'));
    }

}
