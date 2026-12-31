<?php

namespace Tests\Feature;

use App\Mail\PesanAkun;
use App\Models\Item;
use App\Models\PesanKontak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Hubungi Admin, Pesan Masuk, dan Kelola Barang per status. */
class HubungiBarangTest extends TestCase
{
    use RefreshDatabase;

    private const TAMU = ['nama' => 'Tamu', 'email' => 'tamu@gmail.com', 'topik' => 'Saran', 'isi' => 'Tolong tambah kategori baru ya.'];

    private function emailAktif(): void
    {
        Mail::fake();
        config(['mail.mailers.gmail.script_url' => 'https://script.test/exec', 'mail.mailers.gmail.rahasia' => 'x']);
    }

    public function test_footer_dan_halaman_bisa_dibuka(): void
    {
        $this->get('/katalog')->assertSee(route('privasi'), false)->assertSee(route('hubungi'), false);
        $this->get('/privasi')->assertOk();
        $this->get('/panduan')->assertOk();
        $this->get('/hubungi')->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get('/hubungi')->assertRedirect(route('admin.pesan.index'));
    }

    public function test_pesan_tamu_masuk_ke_semua_admin_saat_ini(): void
    {
        $this->emailAktif();
        $asli = User::factory()->admin()->create(['email' => 'asli@gmail.com']);
        $demo = User::factory()->admin()->create(['email' => 'admin@campus.test']);
        $mhs = User::factory()->create();

        $this->post('/hubungi', self::TAMU)->assertSessionHas('status');

        $this->assertSame([1, 1, 0], [$asli->notifications()->count(), $demo->notifications()->count(), $mhs->notifications()->count()]);
        Mail::assertSent(PesanAkun::class, fn ($m) => $m->hasTo('asli@gmail.com'));
        Mail::assertNotSent(PesanAkun::class, fn ($m) => $m->hasTo('admin@campus.test'));
        $this->get('/hubungi')->assertDontSee('asli@gmail.com');
    }

    public function test_identitas_mahasiswa_tidak_bisa_dipalsukan(): void
    {
        $mhs = User::factory()->create();
        $this->actingAs($mhs)->post('/hubungi', self::TAMU)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pesan_kontak', ['user_id' => $mhs->id, 'nama' => $mhs->name, 'email' => $mhs->email]);
    }

    public function test_perlindungan_spam(): void
    {
        $this->post('/hubungi', self::TAMU + ['situs_web' => 'http://spam'])->assertSessionHas('status');
        $this->assertDatabaseCount('pesan_kontak', 0);

        $this->post('/hubungi', ['isi' => 'pendek'] + self::TAMU)->assertSessionHasErrors('isi');
        $this->post('/hubungi', ['topik' => 'Lain'] + self::TAMU)->assertSessionHasErrors('topik');

        for ($i = 0; $i < 12; $i++) {
            $this->post('/hubungi', self::TAMU);
        }
        $this->assertDatabaseCount('pesan_kontak', 10);
    }

    public function test_admin_membalas_pesan(): void
    {
        $this->emailAktif();
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->create();
        $dariMhs = PesanKontak::create(['user_id' => $mhs->id] + self::TAMU);
        $dariTamu = PesanKontak::create(self::TAMU);

        $this->actingAs($mhs)->get('/admin/pesan')->assertForbidden();
        $this->post(route('admin.pesan.balas', $dariMhs), ['balasan' => 'x'])->assertForbidden();

        $this->actingAs($admin)->get('/admin/pesan')->assertOk()->assertSee('Tolong tambah kategori');
        $this->post(route('admin.pesan.balas', $dariMhs), ['balasan' => 'Siap, ditambah.']);
        Mail::assertNothingSent();
        $this->assertSame('Admin membalas pesanmu', $mhs->notifications()->first()->data['judul']);
        $this->actingAs($mhs)->get('/hubungi')->assertSee('Siap, ditambah.');

        $this->actingAs($admin)->post(route('admin.pesan.balas', $dariTamu), ['balasan' => 'Oke.']);
        Mail::assertSent(PesanAkun::class, fn ($m) => $m->hasTo('tamu@gmail.com'));
        $this->assertNotNull($dariTamu->fresh()->selesai_at);

        $this->delete(route('admin.pesan.hapus', $dariTamu));
        $this->assertModelMissing($dariTamu);
    }

    public function test_balas_tamu_tanpa_layanan_email_tidak_menandai_selesai(): void
    {
        $pesan = PesanKontak::create(self::TAMU);
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.pesan.balas', $pesan), ['balasan' => 'Oke'])->assertSessionHas('error');
        $this->assertNull($pesan->fresh()->selesai_at);
    }

    public function test_barang_dipisah_per_status_dengan_pencarian_dan_halaman(): void
    {
        Item::factory()->count(12)->terverifikasi()->create(['lokasi' => 'Kantin']);
        Item::factory()->create(['status' => 'ditolak', 'nama' => 'Payung Biru']);
        Item::factory()->create(['status' => 'diturunkan']);
        Item::factory()->create();

        $this->actingAs(User::factory()->create())->getJson('/api/admin/barang')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/barang')->assertOk();
        $this->getJson('/api/admin/barang')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('jumlah', ['menunggu' => 1, 'terverifikasi' => 12, 'dikembalikan' => 0, 'ditolak' => 1, 'diturunkan' => 1]);
        $this->getJson('/api/admin/barang?status=terverifikasi&page=2')->assertJsonCount(2, 'data')->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/admin/barang?status=ditolak&cari=payung')->assertJsonPath('data.0.nama', 'Payung Biru')->assertJsonPath('jumlah.terverifikasi', 0);
        $this->getJson('/api/admin/barang?status=ngawur')->assertUnprocessable();
    }

    public function test_barang_ditolak_bisa_dinaikkan_ke_katalog(): void
    {
        $item = Item::factory()->create(['status' => 'ditolak', 'alasan_penolakan' => 'Salah pencet']);
        $this->actingAs(User::factory()->admin()->create())->get(route('katalog.show', $item))->assertSee('Naikkan ke katalog');
        $this->postJson(route('admin.laporan.tampilkan', $item))->assertOk();
        $this->assertSame('terverifikasi', $item->fresh()->status);
        $this->assertSame('Laporan diverifikasi', $item->pelapor->notifications()->first()->data['judul']);
        $this->postJson(route('admin.laporan.tampilkan', $item))->assertUnprocessable();
    }
}
