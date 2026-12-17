<?php

namespace App\Mail;

use App\Models\TeamChallenge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamChallengeNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public TeamChallenge $challenge,
        public string $headline,
        public string $bodyText,
        public string $actionUrl,
        public string $actionLabel = 'View Challenge',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->headline . ' | CricWire Local Cricket'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.team-challenge-notification',
        );
    }
}
