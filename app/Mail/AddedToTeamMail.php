<?php

namespace App\Mail;

use App\Models\LocalTeam;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AddedToTeamMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $player,
        public LocalTeam $team,
        public ?User $addedBy = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You have been added to {$this->team->name} on CricWire! 🏏"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.added-to-team',
            with: [
                'player' => $this->player,
                'team' => $this->team,
                'addedBy' => $this->addedBy,
                'teamUrl' => route('local-cricket.teams.show', $this->team->slug),
            ],
        );
    }
}
