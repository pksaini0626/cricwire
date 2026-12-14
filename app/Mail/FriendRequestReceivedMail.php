<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FriendRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $recipient,
        public User $sender
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->sender->name} sent you a friend request on CricWire 🏏"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.friend-request-received',
            with: [
                'recipient' => $this->recipient,
                'sender' => $this->sender,
                'actionUrl' => route('games.index'),
            ],
        );
    }
}
