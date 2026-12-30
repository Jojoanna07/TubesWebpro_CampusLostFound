<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Mail;

/** Email seputar akun: link password baru atau kode verifikasi. */
class PesanAkun extends Mailable
{
    public function __construct(
        public string $judul,
        public string $nama,
        public string $isi,
        public string $catatan,
        public ?string $kode = null,
        public ?string $link = null,
    ) {}

    /** Layanan email sudah dipasang? Kalau belum, web memakai alur lama (link dikirim admin, tanpa kode login). */
    public static function aktif(): bool
    {
        return filled(config('mail.mailers.gmail.script_url')) && filled(config('mail.mailers.gmail.rahasia'));
    }

    /** Melempar exception kalau gagal terkirim. */
    public static function kirim(User $user, self $pesan): void
    {
        Mail::mailer('gmail')->to($user->email)->send($pesan);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->judul);
    }

    public function content(): Content
    {
        return new Content(view: 'email.pesan-akun', text: 'email.pesan-akun-teks');
    }
}
