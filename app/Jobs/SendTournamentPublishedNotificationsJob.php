<?php

namespace App\Jobs;

use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalTournamentTeamInvitation;
use App\Models\UserNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendTournamentPublishedNotificationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $tournamentId)
    {
    }

    public function handle(): void
    {
        $tournament = LocalTournament::find($this->tournamentId);
        if (!$tournament || !$tournament->city_id) {
            return;
        }

        // Send only once per tournament
        if ($tournament->published_notified_at !== null) {
            return;
        }

        $joinedTeamIds = $tournament->teams()
            ->pluck('local_teams.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $invitedTeamIds = LocalTournamentTeamInvitation::where('local_tournament_id', $tournament->id)
            ->pluck('local_team_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $excludedTeamIds = array_values(array_unique(array_merge($joinedTeamIds, $invitedTeamIds)));
        $organizerId = (int) $tournament->organizer_id;

        $district = $tournament->city ?: ($tournament->ground_city ?: 'your district');
        $fee = (int) ($tournament->entry_fee_amount ?? 0);
        $feeText = $fee > 0 ? " Entry Fee ₹{$fee}." : '';
        $body = "New Open Tournament in {$district}: {$tournament->name}.{$feeText} Would you like to join? Tap karke tournament dekho.";
        $actionUrl = route('local-cricket.tournaments.show', $tournament->slug);

        $notifiedUserIds = [];

        LocalTeam::query()
            ->where('city_id', $tournament->city_id)
            ->when(!empty($excludedTeamIds), fn ($q) => $q->whereNotIn('id', $excludedTeamIds))
            ->orderBy('id')
            ->chunkById(200, function ($teams) use ($tournament, $organizerId, $body, $actionUrl, &$notifiedUserIds) {
                $rows = [];
                $now = now();

                foreach ($teams as $team) {
                    // Skip organiser's own teams
                    if ($team->isAdminUserId($organizerId) || $team->isCaptainUserId($organizerId)) {
                        continue;
                    }

                    $recipients = collect([
                        $team->admin_user_id,
                        $team->created_by_user_id,
                        $team->created_by,
                        $team->captain_user_id,
                    ])->filter()->map(fn ($id) => (int) $id)->unique();

                    foreach ($recipients as $userId) {
                        if ($userId === $organizerId || isset($notifiedUserIds[$userId])) {
                            continue;
                        }
                        $notifiedUserIds[$userId] = true;
                        $rows[] = [
                            'user_id' => $userId,
                            'type' => UserNotification::TYPE_TOURNAMENT_PUBLISHED,
                            'title' => "New Tournament in {$tournament->city}",
                            'body' => $body,
                            'action_url' => $actionUrl,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if (!empty($rows)) {
                    UserNotification::insert($rows);
                }
            });

        $tournament->update(['published_notified_at' => now()]);
    }
}
