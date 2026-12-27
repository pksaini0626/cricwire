<?php

namespace App\Mail;

use App\Models\LocalTeam;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamJoinRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $player,
        public LocalTeam $team
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New join request for {$this->team->name} from {$this->player->name}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.team-join-request-received',
            with: [
                'player' => $this->player,
                'team' => $this->team,
                'teamUrl' => route('local-cricket.teams.show', $this->team->slug),
            ],
        );
    }
}
