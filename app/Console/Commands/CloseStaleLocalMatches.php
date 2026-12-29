<?php

namespace App\Console\Commands;

use App\Services\MatchTimingService;
use Illuminate\Console\Command;

class CloseStaleLocalMatches extends Command
{
    protected $signature = 'local-matches:close-stale';
    protected $description = 'Expire friendly/challenge matches with no ball bowled for 7 days and mark tournament matches closure pending';

    public function handle(MatchTimingService $timing): int
    {
        $result = $timing->closeStaleMatches();

        $this->info("Expired {$result['expired']} match(es), marked {$result['closure_pending']} tournament match(es) closure pending.");

        return self::SUCCESS;
    }
}
