<?php

namespace App\Console\Commands;

use App\Mail\LocalMatchNotificationMail;
use App\Models\LocalMatch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendLocalMatchCaptainReminders extends Command
{
    protected $signature = 'local-matches:remind-captains';
    protected $description = 'Send email reminders to both team captains when 1 hour is left for a scheduled local match';

    public function handle(): int
    {
        $now = now();
        $windowEnd = $now->copy()->addMinutes(65);

        $matches = LocalMatch::with(['teamA.captain', 'teamB.captain', 'teamACaptain', 'teamBCaptain'])
            ->where('status', LocalMatch::STATUS_SCHEDULED)
            ->whereNull('captain_reminder_sent_at')
            ->whereNotNull('scheduled_at')
            ->whereBetween('scheduled_at', [$now, $windowEnd])
            ->get();

        $sentCount = 0;

        foreach ($matches as $match) {
            $captains = collect([
                $match->teamACaptain ?? $match->teamA?->captain,
                $match->teamBCaptain ?? $match->teamB?->captain,
            ])->filter(fn ($user) => $user && ! empty($user->email))
              ->unique('email');

            $teamAName = $match->teamA?->name ?? 'Team A';
            $teamBName = $match->teamB?->name ?? 'Team B';
            $timeText = $match->scheduled_at->format('d M Y, h:i A');
            $venueText = $match->ground_name ? " at {$match->ground_name}" : '';

            $title = "Match Starts in 1 Hour: {$teamAName} vs {$teamBName}";
            $body = "Reminder for team captains: Your match ({$teamAName} vs {$teamBName}) is scheduled for {$timeText}{$venueText}. Please ensure your squad, toss, and scorer are ready.";
            $url = $match->canonicalUrl();

            foreach ($captains as $captain) {
                Mail::to($captain->email)->queue(new LocalMatchNotificationMail($title, $body, $url));
                $sentCount++;
            }

            $match->update(['captain_reminder_sent_at' => now()]);
        }

        $this->info("Sent {$sentCount} captain reminder email(s) across {$matches->count()} match(es).");

        return self::SUCCESS;
    }
}
