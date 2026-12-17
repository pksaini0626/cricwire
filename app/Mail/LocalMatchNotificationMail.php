<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LocalMatchNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $titleText,
        public string $bodyText,
        public ?string $actionUrl = null
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->titleText . ' - CricWire Local Cricket',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<div style="font-family:sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#0f172a;color:#f8fafc;border-radius:12px;">'
                . '<h2 style="margin:0 0 12px;color:#34d399;">' . e($this->titleText) . '</h2>'
                . '<p style="margin:0 0 20px;line-height:1.6;color:#cbd5e1;">' . e($this->bodyText) . '</p>'
                . ($this->actionUrl ? '<a href="' . e($this->actionUrl) . '" style="display:inline-block;padding:10px 18px;background:#10b981;color:#022c22;font-weight:700;text-decoration:none;border-radius:8px;">View Match</a>' : '')
                . '</div>',
        );
    }
}
