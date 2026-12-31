@php
    $currentRoute = request()->route()?->getName();
    $currentPath = request()->path();
    $isLocalCricketContext = str_starts_with($currentPath, 'local-cricket')
        || str_starts_with($currentPath, 'local-match')
        || str_starts_with((string) $currentRoute, 'local-');

    $navItems = [
        ['key' => 'live', 'label' => 'Live Scores', 'url' => url('/'), 'active' => request()->is('/') || $currentRoute === 'home'],
        ['key' => 'local', 'label' => 'Local Cricket', 'url' => route('local-cricket.landing'), 'active' => $isLocalCricketContext],
        ['key' => 'schedule', 'label' => 'Schedule', 'url' => route('schedule'), 'active' => str_starts_with($currentPath, 'cricket-schedule') || $currentRoute === 'schedule'],
        ['key' => 'games', 'label' => 'Games', 'url' => route('games.index'), 'active' => str_starts_with($currentPath, 'games') || $currentRoute === 'games.index' || $currentRoute === 'games.battle.show'],
        ['key' => 'news', 'label' => 'News', 'url' => route('news.index'), 'active' => str_starts_with($currentPath, 'cricket-news') || $currentRoute === 'news.index'],
    ];

    // City Data Contract:
    // Priority: manual selection (session/cookie) -> logged-in user profile -> server-side IP detection -> All India fallback.
    $resolvedLoc = app(\App\Services\LocalCricketLocationService::class)->resolve(request(), auth()->user());
    $resolvedCityName = $resolvedLoc['district'] ?: ($resolvedLoc['state'] ?: 'All India');
    $resolvedCitySlug = \Illuminate\Support\Str::slug($resolvedCityName);
    $resolvedCitySource = $resolvedLoc['source'] === 'all_india' ? 'default' : $resolvedLoc['source'];
    $resolvedStateId = $resolvedLoc['state_id'] ?? null;
    $resolvedDistrictId = $resolvedLoc['district_id'] ?? null;
    $headerStates = \App\Models\State::cachedAll();
    $headerCitiesForState = $resolvedStateId ? \App\Models\City::cachedForState((int) $resolvedStateId) : collect();

    $lcPendingNotificationsCount = 0;
    if ($isLocalCricketContext && auth()->check()) {
        $authId = auth()->id();
        $lcPendingNotificationsCount = \App\Models\UserNotification::where('user_id', $authId)->whereNull('read_at')->count()
            + \App\Models\Friendship::where('receiver_id', $authId)->where('status', \App\Models\Friendship::STATUS_PENDING)->count()
            + \App\Models\ContactRequest::where('receiver_id', $authId)->where('status', \App\Models\ContactRequest::STATUS_PENDING)->count();
    }

    $walletUser = auth()->check() ? auth()->user() : null;
    $walletBalance = $walletUser ? (int) ($walletUser->cric_gems ?? 0) : 0;
    $walletStreak = $walletUser ? (int) ($walletUser->login_streak ?? 0) : 0;
    $walletDailyReward = min(25, max(5, max(1, $walletStreak) * 5));
    $recentGemTxs = $walletUser
        ? \App\Models\CricGemTransaction::where('user_id', $walletUser->id)
            ->latest()
            ->limit(10)
            ->get()
        : collect();

    $profileCompletion = $walletUser ? $walletUser->profileCompletion() : null;
    $playingRoleLabel = ($walletUser && !empty($walletUser->playing_role))
        ? (\App\Livewire\Components\UserCricketProfile::PLAYING_ROLES[$walletUser->playing_role] ?? ucwords(str_replace('_', ' ', (string) $walletUser->playing_role)))
        : null;
    $isPolicyPage = in_array($currentRoute, ['terms', 'privacy.policy', 'privacy'], true);
    $notificationsUrl = auth()->check()
        ? route('local-cricket.landing') . '#personal-hub'
        : route('google.redirect', ['intended' => route('local-cricket.landing', [], false) . '#personal-hub']);
@endphp

<header
    x-data="{
        mobileMenuOpen: false,
        quickCreateOpen: false,
        policiesOpen: @js($isPolicyPage),
        searchOpen: false,
        cityOpen: false,
        cityQuery: '',
        selectedCityName: @js($resolvedCityName),
        selectedCitySlug: @js($resolvedCitySlug),
        selectedCitySource: @js($resolvedCitySource),
        selectedStateId: @js($resolvedStateId ? (string) $resolvedStateId : ''),
        selectedDistrictId: @js($resolvedDistrictId ? (string) $resolvedDistrictId : ''),
        stateCities: @js($headerCitiesForState->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name])->values()),
        loadingCities: false,
        init() {
            this.$watch('mobileMenuOpen', (open) => {
                document.body.classList.toggle('overflow-hidden', open);
            });
            document.addEventListener('livewire:navigated', () => {
                this.mobileMenuOpen = false;
                this.quickCreateOpen = false;
                this.cityOpen = false;
                this.searchOpen = false;
                document.body.classList.remove('overflow-hidden');
            });
        },
        closeDrawer() {
            this.mobileMenuOpen = false;
            document.body.classList.remove('overflow-hidden');
        },
        async loadCitiesForState() {
            this.selectedDistrictId = '';
            if (!this.selectedStateId) {
                this.stateCities = [];
                return;
            }
            this.loadingCities = true;
            try {
                const res = await fetch('/api/location/cities/' + this.selectedStateId, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    this.stateCities = Array.isArray(data)
                        ? data.map(c => ({ id: String(c.id), name: c.name }))
                        : [];
                }
            } catch (e) {
                this.stateCities = [];
            } finally {
                this.loadingCities = false;
            }
        },
        openSearch() {
            this.cityOpen = false;
            this.searchOpen = true;
            this.$nextTick(() => {
                if (this.$refs.overlaySearchInput) {
                    this.$refs.overlaySearchInput.focus();
                }
            });
        },
        closeSearch() {
            this.searchOpen = false;
        },
        toggleCity() {
            this.searchOpen = false;
            this.cityOpen = !this.cityOpen;
        }
    }"
    @keydown.escape.window="searchOpen = false; cityOpen = false; quickCreateOpen = false; closeDrawer()"
    class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 text-slate-900 shadow-xs"
>
    {{-- Mobile Top Bar (below md): Burger | Centered Logo | + Dropdown | Bell --}}
    <div class="md:hidden relative h-14 px-2 flex items-center justify-between bg-white/95 border-b border-slate-200">
        <button
            type="button"
            @click="mobileMenuOpen = true; quickCreateOpen = false"
            class="w-10 h-10 inline-flex items-center justify-center rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer shrink-0"
            aria-label="Open menu"
            :aria-expanded="mobileMenuOpen.toString()"
        >
            <x-cw-icon name="menu" class="w-5 h-5" />
        </button>

        <a
            href="{{ url('/') }}"
            wire:navigate
            class="absolute left-1/2 -translate-x-1/2 flex items-center justify-center shrink-0"
            aria-label="Cricwire Home"
        >
            <x-cricwire-logo size="small" class="max-h-7 w-auto" />
        </a>

        <div class="flex items-center gap-0.5 shrink-0">
            {{-- + Quick Create Dropdown --}}
            <div class="relative" @click.outside="quickCreateOpen = false">
                <button
                    type="button"
                    @click="quickCreateOpen = !quickCreateOpen"
                    class="w-10 h-10 inline-flex items-center justify-center rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer"
                    aria-label="Quick create"
                    aria-haspopup="menu"
                    :aria-expanded="quickCreateOpen.toString()"
                >
                    <x-cw-icon name="plus" class="w-5 h-5" />
                </button>

                <div
                    x-show="quickCreateOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                    style="display: none;"
                    role="menu"
                    class="absolute right-0 mt-1.5 w-60 rounded-2xl bg-white border border-slate-200 shadow-xl z-50 overflow-hidden py-1.5"
                >
                    <a
                        href="{{ route('local-cricket.quick-create', ['type' => 'match']) }}"
                        @click="quickCreateOpen = false"
                        role="menuitem"
                        class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 transition"
                    >
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                            <x-cw-icon name="bolt" class="w-4 h-4" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900 leading-tight">Match</span>
                            <span class="block text-[11px] text-slate-500 truncate">Start or score a local match</span>
                        </span>
                    </a>

                    <a
                        href="{{ route('local-cricket.challenges.create') }}"
                        @click="quickCreateOpen = false"
                        role="menuitem"
                        class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 transition"
                    >
                        <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                            <x-cw-icon name="shield-check" class="w-4 h-4" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900 leading-tight">Challenge</span>
                            <span class="block text-[11px] text-slate-500 truncate">Send a direct match challenge</span>
                        </span>
                    </a>

                    <a
                        href="{{ route('local-cricket.quick-create', ['type' => 'team']) }}"
                        @click="quickCreateOpen = false"
                        role="menuitem"
                        class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 transition"
                    >
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                            <x-cw-icon name="users" class="w-4 h-4" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900 leading-tight">Team</span>
                            <span class="block text-[11px] text-slate-500 truncate">Create and manage your squad</span>
                        </span>
                    </a>

                    <a
                        href="{{ route('local-cricket.quick-create', ['type' => 'tournament']) }}"
                        @click="quickCreateOpen = false"
                        role="menuitem"
                        class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 transition"
                    >
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                            <x-cw-icon name="trophy" class="w-4 h-4" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900 leading-tight">Tournament</span>
                            <span class="block text-[11px] text-slate-500 truncate">Organise a league or knockout</span>
                        </span>
                    </a>
                </div>
            </div>

            {{-- Notification Bell --}}
            @auth
                <div x-data="notificationCenter()" class="relative" @click.outside="open = false">
                    <button
                        type="button"
                        @click="quickCreateOpen = false; toggle()"
                        class="relative w-10 h-10 inline-flex items-center justify-center rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer"
                        aria-label="Notifications"
                        :aria-expanded="open.toString()"
                    >
                        <x-cw-icon name="bell" class="w-5 h-5" />
                        <template x-if="hasUnread || {{ $lcPendingNotificationsCount > 0 ? 'true' : 'false' }}">
                            <span class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center leading-none tabular-nums">
                                {{ $lcPendingNotificationsCount > 9 ? '9+' : ($lcPendingNotificationsCount > 0 ? $lcPendingNotificationsCount : '') }}
                            </span>
                        </template>
                    </button>

                    {{-- Mobile Notification Dropdown --}}
                    <div
                        x-show="open"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                        style="display: none;"
                        class="fixed sm:absolute right-3 sm:right-0 top-14 sm:top-auto sm:mt-2 w-[calc(100vw-1.5rem)] sm:w-80 max-w-sm rounded-2xl bg-white border border-slate-200 shadow-2xl z-50 overflow-hidden"
                    >
                        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-900 tracking-wide">Notifications</h3>
                            <button
                                @click="markAsSeen()"
                                type="button"
                                class="text-[11px] font-semibold text-amber-700 hover:text-amber-800 transition cursor-pointer"
                            >
                                Mark all read
                            </button>
                        </div>

                        <div class="max-h-[65vh] overflow-y-auto divide-y divide-slate-100">
                            <template x-if="notifications.length === 0">
                                <div class="p-8 text-center text-slate-500">
                                    <p class="text-xs font-medium text-slate-700">No notifications right now</p>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Match challenges, live alerts, and updates will appear here.</p>
                                </div>
                            </template>

                            <template x-for="item in notifications" :key="item.uid || item.id">
                                <a
                                    :href="item.target_url && item.target_url !== '#' ? item.target_url : '{{ route('home') }}'"
                                    @click="open = false"
                                    class="block p-3.5 hover:bg-slate-50 transition"
                                    :class="{'bg-amber-50/60': item.is_unread || (item.source !== 'user' && item.id > lastSeenId)}"
                                >
                                    <div class="flex items-start space-x-3">
                                        <div class="w-8 h-8 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0">
                                            <span class="text-sm" x-text="getIcon(item.type)"></span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-1 mb-0.5">
                                                <h4 class="text-xs font-bold text-slate-900 truncate" x-text="item.title"></h4>
                                                <span class="text-[10px] text-slate-500 shrink-0" x-text="timeAgo(item.sent_at || item.created_at)"></span>
                                            </div>
                                            <p class="text-[11px] text-slate-600 line-clamp-2 leading-relaxed" x-text="item.body"></p>
                                        </div>
                                    </div>
                                </a>
                            </template>
                        </div>

                        <div class="p-2.5 bg-slate-50 border-t border-slate-200 text-center">
                            <a href="{{ route('more') }}" wire:navigate @click="open = false" class="text-[11px] font-semibold text-slate-600 hover:text-amber-700 transition">
                                Notification Settings
                            </a>
                        </div>
                    </div>
                </div>
            @else
                <a
                    href="{{ route('google.redirect', ['intended' => url()->current()]) }}"
                    class="relative w-10 h-10 inline-flex items-center justify-center rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100 transition"
                    aria-label="Notifications"
                >
                    <x-cw-icon name="bell" class="w-5 h-5" />
                </a>
            @endauth
        </div>
    </div>

    {{-- Desktop Header (md+) --}}
    <div class="hidden md:block">
        <!-- Main Global Sticky Header (Mobile 56px | Tablet 56px + 44px | Desktop 64px) -->
        <div
            @auth x-data="notificationCenter()" @endauth
            class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8"
        >
            <!-- Row 1: Primary Bar -->
            <div class="h-[56px] lg:h-[64px] flex items-center justify-between gap-2 min-w-0">
                <!-- Left: Logo (high-contrast daylight lockup) -->
                <div class="flex items-center shrink-0">
                    <a href="{{ url('/') }}" wire:navigate class="flex items-center shrink-0" aria-label="CricWire Home">
                        <x-cricwire-logo size="small" class="h-7 sm:h-8 w-auto" />
                    </a>
                </div>

                <!-- Center: Desktop Nav Links (1024px+ only) -->
                <nav class="hidden lg:flex items-center space-x-1 xl:space-x-2 shrink-0" aria-label="Primary Navigation">
                    @foreach($navItems as $item)
                        @if($item['key'] === 'local')
                            {{-- Desktop-only mega menu: opens on hover, click, or keyboard focus; closes on mouse leave / click outside / Escape. --}}
                            <div
                                class="relative"
                                x-data="{ open: false }"
                                @mouseenter="open = true"
                                @mouseleave="open = false"
                                @click.outside="open = false"
                                @focusin="open = true"
                                @focusout="if (!$el.contains($event.relatedTarget)) open = false"
                                @keydown.escape="open = false"
                            >
                                <button
                                    type="button"
                                    @click="open = !open"
                                    aria-haspopup="true"
                                    :aria-expanded="open.toString()"
                                    class="px-3 py-1.5 rounded-xl text-sm font-semibold transition-colors relative whitespace-nowrap inline-flex items-center gap-1 cursor-pointer {{ $item['active'] ? 'text-slate-900 bg-amber-50 font-bold' : 'text-emerald-700 hover:text-emerald-800 hover:bg-emerald-50' }}"
                                >
                                    {{ $item['label'] }}
                                    <svg class="w-3 h-3 shrink-0 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                    @if($item['active'])
                                        <span class="absolute bottom-0 left-3 right-3 h-0.5 bg-amber-600 rounded-full"></span>
                                    @endif
                                </button>

                                <div
                                    x-show="open"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 -translate-y-1"
                                    class="absolute left-1/2 -translate-x-1/2 top-full pt-2 z-50"
                                >
                                    <div class="w-[580px] rounded-2xl bg-white border border-slate-200 shadow-2xl p-4 grid grid-cols-2 gap-4">
                                        {{-- Column 1: Play & Explore --}}
                                        <div class="space-y-1">
                                            <p class="px-2.5 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100">
                                                Play &amp; Explore
                                            </p>

                                            <a href="{{ route('local-cricket.challenges.open') }}" wire:navigate @click="open = false" class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-slate-50">
                                                <svg class="w-4 h-4 mt-0.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                </svg>
                                                <span>
                                                    <span class="block text-xs font-bold text-slate-900">Challenge</span>
                                                    <span class="block text-[11px] text-slate-500">Challenge local teams near you</span>
                                                </span>
                                            </a>

                                            <a href="{{ route('local-cricket.teams.index') }}#my-teams" wire:navigate @click="open = false" class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-slate-50">
                                                <svg class="w-4 h-4 mt-0.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                <span>
                                                    <span class="block text-xs font-bold text-slate-900">My Teams</span>
                                                    <span class="block text-[11px] text-slate-500">Manage squads you joined</span>
                                                </span>
                                            </a>

                                            <a href="{{ route('local-cricket.teams.index') }}" wire:navigate @click="open = false" class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-slate-50">
                                                <svg class="w-4 h-4 mt-0.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6 1.87a4 4 0 10-4-6.95m4 6.95a4 4 0 11-4-6.95" />
                                                </svg>
                                                <span>
                                                    <span class="block text-xs font-bold text-slate-900">Teams</span>
                                                    <span class="block text-[11px] text-slate-500">Browse all teams in your area</span>
                                                </span>
                                            </a>

                                            <a href="{{ route('local-cricket.players.index') }}" wire:navigate @click="open = false" class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-slate-50">
                                                <svg class="w-4 h-4 mt-0.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                                                </svg>
                                                <span>
                                                    <span class="block text-xs font-bold text-slate-900">Players</span>
                                                    <span class="block text-[11px] text-slate-500">Search by role in your district</span>
                                                </span>
                                            </a>

                                            <a href="{{ route('local-cricket.matches.index') }}" wire:navigate @click="open = false" class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-slate-50">
                                                <svg class="w-4 h-4 mt-0.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7" />
                                                </svg>
                                                <span>
                                                    <span class="block text-xs font-bold text-slate-900">Local Matches</span>
                                                    <span class="block text-[11px] text-slate-500">Matches in your district &amp; near me</span>
                                                </span>
                                            </a>
                                        </div>

                                        {{-- Column 2: Organiser Panel --}}
                                        <div class="space-y-1 border-l border-slate-100 pl-4 flex flex-col justify-between">
                                            <div class="space-y-1">
                                                <p class="px-2.5 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100">
                                                    Organiser
                                                </p>

                                                <a href="{{ route('local-cricket.organizer.dashboard') }}" wire:navigate @click="open = false" class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-slate-50">
                                                    <svg class="w-4 h-4 mt-0.5 shrink-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                                    </svg>
                                                    <span>
                                                        <span class="block text-xs font-bold text-slate-900">Organiser</span>
                                                        <span class="block text-[11px] text-slate-500">Open organiser panel</span>
                                                    </span>
                                                </a>

                                                <a href="{{ route('local-cricket.tournaments.create') }}" wire:navigate @click="open = false" class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-slate-50">
                                                    <svg class="w-4 h-4 mt-0.5 shrink-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                                    </svg>
                                                    <span>
                                                        <span class="block text-xs font-bold text-slate-900">Create Tournament</span>
                                                        <span class="block text-[11px] text-slate-500">Switch &amp; launch tournament</span>
                                                    </span>
                                                </a>

                                                <a href="{{ route('local-cricket.my-tournaments') }}" wire:navigate @click="open = false" class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition-colors hover:bg-slate-50">
                                                    <svg class="w-4 h-4 mt-0.5 shrink-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 21h8m-4-4v4m-6-17h12v4a6 6 0 01-12 0V4zm-3 2h3v3a3 3 0 01-3-3zm18 0h-3v3a3 3 0 003-3z" />
                                                    </svg>
                                                    <span>
                                                        <span class="block text-xs font-bold text-slate-900">My Tournaments</span>
                                                        <span class="block text-[11px] text-slate-500">Manage your tournaments</span>
                                                    </span>
                                                </a>
                                            </div>

                                            <a href="{{ route('local-cricket.landing') }}" wire:navigate @click="open = false" class="mt-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-800 flex items-center justify-between transition">
                                                <span>Open Local Cricket Hub</span>
                                                <span aria-hidden="true">&rarr;</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <a
                                href="{{ $item['url'] }}"
                                wire:navigate
                                class="px-3 py-1.5 rounded-xl text-sm font-semibold transition-colors relative whitespace-nowrap {{ $item['active'] ? 'text-slate-900 bg-amber-50 font-bold' : ($item['key'] === 'news' ? 'text-amber-800 hover:text-amber-900 bg-amber-50/60 hover:bg-amber-100/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100') }}"
                            >
                                {{ $item['label'] }}
                                @if($item['active'])
                                    <span class="absolute bottom-0 left-3 right-3 h-0.5 bg-amber-600 rounded-full"></span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                </nav>

                <!-- Right Controls -->
                <div class="flex items-center gap-1.5 sm:gap-2.5 min-w-0 shrink-0">
                    <!-- City Selector Pill (Opens dropdown / bottom sheet; does not navigate away) -->
                    <div class="relative min-w-0" @click.outside="cityOpen = false">
                        <button
                            type="button"
                            @click="toggleCity()"
                            class="inline-flex items-center gap-1 h-8 px-2.5 rounded-full bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-medium text-slate-700 transition-colors cursor-pointer max-w-[116px] sm:max-w-[150px] lg:max-w-[140px] xl:max-w-[160px]"
                            :aria-expanded="cityOpen.toString()"
                            aria-haspopup="dialog"
                            aria-label="Select City"
                            title="{{ $resolvedCityName }}"
                        >
                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s-6-5.373-6-10a6 6 0 1112 0c0 4.627-6 10-6 10z" />
                                <circle cx="12" cy="11" r="2.2" stroke-width="2" />
                            </svg>
                            <span class="truncate" x-text="selectedCityName">{{ $resolvedCityName }}</span>
                            <svg class="w-3 h-3 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- City Dropdown (Tablet & Desktop) / Bottom Sheet (Mobile) -->
                        <div
                            x-show="cityOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-1 sm:scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                            x-transition:leave-end="opacity-0 translate-y-2 sm:translate-y-1 sm:scale-95"
                            style="display: none;"
                            role="dialog"
                            aria-label="City Selector"
                            class="fixed inset-x-3 top-[60px] md:absolute md:inset-x-auto md:top-full md:left-1/2 md:-translate-x-1/2 md:mt-2.5 w-auto md:w-72 rounded-2xl bg-white border border-slate-200 shadow-xl z-[45] overflow-hidden"
                        >
                            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                                <div>
                                    <p class="text-xs font-bold text-slate-900">Select City</p>
                                    <p class="text-[10px] text-slate-500">Personalize local cricket &amp; updates</p>
                                </div>
                                <button
                                    type="button"
                                    @click="cityOpen = false"
                                    class="w-7 h-7 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center text-xs cursor-pointer"
                                    aria-label="Close city selector"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            @if($resolvedCitySource === 'ip')
                                <div class="px-4 py-2 bg-amber-50 border-b border-amber-200 text-[11px] text-amber-800 leading-snug">
                                    Detected from your IP address ({{ $resolvedLoc['label'] }}). Change your state &amp; district below.
                                </div>
                            @endif

                            <form method="POST" action="{{ route('location.set') }}" class="p-3.5 space-y-3">
                                @csrf
                                <div class="space-y-1">
                                    <label for="header-state-select" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">State</label>
                                    <select
                                        id="header-state-select"
                                        name="state_id"
                                        x-model="selectedStateId"
                                        @change="loadCitiesForState()"
                                        class="w-full bg-slate-50 border border-slate-300 focus:border-emerald-600 rounded-xl px-3 py-2 text-xs text-slate-900 focus:outline-none"
                                    >
                                        <option value="">All India</option>
                                        @foreach($headerStates as $st)
                                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="space-y-1" x-show="selectedStateId !== ''">
                                    <label for="header-city-select" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">City / District</label>
                                    <select
                                        id="header-city-select"
                                        name="city_id"
                                        x-model="selectedDistrictId"
                                        :disabled="loadingCities"
                                        class="w-full bg-slate-50 border border-slate-300 focus:border-emerald-600 rounded-xl px-3 py-2 text-xs text-slate-900 focus:outline-none disabled:opacity-60"
                                    >
                                        <option value="" x-text="loadingCities ? 'Loading districts...' : 'Select District'"></option>
                                        <template x-for="city in stateCities" :key="city.id">
                                            <option :value="city.id" x-text="city.name" :selected="city.id === selectedDistrictId"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="flex items-center gap-2 pt-1">
                                    <button
                                        type="submit"
                                        class="flex-1 min-h-[38px] px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer"
                                    >
                                        Apply Location
                                    </button>
                                    <button
                                        type="button"
                                        @click="selectedStateId = ''; selectedDistrictId = ''; stateCities = []; $el.form.submit()"
                                        class="min-h-[38px] px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer"
                                    >
                                        All India
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Wide Search Input (Desktop 1280px+ only) -->
                    <div class="hidden xl:flex items-center relative shrink-0">
                        <input
                            id="header-match-search"
                            name="search"
                            type="text"
                            aria-label="Search teams, series, matches"
                            placeholder="Search teams, series, matches"
                            class="w-56 bg-slate-50 hover:bg-slate-100 border border-slate-200 focus:border-amber-600 focus:bg-white rounded-xl px-3 py-1.5 pl-8 text-xs text-slate-800 placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-amber-600/30 transition-colors"
                        >
                        <svg class="w-3.5 h-3.5 text-slate-500 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.35-5.65a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>

                    @auth
                        <!-- Notification Bell (Logged-in users only, Tablet & Desktop only) -->
                        <div class="hidden md:block relative shrink-0" @click.outside="open = false">
                            <button
                                @click="toggle()"
                                type="button"
                                class="relative p-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 hover:border-amber-400 text-slate-700 hover:text-slate-900 transition shadow-xs focus:outline-none cursor-pointer"
                                aria-label="Notification Center"
                            >
                                <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                <template x-if="hasUnread">
                                    <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-red-600"></span>
                                </template>
                            </button>

                            <!-- Dropdown Notification Drawer -->
                            <div
                                x-show="open"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                style="display: none;"
                                class="absolute right-0 mt-2 w-80 lg:w-96 max-w-[calc(100vw-1.5rem)] rounded-2xl bg-white border border-slate-200 shadow-xl z-50 overflow-hidden"
                            >
                                <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 tracking-wide">Match &amp; News Alerts</h3>
                                    <button
                                        @click="markAsSeen()"
                                        type="button"
                                        class="text-[11px] font-semibold text-amber-700 hover:text-amber-800 transition cursor-pointer"
                                    >
                                        Mark all read
                                    </button>
                                </div>

                                <div class="max-h-96 overflow-y-auto divide-y divide-slate-100">
                                    <template x-if="notifications.length === 0">
                                        <div class="p-8 text-center text-slate-500">
                                            <p class="text-xs font-medium text-slate-700">No alerts right now</p>
                                            <p class="text-[10px] text-slate-500 mt-0.5">Live toss, wickets, and breaking news will appear here.</p>
                                        </div>
                                    </template>

                                    <template x-for="item in notifications" :key="item.uid || item.id">
                                        <a
                                            :href="item.target_url && item.target_url !== '#' ? item.target_url : '{{ route('home') }}'"
                                            class="block p-3.5 hover:bg-slate-50 transition group"
                                            :class="{'bg-amber-50/60': item.is_unread || (item.source !== 'user' && item.id > lastSeenId)}"
                                        >
                                            <div class="flex items-start space-x-3">
                                                <div class="w-8 h-8 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 group-hover:border-amber-400 transition">
                                                    <span class="text-sm" x-text="getIcon(item.type)"></span>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center justify-between gap-1 mb-0.5">
                                                        <h4 class="text-xs font-bold text-slate-900 truncate group-hover:text-amber-700 transition" x-text="item.title"></h4>
                                                        <span class="text-[10px] text-slate-500 shrink-0" x-text="timeAgo(item.sent_at || item.created_at)"></span>
                                                    </div>
                                                    <p class="text-[11px] text-slate-600 line-clamp-2 leading-relaxed" x-text="item.body"></p>
                                                    <template x-if="item.image_url">
                                                        <img :src="item.image_url" alt="Banner" class="mt-2 w-full h-24 object-cover rounded-lg border border-slate-200" />
                                                    </template>
                                                </div>
                                            </div>
                                        </a>
                                    </template>
                                </div>

                                <div class="p-2.5 bg-slate-50 border-t border-slate-200 text-center">
                                    <a href="{{ route('more') }}" wire:navigate class="text-[11px] font-semibold text-slate-600 hover:text-amber-700 transition">
                                        Notification Preferences &amp; Settings
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Account, Wallet & Avatar -->
                        <div
                            x-data="{
                                menuOpen: false,
                                walletOpen: false,
                                gemsBalance: {{ $walletBalance }},
                                formatGems(val) {
                                    return Number(val || 0).toLocaleString('en-IN');
                                }
                            }"
                            @cricgems-updated.window="if ($event.detail && $event.detail.balance !== undefined) { gemsBalance = Number($event.detail.balance); } else if ($event.detail && $event.detail.cric_gems !== undefined) { gemsBalance = Number($event.detail.cric_gems); }"
                            @keydown.escape.window="menuOpen = false; walletOpen = false"
                            class="flex items-center gap-2 shrink-0"
                        >
                            @if(isset($walletUser->cric_gems))
                                <!-- Daylight CricGems Balance & Streak Pill (Desktop only) -->
                                <button
                                    type="button"
                                    @click.stop="walletOpen = !walletOpen; menuOpen = false"
                                    class="hidden lg:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 hover:bg-amber-100 border border-amber-300 text-xs font-bold text-amber-900 transition cursor-pointer tabular-nums"
                                    title="Open CricGems Wallet"
                                    aria-label="Open CricGems Wallet"
                                    :aria-expanded="walletOpen.toString()"
                                >
                                    <span x-text="formatGems(gemsBalance)">{{ number_format($walletBalance) }}</span>
                                    <span class="text-[10px] text-amber-700 uppercase tracking-wide">Gems</span>
                                    @if($walletStreak > 0)
                                        <span class="ml-0.5 px-1.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold">
                                            {{ $walletStreak }}d
                                        </span>
                                    @endif
                                </button>
                            @endif

                            <div class="relative" @click.outside="menuOpen = false">
                                <button
                                    type="button"
                                    @click="menuOpen = !menuOpen; walletOpen = false"
                                    class="relative flex items-center rounded-full p-0.5 ring-1 ring-slate-300 hover:ring-amber-500 transition focus:outline-none cursor-pointer"
                                    title="Account Menu"
                                    aria-label="Account Menu"
                                    :aria-expanded="menuOpen.toString()"
                                >
                                    <x-user-avatar size="sm" />
                                    <!-- Small unread notification dot on mobile avatar -->
                                    <template x-if="hasUnread">
                                        <span class="md:hidden absolute top-0 right-0 h-2.5 w-2.5 rounded-full bg-red-600 ring-2 ring-white" aria-label="Unread notifications"></span>
                                    </template>
                                </button>

                                <div
                                    x-show="menuOpen"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                    style="display: none;"
                                    class="absolute right-0 mt-2 w-56 rounded-2xl bg-white border border-slate-200 shadow-xl z-50 overflow-hidden"
                                >
                                    <div class="px-4 py-3 border-b border-slate-200 bg-slate-50">
                                        <p class="text-xs font-extrabold text-slate-900 truncate">{{ $walletUser->name }}</p>
                                        <p class="text-[11px] text-slate-500 truncate">{{ $walletUser->email }}</p>
                                    </div>

                                    <div class="p-1.5 space-y-1">
                                        <a
                                            href="{{ route('more') }}"
                                            wire:navigate
                                            @click="menuOpen = false"
                                            class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-amber-800 hover:bg-amber-50 transition"
                                        >
                                            <span>Profile &amp; Settings</span>
                                        </a>

                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-slate-900 hover:bg-slate-100 transition text-left cursor-pointer"
                                            >
                                                <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                                </svg>
                                                <span>Logout</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Interactive Quick Wallet & Passbook History Modal -->
                            <div
                                x-show="walletOpen"
                                x-cloak
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                @click.self="walletOpen = false"
                                class="fixed inset-0 z-50 flex items-start justify-center sm:justify-end pt-16 px-3 sm:px-6 bg-white/40 backdrop-blur-[2px]"
                                style="display: none;"
                            >
                                <div class="w-full max-w-sm rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden text-slate-900">
                                    <div class="bg-amber-50 p-4 border-b border-amber-200 flex items-center justify-between">
                                        <div>
                                            <p class="text-[10px] font-black uppercase tracking-widest text-amber-800">CricGems Wallet</p>
                                            <p class="text-2xl font-black text-slate-900 tabular-nums mt-0.5">
                                                <span x-text="formatGems(gemsBalance)">{{ number_format($walletBalance) }}</span> Gems
                                            </p>
                                        </div>
                                        <div class="flex flex-col items-end gap-1.5">
                                            <button
                                                type="button"
                                                @click="walletOpen = false"
                                                class="w-7 h-7 rounded-lg bg-white hover:bg-amber-100 border border-amber-200 text-slate-700 hover:text-slate-900 flex items-center justify-center text-xs transition cursor-pointer"
                                                aria-label="Close Wallet"
                                            >
                                                ✕
                                            </button>
                                            @if(!empty($walletUser->player_code))
                                                <span class="text-[10px] font-mono bg-white border border-amber-200 px-2 py-0.5 rounded-md text-slate-700">
                                                    {{ $walletUser->player_code }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="px-4 py-3 bg-orange-50/70 border-b border-orange-200">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-extrabold text-orange-700">Daily Login Streak: Day {{ $walletStreak }}</span>
                                            <span class="text-[11px] font-bold text-emerald-700">+{{ $walletDailyReward }} /day</span>
                                        </div>
                                        <div class="grid grid-cols-5 gap-1.5 mt-2">
                                            @foreach([1 => 5, 2 => 10, 3 => 15, 4 => 20, 5 => 25] as $day => $reward)
                                                @php
                                                    $isCompleted = $day <= min(5, $walletStreak);
                                                @endphp
                                                <div class="rounded-lg border px-1.5 py-1.5 text-center {{ $isCompleted ? 'bg-amber-100 border-amber-400 text-amber-900' : 'bg-white border-slate-200 text-slate-500' }}">
                                                    <div class="text-[9px] font-bold uppercase">{{ $day === 5 ? 'D5+' : 'D' . $day }}</div>
                                                    <div class="text-[10px] font-black tabular-nums">{{ $reward }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 pt-3 pb-1.5">Recent Gems History</p>
                                        <div class="max-h-60 overflow-y-auto divide-y divide-slate-100 px-4">
                                            @forelse($recentGemTxs as $tx)
                                                <div class="py-2.5 flex items-center justify-between gap-3">
                                                    <div class="min-w-0">
                                                        <p class="text-xs font-semibold text-slate-800 line-clamp-1">{{ $tx->description }}</p>
                                                        <p class="text-[10px] text-slate-500">{{ $tx->created_at?->timezone('Asia/Kolkata')->format('d M, h:i A') }}</p>
                                                    </div>
                                                    <div class="shrink-0 text-right">
                                                        @if($tx->amount >= 0)
                                                            <span class="text-xs font-black text-emerald-700 tabular-nums">+{{ number_format($tx->amount) }}</span>
                                                        @else
                                                            <span class="text-xs font-black text-rose-700 tabular-nums">{{ number_format($tx->amount) }}</span>
                                                        @endif
                                                        <span class="text-[9.5px] text-slate-500 block text-right tabular-nums">Bal: {{ number_format($tx->balance_after) }}</span>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="py-6 text-center text-xs text-slate-500">
                                                    No CricGems transactions yet. Play games or keep your daily streak!
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>

                                    <p class="px-4 pt-2 text-[10px] text-slate-500 text-center">
                                        CricGems are free virtual loyalty points with no real-world monetary value.
                                    </p>
                                    <div class="p-3 grid grid-cols-2 gap-2 border-t border-slate-200 mt-2 bg-slate-50">
                                        <a
                                            href="{{ url('/games') }}"
                                            wire:navigate
                                            @click="walletOpen = false"
                                            class="flex items-center justify-center px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-[11px] font-bold text-amber-900 transition text-center"
                                        >
                                            Play &amp; Earn Gems
                                        </a>
                                        <a
                                            href="{{ url('/more') }}"
                                            wire:navigate
                                            @click="walletOpen = false"
                                            class="flex items-center justify-center px-3 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-[11px] font-bold text-slate-800 transition text-center"
                                        >
                                            Full Wallet &amp; Friends
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- Guest State: Clean sign-in trigger without 0 Gems clutter -->
                        <a
                            href="{{ route('google.redirect') }}"
                            class="lg:hidden inline-flex items-center justify-center h-8 px-3 rounded-full bg-white hover:bg-slate-800 text-xs font-bold text-white transition whitespace-nowrap shrink-0"
                        >
                            Sign in
                        </a>

                        <a
                            href="{{ route('google.redirect') }}"
                            class="hidden lg:inline-flex items-center px-2.5 py-1.5 text-sm font-semibold text-slate-700 hover:text-slate-900 transition whitespace-nowrap shrink-0"
                        >
                            Sign in
                        </a>

                        <a
                            href="{{ route('local-cricket.landing') }}"
                            wire:navigate
                            class="hidden lg:inline-flex items-center px-3.5 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition whitespace-nowrap shrink-0"
                        >
                            Create Team
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    {{-- Left Slide-Over Drawer (Mobile) --}}
    <div
        x-show="mobileMenuOpen"
        x-cloak
        style="display: none;"
        class="fixed inset-0 z-[60] md:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Navigation Menu"
    >
        {{-- Backdrop --}}
        <div
            x-show="mobileMenuOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeDrawer()"
            class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"
        ></div>

        {{-- Drawer Panel --}}
        <aside
            x-show="mobileMenuOpen"
            x-transition:enter="transition ease-out duration-250 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 left-0 w-[85vw] max-w-[320px] h-[100dvh] bg-white shadow-2xl flex flex-col overflow-hidden"
        >
            {{-- Sticky Top: Profile Card + Close Button --}}
            <div class="shrink-0 bg-white border-b border-slate-200">
                <div class="flex items-start justify-between gap-2 p-4 pb-3">
                    @auth
                        <a
                            href="{{ route('more', ['tab' => 'cricket-profile']) }}"
                            wire:navigate
                            @click="closeDrawer()"
                            class="flex items-start gap-3 min-w-0 flex-1 group"
                        >
                            <x-user-avatar :user="$walletUser" size="lg" class="border-emerald-200 bg-emerald-50" />
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <p class="text-sm font-bold text-slate-900 truncate group-hover:text-emerald-700 transition">
                                    {{ $walletUser->name }}
                                </p>

                                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                    @if(!empty($walletUser->captain_username))
                                        <span class="text-xs text-slate-600 truncate max-w-full">{{ '@' . $walletUser->captain_username }}</span>
                                    @else
                                        <span class="text-xs font-semibold text-amber-600">Set your username</span>
                                    @endif

                                    @if($playingRoleLabel)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-[10px] font-bold text-emerald-700 whitespace-nowrap">
                                            {{ $playingRoleLabel }}
                                        </span>
                                    @endif
                                </div>

                                @if(!empty($walletUser->whatsapp_number))
                                    <p class="text-[11px] text-slate-600 truncate">{{ $walletUser->whatsapp_number }}</p>
                                @endif

                                @if(!empty($walletUser->email))
                                    <p class="text-[11px] text-slate-500 truncate">{{ $walletUser->email }}</p>
                                @endif
                            </div>
                        </a>
                    @else
                        <a
                            href="{{ route('google.redirect') }}"
                            class="flex items-center gap-3 min-w-0 flex-1 group"
                        >
                            <x-user-avatar :user="null" size="lg" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-slate-900 group-hover:text-emerald-700 transition">Sign In</p>
                                <p class="text-xs text-slate-500 truncate">Sync teams, matches &amp; CricGems</p>
                            </div>
                        </a>
                    @endauth

                    <button
                        type="button"
                        @click="closeDrawer()"
                        class="w-9 h-9 -mr-1 -mt-1 inline-flex items-center justify-center rounded-xl text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer shrink-0"
                        aria-label="Close menu"
                    >
                        <x-cw-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                {{-- Profile Completion Banner (logged in & incomplete only) --}}
                @if(auth()->check() && $profileCompletion && !$profileCompletion['is_complete'])
                    <a
                        href="{{ route('more', ['tab' => 'cricket-profile']) }}"
                        wire:navigate
                        @click="closeDrawer()"
                        class="block mx-4 mb-3 p-2.5 rounded-xl bg-amber-50 hover:bg-amber-100/80 border border-amber-200 transition"
                    >
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-[11px] font-bold text-amber-900">Complete your profile for better reach.</span>
                            <span class="text-[11px] font-extrabold text-amber-700 tabular-nums shrink-0">{{ $profileCompletion['percentage'] }}%</span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-amber-200/80 overflow-hidden mb-1">
                            <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ $profileCompletion['percentage'] }}%;"></div>
                        </div>
                        @if(!empty($profileCompletion['next_missing']))
                            <p class="text-[10px] font-medium text-amber-800 truncate">Next: {{ $profileCompletion['next_missing'] }}</p>
                        @endif
                    </a>
                @endif
            </div>

            {{-- Scrollable Middle Menu --}}
            <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-4" aria-label="Drawer Navigation">
                {{-- MY CRICKET --}}
                <div>
                    <p class="px-3 mb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">MY CRICKET</p>
                    <div class="space-y-0.5">
                        @php
                            $myCricketItems = [
                                ['label' => 'Home', 'icon' => 'home', 'url' => url('/'), 'active' => request()->is('/') || $currentRoute === 'home'],
                                ['label' => 'Profile', 'icon' => 'user', 'url' => auth()->check() ? route('more', ['tab' => 'cricket-profile']) : route('google.redirect', ['intended' => route('more', ['tab' => 'cricket-profile'], false)]), 'active' => $currentRoute === 'more' && request()->query('tab') === 'cricket-profile'],
                                ['label' => 'Teams', 'icon' => 'users', 'url' => auth()->check() ? route('local-cricket.teams.index') : route('google.redirect', ['intended' => route('local-cricket.teams.index', [], false)]), 'active' => str_starts_with((string) $currentRoute, 'local-cricket.teams.')],
                                ['label' => 'Tournaments', 'icon' => 'trophy', 'url' => route('local-cricket.tournaments.index'), 'active' => str_starts_with((string) $currentRoute, 'local-cricket.tournaments.') || $currentRoute === 'local-cricket.my-tournaments'],
                                ['label' => 'Friends', 'icon' => 'user-plus', 'url' => auth()->check() ? route('local-cricket.players.index') : route('google.redirect', ['intended' => route('local-cricket.players.index', [], false)]), 'active' => str_starts_with((string) $currentRoute, 'local-cricket.players.')],
                                ['label' => 'Leaderboard', 'icon' => 'award', 'url' => route('rankings'), 'active' => $currentRoute === 'rankings'],
                            ];
                        @endphp
                        @foreach($myCricketItems as $item)
                            <a
                                href="{{ $item['url'] }}"
                                wire:navigate
                                @click="closeDrawer()"
                                class="h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition {{ $item['active'] ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700 hover:bg-slate-100 font-medium' }}"
                            >
                                <x-cw-icon :name="$item['icon']" class="w-5 h-5 shrink-0" />
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- MONEY --}}
                <div>
                    <p class="px-3 mb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">MONEY</p>
                    <div class="space-y-0.5">
                        <a
                            href="{{ auth()->check() ? route('more') : route('google.redirect', ['intended' => route('more', [], false)]) }}"
                            wire:navigate
                            @click="closeDrawer()"
                            class="h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition text-slate-700 hover:bg-slate-100 font-medium"
                        >
                            <x-cw-icon name="credit-card" class="w-5 h-5 shrink-0" />
                            <div class="min-w-0 flex-1 leading-tight">
                                <span class="block truncate">Payments</span>
                                <span class="block text-[10px] text-slate-500 font-normal truncate">Billing &amp; payment history</span>
                            </div>
                        </a>

                        <a
                            href="{{ auth()->check() ? route('more') : route('google.redirect', ['intended' => route('more', [], false)]) }}"
                            wire:navigate
                            @click="closeDrawer()"
                            class="h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition text-slate-700 hover:bg-slate-100 font-medium"
                        >
                            <x-cw-icon name="wallet" class="w-5 h-5 shrink-0" />
                            <div class="min-w-0 flex-1 leading-tight">
                                <span class="block truncate">Wallet</span>
                                <span class="block text-[10px] text-slate-500 font-normal truncate">CricGems passbook &amp; rewards</span>
                            </div>
                            @auth
                                <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-300 text-[11px] font-bold text-amber-900 tabular-nums shrink-0">
                                    {{ number_format($walletBalance) }}
                                </span>
                            @endauth
                        </a>
                    </div>
                </div>

                {{-- MORE --}}
                <div>
                    <p class="px-3 mb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">MORE</p>
                    <div class="space-y-0.5">
                        <a
                            href="{{ route('organise-tournaments-free') }}"
                            wire:navigate
                            @click="closeDrawer()"
                            class="h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition {{ $currentRoute === 'organise-tournaments-free' ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700 hover:bg-slate-100 font-medium' }}"
                        >
                            <x-cw-icon name="help-circle" class="w-5 h-5 shrink-0" />
                            <span class="truncate">How to use</span>
                        </a>

                        <a
                            href="{{ route('news.index') }}"
                            wire:navigate
                            @click="closeDrawer()"
                            class="h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition {{ str_starts_with((string) $currentRoute, 'news.') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700 hover:bg-slate-100 font-medium' }}"
                        >
                            <x-cw-icon name="newspaper" class="w-5 h-5 shrink-0" />
                            <span class="truncate">News</span>
                        </a>

                        {{-- Policies Accordion --}}
                        <div>
                            <button
                                type="button"
                                @click="policiesOpen = !policiesOpen"
                                :aria-expanded="policiesOpen.toString()"
                                class="w-full h-11 px-3 rounded-xl flex items-center justify-between gap-3 text-sm transition cursor-pointer {{ $isPolicyPage ? 'text-emerald-700 font-bold bg-emerald-50/60' : 'text-slate-700 hover:bg-slate-100 font-medium' }}"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <x-cw-icon name="shield" class="w-5 h-5 shrink-0" />
                                    <span class="truncate">Policies</span>
                                </span>
                                <x-cw-icon name="chevron-down" class="w-4 h-4 shrink-0 transition-transform duration-200" ::class="policiesOpen ? 'rotate-180' : ''" />
                            </button>

                            <div
                                x-show="policiesOpen"
                                x-cloak
                                style="{{ $isPolicyPage ? '' : 'display: none;' }}"
                                class="mt-0.5 ml-5 pl-3 border-l-2 border-slate-200 space-y-0.5"
                            >
                                <a
                                    href="{{ route('terms') }}"
                                    wire:navigate
                                    @click="closeDrawer()"
                                    class="h-9 px-2.5 rounded-lg flex items-center text-xs transition {{ $currentRoute === 'terms' ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                >
                                    Terms &amp; Conditions
                                </a>
                                <a
                                    href="{{ route('privacy.policy') }}"
                                    wire:navigate
                                    @click="closeDrawer()"
                                    class="h-9 px-2.5 rounded-lg flex items-center text-xs transition {{ in_array($currentRoute, ['privacy.policy', 'privacy'], true) ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}"
                                >
                                    Privacy Policy
                                </a>
                            </div>
                        </div>

                        <a
                            href="{{ route('contact') }}"
                            wire:navigate
                            @click="closeDrawer()"
                            class="h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition {{ $currentRoute === 'contact' ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700 hover:bg-slate-100 font-medium' }}"
                        >
                            <x-cw-icon name="mail" class="w-5 h-5 shrink-0" />
                            <span class="truncate">Support (Contact Us)</span>
                        </a>

                        <a
                            href="{{ route('about') }}"
                            wire:navigate
                            @click="closeDrawer()"
                            class="h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition {{ $currentRoute === 'about' ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700 hover:bg-slate-100 font-medium' }}"
                        >
                            <x-cw-icon name="info" class="w-5 h-5 shrink-0" />
                            <span class="truncate">About Cricwire</span>
                        </a>

                        <a
                            href="{{ route('more') }}"
                            wire:navigate
                            @click="closeDrawer()"
                            class="h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition {{ $currentRoute === 'more' && request()->query('tab') !== 'cricket-profile' ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700 hover:bg-slate-100 font-medium' }}"
                        >
                            <x-cw-icon name="settings" class="w-5 h-5 shrink-0" />
                            <span class="truncate">Settings</span>
                        </a>
                    </div>
                </div>
            </nav>

            {{-- Sticky Bottom: Logout (Logged-in users only) --}}
            @auth
                <div class="shrink-0 p-3 border-t border-slate-200 bg-white">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="w-full h-11 px-3 rounded-xl flex items-center gap-3 text-sm font-semibold text-rose-700 hover:bg-rose-50 transition cursor-pointer"
                        >
                            <x-cw-icon name="log-out" class="w-5 h-5 shrink-0" />
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            @endauth
        </aside>
    </div>
</header>
