<?php

namespace Tests\Feature;

use App\Mail\PesanAkun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Lupa password lewat email dan login dua langkah admin. */
class EmailAkunTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.mailers.gmail.script_url' => 'https://script.test/exec', 'mail.mailers.gmail.rahasia' => 'rahasia-tes']);
    }

    private function adminDuaLangkah(): User
    {
        $admin = User::factory()->admin()->create();
        $admin->forceFill(['dua_langkah_at' => now()])->save();

        return $admin;
    }

    private function emailTerakhir(): PesanAkun
    {
        return Mail::sent(PesanAkun::class)->last();
    }

    private function login(User $user, array $lain = [])
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'password'] + $lain);
    }

    public function test_lupa_password_dikirim_ke_email_sendiri_tanpa_admin(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->create();

        foreach ([$mhs, $admin] as $user) {
            $this->post('/lupa-password', ['email' => $user->email])->assertSessionHas('status');
            Mail::assertSent(PesanAkun::class, fn ($m) => $m->hasTo($user->email) && $m->link);
        }
        $this->assertSame(0, $admin->notifications()->count());

        $token = basename(parse_url($this->emailTerakhir()->link, PHP_URL_PATH));
        $this->post('/reset-password', ['token' => $token, 'email' => $admin->email, 'password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('passwordbaru', $admin->fresh()->password));
    }

    public function test_lupa_password_email_tidak_terdaftar_dan_batas_kirim(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $a = $this->post('/lupa-password', ['email' => 'siapa@campus.test'])->getSession()->get('status');
        Mail::assertNothingSent();

        for ($i = 0; $i < 5; $i++) {
            $b = $this->post('/lupa-password', ['email' => $user->email])->getSession()->get('status');
            $this->assertSame($a, $b);
        }
        // Hitung link yang berbeda: di tes, callback setelah respons ikut terulang di request berikutnya.
        $this->assertCount(3, Mail::sent(PesanAkun::class)->pluck('link')->unique());
    }

    public function test_link_reset_tidak_bisa_diarahkan_ke_domain_lain(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->withHeader('X-Forwarded-Host', 'jahat.test')->post('/lupa-password', ['email' => $user->email]);
        $this->assertStringNotContainsString('jahat.test', $this->emailTerakhir()->link);
    }

    public function test_email_gagal_kembali_dibantu_admin(): void
    {
        Http::fake(['script.test/*' => Http::response(['ok' => false, 'pesan' => 'kuota habis'])]);
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $this->post('/lupa-password', ['email' => $user->email])->assertSessionHas('status');
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertNotNull($user->fresh()->reset_diminta_at);
    }

    public function test_transport_mengirim_isi_yang_benar(): void
    {
        Http::fake(['script.test/*' => Http::response(['ok' => true])]);
        $user = User::factory()->create(['name' => "Budi O'Neil"]);
        $this->post('/lupa-password', ['email' => $user->email]);
        Http::assertSent(fn ($r) => $r['rahasia'] === 'rahasia-tes' && $r['ke'] === $user->email && $r['judul'] === 'Buat password baru'
            && str_contains($r['teks'], "Budi O'Neil") && str_contains($r['teks'], '&email=') === false && str_contains($r['html'], '/reset-password/'));
        $this->assertNull($user->fresh()->reset_diminta_at);
    }

    public function test_login_admin_butuh_kode(): void
    {
        Mail::fake();
        $admin = $this->adminDuaLangkah();

        $this->login($admin, ['remember' => 1])->assertRedirect(route('login.kode'))->assertCookieMissing(auth()->guard()->getRecallerName());
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/login/kode')->assertOk()->assertDontSee($admin->email);

        $kode = $this->emailTerakhir()->kode;
        $this->post('/login/kode', ['kode' => $kode === '000000' ? '111111' : '000000'])->assertSessionHasErrors('kode');
        $this->assertGuest();
        $this->post('/login/kode', ['kode' => $kode])->assertRedirect()->assertCookie(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($admin);
    }

    public function test_kode_hangus_setelah_lima_kali_salah_atau_sepuluh_menit(): void
    {
        Mail::fake();
        $admin = $this->adminDuaLangkah();
        $this->login($admin);
        $kode = $this->emailTerakhir()->kode;
        $salah = $kode === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/kode', ['kode' => $salah]);
        }
        $this->post('/login/kode', ['kode' => $kode])->assertRedirect(route('login'));
        $this->assertGuest();

        $this->login($admin);
        $this->travel(11)->minutes();
        $this->post('/login/kode', ['kode' => $this->emailTerakhir()->kode])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_pengiriman_kode_dibatasi(): void
    {
        Mail::fake();
        $admin = $this->adminDuaLangkah();
        for ($i = 0; $i < 7; $i++) {
            $this->login($admin);
        }
        Mail::assertSentCount(5);
        $this->assertGuest();
    }

    public function test_mahasiswa_dan_admin_yang_belum_mengaktifkan_langsung_masuk(): void
    {
        Mail::fake();
        $mhs = User::factory()->create();
        $mhs->forceFill(['dua_langkah_at' => now()])->save();
        foreach ([$mhs, User::factory()->admin()->create()] as $user) {
            $this->login($user);
            $this->assertAuthenticatedAs($user);
            auth()->logout();
        }
        Mail::assertNothingSent();
    }

    public function test_admin_tidak_terkunci_kalau_layanan_email_dilepas(): void
    {
        $admin = $this->adminDuaLangkah();
        config(['mail.mailers.gmail.script_url' => null]);
        $this->login($admin)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_aktifkan_dan_matikan_dua_langkah(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/akun')->assertOk()->assertSee('Login dua langkah');

        $this->post(route('dua-langkah.aktifkan'), ['kode' => '123456'])->assertSessionHasErrors('kode');
        $this->post(route('dua-langkah.kirim'));
        $this->assertNull($admin->fresh()->dua_langkah_at);
        $this->post(route('dua-langkah.aktifkan'), ['kode' => $this->emailTerakhir()->kode]);
        $this->assertNotNull($admin->fresh()->dua_langkah_at);

        $this->delete(route('dua-langkah.matikan'), ['password_sekarang' => 'salah'])->assertSessionHasErrors('password_sekarang');
        $this->delete(route('dua-langkah.matikan'), ['password_sekarang' => 'password']);
        $this->assertNull($admin->fresh()->dua_langkah_at);

        $this->actingAs(User::factory()->create())->post(route('dua-langkah.kirim'))->assertForbidden();
    }

    public function test_seeder_tidak_menghidupkan_lagi_admin_demo(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::where('email', 'admin@campus.test')->delete();
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseMissing('users', ['email' => 'admin@campus.test']);
    }
}
