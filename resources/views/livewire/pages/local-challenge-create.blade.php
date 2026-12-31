<div class="min-h-screen bg-slate-50 text-slate-900 pb-28 relative overflow-x-clip">
    <x-header />
    {{-- Soft Day-Light Tint Washes --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full bg-emerald-400/15 blur-3xl"></div>
        <div class="absolute top-1/4 -right-24 w-80 h-80 rounded-full bg-amber-400/15 blur-3xl"></div>
        <div class="absolute bottom-0 left-1/3 w-96 h-64 rounded-full bg-sky-400/10 blur-3xl"></div>
    </div>

    <main class="relative z-10 max-w-3xl mx-auto px-3.5 sm:px-5 py-5 sm:py-8 space-y-5">
        {{-- Arena Top Bar --}}
        <div class="flex items-start justify-between gap-3">
            <div class="space-y-1.5 min-w-0">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/35 text-[10px] font-black uppercase tracking-[0.16em] text-amber-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                    Challenge Ground
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 leading-tight">
                    Challenge a Team
                </h1>
                <p class="text-xs text-slate-600 font-medium">
                    Step <span class="text-slate-900 font-bold tabular-nums">{{ $step }}</span> of 3
                    <span class="mx-1.5 text-slate-600">•</span>
                    @if($step === 1)
                        Lock your squad &amp; battle area
                    @elseif($step === 2)
                        Pick your opponent
                    @else
                        Set match rules &amp; throw the gauntlet
                    @endif
                </p>
            </div>
            <a href="{{ route('local-cricket.landing') }}"
               class="shrink-0 inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:border-slate-400 transition">
                Cancel
            </a>
        </div>

        {{-- Arena Progress Bar --}}
        <div class="grid grid-cols-3 gap-2">
            @foreach([1 => 'Your Team & Area', 2 => 'Opponent', 3 => 'Match Details'] as $s => $label)
                @php
                    $isCurrent = $step === $s;
                    $isDone = $step > $s;
                @endphp
                <div class="relative rounded-xl p-2.5 sm:p-3 border transition-all {{ $isCurrent ? 'bg-amber-50 border-amber-300 text-amber-800 shadow-sm' : ($isDone ? 'bg-emerald-50 border-emerald-300 text-emerald-700' : 'bg-white border-slate-200 text-slate-500 shadow-sm') }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] font-black uppercase tracking-wider">Step {{ $s }}</span>
                        @if($isDone)
                            <span class="text-[10px] font-bold text-emerald-700">✓</span>
                        @elseif($isCurrent)
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                        @endif
                    </div>
                    <div class="text-[11px] sm:text-xs font-bold truncate mt-0.5 {{ $isCurrent ? 'text-slate-900' : ($isDone ? 'text-emerald-800' : 'text-slate-500') }}">
                        {{ $label }}
                    </div>
                </div>
            @endforeach
        </div>

        {{-- STEP 1 --}}
        @if($step === 1)
            <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 space-y-5 shadow-sm">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-[11px] font-black uppercase tracking-[0.14em] text-amber-700">Your Team</label>
                        <a href="{{ route('local-cricket.teams.create') }}"
                           class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:text-emerald-700 hover:underline transition">
                            + Create a New Team
                        </a>
                    </div>

                    @if($eligibleTeams->isEmpty())
                        <div class="rounded-2xl bg-slate-50 border border-dashed border-slate-300 p-6 text-center space-y-3">
                            <p class="text-sm font-semibold text-slate-700">No squad on your roster yet</p>
                            <p class="text-xs text-slate-600">You are not part of any team yet.</p>
                            <a href="{{ route('local-cricket.teams.create') }}"
                               class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wide shadow-lg shadow-amber-500/20 transition">
                                Create a New Team
                            </a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach($eligibleTeams as $team)
                                <button type="button" wire:click="$set('challengerTeamId', {{ $team->id }})"
                                        class="group text-left p-3.5 rounded-xl border transition-all active:scale-[0.99] {{ $challengerTeamId === $team->id ? 'bg-gradient-to-br from-amber-50 via-amber-50 to-white border-amber-400 shadow-sm text-slate-900' : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300' }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="text-sm font-extrabold leading-snug {{ $challengerTeamId === $team->id ? 'text-slate-900' : 'text-slate-900' }}">
                                            {{ $team->name }}
                                        </div>
                                        <span class="shrink-0 w-4 h-4 rounded-full border flex items-center justify-center mt-0.5 {{ $challengerTeamId === $team->id ? 'border-amber-400 bg-amber-400' : 'border-slate-300 bg-transparent' }}">
                                            @if($challengerTeamId === $team->id)
                                                <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="text-[11px] mt-1.5 {{ $challengerTeamId === $team->id ? 'text-amber-700/80' : 'text-slate-600' }}">
                                        {{ $team->city }}{{ $team->state ? ', ' . $team->state : '' }}
                                        <span class="mx-1 text-slate-600">•</span>
                                        <span class="font-semibold">{{ $team->members_count }} players</span>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    @error('challengerTeamId') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-2.5 pt-4 border-t border-slate-200">
                    <label class="block text-[11px] font-black uppercase tracking-[0.14em] text-amber-700">
                        Find teams from this area (Target Area)
                    </label>
                    <div class="rounded-xl bg-white border border-slate-200 p-3 text-slate-900">
                        <livewire:components.state-city-selector :stateId="$stateId" :cityId="$cityId" :required="true" />
                    </div>
                    @error('targetState') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    @error('targetDistrict') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="button" wire:click="nextStep"
                            class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-amber-300 text-slate-950 text-sm font-black uppercase tracking-wide shadow-lg shadow-amber-500/20 active:scale-[0.99] transition">
                        Next: Choose Opponent →
                    </button>
                </div>
            </section>
        @endif

        {{-- STEP 2 --}}
        @if($step === 2)
            <section class="space-y-4">
                {{-- Open Challenge Broadcast Card --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-50 via-emerald-50 to-emerald-50 border border-emerald-500/45 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3.5 shadow-sm shadow-sm">
                    <div class="space-y-1">
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-emerald-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Open Ground Call
                        </span>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Don't have a specific team in mind?</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Post an Open Challenge in <span class="text-emerald-700 font-bold">{{ $targetDistrict }}</span> and let interested teams come to you.
                        </p>
                    </div>
                    <button type="button" wire:click="chooseOpenChallenge"
                            class="w-full sm:w-auto shrink-0 px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wide shadow-lg shadow-emerald-500/20 active:scale-[0.99] transition">
                        Post an Open Challenge
                    </button>
                </div>

                {{-- Search & Filters --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 space-y-4 shadow-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <input type="text" wire:model.live.debounce.300ms="opponentSearch"
                               placeholder="Search team name..."
                               class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-amber-400 focus:ring-1 focus:ring-amber-400/40 focus:outline-none">
                        <select wire:model.live="sortBy"
                                class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none">
                            <option value="recommended">Sort: Recommended</option>
                            <option value="players">Sort: Most Players</option>
                            <option value="newest">Sort: Newest</option>
                        </select>
                        <select wire:model.live="minPlayers"
                                class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none">
                            <option value="0">All Squad Sizes</option>
                            @foreach(range(5, 11) as $size)
                                <option value="{{ $size }}">{{ $size }}+ Players</option>
                            @endforeach
                        </select>
                    </div>

                    @if($opponents->isEmpty())
                        <div class="py-10 px-4 text-center space-y-3 rounded-xl bg-slate-50 border border-dashed border-slate-200">
                            <p class="text-sm font-bold text-slate-700">No teams found in {{ $targetDistrict }}.</p>
                            <div class="flex flex-wrap justify-center gap-2.5">
                                <button type="button" wire:click="chooseOpenChallenge"
                                        class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wide transition">
                                    Post Open Challenge
                                </button>
                                <button type="button" wire:click="previousStep"
                                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-xs font-bold transition">
                                    Change Area
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($opponents as $opp)
                                <div class="rounded-xl bg-gradient-to-b from-slate-50 to-white border border-slate-200 hover:border-amber-500/40 p-4 flex flex-col justify-between gap-3.5 transition">
                                    <div class="space-y-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="text-sm font-extrabold text-slate-900 leading-snug">{{ $opp->name }}</div>
                                            <span class="shrink-0 px-2 py-0.5 rounded-md bg-slate-100 border border-slate-300 text-[10px] font-bold text-slate-600 tabular-nums">
                                                {{ $opp->members_count }}P
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-slate-600">
                                            {{ $opp->city }} • {{ $opp->members_count }} players
                                        </div>
                                        @if($opp->captain || $opp->creator)
                                            <div class="text-[11px] text-amber-700/80 font-medium">
                                                Lead: {{ $opp->captain?->name ?? $opp->creator?->name }}
                                            </div>
                                        @endif
                                    </div>
                                    <button type="button" wire:click="selectOpponent({{ $opp->id }})"
                                            class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wide shadow-md shadow-amber-500/15 active:scale-[0.99] transition">
                                        Challenge
                                    </button>
                                </div>
                            @endforeach
                        </div>

                        @if($hasMoreOpponents)
                            <div class="text-center pt-1">
                                <button type="button" wire:click="loadMore"
                                        class="px-5 py-2.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-xs font-bold text-slate-700 transition">
                                    Load More
                                </button>
                            </div>
                        @endif
                    @endif

                    @if($stateOpponents->isNotEmpty())
                        <div class="pt-4 border-t border-slate-200 space-y-2.5">
                            <h4 class="text-[11px] font-black uppercase tracking-[0.14em] text-slate-600">More teams in {{ $targetState }}</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($stateOpponents as $opp)
                                    <div class="rounded-xl bg-white border border-slate-200 p-3 flex items-center justify-between gap-2.5">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-900 truncate">{{ $opp->name }}</div>
                                            <div class="text-[11px] text-slate-600">{{ $opp->city }} • {{ $opp->members_count }} players</div>
                                        </div>
                                        <button type="button" wire:click="selectOpponent({{ $opp->id }})"
                                                class="shrink-0 px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-[11px] font-black uppercase tracking-wide transition">
                                            Challenge
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex justify-between">
                    <button type="button" wire:click="previousStep"
                            class="px-5 py-3 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold transition">
                        ← Back
                    </button>
                </div>
            </section>
        @endif

        {{-- STEP 3 --}}
        @if($step === 3)
            <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 space-y-5 shadow-sm">
                @if($selectedChallenger && $selectedChallenger->members_count < $playersPerSide)
                    <div class="rounded-xl bg-amber-500/10 border border-amber-500/40 p-3.5 text-xs text-amber-700 leading-relaxed">
                        Note: Your team currently has {{ $selectedChallenger->members_count }} players, which is fewer than {{ $playersPerSide }} per side. You can still send this challenge and add players before the match.
                    </div>
                @endif

                {{-- Date & Time --}}
                <div class="space-y-2.5">
                    <label class="block text-[11px] font-black uppercase tracking-[0.14em] text-amber-700">Match Date &amp; Time</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="setQuickDate('tomorrow')"
                                class="px-3.5 py-1.5 rounded-lg bg-white hover:bg-amber-500 hover:text-slate-950 border border-slate-300 hover:border-amber-400 text-xs font-semibold text-slate-700 shadow-sm transition">
                            Tomorrow
                        </button>
                        <button type="button" wire:click="setQuickDate('this_sunday')"
                                class="px-3.5 py-1.5 rounded-lg bg-white hover:bg-amber-500 hover:text-slate-950 border border-slate-300 hover:border-amber-400 text-xs font-semibold text-slate-700 shadow-sm transition">
                            This Sunday
                        </button>
                        <button type="button" wire:click="setQuickDate('next_sunday')"
                                class="px-3.5 py-1.5 rounded-lg bg-white hover:bg-amber-500 hover:text-slate-950 border border-slate-300 hover:border-amber-400 text-xs font-semibold text-slate-700 shadow-sm transition">
                            Next Sunday
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-slate-100 p-1 border border-slate-200 mb-3">
                        <button type="button"
                                wire:click="$set('scheduleMode', 'instant')"
                                class="py-2 px-3 rounded-lg text-xs font-bold text-center transition {{ $scheduleMode === 'instant' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                            Instant Match
                        </button>
                        <button type="button"
                                wire:click="$set('scheduleMode', 'schedule')"
                                class="py-2 px-3 rounded-lg text-xs font-bold text-center transition {{ $scheduleMode === 'schedule' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                            Schedule
                        </button>
                    </div>

                    @if($scheduleMode === 'instant')
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs text-emerald-800 font-medium">
                            Instant challenge starts right away and can be accepted within the next <strong>24 hours</strong>.
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="date" wire:model="matchDate"
                                   min="{{ now(config('app.timezone'))->format('Y-m-d') }}"
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none [color-scheme:light]">
                            <input type="time" wire:model="startTime"
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none [color-scheme:light]">
                        </div>
                    @endif
                    @error('matchDate') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                {{-- Format & Overs --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Format / Overs</label>
                        <select wire:model.live="formatChoice"
                                class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none">
                            <option value="limited_5">5 Overs</option>
                            <option value="limited_7">7 Overs</option>
                            <option value="limited_10">10 Overs</option>
                            <option value="limited_15">15 Overs</option>
                            <option value="limited_20">20 Overs (T20)</option>
                            <option value="box_cricket">Box Cricket (6 Overs)</option>
                            <option value="the_hundred">The Hundred (100 Balls)</option>
                            <option value="test_match">Test Match</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Players Per Side</label>
                        <select wire:model="playersPerSide"
                                class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none">
                            @foreach([5, 6, 7, 8, 9, 10, 11] as $pps)
                                <option value="{{ $pps }}">{{ $pps }} Players</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Ball Type</label>
                        <select wire:model="ballType"
                                class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none">
                            @foreach($ballTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Ground & Pitch --}}
                <div class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Ground Choice</label>
                            <select wire:model.live="groundChoice"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none">
                                @foreach($groundChoices as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Pitch Type (Optional)</label>
                            <select wire:model="pitchType"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs text-slate-900 focus:border-amber-400 focus:outline-none">
                                <option value="">Any / Not decided</option>
                                @foreach($pitchTypes as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if($groundChoice === \App\Models\TeamChallenge::GROUND_WE_HAVE)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <input type="text" wire:model="groundName" placeholder="Ground Name *"
                                       class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-amber-400 focus:outline-none">
                                @error('groundName') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="text" wire:model="groundAddress" placeholder="Ground Address *"
                                       class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-amber-400 focus:outline-none">
                                @error('groundAddress') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Rules --}}
                <div class="space-y-2.5">
                    <label class="block text-[11px] font-black uppercase tracking-[0.14em] text-amber-700">Match Rules</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($rulePresets as $key => $label)
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 hover:border-amber-500/50 text-xs font-medium text-slate-700 cursor-pointer transition">
                                <input type="checkbox" value="{{ $key }}" wire:model="rules"
                                       class="rounded border-slate-300 bg-white text-amber-700 focus:ring-amber-500/40">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <textarea wire:model="rulesNote" rows="2" placeholder="Optional rules or match notes..."
                              class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-amber-400 focus:outline-none"></textarea>
                </div>

                {{-- Contact --}}
                <div class="space-y-2.5 pt-4 border-t border-slate-200">
                    <label class="block text-[11px] font-black uppercase tracking-[0.14em] text-amber-700">Contact Details</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <input type="text" wire:model="contactName" placeholder="Contact Name *"
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-amber-400 focus:outline-none">
                            @error('contactName') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="text" wire:model="contactNumber" placeholder="Mobile / WhatsApp Number *"
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-amber-400 focus:outline-none">
                            @error('contactNumber') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        Your number will be shared only with the other team's captain, creator, or vice-captain if they counter, show interest in your open challenge, or accept.
                    </p>
                </div>

                {{-- Optional Tentative Squad --}}
                @if($squadMembers->isNotEmpty())
                    <div class="space-y-2.5 pt-4 border-t border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-[11px] font-black uppercase tracking-[0.14em] text-amber-700">Tentative Squad (Optional)</label>
                            <span class="text-[11px] font-semibold text-slate-600 tabular-nums">
                                Playing: <span class="text-emerald-700">{{ count($tentativePlayingIds) }}/{{ $playersPerSide }}</span>
                                <span class="mx-1 text-slate-600">•</span>
                                Extras: <span class="text-amber-700">{{ count($tentativeExtraIds) }}/2</span>
                            </span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-52 overflow-y-auto pr-1">
                            @foreach($squadMembers as $member)
                                @php
                                    $isPlaying = in_array($member->id, $tentativePlayingIds, true);
                                    $isExtra = in_array($member->id, $tentativeExtraIds, true);
                                @endphp
                                <button type="button" wire:click="toggleTentativePlayer({{ $member->id }})"
                                        class="text-left px-3 py-2.5 rounded-xl border text-xs transition active:scale-[0.98] {{ $isPlaying ? 'bg-emerald-500/20 border-emerald-400 text-emerald-800 shadow-sm' : ($isExtra ? 'bg-amber-500/20 border-amber-400 text-amber-800' : 'bg-slate-50 border-slate-200 text-slate-600 hover:border-slate-300') }}">
                                    <div class="font-bold truncate">{{ $member->player_name }}</div>
                                    <div class="text-[10px] font-semibold mt-0.5 {{ $isPlaying ? 'text-emerald-700' : ($isExtra ? 'text-amber-700' : 'text-slate-500') }}">
                                        {{ $isPlaying ? 'Playing' : ($isExtra ? 'Extra' : 'Tap to select') }}
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Arena Match Ticket / Review Summary --}}
                <div class="rounded-2xl bg-gradient-to-br from-slate-50 via-white to-white border border-amber-500/35 p-4 sm:p-5 space-y-2 text-xs shadow-sm">
                    <div class="flex items-center justify-between gap-2 pb-1 border-b border-slate-200">
                        <span class="font-black text-amber-700 uppercase tracking-[0.14em] text-[10px]">Review Summary</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Ready</span>
                    </div>
                    <div class="text-slate-700"><strong class="text-slate-600 font-semibold">Match:</strong> <span class="font-bold text-slate-900">{{ $selectedChallenger?->name }}</span> <span class="text-amber-700 font-black px-1">VS</span> <span class="font-bold text-slate-900">{{ $mode === 'open' ? "Open Challenge ({$targetDistrict})" : $selectedOpponent?->name }}</span></div>
                    <div class="text-slate-700"><strong class="text-slate-600 font-semibold">When:</strong> {{ $matchDate }} at {{ $startTime }}</div>
                    <div class="text-slate-700"><strong class="text-slate-600 font-semibold">Format:</strong> {{ $overs ? $overs . ' Overs' : ucfirst(str_replace('_', ' ', $matchType)) }} • {{ $playersPerSide }}v{{ $playersPerSide }} • {{ ucfirst($ballType) }} Ball</div>
                    <div class="text-slate-700"><strong class="text-slate-600 font-semibold">Ground:</strong> {{ $groundChoices[$groundChoice] ?? $groundChoice }}</div>
                </div>

                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-300 p-3.5 text-xs text-rose-800 space-y-1">
                        <div class="font-bold">Please fix these fields before continuing:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-2.5 pt-2">
                    <button type="button" wire:click="previousStep"
                            class="w-full sm:w-auto px-5 py-3.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold transition">
                        ← Back
                    </button>
                    <button type="button" wire:click="submit"
                            class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-amber-300 text-slate-950 text-sm font-black uppercase tracking-wide shadow-lg shadow-amber-500/25 active:scale-[0.99] transition">
                        @if(!$isLeadership)
                            Submit for Captain Approval
                        @elseif($mode === 'open')
                            Post Open Challenge
                        @else
                            Send Challenge
                        @endif
                    </button>
                </div>
            </section>
        @endif
    </main>

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', () => {
                const firstErr = document.querySelector('.text-rose-600');
                if (firstErr && firstErr.offsetParent !== null) {
                    firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    const container = firstErr.closest('div');
                    const field = container ? container.querySelector('input, select, textarea') : null;
                    if (field) field.focus({ preventScroll: true });
                }
            });
        });
    </script>
</div>
