<?php

namespace App\Livewire\Pages;

use App\Mail\TeamJoinRequestReceivedMail;
use App\Models\LocalTeam;
use App\Models\LocalTeamInvite;
use App\Models\LocalTeamMember;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalTeamJoin extends Component
{
    public const MAX_SQUAD_SIZE = 15;

    public ?LocalTeamInvite $invite = null;
    public ?LocalTeam $team = null;
    public bool $isPlayerInvite = false;
    public bool $isSquadFull = false;
    public string $joinStatus = '';

    public string $playerSearch = '';
    public ?int $captainUserId = null;
    public ?int $viceCaptainUserId = null;
    public string $coachName = '';

    public function mount(string $token): void
    {
        $invite = LocalTeamInvite::with(['tournament', 'invitedCreator'])
            ->where('invite_token', $token)
            ->first();

        if ($invite) {
            $this->invite = $invite;
            if ($this->invite->invited_creator_id && $this->invite->invited_creator_id === auth()->id()) {
                $this->loadTeam();
            }
            return;
        }

        $this->team = LocalTeam::with(['captain'])
            ->where('team_token', $token)
            ->firstOrFail();
        $this->isPlayerInvite = true;
        $this->isSquadFull = $this->team->members()->where('status', 'active')->count() >= self::MAX_SQUAD_SIZE;

        $existing = LocalTeamMember::where('local_team_id', $this->team->id)
            ->where('user_id', auth()->id())
            ->first();
        $this->joinStatus = $existing?->status ?? '';
    }

    public function requestToJoinTeam(): void
    {
        if (! $this->isPlayerInvite || ! $this->team || ! auth()->check()) {
            return;
        }

        if ($this->team->members()->where('status', 'active')->count() >= self::MAX_SQUAD_SIZE) {
            $this->isSquadFull = true;
            session()->flash('error', 'Sorry, squad is already full (maximum 15 players).');
            return;
        }

        $user = auth()->user();
        $existing = LocalTeamMember::where('local_team_id', $this->team->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $this->joinStatus = $existing->status;
            return;
        }

        LocalTeamMember::create([
            'local_team_id' => $this->team->id,
            'user_id' => $user->id,
            'player_name' => $user->name,
            'is_verified' => true,
            'role_in_team' => 'player',
            'status' => 'pending',
        ]);

        // Notify team admin and captain (deduplicated)
        $recipientIds = collect([
            $this->team->admin_user_id ?? $this->team->created_by_user_id ?? $this->team->created_by,
            $this->team->captain_user_id,
        ])->filter()->map(fn ($id) => (int) $id)->unique()->reject(fn ($id) => $id === (int) $user->id);

        $teamUrl = route('local-cricket.teams.show', ['slug' => $this->team->slug]);
        foreach (User::whereIn('id', $recipientIds)->get() as $recipient) {
            UserNotification::create([
                'user_id' => $recipient->id,
                'type' => UserNotification::TYPE_TEAM_JOIN_REQUEST,
                'title' => 'New Team Join Request',
                'body' => "{$user->name} requested to join {$this->team->name}.",
                'action_url' => $teamUrl,
            ]);

            if ($recipient->email) {
                try {
                    Mail::to($recipient->email)->send(new TeamJoinRequestReceivedMail($user, $this->team));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        $this->joinStatus = 'pending';
        session()->flash('success', 'Join request sent to the team captain.');
    }

    private function loadTeam(): void
    {
        $this->team = LocalTeam::where('name', $this->invite->team_slot_name)
            ->where('created_by', $this->invite->invited_creator_id)
            ->first();

        if ($this->team) {
            $pivot = DB::table('local_tournament_teams')
                ->where('local_tournament_id', $this->invite->local_tournament_id)
                ->where('local_team_id', $this->team->id)
                ->first();

            if ($pivot) {
                $this->captainUserId = $pivot->captain_user_id;
                $this->viceCaptainUserId = $pivot->vice_captain_user_id;
                $this->coachName = (string) ($pivot->coach_name ?? '');
            }
        }
    }

    public function acceptInvite(): void
    {
        if ($this->invite->status !== 'pending') {
            return;
        }

        if ($this->invite->invited_creator_id && $this->invite->invited_creator_id !== auth()->id()) {
            $this->addError('invite', 'This invite is assigned to another creator.');
            return;
        }

        DB::transaction(function () {
            $this->invite->update([
                'invited_creator_id' => auth()->id(),
                'status' => 'accepted',
            ]);

            $team = LocalTeam::firstOrCreate(
                [
                    'name' => $this->invite->team_slot_name,
                    'created_by' => auth()->id(),
                ],
                [
                    'short_name' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $this->invite->team_slot_name), 0, 4)) ?: 'TEAM',
                ]
            );

            DB::table('local_tournament_teams')->updateOrInsert(
                [
                    'local_tournament_id' => $this->invite->local_tournament_id,
                    'local_team_id' => $team->id,
                ],
                [
                    'status' => 'draft',
                    'submitted_by' => auth()->id(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        });

        $this->invite->refresh();
        $this->loadTeam();
        session()->flash('success', 'Team slot accepted! Now add your players and submit to the organizer.');
    }

    public function addPlayer(int $userId): void
    {
        if (!$this->team || $this->invite->invited_creator_id !== auth()->id()) {
            return;
        }

        // Same user can be Organizer AND Player in the same tournament - no blocking check.
        LocalTeamMember::firstOrCreate(
            [
                'local_team_id' => $this->team->id,
                'user_id' => $userId,
            ],
            [
                'role' => 'player',
            ]
        );

        $this->playerSearch = '';
        session()->flash('success', 'Player added to squad.');
    }

    public function removePlayer(int $memberId): void
    {
        if (!$this->team || $this->invite->invited_creator_id !== auth()->id()) {
            return;
        }

        LocalTeamMember::where('id', $memberId)
            ->where('local_team_id', $this->team->id)
            ->delete();
    }

    public function submitToOrganizer(): void
    {
        if (!$this->team || $this->invite->invited_creator_id !== auth()->id()) {
            return;
        }

        $this->validate([
            'captainUserId' => ['required', 'integer', 'exists:users,id'],
            'viceCaptainUserId' => ['nullable', 'integer', 'different:captainUserId', 'exists:users,id'],
            'coachName' => ['nullable', 'string', 'max:150'],
        ]);

        DB::transaction(function () {
            DB::table('local_tournament_teams')
                ->where('local_tournament_id', $this->invite->local_tournament_id)
                ->where('local_team_id', $this->team->id)
                ->update([
                    'captain_user_id' => $this->captainUserId,
                    'vice_captain_user_id' => $this->viceCaptainUserId,
                    'coach_name' => $this->coachName ?: null,
                    'status' => 'submitted',
                    'submitted_by' => auth()->id(),
                    'rejection_reason' => null,
                    'updated_at' => now(),
                ]);

            $this->invite->update([
                'status' => 'submitted',
                'rejection_reason' => null,
            ]);
        });

        $this->invite->refresh();
        session()->flash('success', 'Team submitted to Organizer for approval!');
    }

    public function render()
    {
        $members = $this->team
            ? LocalTeamMember::with('user')->where('local_team_id', $this->team->id)->get()
            : collect();

        $searchResults = collect();
        if (strlen(trim($this->playerSearch)) >= 2) {
            $q = trim($this->playerSearch);
            $searchResults = User::query()
                ->where('captain_username', 'like', "%{$q}%")
                ->orWhere('name', 'like', "%{$q}%")
                ->limit(10)
                ->get();
        }

        return view('livewire.pages.local-team-join', [
            'members' => $members,
            'searchResults' => $searchResults,
        ]);
    }
}
