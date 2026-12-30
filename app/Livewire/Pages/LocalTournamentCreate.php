<?php

namespace App\Livewire\Pages;

use App\Enums\LocalMatchType;
use App\Models\LocalTournament;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class LocalTournamentCreate extends Component
{
    use WithFileUploads;

    public string $category = 'open';
    public string $name = '';
    public string $organizer_names_input = '';
    public string $umpires_input = '';
    public string $tournament_rules = '';
    public string $prize_first = '';
    public string $prize_second = '';
    public string $prize_third = '';
    public string $state = '';
    public string $city = '';
    public ?int $stateId = null;
    public ?int $cityId = null;
    public string $ground_name = '';
    public string $ground_city = '';
    public string $ground_address = '';
    public string $ball_type = 'leather';
    public string $match_type = 'limited_overs';
    public string $pitch_type = 'turf';
    public ?int $max_overs = 20;
    public ?int $pairs_count = 4;
    public ?int $overs_per_pair = 3;
    public ?string $start_date = null;
    public ?string $end_date = null;
    public ?string $entry_deadline = null;
    public string $squad_size_option = '11';
    public ?int $custom_players_per_side = null;
    public ?int $max_teams = null;
    public string $join_mode = 'public';
    public ?int $entry_fee_amount = null;
    public string $organizer_contact_name = '';
    public string $organizer_contact_number = '';
    public string $organizer_contact_visibility = 'logged_in';

    public ?LocalTournament $editingTournament = null;

    public $banner = null;
    public $logo = null;

    public function mount(?string $slug = null): void
    {
        if (auth()->user()?->isLocalBlocked()) {
            session()->flash('error', auth()->user()->localBlockedMessage());
            $this->redirect(route('local-cricket.landing'), navigate: true);
            return;
        }

        if ($slug) {
            $tournament = LocalTournament::where('slug', $slug)->firstOrFail();
            abort_unless((int) $tournament->organizer_id === (int) auth()->id(), 403, 'Only the tournament organizer can edit this tournament.');

            $this->editingTournament = $tournament;
            $this->category = $tournament->category ?? 'open';
            $this->name = $tournament->name ?? '';
            $this->organizer_names_input = implode(', ', $tournament->organizer_names ?? []);
            $this->umpires_input = implode(', ', $tournament->umpires ?? []);
            $this->tournament_rules = $tournament->tournament_rules ?? '';
            $this->prize_first = $tournament->prizes['first'] ?? '';
            $this->prize_second = $tournament->prizes['second'] ?? '';
            $this->prize_third = $tournament->prizes['third'] ?? '';
            $this->state = $tournament->state ?? '';
            $this->city = $tournament->city ?? '';
            $this->stateId = $tournament->state_id;
            $this->cityId = $tournament->city_id;
            $this->ground_name = $tournament->ground_name ?? '';
            $this->ground_city = $tournament->ground_city ?? '';
            $this->ground_address = $tournament->ground_address ?? '';
            $this->ball_type = $tournament->ball_type ?? 'leather';
            $this->match_type = $tournament->match_type ?? 'limited_overs';
            $this->pitch_type = $tournament->pitch_type ?? 'turf';
            $this->max_overs = $tournament->max_overs ?? 20;
            $this->pairs_count = $tournament->pairs_count ?? 4;
            $this->overs_per_pair = $tournament->overs_per_pair ?? 3;
            $this->start_date = $tournament->start_date?->format('Y-m-d');
            $this->end_date = $tournament->end_date?->format('Y-m-d');
            $this->entry_deadline = $tournament->entry_deadline?->format('Y-m-d\TH:i');
            $this->max_teams = $tournament->max_teams;
            $this->join_mode = $tournament->join_mode ?: 'public';
            $this->entry_fee_amount = $tournament->entry_fee_amount > 0 ? (int) $tournament->entry_fee_amount : null;
            $this->organizer_contact_name = (string) ($tournament->organizer_contact_name ?? '');
            $this->organizer_contact_number = (string) ($tournament->organizer_contact_number ?? '');
            $this->organizer_contact_visibility = $tournament->organizer_contact_visibility ?: 'logged_in';
            $pps = (int) ($tournament->players_per_side ?? 11);
            if (in_array((string) $pps, ['5', '6', '7', '8', '9', '10', '11'], true)) {
                $this->squad_size_option = (string) $pps;
                $this->custom_players_per_side = null;
            } else {
                $this->squad_size_option = 'other';
                $this->custom_players_per_side = $pps;
            }
            return;
        }

        $user = auth()->user();
        if (!$user?->hasRole('organizer') && !$user?->organizerProfile) {
            session()->flash('error', 'Only organizers can create tournaments. Create your organiser profile first.');
            $this->redirect(route('local-cricket.organizer.create'), navigate: true);
            return;
        }
    }

    public function updatedMatchType(string $value): void
    {
        $type = LocalMatchType::tryFrom($value);
        if (!$type) {
            return;
        }

        if ($type === LocalMatchType::BOX_CRICKET) {
            $this->max_overs = 6;
        } elseif ($type === LocalMatchType::LIMITED_OVERS) {
            $this->max_overs = 20;
        } elseif ($type === LocalMatchType::TEST_MATCH || $type === LocalMatchType::THE_HUNDRED) {
            $this->max_overs = null;
        } elseif ($type === LocalMatchType::PAIR_CRICKET) {
            $this->pairs_count = 4;
            $this->overs_per_pair = 3;
            $this->max_overs = 12;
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
        $user = auth()->user();
        if ($this->editingTournament) {
            abort_unless((int) $this->editingTournament->organizer_id === (int) $user?->id, 403, 'Only the tournament organizer can edit this tournament.');
        } else {
            abort_unless($user?->hasRole('organizer') || $user?->organizerProfile, 403, 'Only organizers can create tournaments.');
        }

        $rules = [
            'category' => ['required', Rule::in(array_keys(LocalTournament::CATEGORIES))],
            'name' => ['required', 'string', 'max:150'],
            'organizer_names_input' => ['nullable', 'string', 'max:500'],
            'umpires_input' => ['nullable', 'string', 'max:500'],
            'tournament_rules' => ['nullable', 'string'],
            'prize_first' => ['nullable', 'string', 'max:120'],
            'prize_second' => ['nullable', 'string', 'max:120'],
            'prize_third' => ['nullable', 'string', 'max:120'],
            'stateId' => ['required', 'integer', 'exists:states,id'],
            'cityId' => ['required', 'integer', 'exists:cities,id'],
            'state' => ['required', 'string', 'min:2', 'max:100'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'ground_name' => ['required', 'string', 'min:2', 'max:150'],
            'ground_city' => ['nullable', 'string', 'max:100'],
            'ground_address' => ['nullable', 'string', 'max:500'],
            'ball_type' => ['required', Rule::in(array_keys(LocalTournament::BALL_TYPES))],
            'match_type' => ['required', Rule::in(array_column(LocalMatchType::cases(), 'value'))],
            'pitch_type' => ['required', Rule::in(array_keys(LocalTournament::PITCH_TYPES))],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'entry_deadline' => ['nullable', 'date'],
            'max_teams' => ['nullable', 'integer', 'min:2', 'max:256'],
            'join_mode' => ['nullable', Rule::in(['public', 'invite_only', 'both'])],
            'entry_fee_amount' => ['required', 'integer', 'min:1'],
            'organizer_contact_name' => ['nullable', 'string', 'max:120'],
            'organizer_contact_number' => ['nullable', 'string', 'max:30'],
            'organizer_contact_visibility' => ['nullable', Rule::in(['everyone', 'logged_in', 'hidden'])],
            'squad_size_option' => ['required', Rule::in(['5', '6', '7', '8', '9', '10', '11', 'other'])],
            'custom_players_per_side' => [
                Rule::requiredIf($this->squad_size_option === 'other'),
                'nullable',
                'integer',
                'min:2',
                'max:25',
            ],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:300'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:100'],
        ];

        $messages = [
            'entry_fee_amount.required' => 'Entry fee mandatory hai. Kam se kam ₹1 enter karo.',
            'entry_fee_amount.min' => 'Entry fee kam se kam ₹1 hona chahiye.',
            'banner.max' => 'Banner 300 KB se chota rakho.',
            'banner.image' => 'Banner sirf image file (JPG, PNG ya WebP) hona chahiye.',
            'banner.mimes' => 'Banner sirf JPG, PNG ya WebP format me upload karo.',
        ];

        $type = LocalMatchType::from($this->match_type);
        if ($type === LocalMatchType::BOX_CRICKET) {
            $rules['max_overs'] = ['required', 'integer', 'min:4', 'max:8'];
        } elseif ($type === LocalMatchType::LIMITED_OVERS) {
            $rules['max_overs'] = ['required', 'integer', 'min:5', 'max:50'];
        } elseif ($type === LocalMatchType::PAIR_CRICKET) {
            $rules['pairs_count'] = ['required', 'integer', 'min:2', 'max:6'];
            $rules['overs_per_pair'] = ['required', 'integer', 'min:2', 'max:5'];
        }

        $this->validate($rules, $messages);

        $slug = null;
        if (!$this->editingTournament) {
            $baseSlug = Str::slug($this->name) ?: 'tournament';
            $slug = $baseSlug;
            $counter = 1;
            while (LocalTournament::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
        }

        $bannerPath = $this->banner ? $this->banner->store('tournaments/banners', 'public') : null;
        $logoPath = $this->logo ? $this->logo->store('tournaments/logos', 'public') : null;

        $maxOvers = match ($type) {
            LocalMatchType::TEST_MATCH, LocalMatchType::THE_HUNDRED => null,
            LocalMatchType::PAIR_CRICKET => $this->pairs_count * $this->overs_per_pair,
            default => $this->max_overs,
        };

        $playersPerSide = $this->squad_size_option === 'other'
            ? (int) $this->custom_players_per_side
            : (int) $this->squad_size_option;

        $payload = [
            'name' => $this->name,
            'category' => $this->category,
            'ball_type' => $this->ball_type,
            'match_type' => $this->match_type,
            'pitch_type' => $this->pitch_type,
            'state' => $this->state,
            'city' => $this->city,
            'state_id' => $this->stateId,
            'city_id' => $this->cityId,
            'ground_name' => $this->ground_name,
            'ground_city' => $this->ground_city ?: $this->city,
            'ground_address' => $this->ground_address ?: null,
            'tournament_rules' => $this->tournament_rules ?: null,
            'organizer_names' => $this->parseCommaList($this->organizer_names_input),
            'umpires' => $this->parseCommaList($this->umpires_input),
            'prizes' => array_filter([
                'first' => $this->prize_first ?: null,
                'second' => $this->prize_second ?: null,
                'third' => $this->prize_third ?: null,
            ]) ?: null,
            'start_date' => $this->start_date ?: null,
            'end_date' => $this->end_date ?: null,
            'entry_deadline' => $this->entry_deadline ?: null,
            'max_teams' => $this->max_teams ?: null,
            'join_mode' => $this->join_mode ?: 'public',
            'entry_fee_amount' => max(0, (int) $this->entry_fee_amount),
            'organizer_contact_name' => $this->organizer_contact_name ?: null,
            'organizer_contact_number' => $this->organizer_contact_number ?: null,
            'organizer_contact_visibility' => $this->organizer_contact_visibility ?: 'logged_in',
            'players_per_side' => $playersPerSide,
            'max_overs' => $maxOvers,
            'max_balls' => $type === LocalMatchType::THE_HUNDRED ? 100 : null,
            'pairs_count' => $type === LocalMatchType::PAIR_CRICKET ? $this->pairs_count : null,
            'overs_per_pair' => $type === LocalMatchType::PAIR_CRICKET ? $this->overs_per_pair : null,
        ];

        if ($this->editingTournament) {
            if ($bannerPath) {
                $payload['banner_path'] = $bannerPath;
            }
            if ($logoPath) {
                $payload['logo_path'] = $logoPath;
            }
            $this->editingTournament->update($payload);
            $this->redirectRoute('local-cricket.tournaments.show', ['slug' => $this->editingTournament->slug], navigate: true);
            return;
        }

        $tournament = LocalTournament::create(array_merge($payload, [
            'organizer_id' => auth()->id(),
            'slug' => $slug,
            'banner_path' => $bannerPath,
            'logo_path' => $logoPath,
            'status' => 'upcoming',
        ]));

        $this->redirectRoute('local-cricket.tournaments.show', ['slug' => $tournament->slug], navigate: true);
    }

    private function parseCommaList(string $input): ?array
    {
        $items = array_values(array_filter(array_map('trim', explode(',', $input))));
        return empty($items) ? null : $items;
    }

    public function render()
    {
        return view('livewire.pages.local-tournament-create', [
            'categories' => LocalTournament::CATEGORIES,
            'ballTypes' => LocalTournament::BALL_TYPES,
            'pitchTypes' => LocalTournament::PITCH_TYPES,
            'matchTypes' => LocalMatchType::cases(),
            'limitedPresets' => LocalMatchType::limitedOversPresets(),
        ]);
    }
}
