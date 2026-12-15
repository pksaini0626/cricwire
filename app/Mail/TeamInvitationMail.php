<?php

namespace App\Mail;

use App\Models\LocalTeam;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LocalTeam $team,
        public string $inviteUrl,
        public ?User $invitedBy = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You're invited to join {$this->team->name} on CricWire! 🏏"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.team-invitation',
            with: [
                'team' => $this->team,
                'inviteUrl' => $this->inviteUrl,
                'invitedBy' => $this->invitedBy,
            ],
        );
    }
}
