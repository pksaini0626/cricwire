<?php

namespace App\Livewire\Pages;

use App\Models\City;
use App\Models\LocalBall;
use App\Models\LocalMatch;
use App\Models\LocalMatchChangeRequest;
use App\Models\LocalMatchEdit;
use App\Models\LocalMatchScorer;
use App\Models\LocalMatchStreamReport;
use App\Models\LocalMatchUpdate;
use App\Models\State;
use App\Models\LocalTeamMember;
use App\Models\TeamChallengeSquad;
use App\Models\User;
use App\Policies\LocalMatchPolicy;
use App\Services\LocalCricketNoteService;
use App\Services\LocalMatchScorecardService;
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
    public string $activeTab = 'live';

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
    public ?int $man_of_match_member_id = null;

    // Match timing & delay actions (Phase 2B)
    public string $showActionForm = '';
    public string $actionError = '';
    public string $actionSuccess = '';
    public string $confirmAction = '';
    public string $delay_reason = 'rain';
    public string $delay_note = '';
    public string $delay_expected_update_at = '';
    public string $reschedule_at = '';
    public string $reschedule_reason = '';
    public string $end_reason = '';
    public string $walkover_present_team_id = '';
    public string $revised_target_runs = '';
    public string $revised_target_reason = '';
    public string $new_overs = '';
    public string $overs_reason = '';
    public string $assign_scorer_username = '';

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

    // Result confirmation / dispute
    public bool $showDisputeForm = false;
    public string $dispute_reason = '';

    // Commentary filter & Organiser/Scorer Note & Match Update modal state
    public string $commentaryFilter = 'all';
    public bool $showBallNoteModal = false;
    public ?int $noteBallId = null;
    public string $noteBallSummary = '';
    public string $noteText = '';
    public array $noteQuickChips = [];
    public bool $noteHasExisting = false;

    public bool $showMatchUpdateModal = false;
    public ?int $editingMatchUpdateId = null;
    public string $matchUpdateType = 'rain_delay';
    public string $matchUpdateMessage = '';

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

            // Redirect plain /local-cricket/match/{id} to the SEO-friendly canonical URL when available.
            if ($this->match->public_id) {
                $this->redirect($this->match->canonicalUrl(), navigate: false);
                return;
            }
        }

        $this->match = app(LocalMatchScorecardService::class)->lazyAutoConfirmIfElapsed($this->match);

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
            'organizer.organizerProfile',
            'creator.organizerProfile',
            'teamA.members.user',
            'teamB.members.user',
            'teamACaptain',
            'teamBCaptain',
            'tossWinner',
            'scorers.user',
            'scorer',
            'manOfTheMatchMember.user',
            'manOfTheMatchPlayer',
            'manOfMatch',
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
        $this->man_of_match_member_id = $this->match->man_of_match_member_id;
        if (! $this->man_of_match_member_id) {
            $legacyUserId = $this->match->man_of_the_match_player_id ?: $this->match->man_of_match_user_id;
            if ($legacyUserId) {
                $this->man_of_match_member_id = LocalTeamMember::query()
                    ->whereIn('local_team_id', array_filter([$this->match->team_a_id, $this->match->team_b_id]))
                    ->where('user_id', $legacyUserId)
                    ->value('id');
            }
        }
        $this->streaming_url = (string) ($this->match->streaming_url ?? '');
        $this->streaming_channel_name = (string) ($this->match->streaming_channel_name ?? '');
        $this->streaming_consent = (bool) $this->match->streaming_consent;
    }

    public function setTab(string $tab): void
    {
        $allowed = ['live', 'commentary', 'scorecard', 'stats', 'squads', 'info', 'venue', 'staff'];
        if ($this->match->isTournament()) {
            $allowed[] = 'points';
        }
        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    public function setCommentaryFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'wickets', 'boundaries', 'notes'], true)) {
            $this->commentaryFilter = $filter;
        }
    }

    public function getCanManageNotesProperty(): bool
    {
        return Auth::check() && app(LocalCricketNoteService::class)->canManageNotes(Auth::user(), $this->match);
    }

    public function openBallNoteModal(int $ballId): void
    {
        $user = Auth::user();
        $noteService = app(LocalCricketNoteService::class);
        if (! $user || ! $noteService->resolveActorRole($user, $this->match, false)) {
            abort(403, 'Only the active scorer or match organiser can add or edit ball notes.');
        }

        if ($noteService->isEditingLocked($this->match)) {
            session()->flash('match_error', 'Result is confirmed. Ball notes are locked.');
            return;
        }

        $ball = LocalBall::where('local_match_id', $this->match->id)->findOrFail($ballId);
        $this->resetValidation(['noteText']);
        $this->noteBallId = $ball->id;
        $this->noteBallSummary = $ball->over_number . '.' . $ball->ball_in_over . ' • ' . LocalCricketNoteService::cleanDisplayText($ball->commentary);
        $this->noteText = (string) ($ball->scorer_note ?? '');
        $this->noteHasExisting = trim($this->noteText) !== '';
        $this->noteQuickChips = $noteService->quickChipsForBall($ball);
        $this->showBallNoteModal = true;
    }

    public function selectNoteChip(string $chip): void
    {
        $this->noteText = mb_substr(trim($chip), 0, LocalCricketNoteService::MAX_BALL_NOTE_LENGTH);
    }

    public function saveBallNote(): void
    {
        $user = Auth::user();
        if (! $user || ! $this->noteBallId) {
            abort(403);
        }

        $ball = LocalBall::where('local_match_id', $this->match->id)->findOrFail($this->noteBallId);
        app(LocalCricketNoteService::class)->saveBallNote($this->match, $ball, $user, $this->noteText, false);

        $this->showBallNoteModal = false;
        $this->noteBallId = null;
        $this->noteText = '';
        $this->noteHasExisting = false;
        session()->flash('match_success', 'Ball note saved.');
    }

    public function deleteBallNote(?int $ballId = null): void
    {
        $user = Auth::user();
        $targetBallId = $ballId ?: $this->noteBallId;
        if (! $user || ! $targetBallId) {
            abort(403);
        }

        $ball = LocalBall::where('local_match_id', $this->match->id)->findOrFail($targetBallId);
        app(LocalCricketNoteService::class)->deleteBallNote($this->match, $ball, $user, false);

        $this->showBallNoteModal = false;
        $this->noteBallId = null;
        $this->noteText = '';
        $this->noteHasExisting = false;
        session()->flash('match_success', 'Ball note deleted.');
    }

    public function openMatchUpdateModal(?int $updateId = null): void
    {
        $user = Auth::user();
        $noteService = app(LocalCricketNoteService::class);
        if (! $user || ! $noteService->resolveActorRole($user, $this->match, false)) {
            abort(403, 'Only the active scorer or match organiser can manage match updates.');
        }

        if ($noteService->isEditingLocked($this->match)) {
            session()->flash('match_error', 'Result is confirmed. Match updates are locked.');
            return;
        }

        $this->resetValidation(['matchUpdateType', 'matchUpdateMessage']);
        if ($updateId) {
            $update = LocalMatchUpdate::where('local_match_id', $this->match->id)->findOrFail($updateId);
            $this->editingMatchUpdateId = $update->id;
            $this->matchUpdateType = $update->type;
            $this->matchUpdateMessage = (string) ($update->message ?? '');
        } else {
            $this->editingMatchUpdateId = null;
            $this->matchUpdateType = 'rain_delay';
            $this->matchUpdateMessage = '';
        }

        $this->showMatchUpdateModal = true;
    }

    public function saveMatchUpdate(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        app(LocalCricketNoteService::class)->saveMatchUpdate(
            $this->match,
            $user,
            $this->matchUpdateType,
            $this->matchUpdateMessage,
            $this->editingMatchUpdateId,
            false
        );

        $this->showMatchUpdateModal = false;
        $this->editingMatchUpdateId = null;
        $this->matchUpdateMessage = '';
        session()->flash('match_success', 'Match update saved.');
    }

    public function deleteMatchUpdate(int $updateId): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $update = LocalMatchUpdate::where('local_match_id', $this->match->id)->findOrFail($updateId);
        app(LocalCricketNoteService::class)->deleteMatchUpdate($this->match, $update, $user, false);
        session()->flash('match_success', 'Match update deleted.');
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
        $user = Auth::user();
        $isAssignedScorer = $user && (
            (int) $this->match->scorer_id === (int) $user->id
            || $this->match->scorers()->where('user_id', $user->id)->exists()
        );
        abort_unless($this->canEditVenue || $isAssignedScorer, 403);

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

        $existingExpiry = $this->match->scorer_pin_expires_at;
        $expiry = ($existingExpiry && ! $this->match->isScorerPinExpired())
            ? $existingExpiry
            : $this->match->scorerPinExpiresAt();

        $pinData = [
            'scorer_invite_token' => $token,
            'scorer_invite_pin' => $pin,
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('local_matches', 'scorer_pin_expires_at')) {
            $pinData['scorer_pin_expires_at'] = $expiry;
        }
        $this->match->update($pinData);

        $this->scorer_invite_pin = $pin;
        $this->match->refresh();
        session()->flash('success', 'Scorer invite link & 4-digit PIN ready.');
    }

    public function regenerateScorerPin(): void
    {
        abort_unless($this->canEditVenue, 403);

        $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $token = $this->match->scorer_invite_token ?: Str::random(32);

        $pinData = [
            'scorer_invite_token' => $token,
            'scorer_invite_pin' => $pin,
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('local_matches', 'scorer_pin_expires_at')) {
            $pinData['scorer_pin_expires_at'] = $this->match->scorerPinExpiresAt();
        }
        $this->match->update($pinData);

        $this->scorer_invite_pin = $pin;
        $this->match->refresh();
        session()->flash('success', 'New PIN generated. The old PIN no longer works.');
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

    public function setVenueInstant(): void
    {
        $now = Carbon::now('Asia/Kolkata')->addMinutes(2);
        $this->venue_date = $now->format('Y-m-d');
        $this->venue_time = $now->format('H:i');
        $this->resetErrorBag(['venue_date', 'venue_time']);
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

        if ($this->match->status === LocalMatch::STATUS_VENUE_PENDING && $startsAtIst->lt(Carbon::now('Asia/Kolkata')->subMinutes(5))) {
            throw ValidationException::withMessages([
                'venue_date' => 'Match date and time cannot be in the past.',
            ]);
        }

        $wasPending = $this->match->status === LocalMatch::STATUS_VENUE_PENDING;

        $this->match->update([
            'starts_at' => $startsAtIst,
            'scheduled_at' => $startsAtIst,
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
        $this->match = app(LocalMatchScorecardService::class)->lazyAutoConfirmIfElapsed($this->match);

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

    public function getTimingPermissionsProperty(): array
    {
        if (! Auth::check() || ! $this->match) {
            return [];
        }

        return app(\App\Services\MatchTimingService::class)->uiPermissions(Auth::user(), $this->match);
    }

    public function getShowUrgentStartBannerProperty(): bool
    {
        if (! $this->match || $this->match->status !== LocalMatch::STATUS_SCHEDULED || $this->match->actual_start_at !== null) {
            return false;
        }

        if (! $this->match->scheduled_at || now()->lessThan($this->match->scheduled_at->copy()->addMinutes(30))) {
            return false;
        }

        $lastUpdate = $this->match->last_status_updated_at;
        if ($lastUpdate && $lastUpdate->copy()->addMinutes(30)->isFuture()) {
            return false;
        }

        return Auth::check() && (($this->timingPermissions['start_late'] ?? false) || ($this->timingPermissions['delay_update'] ?? false));
    }

    public function getWalkoverAvailableProperty(): bool
    {
        if (! $this->match) {
            return false;
        }

        $service = app(\App\Services\MatchTimingService::class);

        return $service->isWalkoverAvailable($this->match);
    }

    public function getWalkoverAvailableAtTimeProperty(): ?string
    {
        if (! $this->match) {
            return null;
        }

        return app(\App\Services\MatchTimingService::class)
            ->walkoverAvailableAt($this->match)
            ?->copy()->timezone('Asia/Kolkata')
            ->format('d M, h:i A').' IST';
    }

    public function toggleActionForm(string $form): void
    {
        $this->actionError = '';
        $this->actionSuccess = '';
        $this->confirmAction = '';
        $this->showActionForm = $this->showActionForm === $form ? '' : $form;
    }

    private function runTimingAction(callable $callback, string $successMessage): void
    {
        $this->actionError = '';
        $this->actionSuccess = '';
        try {
            $callback(app(\App\Services\MatchTimingService::class));
            $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
            $this->showActionForm = '';
            $this->confirmAction = '';
            $this->actionSuccess = $successMessage;
            session()->flash('match_success', $successMessage);
        } catch (ValidationException $e) {
            $this->actionError = collect($e->errors())->flatten()->first() ?: 'Please check the form.';
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            $this->actionError = 'You are not allowed to do this action.';
        } catch (\Throwable $e) {
            report($e);
            $this->actionError = 'Something went wrong. Please try again.';
        }
    }

    public function startMatch(): void
    {
        $user = Auth::user();
        $isAssignedScorer = $user && (
            (int) $this->match->scorer_id === (int) $user->id
            || $this->match->scorers()->where('user_id', $user->id)->exists()
        );

        // Route scorers to the Scorer Panel so Toss -> Squad Lock -> Opening Players -> Innings 1 are properly initialized.
        if ($isAssignedScorer && ! $this->match->innings()->exists()) {
            $this->redirect(route('local-cricket.matches.score', $this->match->id));
            return;
        }

        $this->runTimingAction(fn ($s) => $s->startMatchLate($this->match, $user), 'Match started.');
    }

    public function saveDelayUpdate(): void
    {
        $this->runTimingAction(function ($s) {
            $s->recordDelayUpdate($this->match, Auth::user(), [
                'delay_reason' => $this->delay_reason,
                'delay_note' => $this->delay_note,
                'expected_next_update_at' => $this->delay_expected_update_at ?: null,
            ]);
        }, 'Delay update saved.');
        $this->delay_note = '';
        $this->delay_expected_update_at = '';
    }

    public function rescheduleMatchAction(): void
    {
        if ($this->confirmAction !== 'reschedule') {
            $this->confirmAction = 'reschedule';
            $this->actionError = '';
            return;
        }
        $this->runTimingAction(fn ($s) => $s->rescheduleMatch($this->match, Auth::user(), $this->reschedule_at, $this->reschedule_reason), 'Match rescheduled.');
        $this->reschedule_at = '';
        $this->reschedule_reason = '';
    }

    public function abandonMatch(): void
    {
        if ($this->confirmAction !== 'abandon') {
            $this->confirmAction = 'abandon';
            $this->actionError = '';
            return;
        }
        $this->runTimingAction(fn ($s) => $s->markAbandoned($this->match, Auth::user(), $this->end_reason), 'Match marked abandoned.');
        $this->end_reason = '';
    }

    public function noResultMatch(): void
    {
        if ($this->confirmAction !== 'no_result') {
            $this->confirmAction = 'no_result';
            $this->actionError = '';
            return;
        }
        $this->runTimingAction(fn ($s) => $s->markNoResult($this->match, Auth::user(), $this->end_reason), 'Match marked no result.');
        $this->end_reason = '';
    }

    public function walkoverMatch(): void
    {
        if ($this->confirmAction !== 'walkover') {
            $this->confirmAction = 'walkover';
            $this->actionError = '';
            return;
        }
        $this->runTimingAction(fn ($s) => $s->markWalkover($this->match, Auth::user(), (int) $this->walkover_present_team_id, $this->end_reason), 'Walkover recorded.');
        $this->end_reason = '';
        $this->walkover_present_team_id = '';
    }

    public function cancelMatchAction(): void
    {
        if ($this->confirmAction !== 'cancel') {
            $this->confirmAction = 'cancel';
            $this->actionError = '';
            return;
        }
        $isLate = $this->match->starts_at
            ? now('Asia/Kolkata')->greaterThanOrEqualTo($this->match->starts_at->copy()->subHours(24))
            : false;
        $this->runTimingAction(function ($s) use ($isLate) {
            $s->cancelMatch($this->match, Auth::user(), $this->end_reason);
            $this->match->refresh();
            $this->match->forceFill(['is_late_cancellation' => $isLate, 'cancelled_by_user_id' => Auth::id()])->save();
        }, 'Match cancelled.');
        $this->end_reason = '';
    }

    public function reduceOversAction(): void
    {
        $this->runTimingAction(fn ($s) => $s->reduceOvers($this->match, Auth::user(), $this->new_overs, $this->overs_reason), 'Overs reduced.');
        $this->new_overs = '';
        $this->overs_reason = '';
    }

    public function revisedTargetAction(): void
    {
        $this->runTimingAction(fn ($s) => $s->setRevisedTarget($this->match, Auth::user(), (int) $this->revised_target_runs, $this->revised_target_reason), 'Revised target set.');
        $this->revised_target_runs = '';
        $this->revised_target_reason = '';
    }

    public function assignScorer(): void
    {
        $this->actionError = '';
        $this->actionSuccess = '';
        $service = app(\App\Services\MatchTimingService::class);
        if (! Auth::check() || ! ($service->uiPermissions(Auth::user(), $this->match)['assign_scorer'] ?? false)) {
            $this->actionError = 'You are not allowed to assign a scorer.';
            return;
        }

        $this->validate(['assign_scorer_username' => ['required', 'string']]);

        $identifier = trim($this->assign_scorer_username);
        $scorer = User::where('captain_username', $identifier)
            ->orWhere('email', $identifier)
            ->first();
        if (! $scorer) {
            $this->actionError = 'No user found with that username or email.';
            return;
        }
        if (! $scorer->hasRole('scorer')) {
            $this->actionError = 'This user does not have the scorer role. Use the Invite Link with PIN instead.';
            return;
        }

        if ($this->match->scorers()->where('user_id', $scorer->id)->exists()) {
            $this->actionError = 'This scorer is already assigned to the match.';
            return;
        }

        if ($this->match->scorers()->count() >= 2) {
            $this->actionError = 'Two scorers are already assigned to this match.';
            return;
        }

        $this->match->scorers()->create([
            'user_id' => $scorer->id,
            'scorer_role' => $this->match->scorers()->count() === 0 ? 'primary' : 'secondary',
            'is_active' => true,
        ]);
        if (! $this->match->scorer_id) {
            $this->match->forceFill(['scorer_id' => $scorer->id])->save();
        }

        $this->assign_scorer_username = '';
        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        $this->actionSuccess = 'Scorer assigned.';
    }

    public function acceptChangeRequest(): void
    {
        $pending = $this->match->pendingChangeRequest()->first();
        if (! $pending) {
            return;
        }
        $this->runTimingAction(fn ($s) => $s->acceptChangeProposal($pending, Auth::user()), 'Request accepted.');
    }

    public function rejectChangeRequest(): void
    {
        $pending = $this->match->pendingChangeRequest()->first();
        if (! $pending) {
            return;
        }
        $this->runTimingAction(fn ($s) => $s->rejectChangeProposal($pending, Auth::user()), 'Request rejected.');
    }

    public function directCancel(): void
    {
        abort_unless($this->canDirectCancel, 403);

        $this->validate([
            'direct_cancel_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $isLate = $this->match->starts_at
            ? now('Asia/Kolkata')->greaterThanOrEqualTo($this->match->starts_at->copy()->subHours(24))
            : false;

        $this->match->update([
            'status' => LocalMatch::STATUS_CANCELLED,
            'cancellation_reason' => trim($this->direct_cancel_reason),
            'cancelled_by_user_id' => Auth::id(),
            'cancelled_at' => now(),
            'is_late_cancellation' => $isLate,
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

        $this->validate([
            'request_type' => ['required', 'in:reschedule,abandon,no_result,walkover,cancel'],
            'request_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $alreadyPending = LocalMatchChangeRequest::where('local_match_id', $this->match->id)
            ->where('status', LocalMatchChangeRequest::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages([
                'request_reason' => 'A pending reschedule or cancel request already exists for this match.',
            ]);
        }

        if ($this->request_type === 'cancel') {
            $this->runTimingAction(function () {
                LocalMatchChangeRequest::create([
                    'local_match_id' => $this->match->id,
                    'type' => LocalMatchChangeRequest::TYPE_CANCEL,
                    'reason' => trim($this->request_reason),
                    'requested_by' => Auth::id(),
                    'status' => LocalMatchChangeRequest::STATUS_PENDING,
                ]);
            }, 'Your request has been submitted.');
        } else {
            $this->runTimingAction(function ($s) {
                $s->proposeChange($this->match, Auth::user(), $this->request_type, [
                    'reason' => $this->request_reason,
                    'proposed_date' => $this->request_type === 'reschedule' ? $this->request_proposed_date : null,
                    'proposed_time' => $this->request_type === 'reschedule' ? $this->request_proposed_time : null,
                    'present_team_id' => $this->request_type === 'walkover' ? $this->walkover_present_team_id : null,
                ]);
            }, 'Your request has been submitted.');
        }

        $this->showRequestForm = false;
        $this->reset(['request_proposed_date', 'request_proposed_time', 'request_reason']);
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
        $this->resetValidation();

        $momData = app(LocalMatchScorecardService::class)->manOfMatchEligibleSquadGroups($this->match);
        $validMemberIds = $momData['valid_member_ids'];

        if ($this->man_of_match_member_id && ! in_array((int) $this->man_of_match_member_id, $validMemberIds, true)) {
            throw ValidationException::withMessages([
                'man_of_match_member_id' => 'Man of the Match must belong to the Playing Squad of Team A or Team B.',
            ]);
        }

        $selectedMember = $this->man_of_match_member_id
            ? LocalTeamMember::find((int) $this->man_of_match_member_id)
            : null;

        $this->match->update([
            'man_of_match_member_id' => $selectedMember?->id,
            'man_of_the_match_player_id' => $selectedMember?->user_id ?: null,
            'man_of_match_user_id' => $selectedMember?->user_id ?: null,
            'last_edited_by_user_id' => Auth::id(),
            'last_edited_at' => now(),
        ]);

        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        session()->flash('match_success', 'Man of the Match updated.');
    }

    protected function buildTeamSquadData(?int $teamId, $team): array
    {
        if (!$team) {
            return ['playing' => collect(), 'bench' => collect(), 'has_playing_selection' => false];
        }

        $members = $team->members->loadMissing('user');

        if ($this->match->isChallenge() && $this->match->source_id) {
            $finalIds = TeamChallengeSquad::where('team_challenge_id', $this->match->source_id)
                ->where('local_team_id', $teamId)
                ->where('selection_type', TeamChallengeSquad::TYPE_FINAL)
                ->where('is_extra', false)
                ->pluck('local_team_member_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            $selectedMemberIds = ! empty($finalIds)
                ? $finalIds
                : TeamChallengeSquad::where('team_challenge_id', $this->match->source_id)
                    ->where('local_team_id', $teamId)
                    ->where('is_extra', false)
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

        // Once the match has started or finished, treat the registered squad as the locked playing squad
        // rather than falsely displaying "Playing squad to be announced."
        $matchStarted = in_array($this->match->status, [
            LocalMatch::STATUS_LIVE,
            LocalMatch::STATUS_INNINGS_BREAK,
            LocalMatch::STATUS_INTERRUPTED,
            LocalMatch::STATUS_PENDING_CONFIRMATION,
            LocalMatch::STATUS_COMPLETED,
        ], true) || $this->match->actual_start_at !== null;

        if ($matchStarted && $members->isNotEmpty()) {
            $limit = max(1, (int) ($this->match->players_per_side ?: 11));
            return [
                'playing' => $members->take($limit)->values(),
                'bench' => $members->slice($limit)->values(),
                'has_playing_selection' => true,
            ];
        }

        return [
            'playing' => collect(),
            'bench' => $members->values(),
            'has_playing_selection' => false,
        ];
    }

    public function confirmResult(): void
    {
        abort_unless(Auth::check(), 403);

        $service = app(LocalMatchScorecardService::class);
        $user = Auth::user();
        abort_unless(
            $service->isTeamACaptain($this->match, $user) || $service->isTeamBCaptain($this->match, $user),
            403
        );

        $this->match = $service->confirmByCaptain($this->match, $user);
        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);

        if ($this->match->status === LocalMatch::STATUS_COMPLETED) {
            session()->flash('match_success', 'Match result confirmed by both captains and completed.');
        } else {
            session()->flash('match_success', 'Your confirmation is recorded. Waiting for the other captain.');
        }
    }

    public function disputeResult(): void
    {
        abort_unless(Auth::check(), 403);

        $service = app(LocalMatchScorecardService::class);
        $user = Auth::user();
        abort_unless(
            $service->isTeamACaptain($this->match, $user) || $service->isTeamBCaptain($this->match, $user),
            403
        );

        $this->validate([
            'dispute_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->match = $service->disputeByCaptain($this->match, $user, $this->dispute_reason);
        $this->match = $this->loadMatchQuery()->findOrFail($this->match->id);
        $this->showDisputeForm = false;

        $matchService = app(LocalMatchService::class);
        $matchService->notifyUsers(
            $matchService->matchStakeholders($this->match),
            'local_match_disputed',
            'Match Result Disputed',
            "{$this->match->teamA?->name} vs {$this->match->teamB?->name} result was disputed. Reason: {$this->match->dispute_reason}",
            $this->match->canonicalUrl(),
            ['local_match_id' => $this->match->id]
        );

        session()->flash('match_success', 'Match result has been marked as disputed.');
    }

    public function getCanConfirmOrDisputeProperty(): bool
    {
        if (! Auth::check() || $this->match->status !== LocalMatch::STATUS_PENDING_CONFIRMATION) {
            return false;
        }

        $service = app(LocalMatchScorecardService::class);
        $user = Auth::user();
        if ($service->isTeamACaptain($this->match, $user)) {
            return $this->match->captain_a_confirmed_at === null;
        }
        if ($service->isTeamBCaptain($this->match, $user)) {
            return $this->match->captain_b_confirmed_at === null;
        }

        return false;
    }

    public function render()
    {
        $teamASquad = in_array($this->activeTab, ['squads', 'scorecard'], true)
            ? $this->buildTeamSquadData($this->match->team_a_id, $this->match->teamA)
            : [];
        $teamBSquad = in_array($this->activeTab, ['squads', 'scorecard'], true)
            ? $this->buildTeamSquadData($this->match->team_b_id, $this->match->teamB)
            : [];
        $autoAwards = app(LocalMatchService::class)->autoAwards($this->match);

        $liveSnapshotService = app(\App\Services\LocalMatchLiveSnapshotService::class);
        $liveSnapshot = $liveSnapshotService->getSnapshot($this->match);

        $scorecardInnings = [];
        if (in_array($this->activeTab, ['live', 'scorecard', 'stats', 'commentary', 'info', 'venue', 'staff'], true)) {
            try {
                $scorecardInnings = app(LocalMatchScorecardService::class)->buildScorecard($this->match);
            } catch (\Throwable $e) {
                $scorecardInnings = [];
            }
        }

        $activeInning = ! empty($scorecardInnings) ? end($scorecardInnings) : null;
        if (! empty($scorecardInnings)) {
            reset($scorecardInnings);
        }

        $recentBalls = LocalBall::with('inning')
            ->where('local_match_id', $this->match->id)
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->reverse()
            ->values();

        // Compute current partnership, CRR, projected score, and last wicket for CricHeroes Live panel
        $liveBatters = [];
        $liveBowlers = [];
        $liveExtras = ['wides' => 0, 'noballs' => 0, 'byes' => 0, 'legbyes' => 0, 'total' => 0];
        $lastWicket = null;
        $partnership = ['runs' => 0, 'balls' => 0];
        $currentRr = '0.00';
        $projectedScore = null;
        $requiredRr = null;
        $needRuns = null;
        $needBalls = null;

        if ($activeInning) {
            $batList = $activeInning['batting'] ?? [];
            $notOut = array_values(array_filter($batList, fn ($b) => ! ($b['is_out'] ?? false)));
            $liveBatters = ! empty($notOut) ? array_slice($notOut, -2) : array_slice($batList, -2);
            $liveBowlers = array_slice(array_reverse($activeInning['bowling'] ?? []), 0, 2);
            $liveExtras = $activeInning['extras'] ?? $liveExtras;
            $fow = $activeInning['fall_of_wickets'] ?? [];
            $lastWicket = ! empty($fow) ? end($fow) : null;

            $lb = (int) ($activeInning['legal_balls'] ?? 0);
            $tr = (int) ($activeInning['total_runs'] ?? 0);
            if ($lb > 0) {
                $crrVal = $tr / ($lb / 6);
                $currentRr = number_format($crrVal, 2);
                $maxOvers = max(1, (int) ($this->match->max_overs ?: $this->match->overs ?: 20));
                $projectedScore = (int) round($crrVal * $maxOvers);
            }

            if (! empty($activeInning['target_runs'])) {
                $maxBalls = max(6, (int) ($this->match->max_overs ?: $this->match->overs ?: 20) * 6);
                $needRuns = max(0, (int) $activeInning['target_runs'] - $tr);
                $needBalls = max(0, $maxBalls - $lb);
                if ($needBalls > 0 && $needRuns > 0) {
                    $requiredRr = number_format($needRuns / ($needBalls / 6), 2);
                }
            }

            // Compute partnership since last wicket in active inning
            $inningBalls = LocalBall::where('innings_id', $activeInning['id'])
                ->orderBy('ball_number')
                ->get();
            $pRuns = 0;
            $pBalls = 0;
            foreach ($inningBalls as $ib) {
                if ($ib->is_wicket) {
                    $pRuns = 0;
                    $pBalls = 0;
                    continue;
                }
                $pRuns += (int) $ib->runs + (int) $ib->extras;
                if ($ib->extra_type !== 'wide') {
                    $pBalls++;
                }
            }
            $partnership = ['runs' => $pRuns, 'balls' => $pBalls];
        }

        $liveSummary = [
            'inning' => $activeInning,
            'batters' => $liveBatters,
            'bowlers' => $liveBowlers,
            'extras' => $liveExtras,
            'last_wicket' => $lastWicket,
            'partnership' => $partnership,
            'recent_balls' => $recentBalls,
            'crr' => $currentRr,
            'projected' => $projectedScore,
            'rrr' => $requiredRr,
            'need_runs' => $needRuns,
            'need_balls' => $needBalls,
        ];

        $states = Cache::remember('local_cricket_states', 86400, fn () => State::orderBy('name')->pluck('name')->all());
        $cities = $this->venue_state
            ? Cache::remember(
                'local_cricket_cities:' . md5($this->venue_state),
                86400,
                fn () => City::whereHas('state', fn ($q) => $q->where('name', $this->venue_state))->orderBy('name')->pluck('name')->all()
            )
            : [];

        $momSquadData = $this->activeTab === 'info'
            ? app(LocalMatchScorecardService::class)->manOfMatchEligibleSquadGroups($this->match)
            : ['groups' => [], 'used_legacy_fallback' => false, 'missing_locked_squad' => false];

        $balls = LocalBall::with('inning')
            ->where('local_match_id', $this->match->id)
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $updates = LocalMatchUpdate::where('local_match_id', $this->match->id)
            ->orderByDesc('id')
            ->get();

        $updatesByAfterBall = $updates->groupBy(fn (LocalMatchUpdate $u) => $u->after_ball_id ? (string) $u->after_ball_id : 'pre');

        $timeline = [];
        foreach ($balls as $ball) {
            foreach ($updatesByAfterBall->get((string) $ball->id, collect()) as $upd) {
                $timeline[] = ['kind' => 'update', 'item' => $upd];
            }
            $timeline[] = ['kind' => 'ball', 'item' => $ball];
        }
        foreach ($updatesByAfterBall->get('pre', collect()) as $upd) {
            $timeline[] = ['kind' => 'update', 'item' => $upd];
        }

        $livePreviewTimeline = array_slice($timeline, 0, 6);

        $filteredTimeline = array_values(array_filter($timeline, function (array $entry) {
            if ($this->commentaryFilter === 'all') {
                return true;
            }
            if ($entry['kind'] === 'update') {
                return $this->commentaryFilter === 'notes';
            }
            /** @var LocalBall $b */
            $b = $entry['item'];
            if ($this->commentaryFilter === 'wickets') {
                return (bool) $b->is_wicket;
            }
            if ($this->commentaryFilter === 'boundaries') {
                return ! $b->is_wicket && ! $b->extra_type && in_array((int) $b->runs, [4, 6], true);
            }
            if ($this->commentaryFilter === 'notes') {
                return filled($b->scorer_note);
            }

            return true;
        }));

        $title = "{$this->match->teamA?->name} vs {$this->match->teamB?->name} | Local Match #{$this->match->public_id} | Cricwire";
        $this->match->loadMissing(['teamA', 'teamB', 'tournament', 'statusHistories', 'scorers']);
        $description = $this->match->sharePreviewDescription();
        $statusLabel = $this->match->displayStatusLabel();
        $title = "{$this->match->teamA?->name} vs {$this->match->teamB?->name} - {$statusLabel} | Local Match #{$this->match->public_id} | Cricwire";
        $canonical = $this->match->canonicalUrl();

        return view('livewire.pages.local-match-show', [
            'teamASquad' => $teamASquad,
            'teamBSquad' => $teamBSquad,
            'autoAwards' => $autoAwards,
            'scorecardInnings' => $scorecardInnings,
            'liveSummary' => $liveSummary,
            'liveSnapshot' => $liveSnapshot,
            'livePreviewTimeline' => $livePreviewTimeline,
            'filteredTimeline' => $filteredTimeline,
            'states' => $states,
            'cities' => $cities,
            'momSquadGroups' => $momSquadData['groups'],
            'momUsedLegacyFallback' => $momSquadData['used_legacy_fallback'],
            'momMissingLockedSquad' => $momSquadData['missing_locked_squad'],
            'canonicalUrl' => $canonical,
            'metaDescription' => $description,
            'shareText' => $this->match->sharePreviewText(),
            'seoData' => [
                'title' => $title,
                'description' => $description,
                'canonical' => $canonical,
                'og_type' => 'website',
            ],
        ])->layout('layouts.app', [
            'seoData' => [
                'title' => $title,
                'description' => $description,
                'canonical' => $canonical,
                'og_type' => 'website',
            ],
            'title' => $title,
        ])->title($title);
    }
}
