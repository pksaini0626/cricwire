<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalOrganizerFollower;
use App\Models\LocalOrganizerProfile;
use App\Models\LocalOrganizerReview;
use App\Models\LocalTournament;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalOrganizerShow extends Component
{
    public ?int $profileId = null;
    public string $username = '';
    public string $activeTab = 'matches';

    public int $reviewRating = 5;
    public string $reviewText = '';
    public ?string $feedbackMessage = null;
    public bool $showReviewForm = false;

    public function mount(?string $username = null, ?string $district = null, ?string $organizerName = null, ?int $id = null): void
    {
        if ($id !== null) {
            $profile = LocalOrganizerProfile::with(['state', 'city', 'user'])
                ->where('id', $id)
                ->where('is_active', true)
                ->firstOrFail();

            $expectedDistrict = $profile->districtSlug();
            $expectedName = $profile->nameSlug();
            if ($district !== $expectedDistrict || $organizerName !== $expectedName) {
                $this->redirect($profile->publicUrl(), navigate: false);
                return;
            }
        } else {
            $profile = LocalOrganizerProfile::with(['state', 'city', 'user'])
                ->where('username', (string) $username)
                ->where('is_active', true)
                ->firstOrFail();

            $this->redirect($profile->publicUrl(), navigate: false);
            return;
        }

        $this->profileId = $profile->id;
        $this->username = $profile->username;

        $user = Auth::user();
        if ($user) {
            $existing = LocalOrganizerReview::where('organizer_profile_id', $profile->id)
                ->where('user_id', $user->id)
                ->first();
            if ($existing) {
                $this->reviewRating = (int) $existing->rating;
                $this->reviewText = (string) ($existing->review ?? '');
            }
        }
    }

    protected function findProfile(): LocalOrganizerProfile
    {
        return LocalOrganizerProfile::with(['state', 'city', 'user'])
            ->when(
                $this->profileId !== null,
                fn ($q) => $q->where('id', $this->profileId),
                fn ($q) => $q->where('username', $this->username)
            )
            ->where('is_active', true)
            ->firstOrFail();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['matches', 'tournaments', 'reviews', 'profile'], true)) {
            $this->activeTab = $tab;
            $this->feedbackMessage = null;
        }
    }

    public function toggleFollow(): void
    {
        $user = Auth::user();
        if (! $user) {
            $profile = $this->findProfile();
            $returnUri = parse_url($profile->publicUrl(), PHP_URL_PATH) ?: '/';
            $this->redirect(route('google.redirect', ['intended' => $returnUri]));
            return;
        }

        $profile = $this->findProfile();
        if ((int) $profile->user_id === (int) $user->id) {
            return;
        }

        $existing = LocalOrganizerFollower::where('organizer_profile_id', $profile->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $this->feedbackMessage = 'You unfollowed ' . $profile->display_name . '.';
        } else {
            LocalOrganizerFollower::create([
                'organizer_profile_id' => $profile->id,
                'user_id' => $user->id,
            ]);
            $this->feedbackMessage = 'You are now following ' . $profile->display_name . '.';
        }
    }

    public function submitReview(): void
    {
        $user = Auth::user();
        if (! $user) {
            $profile = $this->findProfile();
            $returnUri = parse_url($profile->publicUrl(), PHP_URL_PATH) ?: '/';
            $this->redirect(route('google.redirect', ['intended' => $returnUri]));
            return;
        }

        $profile = $this->findProfile();
        if ((int) $profile->user_id === (int) $user->id) {
            $this->addError('reviewText', 'You cannot review your own organizer profile.');
            return;
        }

        $this->validate([
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewText' => ['nullable', 'string', 'max:1000'],
        ]);

        LocalOrganizerReview::updateOrCreate(
            [
                'organizer_profile_id' => $profile->id,
                'user_id' => $user->id,
            ],
            [
                'rating' => $this->reviewRating,
                'review' => trim($this->reviewText) !== '' ? trim($this->reviewText) : null,
            ]
        );

        $this->showReviewForm = false;
        $this->activeTab = 'reviews';
        $this->feedbackMessage = 'Your review has been saved.';
    }

    public function deleteMyReview(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $profile = $this->findProfile();
        LocalOrganizerReview::where('organizer_profile_id', $profile->id)
            ->where('user_id', $user->id)
            ->delete();

        $this->reviewRating = 5;
        $this->reviewText = '';
        $this->showReviewForm = false;
        $this->feedbackMessage = 'Your review was removed.';
    }

    public function render()
    {
        $profile = $this->findProfile();
        $user = Auth::user();

        $tournaments = LocalTournament::where('organizer_id', $profile->user_id)
            ->where('status', '!=', 'draft')
            ->latest()
            ->get();

        $organizedMatches = LocalMatch::with(['teamA', 'teamB', 'tournament', 'innings', 'tossWinner'])
            ->where(function ($q) use ($profile) {
                $q->where('organizer_id', $profile->user_id)
                  ->orWhere('created_by', $profile->user_id);
            })
            ->whereNotIn('status', ['draft'])
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $followersCount = $profile->followers()->count();
        $isFollowing = $profile->isFollowedBy($user);

        $reviews = LocalOrganizerReview::with('user')
            ->where('organizer_profile_id', $profile->id)
            ->latest()
            ->get();
        $reviewsCount = $reviews->count();
        $avgRating = $reviewsCount > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0;
        $myReview = $user ? $reviews->firstWhere('user_id', $user->id) : null;

        return view('livewire.pages.local-organizer-show', [
            'profile' => $profile,
            'tournaments' => $tournaments,
            'upcomingTournaments' => $tournaments->where('status', 'upcoming')->values(),
            'completedTournaments' => $tournaments->where('status', 'completed')->values(),
            'totalTournaments' => $tournaments->count(),
            'organizedMatches' => $organizedMatches,
            'totalMatches' => $organizedMatches->count(),
            'followersCount' => $followersCount,
            'isFollowing' => $isFollowing,
            'reviews' => $reviews,
            'reviewsCount' => $reviewsCount,
            'avgRating' => $avgRating,
            'myReview' => $myReview,
            'isOwner' => $user && (int) $user->id === (int) $profile->user_id,
        ]);
    }
}
