<?php

namespace App\Console\Commands;

use App\Models\Poll;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupExpiredPollsCommand extends Command
{
    protected $signature = 'polls:cleanup-expired';

    protected $description = 'Delete images from expired polls and deactivate them';

    public function handle(): int
    {
        $expiredPolls = Poll::whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->where(function ($q) {
                $q->whereNotNull('image')->orWhere('is_active', true);
            })
            ->get();

        $deletedImages = 0;

        foreach ($expiredPolls as $poll) {
            if (!empty($poll->image)) {
                if (Storage::disk('public')->exists($poll->image)) {
                    Storage::disk('public')->delete($poll->image);
                    $deletedImages++;
                }
                $poll->image = null;
            }

            if ($poll->is_active) {
                $poll->is_active = false;
            }

            $poll->save();
        }

        $this->info("Cleaned up {$expiredPolls->count()} expired polls ({$deletedImages} images deleted).");

        return self::SUCCESS;
    }
}
