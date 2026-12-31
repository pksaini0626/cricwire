<?php

namespace App\Livewire\Components;

use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class UserCricketProfile extends Component
{
    use WithFileUploads;

    public $profilePhoto = null;
    public $profileBanner = null;
    public bool $removeBanner = false;
    public string $name = '';
    public string $captainUsername = '';
    public string $state = '';
    public string $city = '';
    public ?int $stateId = null;
    public ?int $cityId = null;
    public $age = '';
    public ?string $battingStyle = null;
    public ?string $bowlingStyle = null;
    public ?string $playingRole = null;
    public string $instagramUrl = '';
    public string $youtubeUrl = '';
    public string $facebookUrl = '';
    public string $whatsappNumber = '';
    public string $whatsappVisibility = 'hide';

    public ?string $successMessage = null;
    public ?string $errorMessage = null;
    public ?string $teamActionMessage = null;
    public ?string $teamActionError = null;
    public ?int $confirmLeaveTeamId = null;

    /** @var array<int, array<string, mixed>> */
    public array $teams = [];

    /** @var array<int, array<string, mixed>> */
    public array $matchingUnclaimedProfiles = [];

    public const BATTING_STYLES = [
        'left_handed_bat' => 'Left Handed Bat',
        'right_handed_bat' => 'Right Handed Bat',
    ];

    public const BOWLING_STYLES = [
        'right_hand_pace' => 'Right Hand Pace',
        'left_hand_pace' => 'Left Hand Pace',
        'right_hand_fast_medium' => 'Right Hand Fast Medium',
        'left_hand_fast_medium' => 'Left Hand Fast Medium',
        'right_hand_medium_fast' => 'Right Hand Medium Fast',
        'left_hand_medium_fast' => 'Left Hand Medium Fast',
        'right_hand_spin' => 'Right Hand Spin',
        'left_hand_spin' => 'Left Hand Spin',
    ];

    public const PLAYING_ROLES = [
        'batsman' => 'Batsman',
        'bowler' => 'Bowler',
        'wicket_keeper' => 'Wicket Keeper',
        'all_rounder' => 'All Rounder',
    ];

    public function mount(): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $this->name = (string) ($user->name ?? '');
        $this->captainUsername = (string) ($user->captain_username ?? '');
        $this->state = (string) ($user->state ?? '');
        $this->city = (string) ($user->city ?? '');
        $this->stateId = $user->state_id;
        $this->cityId = $user->city_id;
        $this->age = $user->age !== null ? (string) $user->age : '';
        $this->battingStyle = $user->batting_style;
        $this->bowlingStyle = $user->bowling_style;
        $this->playingRole = $user->playing_role;
        $this->instagramUrl = (string) ($user->instagram_url ?? '');
        $this->youtubeUrl = (string) ($user->youtube_url ?? '');
        $this->facebookUrl = (string) ($user->facebook_url ?? '');
        $this->whatsappNumber = (string) ($user->whatsapp_number ?? '');
        $this->whatsappVisibility = in_array($user->whatsapp_visibility, ['teammates', 'hide'], true)
            ? $user->whatsapp_visibility
            : 'hide';

        $this->loadTeams();
        $this->loadMatchingUnclaimedProfiles();
    }

    public function loadMatchingUnclaimedProfiles(): void
    {
        $user = Auth::user();
        $number = $user ? preg_replace('/\D+/', '', (string) ($user->whatsapp_number ?? '')) : '';

        if (! $user || $number === '') {
            $this->matchingUnclaimedProfiles = [];
            return;
        }

        $this->matchingUnclaimedProfiles = LocalTeamMember::with('team')
            ->whereNull('user_id')
            ->where('contact_number', $number)
            ->get()
            ->map(fn (LocalTeamMember $m) => [
                'id' => $m->id,
                'player_name' => $m->player_name,
                'playing_role' => $m->playing_role,
                'age' => $m->age,
                'team_name' => $m->team?->name ?? 'Local Team',
                'team_slug' => $m->team?->slug,
            ])
            ->values()
            ->all();
    }

    public function claimMatchingProfile(int $memberId): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $user = Auth::user();
        $number = $user ? preg_replace('/\D+/', '', (string) ($user->whatsapp_number ?? '')) : '';

        if (! $user || $number === '') {
            $this->errorMessage = 'Please save your contact number first.';
            return;
        }

        $claimed = DB::transaction(function () use ($memberId, $user, $number) {
            $member = LocalTeamMember::with('team')
                ->where('id', $memberId)
                ->whereNull('user_id')
                ->where('contact_number', $number)
                ->lockForUpdate()
                ->first();

            if (! $member) {
                return null;
            }

            $member->update([
                'user_id' => $user->id,
                'claimed_via' => 'number_match',
                'claimed_at' => now(),
                'status' => 'claimed_unverified',
                'is_verified' => false,
            ]);

            $team = $member->team;
            if ($team) {
                $adminId = $team->admin_user_id ?? $team->created_by_user_id ?? $team->created_by;
                if ($adminId && (int) $adminId !== (int) $user->id) {
                    UserNotification::create([
                        'user_id' => $adminId,
                        'type' => UserNotification::TYPE_PLAYER_PROFILE_CLAIMED,
                        'title' => 'Player Profile Claimed',
                        'body' => "{$user->name} claimed the player profile \"{$member->player_name}\" in {$team->name} via number match.",
                        'action_url' => route('local-cricket.teams.show', ['slug' => $team->slug]),
                    ]);
                }
            }

            return $member;
        });

        if (! $claimed) {
            $this->errorMessage = 'This player profile is no longer available to claim.';
            $this->loadMatchingUnclaimedProfiles();
            return;
        }

        $this->loadTeams();
        $this->loadMatchingUnclaimedProfiles();
        $this->successMessage = "Claimed player profile \"{$claimed->player_name}\" (unverified).";
    }

    public function loadTeams(): void
    {
        $user = Auth::user();
        if (!$user) {
            $this->teams = [];
            return;
        }

        $teams = LocalTeam::query()
            ->where(function ($q) use ($user) {
                $q->where('admin_user_id', $user->id)
                    ->orWhere('created_by_user_id', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhere('captain_user_id', $user->id)
                    ->orWhere('vice_captain_user_id', $user->id)
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id)->where('status', 'active'));
            })
            ->get();

        $this->teams = $teams
            ->map(function (LocalTeam $team) use ($user) {
                $isAdmin = $team->isAdminUserId((int) $user->id);
                $isCaptain = $team->isCaptainUserId((int) $user->id);
                $isViceCaptain = (int) $team->vice_captain_user_id === (int) $user->id;

                $badge = 'Player';
                if ($isCaptain) {
                    $badge = 'Captain';
                } elseif ($isViceCaptain) {
                    $badge = 'Vice Captain';
                } elseif ($isAdmin) {
                    $badge = 'Admin';
                }

                return [
                    'id' => $team->id,
                    'name' => $team->name,
                    'slug' => $team->slug,
                    'logo_path' => $team->logo_path,
                    'city' => $team->city,
                    'state' => $team->state,
                    'matches_played' => (int) $team->matches_played,
                    'matches_won' => (int) $team->matches_won,
                    'matches_lost' => (int) $team->matches_lost,
                    'badge' => $badge,
                    'is_admin' => $isAdmin,
                    'is_captain' => $isCaptain,
                    'is_vice_captain' => $isViceCaptain,
                ];
            })
            ->values()
            ->all();
    }

    #[On('location-updated')]
    public function onLocationUpdated(?int $stateId, ?int $cityId, ?string $stateName, ?string $cityName): void
    {
        $this->stateId = $stateId;
        $this->cityId = $cityId;
        $this->state = $stateName ?? '';
        $this->city = $cityName ?? '';
    }

    public function updatedProfileBanner(): void
    {
        $this->removeBanner = false;
        $this->resetErrorBag('profileBanner');
        $this->validateOnly('profileBanner', [
            'profileBanner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:500'],
        ], [
            'profileBanner.max' => 'Banner image must not be larger than 500 KB.',
            'profileBanner.mimes' => 'Banner must be a JPG, PNG, or WEBP image.',
            'profileBanner.image' => 'Banner must be a valid image file.',
        ]);
    }

    public function clearBanner(): void
    {
        $this->profileBanner = null;
        $this->removeBanner = true;
    }

    public function saveProfile(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $user = Auth::user();
        if (!$user) {
            return;
        }

        $this->captainUsername = trim($this->captainUsername);
        $this->state = trim($this->state);
        $this->city = trim($this->city);

        $validated = $this->validate([
            'profilePhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'profileBanner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:500'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'captainUsername' => [
                'required',
                'string',
                'min:3',
                'max:24',
                'regex:/^[A-Za-z0-9_]+$/',
                Rule::unique('users', 'captain_username')->ignore($user->id),
            ],
            'stateId' => ['required', 'integer', 'exists:states,id'],
            'cityId' => ['required', 'integer', 'exists:cities,id'],
            'state' => ['required', 'string', 'min:2', 'max:100'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'age' => ['required', 'integer', 'min:8', 'max:90'],
            'battingStyle' => ['nullable', Rule::in(array_keys(self::BATTING_STYLES))],
            'bowlingStyle' => ['nullable', Rule::in(array_keys(self::BOWLING_STYLES))],
            'playingRole' => ['nullable', Rule::in(array_keys(self::PLAYING_ROLES))],
            'instagramUrl' => ['nullable', 'string', 'max:255'],
            'youtubeUrl' => ['nullable', 'string', 'max:255'],
            'facebookUrl' => ['nullable', 'string', 'max:255'],
            'whatsappNumber' => [
                'nullable',
                'regex:/^[0-9]{10}$/',
                Rule::unique('users', 'whatsapp_number')->ignore($user->id),
            ],
            'whatsappVisibility' => ['required', Rule::in(['teammates', 'hide'])],
        ], [
            'captainUsername.regex' => 'Username may only contain letters, numbers, and underscores.',
            'profileBanner.max' => 'Banner image must not be larger than 500 KB.',
            'profileBanner.mimes' => 'Banner must be a JPG, PNG, or WEBP image.',
            'profileBanner.image' => 'Banner must be a valid image file.',
            'whatsappNumber.regex' => 'WhatsApp number must be a valid 10-digit number.',
            'whatsappNumber.unique' => 'This contact number is already linked to another account.',
            'age.min' => 'Age must be between 8 and 90.',
            'age.max' => 'Age must be between 8 and 90.',
        ]);

        $normalizedInstagram = $this->normalizeSocialUrl($this->instagramUrl, 'instagram.com', 'instagramUrl');
        $normalizedYoutube = $this->normalizeSocialUrl($this->youtubeUrl, 'youtube.com', 'youtubeUrl');
        $normalizedFacebook = $this->normalizeSocialUrl($this->facebookUrl, 'facebook.com', 'facebookUrl');

        $avatarPath = $user->avatar;
        if ($this->profilePhoto) {
            $newPath = $this->profilePhoto->store('avatars', 'public');
            if ($avatarPath && !Str::startsWith($avatarPath, ['http://', 'https://'])) {
                Storage::disk('public')->delete($avatarPath);
            }
            $avatarPath = $newPath;
            $this->profilePhoto = null;
        }

        $bannerPath = $user->banner_path;
        if ($this->profileBanner) {
            $newBannerPath = $this->profileBanner->store('player-banners', 'public');
            if ($bannerPath && !Str::startsWith($bannerPath, ['http://', 'https://'])) {
                Storage::disk('public')->delete($bannerPath);
            }
            $bannerPath = $newBannerPath;
            $this->profileBanner = null;
            $this->removeBanner = false;
        } elseif ($this->removeBanner) {
            if ($bannerPath && !Str::startsWith($bannerPath, ['http://', 'https://'])) {
                Storage::disk('public')->delete($bannerPath);
            }
            $bannerPath = null;
            $this->removeBanner = false;
        }

        $user->update([
            'avatar' => $avatarPath,
            'banner_path' => $bannerPath,
            'name' => trim($validated['name']),
            'captain_username' => $validated['captainUsername'],
            'state' => $validated['state'],
            'city' => $validated['city'],
            'state_id' => $validated['stateId'],
            'city_id' => $validated['cityId'],
            'age' => (int) $validated['age'],
            'batting_style' => $validated['battingStyle'] ?: null,
            'bowling_style' => $validated['bowlingStyle'] ?: null,
            'playing_role' => $validated['playingRole'] ?: null,
            'instagram_url' => $normalizedInstagram,
            'youtube_url' => $normalizedYoutube,
            'facebook_url' => $normalizedFacebook,
            'whatsapp_number' => $validated['whatsappNumber'] ? trim($validated['whatsappNumber']) : null,
            'whatsapp_visibility' => $validated['whatsappVisibility'],
        ]);

        $this->instagramUrl = (string) ($normalizedInstagram ?? '');
        $this->youtubeUrl = (string) ($normalizedYoutube ?? '');
        $this->facebookUrl = (string) ($normalizedFacebook ?? '');

        $this->loadTeams();
        $this->loadMatchingUnclaimedProfiles();
        $this->successMessage = 'Cricket Profile saved successfully!';

        $nextUrl = session()->pull('local_cricket_intended_url') ?: request()->query('next');
        if (is_string($nextUrl) && $nextUrl !== '') {
            $this->redirect($nextUrl, navigate: false);
        }
        $this->dispatch('cricket-profile-updated');
    }

    public function confirmLeave(int $teamId): void
    {
        $this->teamActionMessage = null;
        $this->teamActionError = null;
        $this->confirmLeaveTeamId = $teamId;
    }

    public function cancelLeave(): void
    {
        $this->confirmLeaveTeamId = null;
    }

    public function leaveTeam(int $teamId): void
    {
        $this->teamActionMessage = null;
        $this->teamActionError = null;
        $this->confirmLeaveTeamId = null;

        $user = Auth::user();
        if (!$user) {
            return;
        }

        $team = LocalTeam::find($teamId);
        if (!$team) {
            $this->teamActionError = 'Team not found.';
            $this->loadTeams();
            return;
        }

        if ((int) $team->captain_user_id === (int) $user->id || (int) $team->vice_captain_user_id === (int) $user->id) {
            $this->teamActionError = 'Please transfer Captain / Vice-Captain role before leaving this team.';
            return;
        }

        DB::transaction(function () use ($teamId, $user) {
            LocalTeamMember::where('local_team_id', $teamId)
                ->where('user_id', $user->id)
                ->update(['status' => 'left']);
        });

        $this->loadTeams();
        $this->teamActionMessage = "You have left {$team->name}.";
    }

    private function normalizeSocialUrl(string $input, string $domain, string $field): ?string
    {
        $value = trim($input);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\s*(javascript|data|vbscript):/i', $value)) {
            throw ValidationException::withMessages([
                $field => 'Unsafe URL scheme is not allowed.',
            ]);
        }

        if (Str::startsWith(strtolower($value), 'http://')) {
            $value = 'https://' . substr($value, 7);
        }

        if (!Str::startsWith(strtolower($value), 'https://')) {
            $handle = ltrim($value, '@/');
            if ($handle === '' || preg_match('/\s/', $handle)) {
                throw ValidationException::withMessages([
                    $field => 'Please enter a valid handle or https:// URL.',
                ]);
            }
            $value = "https://{$domain}/{$handle}";
        }

        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages([
                $field => 'Please enter a valid URL.',
            ]);
        }

        return $value;
    }

    public function render()
    {
        $user = Auth::user();
        $missingRequired = $user && (
            empty(trim((string) $user->state)) ||
            empty(trim((string) $user->city)) ||
            empty($user->age)
        );

        return view('livewire.components.user-cricket-profile', [
            'user' => $user,
            'missingRequired' => $missingRequired,
            'battingStyles' => self::BATTING_STYLES,
            'bowlingStyles' => self::BOWLING_STYLES,
            'playingRoles' => self::PLAYING_ROLES,
        ]);
    }
}
