<?php

namespace App\Livewire\Pages;

use App\Models\LocalOrganizerProfile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class LocalOrganizerProfileForm extends Component
{
    use WithFileUploads;

    public bool $isEdit = false;

    public string $username = '';
    public string $display_name = '';
    public ?int $stateId = null;
    public ?int $cityId = null;
    public string $state = '';
    public string $city = '';
    public bool $show_district = true;
    public string $about = '';
    public string $contact_number = '';
    public string $whatsapp_number = '';
    public bool $show_contact = false;
    public bool $show_whatsapp = false;
    public string $instagram_url = '';
    public string $youtube_url = '';
    public string $facebook_url = '';
    public $avatarPhoto = null;
    public ?string $existingAvatar = null;
    public $bannerPhoto = null;
    public ?string $existingBanner = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $profile = $user->organizerProfile;
        $this->isEdit = $profile !== null;

        if ($profile) {
            $this->username = (string) $profile->username;
            $this->display_name = (string) $profile->display_name;
            $this->stateId = $profile->state_id;
            $this->cityId = $profile->city_id;
            $this->state = (string) ($profile->state?->name ?? '');
            $this->city = (string) ($profile->city?->name ?? '');
            $this->show_district = (bool) $profile->show_district;
            $this->about = (string) ($profile->about ?? '');
            $this->contact_number = (string) ($profile->contact_number ?? '');
            $this->whatsapp_number = (string) ($profile->whatsapp_number ?? '');
            $this->show_contact = (bool) $profile->show_contact;
            $this->show_whatsapp = (bool) $profile->show_whatsapp;
            $this->instagram_url = (string) ($profile->instagram_url ?? '');
            $this->youtube_url = (string) ($profile->youtube_url ?? '');
            $this->facebook_url = (string) ($profile->facebook_url ?? '');
            $this->existingAvatar = $profile->avatar;
            $this->existingBanner = $profile->banner_path;
        } else {
            $this->display_name = (string) $user->name;
        }
    }

    #[On('location-updated')]
    public function onLocationUpdated(?int $stateId, ?int $cityId, ?string $stateName, ?string $cityName): void
    {
        $this->stateId = $stateId;
        $this->cityId = $cityId;
        $this->state = $stateName ?? '';
        $this->city = $cityName ?? '';
    }

    public function save(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $profile = $user->organizerProfile;
        $username = ltrim(trim($this->username), '@');

        $this->validate([
            'username' => [
                'required', 'string', 'min:3', 'max:24', 'regex:/^[A-Za-z0-9_]+$/',
                Rule::unique('local_organizer_profiles', 'username')->ignore($profile?->id),
            ],
            'display_name' => ['required', 'string', 'max:120'],
            'stateId' => ['nullable', 'integer', 'exists:states,id'],
            'cityId' => ['nullable', 'integer', 'exists:cities,id'],
            'about' => ['nullable', 'string', 'max:1000'],
            'contact_number' => ['required', 'string', 'max:20'],
            'whatsapp_number' => ['required', 'string', 'max:20'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'avatarPhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'bannerPhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'username.unique' => 'This username is already taken. Please choose another.',
            'username.regex' => 'Username can only contain letters, numbers and underscores.',
            'username.min' => 'Username must be at least 3 characters.',
        ]);

        if (in_array(Str::lower($username), LocalOrganizerProfile::RESERVED_USERNAMES, true)) {
            $this->addError('username', 'This username is reserved. Please choose another.');
            return;
        }

        $avatar = $profile?->avatar;
        if ($this->avatarPhoto) {
            $newPath = $this->avatarPhoto->store('organizer-avatars', 'public');
            if ($avatar && !Str::startsWith($avatar, ['http://', 'https://'])) {
                Storage::disk('public')->delete($avatar);
            }
            $avatar = $newPath;
            $this->avatarPhoto = null;
        }

        $bannerPath = $profile?->banner_path;
        if ($this->bannerPhoto) {
            $newBannerPath = $this->bannerPhoto->store('organizer-banners', 'public');
            if ($bannerPath && !Str::startsWith($bannerPath, ['http://', 'https://'])) {
                Storage::disk('public')->delete($bannerPath);
            }
            $bannerPath = $newBannerPath;
            $this->bannerPhoto = null;
        }

        $data = [
            'username' => $username,
            'display_name' => trim($this->display_name),
            'avatar' => $avatar,
            'banner_path' => $bannerPath,
            'state_id' => $this->stateId,
            'city_id' => $this->cityId,
            'show_district' => true,
            'about' => $this->about !== '' ? trim($this->about) : null,
            'contact_number' => $this->contact_number !== '' ? trim($this->contact_number) : null,
            'whatsapp_number' => $this->whatsapp_number !== '' ? trim($this->whatsapp_number) : null,
            'show_contact' => $this->show_contact,
            'show_whatsapp' => $this->show_whatsapp,
            'instagram_url' => $this->instagram_url !== '' ? trim($this->instagram_url) : null,
            'youtube_url' => $this->youtube_url !== '' ? trim($this->youtube_url) : null,
            'facebook_url' => $this->facebook_url !== '' ? trim($this->facebook_url) : null,
            'is_active' => true,
        ];

        if ($profile) {
            $profile->update($data);
        } else {
            $profile = LocalOrganizerProfile::create($data + ['user_id' => $user->id]);
        }

        if (! $user->hasRole(\App\Models\LocalUserRole::ROLE_ORGANIZER)) {
            \App\Models\LocalUserRole::firstOrCreate([
                'user_id' => $user->id,
                'role' => \App\Models\LocalUserRole::ROLE_ORGANIZER,
            ]);
        }

        session()->flash('success', 'Organiser profile saved successfully.');
        $this->redirectRoute('local-cricket.organizer.dashboard', navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.local-organizer-profile-form');
    }
}
