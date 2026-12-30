<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

/**
 * Kirim email lewat Google Apps Script (docs/kirim-email.gs) memakai HTTPS,
 * karena Railway paket Free memblokir port SMTP.
 */
class GmailScriptTransport extends AbstractTransport
{
    public function __construct(private readonly string $url, private readonly string $rahasia)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        foreach ($message->getEnvelope()->getRecipients() as $penerima) {
            // Apps Script menjawab lewat redirect 302; Http mengikutinya otomatis.
            $res = Http::timeout(20)->post($this->url, [
                'rahasia' => $this->rahasia,
                'ke' => $penerima->getAddress(),
                'judul' => $email->getSubject(),
                'teks' => (string) $email->getTextBody(),
                'html' => (string) $email->getHtmlBody(),
            ]);

            // Error Apps Script tetap berstatus 200, jadi yang diperiksa isi jawabannya.
            if ($res->json('ok') !== true) {
                throw new TransportException('Apps Script gagal mengirim email: '.($res->json('pesan') ?? 'HTTP '.$res->status()));
            }
        }
    }

    public function __toString(): string
    {
        return 'gmail-script';
    }
}
