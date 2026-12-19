<?php

namespace App\Livewire\Pages;

use App\Models\City;
use App\Models\LocalMatch;
use App\Models\LocalMatchChangeRequest;
use App\Models\LocalMatchEdit;
use App\Models\LocalMatchScorer;
use App\Models\LocalMatchStreamReport;
use App\Models\State;
use App\Models\TeamChallengeSquad;
use App\Models\User;
use App\Policies\LocalMatchPolicy;
use App\Services\LocalMatchService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalMatchShow extends Component
{
    public LocalMatch $match;
    public string $activeTab = 'scorecard';

    // Venue setup fields
    public bool $showVenueForm = false;
    public string $venue_date = '';
    public string $venue_time = '';
    public string $ground_name = '';
    public string $ground_address = '';
    public string $venue_state = '';
    public string $venue_city = '';
    public string $pitch_type = '';
    public string $ball_type = '';
    public string $umpire_1 = '';
    public string $umpire_2 = '';
    public string $reserve_umpire = '';
    public string $sponsor_name = '';
    public string $sponsor_logo = '';

    // Streaming fields
    public string $streaming_url = '';
    public string $streaming_channel_name = '';
    public bool $streaming_consent = false;
    public bool $showStreamPlayer = false;
    public bool $showReportStreamForm = false;
    public string $stream_report_reason = '';

    // Man of the Match
    public ?int $man_of_the_match_player_id = null;

    // Direct Cancel & Change Request fields
    public bool $showDirectCancelForm = false;
    public string $direct_cancel_reason = '';
    public bool $showRequestForm = false;
    public string $request_type = 'reschedule';
    public string $request_proposed_date = '';
    public string $request_proposed_time = '';
    public string $request_reason = '';

    // Toss timing & result fields
    public bool $showTossForm = false;
    public string $toss_date = '';
    public string $toss_time = '';
    public ?int $toss_winner_team_id = null;
    public string $toss_decision = 'bat';

    // Scorer assignment & invite fields
    public bool $showScorerPanel = false;
    public bool $assignSelfAsScorer = false;
    public string $scorer_invite_pin = '';

    public function mount(?int $id = null, ?string $slugAndId = null, ?string $state = null, ?string $city = null): void
    {
        if ($slugAndId !== null) {
            if (!preg_match('/-(\d{5,})$/', $slugAndId, $m)) {
                abort(404);
            }
            $publicId = (int) $m[1];
            $this->match = $this->loadMatchQuery()->where('public_id', $publicId)->firstOrFail();

            $expectedSlug = $this->match->canonicalSlug() . '-' . $this->match->public_id;
            $expectedState = $this->match->canonicalStateSlug();
            $expectedCity = $this->match->canonicalCitySlug();

            if ($slugAndId !== $expectedSlug || $state !== $expectedState || $city !== $expectedCity) {
                $this->redirect($this->match->canonicalUrl(), navigate: false);
                return;
            }
        } else {
            $this->match = $this->loadMatchQuery()->findOrFail($id);
        }

        $this->fillFormDefaults();
        $this->hydrateTossAndScorerDefaults();
        if (request()->query('setup') === 'venue' && $this->canEditVenue) {
            $this->showVenueForm = true;
        }
    }

    protected function loadMatchQuery()
    {
        return LocalMatch::with([
            'tournament.teams',
            'organizer',
            'creator',
            'teamA.members.user',
            'teamB.members.user',
            'teamACaptain',
            'teamBCaptain',
            'tossWinner',
            'scorers.user',
            'scorer',
            'manOfTheMatchPlayer',
            'pendingChangeRequest.requester',
        ]);
    }

    protected function fillFormDefaults(): void
    {
        $ist = $this->match->starts_at
            ? $this->match->starts_at->copy()->timezone('Asia/Kolkata')
            : null;

        $this->venue_date = $ist ? $ist->format('Y-m-d') : '';
        $this->venue_time = $ist ? $ist->format('H:i') : '';
        $this->ground_name = (string) ($this->match->ground_name ?? '');
        $this->ground_address = (string) ($this->match->ground_address ?? '');
        $this->venue_state = (string) ($this->match->state ?? '');
        $this->venue_city = (string) ($this->match->city ?? $this->match->ground_city ?? '');
        $this->pitch_type = (string) ($this->match->pitch_type ?? '');
        $this->ball_type = (string) ($this->match->ball_type ?? '');
        $this->umpire_1 = (string) ($this->match->umpire_1 ?? '');
        $this->umpire_2 = (string) ($this->match->umpire_2 ?? '');
        $this->reserve_umpire = (string) ($this->match->reserve_umpire ?? '');
        $this->sponsor_name = (string) ($this->match->sponsor_name ?? '');
        $this->sponsor_logo = (string) ($this->match->sponsor_logo ?? '');
        $this->man_of_the_match_player_id = $this->match->man_of_the_match_player_id;
        $this->streaming_url = (string) ($this->match->streaming_url ?? '');
        $this->streaming_channel_name = (string) ($this->match->streaming_channel_name ?? '');
        $this->streaming_consent = (bool) $this->match->streaming_consent;
    }

    public function setTab(string $tab): void
    {
        $allowed = ['scorecard', 'squads', 'info', 'venue', 'staff'];
        if ($this->match->isTournament()) {
            $allowed[] = 'points';
        }
        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    public function getCanEditVenueProperty(): bool
    {
        return Auth::check() && app(LocalMatchPolicy::class)->editVenue(Auth::user(), $this->match);
    }

    public function getCanDirectCancelProperty(): bool
    {
        return Auth::check() && app(LocalMatchPolicy::class)->directCancelOrReschedule(Auth::user(), $this->match);
    }

    public function getCanRequestChangeProperty(): bool
    {
        return Auth::check() && app(LocalMatchPolicy::class)->requestChange(Auth::user(), $this->match);
    }

    public function getCanManageStreamingProperty(): bool
    {
        return Auth::check() && app(LocalMatchPolicy::class)->manageStreaming(Auth::user(), $this->match);
    }

    public function getCanUpdateManOfMatchProperty(): bool
    {
        return Auth::check() && app(LocalMatchPolicy::class)->updateManOfMatch(Auth::user(), $this->match);
    }

    protected function hydrateTossAndScorerDefaults(): void
    {
        $tossAt = $this->match->toss_scheduled_at ?? $this->match->scheduled_at;
        $this->toss_date = $tossAt ? $tossAt->format('Y-m-d') : now()->format('Y-m-d');
        $this->toss_time = $tossAt ? $tossAt->format('H:i') : now()->format('H:i');
        $this->toss_winner_team_id = $this->match->toss_winner_team_id ?: $this->match->team_a_id;
        $this->toss_decision = $this->match->toss_decision ?: 'bat';

        $this->assignSelfAsScorer = Auth::check()
            && $this->match->scorers->contains('user_id', Auth::id());
        $this->scorer_invite_pin = $this->match->scorer_invite_pin ?: '';
    }

    public function saveTossTiming(): void
    {
        abort_unless($this->canEditVenue, 403);

        $this->validate([
            'toss_date' => ['required', 'date'],
            'toss_time' => ['required', 'date_format:H:i'],
        ]);

        $tossAt = Carbon::parse($this->toss_date . ' ' . $this->toss_time);
        $this->match->update(['toss_scheduled_at' => $tossAt]);
        $this->match->refresh();

        session()->flash('success', 'Toss timing updated.');
    }

    public function saveTossResult(): void
    {
        abort_unless($this->canEditVenue, 403);

        $this->validate([
            'toss_winner_team_id' => ['required', 'integer', 'in:' . implode(',', array_filter([$this->match->team_a_id, $this->match->team_b_id]))],
            'toss_decision' => ['required', 'in:bat,bowl'],
        ]);

        $this->match->update([
            'toss_status' => LocalMatch::TOSS_COMPLETED,
            'toss_winner_team_id' => $this->toss_winner_team_id,
            'toss_decision' => $this->toss_decision,
        ]);
        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        $this->showTossForm = false;

        session()->flash('success', 'Toss result saved.');
    }

    public function toggleSelfAsScorer(): void
    {
        abort_unless($this->canEditVenue, 403);

        $userId = Auth::id();
        $existing = LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            $existing->delete();
            $this->assignSelfAsScorer = false;
            if ((int) $this->match->scorer_id === (int) $userId) {
                $nextScorer = LocalMatchScorer::where('local_match_id', $this->match->id)->first();
                $this->match->update(['scorer_id' => $nextScorer?->user_id]);
            }
            $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
            session()->flash('success', 'Removed yourself as scorer.');
            return;
        }

        $count = LocalMatchScorer::where('local_match_id', $this->match->id)->count();
        if ($count >= 2) {
            $this->assignSelfAsScorer = false;
            session()->flash('error', 'Maximum 2 scorers are allowed for this match.');
            return;
        }

        $role = $count === 0 ? LocalMatchScorer::ROLE_PRIMARY : LocalMatchScorer::ROLE_BACKUP;
        LocalMatchScorer::create([
            'local_match_id' => $this->match->id,
            'user_id' => $userId,
            'scorer_role' => $role,
            'is_active' => $count === 0,
            'last_seen_at' => now(),
        ]);

        if (! $this->match->scorer_id) {
            $this->match->update(['scorer_id' => $userId]);
        }

        $this->assignSelfAsScorer = true;
        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        session()->flash('success', 'You are now assigned as a scorer.');
    }

    public function generateScorerInvite(): void
    {
        abort_unless($this->canEditVenue, 403);

        if ($this->scorer_invite_pin !== '' && ! preg_match('/^\d{4}$/', $this->scorer_invite_pin)) {
            $this->addError('scorer_invite_pin', 'PIN must be exactly 4 digits.');
            return;
        }

        $pin = $this->scorer_invite_pin !== ''
            ? $this->scorer_invite_pin
            : str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $token = $this->match->scorer_invite_token ?: Str::random(32);

        $this->match->update([
            'scorer_invite_token' => $token,
            'scorer_invite_pin' => $pin,
        ]);

        $this->scorer_invite_pin = $pin;
        $this->match->refresh();
        session()->flash('success', 'Scorer invite link & 4-digit PIN ready.');
    }

    public function removeScorer(int $scorerId): void
    {
        abort_unless($this->canEditVenue, 403);

        $scorer = LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('id', $scorerId)
            ->first();

        if ($scorer) {
            $removedUserId = $scorer->user_id;
            $scorer->delete();
            if ((int) $removedUserId === (int) Auth::id()) {
                $this->assignSelfAsScorer = false;
            }
            if ((int) $this->match->scorer_id === (int) $removedUserId) {
                $nextScorer = LocalMatchScorer::where('local_match_id', $this->match->id)->first();
                $this->match->update(['scorer_id' => $nextScorer?->user_id]);
            }
            $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
            session()->flash('success', 'Scorer removed.');
        }
    }

    public function saveVenue(): void
    {
        abort_unless($this->canEditVenue, 403);

        $this->validate([
            'venue_date' => ['required', 'date'],
            'venue_time' => ['required', 'date_format:H:i'],
            'ground_name' => ['required', 'string', 'max:150'],
            'ground_address' => ['required', 'string', 'max:500'],
            'venue_state' => ['required', 'string', 'max:100'],
            'venue_city' => ['required', 'string', 'max:100'],
            'pitch_type' => ['nullable', 'string', 'max:60'],
            'ball_type' => ['nullable', 'string', 'max:60'],
            'umpire_1' => ['nullable', 'string', 'max:120'],
            'umpire_2' => ['nullable', 'string', 'max:120'],
            'reserve_umpire' => ['nullable', 'string', 'max:120'],
            'sponsor_name' => ['nullable', 'string', 'max:120'],
            'sponsor_logo' => ['nullable', 'string', 'max:255'],
        ]);

        $startsAtIst = Carbon::parse($this->venue_date . ' ' . $this->venue_time, 'Asia/Kolkata');

        if ($this->match->status === LocalMatch::STATUS_VENUE_PENDING && $startsAtIst->lt(Carbon::now('Asia/Kolkata'))) {
            throw ValidationException::withMessages([
                'venue_date' => 'Match date and time cannot be in the past.',
            ]);
        }

        $startsAtUtc = $startsAtIst->copy()->utc();
        $wasPending = $this->match->status === LocalMatch::STATUS_VENUE_PENDING;

        $this->match->update([
            'starts_at' => $startsAtUtc,
            'scheduled_at' => $startsAtUtc,
            'match_timing' => $startsAtIst->format('h:i A'),
            'ground_name' => trim($this->ground_name),
            'ground_address' => trim($this->ground_address),
            'state' => trim($this->venue_state),
            'city' => trim($this->venue_city),
            'ground_city' => trim($this->venue_city),
            'pitch_type' => trim($this->pitch_type) ?: null,
            'ball_type' => trim($this->ball_type) ?: null,
            'umpire_1' => trim($this->umpire_1) ?: null,
            'umpire_2' => trim($this->umpire_2) ?: null,
            'reserve_umpire' => trim($this->reserve_umpire) ?: null,
            'sponsor_name' => $this->match->isChallenge() ? (trim($this->sponsor_name) ?: null) : $this->match->sponsor_name,
            'sponsor_logo' => $this->match->isChallenge() ? (trim($this->sponsor_logo) ?: null) : $this->match->sponsor_logo,
            'status' => $wasPending ? LocalMatch::STATUS_SCHEDULED : $this->match->status,
        ]);

        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        $this->match->refresh();
        $this->fillFormDefaults();
        $this->showVenueForm = false;

        Cache::forget("local_match:{$this->match->id}");
        Cache::forget('local_cricket_landing_stats');

        $service = app(LocalMatchService::class);
        $title = $wasPending ? 'Match Venue & Time Confirmed' : 'Match Venue / Time Updated';
        $message = "{$this->match->teamA?->name} vs {$this->match->teamB?->name} is scheduled at {$this->match->ground_name}, {$this->match->city} on {$startsAtIst->format('d M Y, h:i A')} IST.";

        $service->notifyUsers(
            $service->matchStakeholders($this->match),
            'local_match_scheduled',
            $title,
            $message,
            $this->match->canonicalUrl(),
            ['local_match_id' => $this->match->id]
        );

        session()->flash('match_success', 'Venue and match details saved.');
    }

    public function directCancel(): void
    {
        abort_unless($this->canDirectCancel, 403);

        $this->validate([
            'direct_cancel_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->match->update([
            'status' => LocalMatch::STATUS_CANCELLED,
            'cancellation_reason' => trim($this->direct_cancel_reason),
            'cancelled_by_user_id' => Auth::id(),
            'cancelled_at' => now(),
        ]);

        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        $this->showDirectCancelForm = false;

        $service = app(LocalMatchService::class);
        $service->notifyUsers(
            $service->matchStakeholders($this->match),
            'local_match_cancelled',
            'Match Cancelled',
            "{$this->match->teamA?->name} vs {$this->match->teamB?->name} has been cancelled. Reason: {$this->match->cancellation_reason}",
            $this->match->canonicalUrl(),
            ['local_match_id' => $this->match->id]
        );

        session()->flash('match_success', 'Match cancelled.');
    }

    public function submitChangeRequest(): void
    {
        abort_unless($this->canRequestChange, 403);

        $rules = [
            'request_type' => ['required', 'in:reschedule,cancel'],
            'request_reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
        if ($this->request_type === 'reschedule') {
            $rules['request_proposed_date'] = ['required', 'date'];
            $rules['request_proposed_time'] = ['required', 'date_format:H:i'];
        }
        $this->validate($rules);

        $alreadyPending = LocalMatchChangeRequest::where('local_match_id', $this->match->id)
            ->where('status', LocalMatchChangeRequest::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages([
                'request_reason' => 'A pending reschedule or cancel request already exists for this match.',
            ]);
        }

        LocalMatchChangeRequest::create([
            'local_match_id' => $this->match->id,
            'type' => $this->request_type,
            'proposed_date' => $this->request_type === 'reschedule' ? $this->request_proposed_date : null,
            'proposed_time' => $this->request_type === 'reschedule' ? $this->request_proposed_time : null,
            'reason' => trim($this->request_reason),
            'requested_by' => Auth::id(),
            'status' => LocalMatchChangeRequest::STATUS_PENDING,
        ]);

        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        $this->showRequestForm = false;
        $this->reset(['request_proposed_date', 'request_proposed_time', 'request_reason']);

        session()->flash('match_success', 'Your request has been submitted.');
    }

    public function saveStreamingLink(): void
    {
        abort_unless($this->canManageStreaming, 403);

        $this->validate([
            'streaming_url' => ['required', 'url', 'max:500'],
            'streaming_channel_name' => ['nullable', 'string', 'max:120'],
            'streaming_consent' => ['accepted'],
        ], [
            'streaming_consent.accepted' => 'You must confirm that you own this stream or have permission to share it.',
        ]);

        $service = app(LocalMatchService::class);
        $videoId = $service->extractYouTubeVideoId($this->streaming_url);

        $this->match->update([
            'streaming_url' => trim($this->streaming_url),
            'streaming_video_id' => $videoId,
            'streaming_channel_name' => trim($this->streaming_channel_name) ?: null,
            'streaming_added_by_user_id' => Auth::id(),
            'streaming_updated_at' => now(),
            'streaming_consent' => true,
            'streaming_consent_at' => now(),
        ]);

        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);

        $service->notifyUsers(
            $service->matchCaptains($this->match),
            'local_match_stream_updated',
            'Live Stream Link Updated',
            "A YouTube live stream link has been added/updated for {$this->match->teamA?->name} vs {$this->match->teamB?->name}.",
            $this->match->canonicalUrl(),
            ['local_match_id' => $this->match->id]
        );

        session()->flash('match_success', 'YouTube streaming link saved.');
    }

    public function removeStreamingLink(): void
    {
        abort_unless($this->canManageStreaming, 403);

        $this->match->update([
            'streaming_url' => null,
            'streaming_video_id' => null,
            'streaming_channel_name' => null,
            'streaming_updated_at' => now(),
        ]);

        $this->streaming_url = '';
        $this->streaming_channel_name = '';
        $this->showStreamPlayer = false;
        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);

        session()->flash('match_success', 'Streaming link removed.');
    }

    public function reportStream(): void
    {
        $this->validate([
            'stream_report_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        LocalMatchStreamReport::create([
            'local_match_id' => $this->match->id,
            'reported_by' => Auth::id(),
            'reason' => trim($this->stream_report_reason),
            'status' => LocalMatchStreamReport::STATUS_OPEN,
        ]);

        $this->showReportStreamForm = false;
        $this->stream_report_reason = '';

        session()->flash('match_success', 'Stream reported. Admin will review it shortly.');
    }

    public function saveManOfMatch(): void
    {
        abort_unless($this->canUpdateManOfMatch, 403);

        $validUserIds = $this->squadUserIds();
        if ($this->man_of_the_match_player_id && !in_array((int) $this->man_of_the_match_player_id, $validUserIds, true)) {
            throw ValidationException::withMessages([
                'man_of_the_match_player_id' => 'Man of the Match must belong to Team A or Team B squad.',
            ]);
        }

        $this->match->update([
            'man_of_the_match_player_id' => $this->man_of_the_match_player_id ?: null,
            'man_of_match_user_id' => $this->man_of_the_match_player_id ?: null,
            'last_edited_by_user_id' => Auth::id(),
            'last_edited_at' => now(),
        ]);

        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        session()->flash('match_success', 'Man of the Match updated.');
    }

    protected function squadUserIds(): array
    {
        $teamAIds = $this->match->teamA?->members->pluck('user_id')->all() ?? [];
        $teamBIds = $this->match->teamB?->members->pluck('user_id')->all() ?? [];

        return array_values(array_unique(array_merge($teamAIds, $teamBIds)));
    }

    protected function buildTeamSquadData(?int $teamId, $team): array
    {
        if (!$team) {
            return ['playing' => collect(), 'bench' => collect(), 'has_playing_selection' => false];
        }

        $members = $team->members->loadMissing('user');

        if ($this->match->isChallenge() && $this->match->source_id) {
            $selectedMemberIds = TeamChallengeSquad::where('team_challenge_id', $this->match->source_id)
                ->where('local_team_id', $teamId)
                ->pluck('local_team_member_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            if (!empty($selectedMemberIds)) {
                return [
                    'playing' => $members->filter(fn ($m) => in_array((int) $m->id, $selectedMemberIds, true))->values(),
                    'bench' => $members->reject(fn ($m) => in_array((int) $m->id, $selectedMemberIds, true))->values(),
                    'has_playing_selection' => true,
                ];
            }
        }

        return [
            'playing' => collect(),
            'bench' => $members->values(),
            'has_playing_selection' => false,
        ];
    }

    public function render()
    {
        $teamASquad = $this->buildTeamSquadData($this->match->team_a_id, $this->match->teamA);
        $teamBSquad = $this->buildTeamSquadData($this->match->team_b_id, $this->match->teamB);
        $autoAwards = app(LocalMatchService::class)->autoAwards($this->match);

        $states = State::orderBy('name')->pluck('name')->all();
        $cities = $this->venue_state
            ? City::whereHas('state', fn ($q) => $q->where('name', $this->venue_state))->orderBy('name')->pluck('name')->all()
            : [];

        $squadPlayersForSelect = collect()
            ->merge($this->match->teamA?->members->pluck('user') ?? collect())
            ->merge($this->match->teamB?->members->pluck('user') ?? collect())
            ->filter()
            ->unique('id')
            ->values();

        $title = "{$this->match->teamA?->name} vs {$this->match->teamB?->name} | Local Match #{$this->match->public_id} | Cricwire";
        $description = "Follow {$this->match->teamA?->name} vs {$this->match->teamB?->name} ({$this->match->overs} Overs) local cricket match on Cricwire.";

        return view('livewire.pages.local-match-show', [
            'teamASquad' => $teamASquad,
            'teamBSquad' => $teamBSquad,
            'autoAwards' => $autoAwards,
            'states' => $states,
            'cities' => $cities,
            'squadPlayersForSelect' => $squadPlayersForSelect,
            'canonicalUrl' => $this->match->canonicalUrl(),
            'metaDescription' => $description,
        ])->title($title);
    }
}
