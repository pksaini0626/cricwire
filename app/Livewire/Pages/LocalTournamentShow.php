<?php

namespace App\Livewire\Pages;

use App\Enums\LocalMatchType;
use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTeamInvite;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalTournamentShow extends Component
{
    public LocalTournament $tournament;

    // Step 5: Add team to tournament
    public ?int $selected_team_id = null;
    public array $teamCaptains = [];
    public array $teamViceCaptains = [];
    public array $teamCoaches = [];

    // Team Slot Invites (Ravi Flow)
    public string $slotName = '';
    public array $slotCreatorUsernames = [];
    public array $rejectionReasons = [];

    // Step 7: Create fixture
    public ?int $fixture_team_a_id = null;
    public ?int $fixture_team_b_id = null;
    public string $fixture_ground_name = '';
    public ?string $fixture_scheduled_at = null;
    public string $fixture_scorer_1_username = '';
    public string $fixture_scorer_2_username = '';

    public function mount(string $slug): void
    {
        $this->tournament = LocalTournament::with([
            'organizer',
            'teams.members.user',
            'matches.teamA',
            'matches.teamB',
            'award.manOfSeries',
        ])->where('slug', $slug)->firstOrFail();

        $this->syncTeamInputs();
        $this->fixture_ground_name = $this->tournament->ground_name ?? '';
    }

    public function getIsOrganizerProperty(): bool
    {
        return auth()->check() && (int) auth()->id() === (int) $this->tournament->organizer_id;
    }

    private function syncTeamInputs(): void
    {
        foreach ($this->tournament->teams as $team) {
            $this->teamCaptains[$team->id] = $team->pivot->captain_user_id;
            $this->teamViceCaptains[$team->id] = $team->pivot->vice_captain_user_id;
            $this->teamCoaches[$team->id] = $team->pivot->coach_name ?? '';
        }
    }

    public function addTeam(): void
    {
        abort_unless($this->isOrganizer, 403);

        $this->validate([
            'selected_team_id' => ['required', 'integer', 'exists:local_teams,id'],
        ]);

        if ($this->tournament->teams()->where('local_team_id', $this->selected_team_id)->exists()) {
            $this->addError('selected_team_id', 'This team is already added to the tournament.');
            return;
        }

        $team = LocalTeam::findOrFail($this->selected_team_id);

        $this->tournament->teams()->attach($team->id, [
            'captain_user_id' => $team->captain_user_id,
            'vice_captain_user_id' => $team->vice_captain_user_id,
        ]);

        $this->selected_team_id = null;
        $this->refreshTournament();
    }

    public function updateTeamRoles(int $teamId): void
    {
        abort_unless($this->isOrganizer, 403);

        $captainId = $this->teamCaptains[$teamId] ?: null;
        $viceCaptainId = $this->teamViceCaptains[$teamId] ?: null;
        $coachName = trim((string) ($this->teamCoaches[$teamId] ?? '')) ?: null;

        if ($captainId !== null) {
            $isMember = LocalTeamMember::where('local_team_id', $teamId)->where('user_id', $captainId)->exists();
            if (!$isMember) {
                $this->addError("team_role_{$teamId}", 'Captain must be a member of this team.');
                return;
            }
        }

        if ($viceCaptainId !== null) {
            $isMember = LocalTeamMember::where('local_team_id', $teamId)->where('user_id', $viceCaptainId)->exists();
            if (!$isMember) {
                $this->addError("team_role_{$teamId}", 'Vice Captain must be a member of this team.');
                return;
            }
        }

        $this->tournament->teams()->updateExistingPivot($teamId, [
            'captain_user_id' => $captainId,
            'vice_captain_user_id' => $viceCaptainId,
            'coach_name' => $coachName,
        ]);

        $this->refreshTournament();
    }

    public function removeTeam(int $teamId): void
    {
        abort_unless($this->isOrganizer, 403);
        $this->tournament->teams()->detach($teamId);
        $this->refreshTournament();
    }

    public function createFixture(): void
    {
        abort_unless($this->isOrganizer, 403);

        $this->validate([
            'fixture_team_a_id' => ['required', 'integer', 'exists:local_teams,id'],
            'fixture_team_b_id' => ['required', 'integer', 'exists:local_teams,id', 'different:fixture_team_a_id'],
            'fixture_ground_name' => ['nullable', 'string', 'max:150'],
            'fixture_scheduled_at' => ['nullable', 'date'],
            'fixture_scorer_1_username' => ['required', 'string'],
            'fixture_scorer_2_username' => ['nullable', 'string', 'different:fixture_scorer_1_username'],
        ]);

        $scorer1 = User::where('captain_username', trim($this->fixture_scorer_1_username))->first();
        if (!$scorer1 || !$scorer1->hasRole('scorer')) {
            $this->addError('fixture_scorer_1_username', 'Scorer 1 must be a valid user with the scorer role.');
            return;
        }

        $scorer2 = null;
        if (trim($this->fixture_scorer_2_username) !== '') {
            $scorer2 = User::where('captain_username', trim($this->fixture_scorer_2_username))->first();
            if (!$scorer2 || !$scorer2->hasRole('scorer')) {
                $this->addError('fixture_scorer_2_username', 'Scorer 2 must be a valid user with the scorer role.');
                return;
            }
        }

        $teamAPivot = $this->tournament->teams->firstWhere('id', $this->fixture_team_a_id)?->pivot;
        $teamBPivot = $this->tournament->teams->firstWhere('id', $this->fixture_team_b_id)?->pivot;

        DB::transaction(function () use ($scorer1, $scorer2, $teamAPivot, $teamBPivot) {
            $match = LocalMatch::create([
                'organizer_id' => $this->tournament->organizer_id,
                'tournament_id' => $this->tournament->id,
                'team_a_id' => $this->fixture_team_a_id,
                'team_b_id' => $this->fixture_team_b_id,
                'team_a_captain_id' => $teamAPivot?->captain_user_id,
                'team_a_vice_captain_id' => $teamAPivot?->vice_captain_user_id,
                'team_b_captain_id' => $teamBPivot?->captain_user_id,
                'team_b_vice_captain_id' => $teamBPivot?->vice_captain_user_id,
                'ground_name' => $this->fixture_ground_name ?: $this->tournament->ground_name,
                'ground_city' => $this->tournament->ground_city,
                'match_type' => $this->tournament->match_type,
                'overs' => $this->tournament->max_overs,
                'max_overs' => $this->tournament->max_overs,
                'max_balls' => $this->tournament->max_balls,
                'pairs_count' => $this->tournament->pairs_count,
                'overs_per_pair' => $this->tournament->overs_per_pair,
                'status' => 'upcoming',
                'scheduled_at' => $this->fixture_scheduled_at ?: null,
            ]);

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
        });

        $this->reset(['fixture_team_a_id', 'fixture_team_b_id', 'fixture_scheduled_at', 'fixture_scorer_1_username', 'fixture_scorer_2_username']);
        $this->refreshTournament();
    }

    private function refreshTournament(): void
    {
        $this->tournament->refresh();
        $this->tournament->load(['organizer', 'teams.members.user', 'matches.teamA', 'matches.teamB', 'award.manOfSeries']);
        $this->syncTeamInputs();
    }

    public function createTeamSlot(): void
    {
        if (!$this->isOrganizer) {
            return;
        }

        $this->validate([
            'slotName' => ['required', 'string', 'min:2', 'max:150'],
        ]);

        LocalTeamInvite::create([
            'local_tournament_id' => $this->tournament->id,
            'team_slot_name' => trim($this->slotName),
            'invite_token' => Str::random(40),
            'status' => 'pending',
            'created_by' => auth()->id(),
            'expires_at' => now()->addDays(30),
        ]);

        $this->slotName = '';
        $this->refreshTournament();
    }

    public function sendSlotInvite(int $inviteId): void
    {
        if (!$this->isOrganizer) {
            return;
        }

        $username = trim((string) ($this->slotCreatorUsernames[$inviteId] ?? ''));
        if ($username === '') {
            return;
        }

        $creator = User::where('captain_username', $username)->first();
        if (!$creator) {
            $this->addError('slotCreator_' . $inviteId, 'Creator not found with captain_username: ' . $username);
            return;
        }

        LocalTeamInvite::where('id', $inviteId)
            ->where('local_tournament_id', $this->tournament->id)
            ->update(['invited_creator_id' => $creator->id]);

        $this->slotCreatorUsernames[$inviteId] = '';
        $this->refreshTournament();
    }

    public function approveSubmittedTeam(int $inviteId): void
    {
        if (!$this->isOrganizer) {
            return;
        }

        $invite = LocalTeamInvite::where('id', $inviteId)
            ->where('local_tournament_id', $this->tournament->id)
            ->firstOrFail();

        DB::transaction(function () use ($invite) {
            $invite->update(['status' => 'approved', 'rejection_reason' => null]);

            $team = LocalTeam::where('name', $invite->team_slot_name)
                ->where('created_by', $invite->invited_creator_id)
                ->first();

            if ($team) {
                DB::table('local_tournament_teams')
                    ->where('local_tournament_id', $this->tournament->id)
                    ->where('local_team_id', $team->id)
                    ->update(['status' => 'approved', 'rejection_reason' => null, 'updated_at' => now()]);
            }
        });

        $this->refreshTournament();
    }

    public function rejectSubmittedTeam(int $inviteId): void
    {
        if (!$this->isOrganizer) {
            return;
        }

        $invite = LocalTeamInvite::where('id', $inviteId)
            ->where('local_tournament_id', $this->tournament->id)
            ->firstOrFail();

        $reason = trim((string) ($this->rejectionReasons[$inviteId] ?? 'Please review squad and resubmit.'));

        DB::transaction(function () use ($invite, $reason) {
            $invite->update(['status' => 'rejected', 'rejection_reason' => $reason]);

            $team = LocalTeam::where('name', $invite->team_slot_name)
                ->where('created_by', $invite->invited_creator_id)
                ->first();

            if ($team) {
                DB::table('local_tournament_teams')
                    ->where('local_tournament_id', $this->tournament->id)
                    ->where('local_team_id', $team->id)
                    ->update(['status' => 'rejected', 'rejection_reason' => $reason, 'updated_at' => now()]);
            }
        });

        $this->rejectionReasons[$inviteId] = '';
        $this->refreshTournament();
    }

    public function getOrderedSquad(LocalTeam $team): array
    {
        $roleOrder = [
            'batsman' => 1,
            'batter' => 1,
            'wicketkeeper' => 2,
            'wicket_keeper' => 2,
            'wk' => 2,
            'all_rounder' => 3,
            'allrounder' => 3,
            'all-rounder' => 3,
            'bowler' => 4,
            'coach' => 5,
        ];

        $captainId = $team->pivot?->captain_user_id ?? $team->captain_user_id;
        $viceCaptainId = $team->pivot?->vice_captain_user_id ?? $team->vice_captain_user_id;
        $coachName = $team->pivot?->coach_name ?? $team->coach_name;

        $members = $team->members->map(function ($member) use ($roleOrder, $captainId, $viceCaptainId) {
            $roleKey = strtolower(trim((string) ($member->role ?? $member->playing_role ?? 'batsman')));
            $isWk = in_array($roleKey, ['wicketkeeper', 'wicket_keeper', 'wk'], true);
            $userId = $member->user_id;

            $tags = [];
            if ($userId && (int) $userId === (int) $captainId) {
                $tags[] = '(C)';
            }
            if ($userId && (int) $userId === (int) $viceCaptainId) {
                $tags[] = '(vc)';
            }
            if ($isWk) {
                $tags[] = '(wk)';
            }

            return [
                'name' => $member->user?->name ?? $member->player_name ?? 'Player',
                'role' => match ($roleOrder[$roleKey] ?? 1) {
                    1 => 'Batsman',
                    2 => 'Wicketkeeper',
                    3 => 'All-rounder',
                    4 => 'Bowler',
                    5 => 'Coach',
                    default => ucfirst($roleKey),
                },
                'order' => $roleOrder[$roleKey] ?? 1,
                'tags' => implode(' ', $tags),
            ];
        })->sortBy('order')->values()->all();

        if ($coachName) {
            $members[] = [
                'name' => $coachName,
                'role' => 'Coach',
                'order' => 5,
                'tags' => '',
            ];
        }

        return $members;
    }

    public function render()
    {
        $availableTeams = $this->isOrganizer
            ? LocalTeam::whereNotIn('id', $this->tournament->teams->pluck('id'))->orderBy('name')->get()
            : collect();

        $standings = $this->tournament->teams
            ->sortByDesc(fn ($t) => sprintf('%05d_%010.3f_%05d', $t->pivot->points ?? 0, ((float) ($t->pivot->net_run_rate ?? 0)) + 1000, $t->pivot->wins ?? 0))
            ->values();

        $matchTypeEnum = LocalMatchType::tryFrom($this->tournament->match_type);

        return view('livewire.pages.local-tournament-show', [
            'availableTeams' => $availableTeams,
            'standings' => $standings,
            'teamInvites' => $this->tournament->teamInvites()->with('invitedCreator')->latest()->get(),
            'matchTypeLabel' => $matchTypeEnum?->label() ?? ucfirst($this->tournament->match_type),
            'categories' => LocalTournament::CATEGORIES,
            'ballTypes' => LocalTournament::BALL_TYPES,
            'pitchTypes' => LocalTournament::PITCH_TYPES,
        ]);
    }
}
