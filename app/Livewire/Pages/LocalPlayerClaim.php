<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeamMember;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Claim Player Profile | Cricwire')]
class LocalPlayerClaim extends Component
{
    public string $token;
    public ?LocalTeamMember $member = null;
    public string $state = 'loading'; // ready_guest | claimed | expired | used | invalid
    public string $message = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->member = LocalTeamMember::with('team')
            ->where('invite_token', $token)
            ->first();

        if (! $this->member) {
            $this->state = 'invalid';
            $this->message = 'This invite link is invalid.';
            return;
        }

        if ($this->member->isInviteUsed()) {
            $this->state = 'used';
            $this->message = 'This invite link has already been used.';
            return;
        }

        if ($this->member->isInviteExpired()) {
            $this->state = 'expired';
            $this->message = 'This invite link has expired. Please ask your team admin for a new link.';
            return;
        }

        if (! Auth::check()) {
            $this->state = 'ready_guest';
            return;
        }

        $this->claimForCurrentUser();
    }

    public function claimForCurrentUser(): void
    {
        $user = Auth::user();
        if (! $user || ! $this->member) {
            return;
        }

        $result = DB::transaction(function () use ($user) {
            $locked = LocalTeamMember::with('team')
                ->where('id', $this->member->id)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return ['state' => 'invalid', 'message' => 'This invite link is invalid.'];
            }

            if ($locked->isInviteUsed()) {
                return ['state' => 'used', 'message' => 'This invite link has already been used.'];
            }

            if ($locked->isInviteExpired()) {
                return [
                    'state' => 'expired',
                    'message' => 'This invite link has expired. Please ask your team admin for a new link.',
                ];
            }

            $now = now();
            $locked->update([
                'user_id' => $user->id,
                'claimed_via' => 'invite_link',
                'claimed_at' => $now,
                'invite_token_used_at' => $now,
                'is_verified' => true,
            ]);

            $team = $locked->team;
            if ($team) {
                $adminId = $team->admin_user_id ?? $team->created_by_user_id ?? $team->created_by;
                if ($adminId && (int) $adminId !== (int) $user->id) {
                    UserNotification::create([
                        'user_id' => $adminId,
                        'type' => UserNotification::TYPE_PLAYER_PROFILE_CLAIMED,
                        'title' => 'Player Profile Claimed',
                        'body' => "{$user->name} claimed the player profile \"{$locked->player_name}\" in {$team->name} via invite link.",
                        'action_url' => route('local-cricket.teams.show', ['slug' => $team->slug]),
                    ]);
                }
            }

            $this->member = $locked->fresh(['team']);

            return [
                'state' => 'claimed',
                'message' => 'Player profile claimed successfully!',
            ];
        });

        $this->state = $result['state'];
        $this->message = $result['message'];
    }

    public function redirectToLogin(): mixed
    {
        session(['local_cricket_intended_url' => '/claim/' . $this->token]);

        return $this->redirectRoute('google.redirect', ['intended' => '/claim/' . $this->token], navigate: false);
    }

    public function render()
    {
        return view('livewire.pages.local-player-claim');
    }
}
