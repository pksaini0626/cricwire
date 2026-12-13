<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />
    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
        <x-local-cricket-disclaimer :tournamentId="$tournament->id" :reportedUserId="$tournament->organizer_user_id" />
        <div class="flex justify-end">
            <a href="{{ route('local-cricket.report', ['tournament_id' => $tournament->id, 'reported_user_id' => $tournament->organizer_user_id]) }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2 text-xs font-bold text-rose-300 hover:bg-rose-500/20 transition">
                Report Organiser / Fraud
            </a>
        </div>
        {{-- Banner & Header --}}
        <div class="rounded-2xl bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="h-44 sm:h-56 bg-slate-800 relative">
                @if($tournament->banner_path)
                    <img src="{{ asset('storage/' . $tournament->banner_path) }}" class="w-full h-full object-cover" alt="{{ $tournament->name }}">
                @else
                    <div class="w-full h-full bg-gradient-to-r from-slate-900 via-slate-800 to-amber-950/50"></div>
                @endif
                <span class="absolute top-4 right-4 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider
                    {{ $tournament->status === 'live' ? 'bg-emerald-500 text-slate-950' : 'bg-slate-950/90 text-amber-400 border border-slate-700' }}">
                    {{ $tournament->status }}
                </span>
            </div>

            <div class="p-6 flex flex-col sm:flex-row sm:items-end gap-4 -mt-12 relative z-10">
                @if($tournament->logo_path)
                    <img src="{{ asset('storage/' . $tournament->logo_path) }}" class="w-20 h-20 rounded-2xl object-cover border-4 border-slate-900 bg-slate-950" alt="">
                @else
                    <div class="w-20 h-20 rounded-2xl border-4 border-slate-900 bg-slate-950 flex items-center justify-center text-amber-400 font-bold text-2xl">
                        {{ strtoupper(substr($tournament->name, 0, 1)) }}
                    </div>
                @endif
                <div class="flex-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-white">{{ $tournament->name }}</h1>
                    <p class="text-sm text-slate-400 mt-1">
                        {{ $categories[$tournament->category] ?? ucfirst($tournament->category) }} •
                        {{ $matchTypeLabel }}
                        @if($tournament->max_overs) ({{ $tournament->max_overs }} overs) @elseif($tournament->max_balls) ({{ $tournament->max_balls }} balls) @endif
                        • {{ $ballTypes[$tournament->ball_type] ?? $tournament->ball_type }} Ball
                        • {{ $pitchTypes[$tournament->pitch_type] ?? $tournament->pitch_type }} Pitch
                    </p>
                </div>
            </div>

            <div class="px-6 pb-6 grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-slate-800/80 pt-4 text-sm">
                <div>
                    <span class="text-slate-400 block text-xs uppercase">Ground</span>
                    <span class="text-white">{{ $tournament->ground_name ?: 'TBD' }} @if($tournament->ground_city) ({{ $tournament->ground_city }}) @endif</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-xs uppercase">Organisers</span>
                    <span class="text-white">{{ $tournament->organizer?->name }}@if($tournament->organizer_names), {{ implode(', ', $tournament->organizer_names) }}@endif</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-xs uppercase">Umpires</span>
                    <span class="text-white">{{ $tournament->umpires ? implode(', ', $tournament->umpires) : 'TBD' }}</span>
                </div>
            </div>

            @if($tournament->prizes || $tournament->tournament_rules || $tournament->award?->manOfSeries)
                <div class="px-6 pb-6 grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-slate-800/80 pt-4 text-sm">
                    @if($tournament->prizes)
                        <div>
                            <span class="text-amber-400 font-semibold text-xs uppercase block mb-1">Prizes</span>
                            <ul class="space-y-1 text-slate-300">
                                @if(!empty($tournament->prizes['first'])) <li>1st: {{ $tournament->prizes['first'] }}</li> @endif
                                @if(!empty($tournament->prizes['second'])) <li>2nd: {{ $tournament->prizes['second'] }}</li> @endif
                                @if(!empty($tournament->prizes['third'])) <li>3rd: {{ $tournament->prizes['third'] }}</li> @endif
                            </ul>
                        </div>
                    @endif
                    @if($tournament->tournament_rules)
                        <div>
                            <span class="text-amber-400 font-semibold text-xs uppercase block mb-1">Rules</span>
                            <p class="text-slate-300 whitespace-pre-line">{{ $tournament->tournament_rules }}</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Teams Section (STEP 5) --}}
        <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <h2 class="text-xl font-bold text-white">Teams ({{ $tournament->teams->count() }})</h2>
                @if($this->isOrganizer)
                    <form wire:submit="addTeam" class="flex items-center gap-2">
                        <select wire:model="selected_team_id" class="rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white">
                            <option value="">Select team to add...</option>
                            @foreach($availableTeams as $team)
                                <option value="{{ $team->id }}">{{ $team->name }} @if($team->city) ({{ $team->city }}) @endif</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm">
                            Add Team
                        </button>
                    </form>
                @endif
            </div>
            @error('selected_team_id') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

            @if($tournament->teams->isEmpty())
                <p class="text-sm text-slate-400">No teams added to this tournament yet.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($tournament->teams as $team)
                        @php
                            $members = $team->members;
                            $batsmen = $members->filter(fn($m) => $m->user?->playing_role === 'batsman')->count();
                            $bowlers = $members->filter(fn($m) => $m->user?->playing_role === 'bowler')->count();
                            $allRounders = $members->filter(fn($m) => $m->user?->playing_role === 'all_rounder')->count();
                            $keepers = $members->filter(fn($m) => $m->user?->playing_role === 'wicket_keeper')->count();
                        @endphp
                        <div class="rounded-xl bg-slate-950 border border-slate-800 p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="font-bold text-white">{{ $team->name }}</h3>
                                    @if(!$team->pivot->captain_user_id)
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-amber-500/20 text-amber-400 text-[11px] font-semibold">
                                            Captain not assigned
                                        </span>
                                    @endif
                                </div>
                                @if($this->isOrganizer)
                                    <button type="button" wire:click="removeTeam({{ $team->id }})" class="text-xs text-rose-400 hover:text-rose-300">
                                        Remove
                                    </button>
                                @endif
                            </div>

                            <div class="grid grid-cols-4 gap-2 text-center text-xs bg-slate-900 rounded-lg p-2">
                                <div><span class="block text-slate-400">BAT</span><span class="font-bold text-white">{{ $batsmen }}</span></div>
                                <div><span class="block text-slate-400">BOWL</span><span class="font-bold text-white">{{ $bowlers }}</span></div>
                                <div><span class="block text-slate-400">AR</span><span class="font-bold text-white">{{ $allRounders }}</span></div>
                                <div><span class="block text-slate-400">WK</span><span class="font-bold text-white">{{ $keepers }}</span></div>
                            </div>

                            @if($this->isOrganizer)
                                <div class="space-y-2 pt-2 border-t border-slate-800 text-xs">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="text-slate-400 block mb-1">Captain</label>
                                            <select wire:model="teamCaptains.{{ $team->id }}" class="w-full rounded-lg bg-slate-900 border border-slate-700 px-2 py-1.5 text-white">
                                                <option value="">-- None --</option>
                                                @foreach($members as $member)
                                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-slate-400 block mb-1">Vice Captain</label>
                                            <select wire:model="teamViceCaptains.{{ $team->id }}" class="w-full rounded-lg bg-slate-900 border border-slate-700 px-2 py-1.5 text-white">
                                                <option value="">-- None --</option>
                                                @foreach($members as $member)
                                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="text" wire:model="teamCoaches.{{ $team->id }}" placeholder="Coach Name (optional)" class="flex-1 rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-white">
                                        <button type="button" wire:click="updateTeamRoles({{ $team->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold">
                                            Save
                                        </button>
                                    </div>
                                    @error("team_role_{$team->id}") <p class="text-rose-400">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Fixtures Section (STEP 7) --}}
        <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 space-y-5">
            <h2 class="text-xl font-bold text-white">Fixtures & Matches ({{ $tournament->matches->count() }})</h2>

            @if($this->isOrganizer && $tournament->teams->count() >= 2)
                <form wire:submit="createFixture" class="p-4 rounded-xl bg-slate-950 border border-slate-800 space-y-3">
                    <h3 class="text-sm font-semibold text-amber-400">Create Tournament Fixture</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                        <select wire:model="fixture_team_a_id" class="rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-white">
                            <option value="">Team A *</option>
                            @foreach($tournament->teams as $team)
                                <option value="{{ $team->id }}">{{ $team->name }}</option>
                            @endforeach
                        </select>
                        <select wire:model="fixture_team_b_id" class="rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-white">
                            <option value="">Team B *</option>
                            @foreach($tournament->teams as $team)
                                <option value="{{ $team->id }}">{{ $team->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" wire:model="fixture_scorer_1_username" placeholder="Scorer 1 username *" class="rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-white">
                        <input type="text" wire:model="fixture_scorer_2_username" placeholder="Scorer 2 username" class="rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-white">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                        <input type="text" wire:model="fixture_ground_name" placeholder="Ground Name" class="rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-white">
                        <input type="datetime-local" wire:model="fixture_scheduled_at" class="rounded-lg bg-slate-900 border border-slate-700 px-3 py-2 text-white">
                        <button type="submit" class="rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold py-2 px-4">
                            Create Fixture
                        </button>
                    </div>
                    @error('fixture_team_a_id') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                    @error('fixture_team_b_id') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                    @error('fixture_scorer_1_username') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                    @error('fixture_scorer_2_username') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                </form>
            @endif

            @if($tournament->matches->isEmpty())
                <p class="text-sm text-slate-400">No fixtures scheduled yet.</p>
            @else
                <div class="space-y-3">
                    @foreach($tournament->matches as $match)
                        <a href="{{ route('local-cricket.matches.show', $match->id) }}" class="block rounded-xl bg-slate-950 border border-slate-800 hover:border-amber-500/60 p-4 transition">
                            <div class="flex items-center justify-between">
                                <div class="font-bold text-white">
                                    {{ $match->teamA?->name ?? 'TBD' }} <span class="text-amber-400 mx-1">vs</span> {{ $match->teamB?->name ?? 'TBD' }}
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-900 text-emerald-400 border border-slate-700">
                                    {{ $match->status }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1">
                                {{ $match->ground_name ?: 'Ground TBD' }}
                                @if($match->scheduled_at) • {{ $match->scheduled_at->format('d M Y, h:i A') }} @endif
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($this->isOrganizer)
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 mt-6 space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-white">Team Slot Invites</h2>
                    <p class="text-xs text-slate-400">Create team slot names and share invite links with Team Creators.</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="text" wire:model="slotName" placeholder="e.g. Chandigarh Kings" class="flex-1 rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white">
                    <button wire:click="createTeamSlot" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm">
                        + Add Team Slot
                    </button>
                </div>
                @error('slotName') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

                @if ($teamInvites->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($teamInvites as $invite)
                            <div class="rounded-xl bg-slate-950 border border-slate-800 p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-semibold text-white">{{ $invite->team_slot_name }}</span>
                                        <span class="ml-2 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-900 border border-slate-700 text-amber-400 uppercase">
                                            {{ $invite->status }}
                                        </span>
                                        @if ($invite->invitedCreator)
                                            <span class="ml-2 text-xs text-slate-400">Creator: {{ $invite->invitedCreator->name }}</span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <input type="text" readonly value="{{ route('local-cricket.join-team', $invite->invite_token) }}" class="w-48 sm:w-64 rounded-lg bg-slate-900 border border-slate-800 px-2.5 py-1 text-xs text-slate-300">
                                        <button type="button" onclick="navigator.clipboard.writeText('{{ route('local-cricket.join-team', $invite->invite_token) }}')" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-white">
                                            Copy Link
                                        </button>
                                    </div>
                                </div>

                                @if ($invite->status === 'pending')
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="text" wire:model="slotCreatorUsernames.{{ $invite->id }}" placeholder="Search creator captain_username..." class="rounded-lg bg-slate-900 border border-slate-800 px-3 py-1.5 text-xs text-white">
                                        <button wire:click="sendSlotInvite({{ $invite->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30 text-xs font-semibold">
                                            Assign Creator
                                        </button>
                                        @error('slotCreator_' . $invite->id) <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                                    </div>
                                @elseif ($invite->status === 'submitted')
                                    <div class="flex flex-wrap items-center gap-2 pt-1">
                                        <button wire:click="approveSubmittedTeam({{ $invite->id }})" class="px-3.5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold">
                                            Approve Team
                                        </button>
                                        <input type="text" wire:model="rejectionReasons.{{ $invite->id }}" placeholder="Rejection reason (optional)" class="rounded-lg bg-slate-900 border border-slate-800 px-3 py-1.5 text-xs text-white">
                                        <button wire:click="rejectSubmittedTeam({{ $invite->id }})" class="px-3.5 py-1.5 rounded-lg bg-rose-500/20 text-rose-300 hover:bg-rose-500/30 text-xs font-semibold">
                                            Reject
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div class="mt-8 rounded-xl bg-slate-900/60 border border-slate-800 px-4 py-3 text-xs text-slate-400">
            CricWire is a free platform. CricWire does not charge any fees for creating tournaments, teams, or live scoring. Scores and commentary are entered by the Scorer / Organizer. CricWire is not responsible for any incorrect score, wrong player entry, or dispute between teams. In case of dispute, Organizer and teams will resolve it among themselves.
        </div>
    </main>
    <x-footer />
    <x-bottom-nav />
</div>
