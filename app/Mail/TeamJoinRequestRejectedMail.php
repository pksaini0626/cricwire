<?php

namespace App\Mail;

use App\Models\LocalTeam;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamJoinRequestRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $player,
        public LocalTeam $team,
        public string $browseTeamsUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Update on your request to join {$this->team->name}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.team-join-request-rejected',
            with: [
                'player' => $this->player,
                'team' => $this->team,
                'browseTeamsUrl' => $this->browseTeamsUrl,
            ],
        );
    }
}
