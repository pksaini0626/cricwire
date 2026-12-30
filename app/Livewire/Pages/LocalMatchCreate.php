<?php

namespace App\Livewire\Pages;

use App\Enums\LocalMatchType;
use App\Models\City;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\State;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Services\TeamChallengeService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Create Open Match | CricWire Local Cricket')]
class LocalMatchCreate extends Component
{
    public const PLAYERS_PER_SIDE_OPTIONS = [5, 6, 7, 8, 9, 10, 11];
    public const OVERS_OPTIONS = [5, 6, 8, 10, 12, 15, 20, 25, 30, 40, 50];

    public int $step = 1;

    // Step 1: Team selection
    public ?int $selectedTeamId = null;
    public bool $showCreateTeamModal = false;

    // Step 2: Match details
    public string $scheduleMode = 'now'; // now | later
    public string $matchDate = '';
    public string $startTime = '08:00';
    public ?int $stateId = null;
    public ?int $cityId = null;
    public ?string $targetState = null;
    public ?string $targetDistrict = null;
    public string $groundName = '';
    public string $ballType = 'tennis';
    public int $overs = 15;
    public int $playersPerSide = 11;
    public string $matchFee = '';
    public string $prize = '';
    public string $rulesNote = '';

    // Step 3: Published state
    public ?int $publishedChallengeId = null;

    // Phase B: Edit & Create Again state
    public ?int $editingChallengeId = null;
    public ?string $editBlockedMessage = null;
    public ?string $createAgainNotice = null;

    public function mount(): void
    {
        $user = Auth::user();
        if ($user?->isLocalBlocked()) {
            session()->flash('error', $user->localBlockedMessage());
            $this->redirect(route('local-cricket.landing'), navigate: true);
            return;
        }

        $eligibleTeams = TeamChallenge::eligibleTeamsForUser($user);
        $requestedTeamId = (int) request()->query('team_id', 0);

        if ($requestedTeamId > 0 && $eligibleTeams->contains('id', $requestedTeamId)) {
            $this->selectedTeamId = $requestedTeamId;
        } elseif ($eligibleTeams->isNotEmpty()) {
            $this->selectedTeamId = (int) $eligibleTeams->first()->id;
        }

        $editId = (int) request()->query('edit', 0);
        if ($editId > 0) {
            $challenge = TeamChallenge::with('challengerTeam')->findOrFail($editId);
            abort_unless(
                $challenge->mode === TeamChallenge::MODE_OPEN
                && (int) $challenge->created_by_user_id === (int) $user?->id,
                403
            );

            $this->editingChallengeId = $challenge->id;
            $this->selectedTeamId = $challenge->challenger_team_id;
            $this->prefillFromChallenge($challenge, blankDate: false);
            $this->step = 2;

            $hasPending = $challenge->responses()
                ->where('response_type', TeamChallengeResponse::TYPE_INTEREST)
                ->where('status', TeamChallengeResponse::STATUS_PENDING)
                ->exists();

            if ($challenge->status === TeamChallenge::STATUS_ACCEPTED) {
                $this->editBlockedMessage = 'Accepted Open Matches cannot be edited.';
            } elseif ($challenge->status !== TeamChallenge::STATUS_OPEN || $challenge->isExpired()) {
                $this->editBlockedMessage = 'Only live Open Matches can be edited.';
            } elseif ($hasPending) {
                $this->editBlockedMessage = 'Accept or reject pending challenges first before editing this Open Match.';
            }

            return;
        }

        $createAgainId = (int) request()->query('create_again', 0);
        if ($createAgainId > 0) {
            $challenge = TeamChallenge::with('challengerTeam')->findOrFail($createAgainId);
            abort_unless(
                $challenge->mode === TeamChallenge::MODE_OPEN
                && (int) $challenge->created_by_user_id === (int) $user?->id,
                403
            );

            $this->prefillFromChallenge($challenge, blankDate: true);

            if ($eligibleTeams->contains('id', $challenge->challenger_team_id)) {
                $this->selectedTeamId = $challenge->challenger_team_id;
                $this->step = 2;
            } else {
                $this->selectedTeamId = $eligibleTeams->isNotEmpty() ? (int) $eligibleTeams->first()->id : null;
                $this->step = 1;
                $this->createAgainNotice = 'You are no longer the creator or captain of that team. Please select an eligible team below.';
            }

            return;
        }

        if (!empty($user?->state)) {
            $state = State::where('name', $user->state)->first();
            if ($state) {
                $this->stateId = $state->id;
                $this->targetState = $state->name;
                if (!empty($user->city)) {
                    $city = City::where('state_id', $state->id)->where('name', $user->city)->first();
                    if ($city) {
                        $this->cityId = $city->id;
                        $this->targetDistrict = $city->name;
                    }
                }
            }
        }

        $nowIst = now(config('app.timezone'));
        $this->matchDate = $nowIst->format('Y-m-d');
        $this->startTime = $nowIst->copy()->addHour()->format('H:i');
    }

    private function prefillFromChallenge(TeamChallenge $challenge, bool $blankDate): void
    {
        $this->matchDate = $blankDate ? '' : ($challenge->match_date?->format('Y-m-d') ?? '');
        $this->startTime = $challenge->start_time ? substr((string) $challenge->start_time, 0, 5) : '08:00';
        $this->targetState = $challenge->target_state;
        $this->targetDistrict = $challenge->target_district;

        if (!empty($challenge->target_state)) {
            $state = State::where('name', $challenge->target_state)->first();
            $this->stateId = $state?->id;
            if ($state && !empty($challenge->target_district)) {
                $city = City::where('state_id', $state->id)->where('name', $challenge->target_district)->first();
                $this->cityId = $city?->id;
            }
        }

        $this->groundName = (string) ($challenge->ground_name ?? '');
        $this->ballType = (string) ($challenge->ball_type ?? 'tennis');
        $this->overs = (int) ($challenge->overs ?? 15);
        $this->playersPerSide = (int) ($challenge->players_per_side ?? 11);
        $this->matchFee = (string) ($challenge->match_fee ?? '');
        $this->prize = (string) ($challenge->prize ?? '');
        $this->rulesNote = (string) ($challenge->rules_note ?? '');
    }

    #[On('location-updated')]
    public function onLocationUpdated(?int $stateId, ?int $cityId, ?string $stateName, ?string $cityName): void
    {
        $this->stateId = $stateId;
        $this->cityId = $cityId;
        $this->targetState = $stateName;
        $this->targetDistrict = $cityName;
    }

    public function getEligibleTeamsProperty(): Collection
    {
        return TeamChallenge::eligibleTeamsForUser(Auth::user());
    }

    public function getSelectedTeamProperty(): ?LocalTeam
    {
        if (!$this->selectedTeamId) {
            return null;
        }

        $team = $this->eligibleTeams->firstWhere('id', $this->selectedTeamId);
        if (!$team && $this->editingChallengeId) {
            return LocalTeam::find($this->selectedTeamId);
        }

        return $team;
    }

    public function getCalculatedExpiryProperty(): ?Carbon
    {
        if (trim($this->matchDate) === '' || trim($this->startTime) === '') {
            return null;
        }

        try {
            $now = now(config('app.timezone'));
            $expiry = Carbon::parse("{$this->matchDate} {$this->startTime}", config('app.timezone'))->subHours(24);
            if ($expiry->lessThanOrEqualTo($now)) {
                return $now->copy()->addHours(2);
            }

            return $expiry;
        } catch (\Throwable) {
            return null;
        }
    }

    public function openCreateTeamModal(): void
    {
        $this->showCreateTeamModal = true;
    }

    public function closeCreateTeamModal(): void
    {
        $this->showCreateTeamModal = false;
    }

    public function goToCreateTeam(): void
    {
        $returnTo = route('local-cricket.matches.create', [], false);
        session(['local_cricket_intended_url' => $returnTo]);

        $this->redirect(route('local-cricket.teams.create', ['return_to' => $returnTo]), navigate: true);
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $eligibleIds = $this->eligibleTeams->pluck('id')->all();

            $this->validate([
                'selectedTeamId' => ['required', 'integer', Rule::in($eligibleIds)],
            ], [
                'selectedTeamId.required' => 'Please select your team.',
                'selectedTeamId.in' => 'You can only select a team you created or captain.',
            ]);

            $this->step = 2;
            return;
        }

        if ($this->step === 2) {
            $this->validateStepTwo();
            $this->step = 3;
        }
    }

    public function previousStep(): void
    {
        if ($this->publishedChallengeId !== null || $this->editingChallengeId !== null) {
            return;
        }

        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function saveEdit(TeamChallengeService $service): void
    {
        if (! $this->editingChallengeId) {
            return;
        }

        $challenge = TeamChallenge::findOrFail($this->editingChallengeId);
        abort_unless(
            $challenge->mode === TeamChallenge::MODE_OPEN
            && (int) $challenge->created_by_user_id === (int) Auth::id(),
            403
        );

        $this->validateStepTwo();

        try {
            $service->updateOpenMatch($challenge, Auth::user(), [
                'target_state' => $this->targetState,
                'target_district' => $this->targetDistrict,
                'match_date' => $this->matchDate,
                'start_time' => $this->startTime,
                'overs' => $this->overs,
                'players_per_side' => $this->playersPerSide,
                'ball_type' => $this->ballType,
                'ground_name' => trim($this->groundName),
                'match_fee' => trim($this->matchFee) !== '' ? trim($this->matchFee) : null,
                'prize' => trim($this->prize) !== '' ? trim($this->prize) : null,
                'rules_note' => trim($this->rulesNote) !== '' ? trim($this->rulesNote) : null,
            ]);

            session()->flash('challenge_status', 'Open Match updated!');
            $this->redirect(route('local-cricket.challenges.my', ['tab' => 'open_matches']), navigate: true);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $targetField = $field === 'match_date' ? 'matchDate' : $field;
                foreach ($messages as $msg) {
                    $this->addError($targetField, $msg);
                }
            }
        }
    }

    public function publish(TeamChallengeService $service): void
    {
        if ($this->publishedChallengeId !== null) {
            return;
        }

        $eligibleIds = $this->eligibleTeams->pluck('id')->all();

        $this->validate([
            'selectedTeamId' => ['required', 'integer', Rule::in($eligibleIds)],
        ], [
            'selectedTeamId.required' => 'Please select your team.',
            'selectedTeamId.in' => 'You can only select a team you created or captain.',
        ]);

        $this->validateStepTwo();

        $user = Auth::user();
        $team = $this->eligibleTeams->firstWhere('id', $this->selectedTeamId);

        if (!$user || !$team) {
            $this->addError('selectedTeamId', 'Selected team is not eligible.');
            $this->step = 1;
            return;
        }

        try {
            $challenge = $service->createChallenge(
                $user,
                $team,
                [
                    'mode' => TeamChallenge::MODE_OPEN,
                    'target_state' => $this->targetState,
                    'target_district' => $this->targetDistrict,
                    'match_date' => $this->matchDate,
                    'start_time' => $this->startTime,
                    'match_type' => LocalMatchType::LIMITED_OVERS->value,
                    'overs' => $this->overs,
                    'players_per_side' => $this->playersPerSide,
                    'ball_type' => $this->ballType,
                    'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
                    'ground_name' => trim($this->groundName),
                    'match_fee' => trim($this->matchFee) !== '' ? trim($this->matchFee) : null,
                    'prize' => trim($this->prize) !== '' ? trim($this->prize) : null,
                    'rules_note' => trim($this->rulesNote) !== '' ? trim($this->rulesNote) : null,
                    'challenger_contact_name' => $user->name ?? 'Captain',
                    'challenger_contact_number' => $user->whatsapp_number ?: ($user->phone ?: ''),
                ]
            );

            $this->publishedChallengeId = $challenge->id;
            $this->step = 3;
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $targetField = match ($field) {
                    'challenger_team_id' => 'selectedTeamId',
                    'match_date' => 'matchDate',
                    default => $field,
                };
                foreach ($messages as $msg) {
                    $this->addError($targetField, $msg);
                }
            }
        }
    }

    private function validateStepTwo(): void
    {
        $now = now(config('app.timezone'));

        if ($this->scheduleMode === 'now') {
            $this->matchDate = $now->format('Y-m-d');
            $this->startTime = $now->format('H:i');
        }

        $rules = [
            'targetState' => ['required', 'string', 'max:100'],
            'targetDistrict' => ['required', 'string', 'max:100'],
            'groundName' => ['required', 'string', 'max:150'],
            'ballType' => ['required', Rule::in(array_keys(LocalTournament::BALL_TYPES))],
            'overs' => ['required', 'integer', 'min:4', 'max:50'],
            'playersPerSide' => ['required', 'integer', Rule::in(self::PLAYERS_PER_SIDE_OPTIONS)],
            'matchFee' => ['nullable', 'string', 'max:100'],
            'prize' => ['nullable', 'string', 'max:150'],
            'rulesNote' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->scheduleMode === 'later') {
            $rules['matchDate'] = ['required', 'date', 'after_or_equal:today'];
            $rules['startTime'] = ['required', 'date_format:H:i'];
        }

        $this->validate($rules, [
            'matchDate.after_or_equal' => 'Match ki date aaj ya aage ki rakho. Abhi start karna hai to Start Now select karo.',
            'targetState.required' => 'Please select a state.',
            'targetDistrict.required' => 'Please select a city.',
            'groundName.required' => 'Please enter the ground name.',
        ]);
    }

    public function render()
    {
        $publishedChallenge = $this->publishedChallengeId
            ? TeamChallenge::with('challengerTeam')->find($this->publishedChallengeId)
            : null;

        return view('livewire.pages.local-match-create', [
            'eligibleTeams' => $this->eligibleTeams,
            'selectedTeam' => $this->selectedTeam,
            'calculatedExpiry' => $this->calculatedExpiry,
            'publishedChallenge' => $publishedChallenge,
            'ballTypes' => LocalTournament::BALL_TYPES,
            'oversOptions' => self::OVERS_OPTIONS,
            'playersPerSideOptions' => self::PLAYERS_PER_SIDE_OPTIONS,
        ]);
    }
}
