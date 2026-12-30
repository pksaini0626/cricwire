<?php

namespace App\Services;

use App\Models\LocalMatch;
use App\Models\LocalTournament;
use App\Models\LocalTournamentGroup;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LocalTournamentFixtureService
{
    public const MODE_LEAGUE = 'league';
    public const MODE_GROUP = 'group';

    public function preview(LocalTournament $tournament, string $mode): array
    {
        $mode = $mode === self::MODE_GROUP ? self::MODE_GROUP : self::MODE_LEAGUE;

        if ($mode === self::MODE_GROUP) {
            $groups = $tournament->groups()->get();
            if ($groups->count() < 2) {
                throw ValidationException::withMessages(['fixtures' => 'Create at least 2 groups before generating group fixtures.']);
            }
            $teamGroups = $this->approvedTeamGroups($tournament);
            $fixtures = [];
            foreach ($groups as $group) {
                $teamIds = array_keys(array_filter($teamGroups, fn ($gid) => (int) $gid === (int) $group->id));
                if (count($teamIds) < 2) {
                    throw ValidationException::withMessages(['fixtures' => "Group {$group->name} needs at least 2 approved teams."]);
                }
                foreach ($this->roundRobin($teamIds) as $roundIndex => $pairs) {
                    foreach ($pairs as $pair) {
                        $fixtures[] = [
                            'group_id' => $group->id,
                            'group_name' => $group->name,
                            'round_number' => $roundIndex + 1,
                            'team_a_id' => $pair[0],
                            'team_b_id' => $pair[1],
                        ];
                    }
                }
            }
            // Order by round across all groups so every round's matches are scheduled together.
            usort($fixtures, fn ($a, $b) => $a['round_number'] <=> $b['round_number']);
            return $fixtures;
        }

        $teamIds = array_keys($this->approvedTeamGroups($tournament));
        if (count($teamIds) < 2) {
            throw ValidationException::withMessages(['fixtures' => 'At least 2 approved teams are required to generate fixtures.']);
        }
        $fixtures = [];
        foreach ($this->roundRobin($teamIds) as $roundIndex => $pairs) {
            foreach ($pairs as $pair) {
                $fixtures[] = [
                    'group_id' => null,
                    'group_name' => null,
                    'round_number' => $roundIndex + 1,
                    'team_a_id' => $pair[0],
                    'team_b_id' => $pair[1],
                ];
            }
        }
        return $fixtures;
    }

    public function createFixtures(LocalTournament $tournament, string $mode, string $startAt, User $actor): int
    {
        abort_unless($tournament->canManage($actor), 403);

        $mode = $mode === self::MODE_GROUP ? self::MODE_GROUP : self::MODE_LEAGUE;

        if ($this->existingFixtureCount($tournament) > 0) {
            throw ValidationException::withMessages(['fixtures' => 'Fixtures already exist. Delete existing fixtures before generating again.']);
        }

        $start = $this->parseDateTime($startAt);
        if (!$start) {
            throw ValidationException::withMessages(['fixtures' => 'Enter a valid start date and time.']);
        }

        $fixtures = $this->preview($tournament, $mode);
        $teams = $tournament->teams()->get()->keyBy('id');

        DB::transaction(function () use ($tournament, $fixtures, $teams, $start, $mode, $actor) {
            $slot = 1;
            foreach ($fixtures as $f) {
                $scheduledAt = $start->copy()->addHours($slot - 1);
                $teamA = $teams->get($f['team_a_id']);
                $teamB = $teams->get($f['team_b_id']);
                $slug = Str::slug(($teamA?->name ?? 'team-a') . ' vs ' . ($teamB?->name ?? 'team-b')) ?: 'local-match';

                LocalMatch::create([
                    'source_type' => LocalMatch::SOURCE_TOURNAMENT,
                    'organizer_id' => $tournament->organizer_id,
                    'creator_id' => $actor->id,
                    'tournament_id' => $tournament->id,
                    'group_id' => $f['group_id'],
                    'stage_type' => $mode,
                    'round_number' => $f['round_number'],
                    'match_number' => $slot,
                    'slug' => $slug,
                    'team_a_id' => $f['team_a_id'],
                    'team_b_id' => $f['team_b_id'],
                    'team_a_captain_id' => $teamA?->pivot?->captain_user_id,
                    'team_a_vice_captain_id' => $teamA?->pivot?->vice_captain_user_id,
                    'team_b_captain_id' => $teamB?->pivot?->captain_user_id,
                    'team_b_vice_captain_id' => $teamB?->pivot?->vice_captain_user_id,
                    'ground_name' => $tournament->ground_name,
                    'ground_address' => $tournament->ground_address,
                    'ground_city' => $tournament->ground_city ?: $tournament->city,
                    'state' => $tournament->state,
                    'city' => $tournament->city,
                    'pitch_type' => $tournament->pitch_type,
                    'ball_type' => $tournament->ball_type,
                    'match_type' => $tournament->match_type,
                    'overs' => $tournament->max_overs,
                    'max_overs' => $tournament->max_overs,
                    'max_balls' => $tournament->max_balls,
                    'pairs_count' => $tournament->pairs_count,
                    'overs_per_pair' => $tournament->overs_per_pair,
                    'players_per_side' => $tournament->players_per_side,
                    'status' => 'scheduled',
                    'toss_status' => LocalMatch::TOSS_PENDING,
                    'scheduled_at' => $scheduledAt,
                    'starts_at' => $scheduledAt,
                ]);
                $slot++;
            }
        });

        return count($fixtures);
    }

    public function deleteFixture(LocalTournament $tournament, int $matchId, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);

        $match = LocalMatch::where('tournament_id', $tournament->id)->findOrFail($matchId);

        if (in_array($match->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK, LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_PENDING_CONFIRMATION], true)
            || $match->actual_start_at) {
            throw ValidationException::withMessages(['fixtures' => 'A started or completed fixture cannot be deleted.']);
        }

        $match->delete();
    }

    public function updateFixtureSchedule(LocalTournament $tournament, int $matchId, string $scheduledAtRaw, string $ground, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);

        $match = LocalMatch::where('tournament_id', $tournament->id)->findOrFail($matchId);

        if ($match->status === LocalMatch::STATUS_COMPLETED) {
            throw ValidationException::withMessages(['fixtures' => 'A completed fixture cannot be rescheduled.']);
        }

        $scheduledAt = $this->parseDateTime($scheduledAtRaw);
        if (!$scheduledAt) {
            throw ValidationException::withMessages(['fixtures' => 'Enter a valid date and time.']);
        }

        $ground = trim($ground);
        if ($ground === '' || mb_strlen($ground) > 150) {
            throw ValidationException::withMessages(['fixtures' => 'Ground name is required (max 150 characters).']);
        }

        $match->update([
            'scheduled_at' => $scheduledAt,
            'starts_at' => $scheduledAt,
            'ground_name' => $ground,
        ]);
    }

    public function fixtures(LocalTournament $tournament)
    {
        return LocalMatch::with(['teamA', 'teamB'])
            ->where('tournament_id', $tournament->id)
            ->whereIn('stage_type', [self::MODE_LEAGUE, self::MODE_GROUP])
            ->orderBy('match_number')
            ->orderBy('id')
            ->get();
    }

    private function parseDateTime(string $value): ?Carbon
    {
        $value = trim(str_replace('T', ' ', $value));
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $value, 'Asia/Kolkata');
                if ($dt && $dt->format($format) === $value) {
                    return $dt;
                }
            } catch (\Throwable $e) {
            }
        }
        return null;
    }

    private function existingFixtureCount(LocalTournament $tournament): int
    {
        return LocalMatch::where('tournament_id', $tournament->id)
            ->whereIn('stage_type', [self::MODE_LEAGUE, self::MODE_GROUP])
            ->count();
    }

    private function approvedTeamGroups(LocalTournament $tournament): array
    {
        $rows = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournament->id)
            ->whereNotIn('status', ['removed', 'withdrawn', 'rejected'])
            ->orderBy('id')
            ->get(['local_team_id', 'group_id']);

        $out = [];
        foreach ($rows as $row) {
            $out[$row->local_team_id] = $row->group_id;
        }
        return $out;
    }

    private function roundRobin(array $teamIds): array
    {
        $teams = array_values($teamIds);
        if (count($teams) % 2 === 1) {
            $teams[] = null;
        }
        $count = count($teams);
        $rounds = [];
        for ($round = 0; $round < $count - 1; $round++) {
            $pairs = [];
            for ($i = 0; $i < $count / 2; $i++) {
                $a = $teams[$i];
                $b = $teams[$count - 1 - $i];
                if ($a !== null && $b !== null) {
                    $pairs[] = ($round % 2 === 0) ? [$a, $b] : [$b, $a];
                }
            }
            $rounds[] = $pairs;
            $fixed = array_shift($teams);
            $last = array_pop($teams);
            array_unshift($teams, $last);
            array_unshift($teams, $fixed);
        }
        return $rounds;
    }
}
