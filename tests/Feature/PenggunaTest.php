<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Kelola Pengguna (admin) dan alur lupa password. */
class PenggunaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $mhs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->mhs = User::factory()->create(['email' => 'budi@campus.test', 'no_hp' => '081234567890']);
    }

    private function link(User $user): string
    {
        return $this->actingAs($this->admin)->postJson(route('admin.pengguna.link-reset', $user))->assertOk()->json('link');
    }

    private function token(string $link): string
    {
        return basename(parse_url($link, PHP_URL_PATH));
    }

    private function simpan(string $token, string $password = 'passwordbaru')
    {
        return $this->post('/reset-password', [
            'token' => $token, 'email' => $this->mhs->email,
            'password' => $password, 'password_confirmation' => $password,
        ]);
    }

    public function test_hanya_admin_yang_bisa_mengelola_pengguna(): void
    {
        $this->get('/admin/pengguna')->assertRedirect(route('login'));
        $this->getJson('/api/admin/pengguna')->assertUnauthorized();

        $this->actingAs($this->mhs);
        $this->get('/admin/pengguna')->assertForbidden();
        $this->getJson('/api/admin/pengguna')->assertForbidden();
        $this->postJson(route('admin.pengguna.link-reset', $this->admin))->assertForbidden();
        $this->deleteJson(route('admin.pengguna.hapus', $this->admin))->assertForbidden();
        $this->assertModelExists($this->admin);
    }

    public function test_admin_melihat_semua_akun_dan_perannya(): void
    {
        $this->actingAs($this->admin)->get('/admin/pengguna')->assertOk()->assertSee('data-csr="pengguna"', false);

        $res = $this->getJson('/api/admin/pengguna')->assertOk()->assertJsonCount(2, 'pengguna');
        $this->assertEqualsCanonicalizing(['admin', 'mahasiswa'], array_column($res->json('pengguna'), 'role'));
        $this->assertStringNotContainsString('$2y$', $res->content()); // hash password tidak ikut terkirim
    }

    public function test_hapus_akun_membersihkan_data_dan_memberi_tahu_pengklaim(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('barang/a.jpg', 'x');
        $lain = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $this->mhs->id, 'foto' => 'barang/a.jpg', 'status' => Item::STATUS_TERVERIFIKASI]);
        Claim::factory()->create(['item_id' => $item->id, 'user_id' => $lain->id, 'status' => Claim::STATUS_MENUNGGU]);

        $this->actingAs($this->admin)->deleteJson(route('admin.pengguna.hapus', $this->mhs))->assertOk();

        $this->assertModelMissing($this->mhs);
        $this->assertModelMissing($item);
        $this->assertDatabaseCount('claims', 0);
        Storage::disk('public')->assertMissing('barang/a.jpg');
        $this->assertSame('Klaim dibatalkan', $lain->notifications()->first()->data['judul'] ?? null);
    }

    public function test_akun_dengan_serah_terima_berjalan_tidak_bisa_dihapus(): void
    {
        $item = Item::factory()->create(['user_id' => $this->mhs->id, 'status' => Item::STATUS_TERVERIFIKASI]);
        $pengklaim = User::factory()->create();
        Claim::factory()->create(['item_id' => $item->id, 'user_id' => $pengklaim->id, 'status' => Claim::STATUS_DISETUJUI]);

        $this->actingAs($this->admin);
        $this->deleteJson(route('admin.pengguna.hapus', $this->mhs))->assertUnprocessable();
        $this->deleteJson(route('admin.pengguna.hapus', $pengklaim))->assertUnprocessable();
        $this->assertModelExists($this->mhs);
    }

    public function test_admin_tidak_bisa_menghapus_akun_sendiri(): void
    {
        $this->actingAs($this->admin)->deleteJson(route('admin.pengguna.hapus', $this->admin))->assertUnprocessable();
        $this->assertModelExists($this->admin);
    }

    public function test_lupa_password_memberi_tahu_admin_sekali_dan_tidak_membocorkan_email(): void
    {
        $this->get('/login')->assertSee(route('password.request'), false);
        $this->get('/lupa-password')->assertOk();

        $ada = $this->post('/lupa-password', ['email' => $this->mhs->email])->getSession()->get('status');
        $this->post('/lupa-password', ['email' => $this->mhs->email]);
        $tidakAda = $this->post('/lupa-password', ['email' => 'siapa@campus.test'])->getSession()->get('status');

        $this->assertNotEmpty($ada);
        $this->assertSame($ada, $tidakAda);
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertNotNull($this->mhs->fresh()->reset_diminta_at);
    }

    public function test_link_reset_mengganti_password_dan_hanya_sekali_pakai(): void
    {
        $this->post('/lupa-password', ['email' => $this->mhs->email]);
        $link = $this->link($this->mhs);
        $this->assertNull($this->mhs->fresh()->reset_diminta_at);
        auth()->logout();

        $this->get($link)->assertOk()->assertSee('budi@campus.test');
        $this->simpan($this->token($link))->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('passwordbaru', $this->mhs->fresh()->password));

        $this->simpan($this->token($link), 'passwordlain')->assertSessionHas('error');
        $this->assertTrue(Hash::check('passwordbaru', $this->mhs->fresh()->password));
    }

    public function test_link_reset_bisa_dipakai_saat_browser_masih_login(): void
    {
        $link = $this->link($this->mhs);
        $this->actingAs($this->mhs)->get($link)->assertOk();
        $this->simpan($this->token($link))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_lupa_password_dibantu_admin_lain_atau_server(): void
    {
        $admin2 = User::factory()->admin()->create();
        $this->post('/lupa-password', ['email' => $admin2->email]);
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(0, $admin2->notifications()->count());

        $this->artisan('app:link-reset', ['email' => $admin2->email])->expectsOutputToContain('/reset-password/')->assertSuccessful();
        $this->artisan('app:link-reset', ['email' => 'siapa@campus.test'])->assertFailed();
    }

    public function test_ubah_peran(): void
    {
        $this->actingAs($this->mhs)->postJson(route('admin.pengguna.peran', $this->mhs), ['role' => 'admin'])->assertForbidden();

        $this->actingAs($this->admin);
        $this->postJson(route('admin.pengguna.peran', $this->admin), ['role' => 'mahasiswa'])->assertUnprocessable();
        $this->postJson(route('admin.pengguna.peran', $this->mhs), ['role' => 'dosen'])->assertUnprocessable();
        $this->postJson(route('admin.pengguna.peran', $this->mhs), ['role' => 'admin'])->assertOk();
        $this->assertTrue($this->mhs->fresh()->isAdmin());

        $pelapor = Item::factory()->create()->pelapor;
        $this->postJson(route('admin.pengguna.peran', $pelapor), ['role' => 'admin'])->assertUnprocessable();
        $this->assertFalse($pelapor->fresh()->isAdmin());
    }

    public function test_login_terakhir_tercatat(): void
    {
        $this->assertNull($this->mhs->terakhir_login_at);
        $this->post('/login', ['email' => $this->mhs->email, 'password' => 'password']);
        $this->assertNotNull($this->mhs->fresh()->terakhir_login_at);
        $this->actingAs($this->admin)->getJson('/api/admin/pengguna')->assertJsonFragment(['terakhir_login' => now('Asia/Jakarta')->translatedFormat('j M Y, H.i')]);
    }

    public function test_ingat_saya_menyimpan_login_dan_email(): void
    {
        $data = ['email' => $this->mhs->email, 'password' => 'password'];
        $this->post('/login', $data + ['remember' => 1])
            ->assertCookie(auth()->guard()->getRecallerName())->assertCookie('email_diingat', $this->mhs->email);
        $this->post('/logout');
        $this->withCookie('email_diingat', $this->mhs->email)->get('/login')->assertSee($this->mhs->email)->assertSee('checked', false);

        $this->post('/login', $data)->assertCookieExpired('email_diingat');
    }

    public function test_nim_harus_angka(): void
    {
        $data = ['name' => 'Budi', 'email' => 'b@gmail.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
        foreach (['7877hd999', '123', '1234567890123456'] as $nim) {
            $this->post('/registrasi', $data + ['nim' => $nim])->assertSessionHasErrors('nim');
        }
        $this->post('/registrasi', $data + ['nim' => '1301220001'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'b@gmail.com', 'nim' => '1301220001']);
    }

    public function test_link_reset_salah_atau_kedaluwarsa_ditolak(): void
    {
        $token = $this->token($this->link($this->mhs));
        auth()->logout();
        $this->simpan('token-ngawur')->assertSessionHas('error');

        $this->travel(25)->hours();
        $this->simpan($token)->assertSessionHas('error');
        $this->assertTrue(Hash::check('password', $this->mhs->fresh()->password));
    }
}
