<?php

namespace App\Livewire\Pages;

use App\Enums\LocalMatchType;
use App\Models\City;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\State;
use App\Models\TeamChallenge;
use App\Services\TeamChallengeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Challenge a Team | CricWire Local Cricket')]
class LocalChallengeCreate extends Component
{
    public int $step = 1;

    // Step 1
    public ?int $challengerTeamId = null;
    public ?int $stateId = null;
    public ?int $cityId = null;
    public ?string $targetState = null;
    public ?string $targetDistrict = null;

    // Step 2
    public string $mode = TeamChallenge::MODE_DIRECT;
    public ?int $opponentTeamId = null;
    public string $opponentSearch = '';
    public string $sortBy = 'recommended';
    public int $minPlayers = 0;
    public int $perPage = 10;

    // Step 3
    public string $scheduleMode = 'schedule'; // instant | schedule
    public string $matchDate = '';
    public string $startTime = '07:00';
    public string $formatChoice = 'limited_10';
    public string $matchType = 'limited_overs';
    public ?int $overs = 10;
    public int $playersPerSide = 11;
    public string $ballType = 'leather';
    public string $pitchType = 'turf';
    public string $groundChoice = TeamChallenge::GROUND_WE_NEED;
    public string $groundName = '';
    public string $groundAddress = '';
    public array $rules = ['lbw', 'free_hit', 'super_over'];
    public string $rulesNote = '';
    public string $contactName = '';
    public string $contactNumber = '';

    /** @var array<int, int> */
    public array $tentativePlayingIds = [];
    /** @var array<int, int> */
    public array $tentativeExtraIds = [];

    public function mount(?int $opponent = null): void
    {
        $user = Auth::user();
        if ($user?->isLocalBlocked()) {
            session()->flash('error', $user->localBlockedMessage());
            $this->redirectroute('local-cricket.landing');
            return;
        }

        $eligibleTeams = $this->getEligibleTeams();
        if ($eligibleTeams->count() === 1) {
            $this->challengerTeamId = $eligibleTeams->first()->id;
        }

        // Default area from user profile
        if (!empty($user->state)) {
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

        if ($opponent) {
            $opp = LocalTeam::find($opponent);
            if ($opp) {
                $this->opponentTeamId = $opp->id;
                $this->mode = TeamChallenge::MODE_DIRECT;
                if ($opp->state && $opp->city) {
                    $state = State::where('name', $opp->state)->first();
                    if ($state) {
                        $this->stateId = $state->id;
                        $this->targetState = $state->name;
                        $city = City::where('state_id', $state->id)->where('name', $opp->city)->first();
                        if ($city) {
                            $this->cityId = $city->id;
                            $this->targetDistrict = $city->name;
                        }
                    }
                }
            }
        }

        $defaultStart = now(config('app.timezone'))->addMinutes(15);
        $this->matchDate = $defaultStart->format('Y-m-d');
        $this->startTime = $defaultStart->format('H:i');
        $this->contactName = (string) ($user->name ?? '');
        $this->contactNumber = (string) ($user->whatsapp_number ?: $user->phone ?: '');
    }

    #[On('location-updated')]
    public function onLocationUpdated(?int $stateId, ?int $cityId, ?string $stateName, ?string $cityName): void
    {
        $this->stateId = $stateId;
        $this->cityId = $cityId;
        $this->targetState = $stateName;
        $this->targetDistrict = $cityName;
    }

    public function setQuickDate(string $preset): void
    {
        $now = now(config('app.timezone'));
        $this->matchDate = match ($preset) {
            'tomorrow' => $now->copy()->addDay()->format('Y-m-d'),
            'this_sunday' => $now->isSunday() ? $now->copy()->addWeek()->format('Y-m-d') : $now->copy()->next(Carbon::SUNDAY)->format('Y-m-d'),
            'next_sunday' => $now->copy()->next(Carbon::SUNDAY)->addWeek()->format('Y-m-d'),
            default => $this->matchDate,
        };
    }

    public function updatedFormatChoice(string $value): void
    {
        if (str_starts_with($value, 'limited_')) {
            $this->matchType = LocalMatchType::LIMITED_OVERS->value;
            $this->overs = (int) str_replace('limited_', '', $value);
        } elseif ($value === 'box_cricket') {
            $this->matchType = LocalMatchType::BOX_CRICKET->value;
            $this->overs = 6;
        } elseif ($value === 'the_hundred') {
            $this->matchType = LocalMatchType::THE_HUNDRED->value;
            $this->overs = null;
        } elseif ($value === 'test_match') {
            $this->matchType = LocalMatchType::TEST_MATCH->value;
            $this->overs = null;
        }
    }

    public function selectOpponent(int $teamId): void
    {
        $this->mode = TeamChallenge::MODE_DIRECT;
        $this->opponentTeamId = $teamId;
        $this->step = 3;
    }

    public function chooseOpenChallenge(): void
    {
        $this->mode = TeamChallenge::MODE_OPEN;
        $this->opponentTeamId = null;
        $this->step = 3;
    }

    public function toggleTentativePlayer(int $memberId): void
    {
        if (in_array($memberId, $this->tentativePlayingIds, true)) {
            $this->tentativePlayingIds = array_values(array_diff($this->tentativePlayingIds, [$memberId]));
            return;
        }

        if (count($this->tentativePlayingIds) < $this->playersPerSide) {
            $this->tentativePlayingIds[] = $memberId;
            $this->tentativeExtraIds = array_values(array_diff($this->tentativeExtraIds, [$memberId]));
        } elseif (count($this->tentativeExtraIds) < 2 && !in_array($memberId, $this->tentativeExtraIds, true)) {
            $this->tentativeExtraIds[] = $memberId;
        }
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'challengerTeamId' => ['required', 'integer', 'exists:local_teams,id'],
                'targetState' => ['required', 'string'],
                'targetDistrict' => ['required', 'string'],
            ], [
                'challengerTeamId.required' => 'Please select your team.',
                'targetState.required' => 'Please select target state.',
                'targetDistrict.required' => 'Please select target district/city.',
            ]);
            $this->step = 2;
        } elseif ($this->step === 2) {
            if ($this->mode === TeamChallenge::MODE_DIRECT) {
                $this->validate([
                    'opponentTeamId' => ['required', 'integer', 'exists:local_teams,id'],
                ], [
                    'opponentTeamId.required' => 'Please select an opponent team or choose Post Open Challenge.',
                ]);
            }
            $this->step = 3;
        }
    }

    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function loadMore(): void
    {
        $this->perPage += 10;
    }

    public function submit(TeamChallengeService $service): void
    {
        if ($this->scheduleMode === 'instant') {
            $instantStart = now(config('app.timezone'))->addMinutes(5);
            $this->matchDate = $instantStart->format('Y-m-d');
            $this->startTime = $instantStart->format('H:i');
        }

        $this->validate([
            'challengerTeamId' => ['required', 'integer', 'exists:local_teams,id'],
            'matchDate' => ['required', 'date', 'after_or_equal:today'],
            'startTime' => ['required'],
            'matchType' => ['required', Rule::in(array_column(LocalMatchType::cases(), 'value'))],
            'overs' => ['nullable', 'integer', 'min:4', 'max:50'],
            'playersPerSide' => ['required', 'integer', 'min:5', 'max:15'],
            'ballType' => ['required', Rule::in(array_keys(LocalTournament::BALL_TYPES))],
            'pitchType' => ['nullable', Rule::in(array_keys(LocalTournament::PITCH_TYPES))],
            'groundChoice' => ['required', Rule::in(array_keys(TeamChallenge::GROUND_CHOICES))],
            'groundName' => [Rule::requiredIf($this->groundChoice === TeamChallenge::GROUND_WE_HAVE), 'nullable', 'string', 'max:150'],
            'groundAddress' => [Rule::requiredIf($this->groundChoice === TeamChallenge::GROUND_WE_HAVE), 'nullable', 'string', 'max:255'],
            'contactName' => ['required', 'string', 'max:100'],
            'contactNumber' => ['required', 'regex:/^[0-9+\-\s]{10,15}$/'],
        ]);

        $challengerTeam = LocalTeam::findOrFail($this->challengerTeamId);
        $user = Auth::user();

        $challenge = $service->createChallenge(
            $user,
            $challengerTeam,
            [
                'mode' => $this->mode,
                'opponent_team_id' => $this->opponentTeamId,
                'target_state' => $this->targetState,
                'target_district' => $this->targetDistrict,
                'match_date' => $this->matchDate,
                'start_time' => $this->startTime,
                'match_type' => $this->matchType,
                'overs' => $this->overs,
                'players_per_side' => $this->playersPerSide,
                'ball_type' => $this->ballType,
                'pitch_type' => $this->pitchType,
                'ground_choice' => $this->groundChoice,
                'ground_name' => $this->groundName,
                'ground_address' => $this->groundAddress,
                'rules' => $this->rules,
                'rules_note' => $this->rulesNote,
                'challenger_contact_name' => $this->contactName,
                'challenger_contact_number' => $this->contactNumber,
            ],
            $this->tentativePlayingIds,
            $this->tentativeExtraIds
        );

        session()->flash('challenge_status', $challenge->status === TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL
            ? 'Challenge submitted for your captain/creator approval!'
            : ($challenge->mode === TeamChallenge::MODE_OPEN ? 'Open challenge posted live!' : 'Challenge sent to opponent team!'));

        $this->redirectRoute('local-cricket.challenges.show', $challenge->id);
    }

    private function getEligibleTeams()
    {
        $user = Auth::user();

        return LocalTeam::query()
            ->withCount('members')
            ->where(function ($q) use ($user) {
                $q->where('created_by_user_id', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhere('captain_user_id', $user->id)
                    ->orWhere('vice_captain_user_id', $user->id)
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
            })
            ->orderBy('name')
            ->get();
    }

    public function render()
    {
        $user = Auth::user();
        $eligibleTeams = $this->getEligibleTeams();
        $selectedChallenger = $eligibleTeams->firstWhere('id', $this->challengerTeamId);
        $isLeadership = TeamChallenge::isLeadership($selectedChallenger, $user);

        $opponents = collect();
        $stateOpponents = collect();
        $hasMoreOpponents = false;

        if ($this->step === 2 && $this->targetDistrict) {
            $userTeamIds = $eligibleTeams->pluck('id')->all();
            $baseQuery = LocalTeam::query()
                ->with(['captain', 'creator'])
                ->withCount('members')
                ->where('id', '!=', $this->challengerTeamId)
                ->when(!empty($userTeamIds), fn ($q) => $q->whereNotIn('id', $userTeamIds))
                ->when($this->opponentSearch !== '', fn ($q) => $q->where('name', 'like', '%' . $this->opponentSearch . '%'))
                ->when($this->minPlayers > 0, fn ($q) => $q->has('members', '>=', $this->minPlayers));

            $districtQuery = (clone $baseQuery)->where('city', $this->targetDistrict);

            if ($this->sortBy === 'players') {
                $districtQuery->orderByDesc('members_count');
            } elseif ($this->sortBy === 'newest') {
                $districtQuery->latest();
            } else {
                $districtQuery->orderByDesc('members_count')->latest('updated_at');
            }

            $total = $districtQuery->count();
            $opponents = $districtQuery->take($this->perPage)->get();
            $hasMoreOpponents = $total > $this->perPage;

            if ($opponents->count() < 3 && $this->targetState) {
                $stateOpponents = (clone $baseQuery)
                    ->where('state', $this->targetState)
                    ->where('city', '!=', $this->targetDistrict)
                    ->orderByDesc('members_count')
                    ->take(6)
                    ->get();
            }
        }

        $squadMembers = $selectedChallenger
            ? $selectedChallenger->members()->orderBy('player_name')->get()
            : collect();

        $selectedOpponent = $this->opponentTeamId ? LocalTeam::find($this->opponentTeamId) : null;

        return view('livewire.pages.local-challenge-create', [
            'eligibleTeams' => $eligibleTeams,
            'selectedChallenger' => $selectedChallenger,
            'selectedOpponent' => $selectedOpponent,
            'isLeadership' => $isLeadership,
            'opponents' => $opponents,
            'stateOpponents' => $stateOpponents,
            'hasMoreOpponents' => $hasMoreOpponents,
            'squadMembers' => $squadMembers,
            'ballTypes' => LocalTournament::BALL_TYPES,
            'pitchTypes' => LocalTournament::PITCH_TYPES,
            'groundChoices' => TeamChallenge::GROUND_CHOICES,
            'rulePresets' => TeamChallenge::RULE_PRESETS,
        ]);
    }
}
