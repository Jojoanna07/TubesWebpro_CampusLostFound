<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User { return User::factory()->admin()->create(); }

    private function kirim(User $user, string $judul = 'Tes'): void
    {
        $user->notify(new StatusUpdated($judul, 'Pesan '.$judul, '/klaim', StatusUpdated::TONE_INFO));
    }

    /* ---------- Notifikasi terkirim saat status berubah ---------- */

    public function test_verifikasi_laporan_memberi_notifikasi_ke_pelapor(): void
    {
        $item = Item::factory()->create(['nama' => 'Jaket Abu']);

        $this->actingAs($this->admin())->post(route('admin.laporan.verifikasi', $item));

        $n = $item->pelapor->notifications()->first();
        $this->assertNotNull($n);
        $this->assertSame('sukses', $n->data['tone']);
        $this->assertStringContainsString('Jaket Abu', $n->data['pesan']);
        $this->assertSame(route('katalog.show', $item, false), $n->data['url']);
    }

    public function test_penolakan_laporan_memberi_notifikasi_beserta_alasan(): void
    {
        $item = Item::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.laporan.tolak', $item), ['alasan' => 'Foto buram']);

        $n = $item->pelapor->notifications()->first();
        $this->assertNotNull($n);
        $this->assertSame('gagal', $n->data['tone']);
        $this->assertStringContainsString('Foto buram', $n->data['pesan']);
    }

    public function test_laporan_yang_gagal_diproses_tidak_memberi_notifikasi(): void
    {
        $item = Item::factory()->terverifikasi()->create(); // sudah diproses

        $this->actingAs($this->admin())->post(route('admin.laporan.verifikasi', $item));

        $this->assertSame(0, $item->pelapor->notifications()->count());
    }

    public function test_klaim_disetujui_memberi_notifikasi_ke_pengklaim(): void
    {
        $item = Item::factory()->ditemukan()->terverifikasi()->create(['nama' => 'Payung Biru']);
        $claim = Claim::factory()->for($item)->create();

        $this->actingAs($this->admin())->post(route('admin.klaim.setujui', $claim));

        $n = $claim->pengklaim->notifications()->first();
        $this->assertNotNull($n);
        $this->assertSame('sukses', $n->data['tone']);
        $this->assertStringContainsString('Payung Biru', $n->data['pesan']);
        $this->assertSame(route('klaim.index', [], false), $n->data['url']);
    }

    public function test_klaim_ditolak_memberi_notifikasi_beserta_alasan(): void
    {
        $claim = Claim::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.klaim.tolak', $claim), ['alasan' => 'Bukti kurang']);

        $n = $claim->pengklaim->notifications()->first();
        $this->assertNotNull($n);
        $this->assertSame('gagal', $n->data['tone']);
        $this->assertStringContainsString('Bukti kurang', $n->data['pesan']);
    }

    public function test_klaim_yang_gagal_disetujui_tidak_memberi_notifikasi(): void
    {
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        Claim::factory()->for($item)->create(['status' => Claim::STATUS_DISETUJUI]);
        $kedua = Claim::factory()->for($item)->create();

        $this->actingAs($this->admin())->post(route('admin.klaim.setujui', $kedua));

        $this->assertSame(0, $kedua->pengklaim->notifications()->count());
    }

    public function test_pengembalian_memberi_notifikasi_ke_pengklaim_dan_menolak_klaim_lain(): void
    {
        $item = Item::factory()->ditemukan()->terverifikasi()->create();
        $c1 = Claim::factory()->for($item)->create(['status' => Claim::STATUS_DISETUJUI]);
        $c2 = Claim::factory()->for($item)->create();

        $this->actingAs($this->admin())->post(route('admin.klaim.kembalikan', $c1));

        $n1 = $c1->pengklaim->notifications()->first();
        $this->assertNotNull($n1);
        $this->assertSame('sukses', $n1->data['tone']);

        $n2 = $c2->pengklaim->notifications()->first();
        $this->assertNotNull($n2);
        $this->assertSame('gagal', $n2->data['tone']);
        $this->assertStringContainsString('sudah dikembalikan', $n2->data['pesan']);
    }

    /* ---------- API ---------- */

    public function test_api_notifikasi_hanya_milik_sendiri(): void
    {
        $m = User::factory()->create();
        $lain = User::factory()->create();
        $this->kirim($m, 'Milik Saya A');
        $this->kirim($m, 'Milik Saya B');
        $this->kirim($lain, 'Milik Orang Lain');

        $this->actingAs($m)->getJson('/api/notifikasi')
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(2, 'data')
            ->assertDontSee('Milik Orang Lain');

        $this->actingAs($m)->getJson('/api/notifikasi/jumlah')->assertOk()->assertJsonPath('unread_count', 2);
    }

    public function test_api_notifikasi_butuh_login(): void
    {
        $this->getJson('/api/notifikasi')->assertUnauthorized();
        $this->getJson('/api/notifikasi/jumlah')->assertUnauthorized();
        $this->postJson('/api/notifikasi/baca')->assertUnauthorized();
    }

    public function test_tandai_satu_notifikasi_dibaca(): void
    {
        $m = User::factory()->create();
        $this->kirim($m, 'A');
        $this->kirim($m, 'B');
        $id = $m->notifications()->first()->id;

        $this->actingAs($m)->postJson("/api/notifikasi/{$id}/baca")
            ->assertOk()->assertJsonPath('unread_count', 1);

        $this->assertNotNull($m->notifications()->whereKey($id)->first()->read_at);
    }

    public function test_tidak_bisa_menandai_notifikasi_milik_orang_lain(): void
    {
        $m = User::factory()->create();
        $lain = User::factory()->create();
        $this->kirim($lain);
        $idLain = $lain->notifications()->first()->id;

        $this->actingAs($m)->postJson("/api/notifikasi/{$idLain}/baca")->assertOk();

        $this->assertSame(1, $lain->unreadNotifications()->count());
    }

    public function test_tandai_semua_dibaca(): void
    {
        $m = User::factory()->create();
        $lain = User::factory()->create();
        $this->kirim($m);
        $this->kirim($m);
        $this->kirim($lain);

        $this->actingAs($m)->postJson('/api/notifikasi/baca')
            ->assertOk()->assertJsonPath('unread_count', 0);

        $this->assertSame(0, $m->unreadNotifications()->count());
        $this->assertSame(1, $lain->unreadNotifications()->count()); // milik orang lain tidak ikut
    }

    /* ---------- Halaman & navbar ---------- */

    public function test_halaman_notifikasi_untuk_mahasiswa(): void
    {
        $this->actingAs(User::factory()->create())->get('/notifikasi')
            ->assertOk()
            ->assertSee('data-csr="notifikasi"', false)
            ->assertSee(route('api.notifikasi.index'), false);

        $this->actingAs($this->admin())->get('/notifikasi')->assertForbidden();
    }

    public function test_halaman_notifikasi_butuh_login(): void
    {
        $this->get('/notifikasi')->assertRedirect(route('login'));
    }

    public function test_navbar_mahasiswa_menampilkan_badge_dan_admin_tidak(): void
    {
        $m = User::factory()->create();
        $this->kirim($m);

        $this->actingAs($m)->get('/katalog')->assertOk()
            ->assertSee('data-notif-badge', false)
            ->assertSee('belum dibaca');

        $this->actingAs($this->admin())->get('/katalog')->assertOk()
            ->assertDontSee('data-notif-badge', false);
    }
}
