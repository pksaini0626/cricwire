<div x-data="{ sidebarOpen: false }" class="min-h-screen bg-[#F8FAFC] text-slate-900 pb-24">
    <x-header />

    {{-- Mobile Sidebar Overlay --}}
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-[55] bg-slate-900/50 backdrop-blur-sm lg:hidden" style="display: none;"></div>

    <div class="max-w-7xl mx-auto px-4 py-4 sm:py-6 flex gap-6 items-start">
        {{-- Left Sidebar (matches Organizer Panel aesthetic) --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-[60] w-64 bg-[#111c2d] text-slate-100 flex flex-col transition-transform duration-200 ease-in-out lg:static lg:z-auto lg:rounded-2xl lg:sticky lg:top-6 shadow-xl shrink-0">
            <div class="px-5 py-4 flex items-center justify-between border-b border-white/10">
                <div class="flex items-center gap-3 min-w-0">
                    @if($tournament->logo_path)
                        <img src="{{ asset('storage/' . $tournament->logo_path) }}" alt="" class="w-9 h-9 rounded-lg object-cover ring-2 ring-amber-500/40 shrink-0">
                    @else
                        <div class="w-9 h-9 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center font-bold text-sm shrink-0">
                            {{ strtoupper(substr($tournament->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-white truncate">{{ $tournament->name }}</div>
                        <div class="text-[11px] text-amber-400 uppercase tracking-wide">{{ $tournament->status }}</div>
                    </div>
                </div>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white p-1">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <nav class="p-3 space-y-1 text-sm">
                <div class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Navigation</div>
                <a href="{{ route('local-cricket.landing') }}" wire:navigate @click="sidebarOpen = false"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                    <span>All Tournaments</span>
                </a>
                @php $sidebarOrgProfile = $tournament->organizer?->organizerProfile; @endphp
                @if($sidebarOrgProfile && $sidebarOrgProfile->is_active)
                    <a href="{{ route('local-cricket.organizer.show', ['username' => $sidebarOrgProfile->username]) }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <span class="truncate">{{ $sidebarOrgProfile->display_name }}</span>
                    </a>
                @endif
                @if($this->isOrganizer)
                    <div class="px-3 pt-3 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Organizer</div>
                    <a href="{{ route('local-cricket.organizer.dashboard') }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                        <span>Organizer Panel</span>
                    </a>
                    <a href="{{ route('local-cricket.tournaments.edit', $tournament->slug) }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-amber-500/20 text-amber-300 hover:bg-amber-500/30 font-medium transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        <span>Edit Tournament</span>
                    </a>
                @endif
                <div class="pt-3 border-t border-white/10 mt-3">
                    <a href="{{ route('local-cricket.report', ['tournament_id' => $tournament->id, 'reported_user_id' => $tournament->organizer_user_id]) }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-rose-300 hover:bg-rose-500/15 transition text-xs font-semibold">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
                        <span>Report Organiser / Fraud</span>
                    </a>
                </div>
            </nav>
        </aside>

        <main class="flex-1 min-w-0 space-y-6 sm:space-y-8">
            <x-local-cricket-disclaimer :tournamentId="$tournament->id" :reportedUserId="$tournament->organizer_user_id" />
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <button type="button" @click="sidebarOpen = true"
                            class="lg:hidden inline-flex items-center gap-1.5 rounded-xl bg-[#111c2d] text-white px-3 py-2 text-xs font-semibold shadow-sm">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        Menu
                    </button>
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-amber-700 transition">
                        ← Back to Local Cricket
                    </a>
                </div>
                <div class="flex items-center gap-2">
                    @if($this->isOrganizer)
                        <a href="{{ route('local-cricket.tournaments.edit', $tournament->slug) }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-amber-500/40 bg-amber-500/15 px-3.5 py-2 text-xs font-bold text-amber-700 hover:bg-amber-500/25 transition">
                            Edit Tournament
                        </a>
                    @endif
                    <a href="{{ route('local-cricket.report', ['tournament_id' => $tournament->id, 'reported_user_id' => $tournament->organizer_user_id]) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-500/20 transition">
                        Report Organiser / Fraud
                    </a>
                </div>
            </div>
        {{-- Banner & Header --}}
        <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
            <div class="h-44 sm:h-56 bg-slate-800 relative">
                @if($tournament->banner_path)
                    <img src="{{ asset('storage/' . $tournament->banner_path) }}" class="w-full h-full object-cover" alt="{{ $tournament->name }}">
                @else
                    <div class="w-full h-full bg-gradient-to-r from-slate-900 via-slate-800 to-amber-950/50"></div>
                @endif
                <span class="absolute top-4 right-4 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider
                    {{ $tournament->status === 'live' ? 'bg-emerald-500 text-slate-950' : 'bg-white/95 text-amber-700 border border-slate-300' }}">
                    {{ $tournament->status }}
                </span>
            </div>

            <div class="p-6 flex flex-col sm:flex-row sm:items-end gap-4 -mt-12 relative z-10">
                @if($tournament->logo_path)
                    <img src="{{ asset('storage/' . $tournament->logo_path) }}" class="w-20 h-20 rounded-2xl object-cover border-4 border-slate-900 bg-slate-50" alt="">
                @else
                    <div class="w-20 h-20 rounded-2xl border-4 border-slate-900 bg-slate-50 flex items-center justify-center text-amber-700 font-bold text-2xl">
                        {{ strtoupper(substr($tournament->name, 0, 1)) }}
                    </div>
                @endif
                <div class="flex-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $tournament->name }}</h1>
                    <p class="text-sm text-slate-400 mt-1">
                        {{ $categories[$tournament->category] ?? ucfirst($tournament->category) }} •
                        {{ $matchTypeLabel }}
                        @if($tournament->max_overs) ({{ $tournament->max_overs }} overs) @elseif($tournament->max_balls) ({{ $tournament->max_balls }} balls) @endif
                        • {{ $ballTypes[$tournament->ball_type] ?? $tournament->ball_type }} Ball
                        • {{ $pitchTypes[$tournament->pitch_type] ?? $tournament->pitch_type }} Pitch
                    </p>
                </div>
            </div>

            <div class="px-6 pb-6 grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-slate-200/80 pt-4 text-sm">
                <div>
                    <span class="text-slate-400 block text-xs uppercase">Ground</span>
                    <span class="text-slate-900">{{ $tournament->ground_name ?: 'TBD' }} @if($tournament->ground_city) ({{ $tournament->ground_city }}) @endif</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-xs uppercase">Organisers</span>
                    @php $orgProfile = $tournament->organizer?->organizerProfile; @endphp
                    @if($orgProfile && $orgProfile->is_active)
                        <a href="{{ route('local-cricket.organizer.show', ['username' => $orgProfile->username]) }}" class="text-amber-700 hover:text-amber-800 font-medium underline-offset-2 hover:underline">{{ $orgProfile->display_name }}</a>
                        @if(!empty($orgProfile->username))
                            <span class="text-slate-500 text-xs">&#64;{{ $orgProfile->username }}</span>
                        @endif
                    @else
                        <span class="text-slate-900">{{ $tournament->organizer?->name }}@if($tournament->organizer_names), {{ implode(', ', $tournament->organizer_names) }}@endif</span>
                    @endif
                </div>
                <div>
                    <span class="text-slate-400 block text-xs uppercase">Umpires</span>
                    <span class="text-slate-900">{{ $tournament->umpires ? implode(', ', $tournament->umpires) : 'TBD' }}</span>
                </div>
            </div>

            @if($tournament->prizes || $tournament->tournament_rules || $tournament->award?->manOfSeries)
                <div class="px-6 pb-6 grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-slate-200/80 pt-4 text-sm">
                    @if($tournament->prizes)
                        <div>
                            <span class="text-amber-700 font-semibold text-xs uppercase block mb-1">Prizes</span>
                            <ul class="space-y-1 text-slate-600">
                                @if(!empty($tournament->prizes['first'])) <li>1st: {{ $tournament->prizes['first'] }}</li> @endif
                                @if(!empty($tournament->prizes['second'])) <li>2nd: {{ $tournament->prizes['second'] }}</li> @endif
                                @if(!empty($tournament->prizes['third'])) <li>3rd: {{ $tournament->prizes['third'] }}</li> @endif
                            </ul>
                        </div>
                    @endif
                    @if($tournament->tournament_rules)
                        @php
                            $rulesText = trim((string) $tournament->tournament_rules);
                            $rulesNeedsCollapse = mb_strlen($rulesText) > 220 || substr_count($rulesText, "\n") >= 4;
                        @endphp
                        <div x-data="{ expanded: false }">
                            <span class="text-amber-700 font-semibold text-xs uppercase block mb-1">Rules</span>
                            <div class="relative">
                                <p class="text-slate-600 whitespace-pre-line transition-all duration-200"
                                   @if($rulesNeedsCollapse) :class="expanded ? '' : 'max-h-24 overflow-hidden'" @endif>{{ $rulesText }}</p>
                                @if($rulesNeedsCollapse)
                                    <div x-show="!expanded" class="pointer-events-none absolute inset-x-0 bottom-0 h-8 bg-gradient-to-t from-white to-transparent"></div>
                                @endif
                            </div>
                            @if($rulesNeedsCollapse)
                                <button type="button"
                                        @click="expanded = !expanded"
                                        class="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-amber-700 hover:text-amber-800 transition">
                                    <span x-text="expanded ? 'View less' : 'View more'">View more</span>
                                    <svg class="w-3.5 h-3.5 transition-transform" :class="expanded ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Open for Entry Card & Disclaimer --}}
        @if(!$tournament->isEntryClosed())
            @php
                $pubContact = trim((string) ($tournament->organizer_contact_number ?: ($tournament->organizer?->organizerProfile?->contact_number ?? '')));
                $pubTel = $pubContact !== '' ? \App\Models\LocalTournament::formatTelLink($pubContact) : null;
                $pubWaMsg = "Hi, mujhe {$tournament->name} me apni team join karani hai. Entry fee aur details bata dijiye.";
                $pubWa = $pubContact !== '' ? \App\Models\LocalTournament::formatWhatsAppLink($pubContact, $pubWaMsg) : null;
                $pubSlotsLeft = $tournament->slotsLeft();
            @endphp
            <div class="rounded-2xl bg-white border border-emerald-200 p-5 sm:p-6 space-y-4 shadow-sm">
                <div class="space-y-1">
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold uppercase tracking-wide">Open for Entry</span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900">This tournament is open for entry.</h2>
                    <p class="text-sm text-slate-600">Would you like to join the tournament?</p>
                </div>

                <div class="flex flex-wrap gap-x-6 gap-y-2 text-xs sm:text-sm text-slate-700">
                    @if($tournament->entry_fee_amount > 0)
                        <span>Entry Fee <strong class="text-slate-900">₹{{ number_format($tournament->entry_fee_amount) }} per team</strong></span>
                    @endif
                    @if($tournament->entry_deadline)
                        <span>Last Date: <strong class="text-slate-900">{{ $tournament->entry_deadline->format('d M Y, h:i A') }}</strong></span>
                    @endif
                    @if($pubSlotsLeft !== null)
                        <span>Slots Left: <strong class="text-slate-900">{{ $pubSlotsLeft }}</strong></span>
                    @endif
                </div>

                @if($pubTel || $pubWa)
                    <div class="flex flex-wrap gap-3 pt-1">
                        @if($pubTel)
                            <a href="{{ $pubTel }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold transition">
                                Call Organiser
                            </a>
                        @endif
                        @if($pubWa)
                            <a href="{{ $pubWa }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold transition">
                                WhatsApp Organiser
                            </a>
                        @endif
                    </div>
                @endif

                <p class="text-[11px] text-slate-500 leading-relaxed pt-2 border-t border-slate-100">
                    CricWire does not charge any fee for tournaments. This feature is completely free. To avoid financial fraud, please confirm all details with the organiser before making any payment. CricWire is not responsible for any payment made to the organiser.
                </p>
            </div>
        @else
            <div class="rounded-xl bg-slate-100 border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 inline-block">
                Entries Closed
            </div>
        @endif

        {{-- Tournament Entry & Squad Selection --}}
        @auth
            <div class="rounded-2xl bg-white border border-slate-200 p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">Enter This Tournament</h2>
                        <p class="text-xs text-slate-400">
                            Players Per Side: <span class="text-amber-700 font-semibold">{{ $this->playersPerSide }}</span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="openEnterTeamPanel"
                                class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm">
                            Enter With Existing Team
                        </button>
                        <a href="{{ route('local-cricket.teams.create', ['tournament' => $tournament->slug]) }}"
                           class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-semibold text-sm">
                            Create New Team (Bulk Add)
                        </a>
                    </div>
                </div>

                @if($entry_success_message)
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800 font-medium">
                        {{ $entry_success_message }}
                    </div>
                @endif

                @if($myJoinRequests->isNotEmpty())
                    <div class="space-y-2">
                        <h3 class="text-sm font-semibold text-slate-700">My Entry Requests</h3>
                        @foreach($myJoinRequests as $req)
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-slate-900">{{ $req->team?->name }}</span>
                                    <span class="ml-2 text-xs px-2 py-0.5 rounded-full font-semibold {{ $req->isAccepted() ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : ($req->isPending() ? 'bg-amber-50 border border-amber-200 text-amber-800' : 'bg-rose-50 border border-rose-200 text-rose-700') }}">
                                        {{ ucfirst($req->status) }}
                                    </span>
                                    <span class="ml-2 text-xs text-slate-400">
                                        {{ count($req->selected_player_ids ?? []) }} / {{ $this->playersPerSide }} Players Selected
                                    </span>
                                </div>
                                <div>
                                    @if($req->isPending())
                                        <button type="button" wire:click="startEditJoinRequest({{ $req->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs">
                                            Edit Selection
                                        </button>
                                    @elseif($req->isAccepted())
                                        <span class="text-xs text-slate-400">Selection Locked (Contact organiser to change)</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($show_enter_team_panel)
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-bold text-slate-900">
                                {{ $editing_join_request_id ? 'Edit Tournament Squad Selection' : 'Select Team & Tournament Squad' }}
                            </h3>
                            <button type="button" wire:click="$set('show_enter_team_panel', false)" class="text-xs text-slate-400 hover:text-slate-900">
                                Close
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Select Your Team</label>
                                <select wire:model.live="entry_team_id" {{ $editing_join_request_id ? 'disabled' : '' }}
                                        class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-500">
                                    <option value="">-- Choose a team --</option>
                                    @foreach($myTeams as $t)
                                        <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->members->count() }} players)</option>
                                    @endforeach
                                </select>
                                @error('entry_team_id') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Captain Contact Number</label>
                                <input type="text" wire:model="captain_contact_number" placeholder="e.g. +91 9876543210"
                                       class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-500">
                                @error('captain_contact_number') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @if($selectedEntryTeam)
                            @php
                                $teamMembers = $selectedEntryTeam->members;
                                $teamCount = $teamMembers->count();
                                $required = $this->playersPerSide;
                                $selectedCount = count($selected_player_ids);
                                $filteredMembers = $teamMembers->filter(function ($m) {
                                    if (trim($this->player_search) === '') {
                                        return true;
                                    }
                                    return str_contains(strtolower($m->player_name), strtolower(trim($this->player_search)));
                                });
                            @endphp

                            @if($teamCount < $required)
                                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 space-y-3">
                                    <p class="text-sm font-semibold text-rose-800">
                                        Your team has {{ $teamCount }} players. This tournament needs {{ $required }} players. Add {{ $required - $teamCount }} more players to become eligible.
                                    </p>
                                    <a href="{{ route('local-cricket.teams.show', $selectedEntryTeam->slug) }}"
                                       class="inline-block px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white font-bold text-xs">
                                        Add Players
                                    </a>
                                </div>
                            @else
                                <div class="space-y-3">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white rounded-xl p-3 border border-slate-200">
                                        <div class="text-sm font-bold text-slate-900">
                                            <span class="{{ $selectedCount === $required ? 'text-emerald-700' : 'text-amber-700' }}">
                                                {{ $selectedCount }} / {{ $required }} Selected
                                            </span>
                                            @if($selectedCount < $required)
                                                <span class="ml-2 text-xs font-normal text-amber-700">
                                                    Select {{ $required - $selectedCount }} more players
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input type="text" wire:model.live.debounce.200ms="player_search" placeholder="Search player by name..."
                                                   class="rounded-lg bg-slate-50 border border-slate-300 px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-500">
                                            @if($teamCount > $required && $selectedCount > 0)
                                                <button type="button" wire:click="clearSelectedPlayers"
                                                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer">
                                                    Clear All
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    @if($squad_selection_error)
                                        <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800 font-medium">
                                            {{ $squad_selection_error }}
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-80 overflow-y-auto pr-1">
                                        @foreach($filteredMembers as $member)
                                            @php
                                                $isChecked = in_array((int) $member->id, array_map('intval', $selected_player_ids), true);
                                                $roleLabel = $member->playing_role ?: $member->user?->playing_role;
                                                $batStyle = $member->user?->batting_style ?? null;
                                                $bowlStyle = $member->user?->bowling_style ?? null;
                                            @endphp
                                            <button type="button" wire:click="togglePlayerSelection({{ $member->id }})"
                                                    class="text-left rounded-xl p-3 border transition {{ $isChecked ? 'bg-emerald-500/15 border-emerald-500/60 text-slate-900' : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300' }}">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-semibold text-sm truncate">{{ $member->player_name }}</span>
                                                    <span class="w-4 h-4 rounded border flex items-center justify-center text-[10px] {{ $isChecked ? 'bg-emerald-500 border-emerald-500 text-slate-950 font-bold' : 'border-slate-600' }}">
                                                        @if($isChecked) ✓ @endif
                                                    </span>
                                                </div>
                                                <div class="text-[11px] text-slate-400 mt-1">
                                                    {{ $roleLabel ? ucwords(str_replace('_', ' ', $roleLabel)) : 'Player' }}
                                                    @if($batStyle) &middot; {{ $batStyle }} @endif
                                                    @if($bowlStyle) &middot; {{ $bowlStyle }} @endif
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>

                                    <div class="pt-2 flex justify-end">
                                        <button type="button" wire:click="submitJoinRequest"
                                                @disabled($selectedCount !== $required)
                                                class="px-5 py-2.5 rounded-xl font-bold text-sm transition {{ $selectedCount === $required ? 'bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer' : 'bg-slate-200 text-slate-500 cursor-not-allowed' }}">
                                            {{ $editing_join_request_id ? 'Update Squad Selection' : 'Submit Tournament Entry' }}
                                        </button>
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                @endif
            </div>
        @endauth

        {{-- Organiser Join Requests --}}
        @if($this->isOrganizer && $organiserJoinRequests->isNotEmpty())
            <div class="rounded-2xl bg-white border border-slate-200 p-6 space-y-4">
                <h2 class="text-xl font-bold text-slate-900">Team Entry Requests ({{ $organiserJoinRequests->count() }})</h2>
                <div class="space-y-3">
                    @foreach($organiserJoinRequests as $req)
                        @php
                            $reqSelectedIds = array_map('intval', $req->selected_player_ids ?? []);
                            $reqPlayers = $req->team?->members?->whereIn('id', $reqSelectedIds) ?? collect();
                        @endphp
                        <div x-data="{ open: false }" class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ $req->team?->name }}</span>
                                        <span class="text-xs px-2 py-0.5 rounded-full font-semibold {{ $req->isAccepted() ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : ($req->isPending() ? 'bg-amber-50 border border-amber-200 text-amber-800' : 'bg-rose-50 border border-rose-200 text-rose-700') }}">
                                            {{ ucfirst($req->status) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-400 mt-1">
                                        Captain: <span class="text-slate-700">{{ $req->user?->name ?? 'N/A' }}</span>
                                        &middot; Contact: <span class="text-slate-700">{{ $req->captain_contact_number }}</span>
                                        &middot; <span class="text-amber-700 font-semibold">{{ count($reqSelectedIds) }} / {{ $this->playersPerSide }} Players Selected</span>
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click="open = !open"
                                            class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-white">
                                        <span x-text="open ? 'Hide Squad' : 'View Squad'">View Squad</span>
                                    </button>
                                    @if($req->isPending())
                                        <button type="button" wire:click="acceptJoinRequest({{ $req->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs">
                                            Accept
                                        </button>
                                        <button type="button" wire:click="rejectJoinRequest({{ $req->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-rose-500 hover:bg-rose-400 text-white font-bold text-xs">
                                            Reject
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div x-show="open" x-cloak class="pt-2 border-t border-slate-200">
                                <p class="text-xs font-semibold text-slate-700 mb-2">Selected Squad ({{ $reqPlayers->count() }}):</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($reqPlayers as $p)
                                        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-xs text-slate-700">
                                            {{ $p->player_name }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Teams Section (STEP 5) --}}
        <div class="rounded-2xl bg-white border border-slate-200 p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <h2 class="text-xl font-bold text-slate-900">Teams ({{ $tournament->teams->count() }})</h2>
                @if($this->isOrganizer)
                    <form wire:submit="addTeam" class="flex items-center gap-2">
                        <select wire:model="selected_team_id" class="rounded-xl bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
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
                            $pivotSelectedIds = $team->pivot?->selected_player_ids ? json_decode($team->pivot->selected_player_ids, true) : null;
                            $selectedSquadMembers = is_array($pivotSelectedIds) ? $members->whereIn('id', $pivotSelectedIds) : collect();
                        @endphp
                        <div x-data="{ showSquad: false }" class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                            @if($selectedSquadMembers->isNotEmpty())
                                <div class="flex items-center justify-between text-xs bg-white px-3 py-1.5 rounded-lg border border-slate-200">
                                    <span class="text-emerald-700 font-semibold">
                                        Tournament Squad: {{ $selectedSquadMembers->count() }} / {{ $this->playersPerSide }} Players
                                    </span>
                                    <button type="button" @click="showSquad = !showSquad" class="text-amber-700 hover:underline">
                                        <span x-text="showSquad ? 'Hide Players' : 'View Players'">View Players</span>
                                    </button>
                                </div>
                                <div x-show="showSquad" x-cloak class="flex flex-wrap gap-1.5">
                                    @foreach($selectedSquadMembers as $sm)
                                        <span class="px-2 py-0.5 rounded bg-white border border-slate-300 text-[11px] text-slate-700">{{ $sm->player_name }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="font-bold text-slate-900">{{ $team->name }}</h3>
                                    @if(!$team->pivot->captain_user_id)
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-amber-500/20 text-amber-700 text-[11px] font-semibold">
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

                            <div class="grid grid-cols-4 gap-2 text-center text-xs bg-white rounded-lg p-2">
                                <div><span class="block text-slate-400">BAT</span><span class="font-bold text-slate-900">{{ $batsmen }}</span></div>
                                <div><span class="block text-slate-400">BOWL</span><span class="font-bold text-slate-900">{{ $bowlers }}</span></div>
                                <div><span class="block text-slate-400">AR</span><span class="font-bold text-slate-900">{{ $allRounders }}</span></div>
                                <div><span class="block text-slate-400">WK</span><span class="font-bold text-slate-900">{{ $keepers }}</span></div>
                            </div>

                            @if($this->isOrganizer)
                                <div class="space-y-2 pt-2 border-t border-slate-200 text-xs">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="text-slate-400 block mb-1">Captain</label>
                                            <select wire:model="teamCaptains.{{ $team->id }}" class="w-full rounded-lg bg-white border border-slate-300 px-2 py-1.5 text-slate-900">
                                                <option value="">-- None --</option>
                                                @foreach($members as $member)
                                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="text-slate-400 block mb-1">Vice Captain</label>
                                            <select wire:model="teamViceCaptains.{{ $team->id }}" class="w-full rounded-lg bg-white border border-slate-300 px-2 py-1.5 text-slate-900">
                                                <option value="">-- None --</option>
                                                @foreach($members as $member)
                                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="text" wire:model="teamCoaches.{{ $team->id }}" placeholder="Coach Name (optional)" class="flex-1 rounded-lg bg-white border border-slate-300 px-2.5 py-1.5 text-slate-900 placeholder:text-slate-500">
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

        {{-- Points Table (Phase 3C) --}}
        @php
            $nrrService = app(\App\Services\LocalCricketNrrService::class);
            $standingsTabs = $nrrService->standingsGroups($tournament);
            $standingsGroupCount = max(1, $tournament->groups()->count());
            $standingsPerGroup = (int) ($tournament->qualifiers_per_group ?? 0);
            foreach ($standingsTabs as $tabIndex => $tabData) {
                $standingsTabs[$tabIndex]['qualify'] = $tabData['key'] === 'overall'
                    ? ($standingsPerGroup > 0 ? $standingsPerGroup * $standingsGroupCount : 0)
                    : $standingsPerGroup;
            }
            $standingsForm = $nrrService->formMap($tournament);
            $standingsTiebreak = collect($nrrService->tiebreakerOrder($tournament))
                ->map(fn ($k) => \App\Services\LocalCricketNrrService::TIEBREAKER_LABELS[$k] ?? $k)
                ->implode(' → ');
        @endphp
        <section class="rounded-2xl bg-white border border-slate-200 shadow-xs p-4 sm:p-6">
            <x-points-table
                :tabs="$standingsTabs"
                :form="$standingsForm"
                :summary="$nrrService->standingsSummary($tournament)"
                :warnings="$this->canManageTournament ? $nrrService->standingsWarnings($tournament) : []"
                :subtitle="'Tie-break: '.$standingsTiebreak"
                empty-message="No teams added yet. Standings will appear once teams join."
            >
                <x-slot:actions>
                    @if($this->canManageTournament)
                        <a href="{{ route('local-cricket.tournaments.manage', $tournament->slug) }}"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition">
                            Manage
                        </a>
                        <button type="button" wire:click="recalculateStandings" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition disabled:opacity-60">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v6h6M20 20v-6h-6M20 9A8 8 0 0 0 6.3 5.3L4 7m16 10-2.3 1.7A8 8 0 0 1 4 15"/></svg>
                            <span wire:loading.remove wire:target="recalculateStandings">Recalculate</span>
                            <span wire:loading wire:target="recalculateStandings">Recalculating...</span>
                        </button>
                    @endif
                </x-slot:actions>
            </x-points-table>
        </section>

        @if(!empty($knockoutBracket['rounds'] ?? []))
            <section class="rounded-2xl bg-white border border-slate-200 shadow-xs p-4 sm:p-6 space-y-4" id="knockout">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xl font-bold text-slate-900">Knockout Bracket</h2>
                    @if($tournament->canManage(auth()->user()))
                        <a href="{{ route('local-cricket.tournaments.manage', $tournament->slug) }}#knockout-bracket" class="text-xs font-medium text-emerald-700 hover:underline">Manage bracket</a>
                    @endif
                </div>
                <x-knockout-bracket :bracket="$knockoutBracket" />
            </section>
        @endif

        {{-- Tournament Leaderboard (Phase 3E) --}}
        <section id="leaderboard" aria-label="Tournament Leaderboard">
            <x-tournament-leaderboard :tournament="$tournament" />
        </section>

        {{-- Fixtures Section (STEP 7) --}}
        <div class="rounded-2xl bg-white border border-slate-200 p-6 space-y-5">
            <h2 class="text-xl font-bold text-slate-900">Fixtures & Matches ({{ $tournament->matches->count() }})</h2>

            @if($this->isOrganizer && $tournament->teams->count() >= 2)
                <form wire:submit="createFixture" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <h3 class="text-sm font-semibold text-amber-700">Create Tournament Fixture</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                        <select wire:model="fixture_team_a_id" class="rounded-lg bg-white border border-slate-300 px-3 py-2 text-slate-900 placeholder:text-slate-500">
                            <option value="">Team A *</option>
                            @foreach($tournament->teams as $team)
                                <option value="{{ $team->id }}">{{ $team->name }}</option>
                            @endforeach
                        </select>
                        <select wire:model="fixture_team_b_id" class="rounded-lg bg-white border border-slate-300 px-3 py-2 text-slate-900 placeholder:text-slate-500">
                            <option value="">Team B *</option>
                            @foreach($tournament->teams as $team)
                                <option value="{{ $team->id }}">{{ $team->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" wire:model="fixture_scorer_1_username" placeholder="Scorer 1 username *" class="rounded-lg bg-white border border-slate-300 px-3 py-2 text-slate-900 placeholder:text-slate-500">
                        <input type="text" wire:model="fixture_scorer_2_username" placeholder="Scorer 2 username" class="rounded-lg bg-white border border-slate-300 px-3 py-2 text-slate-900 placeholder:text-slate-500">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                        <input type="text" wire:model="fixture_ground_name" placeholder="Ground Name" class="rounded-lg bg-white border border-slate-300 px-3 py-2 text-slate-900 placeholder:text-slate-500">
                        <input type="datetime-local" wire:model="fixture_scheduled_at" class="rounded-lg bg-white border border-slate-300 px-3 py-2 text-slate-900 placeholder:text-slate-500">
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
                        <a href="{{ route('local-cricket.matches.show', $match->id) }}" class="block rounded-xl bg-slate-50 border border-slate-200 hover:border-amber-500/60 p-4 transition">
                            <div class="flex items-center justify-between">
                                <div class="font-bold text-slate-900">
                                    {{ $match->teamA?->name ?? 'TBD' }} <span class="text-amber-700 mx-1">vs</span> {{ $match->teamB?->name ?? 'TBD' }}
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white text-emerald-700 border border-slate-300">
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
            <div class="bg-white border border-slate-200 rounded-2xl p-6 mt-6 space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Team Slot Invites</h2>
                    <p class="text-xs text-slate-400">Create team slot names and share invite links with Team Creators.</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="text" wire:model="slotName" placeholder="e.g. Chandigarh Kings" class="flex-1 rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500">
                    <button wire:click="createTeamSlot" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm">
                        + Add Team Slot
                    </button>
                </div>
                @error('slotName') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

                @if ($teamInvites->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($teamInvites as $invite)
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-semibold text-slate-900">{{ $invite->team_slot_name }}</span>
                                        <span class="ml-2 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white border border-slate-300 text-amber-700 uppercase">
                                            {{ $invite->status }}
                                        </span>
                                        @if ($invite->invitedCreator)
                                            <span class="ml-2 text-xs text-slate-400">Creator: {{ $invite->invitedCreator->name }}</span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <input type="text" readonly value="{{ route('local-cricket.join-team', $invite->invite_token) }}" class="w-48 sm:w-64 rounded-lg bg-white border border-slate-200 px-2.5 py-1 text-xs text-slate-700">
                                        <button type="button" onclick="navigator.clipboard.writeText('{{ route('local-cricket.join-team', $invite->invite_token) }}')" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-white">
                                            Copy Link
                                        </button>
                                    </div>
                                </div>

                                @if ($invite->status === 'pending')
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="text" wire:model="slotCreatorUsernames.{{ $invite->id }}" placeholder="Search creator captain_username..." class="rounded-lg bg-white border border-slate-200 px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-500">
                                        <button wire:click="sendSlotInvite({{ $invite->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold cursor-pointer">
                                            Assign Creator
                                        </button>
                                        @error('slotCreator_' . $invite->id) <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                                    </div>
                                @elseif ($invite->status === 'submitted')
                                    <div class="flex flex-wrap items-center gap-2 pt-1">
                                        <button wire:click="approveSubmittedTeam({{ $invite->id }})" class="px-3.5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold">
                                            Approve Team
                                        </button>
                                        <input type="text" wire:model="rejectionReasons.{{ $invite->id }}" placeholder="Rejection reason (optional)" class="rounded-lg bg-white border border-slate-200 px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-500">
                                        <button wire:click="rejectSubmittedTeam({{ $invite->id }})" class="px-3.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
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

        <div class="mt-8 rounded-xl bg-slate-100 border border-slate-200 px-4 py-3 text-xs text-slate-400">
            CricWire is a free platform. CricWire does not charge any fees for creating tournaments, teams, or live scoring. Scores and commentary are entered by the Scorer / Organizer. CricWire is not responsible for any incorrect score, wrong player entry, or dispute between teams. In case of dispute, Organizer and teams will resolve it among themselves.
        </div>
    </main>
    </div>
    <x-footer />

</div>
