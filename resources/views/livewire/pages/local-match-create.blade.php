<div class="min-h-screen bg-slate-50 text-slate-900 pb-28 relative overflow-x-clip">
    {{-- Soft Day-Light Tint Washes --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full bg-emerald-400/15 blur-3xl"></div>
        <div class="absolute top-1/4 -right-24 w-80 h-80 rounded-full bg-amber-400/15 blur-3xl"></div>
    </div>

    <main class="relative z-10 max-w-3xl mx-auto px-3.5 sm:px-5 py-4 sm:py-7 space-y-4 sm:space-y-5">
        {{-- Top Banner Section with Local Cricket Feel --}}
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 text-white p-5 sm:p-6 shadow-md border border-emerald-700/40">
            {{-- Subtle Local Cricket Ground / Pitch SVG Pattern --}}
            <svg class="pointer-events-none absolute right-0 top-0 h-full w-48 sm:w-64 text-emerald-400/10" viewBox="0 0 200 160" fill="none" aria-hidden="true">
                <circle cx="150" cy="80" r="68" stroke="currentColor" stroke-width="2" stroke-dasharray="6 4"/>
                <rect x="138" y="45" width="24" height="70" rx="3" stroke="currentColor" stroke-width="2"/>
                <line x1="138" y1="58" x2="162" y2="58" stroke="currentColor" stroke-width="1.5"/>
                <line x1="138" y1="102" x2="162" y2="102" stroke="currentColor" stroke-width="1.5"/>
                <circle cx="52" cy="116" r="14" stroke="currentColor" stroke-width="2"/>
            </svg>

            <div class="relative z-10 flex items-start justify-between gap-3">
                <div class="space-y-2 max-w-xl">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/35 text-[10px] font-black uppercase tracking-[0.16em] text-amber-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                        Open Match
                    </span>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight leading-snug text-white">
                        Create Team. Create Match. Share the Link to Opponents.
                    </h1>
                    <p class="text-xs text-emerald-100/90 leading-relaxed">
                        Publish an Open Match for your team and share the public link. Interested captains can challenge you directly.
                    </p>
                </div>
                <a href="{{ route('local-cricket.landing') }}"
                   class="shrink-0 inline-flex items-center px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-semibold text-white transition">
                    Cancel
                </a>
            </div>
        </section>

        {{-- Step Pagination Below Banner --}}
        <div class="grid grid-cols-3 gap-2">
            @foreach([1 => 'Your Team', 2 => 'Match Details', 3 => 'Go Live'] as $s => $label)
                @php
                    $isCurrent = $step === $s && !$publishedChallenge;
                    $isDone = $step > $s || ($publishedChallenge !== null);
                @endphp
                <div class="rounded-xl p-2.5 sm:p-3 border transition-all {{ $isCurrent ? 'bg-amber-50 border-amber-400 text-amber-900 shadow-sm' : ($isDone ? 'bg-emerald-50 border-emerald-300 text-emerald-800 shadow-sm' : 'bg-white border-slate-200 text-slate-500 shadow-sm') }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] font-black uppercase tracking-wider">Step {{ $s }}</span>
                        @if($isDone)
                            <span class="text-[11px] font-bold text-emerald-700">✓</span>
                        @elseif($isCurrent)
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        @endif
                    </div>
                    <div class="text-[11px] sm:text-xs font-bold truncate mt-0.5 {{ $isCurrent ? 'text-slate-900' : ($isDone ? 'text-emerald-900' : 'text-slate-500') }}">
                        {{ $label }}
                    </div>
                </div>
            @endforeach
        </div>

        {{-- STEP 1: SELECT YOUR TEAM --}}
        @if($step === 1)
            <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 space-y-5 shadow-sm">
                @if($createAgainNotice)
                    <div class="rounded-xl bg-amber-50 border border-amber-300 p-3.5 text-xs font-semibold text-amber-900">
                        {{ $createAgainNotice }}
                    </div>
                @endif
                @if($eligibleTeams->isEmpty())
                    <div class="rounded-2xl bg-slate-50 border border-dashed border-slate-300 p-6 sm:p-8 text-center space-y-3.5">
                        <div class="mx-auto w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h2 class="text-base sm:text-lg font-extrabold text-slate-900">You don't have any team</h2>
                            <p class="text-xs text-slate-600 max-w-sm mx-auto">
                                Create your own team first to host an Open Match. Only teams you created or captain can host matches.
                            </p>
                        </div>
                        <button type="button" wire:click="goToCreateTeam"
                                class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide shadow-md shadow-emerald-600/20 active:scale-[0.99] transition">
                            Create a team for free
                        </button>
                    </div>
                @else
                    <div class="space-y-2.5">
                        <label for="open-match-team-select" class="block text-[11px] font-black uppercase tracking-[0.14em] text-amber-700">
                            Select Your Team
                        </label>
                        <div class="flex items-center gap-2">
                            <select id="open-match-team-select" wire:model.live="selectedTeamId"
                                    class="flex-1 min-w-0 rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-3 text-sm font-semibold text-slate-900 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/30 focus:outline-none">
                                @foreach($eligibleTeams as $team)
                                    @php
                                        $uid = (int) auth()->id();
                                        $isCreator = (int) ($team->created_by_user_id ?? 0) === $uid
                                            || (int) ($team->created_by ?? 0) === $uid
                                            || (int) ($team->admin_user_id ?? 0) === $uid;
                                        $roleTag = $isCreator ? 'Created by you' : 'Captain';
                                    @endphp
                                    <option value="{{ $team->id }}">
                                        {{ $team->name }} ({{ $roleTag }})
                                    </option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="openCreateTeamModal"
                                    title="Create New Team"
                                    aria-label="Create New Team"
                                    class="shrink-0 w-11 h-11 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 text-emerald-700 text-xl font-bold flex items-center justify-center transition active:scale-95">
                                +
                            </button>
                        </div>
                        @error('selectedTeamId')
                            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-slate-500">
                            Showing only teams you created or captain.
                        </p>
                    </div>

                    @if($selectedTeam)
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 flex items-center gap-3">
                            @if($selectedTeam->logo_path)
                                <img src="{{ asset('storage/' . $selectedTeam->logo_path) }}" alt="{{ $selectedTeam->name }}"
                                     class="w-11 h-11 rounded-xl object-cover border border-slate-200 bg-white shrink-0">
                            @else
                                <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-800 font-extrabold text-sm flex items-center justify-center shrink-0">
                                    {{ strtoupper(mb_substr(trim($selectedTeam->name), 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-extrabold text-slate-900 truncate">{{ $selectedTeam->name }}</div>
                                <div class="text-xs text-slate-600 truncate">
                                    {{ $selectedTeam->city ?: 'City not set' }}{{ $selectedTeam->state ? ', ' . $selectedTeam->state : '' }}
                                    <span class="mx-1">•</span>
                                    {{ $selectedTeam->members_count ?? 0 }} players
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="pt-2 flex justify-end">
                        <button type="button" wire:click="nextStep"
                                class="w-full sm:w-auto px-7 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wide shadow-md shadow-amber-500/20 active:scale-[0.99] transition">
                            Next: Match Details →
                        </button>
                    </div>
                @endif
            </section>
        @endif

        {{-- STEP 2: MATCH DETAILS --}}
        @if($step === 2)
            <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 space-y-5 shadow-sm">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">
                            {{ $editingChallengeId ? 'Edit Open Match' : 'Match Details' }}
                        </h2>
                        <p class="text-xs text-slate-600">
                            Hosting for <span class="font-bold text-emerald-700">{{ $selectedTeam?->name }}</span>
                            @if($editingChallengeId)
                                <span class="text-slate-500"> (Team locked)</span>
                            @endif
                        </p>
                    </div>
                </div>

                @if($editBlockedMessage)
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 space-y-2">
                        <div class="font-bold">{{ $editBlockedMessage }}</div>
                        <a href="{{ route('local-cricket.challenges.my', ['tab' => 'open_matches']) }}"
                           class="inline-block rounded-lg bg-white border border-rose-300 px-3 py-1.5 font-bold text-rose-700">
                            ← Back to My Open Matches
                        </a>
                    </div>
                @endif

                @error('status')
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs font-semibold text-rose-700">{{ $message }}</div>
                @enderror

                {{-- Schedule Mode Toggle: Start Now / Schedule for Later --}}
                <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-slate-100 p-1 border border-slate-200">
                    <button type="button"
                            wire:click="$set('scheduleMode', 'now')"
                            class="py-2.5 px-3 rounded-lg text-xs sm:text-sm font-bold text-center transition {{ $scheduleMode === 'now' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        Start Now
                    </button>
                    <button type="button"
                            wire:click="$set('scheduleMode', 'later')"
                            class="py-2.5 px-3 rounded-lg text-xs sm:text-sm font-bold text-center transition {{ $scheduleMode === 'later' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        Schedule for Later
                    </button>
                </div>

                @if($scheduleMode === 'later')
                    {{-- Date & Time --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="match-date" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Match Date *</label>
                            <input id="match-date" type="date" wire:model.live="matchDate"
                                   min="{{ now(config('app.timezone'))->format('Y-m-d') }}"
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-emerald-500 focus:outline-none [color-scheme:light]">
                            @error('matchDate') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="start-time" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Match Time *</label>
                            <input id="start-time" type="time" wire:model.live="startTime"
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-emerald-500 focus:outline-none [color-scheme:light]">
                            @error('startTime') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif

                {{-- Expiry Notice --}}
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900 space-y-1">
                    <div class="font-bold">This Open Match will stay live until 24 hours before the match, or until an opponent is accepted.</div>
                    @if($calculatedExpiry)
                        <div class="text-[11px] text-amber-800">
                            Auto-expires on: <span class="font-bold">{{ $calculatedExpiry->format('d M Y, h:i A') }}</span>
                        </div>
                    @endif
                </div>

                {{-- State & City --}}
                <div class="space-y-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">State &amp; City *</label>
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                        <livewire:components.state-city-selector :stateId="$stateId" :cityId="$cityId" :required="true" />
                    </div>
                    @error('targetState') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    @error('targetDistrict') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                {{-- Ground Name --}}
                <div>
                    <label for="ground-name" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Ground Name *</label>
                    <input id="ground-name" type="text" wire:model="groundName" placeholder="e.g. Lajpat Nagar Cricket Stadium"
                           class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none">
                    @error('groundName') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Ball Type, Overs, Players Per Side --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div>
                        <label for="ball-type" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Ball Type *</label>
                        <select id="ball-type" wire:model="ballType"
                                class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                            @foreach($ballTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('ballType') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="overs" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Overs *</label>
                        <select id="overs" wire:model="overs"
                                class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                            @foreach($oversOptions as $ov)
                                <option value="{{ $ov }}">{{ $ov }} Overs</option>
                            @endforeach
                        </select>
                        @error('overs') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="players-per-side" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Players Per Side *</label>
                        <select id="players-per-side" wire:model="playersPerSide"
                                class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                            @foreach($playersPerSideOptions as $pps)
                                <option value="{{ $pps }}">{{ $pps }} Players</option>
                            @endforeach
                        </select>
                        @error('playersPerSide') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Match Fees & Prize --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="match-fee" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Match Fees (Optional)</label>
                        <input id="match-fee" type="text" wire:model="matchFee" placeholder="e.g. ₹500 per team or Free"
                               class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none">
                        @error('matchFee') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prize" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Prize (Optional)</label>
                        <input id="prize" type="text" wire:model="prize" placeholder="e.g. Winner Trophy + ₹2,000"
                               class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none">
                        @error('prize') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Rules or Notes --}}
                <div>
                    <label for="rules-note" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Rules or Notes (Optional)</label>
                    <textarea id="rules-note" wire:model="rulesNote" rows="3"
                              placeholder="e.g. Reporting time 10:30 AM, white dress optional, LBW applicable..."
                              class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none"></textarea>
                    @error('rulesNote') <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-between gap-2.5">
                    @if($editingChallengeId)
                        <a href="{{ route('local-cricket.challenges.my', ['tab' => 'open_matches']) }}"
                           class="w-full sm:w-auto text-center px-5 py-3 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold transition">
                            Cancel
                        </a>
                        @if(!$editBlockedMessage)
                            <button type="button" wire:click="saveEdit" wire:loading.attr="disabled"
                                    class="w-full sm:w-auto px-7 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide shadow-md shadow-emerald-600/20 active:scale-[0.99] transition">
                                Save Changes
                            </button>
                        @endif
                    @else
                        <button type="button" wire:click="previousStep"
                                class="w-full sm:w-auto px-5 py-3 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold transition">
                            ← Back
                        </button>
                        <button type="button" wire:click="nextStep"
                                class="w-full sm:w-auto px-7 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wide shadow-md shadow-amber-500/20 active:scale-[0.99] transition">
                            Review &amp; Go Live →
                        </button>
                    @endif
                </div>
            </section>
        @endif

        {{-- STEP 3: REVIEW & GO LIVE / SUCCESS --}}
        @if($step === 3 && !$publishedChallenge)
            <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 space-y-5 shadow-sm">
                <div class="space-y-1">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Review Open Match</h2>
                    <p class="text-xs text-slate-600">Check all details before publishing your Open Match link.</p>
                </div>

                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-700 space-y-1">
                        @foreach($errors->all() as $err)
                            <div class="font-semibold">{{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-4">
                    <div class="flex items-center gap-3 pb-3 border-b border-slate-200">
                        @if($selectedTeam?->logo_path)
                            <img src="{{ asset('storage/' . $selectedTeam->logo_path) }}" alt="{{ $selectedTeam->name }}"
                                 class="w-11 h-11 rounded-xl object-cover border border-slate-200 bg-white shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-800 font-extrabold text-sm flex items-center justify-center shrink-0">
                                {{ strtoupper(mb_substr(trim($selectedTeam?->name ?? 'TM'), 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Your Team</div>
                            <div class="text-sm sm:text-base font-extrabold text-slate-900 truncate">{{ $selectedTeam?->name }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <div class="text-slate-500">Date &amp; Time</div>
                            <div class="font-bold text-slate-900 mt-0.5">
                                {{ \Carbon\Carbon::parse($matchDate)->format('d M Y') }}
                            </div>
                            <div class="text-slate-600">{{ \Carbon\Carbon::parse($startTime)->format('h:i A') }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500">Location</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $targetDistrict }}</div>
                            <div class="text-slate-600">{{ $targetState }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500">Ground</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $groundName }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500">Ball Type</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $ballTypes[$ballType] ?? ucfirst($ballType) }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500">Overs</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $overs }} Overs</div>
                        </div>
                        <div>
                            <div class="text-slate-500">Players Per Side</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $playersPerSide }} Players</div>
                        </div>
                        @if(trim($matchFee) !== '')
                            <div>
                                <div class="text-slate-500">Match Fees</div>
                                <div class="font-bold text-slate-900 mt-0.5">{{ $matchFee }}</div>
                            </div>
                        @endif
                        @if(trim($prize) !== '')
                            <div>
                                <div class="text-slate-500">Prize</div>
                                <div class="font-bold text-slate-900 mt-0.5">{{ $prize }}</div>
                            </div>
                        @endif
                    </div>

                    @if(trim($rulesNote) !== '')
                        <div class="pt-3 border-t border-slate-200 text-xs">
                            <div class="text-slate-500 font-semibold">Rules / Notes</div>
                            <p class="text-slate-800 mt-1 whitespace-pre-line">{{ $rulesNote }}</p>
                        </div>
                    @endif

                    @if($calculatedExpiry)
                        <div class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 text-[11px] text-amber-900">
                            Auto-expires on <span class="font-bold">{{ $calculatedExpiry->format('d M Y, h:i A') }}</span> if no opponent is accepted.
                        </div>
                    @endif
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-between gap-2.5">
                    <button type="button" wire:click="previousStep"
                            class="w-full sm:w-auto px-5 py-3 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold transition">
                        ← Back
                    </button>
                    <button type="button" wire:click="publish" wire:loading.attr="disabled"
                            class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide shadow-lg shadow-emerald-600/20 active:scale-[0.99] transition">
                        <span wire:loading.remove wire:target="publish">Publish Open Match</span>
                        <span wire:loading wire:target="publish">Publishing...</span>
                    </button>
                </div>
            </section>
        @endif

        {{-- SUCCESS SCREEN --}}
        @if($publishedChallenge)
            @php
                $shareUrl = $publishedChallenge->shareUrl();
                $whatsappUrl = $publishedChallenge->whatsappShareUrl();
            @endphp
            <section class="bg-white border border-emerald-200 rounded-2xl p-5 sm:p-6 space-y-5 shadow-sm"
                     x-data="{ copied: false }">
                <div class="text-center space-y-2">
                    <div class="mx-auto w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-black uppercase tracking-wider text-emerald-800">
                        Live • {{ $publishedChallenge->openMatchCode() }}
                    </div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Your Open Match is Live!</h2>
                    <p class="text-xs text-slate-600">
                        Share this link with opponents. Auto-expires on
                        <span class="font-bold text-slate-800">{{ $publishedChallenge->expires_at?->format('d M Y, h:i A') }}</span>.
                    </p>
                </div>

                {{-- Share Link Box + Buttons --}}
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Public Share Link</div>
                    <div class="text-xs font-mono text-slate-800 bg-white border border-slate-200 rounded-lg px-3 py-2 break-all">
                        {{ $shareUrl }}
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <button type="button"
                                @click="navigator.clipboard.writeText('{{ $shareUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                class="w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-black uppercase tracking-wide transition flex items-center justify-center gap-2">
                            <span x-show="!copied">Copy Link</span>
                            <span x-show="copied" x-cloak class="text-emerald-300">✓ Link Copied!</span>
                        </button>
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                           class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide transition flex items-center justify-center gap-2">
                            Share on WhatsApp
                        </a>
                    </div>
                </div>

                {{-- Summary --}}
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    <div>
                        <div class="text-slate-500">Team</div>
                        <div class="font-bold text-slate-900">{{ $publishedChallenge->challengerTeam?->name }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Date &amp; Time</div>
                        <div class="font-bold text-slate-900">
                            {{ $publishedChallenge->match_date?->format('d M Y') }},
                            {{ \Carbon\Carbon::parse($publishedChallenge->start_time)->format('h:i A') }}
                        </div>
                    </div>
                    <div>
                        <div class="text-slate-500">Ground &amp; City</div>
                        <div class="font-bold text-slate-900">{{ $publishedChallenge->ground_name }}, {{ $publishedChallenge->target_district }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Format</div>
                        <div class="font-bold text-slate-900">
                            {{ $publishedChallenge->overs }} Overs • {{ $publishedChallenge->players_per_side }}v{{ $publishedChallenge->players_per_side }} • {{ ucfirst($publishedChallenge->ball_type) }}
                        </div>
                    </div>
                    @if($publishedChallenge->match_fee)
                        <div>
                            <div class="text-slate-500">Match Fees</div>
                            <div class="font-bold text-slate-900">{{ $publishedChallenge->match_fee }}</div>
                        </div>
                    @endif
                    @if($publishedChallenge->prize)
                        <div>
                            <div class="text-slate-500">Prize</div>
                            <div class="font-bold text-slate-900">{{ $publishedChallenge->prize }}</div>
                        </div>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                    <a href="{{ $shareUrl }}"
                       class="flex-1 text-center py-3 px-4 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wide transition">
                        Open Public Page
                    </a>
                    <a href="{{ route('local-cricket.landing') }}"
                       class="flex-1 text-center py-3 px-4 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold transition">
                        Back to Local Cricket
                    </a>
                </div>
            </section>
        @endif
    </main>

    {{-- Create New Team Confirmation Modal --}}
    @if($showCreateTeamModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="w-full max-w-sm rounded-2xl bg-white border border-slate-200 p-5 shadow-xl space-y-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-extrabold text-slate-900">Create a New Team?</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        You have {{ $eligibleTeams->count() }} {{ $eligibleTeams->count() === 1 ? 'team' : 'teams' }} right now. Do you want to create a new one?
                    </p>
                </div>
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button type="button" wire:click="closeCreateTeamModal"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Cancel
                    </button>
                    <button type="button" wire:click="goToCreateTeam"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide transition">
                        Create New Team
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
