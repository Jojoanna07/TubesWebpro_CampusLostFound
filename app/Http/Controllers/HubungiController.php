<?php

namespace App\Http\Controllers;

use App\Mail\PesanAkun;
use App\Models\PesanKontak;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Form "Hubungi Admin". Email dan nomor admin tidak pernah ditampilkan: pesan disimpan di database,
 * lalu semua akun yang SAAT INI berperan admin mendapat notifikasi (dan email, kalau layanannya aktif).
 */
class HubungiController extends Controller
{
    /** Batas email pemberitahuan per hari, supaya kuota Gmail (100/hari) cukup untuk kode login dan reset password. */
    private const MAKS_EMAIL_PER_HARI = 20;

    public function form(Request $request): View|RedirectResponse
    {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.pesan.index');
        }

        return view('hubungi', [
            'user' => $request->user(),
            'pesan' => $request->user()?->pesan()->latest()->latest('id')->limit(10)->get() ?? collect(),
        ]);
    }

    public function kirim(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'nama' => [$user ? 'exclude' : 'required', 'string', 'max:100'],
            'email' => [$user ? 'exclude' : 'required', 'email', 'max:150'],
            'topik' => ['required', Rule::in(PesanKontak::TOPIK)],
            'isi' => ['required', 'string', 'min:10', 'max:1000'],
        ]);
        $sukses = $user
            ? 'Pesan terkirim. Balasan admin akan muncul di notifikasimu.'
            : 'Pesan terkirim. Admin akan membalas ke emailmu.';

        // Kolom jebakan: tidak terlihat oleh orang, tapi biasanya diisi bot.
        if ($request->filled('situs_web')) {
            return back()->with('status', $sukses);
        }

        // Tamu dihitung per IP; dibuat lebih longgar karena satu wifi kampus bisa dipakai banyak orang.
        $kunci = $user ? "hubungi:user:{$user->id}" : 'hubungi:ip:'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, $user ? 5 : 10)) {
            return back()->withInput()->with('error', 'Kamu sudah mengirim beberapa pesan. Coba lagi satu jam lagi, ya.');
        }
        RateLimiter::hit($kunci, 3600);

        $pesan = PesanKontak::create($data + ['user_id' => $user?->id, 'nama' => $user?->name, 'email' => $user?->email]);

        $admins = User::admins();
        Notification::send($admins, StatusUpdated::pesanBaru($pesan));
        $link = route('admin.pesan.index');
        dispatch(fn () => $this->emailkan($pesan, $admins, $link))->afterResponse();

        return back()->with('status', $sukses);
    }

    private function emailkan(PesanKontak $pesan, iterable $admins, string $link): void
    {
        if (! PesanAkun::aktif()) {
            return;
        }

        foreach ($admins as $admin) {
            // Akun demo (…@campus.test) tidak punya kotak masuk.
            if (Str::endsWith($admin->email, '.test') || ! RateLimiter::attempt('hubungi:email', self::MAKS_EMAIL_PER_HARI, fn () => true, 86400)) {
                continue;
            }
            try {
                PesanAkun::kirim($admin, new PesanAkun(
                    judul: 'Pesan baru di Campus Lost & Found',
                    nama: $admin->name,
                    isi: "ada pesan dari {$pesan->nama} ({$pesan->topik}):\n\n{$pesan->isi}",
                    catatan: 'Balas lewat website supaya alamat emailmu tidak terlihat oleh pengirim.',
                    link: $link,
                    tombol: 'Buka pesan',
                ));
            } catch (Throwable $e) {
                report($e); // pesannya tetap ada di website
            }
        }
    }
}
