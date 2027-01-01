@php
    $isMatchCompleted = static function ($m): bool {
        if (!is_array($m)) {
            return true;
        }
        if (!empty($m['is_completed']) || !empty($m['isCompleted'])) {
            return true;
        }
        $st = strtolower(trim((string) ($m['state'] ?? $m['status'] ?? $m['match_status'] ?? '')));
        if (in_array($st, ['finished', 'completed', 'complete', 'abandoned', '3'], true)) {
            return true;
        }
        if (!empty($m['result']) && trim((string) $m['result']) !== '') {
            return true;
        }
        return \App\Services\Cricket\CricketLiveApiService::isCompletedMatch($m);
    };

    $activeLiveMatches = array_values(array_filter($liveMatches ?? [], fn ($m) => !$isMatchCompleted($m)));
    $activeUpcomingMatches = array_values(array_filter($upcomingMatches ?? [], fn ($m) => !$isMatchCompleted($m)));

    $activeLiveSeed = array_values(array_filter(array_map(static function ($m) {
        $id = (string) ($m['match_id'] ?? $m['id'] ?? '');
        return $id !== '' ? ['id' => $id, 'match_id' => $id, 'isCompleted' => false, 'status' => 'live'] : null;
    }, $activeLiveMatches)));

    $activeUpcomingSeed = array_values(array_filter(array_map(static function ($m) {
        $id = (string) ($m['match_id'] ?? $m['id'] ?? '');
        return $id !== '' ? ['id' => $id, 'match_id' => $id, 'isCompleted' => false, 'status' => 'upcoming'] : null;
    }, $activeUpcomingMatches)));

    $activePinnableMatches = [];
    $seenPinIds = [];
    foreach ($activeLiveMatches as $m) {
        $id = (string) ($m['match_id'] ?? $m['id'] ?? '');
        if ($id !== '' && !isset($seenPinIds[$id])) {
            $seenPinIds[$id] = true;
            $m['_bucket_status'] = 'live';
            $activePinnableMatches[] = $m;
        }
    }
    foreach (array_slice($activeUpcomingMatches, 0, 15) as $m) {
        $id = (string) ($m['match_id'] ?? $m['id'] ?? '');
        if ($id !== '' && !isset($seenPinIds[$id])) {
            $seenPinIds[$id] = true;
            $m['_bucket_status'] = 'upcoming';
            $activePinnableMatches[] = $m;
        }
    }
@endphp

<div 
    class="cricket-page md:pb-0"
    x-data="{
        live: @js($activeLiveSeed),
        upcoming: @js($activeUpcomingSeed),
        pinnedMatches: [],
        skippedIds: [],
        liveTickerData: {},
        pollInterval: null,
        activeTab: @js($activeTab ?? 'live'),
        lastActivityTime: Date.now(),
        isLocal: @js(app()->environment('local')),
        hasAutoPollParam: new URLSearchParams(window.location.search).get('autopoll') === '1',
        isRefreshing: false,
        get pinnedIds() {
            return this.pinnedMatches;
        },
        get activeMatchIdSet() {
            const ids = new Set();
            const isActive = (m) => {
                if (!m) return false;
                if (m.isCompleted === true || m.is_completed === true) return false;
                const st = String(m.state || m.status || m.match_status || '').trim().toLowerCase();
                if (['finished', 'completed', 'complete', 'abandoned', '3'].includes(st)) return false;
                if (m.result && String(m.result).trim() !== '') return false;
                return true;
            };
            (this.live || []).forEach(m => {
                const id = String(m?.match_id ?? m?.id ?? '');
                if (id && isActive(m)) ids.add(id);
            });
            (this.upcoming || []).forEach(m => {
                const id = String(m?.match_id ?? m?.id ?? '');
                if (id && isActive(m)) ids.add(id);
            });
            return ids;
        },
        get activePinnedMatches() {
            const activeIds = this.activeMatchIdSet;
            const pinnedSet = new Set((this.pinnedMatches || []).map(id => String(id)));
            const skippedSet = new Set((this.skippedIds || []).map(id => String(id)));
            const seen = new Set();
            const matched = [];
            [...(this.live || []), ...(this.upcoming || [])].forEach(m => {
                const id = String(m?.match_id ?? m?.id ?? '');
                if (!id || seen.has(id) || !activeIds.has(id) || !pinnedSet.has(id) || skippedSet.has(id)) return;
                seen.add(id);
                matched.push(m);
            });
            return matched;
        },
        setTab(tab) {
            this.activeTab = tab;
        },
        init() {
            this.syncPreferences();
            window.addEventListener('match-pin-updated', () => this.syncPreferences());
            window.addEventListener('pinned-matches-updated', () => this.syncPreferences());
            window.addEventListener('match-skip-updated', () => this.syncPreferences());

            // Track user activity (mouse, touch, scroll, keydown) to pause polling after 120s (2 minutes) idle
            const updateActivity = () => { this.lastActivityTime = Date.now(); };
            ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll'].forEach(evt => {
                window.addEventListener(evt, updateActivity, { passive: true });
            });

            // If local and not explicitly ?autopoll=1, DO NOT start background polling
            if (this.isLocal && !this.hasAutoPollParam) {
                return;
            }

            // Zero-Refresh Fast Alpine.js Poller hitting /api/matches/live every 10s when Live tab is active and !document.hidden
            this.startPoller();

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && this.activeTab === 'live' && this.isUserActive()) {
                    if (!this.isLocal || this.hasAutoPollParam) {
                        this.fetchHomeData();
                        this.startPoller();
                    }
                }
            });
        },
        destroy() {
            if (this.pollInterval) clearInterval(this.pollInterval);
        },
        isUserActive() {
            // Pause only when document is hidden
            return !document.hidden;
        },
        startPoller() {
            if (this.isLocal && !this.hasAutoPollParam) return;
            if (this.pollInterval) clearInterval(this.pollInterval);
            this.pollInterval = setInterval(() => {
                if (!document.hidden && this.activeTab === 'live') {
                    this.fetchHomeData();
                }
            }, 10000);
        },
        async refreshOnce() {
            this.isRefreshing = true;
            this.lastActivityTime = Date.now();
            await this.fetchHomeData();
            setTimeout(() => { this.isRefreshing = false; }, 600);
        },
        async fetchHomeData() {
            if (this.activeTab !== 'live') return;
            try {
                const res = await fetch(`/api/matches/live?_=${Date.now()}`, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!res.ok) return;

                const json = await res.json();
                if (!json) return;
                const data = (json && json.data) ? json.data : (json || {});
                const liveList = Array.isArray(data.live) ? data.live : [];

                // Update live (and upcoming if provided) and prune finished/absent pinned matches
                this.live = liveList
                    .filter(m => {
                        if (!m || m.isCompleted === true || m.is_completed === true) return false;
                        const st = String(m.state || m.status || m.match_status || '').trim().toLowerCase();
                        return !['finished', 'completed', 'complete', 'abandoned', '3'].includes(st) && !(m.result && String(m.result).trim() !== '');
                    })
                    .map(m => {
                        const mId = String(m.match_id || m.id || '');
                        return { id: mId, match_id: mId, isCompleted: false, status: 'live', ...m };
                    });
                if (Array.isArray(data.upcoming)) {
                    this.upcoming = data.upcoming
                        .filter(m => !m?.isCompleted && !m?.is_completed && !(m?.result && String(m.result).trim() !== ''))
                        .map(m => {
                            const mId = String(m.match_id || m.id || '');
                            return { id: mId, match_id: mId, isCompleted: false, status: 'upcoming', ...m };
                        });
                }
                this.prunePinnedMatches();

                // Dispatch updates ONLY for active live matches (never overwrite hydrated DB finished scores)
                liveList.forEach(m => {
                    const mId = String(m.match_id || m.id || '');
                    if (!mId) return;
                    this.liveTickerData[mId] = {
                        ...(this.liveTickerData[mId] || {}),
                        ...m
                    };
                    window.dispatchEvent(new CustomEvent('ticker-score-updated', {
                        detail: { matchId: mId, data: this.liveTickerData[mId] }
                    }));
                });
            } catch (e) {
                // Ignore transient network errors
            }
        },
        prunePinnedMatches() {
            let rawPinned = [];
            try {
                const parsed = JSON.parse(localStorage.getItem('pinned_matches') || '[]');
                rawPinned = Array.isArray(parsed) ? parsed.map(id => String(id)).filter(Boolean) : [];
            } catch (e) {
                rawPinned = [];
            }
            const activeIds = this.activeMatchIdSet;
            const pruned = [];
            const seen = new Set();
            rawPinned.forEach(id => {
                if (!seen.has(id) && activeIds.has(id)) {
                    seen.add(id);
                    pruned.push(id);
                }
            });
            this.pinnedMatches = pruned;
            const prunedJson = JSON.stringify(pruned);
            if (JSON.stringify(rawPinned) !== prunedJson) {
                localStorage.setItem('pinned_matches', prunedJson);
            }
        },
        syncPreferences() {
            this.prunePinnedMatches();
            try {
                const skipped = JSON.parse(localStorage.getItem('skipped_matches') || '[]');
                this.skippedIds = Array.isArray(skipped) ? skipped.map(id => String(id)).filter(Boolean) : [];
            } catch (e) {
                this.skippedIds = [];
            }
        },
        resetSkipped() {
            localStorage.removeItem('skipped_matches');
            this.skippedIds = [];
            window.dispatchEvent(new CustomEvent('match-skip-updated'));
        }
    }"
>


    <!-- Top Global App Bar -->
    <x-header />

    @php
        $allCurrentMatches = match($activeTab) {
            'upcoming' => $upcomingMatches,
            'finished' => $finishedMatches,
            default => $liveMatches,
        };
    @endphp

    @php
        $districtLabel = trim((string) ($openMatchCity ?? $userCity ?? ''));
        $liveDistrictMatches = ($localMatches ?? collect())->filter(function ($lm) {
            $st = strtolower((string) ($lm->status ?? ''));
            return $st === 'live' || ($st === 'scheduled' && ($lm->toss_status ?? '') === 'completed');
        })->values();
    @endphp
    @if($liveDistrictMatches->isNotEmpty())
        <div class="bg-slate-900 text-white border-b border-emerald-500/40 overflow-hidden">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2 flex items-center gap-3 overflow-x-auto whitespace-nowrap text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider shrink-0">
                    <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                    Live{{ $districtLabel !== '' ? ' in ' . $districtLabel : '' }}
                </span>
                @foreach($liveDistrictMatches as $lm)
                    @php
                        $lmIsLive = strtolower((string) ($lm->status ?? '')) === 'live';
                        $lmInning = $lmIsLive ? $lm->innings?->sortByDesc('innings_number')->first() : null;
                        if ($lmIsLive && $lmInning) {
                            $lmBadge = $lmInning->total_runs . '/' . $lmInning->wickets . ' (' . $lmInning->overs_display . ')';
                        } elseif (($lm->toss_status ?? '') === 'completed') {
                            $tw = (int) $lm->toss_winner_team_id === (int) $lm->team_a_id
                                ? ($lm->teamA?->short_name ?? $lm->teamA?->name ?? 'Team A')
                                : ($lm->teamB?->short_name ?? $lm->teamB?->name ?? 'Team B');
                            $td = ($lm->toss_decision ?? 'bat') === 'bowl' ? 'bowl' : 'bat';
                            $lmBadge = "Toss: {$tw} ({$td})";
                        } else {
                            $lmBadge = 'Live';
                        }
                    @endphp
                    <a href="{{ route('local-cricket.matches.show', $lm->id) }}" wire:navigate class="inline-flex items-center gap-2 hover:text-emerald-300 transition shrink-0">
                        <span class="font-bold">{{ $lm->teamA?->name ?? 'Team A' }} vs {{ $lm->teamB?->name ?? 'Team B' }}</span>
                        <span class="{{ $lmIsLive ? 'text-emerald-400' : 'text-amber-300' }} font-mono font-bold">{{ $lmBadge }}</span>
                        @if(!$loop->last)
                            <span class="text-slate-600">•</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @include('partials.home.hero')

    @if(auth()->check() && isset($myActiveChallenges) && $myActiveChallenges->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-emerald-900">Your Active Challenges</h2>
                    </div>
                    <a href="{{ route('local-cricket.challenges.my') }}" wire:navigate class="text-xs font-bold text-emerald-700 hover:text-emerald-900 hover:underline">
                        View All My Challenges →
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                    @foreach($myActiveChallenges as $ch)
                        @php
                            $linkedMatch = ($myChallengeMatches ?? [])[$ch->id] ?? null;
                            $targetUrl = $linkedMatch
                                ? route('local-cricket.matches.show', $linkedMatch->id)
                                : route('local-cricket.challenges.show', $ch->id);
                            $nextLabel = $linkedMatch ? 'Go to Match →' : 'Open Challenge →';
                            $statusBadge = match($ch->status) {
                                'accepted' => 'bg-emerald-600 text-white',
                                'open' => 'bg-amber-100 text-amber-800 border border-amber-300',
                                default => 'bg-slate-200 text-slate-700',
                            };
                        @endphp
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $statusBadge }}">{{ $ch->status }}</span>
                                    @if($linkedMatch)
                                        <span class="text-[10px] font-semibold text-slate-500">Match Ready</span>
                                    @endif
                                </div>
                                <div class="mt-1 text-xs font-bold text-slate-900 truncate">
                                    {{ $ch->challengerTeam?->name ?? 'Your Team' }} vs {{ $ch->opponentTeam?->name ?? 'Open Opponent' }}
                                </div>
                            </div>
                            <a href="{{ $targetUrl }}" wire:navigate class="shrink-0 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-[11px] font-bold text-white transition">
                                {{ $nextLabel }}
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Main Application Shell -->
    <div class="cricket-shell pb-28 md:pb-16">

        <!-- 2-Column Responsive Layout Grid -->
        <div class="cricket-grid">

            <!-- MAIN COLUMN: Match Stage (Left, 8-cols on desktop) -->
            <main class="cricket-stage">

                <!-- Match Feed Hub Header + Segmented Filter Tabs -->
                <div id="matches-hub" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-white p-2.5 sm:p-3 rounded-xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between sm:justify-start gap-2 px-1">
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-navy flex items-center gap-1.5">
                             Matches
                        </span>
                        <span class="text-[11px] text-slate-500 font-medium sm:hidden">
                            {{ $liveCount }} Live • {{ $upcomingCount }} Upcoming
                        </span>
                    </div>

                    <!-- Filter Tabs Segmented Control Component -->
                    <div class="w-full sm:w-auto">
                        <x-filter-tabs :activeTab="$activeTab" :liveCount="$liveCount" :localCount="$localCount ?? 0" :upcomingCount="$upcomingCount" :finishedCount="$finishedCount" />
                    </div>
                </div>

                <!-- User Pinned Matches Container -->
                <div x-show="activePinnedMatches.length > 0" x-cloak class="cricket-pinned-wrap">
                    <div class="flex items-center justify-between px-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-amber-400 flex items-center gap-1.5">
                            <span>📌</span> Pinned Matches
                        </span>
                        <span class="text-[10px] text-[#94A3B8] font-semibold">
                            <span x-text="activePinnedMatches.length"></span> Pinned
                        </span>
                    </div>
                    
                    @foreach($activePinnableMatches as $match)
                        @php
                            $pId = (string) ($match['match_id'] ?? $match['id'] ?? '');
                            $pStatus = $match['_bucket_status'] ?? 'live';
                        @endphp
                        @if($pId)
                            <div wire:key="pinned-card-{{ $pId }}" x-show="pinnedMatches.includes('{{ $pId }}') && !skippedIds.includes('{{ $pId }}')">
                                <x-match-card :match="$match" :status="$pStatus" />
                            </div>
                        @endif
                    @endforeach
                </div>

                <!-- Primary Match Cards Stack Feed -->
                <div class="cricket-matches-stack w-full min-w-0 overflow-hidden">
                    <!-- Instant Pagination Skeleton Loader -->
                    <div
                        wire:loading.flex
                        wire:target="nextUpcomingPage,prevUpcomingPage,setUpcomingPage,nextFinishedPage,prevFinishedPage"
                        class="flex-col gap-3 w-full"
                    >
                        @for($sk = 0; $sk < 3; $sk++)
                            <div class="w-full rounded-xl border border-[#253248] bg-white/80 p-4 animate-pulse">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <div class="h-3 w-32 bg-slate-800 rounded"></div>
                                    <div class="h-4 w-16 bg-slate-800 rounded-full"></div>
                                </div>
                                <div class="space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <div class="w-6 h-6 rounded-full bg-slate-800"></div>
                                            <div class="h-3.5 w-24 bg-slate-800 rounded"></div>
                                        </div>
                                        <div class="h-3.5 w-14 bg-slate-800 rounded"></div>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <div class="w-6 h-6 rounded-full bg-slate-800"></div>
                                            <div class="h-3.5 w-24 bg-slate-800 rounded"></div>
                                        </div>
                                        <div class="h-3.5 w-14 bg-slate-800 rounded"></div>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between">
                                    <div class="h-3 w-40 bg-slate-800 rounded"></div>
                                    <div class="h-3 w-16 bg-slate-800 rounded"></div>
                                </div>
                            </div>
                        @endfor
                    </div>

                    <div
                        wire:loading.remove
                        wire:target="nextUpcomingPage,prevUpcomingPage,setUpcomingPage,nextFinishedPage,prevFinishedPage"
                        class="w-full min-w-0 space-y-3"
                    >
                    <div x-show="activeTab === 'live'" class="w-full min-w-0 space-y-3">
                        @if(empty($liveMatches))
                            <div class="flex flex-col items-center justify-center min-h-[220px] p-8 text-center rounded-xl border border-dashed border-[#253248] bg-white/40">
                                <span class="text-3xl block mb-2 opacity-70">🏏</span>
                                <p class="text-brand-navy font-semibold text-sm">No Live Matches In Play</p>
                                <p class="text-[#64748B] text-xs mt-1">Explore upcoming fixtures or browse recent results in the tabs above.</p>
                            </div>
                        @else
                            @php
                                $liveGroups = collect($liveMatches)->groupBy(function ($m) {
                                    return trim((string) ($m['series_name'] ?? $m['series'] ?? $m['league_name'] ?? '')) ?: 'Live Matches';
                                });
                            @endphp

                            @foreach($liveGroups as $seriesTitle => $groupMatches)
                                @if($groupMatches->count() > 2)
                                    <div x-data="{ viewAll: false }" class="rounded-2xl p-3.5 space-y-3 shadow">
                                        <div class="flex items-center justify-between g ap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse shrink-0"></span>
                                                <h3 class="text-xs sm:text-sm font-semibold text-slate-900 truncate">{{ $seriesTitle }}</h3>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button
                                                    type="button"
                                                    x-show="!viewAll"
                                                    @click="$refs.carousel.scrollBy({ left: -340, behavior: 'smooth' })"
                                                    class="w-7 h-7 text-slate-700 font-bold flex items-center justify-center transition"
                                                    aria-label="Previous"
                                                >‹</button>
                                                <button
                                                    type="button"
                                                    x-show="!viewAll"
                                                    @click="$refs.carousel.scrollBy({ left: 340, behavior: 'smooth' })"
                                                    class="w-7 h-7 text-slate-700 font-bold flex items-center justify-center transition"
                                                    aria-label="Next"
                                                >›</button>
                                                <button
                                                    type="button"
                                                    @click="viewAll = !viewAll"
                                                    class="px-2.5 py-1  text-slate-700 font-bold transition"
                                                    x-text="viewAll ? 'Carousel View' : 'View All ({{ $groupMatches->count() }})'"
                                                ></button>
                                            </div>
                                        </div>

                                        <div
                                            x-ref="carousel"
                                            :class="viewAll ? 'grid grid-cols-1 gap-3' : 'flex gap-3 overflow-x-auto snap-x snap-mandatory pb-1 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]'"
                                        >
                                            @foreach($groupMatches as $match)
                                                @php $mId = (string) ($match['match_id'] ?? $match['id'] ?? ''); @endphp
                                                <div
                                                    :class="viewAll ? 'w-full min-w-0' : 'min-w-[300px] sm:min-w-[340px] max-w-[360px] shrink-0 snap-start'"
                                                    x-show="!pinnedMatches.includes('{{ $mId }}') && !skippedIds.includes('{{ $mId }}')"
                                                >
                                                    <x-match-card :match="$match" />
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    @foreach($groupMatches as $match)
                                        @php $mId = (string) ($match['match_id'] ?? $match['id'] ?? ''); @endphp
                                        <div class="w-full min-w-0" x-show="!pinnedMatches.includes('{{ $mId }}') && !skippedIds.includes('{{ $mId }}')">
                                            <x-match-card :match="$match" />
                                        </div>
                                    @endforeach
                                @endif
                            @endforeach
                        @endif
                    </div>

                    <div x-show="activeTab === 'upcoming'" x-cloak class="w-full min-w-0 space-y-3">
                        @if(empty($paginatedUpcomingMatches))
                            <div class="flex flex-col items-center justify-center min-h-[200px] p-8 text-center rounded-xl border border-dashed border-slate-300 bg-white">
                                <p class="text-slate-600 text-sm">No upcoming fixtures scheduled right now.</p>
                            </div>
                        @else
                            <div x-data="{ viewAll: false }" class="rounded-2xl border border-slate-200 bg-white p-3.5 space-y-3 shadow-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate">Upcoming Matches</h3>
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold shrink-0">
                                            {{ count($paginatedUpcomingMatches) }} Upcoming
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button
                                            type="button"
                                            x-show="!viewAll"
                                            @click="$refs.carousel.scrollBy({ left: -340, behavior: 'smooth' })"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold flex items-center justify-center transition"
                                            aria-label="Previous"
                                        >‹</button>
                                        <button
                                            type="button"
                                            x-show="!viewAll"
                                            @click="$refs.carousel.scrollBy({ left: 340, behavior: 'smooth' })"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold flex items-center justify-center transition"
                                            aria-label="Next"
                                        >›</button>
                                        <button
                                            type="button"
                                            @click="viewAll = !viewAll"
                                            class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-[11px] font-semibold transition"
                                            x-text="viewAll ? 'Carousel View' : 'View All ({{ count($paginatedUpcomingMatches) }})'"
                                        ></button>
                                    </div>
                                </div>

                                <div
                                    x-ref="carousel"
                                    :class="viewAll ? 'grid grid-cols-1 gap-3' : 'flex gap-3 overflow-x-auto snap-x snap-mandatory pb-1 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]'"
                                >
                                    @foreach($paginatedUpcomingMatches as $match)
                                        @php $mId = (string) ($match['match_id'] ?? $match['id'] ?? ''); @endphp
                                        <div
                                            :class="viewAll ? 'w-full min-w-0' : 'min-w-[300px] sm:min-w-[340px] max-w-[360px] shrink-0 snap-start'"
                                            x-show="!pinnedMatches.includes('{{ $mId }}') && !skippedIds.includes('{{ $mId }}')"
                                        >
                                            <x-match-card :match="$match" status="upcoming" />
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Pagination Bar for Upcoming --}}
                        @if($upcomingTotalPages > 1)
                            <div class="flex items-center justify-between gap-3 px-3 py-2.5 mt-2 bg-white rounded-xl border border-slate-200 text-xs shadow-xs">
                                <button
                                    type="button"
                                    wire:click="prevUpcomingPage"
                                    @click="document.getElementById('matches-hub')?.scrollIntoView({ behavior: 'smooth' })"
                                    @disabled($upcomingPage <= 1)
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-medium text-xs transition shadow-sm hover:shadow-md active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed {{ $upcomingPage > 1 ? 'bg-[#172337] text-white hover:bg-[#253248]' : 'bg-[#172337]/50 text-[#64748B]' }}"
                                >
                                    <span>←</span> Previous
                                </button>

                                <span class="text-[#94A3B8] font-medium">
                                    Page <strong class="text-brand-navy font-semibold">{{ $upcomingPage }}</strong> of <strong class="text-brand-navy font-semibold">{{ $upcomingTotalPages }}</strong>
                                    <span class="text-[#64748B] hidden sm:inline">({{ $upcomingCount }} matches)</span>
                                </span>

                                <button
                                    type="button"
                                    wire:click="nextUpcomingPage"
                                    @click="document.getElementById('matches-hub')?.scrollIntoView({ behavior: 'smooth' })"
                                    @disabled($upcomingPage >= $upcomingTotalPages)
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-medium text-xs transition shadow-sm hover:shadow-md active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed {{ $upcomingPage < $upcomingTotalPages ? 'bg-[#172337] text-white hover:bg-[#253248]' : 'bg-[#172337]/50 text-[#64748B]' }}"
                                >
                                    Next <span>→</span>
                                </button>
                            </div>
                        @endif

                    </div>

                    <div x-show="activeTab === 'finished'" x-cloak class="w-full min-w-0 space-y-3">
                        @if(empty($paginatedFinishedMatches))
                            <div class="flex flex-col items-center justify-center min-h-[200px] p-8 text-center rounded-xl border border-dashed border-slate-300 bg-white">
                                <p class="text-slate-600 text-sm">No completed matches available in archive.</p>
                            </div>
                        @else
                            <div x-data="{ viewAll: false }" class="rounded-2xl border border-slate-200 bg-white p-3.5 space-y-3 shadow-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate">Finished Matches</h3>
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-semibold shrink-0">
                                            {{ count($paginatedFinishedMatches) }} Finished
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button
                                            type="button"
                                            x-show="!viewAll"
                                            @click="$refs.carousel.scrollBy({ left: -340, behavior: 'smooth' })"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold flex items-center justify-center transition"
                                            aria-label="Previous"
                                        >‹</button>
                                        <button
                                            type="button"
                                            x-show="!viewAll"
                                            @click="$refs.carousel.scrollBy({ left: 340, behavior: 'smooth' })"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold flex items-center justify-center transition"
                                            aria-label="Next"
                                        >›</button>
                                        <button
                                            type="button"
                                            @click="viewAll = !viewAll"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-[11px] font-semibold transition"
                                            x-text="viewAll ? 'Carousel View' : 'View All ({{ count($paginatedFinishedMatches) }})'"
                                        ></button>
                                    </div>
                                </div>

                                <div
                                    x-ref="carousel"
                                    :class="viewAll ? 'grid grid-cols-1 gap-3' : 'flex gap-3 overflow-x-auto snap-x snap-mandatory pb-1 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]'"
                                >
                                    @foreach($paginatedFinishedMatches as $match)
                                        @php $mId = (string) ($match['match_id'] ?? $match['id'] ?? ''); @endphp
                                        <div
                                            :class="viewAll ? 'w-full min-w-0' : 'min-w-[300px] sm:min-w-[340px] max-w-[360px] shrink-0 snap-start'"
                                            x-show="!pinnedMatches.includes('{{ $mId }}') && !skippedIds.includes('{{ $mId }}')"
                                        >
                                            <x-match-card :match="$match" status="finished" />
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Pagination Bar for Finished --}}
                        @if($finishedTotalPages > 1)
                            <div class="flex items-center justify-between gap-3 px-3 py-2.5 mt-2 bg-white rounded-xl border border-slate-200 text-xs shadow-xs">
                                <button
                                    type="button"
                                    wire:click="prevFinishedPage"
                                    @click="document.getElementById('matches-hub')?.scrollIntoView({ behavior: 'smooth' })"
                                    @disabled($finishedPage <= 1)
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-medium text-xs transition shadow-sm hover:shadow-md active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed {{ $finishedPage > 1 ? 'bg-[#172337] text-white hover:bg-[#253248]' : 'bg-[#172337]/50 text-[#64748B]' }}"
                                >
                                    <span>←</span> Previous
                                </button>

                                <span class="text-[#94A3B8] font-medium">
                                    Page <strong class="text-brand-navy font-semibold">{{ $finishedPage }}</strong> of <strong class="text-brand-navy font-semibold">{{ $finishedTotalPages }}</strong>
                                    <span class="text-[#64748B] hidden sm:inline">({{ $finishedCount }} matches)</span>
                                </span>

                                <button
                                    type="button"
                                    wire:click="nextFinishedPage"
                                    @click="document.getElementById('matches-hub')?.scrollIntoView({ behavior: 'smooth' })"
                                    @disabled($finishedPage >= $finishedTotalPages)
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-medium text-xs transition shadow-sm hover:shadow-md active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed {{ $finishedPage < $finishedTotalPages ? 'bg-[#172337] text-white hover:bg-[#253248]' : 'bg-[#172337]/50 text-[#64748B]' }}"
                                >
                                    Next <span>→</span>
                                </button>
                            </div>
                        @endif
                    </div>
                    </div>
                </div>

                <!-- Restore Hidden Matches Action -->
                <div x-show="skippedIds.length > 0" x-cloak class="text-center pt-2">
                    <button 
                        type="button" 
                        @click="resetSkipped()" 
                        class="text-xs font-medium text-[#94A3B8] hover:text-amber-400 underline transition"
                    >
                        Restore <span x-text="skippedIds.length"></span> hidden matches
                    </button>
                </div>

                                                        <!-- 2. Local Cricket Spotlight Zone -->
                @php
                    $normalizeCity = static fn (?string $value): string => trim(str_ireplace('Yamunanagr', 'Yamunanagar', (string) $value));
                    $teamInitials = static function (string $name): string {
                        $words = preg_split('/\s+/', trim($name)) ?: [];
                        $initials = '';
                        foreach (array_slice($words, 0, 2) as $w) {
                            $initials .= mb_strtoupper(mb_substr($w, 0, 1));
                        }
                        return $initials !== '' ? $initials : 'CW';
                    };

                    $localCollection = collect($localMatches ?? []);
                    $rawDistrict = auth()->user()?->city
                        ?? session('user_city')
                        ?? session('selected_city')
                        ?? session('district')
                        ?? '';
                    $activeDistrict = $normalizeCity($rawDistrict);
                    $hasDistrict = $activeDistrict !== '';
                    $districtDisplay = $hasDistrict ? $activeDistrict : 'Your City';

                    $cityLocalMatches = $hasDistrict
                        ? $localCollection->filter(function ($lm) use ($activeDistrict, $normalizeCity) {
                            $mCity = $normalizeCity($lm->city ?: ($lm->ground_city ?: ''));
                            return $mCity !== '' && strcasecmp($mCity, $activeDistrict) === 0;
                        })->values()
                        : $localCollection->values();

                    $liveLocalMatch = $cityLocalMatches->first(fn ($lm) => $lm->isLiveSectionMatch());
                    $upcomingLocalMatches = $cityLocalMatches->reject(fn ($lm) => $lm->isLiveSectionMatch() || $lm->isDelayedAwaitingUpdate() || $lm->isHiddenFromListings())->take(3)->values();
                    $delayedCityMatches = collect($delayedLocalMatches ?? [])->filter(function ($lm) use ($hasDistrict, $activeDistrict, $normalizeCity) {
                        if (! $hasDistrict) {
                            return true;
                        }
                        $mCity = $normalizeCity($lm->city ?: ($lm->ground_city ?: ''));

                        return $mCity !== '' && strcasecmp($mCity, $activeDistrict) === 0;
                    })->values();

                    $completedTodayCityMatches = collect($todayCompletedLocalMatches ?? [])->filter(function ($lm) use ($hasDistrict, $activeDistrict, $normalizeCity) {
                        if (! $hasDistrict) {
                            return true;
                        }
                        $mCity = $normalizeCity($lm->city ?: ($lm->ground_city ?: ''));

                        return $mCity !== '' && strcasecmp($mCity, $activeDistrict) === 0;
                    })->take(3)->values();

                    $featuredMatch = $liveLocalMatch ?? $upcomingLocalMatches->first() ?? $completedTodayCityMatches->first();

                    if ($featuredMatch) {
                        $featuredTeamA = $featuredMatch->teamA?->name ?? 'Gandhinagar Club';
                        $featuredTeamB = $featuredMatch->teamB?->name ?? '5v5 Turf Ynr';
                        $featuredTitle = "{$featuredTeamA} vs {$featuredTeamB}";
                        $featuredCity = $normalizeCity($featuredMatch->city ?: ($featuredMatch->ground_city ?: 'Yamunanagar'));
                        $featuredVenue = $normalizeCity($featuredMatch->ground_name ?: 'Yamunanagar Tejli Ground');
                        $featuredStartIso = $featuredMatch->starts_at
                            ? $featuredMatch->starts_at->timezone('Asia/Kolkata')->toIso8601String()
                            : '2026-12-25T16:00:00+05:30';
                        $featuredUrl = $featuredMatch->canonicalUrl();
                        $featuredStatusSchema = 'https://schema.org/EventScheduled';
                    } else {
                        $featuredTeamA = 'Gandhinagar Club';
                        $featuredTeamB = '5v5 Turf Ynr';
                        $featuredTitle = 'Gandhinagar Club vs 5v5 Turf Ynr';
                        $featuredCity = 'Yamunanagar';
                        $featuredVenue = 'Yamunanagar Tejli Ground';
                        $featuredStartIso = '2026-12-25T16:00:00+05:30';
                        $featuredUrl = route('local-cricket.landing');
                        $featuredStatusSchema = 'https://schema.org/EventScheduled';
                    }

                    $localMatchJsonLd = [
                        '@context' => 'https://schema.org',
                        '@type' => 'SportsEvent',
                        'name' => $featuredTitle,
                        'startDate' => $featuredStartIso,
                        'eventStatus' => $featuredStatusSchema,
                        'location' => [
                            '@type' => 'Place',
                            'name' => $featuredVenue,
                            'address' => [
                                '@type' => 'PostalAddress',
                                'addressLocality' => $featuredCity,
                                'addressCountry' => 'IN',
                            ],
                        ],
                        'competitor' => [
                            ['@type' => 'SportsTeam', 'name' => $featuredTeamA],
                            ['@type' => 'SportsTeam', 'name' => $featuredTeamB],
                        ],
                        'url' => $featuredUrl,
                    ];
                @endphp

                <section aria-labelledby="local-cricket-heading" class="rounded-2xl border border-lime-300 bg-gradient-to-br from-white via-white to-lime-50/70 p-4 sm:p-6 shadow-xs space-y-5">
                    <!-- Header Row -->
                    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="shrink-0 w-9 h-9 rounded-xl bg-brand-lime-soft border border-lime-300 flex items-center justify-center text-brand-lime-ink">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" />
                                    <circle cx="12" cy="11" r="2.2" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h2 id="local-cricket-heading" class="text-base sm:text-lg font-bold text-brand-navy tracking-tight leading-snug">
                                    Cricket Matches and Tournaments in {{ $districtDisplay }}
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5 leading-relaxed">
                                    Find live &amp; upcoming local cricket matches, turf tournaments near you.
                                </p>
                            </div>
                        </div>

                        <a
                            href="{{ route('local-cricket.landing') }}"
                            wire:navigate
                            class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-brand-navy hover:text-emerald-700 transition-colors shrink-0 self-start sm:self-center rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-navy focus-visible:ring-offset-2"
                        >
                            <span>Explore all matches in {{ $districtDisplay }}</span>
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    </header>

                    <!-- Main 12-Column Split -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-center">
                        <!-- Left Panel (~5 cols): Discovery & Compact Actions -->
                        <div class="lg:col-span-5 space-y-3.5 min-w-0 order-2 lg:order-1">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-400 text-[11px] font-semibold tracking-wide">
                                <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <circle cx="12" cy="12" r="5" />
                                </svg>
                                <span>Playing Near You</span>
                            </span>

                            <p class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight leading-snug">
                                Organize or join a local cricket match in minutes
                            </p>

                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                Create a cricket team, track live scores, and compete in local turf tournaments around {{ $districtDisplay }}.
                            </p>

                            <div class="flex flex-col sm:flex-row lg:flex-wrap items-stretch sm:items-center gap-2.5 pt-1">
                                <a
                                    href="{{ route('local-cricket.teams.create') }}"
                                    wire:navigate
                                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 min-h-[40px] w-full sm:w-auto rounded-lg bg-emerald-600 hover:bg-emerald-700 text-slate-900 text-xs sm:text-sm font-semibold shadow-xs transition-colors"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                                    </svg>
                                    <span>Create Team</span>
                                </a>

                                <a
                                    href="{{ route('organise-tournaments-free') }}"
                                    wire:navigate
                                    class="inline-flex items-center justify-center px-4 py-2 min-h-[40px] w-full sm:w-auto rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-slate-900 text-xs sm:text-sm font-semibold shadow-xs transition-colors"
                                >
                                    How does it work &rarr;
                                </a>
                            </div>
                        </div>

                        <!-- Right Panel (~7 cols): Featured Match Card / Multi-Card Grid -->
                        <div class="lg:col-span-7 min-w-0 order-1 lg:order-2">
                            @if($delayedCityMatches->isNotEmpty())
                                <div class="rounded-2xl bg-white border border-amber-300 p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-sm font-bold text-slate-900">Delayed matches</h3>
                                        <span class="text-[11px] text-slate-500">{{ $delayedCityMatches->count() }} awaiting update</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @foreach($delayedCityMatches as $dm)
                                            <a href="{{ $dm->canonicalUrl() }}" wire:navigate class="rounded-xl border border-amber-200 bg-amber-50/60 p-3 space-y-1.5 hover:border-amber-400 transition-colors">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="{{ $dm->displayStatusBadgeClasses() }}">{{ $dm->displayStatusLabel() }}</span>
                                                    <span class="text-[11px] text-slate-600">{{ $dm->scheduled_at?->copy()->timezone('Asia/Kolkata')->format('d M, h:i A') }}</span>
                                                </div>
                                                <div class="text-sm font-semibold text-slate-900 leading-snug">{{ $dm->teamA?->name ?? 'Team A' }} <span class="text-slate-400 font-normal">vs</span> {{ $dm->teamB?->name ?? 'Team B' }}</div>
                                                @if($dm->delayPublicLine())
                                                    <p class="text-[11px] text-slate-700 break-words">{{ $dm->delayPublicLine() }}</p>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if($liveLocalMatch)
                                @php
                                    $cityLabel = $normalizeCity($liveLocalMatch->city ?: ($liveLocalMatch->ground_city ?: 'Yamunanagar'));
                                    $venueLabel = $normalizeCity($liveLocalMatch->ground_name ?: 'Yamunanagar Tejli Ground');
                                    $teamAName = $liveLocalMatch->teamA?->name ?? 'Team A';
                                    $teamBName = $liveLocalMatch->teamB?->name ?? 'Team B';
                                    $latestInning = $liveLocalMatch->innings->sortByDesc('inning_number')->first();
                                @endphp
                                <article class="group relative rounded-2xl bg-white border border-emerald-500/30 hover:border-emerald-400/60 p-4 sm:p-5 shadow-[0_8px_24px_-12px_rgba(0,0,0,0.65)] transition-colors focus-within:ring-2 focus-within:ring-emerald-400">
                                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3.5 border-b border-slate-200/80">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-400">
                                                {{ $cityLabel }}
                                            </span>
                                            <span class="text-slate-600" aria-hidden="true">&bull;</span>
                                            <span class="text-xs text-slate-700">
                                                {{ $liveLocalMatch->starts_at ? $liveLocalMatch->starts_at->timezone('Asia/Kolkata')->format('d M, h:i A') : 'Live Now' }}
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            @if($liveLocalMatch->overs)
                                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-300 text-slate-800 text-[11px] font-medium">
                                                    {{ $liveLocalMatch->overs }} Overs
                                                </span>
                                            @endif
                                            <span class="{{ $liveLocalMatch->displayStatusBadgeClasses() }}">
                                                {{ $liveLocalMatch->displayStatusLabel() }}
                                            </span>
                                        </div>
                                    </div>

                                    <h3 class="sr-only">{{ $teamAName }} vs {{ $teamBName }}</h3>

                                    <div class="py-4 space-y-3">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="w-9 h-9 rounded-full bg-emerald-500/15 border border-emerald-500/35 text-emerald-300 text-xs font-bold flex items-center justify-center shrink-0" aria-hidden="true">
                                                    {{ $teamInitials($teamAName) }}
                                                </span>
                                                <span class="text-sm sm:text-base font-semibold text-slate-900 truncate">{{ $teamAName }}</span>
                                            </div>
                                            @if($latestInning && (int) $latestInning->batting_team_id === (int) $liveLocalMatch->team_a_id)
                                                <span class="text-sm sm:text-base font-bold text-emerald-400 tabular-nums shrink-0">
                                                    {{ $latestInning->total_runs }}/{{ $latestInning->wickets }} ({{ intdiv($latestInning->legal_balls, 6) }}.{{ $latestInning->legal_balls % 6 }})
                                                </span>
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="w-9 h-9 rounded-full bg-slate-100 border border-slate-300 text-slate-800 text-xs font-bold flex items-center justify-center shrink-0" aria-hidden="true">
                                                    {{ $teamInitials($teamBName) }}
                                                </span>
                                                <span class="text-sm sm:text-base font-semibold text-slate-900 truncate">{{ $teamBName }}</span>
                                            </div>
                                            @if($latestInning && (int) $latestInning->batting_team_id === (int) $liveLocalMatch->team_b_id)
                                                <span class="text-sm sm:text-base font-bold text-emerald-400 tabular-nums shrink-0">
                                                    {{ $latestInning->total_runs }}/{{ $latestInning->wickets }} ({{ intdiv($latestInning->legal_balls, 6) }}.{{ $latestInning->legal_balls % 6 }})
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between gap-3 pt-3.5 border-t border-slate-200/80">
                                        <div class="flex items-center gap-1.5 text-xs text-slate-700 min-w-0">
                                            <svg class="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" />
                                                <circle cx="12" cy="11" r="2.2" />
                                            </svg>
                                            <span class="truncate">{{ $venueLabel }}</span>
                                        </div>
                                        <a
                                            href="{{ $liveLocalMatch->canonicalUrl() }}"
                                            wire:navigate
                                            aria-label="View match details for {{ $teamAName }} vs {{ $teamBName }}"
                                            class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-emerald-400 hover:text-emerald-300 transition-colors shrink-0 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 after:absolute after:inset-0"
                                        >
                                            <span>View Match</span>
                                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                                            </svg>
                                        </a>
                                    </div>
                                </article>
                            @elseif($upcomingLocalMatches->count() > 1)
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    @foreach($upcomingLocalMatches as $lm)
                                        @php
                                            $cityLabel = $normalizeCity($lm->city ?: ($lm->ground_city ?: 'Yamunanagar'));
                                            $venueLabel = $normalizeCity($lm->ground_name ?: 'Yamunanagar Tejli Ground');
                                            $teamAName = $lm->teamA?->name ?? 'Team A';
                                            $teamBName = $lm->teamB?->name ?? 'Team B';
                                        @endphp
                                        <article class="group relative rounded-2xl bg-white border border-slate-200 hover:border-emerald-500/45 p-4 shadow-[0_8px_24px_-12px_rgba(0,0,0,0.6)] transition-colors focus-within:ring-2 focus-within:ring-emerald-400 flex flex-col justify-between gap-3.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-400">
                                                    {{ $cityLabel }}
                                                </span>
                                                <div class="flex items-center gap-1.5">
                                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-300 text-slate-800 text-[11px] font-medium">
                                                        {{ $lm->overs }} Overs
                                                    </span>
                                                    <span class="{{ $lm->displayStatusBadgeClasses() }}">
                                                        {{ $lm->displayStatusLabel() }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div>
                                                <div class="text-xs text-slate-400 mb-2">
                                                    {{ $lm->starts_at ? $lm->starts_at->timezone('Asia/Kolkata')->format('d M, h:i A') : '25 Dec, 04:00 PM' }}
                                                </div>
                                                <h3 class="text-sm font-semibold text-slate-900 leading-snug">
                                                    {{ $teamAName }} <span class="text-slate-400 font-normal">vs</span> {{ $teamBName }}
                                                </h3>
                                            </div>

                                            <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-200/80">
                                                <div class="flex items-center gap-1.5 text-xs text-slate-700 min-w-0">
                                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" />
                                                        <circle cx="12" cy="11" r="2.2" />
                                                    </svg>
                                                    <span class="truncate">{{ $venueLabel }}</span>
                                                </div>
                                                <a
                                                    href="{{ $lm->canonicalUrl() }}"
                                                    wire:navigate
                                                    aria-label="View match details for {{ $teamAName }} vs {{ $teamBName }}"
                                                    class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-400 hover:text-emerald-300 transition-colors shrink-0 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 after:absolute after:inset-0"
                                                >
                                                    <span>View Match</span>
                                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                                                    </svg>
                                                </a>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            @elseif($upcomingLocalMatches->isEmpty() && $completedTodayCityMatches->isEmpty())
                                <div class="rounded-2xl bg-white border border-slate-200 shadow-xs p-6 sm:p-8 text-center space-y-3">
                                    <div class="w-11 h-11 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mx-auto">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                            <path d="M12 8v4l2.5 2.5" />
                                        </svg>
                                    </div>
                                    <h3 class="text-base sm:text-lg font-bold text-slate-900">
                                        No matches in {{ $districtDisplay }} right now
                                    </h3>
                                    <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
                                        There is not any match in your city right now, but you can organise a cricket match or tournament free of cost.
                                    </p>
                                    <div class="flex flex-wrap items-center justify-center gap-2.5 pt-2">
                                        <a
                                            href="{{ route('local-cricket.tournaments.create') }}"
                                            wire:navigate
                                            class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-slate-900 text-xs sm:text-sm font-semibold shadow-xs transition-colors"
                                        >
                                            Organise Match Free
                                        </a>
                                        <a
                                            href="{{ route('organise-tournaments-free') }}"
                                            wire:navigate
                                            class="inline-flex items-center justify-center gap-1 px-4 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-slate-900 text-xs sm:text-sm font-semibold shadow-xs transition-colors"
                                        >
                                            <span>How does it work - Get more info</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    </div>
                                </div>
                            @elseif($upcomingLocalMatches->isNotEmpty())
                                @php
                                    $singleMatch = $upcomingLocalMatches->first();
                                    $cardCity = $singleMatch ? $normalizeCity($singleMatch->city ?: ($singleMatch->ground_city ?: 'Yamunanagar')) : 'Yamunanagar';
                                    $cardDateTime = ($singleMatch && $singleMatch->starts_at)
                                        ? $singleMatch->starts_at->timezone('Asia/Kolkata')->format('d M, h:i A')
                                        : '25 Dec, 04:00 PM';
                                    $cardOvers = $singleMatch?->overs ?? 5;
                                    $cardTeamA = $singleMatch?->teamA?->name ?? 'Gandhinagar Club';
                                    $cardTeamB = $singleMatch?->teamB?->name ?? '5v5 Turf Ynr';
                                    $cardVenue = $singleMatch ? $normalizeCity($singleMatch->ground_name ?: 'Yamunanagar Tejli Ground') : 'Yamunanagar Tejli Ground';
                                    $cardUrl = $singleMatch ? $singleMatch->canonicalUrl() : route('local-cricket.landing');
                                @endphp
                                <article class="group relative rounded-2xl bg-white border border-emerald-500/25 hover:border-emerald-400/55 p-4 sm:p-5 shadow-[0_8px_24px_-12px_rgba(0,0,0,0.65)] transition-colors focus-within:ring-2 focus-within:ring-emerald-400">
                                    <!-- Top Row -->
                                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-200/80">
                                        <div class="space-y-0.5 min-w-0">
                                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-400">
                                                {{ $cardCity }}
                                            </div>
                                            <div class="text-xs text-slate-700">
                                                {{ $cardDateTime }}
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="px-2.5 py-1 rounded-full bg-slate-100 border border-slate-300 text-slate-800 text-[11px] font-medium">
                                                {{ $cardOvers }} Overs
                                            </span>
                                            <span class="{{ $singleMatch ? $singleMatch->displayStatusBadgeClasses() : 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold border-emerald-500/40 bg-emerald-500/15 text-emerald-700' }}">
                                                {{ $singleMatch ? $singleMatch->displayStatusLabel() : 'Upcoming' }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Matchup Row -->
                                    <div class="py-5 sm:py-6">
                                        <h3 class="sr-only">{{ $cardTeamA }} vs {{ $cardTeamB }}</h3>
                                        <div class="flex items-center justify-between gap-3 sm:gap-4">
                                            <div class="flex flex-col sm:flex-row items-center gap-2.5 flex-1 min-w-0 text-center sm:text-left">
                                                <span class="w-11 h-11 rounded-full bg-emerald-500/15 border border-emerald-500/35 text-emerald-300 text-sm font-bold flex items-center justify-center shrink-0" aria-hidden="true">
                                                    {{ $teamInitials($cardTeamA) }}
                                                </span>
                                                <span class="text-sm sm:text-base font-bold text-slate-900 leading-snug break-words">
                                                    {{ $cardTeamA }}
                                                </span>
                                            </div>

                                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-300 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                                VS
                                            </span>

                                            <div class="flex flex-col sm:flex-row-reverse items-center gap-2.5 flex-1 min-w-0 text-center sm:text-right">
                                                <span class="w-11 h-11 rounded-full bg-slate-100 border border-slate-300 text-slate-800 text-sm font-bold flex items-center justify-center shrink-0" aria-hidden="true">
                                                    {{ $teamInitials($cardTeamB) }}
                                                </span>
                                                <span class="text-sm sm:text-base font-bold text-slate-900 leading-snug break-words">
                                                    {{ $cardTeamB }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bottom Row -->
                                    <div class="flex items-center justify-between gap-3 pt-3.5 border-t border-slate-200/80">
                                        <div class="flex items-center gap-1.5 text-xs text-slate-700 min-w-0">
                                            <svg class="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" />
                                                <circle cx="12" cy="11" r="2.2" />
                                            </svg>
                                            <span class="truncate">{{ $cardVenue }}</span>
                                        </div>

                                        <a
                                            href="{{ $cardUrl }}"
                                            wire:navigate
                                            aria-label="View match details for {{ $cardTeamA }} vs {{ $cardTeamB }}"
                                            class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-emerald-400 hover:text-emerald-300 transition-colors shrink-0 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 after:absolute after:inset-0"
                                        >
                                            <span>View Match</span>
                                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                                            </svg>
                                        </a>
                                    </div>
                                </article>
                            @endif

                            @if($completedTodayCityMatches->isNotEmpty())
                                <div class="mt-3.5 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2 px-1">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                            Today's Results in {{ $districtDisplay }}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-1 {{ $completedTodayCityMatches->count() > 1 ? 'sm:grid-cols-2' : '' }} gap-3.5">
                                        @foreach($completedTodayCityMatches as $lm)
                                            @php
                                                $cityLabel = $normalizeCity($lm->city ?: ($lm->ground_city ?: $districtDisplay));
                                                $venueLabel = $normalizeCity($lm->ground_name ?: $cityLabel);
                                                $teamAName = $lm->teamA?->name ?? 'Team A';
                                                $teamBName = $lm->teamB?->name ?? 'Team B';
                                                $inningsByTeam = collect($lm->innings ?? [])->keyBy('batting_team_id');
                                                $innA = $inningsByTeam->get($lm->team_a_id);
                                                $innB = $inningsByTeam->get($lm->team_b_id);
                                            @endphp
                                            <article class="group relative rounded-2xl bg-white border border-slate-200 hover:border-emerald-500/45 p-4 shadow-[0_8px_24px_-12px_rgba(0,0,0,0.45)] transition-colors focus-within:ring-2 focus-within:ring-emerald-400 flex flex-col justify-between gap-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                                        {{ $cityLabel }} &middot; Today
                                                    </span>
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-300 text-slate-800 text-[11px] font-medium">
                                                            {{ $lm->overs }} Overs
                                                        </span>
                                                        <span class="{{ $lm->displayStatusBadgeClasses() }}">
                                                            {{ $lm->displayStatusLabel() }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="space-y-1.5">
                                                    <div class="flex items-center justify-between gap-2 text-sm">
                                                        <span class="font-semibold text-slate-900 truncate">{{ $teamAName }}</span>
                                                        <span class="font-bold text-slate-900 tabular-nums shrink-0">
                                                            @if($innA)
                                                                {{ $innA->total_runs }}/{{ $innA->wickets }} <span class="text-[11px] font-normal text-slate-500">({{ $innA->overs_display }})</span>
                                                            @else
                                                                <span class="text-xs font-normal text-slate-400">-</span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                    <div class="flex items-center justify-between gap-2 text-sm">
                                                        <span class="font-semibold text-slate-900 truncate">{{ $teamBName }}</span>
                                                        <span class="font-bold text-slate-900 tabular-nums shrink-0">
                                                            @if($innB)
                                                                {{ $innB->total_runs }}/{{ $innB->wickets }} <span class="text-[11px] font-normal text-slate-500">({{ $innB->overs_display }})</span>
                                                            @else
                                                                <span class="text-xs font-normal text-slate-400">-</span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                    @if(!empty($lm->result_text))
                                                        <p class="text-xs font-semibold text-emerald-700 pt-1">
                                                            {{ $lm->result_text }}
                                                        </p>
                                                    @endif
                                                </div>

                                                <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-200/80">
                                                    <div class="flex items-center gap-1.5 text-xs text-slate-700 min-w-0">
                                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10Z" />
                                                            <circle cx="12" cy="11" r="2.2" />
                                                        </svg>
                                                        <span class="truncate">{{ $venueLabel }}</span>
                                                    </div>
                                                    <a
                                                        href="{{ $lm->canonicalUrl() }}"
                                                        wire:navigate
                                                        aria-label="View scorecard for {{ $teamAName }} vs {{ $teamBName }}"
                                                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 hover:text-emerald-700 transition-colors shrink-0 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 after:absolute after:inset-0"
                                                    >
                                                        <span>Scorecard</span>
                                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                            <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                                                        </svg>
                                                    </a>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <script type="application/ld+json">{!! json_encode($localMatchJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
                </section>

                <!-- 3. Quick Navigation Pills -->
                <nav aria-label="Quick Navigation" class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
                    <a href="#matches-hub" class="shrink-0 px-3 py-1.5 rounded-full bg-[var(--cp-panel)] border border-[var(--cp-line)] hover:border-amber-400/50 text-xs font-medium text-[var(--cp-text)] transition-colors">
                        Trending
                    </a>
                    <a href="{{ route('series.index') }}" wire:navigate class="shrink-0 px-3 py-1.5 rounded-full bg-[var(--cp-panel)] border border-[var(--cp-line)] hover:border-amber-400/50 text-xs font-medium text-[var(--cp-text)] transition-colors">
                        Series
                    </a>
                    <a href="{{ route('series.index') }}" wire:navigate class="shrink-0 px-3 py-1.5 rounded-full bg-[var(--cp-panel)] border border-[var(--cp-line)] hover:border-amber-400/50 text-xs font-medium text-[var(--cp-text)] transition-colors">
                        Points Table
                    </a>
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="shrink-0 px-3 py-1.5 rounded-full bg-[var(--cp-panel)] border border-[var(--cp-line)] hover:border-amber-400/50 text-xs font-medium text-[var(--cp-text)] transition-colors">
                        Stats
                    </a>
                </nav>

                <!-- 6. City Top Performers Strip (Local Engagement) -->
                @php
                    $topBatter = $topLocalBatter ?? null;
                    $topBowler = $topLocalBowler ?? null;
                @endphp
                <section class="space-y-2 mt-2">
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="text-xs sm:text-sm font-semibold text-[var(--cp-text)]">City Top Performers</h2>
                        <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-xs font-medium text-emerald-400 hover:text-emerald-300 transition-colors">
                            Leaderboard &rsaquo;
                        </a>
                    </div>
                    <div class="flex overflow-x-auto snap-x snap-mandatory gap-3 no-scrollbar md:grid md:grid-cols-2 md:overflow-visible">
                        <div class="w-[78%] sm:w-[48%] md:w-auto shrink-0 snap-start rounded-xl bg-[var(--cp-panel)] border border-[var(--cp-line)] p-3 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-amber-500/15 border border-amber-500/30 flex items-center justify-center text-sm shrink-0">
                                🏏
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-medium uppercase tracking-wider text-amber-400">Top Run-Scorer</div>
                                <div class="text-xs sm:text-sm font-semibold text-[var(--cp-text)] truncate">
                                    {{ $topBatter['name'] ?? 'Season Opening Soon' }}
                                </div>
                                <div class="text-[11px] text-[var(--cp-muted)] truncate">
                                    {{ isset($topBatter['runs']) ? $topBatter['runs'] . ' Runs • ' . ($topBatter['city'] ?? 'Local') : 'Score local matches to rank' }}
                                </div>
                            </div>
                        </div>

                        <div class="w-[78%] sm:w-[48%] md:w-auto shrink-0 snap-start rounded-xl bg-[var(--cp-panel)] border border-[var(--cp-line)] p-3 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-sm shrink-0">
                                🎯
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-medium uppercase tracking-wider text-emerald-400">Top Wicket-Taker</div>
                                <div class="text-xs sm:text-sm font-semibold text-[var(--cp-text)] truncate">
                                    {{ $topBowler['name'] ?? 'Season Opening Soon' }}
                                </div>
                                <div class="text-[11px] text-[var(--cp-muted)] truncate">
                                    {{ isset($topBowler['wickets']) ? $topBowler['wickets'] . ' Wkts • ' . ($topBowler['city'] ?? 'Local') : 'Bowl in local leagues to rank' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 5. Top Cricket News Section -->
                @if(($featuredNews ?? collect())->isNotEmpty() || ($recentNews ?? collect())->isNotEmpty())
                    @php
                        $feedNews = ($featuredNews ?? collect())->merge($recentNews ?? collect())->unique('id')->take(5);
                        $heroNews = $feedNews->first();
                        $listNews = $feedNews->slice(1, 4);

                        $resolveNewsThumb = static function ($article): ?string {
                            $rawThumb = $article->resolved_image_url
                                ?? $article->featured_image
                                ?? $article->image
                                ?? $article->image_url
                                ?? $article->thumbnail
                                ?? $article->banner
                                ?? null;
                            if (empty($rawThumb) || !is_string($rawThumb)) {
                                return null;
                            }
                            $rawThumb = trim($rawThumb);
                            if (str_starts_with($rawThumb, 'http://') || str_starts_with($rawThumb, 'https://')) {
                                return $rawThumb;
                            }
                            $cleanPath = preg_replace('#^(public/|storage/)+#', '', ltrim($rawThumb, '/'));
                            return asset('storage/' . ltrim($cleanPath, '/'));
                        };
                    @endphp
                    <section class="cricket-card mt-2">
                        <div class="cricket-card-header">
                            <h2 class="text-xs sm:text-sm font-semibold text-[var(--cp-text)] flex items-center gap-1.5">
                                <span aria-hidden="true">📰</span> Top Cricket News
                            </h2>
                            <a href="{{ route('news.index') }}" wire:navigate class="text-xs font-medium text-amber-400 hover:text-amber-300 transition-colors">
                                More &rsaquo;
                            </a>
                        </div>
                        <div class="cricket-card-body grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            @if($heroNews)
                                @php
                                    $heroThumb = $resolveNewsThumb($heroNews);
                                    $heroCategory = match($heroNews->category ?? 'news') {
                                        'pitch_report' => 'Pitch Report',
                                        'prediction' => 'Prediction',
                                        'fantasy_tips' => 'Fantasy Tips',
                                        default => 'News',
                                    };
                                @endphp
                                <a href="{{ route('news.show', ['article' => $heroNews->slug]) }}" wire:navigate class="block rounded-xl bg-white hover:bg-slate-50 border border-slate-200 hover:border-amber-500/40 overflow-hidden transition-colors group">
                                    @if($heroThumb)
                                        <img src="{{ route('img.opt', ['src' => $heroThumb, 'w' => 640, 'h' => 360, 'q' => 78]) }}" alt="{{ $heroNews->title }}" loading="lazy" decoding="async" class="aspect-video w-full object-cover block border-b border-slate-200" />
                                    @endif
                                    <div class="p-3 space-y-1.5">
                                        <div class="flex items-center gap-2 text-[11px] text-[#64748B]">
                                            <span class="text-amber-400 font-medium">{{ $heroCategory }}</span>
                                            <span>•</span>
                                            <span>{{ $heroNews->published_at ? $heroNews->published_at->diffForHumans() : ($heroNews->created_at ? $heroNews->created_at->diffForHumans() : 'Recent') }}</span>
                                        </div>
                                        <h3 class="line-clamp-2 text-sm font-semibold text-brand-navy group-hover:text-amber-400 transition-colors leading-snug">
                                            {{ $heroNews->title }}
                                        </h3>
                                    </div>
                                </a>
                            @endif

                            <div class="space-y-2.5">
                                @foreach($listNews as $article)
                                    @php
                                        $thumb = $resolveNewsThumb($article);
                                    @endphp
                                    <a href="{{ route('news.show', ['article' => $article->slug]) }}" wire:navigate class="flex items-center gap-3 p-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 hover:border-amber-500/40 transition-colors group">
                                        @if(!empty($thumb))
                                            <img src="{{ route('img.opt', ['src' => $thumb, 'w' => 128, 'h' => 128, 'q' => 78]) }}" alt="{{ $article->title }}" width="56" height="56" loading="lazy" decoding="async" onerror="this.style.display='none'" class="w-14 h-14 rounded-lg object-cover block shrink-0 border border-slate-200" />
                                        @else
                                            <div class="w-14 h-14 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 text-amber-500/80 text-base">
                                                🏏
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <h3 class="line-clamp-2 text-xs sm:text-sm font-medium text-brand-navy group-hover:text-amber-400 transition-colors leading-snug">
                                                {{ $article->title }}
                                            </h3>
                                            <div class="mt-1 text-[10px] text-[#64748B]">
                                                {{ $article->published_at ? $article->published_at->diffForHumans() : ($article->created_at ? $article->created_at->diffForHumans() : 'Recent') }}
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif
            </main>

            <!-- SIDEBAR RAIL: Sports Pulse & Community Widgets (Right, 4-cols on desktop) -->
            <aside class="cricket-rail hidden lg:flex lg:flex-col lg:gap-4 lg:px-2">
                {{-- 1. My Cricket Card --}}
                <x-sidebar.my-cricket-card
                    :user="auth()->user()"
                    :team="$sidebarUserTeam ?? null"
                    :next-match="$sidebarNextMatch ?? null"
                    :pending-challenge-count="$sidebarPendingChallenges ?? 0"
                />

                {{-- 2. Open Challenges Near You --}}
                <x-sidebar.open-challenges
                    :challenges="$sidebarChallengesData['items'] ?? collect()"
                    :heading="$sidebarChallengesData['heading'] ?? 'Open Challenges'"
                />

                {{-- 3. Ad Banner Slot (Desktop Right) --}}
                <x-ad-banner placement="desktop_right" />

                {{-- 4. Live & Upcoming Local Matches (fallback to Recent Local Results) --}}
                <x-sidebar.local-matches
                    :matches="$sidebarLocalMatches ?? collect()"
                    :heading="$sidebarMatchesHeading ?? 'Local Matches'"
                    :is-fallback-results="$sidebarMatchesFallbackResults ?? false"
                />

                {{-- 5. Tournaments Near You --}}
                <x-sidebar.tournaments
                    :tournaments="$sidebarTournamentsData['items'] ?? collect()"
                    :heading="$sidebarTournamentsData['heading'] ?? 'Tournaments Near You'"
                />

                {{-- 6. International Pulse (Next India Match + ICC Rankings Top 5 Tabs) --}}
                <x-sidebar.international-pulse
                    :next-india-match="$sidebarNextIndiaMatch ?? null"
                    :rankings="$sidebarRankings ?? []"
                />
            </aside>

        </div>
    </div>

    <!-- Players Around You Slider Section -->
    @if(isset($nearbyPlayers) && $nearbyPlayers->isNotEmpty())
        <section class="max-w-[1480px] mx-auto w-full px-3 sm:px-6 pt-2 pb-4">
            <div class="rounded-2xl bg-white border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-extrabold text-brand-navy tracking-tight">
                            Players Around You
                        </h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            @if(!empty($userCity))
                                Connect with cricketers near <span class="font-semibold text-brand-navy">{{ $userCity }}</span> and across India.
                            @else
                                Connect with local batsmen, bowlers, all-rounders &amp; wicketkeepers.
                            @endif
                        </p>
                    </div>
                    <a
                        href="{{ route('local-cricket.players.index') }}"
                        wire:navigate
                        class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-brand-navy-soft hover:bg-slate-200 text-brand-navy text-xs font-bold transition"
                    >
                        <span>View All</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                @if(session('friend_request_status'))
                    <div class="px-3 py-1.5 rounded-lg bg-brand-lime-soft border border-lime-300 text-brand-lime-ink text-xs font-semibold">
                        {{ session('friend_request_status') }}
                    </div>
                @endif

                <div class="flex gap-4 overflow-x-auto no-scrollbar snap-x snap-mandatory pb-2 pt-0.5">
                    @foreach($nearbyPlayers as $player)
                        <x-local-player-card
                            wire:key="home-player-card-{{ $player->id }}"
                            :player="$player"
                            :record="$nearbyPlayerRecords[$player->id] ?? ['played' => 0, 'won' => 0, 'lost' => 0]"
                            :friend-state="$nearbyFriendStates[$player->id] ?? null"
                            :return-uri="url('/')"
                            class="w-[260px] sm:w-[276px] shrink-0 snap-start"
                        />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Teams Available for Challenge (Open Matches Carousel) -->
    <section class="max-w-[1480px] mx-auto w-full px-3 sm:px-6 pt-1 pb-4" aria-labelledby="open-matches-carousel-heading">
        @if(($openMatchCarousel ?? collect())->isEmpty())
            <div class="rounded-2xl bg-gradient-to-r from-emerald-50 via-white to-amber-50 border border-emerald-200/80 px-4 py-3.5 sm:px-5 sm:py-4 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="open-matches-carousel-heading" class="text-sm font-extrabold text-brand-navy">
                        Teams Available for Challenge
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        No open matches near you yet. Create an Open Match and find your opponent.
                    </p>
                </div>
                <a href="{{ route('local-cricket.matches.create') }}"
                   class="shrink-0 inline-flex items-center justify-center px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide shadow-xs transition">
                    Create Open Match
                </a>
            </div>
        @else
            <div class="rounded-2xl bg-white border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5 overflow-hidden" x-data>
                <div class="flex items-start sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="open-matches-carousel-heading" class="text-sm sm:text-base font-extrabold text-brand-navy tracking-tight">
                            Teams Available for Challenge
                        </h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            @if(!empty($openMatchCity))
                                Open matches near <span class="font-semibold text-brand-navy">{{ $openMatchCity }}</span>
                            @else
                                Open Matches Near You. Would you like to challenge them?
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <div class="hidden md:flex items-center gap-1.5">
                            <button type="button"
                                    @click="$refs.omTrack.scrollBy({ left: -320, behavior: 'smooth' })"
                                    aria-label="Previous open matches"
                                    class="w-8 h-8 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center text-sm font-bold transition">
                                &lsaquo;
                            </button>
                            <button type="button"
                                    @click="$refs.omTrack.scrollBy({ left: 320, behavior: 'smooth' })"
                                    aria-label="Next open matches"
                                    class="w-8 h-8 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center text-sm font-bold transition">
                                &rsaquo;
                            </button>
                        </div>

                        <a href="{{ route('local-cricket.challenges.open') }}"
                           wire:navigate
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-brand-navy-soft hover:bg-slate-200 text-brand-navy text-xs font-bold transition">
                            <span>View All</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>

                <div x-ref="omTrack" class="flex gap-3 overflow-x-auto no-scrollbar snap-x snap-mandatory pb-1">
                    @foreach($openMatchCarousel as $om)
                        @php
                            $omTeam = $om->challengerTeam;
                            $omTeamName = $omTeam?->name ?? 'Cricket Team';
                            $omDateTime = ($om->match_date?->format('d M') ?? '')
                                . ($om->start_time ? ', ' . \Carbon\Carbon::parse($om->start_time)->format('h:i A') : '');
                            $omPublicUrl = $om->shareUrl();
                        @endphp
                        <article class="w-[272px] sm:w-[290px] lg:w-[300px] shrink-0 snap-start rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-400 p-3.5 flex flex-col justify-between gap-3 transition">
                            <a href="{{ $omPublicUrl }}" class="block space-y-2.5 min-w-0">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if($omTeam?->logo_path)
                                        <img src="{{ asset('storage/' . $omTeam->logo_path) }}"
                                             alt="{{ $omTeamName }}"
                                             loading="lazy"
                                             class="w-10 h-10 rounded-xl object-cover border border-slate-200 bg-white shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-800 font-extrabold text-xs flex items-center justify-center shrink-0">
                                            {{ strtoupper(mb_substr(trim($omTeamName), 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-extrabold text-slate-900 truncate">{{ $omTeamName }}</h3>
                                        <p class="text-[11px] font-semibold text-emerald-700 truncate">{{ $omDateTime }}</p>
                                    </div>
                                </div>

                                <div class="text-xs text-slate-600 space-y-1">
                                    <div class="truncate font-medium text-slate-800">
                                        {{ $om->ground_name ?: 'Ground TBD' }}{{ $om->target_district ? ', ' . $om->target_district : '' }}
                                    </div>
                                    <div class="text-[11px] text-slate-600">
                                        {{ ucfirst($om->ball_type) }} Ball &bull; {{ $om->overs }} Overs &bull; {{ $om->players_per_side }}v{{ $om->players_per_side }}
                                    </div>
                                    @if(filled($om->match_fee) || filled($om->prize))
                                        <div class="flex flex-wrap gap-x-2.5 gap-y-0.5 text-[11px] pt-0.5">
                                            @if(filled($om->match_fee))
                                                <span class="font-semibold text-amber-800">Fee: {{ $om->match_fee }}</span>
                                            @endif
                                            @if(filled($om->prize))
                                                <span class="font-semibold text-emerald-800">Prize: {{ $om->prize }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </a>

                            <a href="{{ $omPublicUrl }}"
                               class="w-full inline-flex items-center justify-center py-2 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide shadow-xs transition">
                                Challenge Now
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <!-- 7. Local Cricket Testimonials Section (Above Footer) -->
    <section class="max-w-[1480px] mx-auto w-full px-3 sm:px-6 pb-8">
        <div class="space-y-3">
            <div class="px-0.5">
                <h2 class="text-sm sm:text-base font-semibold text-[var(--cp-text)]">
                    Trusted by Local Cricket Communities
                </h2>
                <p class="text-xs text-[var(--cp-muted)] mt-0.5">
                    Built for city leagues, weekend squads, and grassroots scorers across India.
                </p>
            </div>

            <div class="flex overflow-x-auto snap-x snap-mandatory gap-3 no-scrollbar pb-1 md:grid md:grid-cols-3 md:gap-4 md:overflow-visible">
                <article class="w-[82%] sm:w-[60%] md:w-auto shrink-0 snap-start rounded-xl bg-[var(--cp-panel)] border border-[var(--cp-line)] p-4 flex flex-col justify-between gap-3">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        &ldquo;Ball-by-ball live scoring and instant scorecard links made our 16-team weekend league feel like a broadcast tournament. Every player's stats updated in real time.&rdquo;
                    </p>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-[var(--cp-line)]/60">
                        <div>
                            <div class="text-xs font-semibold text-[var(--cp-text)]">Rohan Deshmukh</div>
                            <div class="text-[11px] text-[var(--cp-muted)]">Pune</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-700 text-[10px] font-medium">
                            Tournament Organizer
                        </span>
                    </div>
                </article>

                <article class="w-[82%] sm:w-[60%] md:w-auto shrink-0 snap-start rounded-xl bg-[var(--cp-panel)] border border-[var(--cp-line)] p-4 flex flex-col justify-between gap-3">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        &ldquo;Managing verified squads and sharing live match links in our WhatsApp group takes seconds. Opponents and friends follow every over from work or home.&rdquo;
                    </p>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-[var(--cp-line)]/60">
                        <div>
                            <div class="text-xs font-semibold text-[var(--cp-text)]">Arjun Mehta</div>
                            <div class="text-[11px] text-[var(--cp-muted)]">Jaipur</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-amber-500/10 border border-amber-500/25 text-amber-700 text-[10px] font-medium">
                            Team Captain
                        </span>
                    </div>
                </article>

                <article class="w-[82%] sm:w-[60%] md:w-auto shrink-0 snap-start rounded-xl bg-[var(--cp-panel)] border border-[var(--cp-line)] p-4 flex flex-col justify-between gap-3">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        &ldquo;Scoring 20-over club matches on mobile is effortless—wides, no-balls, and strike rotation are one tap away, with clean NRR and points tables.&rdquo;
                    </p>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-[var(--cp-line)]/60">
                        <div>
                            <div class="text-xs font-semibold text-[var(--cp-text)]">Karthik Nair</div>
                            <div class="text-[11px] text-[var(--cp-muted)]">Bengaluru</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-sky-500/10 border border-sky-500/25 text-sky-400 text-[10px] font-medium">
                            Club Scorer
                        </span>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- Desktop Global Footer -->
    <x-footer />

    <!-- Mobile Sticky Navigation Bar -->
    <x-bottom-nav />

    <x-local-cricket-guest-modal />
</div>
