@props(['stories' => []])

@if(!empty($stories) && count($stories) > 0)
    <!-- Instagram-Style Last 24h Match Result Stories Strip & Interactive Viewer Modal -->
    <section
        wire:key="recent-result-stories-strip"
        aria-label="Last 24 Hours Match Result Stories"
        x-data="{
            stories: @js(array_values($stories)),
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
        <!-- Compact Section Header -->
        <div class="flex items-center justify-between gap-2 px-1 mb-1">
            <h2 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                Recent Results
            </h2>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] bg-slate-800/80 text-slate-300 border border-slate-700/70">
                {{ count($stories) }} {{ count($stories) === 1 ? 'Result' : 'Results' }}
            </span>
        </div>

        <!-- Circular Story Bubbles Strip -->
        <div class="flex items-center justify-start gap-3.5 overflow-x-auto no-scrollbar py-1.5 px-1 min-h-[96px]">
            <template x-for="(story, idx) in stories" :key="story.match_id">
                <button
                    type="button"
                    @click="openStory(idx)"
                    class="w-[74px] shrink-0 flex flex-col items-center cursor-pointer group focus:outline-none"
                    :aria-label="'Open result story for ' + story.team_a_short + ' vs ' + story.team_b_short"
                >
                    <!-- Outer Gradient Ring (Unseen vs Seen) -->
                    <div
                        class="w-16 h-16 rounded-full p-[2px] transition-transform duration-200 group-hover:scale-105"
                        :class="seenIds.includes(String(story.match_id))
                            ? 'bg-slate-700/80'
                            : 'bg-gradient-to-tr from-amber-500 to-rose-500 shadow-md shadow-amber-500/20'"
                    >
                        <!-- Inner Dark Avatar Circle -->
                        <div class="w-full h-full rounded-full bg-slate-950 border-2 border-slate-950 flex items-center justify-center relative overflow-hidden">
                            <div class="flex items-center justify-center">
                                <!-- Team A Mini Flag / Monogram -->
                                <div class="w-7 h-7 rounded-full border border-slate-700/90 bg-slate-900 overflow-hidden flex items-center justify-center shrink-0 shadow-sm">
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
                                <div class="w-7 h-7 rounded-full border border-slate-700/90 bg-slate-900 -ml-2 overflow-hidden flex items-center justify-center shrink-0 shadow-sm">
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
                            <span x-text="activeStory.toss_text"></span>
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
                            class="flex-1 py-2 px-3 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-300 text-xs text-center transition"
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
