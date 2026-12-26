<?php

namespace App\Livewire\Pages;

use App\Enums\LocalMatchType;
use App\Mail\TournamentJoinRequestMail;
use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTeamInvite;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\LocalTournamentJoinRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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

    // Tournament Entry & Squad Selection
    public bool $show_enter_team_panel = false;
    public ?int $entry_team_id = null;
    public array $selected_player_ids = [];
    public string $player_search = '';
    public string $captain_contact_number = '';
    public ?int $editing_join_request_id = null;
    public ?string $squad_selection_error = null;
    public ?string $entry_success_message = null;
    public array $joinRequestRejectionReasons = [];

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

        if (auth()->check()) {
            $this->captain_contact_number = (string) (auth()->user()->phone ?? auth()->user()->whatsapp_number ?? '');

            $editEntryId = request()->query('edit_entry');
            $enterTeamId = request()->query('enter_team');

            if ($editEntryId) {
                $this->startEditJoinRequest((int) $editEntryId);
            } elseif ($enterTeamId) {
                $this->show_enter_team_panel = true;
                $this->selectEntryTeam((int) $enterTeamId);
            }
        }
    }

    public function getPlayersPerSideProperty(): int
    {
        return max(1, (int) ($this->tournament->players_per_side ?? 11));
    }

    public function openEnterTeamPanel(): void
    {
        if ($this->tournament->isEntryClosed()) {
            $this->squad_selection_error = 'Tournament entries are closed. The entry deadline has passed.';
            return;
        }
        $this->show_enter_team_panel = true;
        $this->editing_join_request_id = null;
        $this->entry_success_message = null;
        $this->squad_selection_error = null;
    }

    public function updatedEntryTeamId($value): void
    {
        $this->selectEntryTeam($value ? (int) $value : null);
    }

    public function selectEntryTeam(?int $teamId): void
    {
        $this->entry_team_id = $teamId;
        $this->player_search = '';
        $this->squad_selection_error = null;
        $this->entry_success_message = null;

        if (!$teamId) {
            $this->selected_player_ids = [];
            return;
        }

        $team = LocalTeam::with('members')->find($teamId);
        if (!$team) {
            $this->selected_player_ids = [];
            return;
        }

        $memberIds = $team->members->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        if (count($memberIds) === $this->playersPerSide) {
            $this->selected_player_ids = $memberIds;
        } else {
            $this->selected_player_ids = [];
        }
    }

    public function togglePlayerSelection(int $memberId): void
    {
        $this->squad_selection_error = null;
        $current = array_map('intval', $this->selected_player_ids);

        if (in_array($memberId, $current, true)) {
            $this->selected_player_ids = array_values(array_diff($current, [$memberId]));
            return;
        }

        if (count($current) >= $this->playersPerSide) {
            $this->squad_selection_error = "Only {$this->playersPerSide} players allowed for this tournament";
            return;
        }

        $current[] = $memberId;
        $this->selected_player_ids = $current;
    }

    public function clearSelectedPlayers(): void
    {
        $this->selected_player_ids = [];
        $this->squad_selection_error = null;
    }

    public function startEditJoinRequest(int $requestId): void
    {
        if (!auth()->check()) {
            return;
        }

        $joinRequest = LocalTournamentJoinRequest::where('id', $requestId)
            ->where('local_tournament_id', $this->tournament->id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$joinRequest) {
            return;
        }

        if (!$joinRequest->isPending()) {
            $this->squad_selection_error = 'Selection is locked after organiser acceptance. Contact the organiser manually to make changes.';
            return;
        }

        $this->show_enter_team_panel = true;
        $this->editing_join_request_id = $joinRequest->id;
        $this->entry_team_id = $joinRequest->local_team_id;
        $this->selected_player_ids = array_map('intval', $joinRequest->selected_player_ids ?? []);
        $this->captain_contact_number = (string) $joinRequest->captain_contact_number;
        $this->squad_selection_error = null;
        $this->entry_success_message = null;
    }

    public function submitJoinRequest(): void
    {
        abort_unless(auth()->check(), 403);
        abort_if(auth()->user()->isLocalBlocked(), 403, auth()->user()->localBlockedMessage());

        if (!$this->editing_join_request_id && $this->tournament->isEntryClosed()) {
            $this->squad_selection_error = 'Tournament entries are closed. The entry deadline has passed.';
            return;
        }

        $this->validate([
            'entry_team_id' => ['required', 'integer', 'exists:local_teams,id'],
            'captain_contact_number' => ['required', 'string', 'min:6', 'max:30'],
        ]);

        $team = LocalTeam::with('members')->findOrFail($this->entry_team_id);

        $user = auth()->user();
        $userId = (int) $user->id;
        $isTeamCreator = (int) ($team->created_by_user_id ?? 0) === $userId
            || (int) ($team->created_by ?? 0) === $userId;
        $isTeamCaptain = (int) ($team->captain_user_id ?? 0) === $userId;
        $isAdmin = method_exists($user, 'hasRole') && $user->hasRole('admin');
        abort_unless($isTeamCreator || $isTeamCaptain || $isAdmin, 403, 'Only the team creator, captain, or admin can submit a join request.');

        $validMemberIds = $team->members->pluck('id')->map(fn ($id) => (int) $id)->all();
        $selectedIds = array_values(array_intersect(array_map('intval', $this->selected_player_ids), $validMemberIds));

        if (count($selectedIds) !== $this->playersPerSide) {
            $this->squad_selection_error = "Please select exactly {$this->playersPerSide} players for this tournament.";
            return;
        }

        if ($this->editing_join_request_id) {
            $joinRequest = LocalTournamentJoinRequest::where('id', $this->editing_join_request_id)
                ->where('local_tournament_id', $this->tournament->id)
                ->where('user_id', auth()->id())
                ->firstOrFail();

            if (!$joinRequest->isPending()) {
                $this->squad_selection_error = 'Selection is locked after organiser acceptance. Contact the organiser manually to make changes.';
                return;
            }

            $joinRequest->update([
                'selected_player_ids' => $selectedIds,
                'captain_contact_number' => trim($this->captain_contact_number),
            ]);
        } else {
            $existing = LocalTournamentJoinRequest::where('local_tournament_id', $this->tournament->id)
                ->where('local_team_id', $team->id)
                ->first();

            if ($existing) {
                if ($existing->isAccepted()) {
                    $this->squad_selection_error = 'This team is already accepted in this tournament.';
                    return;
                }

                $existing->update([
                    'user_id' => auth()->id(),
                    'selected_player_ids' => $selectedIds,
                    'captain_contact_number' => trim($this->captain_contact_number),
                    'status' => 'pending',
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                ]);
                $joinRequest = $existing;
            } else {
                $joinRequest = LocalTournamentJoinRequest::create([
                    'local_tournament_id' => $this->tournament->id,
                    'local_team_id' => $team->id,
                    'user_id' => auth()->id(),
                    'captain_contact_number' => trim($this->captain_contact_number),
                    'selected_player_ids' => $selectedIds,
                    'status' => 'pending',
                ]);
            }
        }

        $selectedNames = $team->members
            ->whereIn('id', $selectedIds)
            ->pluck('player_name')
            ->values()
            ->all();

        if ($this->tournament->organizer?->email) {
            try {
                Mail::to($this->tournament->organizer->email)->send(
                    new TournamentJoinRequestMail(
                        $joinRequest->load(['team', 'tournament', 'user']),
                        $selectedNames,
                        route('local-cricket.tournaments.show', $this->tournament->slug)
                    )
                );
            } catch (\Throwable $e) {
                // Do not block submission if mail transport fails
            }
        }

        $this->entry_success_message = $this->editing_join_request_id
            ? 'Tournament squad selection updated!'
            : 'Tournament entry request submitted! Waiting for organiser approval.';
        $this->editing_join_request_id = null;
        $this->show_enter_team_panel = false;
        $this->refreshTournament();
    }

    public function acceptJoinRequest(int $requestId): void
    {
        abort_unless($this->canManageTournament, 403);
        abort_if(auth()->user()->isLocalBlocked(), 403, auth()->user()->localBlockedMessage());

        $joinRequest = LocalTournamentJoinRequest::with('team')
            ->where('id', $requestId)
            ->where('local_tournament_id', $this->tournament->id)
            ->firstOrFail();

        DB::transaction(function () use ($joinRequest) {
            $joinRequest->update([
                'status' => 'accepted',
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $team = $joinRequest->team;
            if ($this->tournament->teams()->where('local_team_id', $team->id)->exists()) {
                $this->tournament->teams()->updateExistingPivot($team->id, [
                    'selected_player_ids' => json_encode($joinRequest->selected_player_ids),
                ]);
            } else {
                $this->tournament->teams()->attach($team->id, [
                    'captain_user_id' => $team->captain_user_id,
                    'vice_captain_user_id' => $team->vice_captain_user_id,
                    'selected_player_ids' => json_encode($joinRequest->selected_player_ids),
                ]);
            }
        });

        $this->refreshTournament();
    }

    public function rejectJoinRequest(int $requestId): void
    {
        abort_unless($this->canManageTournament, 403);
        abort_if(auth()->user()->isLocalBlocked(), 403, auth()->user()->localBlockedMessage());

        $joinRequest = LocalTournamentJoinRequest::where('id', $requestId)
            ->where('local_tournament_id', $this->tournament->id)
            ->firstOrFail();

        $joinRequest->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
            'rejection_reason' => trim((string) ($this->joinRequestRejectionReasons[$requestId] ?? '')) ?: null,
        ]);

        $this->refreshTournament();
    }

    public function getIsOrganizerProperty(): bool
    {
        return auth()->check() && (int) auth()->id() === (int) $this->tournament->organizer_id;
    }

    public function getCanManageTournamentProperty(): bool
    {
        if (!auth()->check()) {
            return false;
        }
        if ((int) auth()->id() === (int) $this->tournament->organizer_id) {
            return true;
        }

        return \Illuminate\Support\Facades\Schema::hasTable('local_tournament_staff')
            && $this->tournament->staff()
                ->where('user_id', auth()->id())
                ->where('role', 'co_organiser')
                ->exists();
    }

    public function recalculateStandings(): void
    {
        abort_unless($this->canManageTournament, 403);
        abort_if(auth()->user()->isLocalBlocked(), 403, auth()->user()->localBlockedMessage());

        app(\App\Services\LocalCricketNrrService::class)->recalculateTournamentStandings($this->tournament);
        $this->refreshTournament();
        $this->entry_success_message = 'Points table and Net Run Rate recalculated successfully.';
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
        abort_unless($this->canManageTournament, 403);
        abort_if(auth()->user()->isLocalBlocked(), 403, auth()->user()->localBlockedMessage());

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
        abort_unless($this->canManageTournament, 403);
        abort_if(auth()->user()->isLocalBlocked(), 403, auth()->user()->localBlockedMessage());

        $this->validate([
            'fixture_team_a_id' => ['required', 'integer', 'exists:local_teams,id'],
            'fixture_team_b_id' => ['required', 'integer', 'exists:local_teams,id', 'different:fixture_team_a_id'],
            'fixture_ground_name' => ['nullable', 'string', 'max:150'],
            'fixture_scheduled_at' => ['nullable', 'date'],
            'fixture_scorer_1_username' => ['required', 'string'],
            'fixture_scorer_2_username' => ['nullable', 'string', 'different:fixture_scorer_1_username'],
        ]);

        $hasPivotStatus = \Illuminate\Support\Facades\Schema::hasColumn('local_tournament_teams', 'status');
        $validTeamQuery = $this->tournament->teams()
            ->whereIn('local_teams.id', [$this->fixture_team_a_id, $this->fixture_team_b_id]);
        if ($hasPivotStatus) {
            $validTeamQuery->where(function ($q) {
                $q->whereIn('local_tournament_teams.status', ['approved', 'accepted'])
                    ->orWhereNull('local_tournament_teams.status');
            });
        }
        $validCount = $validTeamQuery->count();
        if ($validCount !== 2) {
            $this->addError('fixture_team_a_id', 'Both teams must belong to this tournament with approved/accepted status.');
            return;
        }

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
                'status' => 'scheduled',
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

            app(\App\Services\LocalMatchService::class)->ensureTournamentMatchMetadata($match, $this->tournament);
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

        $myTeams = auth()->check()
            ? LocalTeam::with('members.user')
                ->where(function ($q) {
                    $q->where('created_by_user_id', auth()->id())
                        ->orWhere('created_by', auth()->id())
                        ->orWhere('captain_user_id', auth()->id());
                })
                ->orderBy('name')
                ->get()
            : collect();

        $selectedEntryTeam = $this->entry_team_id
            ? LocalTeam::with('members.user')->find($this->entry_team_id)
            : null;

        $myJoinRequests = auth()->check()
            ? $this->tournament->joinRequests()->with('team.members')->where('user_id', auth()->id())->latest()->get()
            : collect();

        $organiserJoinRequests = $this->isOrganizer
            ? $this->tournament->joinRequests()->with(['team.members', 'user'])->latest()->get()
            : collect();

        return view('livewire.pages.local-tournament-show', [
            'availableTeams' => $availableTeams,
            'standings' => $standings,
            'teamInvites' => $this->tournament->teamInvites()->with('invitedCreator')->latest()->get(),
            'matchTypeLabel' => $matchTypeEnum?->label() ?? ucfirst($this->tournament->match_type),
            'categories' => LocalTournament::CATEGORIES,
            'ballTypes' => LocalTournament::BALL_TYPES,
            'pitchTypes' => LocalTournament::PITCH_TYPES,
            'myTeams' => $myTeams,
            'selectedEntryTeam' => $selectedEntryTeam,
            'myJoinRequests' => $myJoinRequests,
            'organiserJoinRequests' => $organiserJoinRequests,
        ]);
    }
}
