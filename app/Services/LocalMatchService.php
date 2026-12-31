<?php

namespace App\Services;

use App\Mail\LocalMatchNotificationMail;
use App\Models\LocalMatch;
use App\Models\LocalTournament;
use App\Models\TeamChallenge;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LocalMatchService
{
    public const FIRST_PUBLIC_ID = 54120;

    public function generatePublicId(): int
    {
        $max = (int) LocalMatch::whereNotNull('public_id')->max('public_id');

        return $max >= self::FIRST_PUBLIC_ID ? $max + 1 : self::FIRST_PUBLIC_ID;
    }

    public function createFromChallenge(TeamChallenge $challenge): LocalMatch
    {
        $existing = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->where('source_id', $challenge->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $challenge->loadMissing(['challengerTeam', 'opponentTeam', 'createdBy']);

        $teamA = $challenge->challengerTeam;
        $teamB = $challenge->opponentTeam;

        $state = $challenge->target_state ?: ($teamA?->state ?: ($teamB?->state ?: null));
        $city = $challenge->target_district ?: ($teamA?->city ?: ($teamB?->city ?: null));

        $startsAt = null;
        if ($challenge->match_date && $challenge->start_time) {
            $startsAt = Carbon::parse(
                $challenge->match_date->format('Y-m-d') . ' ' . $challenge->start_time,
                'Asia/Kolkata'
            );
        }

        $slug = Str::slug(($teamA?->name ?? 'team-a') . ' vs ' . ($teamB?->name ?? 'team-b')) ?: 'local-match';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return DB::transaction(function () use ($challenge, $teamA, $teamB, $state, $city, $startsAt, $slug) {
                    $again = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
                        ->where('source_id', $challenge->id)
                        ->lockForUpdate()
                        ->first();

                    if ($again) {
                        return $again;
                    }

                    $publicId = $this->generatePublicId();

                    return LocalMatch::create([
                        'source_type' => LocalMatch::SOURCE_CHALLENGE,
                        'source_id' => $challenge->id,
                        'public_id' => $publicId,
                        'slug' => $slug,
                        'organizer_id' => $challenge->created_by_user_id,
                        'creator_id' => $challenge->created_by_user_id,
                        'team_a_id' => $challenge->challenger_team_id,
                        'team_b_id' => $challenge->opponent_team_id,
                        'team_a_captain_id' => $teamA?->captain_user_id,
                        'team_a_vice_captain_id' => $teamA?->vice_captain_user_id,
                        'team_b_captain_id' => $teamB?->captain_user_id,
                        'team_b_vice_captain_id' => $teamB?->vice_captain_user_id,
                        'ground_name' => $challenge->ground_name,
                        'ground_address' => $challenge->ground_address,
                        'ground_city' => $city,
                        'state' => $state,
                        'city' => $city,
                        'pitch_type' => $challenge->pitch_type,
                        'ball_type' => $challenge->ball_type,
                        'match_type' => $challenge->match_type ?? 'limited_overs',
                        'overs' => $challenge->overs,
                        'max_overs' => $challenge->overs,
                        'players_per_side' => $challenge->players_per_side,
                        'prizes' => $challenge->prize ?: null,
                        'match_rules' => $challenge->rules_note ?: null,
                        'status' => LocalMatch::STATUS_VENUE_PENDING,
                        'toss_status' => LocalMatch::TOSS_PENDING,
                        'scheduled_at' => $startsAt,
                        'starts_at' => $startsAt,
                    ]);
                });
            } catch (QueryException $e) {
                $existingAfter = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
                    ->where('source_id', $challenge->id)
                    ->first();

                if ($existingAfter) {
                    return $existingAfter;
                }

                if ($attempt === 4) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Failed to create local match from challenge.');
    }

    public function ensureTournamentMatchMetadata(LocalMatch $match, ?LocalTournament $tournament = null): LocalMatch
    {
        $tournament = $tournament ?: $match->tournament;
        $match->loadMissing(['teamA', 'teamB']);

        $slug = $match->slug ?: (Str::slug(($match->teamA?->name ?? 'team-a') . ' vs ' . ($match->teamB?->name ?? 'team-b')) ?: 'local-match');
        $state = $match->state ?: ($tournament?->state ?? $match->teamA?->state);
        $city = $match->city ?: ($match->ground_city ?: ($tournament?->ground_city ?? $match->teamA?->city));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return DB::transaction(function () use ($match, $slug, $state, $city) {
                    $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
                    $updates = [
                        'source_type' => $locked->source_type ?: LocalMatch::SOURCE_TOURNAMENT,
                        'source_id' => $locked->source_id ?: $locked->id,
                        'slug' => $locked->slug ?: $slug,
                        'state' => $locked->state ?: $state,
                        'city' => $locked->city ?: $city,
                        'starts_at' => $locked->starts_at ?: $locked->scheduled_at,
                        'toss_status' => $locked->toss_status ?: LocalMatch::TOSS_PENDING,
                    ];

                    if (!$locked->public_id) {
                        $updates['public_id'] = $this->generatePublicId();
                    }

                    $locked->update($updates);

                    return $locked->fresh();
                });
            } catch (QueryException $e) {
                if ($attempt === 4) {
                    throw $e;
                }
            }
        }

        return $match;
    }

    public function extractYouTubeVideoId(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);

        if (!$parts || empty($parts['host']) || empty($parts['scheme']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw ValidationException::withMessages(['streaming_url' => 'Please enter a valid YouTube URL.']);
        }

        $host = strtolower($parts['host']);
        $allowedHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'];
        if (!in_array($host, $allowedHosts, true)) {
            throw ValidationException::withMessages(['streaming_url' => 'Only YouTube URLs (youtube.com or youtu.be) are supported.']);
        }

        $path = trim($parts['path'] ?? '', '/');

        // Reject channel or playlist-only URLs
        if (
            str_starts_with($path, 'channel/') ||
            str_starts_with($path, 'c/') ||
            str_starts_with($path, 'user/') ||
            str_starts_with($path, '@') ||
            $path === 'playlist'
        ) {
            throw ValidationException::withMessages(['streaming_url' => 'Channel and playlist-only URLs are not allowed. Please paste a specific video or live stream URL.']);
        }

        $videoId = null;

        if ($host === 'youtu.be') {
            $segments = explode('/', $path);
            $videoId = $segments[0] ?? null;
        } else {
            parse_str($parts['query'] ?? '', $query);
            if ($path === 'watch' && !empty($query['v'])) {
                $videoId = $query['v'];
            } elseif (preg_match('#^(live|embed)/([A-Za-z0-9_-]{6,20})#', $path, $m)) {
                $videoId = $m[2];
            }
        }

        if (!$videoId || !preg_match('/^[A-Za-z0-9_-]{6,20}$/', $videoId)) {
            throw ValidationException::withMessages(['streaming_url' => 'Could not extract a valid YouTube video ID from this URL.']);
        }

        return $videoId;
    }

    /**
     * Auto-calculated awards from real scorecard data.
     * Returns empty results until real batting and bowling scorecard data exists.
     */
    public function autoAwards(LocalMatch $match): array
    {
        try {
            $scorecard = app(LocalMatchScorecardService::class)->buildScorecard($match);
        } catch (\Throwable $e) {
            return [
                'most_runs' => null,
                'most_wickets' => null,
                'top_scorer' => null,
            ];
        }

        $batters = [];
        $bowlers = [];

        foreach ($scorecard as $inning) {
            $teamName = $inning['batting_team_name'] ?? '';
            $bowlTeamName = $inning['bowling_team_name'] ?? '';

            foreach ($inning['batting'] ?? [] as $b) {
                $key = strtolower(trim($b['name'] ?? ''));
                if ($key === '') {
                    continue;
                }
                if (! isset($batters[$key])) {
                    $batters[$key] = [
                        'name' => $b['name'],
                        'team' => $teamName,
                        'runs' => 0,
                        'balls' => 0,
                        'fours' => 0,
                        'sixes' => 0,
                        'is_out' => (bool) ($b['is_out'] ?? false),
                    ];
                }
                $batters[$key]['runs'] += (int) ($b['runs'] ?? 0);
                $batters[$key]['balls'] += (int) ($b['balls'] ?? 0);
                $batters[$key]['fours'] += (int) ($b['fours'] ?? 0);
                $batters[$key]['sixes'] += (int) ($b['sixes'] ?? 0);
                if (! ($b['is_out'] ?? false)) {
                    $batters[$key]['is_out'] = false;
                }
            }

            foreach ($inning['bowling'] ?? [] as $bw) {
                $key = strtolower(trim($bw['name'] ?? ''));
                if ($key === '') {
                    continue;
                }
                if (! isset($bowlers[$key])) {
                    $bowlers[$key] = [
                        'name' => $bw['name'],
                        'team' => $bowlTeamName,
                        'wickets' => 0,
                        'runs' => 0,
                        'legal_balls' => 0,
                        'overs' => $bw['overs'] ?? '0.0',
                        'economy' => $bw['economy'] ?? '0.00',
                    ];
                }
                $bowlers[$key]['wickets'] += (int) ($bw['wickets'] ?? 0);
                $bowlers[$key]['runs'] += (int) ($bw['runs'] ?? 0);
                $bowlers[$key]['legal_balls'] += (int) ($bw['legal_balls'] ?? 0);
                $lb = $bowlers[$key]['legal_balls'];
                $bowlers[$key]['overs'] = intdiv($lb, 6) . '.' . ($lb % 6);
                $bowlers[$key]['economy'] = $lb > 0 ? number_format($bowlers[$key]['runs'] / ($lb / 6), 2) : '0.00';
            }
        }

        usort($batters, fn ($a, $b) => ($b['runs'] <=> $a['runs']) ?: ($a['balls'] <=> $b['balls']));
        usort($bowlers, fn ($a, $b) => ($b['wickets'] <=> $a['wickets']) ?: ($a['runs'] <=> $b['runs']));

        $topBatter = (! empty($batters) && $batters[0]['runs'] > 0) ? $batters[0] : null;
        $topBowler = (! empty($bowlers) && $bowlers[0]['wickets'] > 0) ? $bowlers[0] : null;

        return [
            'most_runs' => $topBatter,
            'top_scorer' => $topBatter,
            'most_wickets' => $topBowler,
            'top_batters' => array_slice($batters, 0, 5),
            'top_bowlers' => array_slice($bowlers, 0, 5),
        ];
    }

    public function notifyUsers(Collection $users, string $type, string $title, string $message, string $actionUrl, array $data = []): void
    {
        $uniqueUsers = $users->filter()->unique('id');

        foreach ($uniqueUsers as $user) {
            try {
                UserNotification::create([
                    'user_id' => $user->id,
                    'type' => $type,
                    'title' => $title,
                    'body' => $message,
                    'action_url' => $actionUrl,
                    'data' => $data,
                ]);
            } catch (\Throwable $e) {
                Log::warning('LocalMatch in-app notification failed', [
                    'user_id' => $user->id,
                    'type' => $type,
                    'error' => $e->getMessage(),
                ]);
            }

            if ($user->email) {
                try {
                    Mail::to($user->email)->send(new LocalMatchNotificationMail(
                        $title,
                        $message,
                        url($actionUrl)
                    ));
                } catch (\Throwable $e) {
                    Log::warning('LocalMatch email notification failed', [
                        'user_id' => $user->id,
                        'type' => $type,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    public function matchCaptains(LocalMatch $match): Collection
    {
        $match->loadMissing(['teamACaptain', 'teamBCaptain', 'teamA.captain', 'teamB.captain']);

        return collect([
            $match->teamACaptain ?? $match->teamA?->captain,
            $match->teamBCaptain ?? $match->teamB?->captain,
        ])->filter()->unique('id');
    }

    public function matchStakeholders(LocalMatch $match): Collection
    {
        $match->loadMissing(['creator', 'organizer']);

        return $this->matchCaptains($match)
            ->push($match->creator)
            ->push($match->organizer)
            ->filter()
            ->unique('id');
    }
}
