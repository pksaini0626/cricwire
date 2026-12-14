<?php

namespace App\Mail;

use App\Models\LocalTeam;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RemovedFromTeamMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $player,
        public LocalTeam $team,
        public ?User $removedBy = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Update regarding your membership in {$this->team->name}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.removed-from-team',
            with: [
                'player' => $this->player,
                'team' => $this->team,
                'removedBy' => $this->removedBy,
                'dashboardUrl' => route('local-cricket.dashboard'),
            ],
        );
    }
}
