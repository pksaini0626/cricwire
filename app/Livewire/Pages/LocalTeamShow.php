<?php

namespace App\Livewire\Pages;

use App\Mail\TeamInvitationMail;
use App\Mail\TeamJoinRequestAcceptedMail;
use App\Mail\TeamJoinRequestRejectedMail;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalTeamShow extends Component
{
    public const MAX_SQUAD_SIZE = 15;

    public LocalTeam $team;

    public string $playerSearch = '';
    public ?User $previewUser = null;
    public string $searchError = '';

    public string $unverifiedName = '';
    public string $unverifiedPlayingRole = 'Batsman';
    public ?int $registeredAge = null;
    public ?int $unverifiedAge = null;
    public string $unverifiedEmail = '';
    public string $unverifiedContactNumber = '';

    public string $inviteEmail = '';
    public ?string $inviteEmailMessage = null;
    public ?string $inviteEmailError = null;

    public function sendEmailInvite(): void
    {
        $this->inviteEmailMessage = null;
        $this->inviteEmailError = null;

        $validated = $this->validate([
            'inviteEmail' => ['required', 'email', 'max:150'],
        ]);

        try {
            $inviteUrl = route('local-cricket.join-team', $this->team->team_token);
            Mail::to($validated['inviteEmail'])->send(
                new TeamInvitationMail($this->team, $inviteUrl, Auth::user())
            );
            $this->inviteEmail = '';
            $this->inviteEmailMessage = "Invitation email sent to {$validated['inviteEmail']}!";
        } catch (\Throwable $e) {
            $this->inviteEmailError = 'Could not send invitation email right now. Please try again.';
        }
    }

    public function mount(string $slug): void
    {
        $this->team = LocalTeam::with(['admin', 'captain', 'viceCaptain', 'creator'])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    public function getIsAdminProperty(): bool
    {
        return Auth::check() && $this->team->isAdminUserId(Auth::id());
    }

    public function getIsCaptainProperty(): bool
    {
        return Auth::check() && $this->team->isCaptainUserId(Auth::id());
    }

    public function getCanManageTeamProperty(): bool
    {
        return $this->isAdmin || $this->isCaptain;
    }

    private function isSquadFull(): bool
    {
        return $this->team->members()->where('status', 'active')->count() >= self::MAX_SQUAD_SIZE;
    }

    public function searchRegisteredPlayer(): void
    {
        $this->reset(['previewUser', 'searchError']);
        $term = trim($this->playerSearch);

        if ($term === '') {
            $this->searchError = 'Enter a username, email, user ID, or phone number.';
            return;
        }

        $digits = preg_replace('/\D+/', '', $term) ?? '';
        $isPhoneSearch = strlen($digits) >= 10;
        $lastTen = $isPhoneSearch ? substr($digits, -10) : '';

        $query = User::query();
        if ($isPhoneSearch) {
            $query->where('whatsapp_number', $term)
                ->orWhere('whatsapp_number', $digits)
                ->orWhere('whatsapp_number', $lastTen)
                ->orWhere('whatsapp_number', '91' . $lastTen)
                ->orWhere('whatsapp_number', '+91' . $lastTen);
            if (ctype_digit($term)) {
                $query->orWhere('id', (int) $term)
                    ->orWhere('captain_username', $term);
            }
        } elseif (ctype_digit($term)) {
            $query->where('id', (int) $term)
                ->orWhere('captain_username', $term)
                ->orWhere('whatsapp_number', $term);
        } else {
            $query->where('captain_username', $term)
                ->orWhere('email', $term);
        }

        $user = $query->first();
        if (! $user) {
            if ($isPhoneSearch) {
                $this->searchError = 'Not found in our records. Create a new profile.';
                $this->unverifiedContactNumber = $lastTen;
            } else {
                $this->searchError = 'No registered Cricwire user found.';
            }
            return;
        }

        $this->previewUser = $user;
    }

    public function addRegisteredPlayer(): void
    {
        if (! $this->canManageTeam || ! $this->previewUser) {
            return;
        }

        if ($this->isSquadFull()) {
            $this->searchError = 'Squad is full (maximum ' . self::MAX_SQUAD_SIZE . ' players allowed).';
            return;
        }

        $this->validate([
            'registeredAge' => ['required', 'integer', 'min:10', 'max:80'],
        ]);

        $exists = LocalTeamMember::where('local_team_id', $this->team->id)
            ->where('user_id', $this->previewUser->id)
            ->exists();

        if ($exists) {
            $this->searchError = 'This player is already in the team.';
            return;
        }

        LocalTeamMember::create([
            'local_team_id' => $this->team->id,
            'user_id' => $this->previewUser->id,
            'player_name' => $this->previewUser->name,
            'is_verified' => true,
            'role_in_team' => 'player',
            'age' => $this->registeredAge,
            'status' => 'active',
        ]);

        $this->reset(['playerSearch', 'previewUser', 'searchError', 'registeredAge']);
        session()->flash('success', 'Verified player added to the squad.');
    }

    public function addUnverifiedPlayer(): void
    {
        if (! $this->canManageTeam) {
            return;
        }

        if ($this->isSquadFull()) {
            session()->flash('error', 'Squad is full (maximum ' . self::MAX_SQUAD_SIZE . ' players allowed).');
            return;
        }

        $this->unverifiedName = trim($this->unverifiedName);
        $this->unverifiedEmail = trim($this->unverifiedEmail);
        $this->unverifiedContactNumber = preg_replace('/\D+/', '', trim($this->unverifiedContactNumber)) ?? '';

        $this->validate([
            'unverifiedName' => ['required', 'string', 'max:120'],
            'unverifiedPlayingRole' => ['nullable', 'string', 'max:40'],
            'unverifiedAge' => ['required', 'integer', 'min:10', 'max:80'],
            'unverifiedEmail' => ['nullable', 'email', 'max:150'],
            'unverifiedContactNumber' => ['nullable', 'regex:/^[0-9]{10}$/'],
        ], [
            'unverifiedContactNumber.regex' => 'Contact number must be a valid 10-digit number.',
        ]);

        $contactNumber = $this->unverifiedContactNumber !== '' ? $this->unverifiedContactNumber : null;
        $inviteToken = $contactNumber ? Str::random(32) : null;
        $inviteExpiresAt = $contactNumber ? now()->addDays(7) : null;

        try {
            LocalTeamMember::create([
                'local_team_id' => $this->team->id,
                'user_id' => null,
                'player_name' => $this->unverifiedName,
                'is_verified' => false,
                'role_in_team' => 'player',
                'playing_role' => $this->unverifiedPlayingRole ?: null,
                'age' => $this->unverifiedAge,
                'email' => $this->unverifiedEmail !== '' ? $this->unverifiedEmail : null,
                'contact_number' => $contactNumber,
                'invite_token' => $inviteToken,
                'invite_token_expires_at' => $inviteExpiresAt,
                'status' => 'active',
            ]);
        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', 'Could not add unverified player. Please try again.');
            return;
        }

        $this->reset(['unverifiedName', 'unverifiedAge', 'unverifiedEmail', 'unverifiedContactNumber']);
        $this->unverifiedPlayingRole = 'Batsman';
        $this->resetErrorBag();
        session()->flash('success', $contactNumber
            ? 'Player profile added. You can now share the invite link on WhatsApp.'
            : 'Unverified player added by name.');
    }

    public function regenerateInviteLink(int $memberId): void
    {
        if (! $this->canManageTeam) {
            return;
        }

        $member = LocalTeamMember::where('local_team_id', $this->team->id)
            ->where('id', $memberId)
            ->whereNull('user_id')
            ->first();

        if (! $member || ! $member->contact_number) {
            return;
        }

        $member->update([
            'invite_token' => Str::random(32),
            'invite_token_expires_at' => now()->addDays(7),
            'invite_token_used_at' => null,
        ]);

        session()->flash('success', 'New invite link generated (valid for 7 days).');
    }

    public function removeMember(int $memberId): void
    {
        if (! $this->canManageTeam) {
            return;
        }

        $member = LocalTeamMember::where('local_team_id', $this->team->id)
            ->where('id', $memberId)
            ->first();

        if (! $member) {
            return;
        }

        if ($member->is_admin || ($member->user_id && $this->team->isAdminUserId((int) $member->user_id))) {
            session()->flash('error', 'Team Admin cannot be removed from the team.');
            return;
        }

        if ($member->user_id && (int) $member->user_id === (int) $this->team->captain_user_id) {
            session()->flash('error', 'Captain cannot be removed. Transfer captaincy first.');
            return;
        }

        if ($member->user_id && (int) $member->user_id === (int) $this->team->vice_captain_user_id) {
            $this->team->update(['vice_captain_user_id' => null]);
        }

        $member->delete();
        $this->team->refresh();
        session()->flash('success', 'Player removed from the team.');
    }

    public function makeViceCaptain(int $memberId): void
    {
        if (! $this->canManageTeam) {
            return;
        }

        $member = LocalTeamMember::with('user')
            ->where('local_team_id', $this->team->id)
            ->where('id', $memberId)
            ->where('status', 'active')
            ->first();

        if (! $member) {
            return;
        }

        if (! $member->user_id || ! $member->is_verified || ! $member->user?->phone_verified_at) {
            session()->flash('error', 'Only OTP-verified players can be assigned as Captain or Vice Captain.');
            return;
        }

        if ($member->role_in_team === 'captain' || ($member->user_id && (int) $member->user_id === (int) $this->team->captain_user_id)) {
            session()->flash('error', 'The Captain cannot also be Vice Captain.');
            return;
        }

        DB::transaction(function () use ($member) {
            LocalTeamMember::where('local_team_id', $this->team->id)
                ->where('role_in_team', 'vice_captain')
                ->update(['role_in_team' => 'player']);

            $member->update(['role_in_team' => 'vice_captain']);
            $this->team->update(['vice_captain_user_id' => $member->user_id]);
        });

        $this->team->refresh();
        session()->flash('success', 'Vice Captain updated.');
    }

    public function transferCaptain(int $memberId): void
    {
        if (! $this->canManageTeam) {
            return;
        }

        $member = LocalTeamMember::with('user')
            ->where('local_team_id', $this->team->id)
            ->where('id', $memberId)
            ->where('status', 'active')
            ->first();

        if (! $member) {
            return;
        }

        if (! $member->user_id || ! $member->is_verified || ! $member->user?->phone_verified_at) {
            session()->flash('error', 'Only OTP-verified players can be assigned as Captain or Vice Captain.');
            return;
        }

        if ($member->role_in_team === 'captain' || ($member->user_id && (int) $member->user_id === (int) $this->team->captain_user_id)) {
            return;
        }

        DB::transaction(function () use ($member) {
            LocalTeamMember::where('local_team_id', $this->team->id)
                ->where('role_in_team', 'captain')
                ->update(['role_in_team' => 'player']);

            $newViceId = ($member->user_id && (int) $this->team->vice_captain_user_id === (int) $member->user_id)
                ? null
                : $this->team->vice_captain_user_id;

            $member->update(['role_in_team' => 'captain']);
            $this->team->update([
                'captain_user_id' => $member->user_id,
                'vice_captain_user_id' => $newViceId,
            ]);
        });

        $this->team->refresh();
        session()->flash('success', 'Captain role assigned.');
    }

    public function approveRequest(int $memberId): void
    {
        if (! $this->canManageTeam) {
            return;
        }

        if ($this->isSquadFull()) {
            session()->flash('error', 'Squad is full (maximum ' . self::MAX_SQUAD_SIZE . ' players allowed).');
            return;
        }

        $member = LocalTeamMember::with('user')
            ->where('local_team_id', $this->team->id)
            ->where('id', $memberId)
            ->where('status', 'pending')
            ->first();

        if (! $member) {
            return;
        }

        $member->update(['status' => 'active']);

        if ($member->user?->email) {
            try {
                Mail::to($member->user->email)->send(
                    new TeamJoinRequestAcceptedMail($member->user, $this->team, Auth::user())
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        session()->flash('success', 'Join request approved.');
    }

    public function rejectRequest(int $memberId): void
    {
        if (! $this->canManageTeam) {
            return;
        }

        $member = LocalTeamMember::with('user')
            ->where('local_team_id', $this->team->id)
            ->where('id', $memberId)
            ->where('status', 'pending')
            ->first();

        if (! $member) {
            return;
        }

        $player = $member->user;
        $member->delete();

        if ($player?->email) {
            $query = array_filter([
                'state' => $player->state ?: null,
                'city' => $player->city ?: null,
            ]);
            $browseTeamsUrl = route('local-cricket.teams.index', $query);

            try {
                Mail::to($player->email)->send(
                    new TeamJoinRequestRejectedMail($player, $this->team, $browseTeamsUrl)
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        session()->flash('success', 'Join request rejected.');
    }

    public function leaveTeam(): mixed
    {
        $userId = Auth::id();
        if (! $userId) {
            return null;
        }

        if ($this->isAdmin) {
            session()->flash('error', 'Team Admin cannot leave the team.');
            return null;
        }

        if ((int) $this->team->captain_user_id === (int) $userId) {
            session()->flash('error', 'Captain cannot leave the team without transferring captaincy first.');
            return null;
        }

        if ((int) $this->team->vice_captain_user_id === (int) $userId) {
            session()->flash('error', 'Vice Captain cannot leave the team without transferring the Vice Captain role first.');
            return null;
        }

        LocalTeamMember::where('local_team_id', $this->team->id)
            ->where('user_id', $userId)
            ->delete();

        session()->flash('success', 'You have left the team.');
        return $this->redirectRoute('local-cricket.teams.index', navigate: true);
    }

    public function render()
    {
        $activeMembers = $this->team->members()
            ->with('user')
            ->whereIn('status', ['active', 'claimed_unverified'])
            ->orderByRaw("CASE WHEN role_in_team = 'captain' THEN 1 WHEN is_admin = 1 THEN 2 WHEN role_in_team = 'vice_captain' THEN 3 ELSE 4 END")
            ->get();

        $pendingRequests = $this->team->members()
            ->with('user')
            ->where('status', 'pending')
            ->get();

        $counts = [
            'Batsman' => 0,
            'Bowler' => 0,
            'All Rounder' => 0,
            'Wicket Keeper' => 0,
        ];

        foreach ($activeMembers as $member) {
            $role = $member->user?->playing_role ?? $member->playing_role ?? '';
            $normalized = strtolower(trim($role));
            if (str_contains($normalized, 'wicket') || $normalized === 'wk') {
                $counts['Wicket Keeper']++;
            } elseif (str_contains($normalized, 'all')) {
                $counts['All Rounder']++;
            } elseif (str_contains($normalized, 'bowl')) {
                $counts['Bowler']++;
            } elseif (str_contains($normalized, 'bat')) {
                $counts['Batsman']++;
            }
        }

        $isMember = Auth::check() && $activeMembers->contains(fn ($m) => (int) $m->user_id === (int) Auth::id());

        return view('livewire.pages.local-team-show', [
            'activeMembers' => $activeMembers,
            'pendingRequests' => $pendingRequests,
            'counts' => $counts,
            'isMember' => $isMember,
        ])->title($this->team->name . ' | Cricwire');
    }
}
