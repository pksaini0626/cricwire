<?php

namespace App\Console\Commands;

use App\Services\TeamChallengeService;
use Illuminate\Console\Command;

class ExpireTeamChallengesCommand extends Command
{
    protected $signature = 'challenges:expire-and-remind';

    protected $description = 'Expire overdue team challenges and send pending reminders';

    public function handle(TeamChallengeService $service): int
    {
        $expired = $service->expireChallenges();
        $reminded = $service->sendPendingReminders();

        $this->info("Expired {$expired} challenges and sent {$reminded} reminders.");

        return self::SUCCESS;
    }
}
