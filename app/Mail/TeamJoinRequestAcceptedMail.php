<?php

namespace App\Mail;

use App\Models\LocalTeam;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamJoinRequestAcceptedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $player,
        public LocalTeam $team,
        public ?User $acceptedBy = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your request to join {$this->team->name} was accepted! ✅"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.team-join-request-accepted',
            with: [
                'player' => $this->player,
                'team' => $this->team,
                'acceptedBy' => $this->acceptedBy,
                'teamUrl' => route('local-cricket.teams.show', $this->team->slug),
            ],
        );
    }
}
