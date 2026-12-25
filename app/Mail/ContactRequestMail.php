<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $requester,
        public User $receiver,
        public ?string $noteMessage = null,
        public string $profileUrl = ''
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->requester->name} requested your contact information on CricWire",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-request',
        );
    }
}
