<?php

namespace App\Console\Commands;

use App\Models\LocalMatch;
use App\Models\TeamChallenge;
use App\Services\LocalMatchService;
use Illuminate\Console\Command;

class BackfillLocalMatches extends Command
{
    protected $signature = 'local-matches:backfill {--dry-run : Preview changes without writing to the database}';

    protected $description = 'Backfill unified local matches and 5-digit public IDs for accepted challenges and tournament matches';

    public function handle(LocalMatchService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $acceptedChallenges = TeamChallenge::where('status', TeamChallenge::STATUS_ACCEPTED)
            ->orderBy('accepted_at')
            ->orderBy('id')
            ->get();

        $existingChallengeIds = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->pluck('source_id')
            ->all();

        $missingChallenges = $acceptedChallenges->reject(fn ($c) => in_array($c->id, $existingChallengeIds, true));

        $tournamentMatchesMissingPublicId = LocalMatch::whereNull('public_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($dryRun) {
            $nextId = $service->generatePublicId();
            $this->info("[DRY RUN] Accepted challenges missing LocalMatch: {$missingChallenges->count()}");
            $this->info("[DRY RUN] Existing LocalMatches missing public_id: {$tournamentMatchesMissingPublicId->count()}");
            $this->info("[DRY RUN] Next public_id would start at: {$nextId}");
            return self::SUCCESS;
        }

        $createdCount = 0;
        foreach ($missingChallenges as $challenge) {
            $service->createFromChallenge($challenge);
            $createdCount++;
        }

        $updatedCount = 0;
        foreach ($tournamentMatchesMissingPublicId as $match) {
            $service->ensureTournamentMatchMetadata($match);
            $updatedCount++;
        }

        $this->info("Backfill complete. Created {$createdCount} challenge matches, updated {$updatedCount} existing matches.");

        return self::SUCCESS;
    }
}
