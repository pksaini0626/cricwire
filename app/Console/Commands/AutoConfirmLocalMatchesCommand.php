<?php

namespace App\Console\Commands;

use App\Services\LocalMatchScorecardService;
use Illuminate\Console\Command;

class AutoConfirmLocalMatchesCommand extends Command
{
    protected $signature = 'local-matches:auto-confirm';

    protected $description = 'Auto-confirm local matches pending captain confirmation for more than 6 hours';

    public function handle(LocalMatchScorecardService $service): int
    {
        $confirmed = $service->autoConfirmElapsedMatches();
        $this->info("Auto-confirmed {$confirmed} local match(es).");

        return self::SUCCESS;
    }
}
