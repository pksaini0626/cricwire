<?php

namespace App\Services;

use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalTournamentGroup;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LocalTournamentKnockoutService
{
    public const STAGE_BY_ROUND = [
        1 => 'final',
        2 => 'semi_final',
        3 => 'quarter_final',
    ];

    public const ROUND_NAME = [
        1 => 'Final',
        2 => 'Semi-final',
        3 => 'Quarter-final',
    ];

    public const KNOCKOUT_STAGES = ['final', 'semi_final', 'quarter_final', 'knockout'];

    public function __construct(protected LocalCricketNrrService $nrr)
    {
    }

    public static function isKnockout(?string $stage): bool
    {
        return in_array((string) $stage, self::KNOCKOUT_STAGES, true);
    }

    public function knockoutMatchesQuery(LocalTournament $tournament)
    {
        return LocalMatch::where('tournament_id', $tournament->id)
            ->whereIn('stage_type', self::KNOCKOUT_STAGES);
    }

    public function hasBracket(LocalTournament $tournament): bool
    {
        return $this->knockoutMatchesQuery($tournament)->exists();
    }

    public function bracketSize(int $teamCount): ?int
    {
        foreach ([2, 4, 8] as $size) {
            if ($teamCount === $size) {
                return $size;
            }
        }

        return null;
    }

    protected function groupLetter(LocalTournamentGroup $group, int $index): string
    {
        if (preg_match('/Group\s+([A-Z])/i', (string) $group->name, $m)) {
            return strtoupper($m[1]);
        }

        return chr(65 + $index);
    }

    protected function pivotTeamId($team): int
    {
        return (int) ($team->pivot?->team_id ?? $team->id);
    }

    protected function pivotGroupId($team): ?int
    {
        return $team->pivot?->group_id ? (int) $team->pivot->group_id : null;
    }

    protected function formatQualifier($team, int $position, ?int $groupId, ?string $letter): array
    {
        return [
            'team_id' => $this->pivotTeamId($team),
            'team_name' => $team->name,
            'group_id' => $groupId,
            'group_letter' => $letter,
            'position' => $position,
            'seed_label' => $letter ? $letter . $position : '#' . $position,
        ];
    }

    protected function advanceWindow($team): array
    {
        return [
            'captain_user_id' => $team->pivot?->captain_user_id,
            'vice_captain_user_id' => $team->pivot?->vice_captain_user_id,
        ];
    }

    /**
     * Seeded qualifiers from the current standings, in seed order
     * (group winners first, then runners-up, then next positions).
     */
    public function qualifiedTeams(LocalTournament $tournament): array
    {
        $teams = $tournament->teams()->get();
        $groups = $tournament->groups()->orderBy('id')->get();

        if ($groups->isEmpty()) {
            $perGroup = (int) ($tournament->qualifiers_per_group ?: $teams->count());
            $sorted = $this->nrr->sortedTeams($tournament, $teams);
            $list = [];
            $position = 1;
            foreach ($sorted as $team) {
                if (count($list) >= $perGroup) {
                    break;
                }
                $list[] = $this->formatQualifier($team, $position, null, null);
                $position++;
            }

            return $list;
        }

        $perGroup = (int) ($tournament->qualifiers_per_group ?: 0);
        if ($perGroup < 1) {
            $perGroup = 1;
        }

        $byGroup = $teams->groupBy(fn ($t) => $this->pivotGroupId($t));
        $seeds = [];
        for ($position = 1; $position <= $perGroup; $position++) {
            foreach ($groups as $index => $group) {
                $groupTeams = $byGroup->get($group->id, collect());
                if ($groupTeams->isEmpty()) {
                    continue;
                }
                $sorted = $this->nrr->sortedTeams($tournament, $groupTeams);
                $team = $sorted->values()->get($position - 1);
                if (! $team) {
                    continue;
                }
                $seeds[] = $this->formatQualifier($team, $position, $group->id, $this->groupLetter($group, $index));
            }
        }

        return $seeds;
    }

    /**
     * Standard single-elimination seed order: [1,8,4,5,2,7,3,6] for 8.
     */
    protected function seedOrder(int $size): array
    {
        $order = [1, 2];
        while (count($order) < $size) {
            $current = count($order);
            $next = [];
            foreach ($order as $seed) {
                $next[] = $seed;
                $next[] = $current * 2 + 1 - $seed;
            }
            $order = $next;
        }

        return $order;
    }

    /**
     * First-round pairs from the seeded list: [['a' => seed, 'b' => seed], ...]
     */
    public function defaultFirstRoundPairs(int $size): array
    {
        $order = $this->seedOrder($size);
        $pairs = [];
        for ($i = 0; $i < $size; $i += 2) {
            $pairs[] = ['a' => $order[$i], 'b' => $order[$i + 1]];
        }

        return $pairs;
    }

    protected function stageFor(int $roundsFromFinal): string
    {
        return self::STAGE_BY_ROUND[$roundsFromFinal] ?? 'knockout';
    }

    protected function roundName(int $roundsFromFinal): string
    {
        return self::ROUND_NAME[$roundsFromFinal] ?? ('Round of ' . (int) pow(2, $roundsFromFinal));
    }

    protected function roundLabel(int $roundsFromFinal, int $indexInRound): string
    {
        return match ($roundsFromFinal) {
            1 => 'Final',
            2 => 'SF' . $indexInRound,
            3 => 'QF' . $indexInRound,
            default => 'R' . $roundsFromFinal . '-' . $indexInRound,
        };
    }

    /**
     * Build rounds (first round to final) with team slots.
     * $manualPairs: optional [['a' => teamId, 'b' => teamId], ...] for the first round only.
     */
    public function preview(LocalTournament $tournament, ?array $manualPairs = null): array
    {
        $qualified = $this->qualifiedTeams($tournament);
        $count = count($qualified);
        $size = $this->bracketSize($count);

        if (! $size) {
            throw ValidationException::withMessages([
                'knockout' => 'Knockout bracket needs 2, 4 or 8 qualified teams. Current qualifiers: ' . $count . '.',
            ]);
        }

        $bySeed = [];
        foreach ($qualified as $i => $row) {
            $bySeed[$i + 1] = $row;
        }

        $roundsCount = (int) log($size, 2);
        $firstRoundFromFinal = $roundsCount;

        if ($manualPairs !== null) {
            if (count($manualPairs) !== $size / 2) {
                throw ValidationException::withMessages([
                    'knockout' => 'Select a team for every slot in the first round (' . ($size / 2) . ' matches).',
                ]);
            }
            foreach ($manualPairs as $pair) {
                foreach (['a', 'b'] as $side) {
                    $teamId = (int) ($pair[$side] ?? 0);
                    if (! $teamId || ! isset($bySeed[$teamId])) {
                        throw ValidationException::withMessages([
                            'knockout' => 'Every slot must use a qualified team.',
                        ]);
                    }
                }
            }
        }

        $rounds = [];
        // First round
        $firstMatches = [];
        if ($manualPairs !== null) {
            foreach (array_values($manualPairs) as $i => $pair) {
                $firstMatches[] = [
                    'a' => $bySeed[(int) $pair['a']],
                    'b' => $bySeed[(int) $pair['b']],
                    'source_a' => null,
                    'source_b' => null,
                ];
            }
        } else {
            foreach ($this->defaultFirstRoundPairs($size) as $pair) {
                $firstMatches[] = [
                    'a' => $bySeed[$pair['a']],
                    'b' => $bySeed[$pair['b']],
                    'source_a' => null,
                    'source_b' => null,
                ];
            }
        }
        $rounds[$firstRoundFromFinal] = $firstMatches;

        // Later rounds: winners of consecutive pairs of previous round.
        for ($fromFinal = $firstRoundFromFinal - 1; $fromFinal >= 1; $fromFinal--) {
            $prev = $rounds[$fromFinal + 1];
            $prevLabelPrefix = match (true) {
                $fromFinal + 1 === 1 => 'Final',
                $fromFinal + 1 === 2 => 'SF',
                $fromFinal + 1 === 3 => 'QF',
                default => 'R' . ($fromFinal + 1) . '-',
            };
            $matches = [];
            for ($i = 0; $i < count($prev); $i += 2) {
                $left = $this->roundLabel($fromFinal + 1, $i + 1);
                $right = $this->roundLabel($fromFinal + 1, $i + 2);
                $matches[] = [
                    'a' => null,
                    'b' => null,
                    'source_a' => 'Winner ' . $left,
                    'source_b' => 'Winner ' . $right,
                ];
            }
            $rounds[$fromFinal] = $matches;
        }

        // Order: first round first, final last.
        krsort($rounds);

        $out = [];
        foreach ($rounds as $fromFinal => $matches) {
            $labelled = [];
            foreach ($matches as $i => $m) {
                $labelled[] = $m + [
                    'label' => $this->roundLabel($fromFinal, $i + 1),
                    'stage_type' => $this->stageFor($fromFinal),
                ];
            }
            $out[] = [
                'rounds_from_final' => $fromFinal,
                'stage_type' => $this->stageFor($fromFinal),
                'title' => $this->roundName($fromFinal),
                'matches' => $labelled,
            ];
        }

        return $out;
    }

    /**
     * Validate manual pairs: every qualified team exactly once, no duplicates.
     */
    public function validateManualPairs(LocalTournament $tournament, array $pairs): void
    {
        $qualified = collect($this->qualifiedTeams($tournament))->keyBy('team_id');
        $seen = [];
        foreach ($pairs as $pair) {
            foreach (['a', 'b'] as $side) {
                $id = (int) ($pair[$side] ?? 0);
                if (! $qualified->has($id)) {
                    continue;
                }
                if (isset($seen[$id])) {
                    $name = $qualified->get($id)['team_name'];
                    throw ValidationException::withMessages([
                        'knockout' => "Team \"{$name}\" is selected more than once. Each team can appear only once in the bracket.",
                    ]);
                }
                $seen[$id] = true;
            }
        }

        $missing = $qualified->keys()->filter(fn ($id) => ! isset($seen[(int) $id]));
        if ($missing->isNotEmpty()) {
            $name = $qualified->get($missing->first())['team_name'];
            throw ValidationException::withMessages([
                'knockout' => "Team \"{$name}\" is not placed in the bracket. Select every qualified team.",
            ]);
        }
    }

    protected function assertCanManage(LocalTournament $tournament, User $actor): void
    {
        if ((int) $tournament->organizer_id !== (int) $actor->id) {
            abort(403, 'Only the tournament organiser can manage the knockout bracket.');
        }
    }

    /**
     * Slots for rounds: perDay matches per day, gapHours between starts,
     * later rounds always after the previous round's last match.
     */
    protected function buildSchedule(Carbon $start, array $roundMatchCounts, int $perDay, int $gapHours): array
    {
        $gapHours = max(2, min(5, $gapHours));
        $perDay = max(1, min(6, $perDay));
        $timesPerRound = [];
        $day = 0;
        $slotInDay = 0;

        foreach ($roundMatchCounts as $count) {
            $round = [];
            for ($i = 0; $i < $count; $i++) {
                if ($slotInDay >= $perDay) {
                    $day++;
                    $slotInDay = 0;
                }
                $round[] = $start->copy()->addDays($day)->addHours($slotInDay * $gapHours);
                $slotInDay++;
            }
            $timesPerRound[] = $round;
        }

        return $timesPerRound;
    }

    public function createBracket(LocalTournament $tournament, User $actor, array $input): int
    {
        $this->assertCanManage($tournament, $actor);

        if ($this->hasBracket($tournament)) {
            throw ValidationException::withMessages([
                'knockout' => 'Knockout bracket already exists. Delete the existing bracket before generating it again.',
            ]);
        }

        $activeLeague = LocalMatch::where('tournament_id', $tournament->id)
            ->whereIn('stage_type', ['league', 'group'])
            ->whereIn('status', [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK])
            ->exists();
        if ($activeLeague) {
            throw ValidationException::withMessages([
                'knockout' => 'A league or group match is still live. Finish running matches before generating the knockout bracket.',
            ]);
        }

        $pendingLeague = LocalMatch::where('tournament_id', $tournament->id)
            ->whereIn('stage_type', ['league', 'group'])
            ->whereNotIn('status', $this->finishedStatuses())
            ->exists();
        if ($pendingLeague && empty($input['confirmed_pending'])) {
            throw ValidationException::withMessages([
                'knockout_confirm' => 'Some league or group matches are not complete yet. Confirm to generate the bracket from the current standings.',
            ]);
        }

        $startAt = $input['start_at'] ?? null;
        if (! $startAt) {
            throw ValidationException::withMessages(['knockout' => 'Select a start date and time for the knockout matches.']);
        }
        $start = Carbon::parse($startAt, 'Asia/Kolkata');

        $qualified = $this->qualifiedTeams($tournament);
        $size = $this->bracketSize(count($qualified));
        if (! $size) {
            throw ValidationException::withMessages([
                'knockout' => 'Knockout bracket needs 2, 4 or 8 qualified teams. Current qualifiers: ' . count($qualified) . '. Check the qualifiers per group setting.',
            ]);
        }

        $manualPairs = $this->normaliseManualPairs($input['pairs'] ?? null);
        if ($manualPairs !== null) {
            $this->validateManualPairs($tournament, $manualPairs);
        }

        $rounds = $this->preview($tournament, $manualPairs);
        $perDay = (int) ($input['matches_per_day'] ?? 2);
        $gapHours = (int) ($input['gap_hours'] ?? 3);

        $roundCounts = array_map(fn ($r) => count($r['matches']), $rounds);
        $times = $this->buildSchedule($start, $roundCounts, $perDay, $gapHours);

        $teams = $tournament->teams()->get()->keyBy(fn ($t) => $this->pivotTeamId($t));

        DB::transaction(function () use ($tournament, $actor, $rounds, $times, $teams, $start) {
            $nextNumber = (int) LocalMatch::where('tournament_id', $tournament->id)->max('match_number');
            $created = []; // [roundIndex][matchIndex] => LocalMatch

            foreach ($rounds as $rIdx => $round) {
                foreach ($round['matches'] as $mIdx => $m) {
                    $nextNumber++;
                    $teamAId = $m['a']['team_id'] ?? null;
                    $teamBId = $m['b']['team_id'] ?? null;
                    $teamA = $teamAId ? $teams->get($teamAId) : null;
                    $teamB = $teamBId ? $teams->get($teamBId) : null;

                    $nameA = $teamA?->name ?? ($m['source_a'] ?? 'TBD');
                    $nameB = $teamB?->name ?? ($m['source_b'] ?? 'TBD');
                    $slug = Str::slug($nameA . ' vs ' . $nameB) ?: 'local-match';
                    $scheduledAt = $times[$rIdx][$mIdx];

                    $created[$rIdx][$mIdx] = LocalMatch::create([
                        'source_type' => LocalMatch::SOURCE_TOURNAMENT,
                        'organizer_id' => $tournament->organizer_id,
                        'creator_id' => $actor->id,
                        'tournament_id' => $tournament->id,
                        'group_id' => null,
                        'stage_type' => $round['stage_type'],
                        'round_number' => $round['rounds_from_final'],
                        'match_number' => $nextNumber,
                        'bracket_label' => $m['label'],
                        'slug' => $slug,
                        'team_a_id' => $teamAId,
                        'team_b_id' => $teamBId,
                        'team_a_source_label' => $teamAId ? null : $m['source_a'],
                        'team_b_source_label' => $teamBId ? null : $m['source_b'],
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
                }
            }

            // Link winners forward: QF1+QF2 -> SF1, QF3+QF4 -> SF2, SF1+SF2 -> Final.
            $roundKeys = array_keys($created);
            for ($i = 0; $i < count($roundKeys) - 1; $i++) {
                $from = $created[$roundKeys[$i]];
                $to = $created[$roundKeys[$i + 1]];
                foreach (array_values($from) as $idx => $match) {
                    $target = array_values($to)[intdiv($idx, 2)] ?? null;
                    if (! $target) {
                        continue;
                    }
                    $match->update([
                        'next_match_id' => $target->id,
                        'next_match_slot' => $idx % 2 === 0 ? 'A' : 'B',
                    ]);
                }
            }
        });

        return (int) $this->knockoutMatchesQuery($tournament)->count();
    }

    protected function normaliseManualPairs($pairs): ?array
    {
        if (! is_array($pairs) || empty($pairs)) {
            return null;
        }

        $out = [];
        foreach ($pairs as $pair) {
            $a = (int) ($pair['a'] ?? 0);
            $b = (int) ($pair['b'] ?? 0);
            if ($a === 0 && $b === 0) {
                return null;
            }
            $out[] = ['a' => $a, 'b' => $b];
        }

        return $out;
    }

    protected function finishedStatuses(): array
    {
        return array_values(array_unique(array_merge([
            LocalMatch::STATUS_COMPLETED,
            LocalMatch::STATUS_PENDING_CONFIRMATION,
        ], $this->tieStatuses())));
    }

    protected function tieStatuses(): array
    {
        $statuses = [];
        foreach (['STATUS_TIE', 'STATUS_TIED', 'STATUS_SUPER_OVER', 'STATUS_ABANDONED', 'STATUS_NO_RESULT', 'STATUS_CANCELLED', 'STATUS_WALKOVER'] as $const) {
            if (! defined(LocalMatch::class . '::' . $const)) {
                continue;
            }
            if (defined(LocalMatch::class . '::' . $const)) {
                $statuses[] = constant(LocalMatch::class . '::' . $const);
            }
        }

        return $statuses;
    }

    public function deleteBracket(LocalTournament $tournament, User $actor): int
    {
        $this->assertCanManage($tournament, $actor);

        $matches = $this->knockoutMatchesQuery($tournament)->get();
        if ($matches->isEmpty()) {
            throw ValidationException::withMessages(['knockout' => 'No knockout bracket exists to delete.']);
        }

        $blocked = $matches->contains(function (LocalMatch $m) {
            if (in_array($m->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK, LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_PENDING_CONFIRMATION], true)) {
                return true;
            }
            return $m->actual_start_at !== null;
        });

        if ($blocked) {
            throw ValidationException::withMessages([
                'knockout' => 'A knockout match has already started or been completed. The bracket cannot be deleted now.',
            ]);
        }

        $count = $matches->count();
        DB::transaction(function () use ($matches) {
            LocalMatch::whereIn('id', $matches->pluck('id'))->update(['next_match_id' => null]);
            LocalMatch::whereIn('id', $matches->pluck('id'))->delete();
        });

        return $count;
    }

    /**
     * Called after a knockout match is completed (or its result is edited).
     * Advances the winner into the next match slot; stops at a started next match.
     */
    public function syncFromMatch(LocalMatch $match): array
    {
        $match->refresh();

        if (! $match->tournament_id || ! self::isKnockout($match->stage_type)) {
            return ['advanced' => false];
        }

        if (! in_array($match->status, [LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_PENDING_CONFIRMATION], true) && ! $match->winner_team_id) {
            return ['advanced' => false];
        }

        $winnerId = $match->winner_team_id ? (int) $match->winner_team_id : null;
        if (! $winnerId) {
            return ['advanced' => false, 'reason' => 'No winner decided (tie or no result).'];
        }

        $isFinal = ! $match->next_match_id;
        if ($isFinal && $match->stage_type === 'final') {
            return ['advanced' => false, 'champion_team_id' => $winnerId];
        }

        $next = LocalMatch::find($match->next_match_id);
        if (! $next) {
            return ['advanced' => false];
        }

        $slot = $match->next_match_slot === 'B' ? 'b' : 'a';
        $teamField = $slot === 'a' ? 'team_a_id' : 'team_b_id';
        $captainField = $slot === 'a' ? 'team_a_captain_id' : 'team_b_captain_id';
        $viceField = $slot === 'a' ? 'team_a_vice_captain_id' : 'team_b_vice_captain_id';
        $sourceField = $slot === 'a' ? 'team_a_source_label' : 'team_b_source_label';

        if ((int) $next->{$teamField} === $winnerId) {
            return ['advanced' => false, 'already_placed' => true, 'next_match_id' => $next->id];
        }

        $nextStarted = in_array($next->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK, LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_PENDING_CONFIRMATION], true)
            || $next->actual_start_at !== null
            || $next->winner_team_id !== null;

        if ($nextStarted) {
            return [
                'advanced' => false,
                'blocked' => true,
                'next_match_id' => $next->id,
                'reason' => 'Next match has already started or finished; the winner slot was not changed.',
            ];
        }

        $pivot = $match->tournament()->first()?->teams()->where('local_teams.id', $winnerId)->first()?->pivot;

        $next->update([
            $teamField => $winnerId,
            $captainField => $pivot?->captain_user_id,
            $viceField => $pivot?->vice_captain_user_id,
            $sourceField => null,
        ]);

        return ['advanced' => true, 'next_match_id' => $next->id, 'slot' => strtoupper($slot), 'team_id' => $winnerId];
    }

    /**
     * Remove a team from the tournament is blocked when it is still alive in the bracket.
     */
    public function assertTeamRemovable(LocalTournament $tournament, int $teamId): void
    {
        $alive = $this->knockoutMatchesQuery($tournament)
            ->where(function ($q) use ($teamId) {
                $q->where('team_a_id', $teamId)->orWhere('team_b_id', $teamId);
            })
            ->whereNotIn('status', $this->finishedStatuses())
            ->exists();

        if ($alive) {
            throw ValidationException::withMessages([
                'knockout' => 'This team is still in the knockout bracket. Delete the bracket before removing the team.',
            ]);
        }
    }

    /**
     * Public bracket view model, grouped by round (final first).
     */
    public function bracketForDisplay(LocalTournament $tournament): array
    {
        $matches = $this->knockoutMatchesQuery($tournament)
            ->with(['teamA', 'teamB'])
            ->orderBy('round_number')
            ->orderBy('match_number')
            ->get();

        if ($matches->isEmpty()) {
            return [];
        }

        $rounds = [];
        foreach ($matches as $match) {
            $key = (int) ($match->round_number ?: 1);
            $rounds[$key][] = $match;
        }
        ksort($rounds);

        $champion = null;
        $out = [];
        foreach ($rounds as $fromFinal => $roundMatches) {
            $title = $this->roundName($fromFinal);
            $rows = [];
            foreach ($roundMatches as $match) {
                $status = $match->status;
                $isLive = in_array($status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK], true);
                $isDone = in_array($status, [LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_PENDING_CONFIRMATION], true);
                if ($isDone && $match->winner_team_id) {
                    $isDone = true;
                }
                $winnerId = $match->winner_team_id ? (int) $match->winner_team_id : null;
                $rows[] = [
                    'id' => $match->id,
                    'label' => $match->bracket_label ?: ('M' . $match->match_number),
                    'team_a_name' => $match->teamA?->name,
                    'team_b_name' => $match->teamB?->name,
                    'team_a_source' => $match->team_a_source_label ?: 'TBD',
                    'team_b_source' => $match->team_b_source_label ?: 'TBD',
                    'winner_side' => $winnerId && (int) $match->team_a_id === $winnerId ? 'a' : ($winnerId && (int) $match->team_b_id === $winnerId ? 'b' : null),
                    'is_live' => $isLive,
                    'is_done' => $isDone,
                    'result_text' => $match->result_text ?: null,
                    'scheduled_at' => $match->scheduled_at,
                    'url' => route('local-cricket.matches.show', $match->id),
                ];
            }
            $out[] = ['title' => $title, 'rounds_from_final' => $fromFinal, 'matches' => $rows];
        }

        if (isset($rounds[1])) {
            foreach ($rounds[1] as $finalMatch) {
                if ($finalMatch->winner_team_id) {
                    $champion = $finalMatch->teamA && (int) $finalMatch->team_a_id === (int) $finalMatch->winner_team_id
                        ? $finalMatch->teamA->name
                        : ($finalMatch->teamB && (int) $finalMatch->team_b_id === (int) $finalMatch->winner_team_id ? $finalMatch->teamB->name : null);
                }
            }
        }

        return ['rounds' => $out, 'champion' => $champion];
    }

    public function summary(LocalTournament $tournament): array
    {
        $matches = $this->knockoutMatchesQuery($tournament)->get();
        $finished = $this->finishedStatuses();

        return [
            'exists' => $matches->isNotEmpty(),
            'total' => $matches->count(),
            'completed' => $matches->filter(fn ($m) => in_array($m->status, $finished, true))->count(),
            'live' => $matches->filter(fn ($m) => in_array($m->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK], true))->count(),
            'upcoming' => $matches->filter(fn ($m) => ! in_array($m->status, $finished, true) && ! in_array($m->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK], true))->count(),
            'has_started' => $matches->contains(fn ($m) => in_array($m->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK, LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_PENDING_CONFIRMATION], true) || $m->actual_start_at !== null),
        ];
    }
}
