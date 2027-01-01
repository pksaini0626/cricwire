@push('meta')
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta name="description" content="{{ $metaDescription }}">
@endpush

@php
    $isCompleted = $match->status === \App\Models\LocalMatch::STATUS_COMPLETED;
    $isLiveNow = in_array($match->status, [
        \App\Models\LocalMatch::STATUS_LIVE,
        \App\Models\LocalMatch::STATUS_INNINGS_BREAK,
        \App\Models\LocalMatch::STATUS_INTERRUPTED,
    ], true);

    $inn1 = collect($scorecardInnings)->firstWhere('innings_number', 1);
    $inn2 = collect($scorecardInnings)->firstWhere('innings_number', 2);

    $teamAScore = null;
    $teamBScore = null;
    foreach ([$inn1, $inn2] as $innObj) {
        if (! $innObj) continue;
        if ((int) $innObj['batting_team_id'] === (int) $match->team_a_id) {
            $teamAScore = $innObj;
        } elseif ((int) $innObj['batting_team_id'] === (int) $match->team_b_id) {
            $teamBScore = $innObj;
        }
    }

    $istDate = $match->starts_at ? $match->starts_at->copy()->timezone('Asia/Kolkata') : null;
    $nowIst = now()->timezone('Asia/Kolkata');
    if ($istDate) {
        if ($istDate->isSameDay($nowIst)) {
            $formattedDateShort = 'Today, ' . $istDate->format('h:i A');
        } elseif ($istDate->isSameDay($nowIst->copy()->subDay())) {
            $formattedDateShort = 'Yesterday, ' . $istDate->format('h:i A');
        } else {
            $formattedDateShort = $istDate->format('d M Y, h:i A');
        }
    } else {
        $formattedDateShort = 'Date TBA';
    }
    $formattedDateFull = $istDate ? ($istDate->format('D, d M Y') . ' · ' . $istDate->format('h:i A') . ' IST') : 'TBA';
    $locationShort = $match->city ?: ($match->ground_city ?: 'Venue TBA');
    $cityState = collect([$match->city, $match->state])->filter()->unique()->implode(', ') ?: 'TBA';

    $isTossDone = $match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->toss_winner_team_id;
    $tossWinnerName = $isTossDone
        ? ((int) $match->toss_winner_team_id === (int) $match->team_a_id ? ($match->teamA?->name ?? 'Team A') : ($match->teamB?->name ?? 'Team B'))
        : null;
    $tossDecisionLabel = $match->toss_decision === 'bowl' ? 'bowl first' : 'bat first';

    $winnerTeamName = $match->winner_team_id
        ? ((int) $match->winner_team_id === (int) $match->team_a_id ? ($match->teamA?->name ?? 'Team A') : ($match->teamB?->name ?? 'Team B'))
        : null;
    $momDisplayName = $match->manOfTheMatchMember?->player_name
        ?? $match->manOfTheMatchMember?->user?->name
        ?? $match->manOfTheMatchPlayer?->name
        ?? $match->manOfMatch?->name;

    $editExpiresAt = $match->editWindowExpiresAt();
    $editExpired = $match->isEditWindowExpired();
    $delayLine = $match->delayPublicLine();

    $badgeForBall = function ($ball): array {
        if ($ball->is_wicket) {
            return ['label' => 'W', 'class' => 'bg-rose-600 text-white'];
        }
        if ($ball->extra_type === 'wide') {
            $tot = (int) $ball->runs + (int) $ball->extras;
            return ['label' => $tot > 1 ? "{$tot}Wd" : 'Wd', 'class' => 'bg-amber-100 text-amber-800 border border-amber-300'];
        }
        if ($ball->extra_type === 'noball') {
            return ['label' => 'Nb', 'class' => 'bg-orange-100 text-orange-800 border border-orange-300'];
        }
        if (in_array($ball->extra_type, ['bye', 'legbye'], true)) {
            $lbl = ((int) $ball->runs + (int) $ball->extras) . ($ball->extra_type === 'bye' ? 'b' : 'lb');
            return ['label' => $lbl, 'class' => 'bg-slate-200 text-slate-800'];
        }
        $r = (int) $ball->runs;
        if ($r === 6) {
            return ['label' => '6', 'class' => 'bg-emerald-700 text-white'];
        }
        if ($r === 4) {
            return ['label' => '4', 'class' => 'bg-teal-600 text-white'];
        }
        return ['label' => (string) $r, 'class' => 'bg-slate-100 text-slate-800 border border-slate-200'];
    };

    $activeScorerUser = $match->scorer ?? ($match->scorers->first()?->user ?? null);
    $activeScorerName = $activeScorerUser?->name ?? null;
    $activeScorerUrl = $activeScorerUser?->scorerProfileUrl() ?? null;
    $organiserUser = $match->organizer ?? $match->creator ?? null;
    $organiserProfile = $organiserUser?->organizerProfile;
    $organiserName = ($organiserProfile && $organiserProfile->is_active)
        ? ($organiserProfile->display_name ?: $organiserUser?->name)
        : ($organiserUser?->name ?? null);
    $organiserUrl = ($organiserProfile && $organiserProfile->is_active)
        ? $organiserProfile->publicUrl()
        : ($organiserUser?->playerProfileUrl() ?? null);
    $allMatchMembers = collect($match->teamA?->members ?? [])->concat($match->teamB?->members ?? []);
    $playerUrl = function (?string $playerName) use ($allMatchMembers): ?string {
        $needle = strtolower(trim((string) $playerName));
        if ($needle === '') return null;
        $member = $allMatchMembers->first(function ($m) use ($needle) {
            $n1 = strtolower(trim((string) ($m->player_name ?? '')));
            $n2 = strtolower(trim((string) ($m->user?->name ?? '')));
            return $n1 === $needle || $n2 === $needle;
        });
        return $member ? $member->playerProfileUrl() : null;
    };
    $authUser = auth()->user();
    $isAssignedScorer = $authUser && (
        (int) $match->scorer_id === (int) $authUser->id
        || $match->scorers->contains(fn ($sc) => (int) $sc->user_id === (int) $authUser->id)
    );
    $canManageScorer = $this->canEditVenue;

    $officials = collect([
        ['name' => $activeScorerName, 'role' => 'Scorer', 'url' => $activeScorerUrl],
        ['name' => $match->umpire_1, 'role' => 'Umpire 1', 'url' => null],
        ['name' => $match->umpire_2, 'role' => 'Umpire 2', 'url' => null],
        ['name' => $match->reserve_umpire, 'role' => 'Reserve Umpire', 'url' => null],
        ['name' => $organiserName, 'role' => 'Organiser', 'url' => $organiserUrl],
    ])->filter(fn ($o) => filled($o['name']))->values();
@endphp

<div class="min-h-screen bg-slate-50 text-slate-900 pb-20"
     x-data="{
         matchId: {{ (int) $match->id }},
         snapshotUrl: '{{ route('local-cricket.matches.live-snapshot', ['match' => $match->id]) }}',
         isLiveStatus: {{ in_array($match->status, [\App\Models\LocalMatch::STATUS_VENUE_PENDING, \App\Models\LocalMatch::STATUS_SCHEDULED, \App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK, \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION], true) ? 'true' : 'false' }},
         snap: @js($liveSnapshot ?? []),
         wsConnected: false,
         fallbackTimer: null,
         refreshTimer: null,
         scheduleLivewireRefresh() {
             if (this.refreshTimer) return;
             this.refreshTimer = setTimeout(() => {
                 this.refreshTimer = null;
                 if (this.$wire && typeof this.$wire.$refresh === 'function') {
                     this.$wire.$refresh();
                 }
             }, 250);
         },
         applySnapshot(next) {
             if (!next || typeof next.version === 'undefined') return;
             const curVer = Number(this.snap?.version || 0);
             const newVer = Number(next.version || 0);
             if (newVer <= curVer) return;
             this.snap = next;
             this.scheduleLivewireRefresh();
             if (next.status && !['venue_pending', 'scheduled', 'live', 'innings_break', 'pending_confirmation'].includes(next.status)) {
                 this.isLiveStatus = false;
                 this.stopFallback();
             }
         },
         async fetchSnapshot() {
             try {
                 const res = await fetch(this.snapshotUrl, { headers: { 'Accept': 'application/json' } });
                 if (!res.ok) return;
                 const data = await res.json();
                 if (data && Number(data.version || 0) > Number(this.snap?.version || 0)) {
                     this.snap = data;
                     this.scheduleLivewireRefresh();
                 }
             } catch (e) {}
         },
         startFallback() {
             if (this.fallbackTimer || !this.isLiveStatus) return;
             this.fallbackTimer = setInterval(() => {
                 if (!this.wsConnected && this.isLiveStatus) this.fetchSnapshot();
             }, 15000);
         },
         stopFallback() {
             if (this.fallbackTimer) {
                 clearInterval(this.fallbackTimer);
                 this.fallbackTimer = null;
             }
         },
         init() {
             if (!this.isLiveStatus) return;
             if (window.Echo && typeof window.Echo.channel === 'function') {
                 try {
                     window.Echo.channel('local-match.' + this.matchId)
                         .listen('.local-match.updated', (payload) => this.applySnapshot(payload));
                     const conn = window.Echo.connector?.pusher?.connection;
                     if (conn) {
                         conn.bind('connected', () => {
                             this.wsConnected = true;
                             this.stopFallback();
                             this.fetchSnapshot();
                         });
                         conn.bind('disconnected', () => {
                             this.wsConnected = false;
                             this.startFallback();
                         });
                         conn.bind('unavailable', () => {
                             this.wsConnected = false;
                             this.startFallback();
                         });
                         this.wsConnected = conn.state === 'connected';
                     }
                 } catch (e) {
                     this.wsConnected = false;
                 }
             }
             if (!this.wsConnected) this.startFallback();
         }
     }">
    <x-header />

    <style>
        @keyframes cw-spark {
            0% { transform: translateY(0) scale(0.5); opacity: 0; }
            35% { opacity: 1; }
            100% { transform: translateY(-42px) scale(1.15); opacity: 0; }
        }
        @keyframes cw-trophy-pop {
            0%, 100% { transform: translateY(0) rotate(-3deg); }
            50% { transform: translateY(-5px) rotate(3deg); }
        }
        .cw-spark { position: absolute; border-radius: 9999px; animation: cw-spark 2.4s ease-out infinite; pointer-events: none; }
        .cw-trophy-pop { animation: cw-trophy-pop 2.2s ease-in-out infinite; }
    </style>

    <main class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-4">
        {{-- Top breadcrumb --}}
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-teal-700 transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                Back to Local Cricket
            </a>
            <span class="text-[11px] font-medium text-slate-400">Match #{{ $match->public_id ?? $match->id }}</span>
        </div>

        {{-- Flash messages --}}
        @if(session('match_success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs sm:text-sm text-emerald-800 font-medium">
                {{ session('match_success') }}
            </div>
        @endif
        @if(session('match_error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs sm:text-sm text-rose-800 font-medium">
                {{ session('match_error') }}
            </div>
        @endif

        @php
            $liveBreakStatus = \Illuminate\Support\Facades\Cache::get("local_match_live_status:{$match->id}");
            $isMatchPaused = $match->status === \App\Models\LocalMatch::STATUS_LIVE && ($match->is_paused || is_array($liveBreakStatus));
            $pausedLabel = is_array($liveBreakStatus) ? ($liveBreakStatus['label'] ?? 'Match Paused') : 'Match Paused';
        @endphp
        @if($isMatchPaused)
            <div role="status" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 flex items-center gap-2.5 text-amber-900 shadow-xs">
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-900 text-sm font-black">⏸</span>
                <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-extrabold">{{ $pausedLabel }} — Play temporarily stopped</div>
                    <div class="text-[11px] text-amber-800">Scoring will resume shortly. This page updates automatically.</div>
                </div>
            </div>
        @endif

        @if($this->showUrgentStartBanner)
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 flex flex-col sm:flex-row sm:items-center gap-3">
                <p class="text-xs sm:text-sm text-amber-900 flex-1">This match has not started and there is no recent update. Post a delay update or start the match.</p>
                <div class="flex flex-wrap gap-2">
                    @if($this->timingPermissions['delay_update'] ?? false)
                        <button type="button" wire:click="toggleActionForm('delay')" class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold">Add Delay Update</button>
                    @endif
                    @if($this->timingPermissions['start_late'] ?? false)
                        <button type="button" wire:click="startMatch" wire:loading.attr="disabled" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold disabled:opacity-60">Start Match</button>
                    @endif
                </div>
            </div>
        @endif

        {{-- MAIN 2-COLUMN CRICHEROES LAYOUT --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- LEFT COLUMN (Main Match Content) --}}
            <div class="lg:col-span-8 space-y-4 min-w-0">

                {{-- 1. CLEAN WHITE SCORE HEADER CARD (CricHeroes Style) --}}
                <section class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                    <div class="relative overflow-hidden bg-gradient-to-br from-emerald-50/60 via-white to-teal-50/50">
                        {{-- Subtle light cricket background watermark --}}
                        <div class="pointer-events-none absolute inset-0 overflow-hidden select-none" aria-hidden="true">
                            <svg class="absolute -right-8 -top-10 w-80 h-80 text-emerald-700 opacity-[0.07]" viewBox="0 0 320 320" fill="none" stroke="currentColor">
                                {{-- Outfield & 30-yard circle --}}
                                <ellipse cx="185" cy="175" rx="132" ry="102" stroke-width="2" />
                                <ellipse cx="185" cy="175" rx="84" ry="62" stroke-width="1.5" stroke-dasharray="6 6" />
                                {{-- Pitch strip --}}
                                <rect x="171" y="138" width="28" height="74" rx="2" stroke-width="1.5" fill="currentColor" fill-opacity="0.18" />
                                <line x1="164" y1="146" x2="206" y2="146" stroke-width="1.5" />
                                <line x1="164" y1="204" x2="206" y2="204" stroke-width="1.5" />
                            </svg>
                            <svg class="absolute right-4 bottom-0 w-28 h-28 text-teal-800 opacity-[0.06]" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                {{-- Stumps & bails --}}
                                <line x1="68" y1="36" x2="68" y2="108" stroke-width="4" />
                                <line x1="82" y1="36" x2="82" y2="108" stroke-width="4" />
                                <line x1="96" y1="36" x2="96" y2="108" stroke-width="4" />
                                <line x1="66" y1="33" x2="82" y2="33" stroke-width="3" />
                                <line x1="82" y1="33" x2="98" y2="33" stroke-width="3" />
                                {{-- Cricket ball & trajectory arc --}}
                                <path d="M12 96 Q 38 48 64 42" stroke-width="2" stroke-dasharray="4 4" />
                                <circle cx="38" cy="78" r="11" fill="currentColor" fill-opacity="0.22" stroke-width="2.5" />
                                <path d="M31 71 Q 38 78 45 85" stroke-width="1.5" stroke-dasharray="2.5 2.5" />
                            </svg>
                        </div>

                        <div class="relative z-10 p-4 sm:p-5 space-y-3">
                        {{-- Series / Ground / Status / Share Icon --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center flex-wrap gap-x-2 gap-y-1">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-teal-700 leading-tight">
                                        @if($match->isTournament())
                                            {{ $match->tournament?->name ?? 'Tournament Match' }}
                                        @else
                                            Challenge Match
                                        @endif
                                    </span>
                                </div>
                                <div class="flex items-center flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                        {{ $locationShort }}
                                    </span>
                                    <span>&middot;</span>
                                    <span>{{ $match->overs ?? '-' }} Ov</span>
                                    <span>&middot;</span>
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        {{ $formattedDateShort }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0" x-data="{ copied: false }">
                                @if($isLiveNow)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold uppercase tracking-wide leading-tight">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                                        Live
                                    </span>
                                @elseif($isCompleted)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold uppercase tracking-wide leading-tight">
                                        Completed
                                    </span>
                                @else
                                    <span class="{{ $match->displayStatusBadgeClasses() }}">{{ $match->displayStatusLabel() }}</span>
                                @endif

                                {{-- Share Icon-Only Button --}}
                                <button
                                    type="button"
                                    aria-label="Share match"
                                    title="Share match"
                                    @click="if (navigator.share) { navigator.share({ title: @js(($match->teamA?->name ?? 'Team A') . ' vs ' . ($match->teamB?->name ?? 'Team B')), text: @js($shareText), url: @js($canonicalUrl) }).catch(() => {}); } else { navigator.clipboard.writeText(@js($canonicalUrl)); copied = true; setTimeout(() => copied = false, 2000); }"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 transition"
                                >
                                    <svg x-show="!copied" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle>
                                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                                    </svg>
                                    <svg x-show="copied" class="w-4 h-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {{-- Toss / Delay Line (hide toss result on header once live or completed; shown in Info tab) --}}
                        @php
                            $showTossInHeader = ! $isLiveNow && ! $isCompleted;
                        @endphp
                        @if(($showTossInHeader && ($isTossDone || $match->status === \App\Models\LocalMatch::STATUS_SCHEDULED)) || $delayLine)
                            <div class="text-xs text-slate-600">
                                @if($showTossInHeader)
                                    @if($isTossDone)
                                        <span>Toss: <span class="font-semibold text-slate-800">{{ $tossWinnerName }}</span> won the toss and opted to {{ $tossDecisionLabel }}.</span>
                                    @elseif($match->status === \App\Models\LocalMatch::STATUS_SCHEDULED)
                                        <span class="font-semibold text-amber-700">Toss is pending.</span>
                                    @endif
                                @endif
                                @if($delayLine)
                                    <span class="block {{ $showTossInHeader ? 'mt-1' : '' }} text-amber-700 font-medium">{{ $delayLine }}</span>
                                @endif
                            </div>
                        @endif

                        {{-- Team Score Rows (CricHeroes Big Bold Style) --}}
                        <div class="pt-1 space-y-2.5">
                            @php
                                $aWon = $isCompleted && (int) $match->winner_team_id === (int) $match->team_a_id;
                                $bWon = $isCompleted && (int) $match->winner_team_id === (int) $match->team_b_id;
                            @endphp
                            {{-- Team A --}}
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if(!empty($match->teamA?->logo_path))
                                        <img src="{{ asset('storage/' . ltrim($match->teamA->logo_path, '/')) }}"
                                             alt="{{ $match->teamA?->name ?? 'Team A' }}"
                                             class="w-8 h-8 rounded-full object-cover border border-slate-200 bg-white shrink-0"
                                             loading="lazy">
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-slate-900 text-white text-[11px] font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($match->teamA?->name ?? 'A', 0, 2)) }}
                                        </div>
                                    @endif
                                    <span class="text-base sm:text-lg font-semibold truncate {{ $bWon ? 'text-slate-500' : 'text-slate-900' }}">
                                        {{ $match->teamA?->name ?? 'Team A' }}
                                    </span>
                                    @if($aWon)
                                        <span class="text-xs px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold shrink-0">WIN</span>
                                    @endif
                                </div>
                                <div class="text-right shrink-0 tabular-nums">
                                    @if($teamAScore)
                                        <span class="text-lg sm:text-xl font-semibold {{ $bWon ? 'text-slate-500' : 'text-slate-900' }}">{{ $teamAScore['total_runs'] }}/{{ $teamAScore['wickets'] }}</span>
                                        <span class="text-xs font-normal text-slate-500 ml-1">({{ $teamAScore['overs_display'] }} Ov)</span>
                                    @else
                                        <span class="text-base font-medium text-slate-400">0/0</span>
                                        <span class="text-xs text-slate-400 ml-1">(0.0 Ov)</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Team B --}}
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if(!empty($match->teamB?->logo_path))
                                        <img src="{{ asset('storage/' . ltrim($match->teamB->logo_path, '/')) }}"
                                             alt="{{ $match->teamB?->name ?? 'Team B' }}"
                                             class="w-8 h-8 rounded-full object-cover border border-slate-200 bg-white shrink-0"
                                             loading="lazy">
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-teal-700 text-white text-[11px] font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($match->teamB?->name ?? 'B', 0, 2)) }}
                                        </div>
                                    @endif
                                    <span class="text-base sm:text-lg font-semibold truncate {{ $aWon ? 'text-slate-500' : 'text-slate-900' }}">
                                        {{ $match->teamB?->name ?? 'Team B' }}
                                    </span>
                                    @if($bWon)
                                        <span class="text-xs px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold shrink-0">WIN</span>
                                    @endif
                                </div>
                                <div class="text-right shrink-0 tabular-nums">
                                    @if($teamBScore)
                                        <span class="text-lg sm:text-xl font-semibold {{ $aWon ? 'text-slate-500' : 'text-slate-900' }}">{{ $teamBScore['total_runs'] }}/{{ $teamBScore['wickets'] }}</span>
                                        <span class="text-xs font-normal text-slate-500 ml-1">({{ $teamBScore['overs_display'] }} Ov)</span>
                                    @else
                                        <span class="text-base font-bold text-slate-400">0/0</span>
                                        <span class="text-xs text-slate-400 ml-1">(0.0 Ov)</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Result / Match Status Line --}}
                        @if($match->result_text)
                            <div class="pt-1 text-xs sm:text-sm font-bold text-teal-700">
                                {{ $match->result_text }}
                            </div>
                        @elseif($liveSummary['need_runs'] !== null && $liveSummary['need_balls'] !== null)
                            <div class="pt-1 text-xs sm:text-sm font-bold text-teal-700">
                                Need {{ $liveSummary['need_runs'] }} runs from {{ $liveSummary['need_balls'] }} balls
                                @if($liveSummary['rrr']) (RRR: {{ $liveSummary['rrr'] }}) @endif
                            </div>
                        @elseif($match->status === \App\Models\LocalMatch::STATUS_SCHEDULED && $isTossDone)
                            <div class="pt-1 text-xs sm:text-sm font-semibold text-amber-700">
                                Match starting soon &middot; {{ $tossWinnerName }} to {{ $match->toss_decision === 'bowl' ? 'bowl' : 'bat' }} first.
                            </div>
                        @endif
                        </div>
                    </div>

                    {{-- Underline Navigation Tabs (Attached to header, CricHeroes style) --}}
                    <nav class="flex items-center border-t border-slate-200 overflow-x-auto no-scrollbar px-2 sm:px-4">
                        @foreach([
                            'live' => 'Live',
                            'scorecard' => 'Scorecard',
                            'commentary' => 'Commentary',
                            'stats' => 'Stats',
                            'squads' => 'Squads',
                            'info' => 'Info',
                        ] as $key => $label)
                            <button
                                type="button"
                                wire:click="setTab('{{ $key }}')"
                                class="whitespace-nowrap px-4 py-3 text-xs sm:text-sm font-bold border-b-2 transition {{ $activeTab === $key || ($activeTab === 'venue' && $key === 'info') || ($activeTab === 'staff' && $key === 'info') ? 'border-rose-600 text-rose-600' : 'border-transparent text-slate-600 hover:text-slate-900' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                        @if($match->isTournament())
                            <button
                                type="button"
                                wire:click="setTab('points')"
                                class="whitespace-nowrap px-4 py-3 text-xs sm:text-sm font-bold border-b-2 transition {{ $activeTab === 'points' ? 'border-rose-600 text-rose-600' : 'border-transparent text-slate-600 hover:text-slate-900' }}"
                            >
                                Points Table
                            </button>
                        @endif
                    </nav>
                </section>

                {{-- Direct Result Banner + Scorecard Verification Window (both captains approval kept for scorecard changes) --}}
                @if($match->status === \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION)
                    <section class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Match Result</div>
                                <div class="mt-0.5 text-sm sm:text-base font-extrabold text-emerald-950">
                                    {{ $match->result_text ?: 'Match Finished' }}
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-100 border border-amber-300 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">
                                Scorecard Review Open
                            </span>
                        </div>
                        @if($this->canConfirmOrDispute)
                            <div class="pt-2 border-t border-emerald-200/80 space-y-2">
                                <div class="text-xs text-slate-700">
                                    Scorecard verification —
                                    Captain A: <strong class="{{ $match->captain_a_confirmed_at ? 'text-emerald-700' : 'text-amber-700' }}">{{ $match->captain_a_confirmed_at ? 'Approved' : 'Pending' }}</strong> &middot;
                                    Captain B: <strong class="{{ $match->captain_b_confirmed_at ? 'text-emerald-700' : 'text-amber-700' }}">{{ $match->captain_b_confirmed_at ? 'Approved' : 'Pending' }}</strong>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="confirmResult" class="cursor-pointer px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                                        Approve Scorecard
                                    </button>
                                    <button type="button" wire:click="$toggle('showDisputeForm')" class="cursor-pointer px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                                        Request Correction / Dispute
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="text-[11px] text-emerald-800/80">
                                Both captains can review or request scorecard corrections during this window.
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Quick Organiser/Scorer Controls Bar (only for authorized users) --}}
                @if($this->canEditVenue || $canManageScorer || $isAssignedScorer)
                    <section class="bg-white border border-slate-200 rounded-2xl p-3.5 flex flex-wrap items-center gap-2">
                        @if($isAssignedScorer)
                            <a href="{{ route('local-cricket.matches.score', $match->id) }}" class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold transition">
                                Open Scorer Panel
                            </a>
                        @endif
                        @if($this->canEditVenue)
                            <button type="button" wire:click="$set('showVenueForm', true)" class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition">
                                Edit Venue &amp; Officials
                            </button>
                        @endif
                        @if($canManageScorer)
                            <button type="button" wire:click="$set('showScorerPanel', true)" class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition">
                                Manage Scorer
                            </button>
                        @endif
                        @if(($this->canEditVenue || $isAssignedScorer) && !$isTossDone && in_array($match->status, [\App\Models\LocalMatch::STATUS_SCHEDULED, \App\Models\LocalMatch::STATUS_VENUE_PENDING], true))
                            <button type="button" wire:click="$set('showTossForm', true)" class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition cursor-pointer">
                                Record Toss
                            </button>
                        @endif
                        @if(($this->timingPermissions['start_late'] ?? false))
                            <button type="button" wire:click="startMatch" wire:loading.attr="disabled" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                                Start Match
                            </button>
                        @endif
                    </section>
                    @if($actionError)
                        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-700">
                            {{ $actionError }}
                        </div>
                    @endif
                    @if($actionSuccess)
                        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-700">
                            {{ $actionSuccess }}
                        </div>
                    @endif
                @endif

                {{-- 2. TAB CONTENTS --}}
                @if($activeTab === 'live')
                    {{-- CRICHEROES LIVE SUMMARY TABLE CARD --}}
                    <section class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                        @if($liveSummary['inning'])
                            {{-- Batters Table --}}
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs sm:text-sm">
                                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="py-2.5 px-4 font-semibold">Batters</th>
                                            <th class="py-2.5 px-2 text-right font-semibold w-12">R</th>
                                            <th class="py-2.5 px-2 text-right font-semibold w-12">B</th>
                                            <th class="py-2.5 px-2 text-right font-semibold w-12">4s</th>
                                            <th class="py-2.5 px-2 text-right font-semibold w-12">6s</th>
                                            <th class="py-2.5 px-4 text-right font-semibold w-16">SR</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($liveSummary['batters'] as $bat)
                                            <tr class="hover:bg-slate-50/60">
                                                <td class="py-2.5 px-4 font-medium text-teal-700">
                                                    @php $bUrl = $playerUrl($bat['name']); @endphp
                                                    @if($bUrl)
                                                        <a href="{{ $bUrl }}" wire:navigate class="hover:underline">{{ $bat['name'] }}</a>@if(!($bat['is_out'] ?? false))*@endif
                                                    @else
                                                        {{ $bat['name'] }}@if(!($bat['is_out'] ?? false))*@endif
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-2 text-right font-bold text-slate-900 tabular-nums">{{ $bat['runs'] }}</td>
                                                <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bat['balls'] }}</td>
                                                <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bat['fours'] }}</td>
                                                <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bat['sixes'] }}</td>
                                                <td class="py-2.5 px-4 text-right text-slate-600 tabular-nums">{{ $bat['strike_rate'] }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="py-4 px-4 text-center text-slate-500 text-xs">No batting data yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{-- Bowlers Table --}}
                            <div class="overflow-x-auto border-t border-slate-200">
                                <table class="w-full text-left text-xs sm:text-sm">
                                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="py-2.5 px-4 font-semibold">Bowlers</th>
                                            <th class="py-2.5 px-2 text-right font-semibold w-12">O</th>
                                            <th class="py-2.5 px-2 text-right font-semibold w-12">M</th>
                                            <th class="py-2.5 px-2 text-right font-semibold w-12">R</th>
                                            <th class="py-2.5 px-2 text-right font-semibold w-12">W</th>
                                            <th class="py-2.5 px-4 text-right font-semibold w-16">Eco</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($liveSummary['bowlers'] as $idx => $bw)
                                            <tr class="hover:bg-slate-50/60">
                                                <td class="py-2.5 px-4 font-medium text-teal-700">
                                                    @php $bwUrl = $playerUrl($bw['name']); @endphp
                                                    @if($bwUrl)
                                                        <a href="{{ $bwUrl }}" wire:navigate class="hover:underline">{{ $bw['name'] }}</a>@if($idx === 0 && $isLiveNow)*@endif
                                                    @else
                                                        {{ $bw['name'] }}@if($idx === 0 && $isLiveNow)*@endif
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-2 text-right text-slate-700 tabular-nums">{{ $bw['overs'] }}</td>
                                                <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bw['maidens'] }}</td>
                                                <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bw['runs'] }}</td>
                                                <td class="py-2.5 px-2 text-right font-bold text-slate-900 tabular-nums">{{ $bw['wickets'] }}</td>
                                                <td class="py-2.5 px-4 text-right text-slate-600 tabular-nums">{{ $bw['economy'] }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="py-4 px-4 text-center text-slate-500 text-xs">No bowling data yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{-- Partnership, Extras, Last Wicket & Recent Balls --}}
                            <div class="border-t border-slate-200 px-4 py-3 space-y-2.5 bg-slate-50/40 text-xs">
                                <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-slate-700">
                                    <span><strong class="text-slate-900">Current Partnership:</strong> {{ $liveSummary['partnership']['runs'] }}({{ $liveSummary['partnership']['balls'] }})</span>
                                    <span>
                                        <strong class="text-slate-900">Extras:</strong> {{ $liveSummary['extras']['total'] ?? 0 }}
                                        <span class="text-slate-500">(wd {{ $liveSummary['extras']['wides'] ?? 0 }}, nb {{ $liveSummary['extras']['noballs'] ?? 0 }}, b {{ $liveSummary['extras']['byes'] ?? 0 }}, lb {{ $liveSummary['extras']['legbyes'] ?? 0 }})</span>
                                    </span>
                                    @if($liveSummary['last_wicket'])
                                        <span>
                                            <strong class="text-slate-900">Last Wicket:</strong>
                                            {{ $liveSummary['last_wicket']['batter_name'] }} ({{ $liveSummary['last_wicket']['score'] }}, {{ $liveSummary['last_wicket']['over'] }} Ov)
                                        </span>
                                    @endif
                                </div>

                                @if($liveSummary['recent_balls']->isNotEmpty())
                                    <div class="flex items-center gap-2 overflow-x-auto pb-0.5">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 shrink-0">Recent :</span>
                                        @foreach($liveSummary['recent_balls'] as $rb)
                                            @php $bg = $badgeForBall($rb); @endphp
                                            <span class="inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-full text-xs font-bold shrink-0 {{ $bg['class'] }}">
                                                {{ $bg['label'] }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="p-6 text-center space-y-1.5">
                                <div class="text-sm font-bold text-slate-800">
                                    @if($isTossDone)
                                        {{ $tossWinnerName }} won the toss and opted to {{ $tossDecisionLabel }}.
                                    @else
                                        Toss is pending.
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500">Live score, batters, bowlers &amp; recent balls will appear here once scoring starts.</p>
                            </div>
                        @endif
                    </section>

                    {{-- COMMENTARY FEED CARD (Directly below Live summary, like CricHeroes) --}}
                    <section class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between gap-2">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Commentary</h2>
                            <div class="flex items-center gap-2">
                                @if($this->canManageNotes)
                                    <button type="button" wire:click="openMatchUpdateModal()" class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold hover:bg-amber-100">
                                        + Update
                                    </button>
                                @endif
                                <button type="button" wire:click="setTab('commentary')" class="text-xs font-bold text-teal-700 hover:underline">
                                    Full Commentary &rarr;
                                </button>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @forelse($livePreviewTimeline as $entry)
                                @if($entry['kind'] === 'update')
                                    <div class="px-4 py-3 bg-amber-50/50 text-xs text-amber-900">
                                        <span class="font-bold">{{ config('local_cricket.match_update_types.' . $entry['item']->update_type, 'Match Update') }}:</span>
                                        {{ $entry['item']->message }}
                                    </div>
                                @else
                                    @php
                                        $ball = $entry['item'];
                                        $bb = $badgeForBall($ball);
                                    @endphp
                                    <div class="px-4 py-3 flex items-start gap-3 hover:bg-slate-50/60">
                                        <span class="text-xs font-bold text-slate-500 w-7 pt-1 shrink-0 tabular-nums">{{ $ball->over_number }}.{{ $ball->ball_in_over }}</span>
                                        <span class="inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-full text-xs font-extrabold shrink-0 {{ $bb['class'] }}">
                                            {{ $bb['label'] }}
                                        </span>
                                        <div class="min-w-0 flex-1 text-xs sm:text-sm text-slate-700 leading-relaxed">
                                            <span class="{{ ($ball->is_wicket || in_array((int)$ball->runs, [4,6], true)) ? 'font-bold text-slate-900' : '' }}">
                                                {{ \App\Services\LocalCricketNoteService::cleanDisplayText($ball->commentary) }}
                                            </span>
                                            @if(filled($ball->scorer_note))
                                                <p class="mt-1 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1 inline-block">{{ $ball->scorer_note }}</p>
                                            @endif
                                        </div>
                                        @if($this->canManageNotes)
                                            <button type="button" wire:click="openBallNoteModal({{ $ball->id }})" class="text-[11px] font-semibold text-slate-400 hover:text-teal-700 shrink-0">Note</button>
                                        @endif
                                    </div>
                                @endif
                            @empty
                                <div class="p-6 text-center text-xs text-slate-500">No ball-by-ball commentary recorded yet.</div>
                            @endforelse
                        </div>
                    </section>

                @elseif($activeTab === 'commentary')
                    <section class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                        <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Ball-by-Ball Commentary</h2>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach(['all' => 'All', 'wickets' => 'Wickets', 'boundaries' => '4s & 6s', 'notes' => 'Notes'] as $fk => $fl)
                                    <button
                                        type="button"
                                        wire:click="setCommentaryFilter('{{ $fk }}')"
                                        class="px-3 py-1 rounded-full text-xs font-bold border transition {{ $commentaryFilter === $fk ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}"
                                    >
                                        {{ $fl }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse($filteredTimeline as $entry)
                                @if($entry['kind'] === 'update')
                                    <div class="px-4 py-3 bg-amber-50/60 text-xs text-amber-900">
                                        <strong>{{ config('local_cricket.match_update_types.' . $entry['item']->update_type, 'Match Update') }}:</strong> {{ $entry['item']->message }}
                                    </div>
                                @else
                                    @php $ball = $entry['item']; $bb = $badgeForBall($ball); @endphp
                                    <div class="px-4 py-3 flex items-start gap-3 hover:bg-slate-50/60">
                                        <span class="text-xs font-bold text-slate-500 w-7 pt-1 shrink-0 tabular-nums">{{ $ball->over_number }}.{{ $ball->ball_in_over }}</span>
                                        <span class="inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-full text-xs font-extrabold shrink-0 {{ $bb['class'] }}">{{ $bb['label'] }}</span>
                                        <div class="min-w-0 flex-1 text-xs sm:text-sm text-slate-700">
                                            <span class="{{ ($ball->is_wicket || in_array((int)$ball->runs, [4,6], true)) ? 'font-bold text-slate-900' : '' }}">
                                                {{ \App\Services\LocalCricketNoteService::cleanDisplayText($ball->commentary) }}
                                            </span>
                                            @if(filled($ball->scorer_note))
                                                <p class="mt-1 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1 inline-block">{{ $ball->scorer_note }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <div class="p-6 text-center text-xs text-slate-500">No commentary matches this filter.</div>
                            @endforelse
                        </div>
                    </section>

                @elseif($activeTab === 'scorecard')
                    <div class="space-y-4">
                        @forelse($scorecardInnings as $inn)
                            <section class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                                <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between gap-3">
                                    <span class="text-sm font-bold">{{ $inn['batting_team_name'] }} Innings</span>
                                    <span class="text-sm font-black tabular-nums">{{ $inn['total_runs'] }}/{{ $inn['wickets'] }} <span class="font-semibold text-slate-300 text-xs">({{ $inn['overs_display'] }} Ov)</span></span>
                                </div>

                                {{-- Batting --}}
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs sm:text-sm">
                                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                            <tr>
                                                <th class="py-2.5 px-4 font-semibold">Batter</th>
                                                <th class="py-2.5 px-2 text-right font-semibold w-12">R</th>
                                                <th class="py-2.5 px-2 text-right font-semibold w-12">B</th>
                                                <th class="py-2.5 px-2 text-right font-semibold w-10">4s</th>
                                                <th class="py-2.5 px-2 text-right font-semibold w-10">6s</th>
                                                <th class="py-2.5 px-4 text-right font-semibold w-16">SR</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach($inn['batting'] as $bat)
                                                <tr>
                                                    <td class="py-2.5 px-4">
                                                        @php $scBatUrl = $playerUrl($bat['name']); @endphp
                                                        <div class="font-medium text-teal-700">
                                                            @if($scBatUrl)
                                                                <a href="{{ $scBatUrl }}" wire:navigate class="hover:underline">{{ $bat['name'] }}</a>
                                                            @else
                                                                {{ $bat['name'] }}
                                                            @endif
                                                        </div>
                                                        <div class="text-[11px] text-slate-500">{{ $bat['dismissal'] }}</div>
                                                    </td>
                                                    <td class="py-2.5 px-2 text-right font-bold text-slate-900 tabular-nums">{{ $bat['runs'] }}</td>
                                                    <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bat['balls'] }}</td>
                                                    <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bat['fours'] }}</td>
                                                    <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bat['sixes'] }}</td>
                                                    <td class="py-2.5 px-4 text-right text-slate-600 tabular-nums">{{ $bat['strike_rate'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                {{-- Extras & Total --}}
                                <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="text-slate-600">
                                        <strong class="text-slate-900">Extras:</strong> {{ $inn['extras']['total'] ?? 0 }}
                                        (wd {{ $inn['extras']['wides'] ?? 0 }}, nb {{ $inn['extras']['noballs'] ?? 0 }}, b {{ $inn['extras']['byes'] ?? 0 }}, lb {{ $inn['extras']['legbyes'] ?? 0 }})
                                    </span>
                                    <span class="font-bold text-slate-900 tabular-nums">Total: {{ $inn['total_runs'] }}/{{ $inn['wickets'] }} ({{ $inn['overs_display'] }} Ov)</span>
                                </div>

                                {{-- Fall of Wickets --}}
                                @if(!empty($inn['fall_of_wickets']))
                                    <div class="px-4 py-2.5 border-t border-slate-100 text-xs text-slate-600">
                                        <strong class="text-slate-900">Fall of Wickets:</strong>
                                        {{ collect($inn['fall_of_wickets'])->map(fn ($f) => "{$f['score']} ({$f['batter_name']}, {$f['over']})")->implode(', ') }}
                                    </div>
                                @endif

                                {{-- Bowling --}}
                                <div class="overflow-x-auto border-t border-slate-200">
                                    <table class="w-full text-left text-xs sm:text-sm">
                                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                            <tr>
                                                <th class="py-2.5 px-4 font-semibold">Bowler</th>
                                                <th class="py-2.5 px-2 text-right font-semibold w-12">O</th>
                                                <th class="py-2.5 px-2 text-right font-semibold w-12">M</th>
                                                <th class="py-2.5 px-2 text-right font-semibold w-12">R</th>
                                                <th class="py-2.5 px-2 text-right font-semibold w-12">W</th>
                                                <th class="py-2.5 px-4 text-right font-semibold w-16">Eco</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach($inn['bowling'] as $bw)
                                                <tr>
                                                    <td class="py-2.5 px-4 font-medium text-teal-700">
                                                        @php $scBwUrl = $playerUrl($bw['name']); @endphp
                                                        @if($scBwUrl)
                                                            <a href="{{ $scBwUrl }}" wire:navigate class="hover:underline">{{ $bw['name'] }}</a>
                                                        @else
                                                            {{ $bw['name'] }}
                                                        @endif
                                                    </td>
                                                    <td class="py-2.5 px-2 text-right text-slate-700 tabular-nums">{{ $bw['overs'] }}</td>
                                                    <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bw['maidens'] }}</td>
                                                    <td class="py-2.5 px-2 text-right text-slate-600 tabular-nums">{{ $bw['runs'] }}</td>
                                                    <td class="py-2.5 px-2 text-right font-bold text-slate-900 tabular-nums">{{ $bw['wickets'] }}</td>
                                                    <td class="py-2.5 px-4 text-right text-slate-600 tabular-nums">{{ $bw['economy'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        @empty
                            <section class="bg-white border border-slate-200 rounded-2xl p-6 text-center text-xs text-slate-500">
                                @if($isTossDone)
                                    <p class="font-semibold text-slate-800 mb-1">{{ $tossWinnerName }} won the toss and decided to {{ $tossDecisionLabel }}.</p>
                                @endif
                                Scorecard will appear once the match starts.
                            </section>
                        @endforelse
                    </div>

                @elseif($activeTab === 'stats')
                    @php
                        $topScorer = $autoAwards['top_scorer'] ?? $autoAwards['most_runs'] ?? null;
                        $mostWickets = $autoAwards['most_wickets'] ?? null;
                        $topBatters = $autoAwards['top_batters'] ?? [];
                        $topBowlers = $autoAwards['top_bowlers'] ?? [];
                    @endphp
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="bg-white border border-amber-200 rounded-2xl p-4 shadow-xs space-y-1">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">🏆 Man of the Match</div>
                                <div class="text-base font-black text-slate-900">{{ $momDisplayName ?: 'To be announced' }}</div>
                                <p class="text-xs text-slate-500">{{ $momDisplayName ? 'Official Match Award' : 'Declared after match ends' }}</p>
                            </div>

                            <div class="bg-white border border-teal-200 rounded-2xl p-4 shadow-xs space-y-1">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-teal-700">🏏 Top Scorer</div>
                                @if($topScorer)
                                    <div class="text-base font-black text-slate-900">{{ $topScorer['name'] }}</div>
                                    <p class="text-xs font-semibold text-slate-700">{{ $topScorer['runs'] }}@if(!($topScorer['is_out'] ?? true))*@endif ({{ $topScorer['balls'] }} balls) &middot; {{ $topScorer['team'] }}</p>
                                @else
                                    <div class="text-base font-bold text-slate-400">—</div>
                                    <p class="text-xs text-slate-500">Available once batting starts</p>
                                @endif
                            </div>

                            <div class="bg-white border border-emerald-200 rounded-2xl p-4 shadow-xs space-y-1">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">🎯 Most Wicket Taker</div>
                                @if($mostWickets)
                                    <div class="text-base font-black text-slate-900">{{ $mostWickets['name'] }}</div>
                                    <p class="text-xs font-semibold text-slate-700">{{ $mostWickets['wickets'] }}/{{ $mostWickets['runs'] }} ({{ $mostWickets['overs'] }} Ov) &middot; {{ $mostWickets['team'] }}</p>
                                @else
                                    <div class="text-base font-bold text-slate-400">—</div>
                                    <p class="text-xs text-slate-500">Available once wickets fall</p>
                                @endif
                            </div>
                        </div>

                        @if(!empty($topBatters) || !empty($topBowlers))
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
                                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-800 uppercase tracking-wider">Top Run Scorers</div>
                                    <div class="divide-y divide-slate-100">
                                        @foreach($topBatters as $tb)
                                            <div class="px-4 py-2.5 flex items-center justify-between text-xs sm:text-sm">
                                                <div>
                                                    <div class="font-bold text-slate-900">{{ $tb['name'] }}</div>
                                                    <div class="text-[11px] text-slate-500">{{ $tb['team'] }}</div>
                                                </div>
                                                <div class="text-right tabular-nums">
                                                    <span class="font-black text-teal-700">{{ $tb['runs'] }}@if(!($tb['is_out'] ?? true))*@endif</span>
                                                    <span class="text-xs text-slate-500">({{ $tb['balls'] }})</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>

                                <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
                                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-800 uppercase tracking-wider">Top Wicket Takers</div>
                                    <div class="divide-y divide-slate-100">
                                        @foreach($topBowlers as $tbw)
                                            <div class="px-4 py-2.5 flex items-center justify-between text-xs sm:text-sm">
                                                <div>
                                                    <div class="font-bold text-slate-900">{{ $tbw['name'] }}</div>
                                                    <div class="text-[11px] text-slate-500">{{ $tbw['team'] }}</div>
                                                </div>
                                                <div class="text-right tabular-nums">
                                                    <span class="font-black text-emerald-700">{{ $tbw['wickets'] }}/{{ $tbw['runs'] }}</span>
                                                    <span class="text-xs text-slate-500">({{ $tbw['overs'] }} Ov)</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            </div>
                        @endif
                    </div>

                @elseif($activeTab === 'squads')
                    <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach([
                                ['team' => $match->teamA, 'data' => $teamASquad],
                                ['team' => $match->teamB, 'data' => $teamBSquad],
                            ] as $side)
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                        <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ $side['team']?->name ?? 'Team' }}</h3>
                                        <span class="text-[11px] font-semibold text-slate-500">
                                            {{ ($side['data']['playing'] ?? collect())->count() + ($side['data']['bench'] ?? collect())->count() }} Players
                                        </span>
                                    </div>

                                    @if(($side['data']['has_playing_selection'] ?? false) && ($side['data']['playing'] ?? collect())->isNotEmpty())
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Playing Squad ({{ $side['data']['playing']->count() }})</div>
                                        <div class="space-y-2">
                                            @foreach($side['data']['playing'] as $member)
                                                @include('livewire.pages.partials.local-match-player-row', ['member' => $member, 'team' => $side['team']])
                                            @endforeach
                                        </div>
                                        @if(($side['data']['bench'] ?? collect())->isNotEmpty())
                                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 pt-2">Bench ({{ $side['data']['bench']->count() }})</div>
                                            <div class="space-y-2">
                                                @foreach($side['data']['bench'] as $member)
                                                    @include('livewire.pages.partials.local-match-player-row', ['member' => $member, 'team' => $side['team']])
                                                @endforeach
                                            </div>
                                        @endif
                                    @else
                                        <div class="text-xs font-medium text-amber-700">Playing squad to be announced.</div>
                                        <div class="space-y-2">
                                            @foreach(($side['data']['bench'] ?? collect()) as $member)
                                                @include('livewire.pages.partials.local-match-player-row', ['member' => $member, 'team' => $side['team']])
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>

                @elseif(in_array($activeTab, ['info', 'venue', 'staff'], true))
                    <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs space-y-4">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Match Information &amp; Venue</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                            <div class="flex items-start gap-3">
                                <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                </span>
                                <div>
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Date &amp; Time</div>
                                    <div class="font-semibold text-slate-900">{{ $formattedDateFull }}</div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                                </span>
                                <div>
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Ground</div>
                                    <div class="font-semibold text-slate-900">{{ $match->ground_name ?: 'TBA' }}</div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                </span>
                                <div>
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Address</div>
                                    <div class="font-semibold text-slate-900">{{ $match->ground_address ?: 'TBA' }}</div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                                </span>
                                <div>
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">City &amp; State</div>
                                    <div class="font-semibold text-slate-900">{{ $cityState }}</div>
                                </div>
                            </div>

                            @if($match->pitch_type)
                                <div class="flex items-start gap-3">
                                    <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">🏏</span>
                                    <div>
                                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pitch Type</div>
                                        <div class="font-semibold text-slate-900">{{ $match->pitch_type }}</div>
                                    </div>
                                </div>
                            @endif

                            @if($match->ball_type)
                                <div class="flex items-start gap-3">
                                    <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">🔴</span>
                                    <div>
                                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Ball Type</div>
                                        <div class="font-semibold text-slate-900">{{ $match->ball_type }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if($match->ground_name || $match->ground_address)
                            <div class="pt-2 border-t border-slate-100">
                                <a
                                    href="https://www.google.com/maps/search/?api=1&query={{ urlencode(collect([$match->ground_name, $match->ground_address, $match->city])->filter()->implode(', ')) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-teal-700 text-xs font-bold transition"
                                >
                                    Open in Google Maps &rarr;
                                </a>
                            </div>
                        @endif
                    </section>

                @elseif($activeTab === 'points' && $match->isTournament())
                    <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs sm:text-sm">
                                <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="py-2.5 px-4">Team</th>
                                        <th class="py-2.5 px-2 text-right">P</th>
                                        <th class="py-2.5 px-2 text-right">W</th>
                                        <th class="py-2.5 px-2 text-right">L</th>
                                        <th class="py-2.5 px-2 text-right">Pts</th>
                                        <th class="py-2.5 px-4 text-right">NRR</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($match->tournament?->teams ?? [] as $t)
                                        <tr>
                                            <td class="py-2.5 px-4 font-semibold text-slate-900">{{ $t->name }}</td>
                                            <td class="py-2.5 px-2 text-right">{{ $t->pivot->played ?? 0 }}</td>
                                            <td class="py-2.5 px-2 text-right">{{ $t->pivot->won ?? 0 }}</td>
                                            <td class="py-2.5 px-2 text-right">{{ $t->pivot->lost ?? 0 }}</td>
                                            <td class="py-2.5 px-2 text-right font-bold">{{ $t->pivot->points ?? 0 }}</td>
                                            <td class="py-2.5 px-4 text-right tabular-nums">{{ number_format((float) ($t->pivot->nrr ?? 0), 3) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="py-4 text-center text-slate-500">No teams in points table yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            </div>

            {{-- RIGHT SIDEBAR (CricHeroes Style: Live Stream / Highlights / Officials / Match Details) --}}
            <aside class="lg:col-span-4 space-y-4">

                {{-- 0. Live Stream Card --}}
                <section class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-200 text-sm font-medium text-slate-900 flex items-center justify-between">
                        <span>Live Stream</span>
                        @if($match->streaming_video_id)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-medium uppercase">Live</span>
                        @endif
                    </div>
                    @if($match->streaming_video_id)
                        <div class="aspect-video bg-slate-900">
                            <iframe
                                src="https://www.youtube.com/embed/{{ $match->streaming_video_id }}"
                                title="Match Live Stream"
                                class="w-full h-full"
                                allowfullscreen
                                loading="lazy"
                            ></iframe>
                        </div>
                        @if($match->streaming_channel_name)
                            <div class="px-4 py-2 text-xs text-slate-600">{{ $match->streaming_channel_name }}</div>
                        @endif
                    @else
                        <div class="px-4 py-5 text-center text-xs text-slate-500">
                            Live stream for this match is not available.
                        </div>
                    @endif
                </section>

                {{-- 1. Winner Trophy Celebration Card OR Live Run Rate Card --}}
                @if($isCompleted && $winnerTeamName)
                    <section class="relative overflow-hidden bg-white border border-amber-200 rounded-2xl p-5 shadow-xs text-center space-y-2.5">
                        <span class="cw-spark w-2 h-2 bg-amber-400" style="left: 16%; bottom: 18%; animation-delay: 0s;"></span>
                        <span class="cw-spark w-2 h-2 bg-emerald-500" style="left: 34%; bottom: 12%; animation-delay: 0.5s;"></span>
                        <span class="cw-spark w-2.5 h-2.5 bg-rose-400" style="left: 68%; bottom: 14%; animation-delay: 0.9s;"></span>
                        <span class="cw-spark w-2 h-2 bg-teal-500" style="left: 84%; bottom: 20%; animation-delay: 0.3s;"></span>

                        <div class="relative z-10 flex flex-col items-center">
                            <div class="cw-trophy-pop w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-2xl mb-2">
                                🏆
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-widest text-amber-700">Match Winner</span>
                            <h2 class="text-lg font-black text-slate-900 mt-0.5">{{ $winnerTeamName }}</h2>
                            @if($match->result_text)
                                <p class="text-xs font-semibold text-emerald-700 mt-0.5">{{ $match->result_text }}</p>
                            @endif

                            @if($momDisplayName)
                                <div class="mt-3 w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 flex items-center justify-center gap-2">
                                    <span>⭐</span>
                                    <div class="text-left">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Man of the Match</div>
                                        <div class="text-xs font-extrabold text-slate-900">{{ $momDisplayName }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </section>
                @elseif($liveSummary['inning'])
                    <section class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs grid grid-cols-2 divide-x divide-slate-200 text-center">
                        <div class="pr-2">
                            <div class="text-xs text-slate-500 font-medium">Current RR</div>
                            <div class="text-xl font-black text-slate-900 mt-0.5 tabular-nums">{{ $liveSummary['crr'] }}</div>
                        </div>
                        <div class="pl-2">
                            <div class="text-xs text-slate-500 font-medium">{{ $liveSummary['rrr'] ? 'Required RR' : 'Projected Score' }}</div>
                            <div class="text-xl font-black text-slate-900 mt-0.5 tabular-nums">
                                {{ $liveSummary['rrr'] ?: ($liveSummary['projected'] ?? '—') }}
                            </div>
                        </div>
                    </section>
                @endif

                {{-- 2. Match Officials Card (CricHeroes style with avatars) --}}
                <section class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-200 text-sm font-medium text-slate-900">Match Officials</div>
                    <div class="divide-y divide-slate-100">
                        @forelse($officials as $off)
                            @php
                                $oParts = preg_split('/\s+/', trim($off['name']));
                                $oInit = strtoupper(substr($oParts[0] ?? 'O', 0, 1) . (isset($oParts[1]) ? substr($oParts[1], 0, 1) : ''));
                                $offUrl = $off['url'] ?? null;
                            @endphp
                            @if($offUrl)
                                <a href="{{ $offUrl }}" wire:navigate class="px-4 py-2.5 flex items-center gap-3 hover:bg-slate-50 transition group">
                                    <div class="w-9 h-9 rounded-full bg-slate-900 text-white text-xs font-medium flex items-center justify-center shrink-0">
                                        {{ $oInit }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-normal text-slate-900 group-hover:text-teal-700 truncate transition">{{ $off['name'] }}</div>
                                        <div class="text-xs font-normal text-slate-500">{{ $off['role'] }}</div>
                                    </div>
                                    <svg class="w-4 h-4 text-slate-400 group-hover:text-teal-700 shrink-0 transition" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                </a>
                            @else
                                <div class="px-4 py-2.5 flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-900 text-white text-xs font-medium flex items-center justify-center shrink-0">
                                        {{ $oInit }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-normal text-slate-900 truncate">{{ $off['name'] }}</div>
                                        <div class="text-xs font-normal text-slate-500">{{ $off['role'] }}</div>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <div class="px-4 py-4 text-xs text-slate-500">Officials to be announced.</div>
                        @endforelse
                    </div>
                </section>

                {{-- 3. Match Details Card (with crisp icons, CricHeroes style) --}}
                <section class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-200 text-sm font-bold text-slate-900">Match Details</div>
                    <div class="p-4 space-y-3 text-xs sm:text-sm">
                        <div>
                            <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider">Format</div>
                            <div class="font-semibold text-slate-900 mt-0.5">{{ $match->overs ?? '-' }} Overs &middot; {{ $match->players_per_side ?? 11 }} Players/Side</div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <div>
                                <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider">Match Date</div>
                                <div class="font-semibold text-slate-900">{{ $formattedDateFull }}</div>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <div>
                                <div class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider">Location</div>
                                <div class="font-semibold text-teal-700">{{ $match->ground_name ?: 'TBA' }}</div>
                                <div class="text-xs text-slate-500">{{ collect([$match->ground_address, $cityState])->filter(fn($v) => $v && $v !== 'TBA')->implode(', ') }}</div>
                            </div>
                        </div>

                        @if($match->pitch_type || $match->ball_type)
                            <div class="flex flex-wrap gap-2 pt-1">
                                @if($match->pitch_type)
                                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold">{{ $match->pitch_type }}</span>
                                @endif
                                @if($match->ball_type)
                                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold">{{ $match->ball_type }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </main>

    {{-- Preserved Modals: Venue Form, Scorer Panel, Ball Note Modal, Match Update Modal --}}
    @if($showTossForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" wire:click.self="$set('showTossForm', false)">
            <div class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Record Toss</h3>
                    <button type="button" wire:click="$set('showTossForm', false)" class="text-slate-500 hover:text-slate-900 font-bold">✕</button>
                </div>
                <form wire:submit="saveTossResult" class="space-y-3 text-sm">
                    @if($errors->any())
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">
                            {{ $errors->first() }}
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Toss Winner</label>
                        <select wire:model="toss_winner_team_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Select team</option>
                            <option value="{{ $match->team_a_id }}">{{ $match->teamA?->name }}</option>
                            <option value="{{ $match->team_b_id }}">{{ $match->teamB?->name }}</option>
                        </select>
                        @error('toss_winner_team_id') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Decision</label>
                        <select wire:model="toss_decision" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="bat">Bat First</option>
                            <option value="bowl">Bowl First</option>
                        </select>
                        @error('toss_decision') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showTossForm', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">Save Toss</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($showVenueForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" wire:click.self="$set('showVenueForm', false)">
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 p-5 space-y-3 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Edit Venue &amp; Officials</h3>
                    <button type="button" wire:click="$set('showVenueForm', false)" class="text-slate-500 hover:text-slate-900 font-bold">✕</button>
                </div>
                <form wire:submit="saveVenue" class="space-y-3 text-sm">
                    @if($errors->any())
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">
                            {{ $errors->first() }}
                        </div>
                    @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Match Date *</label>
                            <input type="date" wire:model="venue_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('venue_date') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Match Time *</label>
                            <input type="time" wire:model="venue_time" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('venue_time') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-span-2">
                            <button type="button" wire:click="setVenueInstant" wire:loading.attr="disabled"
                                    class="w-full rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 px-3 py-2 text-xs font-bold text-emerald-800 transition cursor-pointer">
                                ⚡ Start Instant (Set Current Date &amp; Time)
                            </button>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Ground Name *</label>
                            <input type="text" wire:model="ground_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('ground_name') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Ground Address *</label>
                            <input type="text" wire:model="ground_address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('ground_address') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">State *</label>
                            <input type="text" wire:model="venue_state" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('venue_state') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">City *</label>
                            <input type="text" wire:model="venue_city" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('venue_city') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Umpire 1</label>
                            <input type="text" wire:model="umpire_1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Umpire 2</label>
                            <input type="text" wire:model="umpire_2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showVenueForm', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold cursor-pointer">Save Venue</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($showScorerPanel && $this->canEditVenue)
        <div
            x-data="{
                init() { document.body.classList.add('overflow-hidden'); },
                destroy() { document.body.classList.remove('overflow-hidden'); }
            }"
            wire:click.self="$set('showScorerPanel', false)"
            @keydown.escape.window="$wire.set('showScorerPanel', false)"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4"
        >
            <div class="w-full max-w-lg max-h-[90vh] flex flex-col rounded-t-2xl sm:rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                {{-- Header --}}
                <div class="shrink-0 flex items-center justify-between px-4 sm:px-5 py-3.5 border-b border-slate-200 bg-slate-50">
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-slate-900">Manage Scorer</h3>
                        <span class="rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5 text-[11px] font-bold">
                            {{ $match->scorers->count() }} / 2
                        </span>
                    </div>
                    <button type="button" wire:click="$set('showScorerPanel', false)" aria-label="Close"
                            class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 flex items-center justify-center text-lg font-bold cursor-pointer">
                        ×
                    </button>
                </div>

                {{-- Body --}}
                <div class="flex-1 overflow-y-auto px-4 sm:px-5 py-4 space-y-4">
                    @if($actionError)
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">
                            {{ $actionError }}
                        </div>
                    @endif
                    @if($actionSuccess)
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                            {{ $actionSuccess }}
                        </div>
                    @endif

                    {{-- Self Assign Option --}}
                    <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer select-none rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                        <input type="checkbox" wire:model="assignSelfAsScorer" wire:click="toggleSelfAsScorer" class="rounded border-slate-400 bg-white text-emerald-600 focus:ring-emerald-500">
                        <span class="font-semibold">Assign yourself as a scorer</span>
                    </label>

                    {{-- Currently Assigned Scorers --}}
                    <div class="space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Assigned Scorers</div>
                        @forelse($match->scorers as $sc)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 truncate">{{ $sc->user?->name ?? 'Unknown' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ ucfirst($sc->scorer_role ?? 'scorer') }}{{ $sc->user?->email ? ' • ' . $sc->user->email : '' }}</div>
                                </div>
                                <button type="button" wire:click="removeScorer({{ $sc->id }})" wire:loading.attr="disabled"
                                        class="shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                    Remove
                                </button>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-xs text-slate-500">
                                No scorer assigned yet.
                            </div>
                        @endforelse
                    </div>

                    {{-- Assign by Username or Email --}}
                    <div class="space-y-1.5 border-t border-slate-200 pt-3">
                        <label class="block text-xs font-bold text-slate-700">Assign by Username or Email</label>
                        <div class="flex gap-2">
                            <input type="text" wire:model="assign_scorer_username" placeholder="Username or email" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button type="button" wire:click="assignScorer" wire:loading.attr="disabled" class="px-4 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold cursor-pointer">
                                Assign
                            </button>
                        </div>
                        @error('assign_scorer_username') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    </div>

                    {{-- Invite Link & 4-Digit PIN + WhatsApp Share --}}
                    <div class="space-y-2.5 border-t border-slate-200 pt-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Invite Link &amp; WhatsApp Share</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div>
                                <label class="block text-xs text-slate-600 mb-1">4-Digit Secret PIN (optional)</label>
                                <input type="text" maxlength="4" wire:model="scorer_invite_pin" placeholder="e.g. 4829" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 tracking-widest">
                                @error('scorer_invite_pin') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                            </div>
                            <div class="sm:col-span-2 flex flex-wrap items-end gap-2">
                                <button type="button" wire:click="generateScorerInvite" wire:loading.attr="disabled" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-sm font-bold transition cursor-pointer">
                                    {{ $match->scorer_invite_token ? 'Update PIN / Invite Link' : 'Generate Scorer Invite Link' }}
                                </button>
                                @if($match->scorer_invite_pin)
                                    <button type="button" wire:click="regenerateScorerPin" wire:loading.attr="disabled" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-900 text-sm font-semibold transition cursor-pointer">
                                        Regenerate PIN
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if($match->scorer_invite_token && $match->scorer_invite_pin)
                            @php
                                $inviteUrl = route('local-cricket.scorer-invite', ['token' => $match->scorer_invite_token]);
                                $waText = urlencode("You are invited to be a Scorer for {$match->teamA?->name} vs {$match->teamB?->name} on CricWire.\nOpen Link: {$inviteUrl}\n4-Digit Secret PIN: {$match->scorer_invite_pin}");
                            @endphp
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2" x-data="{ copied: false }">
                                <div class="text-xs text-slate-600 break-all">
                                    <span class="font-semibold text-slate-700">Invite Link:</span> {{ $inviteUrl }}
                                </div>
                                <div class="text-xs text-slate-600">
                                    4-Digit Secret PIN: <span class="text-amber-700 font-bold tracking-widest text-sm">{{ $match->scorer_invite_pin }}</span>
                                </div>
                                @if($match->scorer_pin_expires_at)
                                    <div class="text-[11px] text-slate-500">
                                        Expires: {{ $match->scorer_pin_expires_at->format('d M Y, h:i A') }}
                                    </div>
                                @endif
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <button
                                        type="button"
                                        x-on:click="navigator.clipboard.writeText(@js("Scorer Invite: {$inviteUrl} | PIN: {$match->scorer_invite_pin}")); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-900 text-xs font-semibold transition cursor-pointer"
                                    >
                                        <span x-text="copied ? 'Copied!' : 'Copy Link & PIN'"></span>
                                    </button>
                                    <a
                                        href="https://wa.me/?text={{ $waText }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition inline-flex items-center gap-1"
                                    >
                                        Share on WhatsApp
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Sticky Footer --}}
                <div class="shrink-0 flex items-center justify-end gap-2 px-4 sm:px-5 py-3 border-t border-slate-200 bg-slate-50">
                    <button type="button" wire:click="$set('showScorerPanel', false)"
                            class="min-h-[40px] px-5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition cursor-pointer">
                        Done
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($showBallNoteModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 p-0 sm:p-4" wire:click.self="$set('showBallNoteModal', false)">
            <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl border border-slate-200 bg-white p-5 space-y-3 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">{{ $noteHasExisting ? 'Edit Ball Note' : 'Add Ball Note' }}</h3>
                    <button type="button" wire:click="$set('showBallNoteModal', false)" class="text-slate-500 font-bold">✕</button>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $noteBallSummary }}</div>
                <textarea wire:model="noteText" maxlength="120" rows="2" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showBallNoteModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="saveBallNote" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold">Save note</button>
                </div>
            </div>
        </div>
    @endif

    @if($showMatchUpdateModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 p-0 sm:p-4" wire:click.self="$set('showMatchUpdateModal', false)">
            <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl border border-slate-200 bg-white p-5 space-y-3 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">{{ $editingMatchUpdateId ? 'Edit Match Update' : 'Add Match Update' }}</h3>
                    <button type="button" wire:click="$set('showMatchUpdateModal', false)" class="text-slate-500 font-bold">✕</button>
                </div>
                <select wire:model="matchUpdateType" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                    @foreach(config('local_cricket.match_update_types', []) as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                    @endforeach
                </select>
                <textarea wire:model="matchUpdateMessage" maxlength="160" rows="2" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showMatchUpdateModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="saveMatchUpdate" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold">Save Update</button>
                </div>
            </div>
        </div>
    @endif
</div>
