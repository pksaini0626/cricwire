<?php

namespace App\Mail;

use App\Models\LocalTournamentJoinRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TournamentJoinRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LocalTournamentJoinRequest $joinRequest,
        public array $selectedPlayerNames,
        public string $tournamentUrl,
        public ?int $slotsLeft = null
    ) {}

    public function envelope(): Envelope
    {
        $teamName = $this->joinRequest->team?->name ?? 'A team';
        $tournamentName = $this->joinRequest->tournament?->name ?? 'Tournament';

        return new Envelope(
            subject: "New Tournament Entry Request: {$teamName} for {$tournamentName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tournament-join-request',
        );
    }
}
