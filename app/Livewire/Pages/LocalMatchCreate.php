<?php

namespace App\Livewire\Pages;

use App\Enums\LocalMatchType;
use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\TeamChallenge;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalMatchCreate extends Component
{
    public string $match_type = 'limited_overs';
    public ?int $max_overs = 20;
    public ?int $pairs_count = 4;
    public ?int $overs_per_pair = 3;
    public string $ground_name = '';
    public string $ground_city = '';
    public ?int $team_a_id = null;
    public ?int $team_b_id = null;
    public ?int $team_a_captain_id = null;
    public ?int $team_a_vice_captain_id = null;
    public ?int $team_b_captain_id = null;
    public ?int $team_b_vice_captain_id = null;
    public string $scorer_1_username = '';
    public string $scorer_2_username = '';
    public ?string $scheduled_at = null;
    public ?int $challenge_id = null;

    public function mount(): void
    {
        if (auth()->user()?->isLocalBlocked()) {
            session()->flash('error', auth()->user()->localBlockedMessage());
            $this->redirect(route('local-cricket.dashboard'), navigate: true);
            return;
        }

        $challengeId = request()->query('challenge_id');
        if ($challengeId) {
            $challenge = TeamChallenge::with('challengerTeam')->findOrFail((int) $challengeId);
            abort_unless(
                (int) $challenge->created_by_user_id === (int) auth()->id()
                || (int) ($challenge->challengerTeam?->captain_user_id) === (int) auth()->id(),
                403
            );
            $this->challenge_id = $challenge->id;
            $localMatch = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
                ->where('source_id', $challenge->id)
                ->first();

            $this->team_a_id = $localMatch?->team_a_id ?? $challenge->challenger_team_id;
            $this->team_b_id = $localMatch?->team_b_id ?? $challenge->opponent_team_id;
            $this->team_a_captain_id = $localMatch?->team_a_captain_id;
            $this->team_b_captain_id = $localMatch?->team_b_captain_id;
            $this->max_overs = $localMatch?->overs ?? $challenge->overs;
            $this->ground_name = (string) ($localMatch?->ground_name ?? $challenge->ground_name ?? '');
            $this->ground_city = (string) ($localMatch?->city ?? $localMatch?->ground_city ?? $challenge->target_district ?? '');
            $this->match_type = $localMatch?->match_type ?? $challenge->match_type ?? 'limited_overs';
            if ($localMatch?->starts_at) {
                $this->scheduled_at = $localMatch->starts_at->copy()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i');
            }
            return;
        }

        abort_unless(auth()->user()?->hasAnyRole(['creator', 'organizer']), 403, 'Only creators or organizers can create matches.');
    }

    public function updatedMatchType(string $value): void
    {
        $type = LocalMatchType::tryFrom($value);
        if (!$type) {
            return;
        }

        if ($type === LocalMatchType::BOX_CRICKET) {
            $this->max_overs = 6;
        } elseif ($type === LocalMatchType::LIMITED_OVERS) {
            $this->max_overs = 20;
        } elseif ($type === LocalMatchType::TEST_MATCH || $type === LocalMatchType::THE_HUNDRED) {
            $this->max_overs = null;
        } elseif ($type === LocalMatchType::PAIR_CRICKET) {
            $this->pairs_count = 4;
            $this->overs_per_pair = 3;
            $this->max_overs = 12;
        }
    }

    public function updatedTeamAId($value): void
    {
        $team = $value ? LocalTeam::find($value) : null;
        $this->team_a_captain_id = $team?->captain_user_id;
        $this->team_a_vice_captain_id = $team?->vice_captain_user_id;
    }

    public function updatedTeamBId($value): void
    {
        $team = $value ? LocalTeam::find($value) : null;
        $this->team_b_captain_id = $team?->captain_user_id;
        $this->team_b_vice_captain_id = $team?->vice_captain_user_id;
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['creator', 'organizer']), 403);

        $rules = [
            'match_type' => ['required', Rule::in(array_column(LocalMatchType::cases(), 'value'))],
            'ground_name' => ['nullable', 'string', 'max:150'],
            'ground_city' => ['nullable', 'string', 'max:100'],
            'team_a_id' => ['required', 'integer', 'exists:local_teams,id'],
            'team_b_id' => ['required', 'integer', 'exists:local_teams,id', 'different:team_a_id'],
            'scorer_1_username' => ['required', 'string'],
            'scorer_2_username' => ['nullable', 'string', 'different:scorer_1_username'],
            'scheduled_at' => ['nullable', 'date'],
        ];

        $type = LocalMatchType::from($this->match_type);
        if ($type === LocalMatchType::BOX_CRICKET) {
            $rules['max_overs'] = ['required', 'integer', 'min:4', 'max:8'];
        } elseif ($type === LocalMatchType::LIMITED_OVERS) {
            $rules['max_overs'] = ['required', 'integer', 'min:5', 'max:50'];
        } elseif ($type === LocalMatchType::PAIR_CRICKET) {
            $rules['pairs_count'] = ['required', 'integer', 'min:2', 'max:6'];
            $rules['overs_per_pair'] = ['required', 'integer', 'min:2', 'max:5'];
        }

        $this->validate($rules);

        // Validate captains/vice-captains are members of their respective teams
        foreach ([
            ['team_a_captain_id', $this->team_a_id, 'Team A Captain'],
            ['team_a_vice_captain_id', $this->team_a_id, 'Team A Vice Captain'],
            ['team_b_captain_id', $this->team_b_id, 'Team B Captain'],
            ['team_b_vice_captain_id', $this->team_b_id, 'Team B Vice Captain'],
        ] as [$field, $teamId, $label]) {
            if ($this->$field !== null && !LocalTeamMember::where('local_team_id', $teamId)->where('user_id', $this->$field)->exists()) {
                $this->addError($field, "{$label} must be a member of the selected team.");
                return;
            }
        }

        $scorer1 = User::where('captain_username', trim($this->scorer_1_username))->first();
        if (!$scorer1 || !$scorer1->hasRole('scorer')) {
            $this->addError('scorer_1_username', 'Scorer 1 must be a valid user with the scorer role.');
            return;
        }

        $scorer2 = null;
        if (trim($this->scorer_2_username) !== '') {
            $scorer2 = User::where('captain_username', trim($this->scorer_2_username))->first();
            if (!$scorer2 || !$scorer2->hasRole('scorer')) {
                $this->addError('scorer_2_username', 'Scorer 2 must be a valid user with the scorer role.');
                return;
            }
        }

        $maxOvers = match ($type) {
            LocalMatchType::TEST_MATCH, LocalMatchType::THE_HUNDRED => null,
            LocalMatchType::PAIR_CRICKET => $this->pairs_count * $this->overs_per_pair,
            default => $this->max_overs,
        };

        $match = DB::transaction(function () use ($type, $maxOvers, $scorer1, $scorer2) {
            if ($this->challenge_id) {
                $match = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
                    ->where('source_id', $this->challenge_id)
                    ->firstOrFail();

                $startsAt = $this->scheduled_at
                    ? \Carbon\Carbon::parse($this->scheduled_at, 'Asia/Kolkata')->utc()
                    : $match->starts_at;

                $match->update([
                    'ground_name' => $this->ground_name ?: $match->ground_name,
                    'ground_city' => $this->ground_city ?: $match->ground_city,
                    'city' => $this->ground_city ?: $match->city,
                    'scheduled_at' => $startsAt,
                    'starts_at' => $startsAt,
                    'status' => LocalMatch::STATUS_SCHEDULED,
                ]);
            } else {
                $match = LocalMatch::create([
                    'organizer_id' => auth()->id(),
                    'tournament_id' => null,
                    'team_a_id' => $this->team_a_id,
                    'team_b_id' => $this->team_b_id,
                    'team_a_captain_id' => $this->team_a_captain_id,
                    'team_a_vice_captain_id' => $this->team_a_vice_captain_id,
                    'team_b_captain_id' => $this->team_b_captain_id,
                    'team_b_vice_captain_id' => $this->team_b_vice_captain_id,
                    'ground_name' => $this->ground_name ?: null,
                    'ground_city' => $this->ground_city ?: null,
                    'match_type' => $this->match_type,
                    'overs' => $maxOvers,
                    'max_overs' => $maxOvers,
                    'max_balls' => $type === LocalMatchType::THE_HUNDRED ? 100 : null,
                    'pairs_count' => $type === LocalMatchType::PAIR_CRICKET ? $this->pairs_count : null,
                    'overs_per_pair' => $type === LocalMatchType::PAIR_CRICKET ? $this->overs_per_pair : null,
                    'status' => 'scheduled',
                    'scheduled_at' => $this->scheduled_at ?: null,
                ]);
            }

            LocalMatchScorer::create([
                'local_match_id' => $match->id,
                'user_id' => $scorer1->id,
                'scorer_role' => 'primary',
            ]);

            if ($scorer2) {
                LocalMatchScorer::create([
                    'local_match_id' => $match->id,
                    'user_id' => $scorer2->id,
                    'scorer_role' => 'backup',
                ]);
            }

            return $match;
        });

        $this->redirectRoute('local-cricket.matches.show', ['id' => $match->id], navigate: true);
    }

    public function render()
    {
        $teams = LocalTeam::with('members.user')->orderBy('name')->get();
        $teamAMembers = $this->team_a_id ? ($teams->firstWhere('id', $this->team_a_id)?->members ?? collect()) : collect();
        $teamBMembers = $this->team_b_id ? ($teams->firstWhere('id', $this->team_b_id)?->members ?? collect()) : collect();

        return view('livewire.pages.local-match-create', [
            'teams' => $teams,
            'teamAMembers' => $teamAMembers,
            'teamBMembers' => $teamBMembers,
            'matchTypes' => LocalMatchType::cases(),
            'limitedPresets' => LocalMatchType::limitedOversPresets(),
        ]);
    }
}
