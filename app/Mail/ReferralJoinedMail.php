<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReferralJoinedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $referrer,
        public User $referredUser,
        public int $bonusGems = 0
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your friend joined CricWire using your referral link! ðŸŽ‰'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.referral-joined',
            with: [
                'referrer' => $this->referrer,
                'referredUser' => $this->referredUser,
                'bonusGems' => $this->bonusGems,
                'dashboardUrl' => route('local-cricket.landing'),
            ],
        );
    }
}
