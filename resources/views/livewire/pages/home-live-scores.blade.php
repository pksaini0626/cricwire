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
        activeTab: @js($activeTab),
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

    <!-- Homepage Top Sliding Battle Challenge Alert Bar (Logged-in Captains) -->
    @if(($captainAlertBattles ?? collect())->isNotEmpty())
        <div class="bg-gradient-to-r from-amber-500/20 via-emerald-500/15 to-amber-500/20 border-b border-amber-400/40 overflow-hidden">
            <div class="max-w-[1480px] mx-auto px-3 sm:px-6 py-2 flex items-center gap-3 overflow-x-auto no-scrollbar">
                <span class="px-2 py-0.5 rounded-md bg-amber-400 text-slate-950 text-[10px] font-black uppercase tracking-wider shrink-0 animate-pulse">
                    LIVE ARENA
                </span>
                <div class="flex items-center gap-4 min-w-0 animate-none">
                    @foreach($captainAlertBattles as $ab)
                        @php
                            $isPendingInvite = $ab->status === 'pending_accept';
                            $isXiReady = $ab->playing_xi_notified_at !== null && $ab->status === 'locked_live';
                            $challengerTag = $ab->challenger?->captainTitle() ?? 'Captain';
                            $bannerMsg = $isPendingInvite
                                ? "⚔️ {$challengerTag} challenged you for {$ab->match_title} ({$ab->modeLabel()})! Tap to Accept & Enter Draft Room"
                                : ($isXiReady
                                    ? "🏏 Playing XI Out: {$ab->match_title} ({$ab->modeLabel()})! Review & swap any benched player before lock"
                                    : "⚡ Live Draft Room Active: {$ab->match_title} ({$ab->modeLabel()})! Tap to Pick Your Squad →");
                        @endphp
                        <a
                            href="{{ route('games.battle.show', $ab->slug) }}"
                            wire:navigate
                            class="inline-flex items-center gap-2 text-xs font-semibold text-amber-200 hover:text-white whitespace-nowrap transition shrink-0"
                        >
                            <span>{{ $bannerMsg }}</span>
                            <span class="px-2 py-0.5 rounded bg-emerald-500 text-slate-950 text-[10px] font-black">Join →</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @php
        $allCurrentMatches = match($activeTab) {
            'upcoming' => $upcomingMatches,
            'finished' => $finishedMatches,
            default => $liveMatches,
        };
    @endphp

    <!-- Sub-Header Quick Action Strip (Series Pulse + Live Refresh) -->
    <section class="cricket-ticker-strip">
        <div class="max-w-[1480px] mx-auto px-4 sm:px-6 py-2 flex items-center justify-between gap-3 text-xs">
            <!-- Left: Pinned Label + Scrollable Series Pills with Right-Edge Gradient Fade -->
            <div class="flex items-center gap-2 flex-1 min-w-0">
                <span class="text-[10px] uppercase font-semibold text-slate-400 tracking-wider shrink-0 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> Top Hubs:
                </span>
                <div class="relative flex-1 min-w-0">
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pr-8 py-0.5">
                        <a href="{{ url('/cricket-schedule/upcoming/international') }}" wire:navigate class="px-2.5 py-1 rounded-full bg-[#111B2B] hover:bg-[#172337] border border-[#253248] text-[#94A3B8] hover:text-amber-400 transition whitespace-nowrap text-[11px] font-medium shrink-0 flex items-center gap-1.5">
                            <span>🏆</span> Champions Trophy
                        </a>
                        <a href="{{ url('/cricket-schedule/upcoming/t20-leagues') }}" wire:navigate class="px-2.5 py-1 rounded-full bg-[#111B2B] hover:bg-[#172337] border border-[#253248] text-[#94A3B8] hover:text-amber-400 transition whitespace-nowrap text-[11px] font-medium shrink-0 flex items-center gap-1.5">
                            <span>⚡</span> IPL 2026
                        </a>
                        <a href="{{ route('series.index') }}" wire:navigate class="px-2.5 py-1 rounded-full bg-[#111B2B] hover:bg-[#172337] border border-[#253248] text-[#94A3B8] hover:text-amber-400 transition whitespace-nowrap text-[11px] font-medium shrink-0 flex items-center gap-1.5">
                            <span>🌍</span> All Series →
                        </a>
                    </div>
                    <div class="pointer-events-none absolute right-0 top-0 bottom-0 w-8 bg-gradient-to-l from-[#020617] to-transparent" aria-hidden="true"></div>
                </div>
            </div>

            <!-- Right: Desktop Live Match Activity Counter & Refresh Action -->
            <div class="hidden md:flex items-center gap-2.5 shrink-0">
                <div class="flex items-center gap-1.5 text-[11px] text-[#94A3B8]">
                    <span class="w-2 h-2 rounded-full {{ $liveCount > 0 ? 'bg-[#EF233C] animate-pulse' : 'bg-[#64748B]' }}"></span>
                    <span class="font-medium">
                        <strong class="text-[#F8FAFC]">{{ $liveCount }}</strong> Live, 
                        <strong class="text-[#F8FAFC]">{{ $upcomingCount }}</strong> Upcoming
                    </span>
                </div>
                <button 
                    type="button" 
                    @click="refreshOnce()" 
                        :disabled="isRefreshing" 
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#111B2B] hover:bg-[#172337] border border-[#253248] hover:border-amber-500/40 text-xs font-semibold text-[#F8FAFC] transition active:scale-95 disabled:opacity-50"
                    title="Refresh Live Scores"
                >
                    <svg class="w-3.5 h-3.5 text-amber-400" :class="{ 'animate-spin': isRefreshing }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span x-text="isRefreshing ? 'Updating...' : 'Sync'">Sync</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Main Application Shell -->
    <div class="cricket-shell pb-28 md:pb-16">

        <!-- Top Optional Highlights / Pinned Banner (only takes space when banner exists) -->
        <x-pinned-banner />

        <!-- 2-Column Responsive Layout Grid -->
        <div class="cricket-grid">

            <!-- MAIN COLUMN: Match Stage (Left, 8-cols on desktop) -->
            <main class="cricket-stage">

                @if(!empty($recentResultStories) && count($recentResultStories) > 0)
                    <!-- Instagram-Style Last 24h Match Result Stories Strip & Interactive Viewer Modal -->
                    <section
                        wire:key="recent-result-stories-strip"
                        aria-label="Last 24 Hours Match Result Stories"
                        x-data="{
                            stories: @js($recentResultStories),
                            seenIds: [],
                            storyModalOpen: false,
                            activeIndex: 0,
                            progress: 0,
                            isPaused: false,
                            shareMenuOpen: false,
                            copiedToast: false,
                            failedFlags: {},
                            rafId: null,
                            lastTick: 0,
                            pressStartAt: 0,
                            touchStartX: 0,
                            durationMs: 6500,
                            storageKey: 'cricwire_seen_result_stories',
                            get activeStory() {
                                return this.stories[this.activeIndex] || null;
                            },
                            init() {
                                this.loadSeenIds();
                            },
                            destroy() {
                                this.stopTimer();
                                document.body.classList.remove('overflow-hidden');
                            },
                            loadSeenIds() {
                                const maxAgeMs = 48 * 60 * 60 * 1000;
                                const now = Date.now();
                                let validMap = {};
                                let changed = false;
                                try {
                                    const raw = localStorage.getItem(this.storageKey);
                                    if (raw) {
                                        const parsed = JSON.parse(raw);
                                        if (Array.isArray(parsed)) {
                                            parsed.forEach(item => {
                                                if (item && typeof item === 'object' && item.id) {
                                                    const ts = Number(item.ts || now);
                                                    if ((now - ts) <= maxAgeMs) {
                                                        validMap[String(item.id)] = ts;
                                                    } else {
                                                        changed = true;
                                                    }
                                                } else if (typeof item === 'string' || typeof item === 'number') {
                                                    validMap[String(item)] = now;
                                                    changed = true;
                                                }
                                            });
                                        } else if (parsed && typeof parsed === 'object') {
                                            Object.entries(parsed).forEach(([id, ts]) => {
                                                const numTs = Number(ts || 0);
                                                if (id && numTs > 0 && (now - numTs) <= maxAgeMs) {
                                                    validMap[String(id)] = numTs;
                                                } else {
                                                    changed = true;
                                                }
                                            });
                                        }
                                    }
                                } catch (e) {
                                    validMap = {};
                                    changed = true;
                                }
                                if (changed) {
                                    try {
                                        localStorage.setItem(this.storageKey, JSON.stringify(validMap));
                                    } catch (e) {}
                                }
                                this.seenIds = Object.keys(validMap);
                            },
                            markSeen(matchId) {
                                if (!matchId) return;
                                const key = String(matchId);
                                const maxAgeMs = 48 * 60 * 60 * 1000;
                                const now = Date.now();
                                let map = {};
                                try {
                                    const raw = localStorage.getItem(this.storageKey);
                                    const parsed = raw ? JSON.parse(raw) : {};
                                    if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                                        Object.entries(parsed).forEach(([id, ts]) => {
                                            const numTs = Number(ts || 0);
                                            if (id && numTs > 0 && (now - numTs) <= maxAgeMs) {
                                                map[String(id)] = numTs;
                                            }
                                        });
                                    }
                                } catch (e) {
                                    map = {};
                                }
                                map[key] = now;
                                try {
                                    localStorage.setItem(this.storageKey, JSON.stringify(map));
                                } catch (e) {}
                                if (!this.seenIds.includes(key)) {
                                    this.seenIds = [...this.seenIds, key];
                                }
                            },
                            openStory(idx) {
                                if (idx < 0 || idx >= this.stories.length) return;
                                this.activeIndex = idx;
                                this.progress = 0;
                                this.isPaused = false;
                                this.shareMenuOpen = false;
                                this.copiedToast = false;
                                this.storyModalOpen = true;
                                this.markSeen(this.stories[idx]?.match_id);
                                document.body.classList.add('overflow-hidden');
                                this.startTimer();
                            },
                            closeStory() {
                                this.storyModalOpen = false;
                                this.shareMenuOpen = false;
                                this.isPaused = false;
                                this.stopTimer();
                                document.body.classList.remove('overflow-hidden');
                            },
                            nextStory() {
                                this.shareMenuOpen = false;
                                if (this.activeIndex < this.stories.length - 1) {
                                    this.activeIndex++;
                                    this.progress = 0;
                                    this.markSeen(this.stories[this.activeIndex]?.match_id);
                                } else {
                                    this.closeStory();
                                }
                            },
                            prevStory() {
                                this.shareMenuOpen = false;
                                if (this.activeIndex > 0) {
                                    this.activeIndex--;
                                    this.progress = 0;
                                    this.markSeen(this.stories[this.activeIndex]?.match_id);
                                } else {
                                    this.progress = 0;
                                }
                            },
                            startTimer() {
                                this.stopTimer();
                                this.lastTick = performance.now();
                                const step = (now) => {
                                    if (!this.storyModalOpen) return;
                                    const delta = now - this.lastTick;
                                    this.lastTick = now;
                                    if (!this.isPaused && !this.shareMenuOpen) {
                                        this.progress += (delta / this.durationMs) * 100;
                                        if (this.progress >= 100) {
                                            this.progress = 0;
                                            this.nextStory();
                                            if (!this.storyModalOpen) return;
                                        }
                                    }
                                    this.rafId = requestAnimationFrame(step);
                                };
                                this.rafId = requestAnimationFrame(step);
                            },
                            stopTimer() {
                                if (this.rafId !== null) {
                                    cancelAnimationFrame(this.rafId);
                                    this.rafId = null;
                                }
                            },
                            handleZonePointerDown(e) {
                                this.pressStartAt = Date.now();
                                this.touchStartX = e?.clientX || 0;
                                this.isPaused = true;
                            },
                            handleZonePointerUp(side, e) {
                                const heldMs = Date.now() - this.pressStartAt;
                                const dx = (e?.clientX || 0) - this.touchStartX;
                                this.isPaused = false;
                                if (Math.abs(dx) > 45) {
                                    dx < 0 ? this.nextStory() : this.prevStory();
                                    return;
                                }
                                if (heldMs < 240) {
                                    side === 'prev' ? this.prevStory() : this.nextStory();
                                }
                            },
                            handleZonePointerCancel() {
                                this.isPaused = false;
                            },
                            buildShareText(s) {
                                if (!s) return '';
                                const lines = [
                                    `🏆 ${s.result_text}`,
                                    `🏏 ${s.team_a_short}: ${s.score_a} vs ${s.team_b_short}: ${s.score_b}`,
                                ];
                                if (s.man_of_the_match) {
                                    lines.push(`⭐ Player of the Match: ${s.man_of_the_match}`);
                                }
                                lines.push(`📊 Full Scorecard: ${s.detail_url}`);
                                return lines.join('\n');
                            },
                            async shareActiveStory() {
                                const s = this.activeStory;
                                if (!s) return;
                                const text = this.buildShareText(s);
                                if (navigator.share) {
                                    this.isPaused = true;
                                    try {
                                        await navigator.share({
                                            title: `${s.team_a_short} vs ${s.team_b_short} Result`,
                                            text,
                                            url: s.detail_url,
                                        });
                                        this.isPaused = false;
                                        return;
                                    } catch (err) {
                                        this.isPaused = false;
                                        if (err && err.name === 'AbortError') return;
                                    }
                                }
                                this.shareMenuOpen = !this.shareMenuOpen;
                            },
                            whatsappShareUrl() {
                                const s = this.activeStory;
                                if (!s) return '#';
                                return 'https://wa.me/?text=' + encodeURIComponent(this.buildShareText(s));
                            },
                            async copyShareLink() {
                                const s = this.activeStory;
                                if (!s) return;
                                const text = this.buildShareText(s);
                                try {
                                    if (navigator.clipboard && navigator.clipboard.writeText) {
                                        await navigator.clipboard.writeText(text);
                                    } else {
                                        const ta = document.createElement('textarea');
                                        ta.value = text;
                                        ta.setAttribute('readonly', '');
                                        ta.style.position = 'fixed';
                                        ta.style.opacity = '0';
                                        document.body.appendChild(ta);
                                        ta.select();
                                        document.execCommand('copy');
                                        document.body.removeChild(ta);
                                    }
                                    this.copiedToast = true;
                                    setTimeout(() => {
                                        this.copiedToast = false;
                                        this.shareMenuOpen = false;
                                    }, 1500);
                                } catch (e) {}
                            }
                        }"
                        @keydown.escape.window="storyModalOpen && closeStory()"
                        @keydown.arrow-right.window="storyModalOpen && nextStory()"
                        @keydown.arrow-left.window="storyModalOpen && prevStory()"
                        class="w-full min-w-0"
                    >
                        <!-- Ultra-Compact Section Header -->
                        <div class="flex items-center justify-between gap-2 px-1 mb-1">
                            <p class="text-[11px] tracking-wider text-slate-400 flex items-center gap-1.5">
                                Recent results
                            </p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] bg-slate-800/80 text-slate-300 border border-slate-700/70">
                                {{ count($recentResultStories) }} {{ count($recentResultStories) === 1 ? 'Result' : 'Results' }}
                            </span>
                        </div>

                        <!-- Circular Story Bubbles Strip -->
                        <div class="flex items-center gap-3.5 overflow-x-auto no-scrollbar py-1.5 px-1">
                            <template x-for="(story, idx) in stories" :key="story.match_id">
                                <button
                                    type="button"
                                    @click="openStory(idx)"
                                    class="w-[74px] shrink-0 flex flex-col items-center cursor-pointer group focus:outline-none"
                                    :aria-label="'Open result story for ' + story.team_a_short + ' vs ' + story.team_b_short"
                                >
                                     <!-- Outer Gradient Ring (Unseen vs Seen) -->
                                     <div
                                         class="w-14 h-14 rounded-full p-[2px] transition-transform duration-200 group-hover:scale-105"
                                         :class="seenIds.includes(story.match_id)
                                             ? 'bg-slate-700/80'
                                             : 'bg-gradient-to-tr from-amber-500 to-rose-500 shadow-md shadow-amber-500/20'"
                                     >
                                         <!-- Inner Dark Avatar Circle -->
                                         <div class="w-full h-full rounded-full bg-slate-950 border-2 border-slate-950 flex items-center justify-center relative overflow-hidden">
                                             <div class="flex items-center justify-center">
                                                 <!-- Team A Mini Flag / Monogram -->
                                                 <div class="w-6 h-6 rounded-full border border-slate-700/90 bg-slate-900 overflow-hidden flex items-center justify-center shrink-0 shadow-sm">
                                                     <template x-if="story.team_a_flag && !failedFlags['b_a_' + story.match_id]">
                                                         <img
                                                             :src="story.team_a_flag"
                                                             :alt="story.team_a_short"
                                                             loading="lazy"
                                                             x-on:error="failedFlags['b_a_' + story.match_id] = true"
                                                             class="w-full h-full object-cover"
                                                         />
                                                     </template>
                                                     <template x-if="!story.team_a_flag || failedFlags['b_a_' + story.match_id]">
                                                         <span class="text-[8px] font-black text-amber-300 leading-none" x-text="(story.team_a_short || 'TMA').slice(0, 3)"></span>
                                                     </template>
                                                 </div>

                                                 <!-- Team B Mini Flag / Monogram -->
                                                 <div class="w-6 h-6 rounded-full border border-slate-700/90 bg-slate-900 -ml-2 overflow-hidden flex items-center justify-center shrink-0 shadow-sm">
                                                     <template x-if="story.team_b_flag && !failedFlags['b_b_' + story.match_id]">
                                                         <img
                                                             :src="story.team_b_flag"
                                                             :alt="story.team_b_short"
                                                             loading="lazy"
                                                             x-on:error="failedFlags['b_b_' + story.match_id] = true"
                                                             class="w-full h-full object-cover"
                                                         />
                                                     </template>
                                                     <template x-if="!story.team_b_flag || failedFlags['b_b_' + story.match_id]">
                                                         <span class="text-[8px] font-black text-emerald-300 leading-none" x-text="(story.team_b_short || 'TMB').slice(0, 3)"></span>
                                                     </template>
                                                 </div>
                                             </div>
                                         </div>
                                     </div>

                                     <!-- Label Below Circle -->
                                     <span
                                         class="mt-1.5 text-[11px] font-semibold text-slate-200 tracking-tight uppercase text-center truncate w-16"
                                         x-text="story.team_a_short + ' vs ' + story.team_b_short"
                                     ></span>
                                </button>
                            </template>
                        </div>

                        <!-- Full-Screen Dark Animated Story Viewer Modal -->
                        <div
                            x-show="storyModalOpen"
                            x-cloak
                            x-transition.opacity.duration.200ms
                            @click.self="closeStory()"
                            class="fixed inset-0 z-[70] bg-black/90 backdrop-blur-md flex items-center justify-center p-3 sm:p-4"
                            role="dialog"
                            aria-modal="true"
                            aria-label="Match Result Story Viewer"
                        >
                            <!-- Story Card Container -->
                            <div
                                x-show="activeStory"
                                class="w-full max-w-[380px] aspect-[9/16] max-h-[86vh] rounded-3xl bg-gradient-to-b from-slate-900 via-[#070d1f] to-slate-950 border border-slate-800/90 shadow-2xl shadow-amber-500/10 relative overflow-hidden flex flex-col justify-between p-4 select-none"
                            >
                                <!-- Ambient Background Animations (GPU-Accelerated) -->
                                <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                                    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-56 h-56 rounded-full bg-gradient-to-tr from-amber-500/20 via-emerald-400/10 to-rose-500/15 blur-3xl animate-pulse"></div>
                                    <div class="story-pitch-streak absolute -top-16 -left-20 w-[140%] h-24 bg-gradient-to-r from-transparent via-amber-400/10 to-transparent blur-xl"></div>
                                    <div class="story-pitch-streak absolute bottom-10 -right-20 w-[130%] h-20 bg-gradient-to-r from-transparent via-emerald-400/10 to-transparent blur-xl"></div>
                                </div>

                                <!-- Tap Navigation Zones (Left 30% Prev / Right 70% Next) -->
                                <div
                                    class="absolute left-0 top-14 bottom-20 w-[30%] z-10 cursor-pointer"
                                    @pointerdown="handleZonePointerDown($event)"
                                    @pointerup="handleZonePointerUp('prev', $event)"
                                    @pointercancel="handleZonePointerCancel()"
                                    @pointerleave="handleZonePointerCancel()"
                                    aria-label="Previous result story"
                                ></div>
                                <div
                                    class="absolute right-0 top-14 bottom-20 w-[70%] z-10 cursor-pointer"
                                    @pointerdown="handleZonePointerDown($event)"
                                    @pointerup="handleZonePointerUp('next', $event)"
                                    @pointercancel="handleZonePointerCancel()"
                                    @pointerleave="handleZonePointerCancel()"
                                    aria-label="Next result story"
                                ></div>

                                <!-- Top Instagram Progress Bars & Header -->
                                <div class="relative z-20 shrink-0">
                                    <div
                                        class="grid gap-1"
                                        :style="'grid-template-columns: repeat(' + stories.length + ', minmax(0, 1fr))'"
                                    >
                                        <template x-for="(s, idx) in stories" :key="'bar-' + s.match_id">
                                            <div class="h-1 rounded-full bg-white/20 overflow-hidden">
                                                <div
                                                    class="h-full rounded-full transition-none"
                                                    :class="idx < activeIndex ? 'bg-amber-400' : 'bg-gradient-to-r from-amber-400 to-white'"
                                                    :style="'width:' + (idx < activeIndex ? 100 : (idx === activeIndex ? Math.min(100, Math.max(0, progress)) : 0)) + '%'"
                                                ></div>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="flex items-center justify-between gap-2 mt-2.5">
                                        <span
                                            class="text-[10px] font-semibold text-slate-300 truncate bg-white/5 border border-white/10 rounded-full px-2.5 py-0.5 max-w-[66%]"
                                            x-text="activeStory ? (activeStory.series_name + (activeStory.match_desc ? ' • ' + activeStory.match_desc : '')) : ''"
                                        ></span>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span
                                                class="text-[10px] font-medium text-slate-400"
                                                x-text="activeStory ? activeStory.completed_ago : ''"
                                            ></span>
                                            <button
                                                type="button"
                                                @click.stop="closeStory()"
                                                class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold flex items-center justify-center transition active:scale-90"
                                                aria-label="Close story viewer"
                                            >
                                                X
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Compact Story Card Content -->
                                <div class="relative z-10 flex-1 flex flex-col justify-center gap-2.5 py-2 pointer-events-none min-h-0">
                                    <!-- A. Toss Banner Pill -->
                                    <template x-if="activeStory && activeStory.toss_text">
                                        <div class="text-[10.5px] leading-snug text-amber-300/95 bg-amber-500/10 border border-amber-500/25 rounded-xl px-2.5 py-1.5 text-center font-medium line-clamp-2">
                                            <span></span><span x-text="activeStory.toss_text"></span>
                                        </div>
                                    </template>

                                    <!-- B. Teams & Scores Comparison Card -->
                                    <div class="bg-slate-900/80 border border-slate-800/80 rounded-2xl p-3 space-y-2.5 backdrop-blur-sm">
                                        <!-- Team 1 Row -->
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <div class="w-6 h-6 rounded-full bg-slate-800 border border-slate-700 overflow-hidden flex items-center justify-center shrink-0">
                                                    <template x-if="activeStory && activeStory.team_a_flag && !failedFlags['m_a_' + activeStory.match_id]">
                                                        <img
                                                            :src="activeStory.team_a_flag"
                                                            :alt="activeStory.team_a_short"
                                                            x-on:error="failedFlags['m_a_' + activeStory.match_id] = true"
                                                            class="w-full h-full object-cover"
                                                        />
                                                    </template>
                                                    <template x-if="!activeStory || !activeStory.team_a_flag || failedFlags['m_a_' + activeStory.match_id]">
                                                        <span class="text-[8.5px] font-black text-amber-300" x-text="activeStory ? (activeStory.team_a_short || 'TMA').slice(0, 3) : ''"></span>
                                                    </template>
                                                </div>
                                                <span class="text-xs font-semibold text-white truncate" x-text="activeStory ? activeStory.team_a : ''"></span>
                                            </div>
                                            <span class="text-xs font-black text-amber-400 shrink-0 text-right tabular-nums" x-text="activeStory ? activeStory.score_a : '-'"></span>
                                        </div>

                                        <!-- Divider with VS Badge -->
                                        <div class="flex items-center gap-2 py-0.5">
                                            <div class="flex-1 border-t border-slate-800"></div>
                                            <span class="text-[9px] font-black text-slate-500 uppercase tracking-wider">VS</span>
                                            <div class="flex-1 border-t border-slate-800"></div>
                                        </div>

                                        <!-- Team 2 Row -->
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <div class="w-6 h-6 rounded-full bg-slate-800 border border-slate-700 overflow-hidden flex items-center justify-center shrink-0">
                                                    <template x-if="activeStory && activeStory.team_b_flag && !failedFlags['m_b_' + activeStory.match_id]">
                                                        <img
                                                            :src="activeStory.team_b_flag"
                                                            :alt="activeStory.team_b_short"
                                                            x-on:error="failedFlags['m_b_' + activeStory.match_id] = true"
                                                            class="w-full h-full object-cover"
                                                        />
                                                    </template>
                                                    <template x-if="!activeStory || !activeStory.team_b_flag || failedFlags['m_b_' + activeStory.match_id]">
                                                        <span class="text-[8.5px] font-black text-emerald-300" x-text="activeStory ? (activeStory.team_b_short || 'TMB').slice(0, 3) : ''"></span>
                                                    </template>
                                                </div>
                                                <span class="text-xs font-semibold text-white truncate" x-text="activeStory ? activeStory.team_b : ''"></span>
                                            </div>
                                            <span class="text-xs font-black text-emerald-400 shrink-0 text-right tabular-nums" x-text="activeStory ? activeStory.score_b : '-'"></span>
                                        </div>
                                    </div>

                                    <!-- C. Center Winner Hero With Animated Trophy -->
                                    <div class="flex flex-col items-center justify-center text-center py-1 gap-1.5">
                                        <div class="story-trophy-float w-12 h-12 rounded-full bg-gradient-to-b from-amber-400/25 to-amber-500/5 border border-amber-400/40 flex items-center justify-center text-2xl">
                                            <span aria-hidden="true">🏆</span>
                                        </div>
                                        <span class="text-[9px] uppercase tracking-widest text-amber-400/80 font-semibold">
                                            MATCH RESULT
                                        </span>
                                        <h3
                                            class="text-sm sm:text-[15px] font-black text-white text-center leading-tight px-2 line-clamp-2"
                                            x-text="activeStory ? activeStory.result_text : ''"
                                        ></h3>
                                    </div>

                                    <!-- D. Man of the Match Badge (Strictly Conditional) -->
                                    <template x-if="activeStory && activeStory.man_of_the_match">
                                        <div class="bg-gradient-to-r from-amber-500/15 via-yellow-500/10 to-amber-500/15 border border-amber-400/30 rounded-xl px-3 py-1.5 flex items-center justify-center gap-1.5 min-w-0">
                                            <span class="text-[10px] text-amber-300 shrink-0">⭐ Player of the Match:</span>
                                            <span class="text-[11px] font-black text-white truncate" x-text="activeStory.man_of_the_match"></span>
                                        </div>
                                    </template>
                                </div>

                                <!-- Bottom Action Bar -->
                                <div class="relative z-20 pt-2 shrink-0">
                                    <!-- Share Fallback Dropdown / Toast (Desktop / Non-Web-Share Browsers) -->
                                    <div
                                        x-show="shareMenuOpen"
                                        x-cloak
                                        x-transition.opacity.duration.150ms
                                        @click.outside="shareMenuOpen = false"
                                        class="absolute bottom-full left-0 right-0 mb-2 p-2 rounded-2xl bg-slate-900/95 border border-slate-700/90 shadow-xl backdrop-blur-md flex items-center gap-2"
                                    >
                                        <a
                                            :href="whatsappShareUrl()"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            @click="shareMenuOpen = false"
                                            class="flex-1 py-2 px-3 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-300 text-xstext-center transition"
                                        >
                                            WhatsApp Share
                                        </a>
                                        <button
                                            type="button"
                                            @click.stop="copyShareLink()"
                                            class="flex-1 py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-100 text-xs text-center transition"
                                        >
                                            <span x-text="copiedToast ? 'Copied!' : 'Copy Result Link'"></span>
                                        </button>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click.stop="shareActiveStory()"
                                            class="flex-1 py-2.5 px-3 rounded-xl bg-gradient-to-r from-amber-500 to-yellow-400 hover:from-amber-400 hover:to-yellow-300 text-slate-950 font-black text-xs flex items-center justify-center gap-1.5 shadow-lg shadow-amber-500/20 transition active:scale-95"
                                        >
                                            <span aria-hidden="true">📤</span>
                                            <span x-text="copiedToast ? 'Copied!' : 'Share Result'"></span>
                                        </button>
                                        <a
                                            :href="activeStory ? activeStory.detail_url : '#'"
                                            @click="closeStory()"
                                            class="py-2.5 px-3 rounded-xl bg-slate-800/90 hover:bg-slate-700 text-slate-100 border border-slate-700 font-semibold text-xs shrink-0 transition inline-flex items-center gap-1"
                                        >
                                            <span aria-hidden="true">📊</span>
                                            <span>Scorecard →</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                @endif

                @if(app()->environment('local') || (auth()->check() && (auth()->user()->is_admin ?? false)))
                <!-- Local Mode Banner (Debug/Admin only) -->
                <div 
                    x-show="isLocal && !hasAutoPollParam" 
                    x-cloak 
                    class="cricket-hero-bar"
                >
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-500/15 border border-amber-500/30 text-amber-300">
                            Developer Mode
                        </span>
                        <span class="text-xs text-[#94A3B8]">Auto-polling paused locally to preserve API quota. Click Sync to fetch live data.</span>
                    </div>
                    <button 
                        type="button" 
                        @click="refreshOnce()" 
                        :disabled="isRefreshing" 
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-xs shadow-sm transition active:scale-95 disabled:opacity-50 shrink-0"
                    >
                        <span x-text="isRefreshing ? 'Refreshing...' : 'Refresh Once'">Refresh Once</span>
                    </button>
                </div>
                @endif

                <!-- Match Feed Hub Header + Segmented Filter Tabs -->
                <div id="matches-hub" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-[#111B2B] p-2.5 sm:p-3 rounded-xl border border-[#253248]">
                    <div class="flex items-center justify-between sm:justify-start gap-2 px-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#F8FAFC] flex items-center gap-1.5">
                             Matches
                        </span>
                        <span class="text-[11px] text-slate-400 font-medium sm:hidden">
                            {{ $liveCount }} Live • {{ $upcomingCount }} Upcoming
                        </span>
                    </div>

                    <!-- Filter Tabs Segmented Control Component -->
                    <div class="w-full sm:w-auto">
                        <x-filter-tabs :activeTab="$activeTab" :liveCount="$liveCount" :upcomingCount="$upcomingCount" :finishedCount="$finishedCount" />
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
                            <div class="w-full rounded-xl border border-[#253248] bg-[#111B2B]/80 p-4 animate-pulse">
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
                                <div class="mt-3 pt-2.5 border-t border-slate-800/70 flex items-center justify-between">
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
                            <div class="flex flex-col items-center justify-center min-h-[220px] p-8 text-center rounded-xl border border-dashed border-[#253248] bg-[#111B2B]/40">
                                <span class="text-3xl block mb-2 opacity-70">🏏</span>
                                <p class="text-[#F8FAFC] font-semibold text-sm">No Live Matches In Play</p>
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
                                    <div x-data="{ viewAll: false }" class="rounded-2xl border border-[#253248] bg-[#0D1422]/80 p-3.5 space-y-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse shrink-0"></span>
                                                <h3 class="text-xs sm:text-sm font-bold text-white truncate">{{ $seriesTitle }}</h3>
                                                <span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-400 text-[10px] font-semibold shrink-0">
                                                    {{ $groupMatches->count() }} Live
                                                </span>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button
                                                    type="button"
                                                    x-show="!viewAll"
                                                    @click="$refs.carousel.scrollBy({ left: -340, behavior: 'smooth' })"
                                                    class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center justify-center transition"
                                                    aria-label="Previous"
                                                >‹</button>
                                                <button
                                                    type="button"
                                                    x-show="!viewAll"
                                                    @click="$refs.carousel.scrollBy({ left: 340, behavior: 'smooth' })"
                                                    class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center justify-center transition"
                                                    aria-label="Next"
                                                >›</button>
                                                <button
                                                    type="button"
                                                    @click="viewAll = !viewAll"
                                                    class="px-2.5 py-1 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/30 text-amber-300 text-[11px] font-semibold transition"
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
                        @forelse($paginatedUpcomingMatches as $match)
                            @php $mId = (string) ($match['match_id'] ?? $match['id'] ?? ''); @endphp
                            <div class="w-full min-w-0" x-show="!pinnedMatches.includes('{{ $mId }}') && !skippedIds.includes('{{ $mId }}')">
                                <x-match-card :match="$match" status="upcoming" />
                            </div>
                        @empty
                            <div class="flex flex-col items-center justify-center min-h-[200px] p-8 text-center rounded-xl border border-dashed border-[#253248] bg-[#111B2B]/40">
                                <p class="text-[#94A3B8] text-sm">No upcoming fixtures scheduled right now.</p>
                            </div>
                        @endforelse

                        {{-- Pagination Bar for Upcoming --}}
                        @if($upcomingTotalPages > 1)
                            <div class="flex items-center justify-between gap-3 px-3 py-2.5 mt-2 bg-[#111B2B] rounded-xl border border-[#253248] text-xs">
                                <button
                                    type="button"
                                    wire:click="prevUpcomingPage"
                                    @click="document.getElementById('matches-hub')?.scrollIntoView({ behavior: 'smooth' })"
                                    @disabled($upcomingPage <= 1)
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-semibold transition active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed {{ $upcomingPage > 1 ? 'bg-[#172337] hover:bg-amber-500 hover:text-slate-950 text-[#F8FAFC]' : 'bg-[#172337]/50 text-[#64748B]' }}"
                                >
                                    <span>←</span> Previous
                                </button>

                                <span class="text-[#94A3B8] font-medium">
                                    Page <strong class="text-[#F8FAFC] font-semibold">{{ $upcomingPage }}</strong> of <strong class="text-[#F8FAFC] font-semibold">{{ $upcomingTotalPages }}</strong>
                                    <span class="text-[#64748B] hidden sm:inline">({{ $upcomingCount }} matches)</span>
                                </span>

                                <button
                                    type="button"
                                    wire:click="nextUpcomingPage"
                                    @click="document.getElementById('matches-hub')?.scrollIntoView({ behavior: 'smooth' })"
                                    @disabled($upcomingPage >= $upcomingTotalPages)
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-semibold transition active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed {{ $upcomingPage < $upcomingTotalPages ? 'bg-[#172337] hover:bg-amber-500 hover:text-slate-950 text-[#F8FAFC]' : 'bg-[#172337]/50 text-[#64748B]' }}"
                                >
                                    Next <span>→</span>
                                </button>
                            </div>
                        @endif

                    </div>

                    <div x-show="activeTab === 'finished'" x-cloak class="w-full min-w-0 space-y-3">
                        @forelse($paginatedFinishedMatches as $match)
                            @php $mId = (string) ($match['match_id'] ?? $match['id'] ?? ''); @endphp
                            <div class="w-full min-w-0" x-show="!pinnedMatches.includes('{{ $mId }}') && !skippedIds.includes('{{ $mId }}')">
                                <x-match-card :match="$match" status="finished" />
                            </div>
                        @empty
                            <div class="flex flex-col items-center justify-center min-h-[200px] p-8 text-center rounded-xl border border-dashed border-[#253248] bg-[#111B2B]/40">
                                <p class="text-[#94A3B8] text-sm">No completed matches available in archive.</p>
                            </div>
                        @endforelse

                        {{-- Pagination Bar for Finished --}}
                        @if($finishedTotalPages > 1)
                            <div class="flex items-center justify-between gap-3 px-3 py-2.5 mt-2 bg-[#111B2B] rounded-xl border border-[#253248] text-xs">
                                <button
                                    type="button"
                                    wire:click="prevFinishedPage"
                                    @click="document.getElementById('matches-hub')?.scrollIntoView({ behavior: 'smooth' })"
                                    @disabled($finishedPage <= 1)
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-semibold transition active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed {{ $finishedPage > 1 ? 'bg-[#172337] hover:bg-amber-500 hover:text-slate-950 text-[#F8FAFC]' : 'bg-[#172337]/50 text-[#64748B]' }}"
                                >
                                    <span>←</span> Previous
                                </button>

                                <span class="text-[#94A3B8] font-medium">
                                    Page <strong class="text-[#F8FAFC] font-semibold">{{ $finishedPage }}</strong> of <strong class="text-[#F8FAFC] font-semibold">{{ $finishedTotalPages }}</strong>
                                    <span class="text-[#64748B] hidden sm:inline">({{ $finishedCount }} matches)</span>
                                </span>

                                <button
                                    type="button"
                                    wire:click="nextFinishedPage"
                                    @click="document.getElementById('matches-hub')?.scrollIntoView({ behavior: 'smooth' })"
                                    @disabled($finishedPage >= $finishedTotalPages)
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-semibold transition active:scale-95 disabled:opacity-35 disabled:cursor-not-allowed {{ $finishedPage < $finishedTotalPages ? 'bg-[#172337] hover:bg-amber-500 hover:text-slate-950 text-[#F8FAFC]' : 'bg-[#172337]/50 text-[#64748B]' }}"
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

                <!-- 2. Local Cricket Spotlight Zone (Blended Section) -->
                @php
                    $localCollection = collect($localMatches ?? []);
                    $liveLocalMatch = $localCollection->first(fn ($lm) => in_array($lm->status, [\App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK], true));
                    $upcomingLocalMatches = $localCollection->reject(fn ($lm) => in_array($lm->status, [\App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK], true))->take(3);
                @endphp
                <section class="rounded-xl border border-emerald-500/25 bg-emerald-500/[0.04] p-3 sm:p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm sm:text-base font-semibold text-emerald-400 flex items-center gap-1.5">
                            <span aria-hidden="true">??</span>
                            <span>Local Cricket</span>
                        </h2>
                        <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-xs font-medium text-emerald-400 hover:text-emerald-300 transition-colors">
                            Explore &rsaquo;
                        </a>
                    </div>

                    @if($liveLocalMatch)
                        @php
                            $cityLabel = $liveLocalMatch->city ?: ($liveLocalMatch->ground_city ?: 'Local');
                            $latestInning = $liveLocalMatch->innings->sortByDesc('inning_number')->first();
                        @endphp
                        <a href="{{ $liveLocalMatch->canonicalUrl() }}" wire:navigate class="block rounded-xl bg-[var(--cp-panel)] border border-emerald-500/30 hover:border-emerald-400/50 p-3.5 transition-colors">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-400 text-[10px] font-semibold uppercase tracking-wider">
                                    LOCAL � LIVE
                                </span>
                                <span class="text-xs text-[var(--cp-muted)] truncate">
                                    {{ $liveLocalMatch->ground_name ?: $cityLabel }}
                                </span>
                            </div>
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-sm font-semibold text-[var(--cp-text)]">
                                    <span class="truncate">{{ $liveLocalMatch->teamA?->name ?? 'Team A' }}</span>
                                    @if($latestInning && (int) $latestInning->batting_team_id === (int) $liveLocalMatch->team_a_id)
                                        <span class="text-emerald-400 tabular-nums">{{ $latestInning->total_runs }}/{{ $latestInning->wickets }} ({{ intdiv($latestInning->legal_balls, 6) }}.{{ $latestInning->legal_balls % 6 }})</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between text-sm font-semibold text-[var(--cp-text)]">
                                    <span class="truncate">{{ $liveLocalMatch->teamB?->name ?? 'Team B' }}</span>
                                    @if($latestInning && (int) $latestInning->batting_team_id === (int) $liveLocalMatch->team_b_id)
                                        <span class="text-emerald-400 tabular-nums">{{ $latestInning->total_runs }}/{{ $latestInning->wickets }} ({{ intdiv($latestInning->legal_balls, 6) }}.{{ $latestInning->legal_balls % 6 }})</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @elseif($upcomingLocalMatches->isNotEmpty())
                        <div class="flex overflow-x-auto snap-x snap-mandatory gap-3 no-scrollbar md:grid md:grid-cols-3 md:overflow-visible">
                            @foreach($upcomingLocalMatches as $lm)
                                @php
                                    $cityLabel = $lm->city ?: ($lm->ground_city ?: 'Local');
                                @endphp
                                <a href="{{ $lm->canonicalUrl() }}" wire:navigate class="w-[82%] sm:w-[55%] md:w-auto shrink-0 snap-start block rounded-xl bg-[var(--cp-panel)] border border-[var(--cp-line)] hover:border-emerald-500/40 p-3 transition-colors">
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="text-[10px] font-medium uppercase tracking-wider text-emerald-400">
                                            {{ $cityLabel }}
                                        </span>
                                        <span class="text-[10px] text-[var(--cp-muted)]">{{ $lm->overs }} Ov</span>
                                    </div>
                                    <div class="text-xs sm:text-sm font-semibold text-[var(--cp-text)] truncate">
                                        {{ $lm->teamA?->name ?? 'Team A' }} vs {{ $lm->teamB?->name ?? 'Team B' }}
                                    </div>
                                    <div class="mt-1.5 text-[11px] text-[var(--cp-muted)] truncate">
                                        {{ $lm->starts_at ? $lm->starts_at->timezone('Asia/Kolkata')->format('d M, h:i A') : 'Time TBA' }} � {{ $lm->ground_name ?: 'Ground TBA' }}
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-2xl bg-[var(--cp-surface)] border border-[var(--cp-line)] p-4 sm:p-5 space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[var(--cp-accent)]/15 text-[var(--cp-accent)] text-[11px] font-semibold">
                                        <x-cw-icon name="trophy" class="w-3.5 h-3.5" />
                                        Founding Teams
                                    </span>
                                    <h3 class="text-base sm:text-lg font-bold text-[var(--cp-text)]">
                                        Apne area ka cricket, ab live.
                                    </h3>
                                    <p class="text-xs sm:text-sm text-[var(--cp-text-secondary)] leading-relaxed">
                                        Team banao, tournament chalao, har ball phone se score karo. Abhi 100% free.
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2 text-[11px] text-[var(--cp-text-secondary)]">
                                <div class="rounded-xl bg-[var(--cp-elevated)]/70 border border-[var(--cp-line)] p-2.5">
                                    <span class="font-bold text-[var(--cp-text)]">1. Team banao</span>
                                </div>
                                <div class="rounded-xl bg-[var(--cp-elevated)]/70 border border-[var(--cp-line)] p-2.5">
                                    <span class="font-bold text-[var(--cp-text)]">2. WhatsApp share</span>
                                </div>
                                <div class="rounded-xl bg-[var(--cp-elevated)]/70 border border-[var(--cp-line)] p-2.5">
                                    <span class="font-bold text-[var(--cp-text)]">3. Live score karo</span>
                                </div>
                            </div>

                            <div class="rounded-xl bg-[var(--cp-elevated)]/40 border border-dashed border-[var(--cp-line-strong)] p-3 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-xs font-semibold text-[var(--cp-text)]">Pehla match schedule karo</div>
                                    <div class="text-[11px] text-[var(--cp-text-secondary)]">Pehli 100 teams ko Founding Team badge milega.</div>
                                </div>
                                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-xs font-semibold text-[var(--cp-accent)] hover:underline shrink-0">
                                    Try Demo Scorer (Demo)
                                </a>
                            </div>
                        </div>
                    @endif

                    <!-- Primary & Secondary CTAs -->
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-[var(--cp-accent)] hover:bg-[var(--cp-accent-hover)] text-slate-950 text-xs sm:text-sm font-semibold transition-colors min-h-[44px]">
                            <x-cw-icon name="plus" class="w-4 h-4" />
                            <span>Create Team</span>
                        </a>
                        <a href="{{ route('local-cricket.tournaments.index') }}" wire:navigate class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-[var(--cp-surface)] hover:bg-[var(--cp-elevated)] border border-[var(--cp-line-strong)] text-[var(--cp-text)] text-xs sm:text-sm font-semibold transition-colors min-h-[44px]">
                            Browse Tournaments
                        </a>
                    </div>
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
                    <a href="{{ route('rankings') }}" wire:navigate class="shrink-0 px-3 py-1.5 rounded-full bg-[var(--cp-panel)] border border-[var(--cp-line)] hover:border-amber-400/50 text-xs font-medium text-[var(--cp-text)] transition-colors">
                        Rankings
                    </a>
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="shrink-0 px-3 py-1.5 rounded-full bg-[var(--cp-panel)] border border-[var(--cp-line)] hover:border-amber-400/50 text-xs font-medium text-[var(--cp-text)] transition-colors">
                        Stats
                    </a>
                </nav>

                <!-- Fan Polls Slider (Max 3 Active Polls, Before News Blog Section) -->
                <div class="mt-2">
                    <livewire:components.fan-poll-widget variant="slider" :limit="3" />
                </div>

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
                                <a href="{{ route('news.show', ['article' => $heroNews->slug]) }}" wire:navigate class="block rounded-xl bg-[#0D1422]/70 hover:bg-[#0D1422] border border-[#253248]/70 hover:border-amber-500/40 overflow-hidden transition-colors group">
                                    @if($heroThumb)
                                        <img src="{{ route('img.opt', ['src' => $heroThumb, 'w' => 640, 'h' => 360, 'q' => 78]) }}" alt="{{ $heroNews->title }}" loading="lazy" decoding="async" class="aspect-video w-full object-cover block border-b border-[#253248]" />
                                    @endif
                                    <div class="p-3 space-y-1.5">
                                        <div class="flex items-center gap-2 text-[11px] text-[#64748B]">
                                            <span class="text-amber-400 font-medium">{{ $heroCategory }}</span>
                                            <span>•</span>
                                            <span>{{ $heroNews->published_at ? $heroNews->published_at->diffForHumans() : ($heroNews->created_at ? $heroNews->created_at->diffForHumans() : 'Recent') }}</span>
                                        </div>
                                        <h3 class="line-clamp-2 text-sm font-semibold text-[#F8FAFC] group-hover:text-amber-400 transition-colors leading-snug">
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
                                    <a href="{{ route('news.show', ['article' => $article->slug]) }}" wire:navigate class="flex items-center gap-3 p-2 rounded-xl bg-[#0D1422]/70 hover:bg-[#0D1422] border border-[#253248]/60 hover:border-amber-500/40 transition-colors group">
                                        @if(!empty($thumb))
                                            <img src="{{ route('img.opt', ['src' => $thumb, 'w' => 128, 'h' => 128, 'q' => 78]) }}" alt="{{ $article->title }}" width="56" height="56" loading="lazy" decoding="async" onerror="this.style.display='none'" class="w-14 h-14 rounded-lg object-cover block shrink-0 border border-[#253248]" />
                                        @else
                                            <div class="w-14 h-14 rounded-lg bg-[#172337] border border-[#253248] flex items-center justify-center shrink-0 text-amber-400/70 text-base">
                                                🏏
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <h3 class="line-clamp-2 text-xs sm:text-sm font-medium text-[#F8FAFC] group-hover:text-amber-400 transition-colors leading-snug">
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
            <aside class="cricket-rail">
                <x-local-cricket-banner class="mb-4" />

                <!-- Fan Polls Widget (Large Screen Sidebar) -->
                <div class="hidden lg:block mb-4">
                {{-- Fan Poll rendered once in main stage --}}
                </div>

                <!-- 1. Featured Tournaments & Hubs Card (Desktop Sidebar — mobile uses Top Hubs strip) -->
                <section class="cricket-card hidden lg:block">
                    <div class="cricket-card-header">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-amber-400 flex items-center gap-2">
                            <span>🏆</span> Featured Series Hub
                        </h2>
                        <a href="{{ route('series.index') }}" wire:navigate class="text-[11px] text-[#94A3B8] hover:text-amber-400 transition">View Hub →</a>
                    </div>
                    <div class="cricket-card-body">
                        <ul class="space-y-2.5 text-xs font-medium">
                            <li>
                                <a href="{{ url('/cricket-schedule/upcoming/international') }}" wire:navigate class="hover:text-amber-400 transition flex items-center justify-between p-2 rounded-lg bg-[#0D1422] hover:bg-[#172337] border border-[#253248]/70 group">
                                    <span class="truncate pr-2 text-[#F8FAFC] group-hover:text-amber-400">🏏 ICC Champions Trophy 2026</span>
                                    <span class="text-[10px] text-[#64748B] group-hover:text-amber-400 shrink-0">→</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ url('/cricket-schedule/upcoming/t20-leagues') }}" wire:navigate class="hover:text-amber-400 transition flex items-center justify-between p-2 rounded-lg bg-[#0D1422] hover:bg-[#172337] border border-[#253248]/70 group">
                                    <span class="truncate pr-2 text-[#F8FAFC] group-hover:text-amber-400">⚡ Indian Premier League (IPL) 2026</span>
                                    <span class="text-[10px] text-[#64748B] group-hover:text-amber-400 shrink-0">→</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ url('/cricket-schedule/upcoming/international') }}" wire:navigate class="hover:text-amber-400 transition flex items-center justify-between p-2 rounded-lg bg-[#0D1422] hover:bg-[#172337] border border-[#253248]/70 group">
                                    <span class="truncate pr-2 text-[#F8FAFC] group-hover:text-amber-400">🌍 India Tour of New Zealand 2026</span>
                                    <span class="text-[10px] text-[#64748B] group-hover:text-amber-400 shrink-0">→</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ url('/cricket-schedule/upcoming/t20-leagues') }}" wire:navigate class="hover:text-amber-400 transition flex items-center justify-between p-2 rounded-lg bg-[#0D1422] hover:bg-[#172337] border border-[#253248]/70 group">
                                    <span class="truncate pr-2 text-[#F8FAFC] group-hover:text-amber-400">🔥 Big Bash League &amp; SA20</span>
                                    <span class="text-[10px] text-[#64748B] group-hover:text-amber-400 shrink-0">→</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </section>

                <!-- Ad Banner Slot (Desktop Left/Rail) -->
                <x-ad-banner placement="desktop_left" />

                <!-- 2. Community Fan Poll Widget -->
                @if($activePoll)
                    <section class="cricket-card">
                        <div class="cricket-card-header">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-amber-400 flex items-center gap-2">
                                <span>🗳️</span> Fan Pulse Poll
                            </h2>
                            <a href="{{ route('polls') }}" wire:navigate class="text-[11px] text-[#94A3B8] hover:text-amber-400 transition">All Polls →</a>
                        </div>
                        <div class="cricket-card-body">
                            @php
                                $votesA = (int) ($activePoll->votes_a ?? 0);
                                $votesB = (int) ($activePoll->votes_b ?? 0);
                                $votesC = !empty($activePoll->option_c) ? (int) ($activePoll->votes_c ?? 0) : 0;
                                $totalV = $votesA + $votesB + $votesC;
                                $pA = $totalV > 0 ? (int) round(($votesA / $totalV) * 100) : 50;
                                $pB = $totalV > 0 ? (!empty($activePoll->option_c) ? (int) round(($votesB / $totalV) * 100) : max(0, 100 - $pA)) : 50;
                                $pC = !empty($activePoll->option_c) && $totalV > 0 ? max(0, 100 - $pA - $pB) : 0;
                            @endphp
                            <p class="text-xs text-[#F8FAFC] font-medium mb-3 leading-relaxed">{{ $activePoll->question }}</p>
                            <div class="space-y-2">
                                <a href="{{ route('polls') }}" wire:navigate class="w-full text-left text-xs bg-[#0D1422] hover:bg-[#172337] px-3 py-2.5 rounded-lg border border-[#253248] transition flex justify-between items-center group">
                                    <span class="truncate text-[#F8FAFC]">{{ $activePoll->option_a }}</span>
                                    <span class="text-amber-400 font-mono font-semibold text-xs shrink-0 ml-2">{{ $pA }}%</span>
                                </a>
                                <a href="{{ route('polls') }}" wire:navigate class="w-full text-left text-xs bg-[#0D1422] hover:bg-[#172337] px-3 py-2.5 rounded-lg border border-[#253248] transition flex justify-between items-center group">
                                    <span class="truncate text-[#F8FAFC]">{{ $activePoll->option_b }}</span>
                                    <span class="text-cyan-400 font-mono font-semibold text-xs shrink-0 ml-2">{{ $pB }}%</span>
                                </a>
                                @if(!empty($activePoll->option_c))
                                    <a href="{{ route('polls') }}" wire:navigate class="w-full text-left text-xs bg-[#0D1422] hover:bg-[#172337] px-3 py-2.5 rounded-lg border border-[#253248] transition flex justify-between items-center group">
                                        <span class="truncate text-[#F8FAFC]">{{ $activePoll->option_c }}</span>
                                        <span class="text-emerald-400 font-mono font-semibold text-xs shrink-0 ml-2">{{ $pC }}%</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </section>
                @endif

                <!-- Ad Banner Slot (Desktop Right) -->
                <x-ad-banner placement="desktop_right" />

            </aside>

        </div>
    </div>

    <!-- Write for Cricwire Guest Posting CTA Banner -->
    <section class="max-w-[1480px] mx-auto w-full px-4 sm:px-6 pt-2 pb-4">
        <div class="rounded-2xl bg-gradient-to-r from-[#111B2B] via-amber-950/25 to-[#111B2B] border border-amber-500/30 p-4 sm:p-5 shadow-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-amber-400 bg-amber-500/10 border border-amber-500/25 px-2.5 py-0.5 rounded-full">
                    ✍️ Guest Creators
                </span>
                <h2 class="text-sm sm:text-base font-bold text-white mt-2 leading-snug">
                    Write Match Previews &amp; Analysis, Get Featured &amp; Earn 1,000 CricGems
                </h2>
            </div>
            <a
                href="{{ route('guest-post.create') }}"
                wire:navigate
                class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs sm:text-sm font-black shadow-lg shadow-amber-500/20 transition active:scale-95"
            >
                <span>Write for Cricwire</span>
                <span>→</span>
            </a>
        </div>
    </section>

    <!-- SEO Cricket Match Center Overview -->
    <section class="max-w-[1480px] mx-auto w-full px-4 sm:px-6 pb-24 sm:pb-10">
        <div class="rounded-2xl bg-[#0D1422] border border-[#253248]/80 p-4 sm:p-5 text-xs text-slate-400 leading-relaxed space-y-2">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-200">
                Fast Live Cricket Scores, Commentary &amp; Tournament Coverage on Cricwire
            </h2>
            <p>
                Follow real-time live cricket scores, ball-by-ball commentary, toss updates, full scorecards, and Playing XI lineups across International Tests, ODIs, T20Is, IPL 2026, ICC Champions Trophy, Big Bash League, and global T20 leagues. Check upcoming match schedules, series points tables, official ICC player &amp; team rankings, and play free CricGems cricket prediction games on mobile or desktop.
            </p>
        </div>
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
                    <p class="text-xs text-slate-300 leading-relaxed">
                        &ldquo;Ball-by-ball live scoring and instant scorecard links made our 16-team weekend league feel like a broadcast tournament. Every player's stats updated in real time.&rdquo;
                    </p>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-[var(--cp-line)]/60">
                        <div>
                            <div class="text-xs font-semibold text-[var(--cp-text)]">Rohan Deshmukh</div>
                            <div class="text-[11px] text-[var(--cp-muted)]">Pune</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-400 text-[10px] font-medium">
                            Tournament Organizer
                        </span>
                    </div>
                </article>

                <article class="w-[82%] sm:w-[60%] md:w-auto shrink-0 snap-start rounded-xl bg-[var(--cp-panel)] border border-[var(--cp-line)] p-4 flex flex-col justify-between gap-3">
                    <p class="text-xs text-slate-300 leading-relaxed">
                        &ldquo;Managing verified squads and sharing live match links in our WhatsApp group takes seconds. Opponents and friends follow every over from work or home.&rdquo;
                    </p>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-[var(--cp-line)]/60">
                        <div>
                            <div class="text-xs font-semibold text-[var(--cp-text)]">Arjun Mehta</div>
                            <div class="text-[11px] text-[var(--cp-muted)]">Jaipur</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-amber-500/10 border border-amber-500/25 text-amber-400 text-[10px] font-medium">
                            Team Captain
                        </span>
                    </div>
                </article>

                <article class="w-[82%] sm:w-[60%] md:w-auto shrink-0 snap-start rounded-xl bg-[var(--cp-panel)] border border-[var(--cp-line)] p-4 flex flex-col justify-between gap-3">
                    <p class="text-xs text-slate-300 leading-relaxed">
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
