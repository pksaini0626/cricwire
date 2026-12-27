<div class="min-h-screen bg-slate-50 text-slate-900 pb-28">
    <main class="max-w-3xl mx-auto px-4 py-6 space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Challenge a Team</h1>
                <p class="text-xs text-slate-400">Step {{ $step }} of 3</p>
            </div>
            <a href="{{ route('local-cricket.landing') }}" class="text-xs text-slate-400 hover:text-slate-900">Cancel</a>
        </div>

        {{-- Progress Bar --}}
        <div class="grid grid-cols-3 gap-2">
            @foreach([1 => 'Your Team & Area', 2 => 'Opponent', 3 => 'Match Details'] as $s => $label)
                <div class="rounded-xl p-2.5 border {{ $step >= $s ? 'bg-amber-500/15 border-amber-500/50 text-amber-300' : 'bg-white border-slate-200 text-slate-500' }}">
                    <div class="text-[10px] font-bold uppercase">Step {{ $s }}</div>
                    <div class="text-xs font-semibold truncate">{{ $label }}</div>
                </div>
            @endforeach
        </div>

        {{-- STEP 1 --}}
        @if($step === 1)
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-5">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold uppercase tracking-wider text-slate-300">Your Team</label>
                        <a href="{{ route('local-cricket.teams.create') }}" class="text-xs text-amber-400 hover:underline">+ Create a New Team</a>
                    </div>

                    @if($eligibleTeams->isEmpty())
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-center space-y-2">
                            <p class="text-xs text-slate-400">You are not part of any team yet.</p>
                            <a href="{{ route('local-cricket.teams.create') }}" class="inline-block px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">
                                Create a New Team
                            </a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach($eligibleTeams as $team)
                                <button type="button" wire:click="$set('challengerTeamId', {{ $team->id }})"
                                        class="text-left p-3 rounded-xl border transition {{ $challengerTeamId === $team->id ? 'bg-amber-500/15 border-amber-500 text-slate-900' : 'bg-slate-100/80 border-slate-200 text-slate-300 hover:border-slate-300' }}">
                                    <div class="text-sm font-bold">{{ $team->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $team->city }}{{ $team->state ? ', ' . $team->state : '' }} • {{ $team->members_count }} players</div>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    @error('challengerTeamId') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-2 pt-3 border-t border-slate-200">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-300">Opponent team kis area ki chahiye? (Target Area)</label>
                    <livewire:components.state-city-selector :stateId="$stateId" :cityId="$cityId" :required="true" />
                    @error('targetState') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                    @error('targetDistrict') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="button" wire:click="nextStep"
                            class="w-full sm:w-auto px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold transition">
                        Next: Choose Opponent →
                    </button>
                </div>
            </section>
        @endif

        {{-- STEP 2 --}}
        @if($step === 2)
            <section class="space-y-4">
                {{-- Open Challenge Card --}}
                <div class="bg-emerald-500/10 border border-emerald-500/40 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-emerald-300">Don't have a specific team in mind?</h3>
                        <p class="text-xs text-slate-300">Post an Open Challenge in {{ $targetDistrict }} and let interested teams come to you.</p>
                    </div>
                    <button type="button" wire:click="chooseOpenChallenge"
                            class="shrink-0 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition">
                        Post an Open Challenge
                    </button>
                </div>

                {{-- Search & Filters --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <input type="text" wire:model.live.debounce.300ms="opponentSearch"
                               placeholder="Search team name..."
                               class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900 focus:border-amber-500 focus:outline-none">
                        <select wire:model.live="sortBy"
                                class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                            <option value="recommended">Sort: Recommended</option>
                            <option value="players">Sort: Most Players</option>
                            <option value="newest">Sort: Newest</option>
                        </select>
                        <select wire:model.live="minPlayers"
                                class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                            <option value="0">All Squad Sizes</option>
                            <option value="7">7+ Players</option>
                            <option value="11">11+ Players</option>
                        </select>
                    </div>

                    @if($opponents->isEmpty())
                        <div class="py-8 text-center space-y-3">
                            <p class="text-sm text-slate-300">No teams found in {{ $targetDistrict }}.</p>
                            <div class="flex flex-wrap justify-center gap-2">
                                <button type="button" wire:click="chooseOpenChallenge"
                                        class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold">
                                    Post Open Challenge
                                </button>
                                <button type="button" wire:click="previousStep"
                                        class="px-4 py-2 rounded-xl bg-slate-800 text-slate-200 text-xs font-semibold">
                                    Change Area
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($opponents as $opp)
                                <div class="rounded-xl bg-slate-100/80 border border-slate-200 p-3.5 flex flex-col justify-between gap-3">
                                    <div>
                                        <div class="text-sm font-bold text-slate-900">{{ $opp->name }}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            {{ $opp->city }} • {{ $opp->members_count }} players
                                        </div>
                                        @if($opp->captain || $opp->creator)
                                            <div class="text-[11px] text-slate-500 mt-0.5">
                                                Lead: {{ $opp->captain?->name ?? $opp->creator?->name }}
                                            </div>
                                        @endif
                                    </div>
                                    <button type="button" wire:click="selectOpponent({{ $opp->id }})"
                                            class="w-full py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                                        Challenge
                                    </button>
                                </div>
                            @endforeach
                        </div>

                        @if($hasMoreOpponents)
                            <div class="text-center pt-2">
                                <button type="button" wire:click="loadMore"
                                        class="px-4 py-2 rounded-xl bg-slate-800 text-xs font-semibold text-slate-200">
                                    Load More
                                </button>
                            </div>
                        @endif
                    @endif

                    @if($stateOpponents->isNotEmpty())
                        <div class="pt-4 border-t border-slate-200 space-y-2.5">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">More teams in {{ $targetState }}</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($stateOpponents as $opp)
                                    <div class="rounded-xl bg-slate-50/40 border border-slate-200 p-3 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="text-xs font-bold text-slate-900">{{ $opp->name }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $opp->city }} • {{ $opp->members_count }} players</div>
                                        </div>
                                        <button type="button" wire:click="selectOpponent({{ $opp->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 text-xs font-bold">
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
                            class="px-5 py-2.5 rounded-xl bg-slate-800 text-slate-200 text-xs font-semibold">
                        ← Back
                    </button>
                </div>
            </section>
        @endif

        {{-- STEP 3 --}}
        @if($step === 3)
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-5">
                @if($selectedChallenger && $selectedChallenger->members_count < $playersPerSide)
                    <div class="rounded-xl bg-amber-500/10 border border-amber-500/40 p-3 text-xs text-amber-300">
                        Note: Your team currently has {{ $selectedChallenger->members_count }} players, which is fewer than {{ $playersPerSide }} per side. You can still send this challenge and add players before the match.
                    </div>
                @endif

                {{-- Date & Time --}}
                <div class="space-y-2">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-300">Match Date & Time</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="setQuickDate('tomorrow')" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs">Tomorrow</button>
                        <button type="button" wire:click="setQuickDate('this_sunday')" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs">This Sunday</button>
                        <button type="button" wire:click="setQuickDate('next_sunday')" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs">Next Sunday</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="date" wire:model="matchDate" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                        <input type="time" wire:model="startTime" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                    </div>
                    @error('matchDate') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                {{-- Format & Overs --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Format / Overs</label>
                        <select wire:model.live="formatChoice" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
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
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Players Per Side</label>
                        <select wire:model="playersPerSide" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                            @foreach([5, 6, 7, 8, 9, 10, 11] as $pps)
                                <option value="{{ $pps }}">{{ $pps }} Players</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Ball Type</label>
                        <select wire:model="ballType" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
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
                            <label class="block text-xs font-semibold text-slate-400 mb-1">Ground Choice</label>
                            <select wire:model.live="groundChoice" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                @foreach($groundChoices as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-400 mb-1">Pitch Type (Optional)</label>
                            <select wire:model="pitchType" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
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
                                <input type="text" wire:model="groundName" placeholder="Ground Name *" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                @error('groundName') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="text" wire:model="groundAddress" placeholder="Ground Address *" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                @error('groundAddress') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Rules --}}
                <div class="space-y-2">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-300">Match Rules</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($rulePresets as $key => $label)
                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs cursor-pointer">
                                <input type="checkbox" value="{{ $key }}" wire:model="rules" class="rounded text-amber-500">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <textarea wire:model="rulesNote" rows="2" placeholder="Optional rules or match notes..."
                              class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900"></textarea>
                </div>

                {{-- Contact --}}
                <div class="space-y-2 pt-3 border-t border-slate-200">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-300">Contact Details</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <input type="text" wire:model="contactName" placeholder="Contact Name *" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                            @error('contactName') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="text" wire:model="contactNumber" placeholder="Mobile / WhatsApp Number *" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                            @error('contactNumber') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-400">
                        Your number will be shared only with the other team's captain, creator, or vice-captain if they counter, show interest in your open challenge, or accept.
                    </p>
                </div>

                {{-- Optional Tentative Squad --}}
                @if($squadMembers->isNotEmpty())
                    <div class="space-y-2 pt-3 border-t border-slate-200">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold uppercase tracking-wider text-slate-300">Tentative Squad (Optional)</label>
                            <span class="text-[11px] text-slate-400">
                                Playing: {{ count($tentativePlayingIds) }}/{{ $playersPerSide }} • Extras: {{ count($tentativeExtraIds) }}/2
                            </span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-48 overflow-y-auto">
                            @foreach($squadMembers as $member)
                                @php
                                    $isPlaying = in_array($member->id, $tentativePlayingIds, true);
                                    $isExtra = in_array($member->id, $tentativeExtraIds, true);
                                @endphp
                                <button type="button" wire:click="toggleTentativePlayer({{ $member->id }})"
                                        class="text-left px-2.5 py-2 rounded-lg border text-xs transition {{ $isPlaying ? 'bg-emerald-500/20 border-emerald-500 text-emerald-200' : ($isExtra ? 'bg-amber-500/20 border-amber-500 text-amber-200' : 'bg-slate-50 border-slate-200 text-slate-300') }}">
                                    <div class="font-semibold truncate">{{ $member->player_name }}</div>
                                    <div class="text-[10px] opacity-75">{{ $isPlaying ? 'Playing' : ($isExtra ? 'Extra' : 'Tap to select') }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Review Summary --}}
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1.5 text-xs">
                    <div class="font-bold text-amber-400 uppercase text-[11px]">Review Summary</div>
                    <div><strong>Match:</strong> {{ $selectedChallenger?->name }} vs {{ $mode === 'open' ? "Open Challenge ({$targetDistrict})" : $selectedOpponent?->name }}</div>
                    <div><strong>When:</strong> {{ $matchDate }} at {{ $startTime }}</div>
                    <div><strong>Format:</strong> {{ $overs ? $overs . ' Overs' : ucfirst(str_replace('_', ' ', $matchType)) }} • {{ $playersPerSide }}v{{ $playersPerSide }} • {{ ucfirst($ballType) }} Ball</div>
                    <div><strong>Ground:</strong> {{ $groundChoices[$groundChoice] ?? $groundChoice }}</div>
                </div>

                <div class="flex flex-col sm:flex-row sm:justify-between gap-3 pt-2">
                    <button type="button" wire:click="previousStep"
                            class="px-5 py-3 rounded-xl bg-slate-800 text-slate-200 text-xs font-semibold">
                        ← Back
                    </button>
                    <button type="button" wire:click="submit"
                            class="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold transition">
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
</div>
