<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PesanAkun;
use App\Models\PesanKontak;
use App\Notifications\StatusUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** Pesan Masuk: baca, balas, tandai selesai, atau hapus pesan dari form Hubungi Admin. */
class PesanController extends Controller
{
    public function index(Request $request): View
    {
        $selesai = $request->query('tab') === 'selesai';

        return view('admin.pesan', [
            'selesai' => $selesai,
            'pesan' => PesanKontak::query()
                ->when($selesai, fn ($q) => $q->whereNotNull('selesai_at')->latest('selesai_at'), fn ($q) => $q->whereNull('selesai_at')->oldest())
                ->paginate(10)->withQueryString(),
            'jumlah' => ['baru' => PesanKontak::whereNull('selesai_at')->count(), 'selesai' => PesanKontak::whereNotNull('selesai_at')->count()],
        ]);
    }

    /** Mahasiswa mendapat balasan di notifikasi web; tamu lewat email dari website (bukan email pribadi admin). */
    public function balas(Request $request, PesanKontak $pesan): RedirectResponse
    {
        $balasan = $request->validate(['balasan' => ['required', 'string', 'max:1000']])['balasan'];

        if ($pesan->selesai_at) {
            return back()->with('error', 'Pesan ini sudah selesai.');
        }

        if (! $pesan->user) {
            if (! PesanAkun::aktif()) {
                return back()->withInput()->with('error', 'Layanan email belum dipasang, jadi pesan tamu belum bisa dibalas dari sini.');
            }
            try {
                PesanAkun::kirim($pesan->email, new PesanAkun(
                    judul: 'Balasan dari admin Campus Lost & Found',
                    nama: $pesan->nama,
                    isi: "ini balasan untuk pesanmu:\n\n{$balasan}",
                    catatan: 'Pesanmu: "'.$pesan->isi.'". Kalau masih ada pertanyaan, kirim pesan baru lewat halaman Hubungi Admin.',
                    link: route('hubungi'),
                    tombol: 'Hubungi Admin',
                ));
            } catch (Throwable $e) {
                report($e);

                return back()->withInput()->with('error', 'Balasan gagal dikirim. Coba lagi sebentar lagi.');
            }
        }

        $pesan->update(['balasan' => $balasan, 'selesai_at' => now()]);
        $pesan->user?->notify(StatusUpdated::pesanDibalas($pesan));

        return back()->with('status', "Balasan untuk {$pesan->nama} terkirim.");
    }

    public function selesai(PesanKontak $pesan): RedirectResponse
    {
        $pesan->update(['selesai_at' => $pesan->selesai_at ?? now()]);

        return back()->with('status', 'Pesan ditandai selesai.');
    }

    public function hapus(PesanKontak $pesan): RedirectResponse
    {
        $pesan->delete();

        return back()->with('status', 'Pesan dihapus.');
    }
}
