@php
    $returnUri = route('local-cricket.players.show', ['identifier' => $identifier], false);
    $loginUrl = route('google.redirect', ['intended' => $returnUri]);
    $profileUrl = route('local-cricket.players.show', ['identifier' => $player->captain_username ?: $player->id]);

    $roleLabels = \App\Livewire\Components\UserCricketProfile::PLAYING_ROLES;
    $battingLabels = \App\Livewire\Components\UserCricketProfile::BATTING_STYLES;
    $bowlingLabels = \App\Livewire\Components\UserCricketProfile::BOWLING_STYLES;

    $district = ($player->hide_district && ! $isOwner) ? null : ($player->city ?: null);
    $state = $player->state ?: null;
    $placeText = collect([$district, $state])->filter()->implode(', ') ?: 'India';

    $isWk = in_array(strtolower((string) ($player->playing_role ?? '')), ['wicket_keeper', 'wicketkeeper', 'wk'], true);
    $playerAge = ($player->show_age_publicly || $player->is_age_public || $isOwner) ? $player->age : null;

    $tabs = [
        'matches' => 'Matches',
        'stats' => 'Stats',
        'awards' => 'Awards',
        'badges' => 'Badges',
        'teams' => 'Teams',
        'photos' => 'Photos',
        'connections' => 'Connections',
        'profile' => 'Profile',
    ];
@endphp

<div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <x-header />

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-teal-700 hover:underline underline-offset-4">Local Cricket</a>
            <span>/</span>
            <a href="{{ route('local-cricket.players.index') }}" wire:navigate class="hover:text-slate-800 hover:underline underline-offset-4">Players</a>
            <span>/</span>
            <span class="text-slate-700 truncate">{{ $player->name }}</span>
        </nav>

        {{-- Player Header Card (Clean light UI, normal font weights, proper spacing) --}}
        <section class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-md shadow-slate-900/5 ring-1 ring-slate-900/[0.03]">
            @php
                $playerBannerUrl = $player->bannerUrl() ?: asset('images/local-cricket/default-player-banner.jpg');
            @endphp
            <div class="relative h-44 sm:h-56 md:h-64 overflow-hidden bg-slate-900">
                <img src="{{ $playerBannerUrl }}" alt="{{ $player->name }} banner" class="w-full h-full object-cover object-center" />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-slate-950/15 to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-emerald-900/30 via-transparent to-sky-900/20"></div>
            </div>

            <div class="px-5 sm:px-7 pb-6 pt-3 sm:pt-4">
                <div class="relative flex flex-col md:flex-row md:items-start justify-between gap-4">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                        <div class="shrink-0 -mt-16 sm:-mt-20">
                            <div class="p-1 rounded-2xl bg-white shadow-lg shadow-slate-900/15 ring-1 ring-slate-200">
                                <x-user-avatar :user="$player" size="xl" class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl bg-slate-100" />
                            </div>
                        </div>

                        <div class="space-y-1.5 pt-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-slate-900">{{ $player->name }}</h1>
                                @if($player->is_verified)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                        <x-cw-icon name="shield-check" class="w-3 h-3" />
                                        Verified
                                    </span>
                                @endif
                                @if($isWk)
                                    <span class="inline-flex items-center rounded-full bg-sky-50 border border-sky-200 px-2 py-0.5 text-[11px] font-medium text-sky-700">
                                        WK
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-slate-600">
                                @if($player->captain_username)
                                    <span>{{ '@' . $player->captain_username }}</span>
                                @endif
                                @if($player->playing_role)
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-700">
                                        {{ $roleLabels[$player->playing_role] ?? ucwords(str_replace('_', ' ', $player->playing_role)) }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1 text-slate-500">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.373-6-10a6 6 0 1 1 12 0c0 4.627-6 10-6 10Z" />
                                        <circle cx="12" cy="11" r="2.5" />
                                    </svg>
                                    {{ $placeText }}
                                </span>
                                @if($friendsCount > 0)
                                    <span class="text-slate-500">{{ $friendsCount }} {{ Str::plural('connection', $friendsCount) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap items-center gap-2">
                        @if(! $isOwner)
                            @guest
                                <a href="{{ $loginUrl }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-700 hover:to-emerald-600 text-white text-xs sm:text-sm font-medium shadow-sm shadow-emerald-600/25 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                                    Add Friend
                                </a>
                            @else
                                @if($friendState === 'friends')
                                    <span class="inline-flex items-center px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs sm:text-sm font-medium">Friends</span>
                                    <button type="button" wire:click="removeFriend" wire:confirm="Remove {{ $player->name }} from your friends?" class="inline-flex items-center px-3 py-2 rounded-lg bg-white hover:bg-rose-50 border border-slate-300 text-slate-700 hover:text-rose-700 text-xs sm:text-sm font-medium transition cursor-pointer">
                                        Remove
                                    </button>
                                @elseif($friendState === 'sent')
                                    <span class="inline-flex items-center px-3 py-2 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 text-xs sm:text-sm">Request Sent</span>
                                    <button type="button" wire:click="cancelFriendRequest" class="inline-flex items-center px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs sm:text-sm font-medium cursor-pointer">Cancel</button>
                                @elseif($friendState === 'accept')
                                    <button type="button" wire:click="sendFriendRequest" class="inline-flex items-center px-4 py-2 rounded-lg bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-700 hover:to-emerald-600 text-white text-xs sm:text-sm font-medium shadow-sm shadow-emerald-600/25 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">Accept</button>
                                    <button type="button" wire:click="removeFriend" class="inline-flex items-center px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs sm:text-sm font-medium cursor-pointer">Decline</button>
                                @else
                                    <button type="button" wire:click="sendFriendRequest" class="inline-flex items-center px-4 py-2 rounded-lg bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-700 hover:to-emerald-600 text-white text-xs sm:text-sm font-medium shadow-sm shadow-emerald-600/25 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 cursor-pointer">Add Friend</button>
                                @endif
                            @endguest
                        @endif

                        <button type="button"
                                x-data="{ copied: false }"
                                @click="navigator.clipboard.writeText(@js($profileUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-medium transition cursor-pointer">
                            <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                            </svg>
                            <span x-text="copied ? 'Copied' : 'Share'">Share</span>
                        </button>
                    </div>
                </div>

                @if($friendFeedback)
                    <p class="mt-3 text-xs text-emerald-700">{{ $friendFeedback }}</p>
                @endif
            </div>
        </section>

        {{-- CRICHEROES-STYLE NAVIGATION TAB BAR --}}
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm shadow-slate-900/5 overflow-hidden">
            <nav class="flex items-center gap-1 overflow-x-auto no-scrollbar px-2 pt-2 border-b border-slate-200 bg-slate-50/60">
                @foreach($tabs as $tabKey => $tabLabel)
                    <button
                        type="button"
                        wire:click="setTab('{{ $tabKey }}')"
                        class="flex-1 min-w-[90px] whitespace-nowrap px-4 py-3 text-sm text-center rounded-t-lg border-b-2 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-rose-500 {{ $activeTab === $tabKey ? 'border-rose-600 text-rose-700 font-semibold bg-white shadow-[0_-1px_6px_rgba(15,23,42,0.06)]' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-white/70 font-normal' }}"
                    >
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </nav>

            <div class="p-5 sm:p-6 bg-slate-50/40">
                {{-- 1. MATCHES TAB (CricHeroes Exact Card Grid) --}}
                @if($activeTab === 'matches')
                    @if($playerMatches->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                            @foreach($playerMatches as $m)
                                @php
                                    $isLive = in_array($m->status, [\App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK, \App\Models\LocalMatch::STATUS_INTERRUPTED], true);
                                    $isPast = in_array($m->status, [\App\Models\LocalMatch::STATUS_COMPLETED, \App\Models\LocalMatch::STATUS_WALKOVER, \App\Models\LocalMatch::STATUS_ABANDONED, \App\Models\LocalMatch::STATUS_NO_RESULT], true);
                                    $innA = $m->innings->firstWhere('batting_team_id', $m->team_a_id);
                                    $innB = $m->innings->firstWhere('batting_team_id', $m->team_b_id);
                                    $wonA = $isPast && (int) $m->winner_team_id === (int) $m->team_a_id;
                                    $wonB = $isPast && (int) $m->winner_team_id === (int) $m->team_b_id;
                                    $mDate = $m->starts_at ? $m->starts_at->copy()->timezone('Asia/Kolkata')->format('d-M-y') : 'TBA';
                                    $metaLine = collect([$m->ground_name, $m->city, $mDate, $m->overs ? ($m->overs . ' Ov.') : null])->filter()->implode(', ');
                                    $footerText = $m->result_text;
                                    if (! $footerText && $m->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $m->tossWinner) {
                                        $footerText = $m->tossWinner->name . ' won the toss and elected to ' . ($m->toss_decision === 'bowl' ? 'bowl' : 'bat');
                                    }
                                    if (! $footerText) {
                                        $footerText = $isLive ? 'Match in progress' : 'Toss is pending';
                                    }
                                @endphp
                                <a href="{{ $m->canonicalUrl() }}" class="group block bg-white border border-slate-200 rounded-xl shadow-sm shadow-slate-900/5 hover:shadow-lg hover:shadow-slate-900/10 hover:border-rose-200 hover:-translate-y-0.5 transition duration-200 overflow-hidden flex flex-col justify-between focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                                    {{-- Header --}}
                                    <div class="px-4 py-2.5 border-b border-slate-100 text-xs text-slate-600 truncate">
                                        {{ $m->isTournament() ? ($m->tournament?->name ?? 'Tournament Match') : 'Individual Match' }}
                                    </div>

                                    {{-- Body --}}
                                    <div class="px-4 py-3.5 space-y-3 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="text-[11px] text-slate-500 leading-relaxed min-w-0">
                                                {{ $metaLine ?: 'Venue TBA' }}
                                            </div>
                                            @if($isLive)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-600 text-white text-[11px] font-medium shrink-0">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>Live
                                                </span>
                                            @elseif($isPast)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-900 text-white text-[11px] font-medium shrink-0">
                                                    Past
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-medium shrink-0">
                                                    Upcoming
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Scores --}}
                                        <div class="space-y-2 pt-0.5">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-sm truncate {{ $wonB ? 'text-slate-500 font-normal' : 'text-slate-900 font-medium' }}">
                                                    {{ $m->teamA?->name ?? 'Team A' }}
                                                </span>
                                                <span class="text-sm tabular-nums shrink-0 {{ $wonB ? 'text-slate-500 font-normal' : 'text-slate-900 font-medium' }}">
                                                    @if($innA)
                                                        {{ $innA->total_runs }}/{{ $innA->wickets }} <span class="text-xs font-normal text-slate-500">({{ $innA->overs_display }})</span>
                                                    @else
                                                        0/0 <span class="text-xs font-normal text-slate-400">(0.0)</span>
                                                    @endif
                                                </span>
                                            </div>

                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-sm truncate {{ $wonA ? 'text-slate-500 font-normal' : 'text-slate-900 font-medium' }}">
                                                    {{ $m->teamB?->name ?? 'Team B' }}
                                                </span>
                                                <span class="text-sm tabular-nums shrink-0 {{ $wonA ? 'text-slate-500 font-normal' : 'text-slate-900 font-medium' }}">
                                                    @if($innB)
                                                        {{ $innB->total_runs }}/{{ $innB->wickets }} <span class="text-xs font-normal text-slate-500">({{ $innB->overs_display }})</span>
                                                    @else
                                                        0/0 <span class="text-xs font-normal text-slate-400">(0.0)</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Footer --}}
                                    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 text-xs text-slate-700 truncate">
                                        {{ $footerText }}
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-sm text-slate-500">
                            No matches played yet.
                        </div>
                    @endif

                {{-- 2. STATS TAB --}}
                @elseif($activeTab === 'stats')
                    <div class="space-y-6">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm shadow-slate-900/5 flex flex-col items-center gap-2 text-center">
                                <span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center"><x-cw-icon name="swords" class="w-4 h-4" /></span>
                                <div class="text-2xl font-semibold text-slate-900 tabular-nums leading-none">{{ $record['played'] }}</div>
                                <div class="text-xs text-slate-500">Matches</div>
                            </div>
                            <div class="bg-white border border-emerald-200/80 rounded-xl p-4 shadow-sm shadow-emerald-900/5 flex flex-col items-center gap-2 text-center">
                                <span class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center"><x-cw-icon name="trophy" class="w-4 h-4" /></span>
                                <div class="text-2xl font-semibold text-emerald-700 tabular-nums leading-none">{{ $record['won'] }}</div>
                                <div class="text-xs text-slate-500">Won</div>
                            </div>
                            <div class="bg-white border border-rose-200/80 rounded-xl p-4 shadow-sm shadow-rose-900/5 flex flex-col items-center gap-2 text-center">
                                <span class="w-9 h-9 rounded-lg bg-rose-50 text-rose-700 flex items-center justify-center"><x-cw-icon name="x" class="w-4 h-4" /></span>
                                <div class="text-2xl font-semibold text-rose-700 tabular-nums leading-none">{{ $record['lost'] }}</div>
                                <div class="text-xs text-slate-500">Lost</div>
                            </div>
                            <div class="bg-white border border-amber-200/80 rounded-xl p-4 shadow-sm shadow-amber-900/5 flex flex-col items-center gap-2 text-center">
                                <span class="w-9 h-9 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center"><x-cw-icon name="star" class="w-4 h-4" /></span>
                                <div class="text-2xl font-semibold text-amber-700 tabular-nums leading-none">{{ $momCount }}</div>
                                <div class="text-xs text-slate-500">Player of Match</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4 shadow-sm shadow-slate-900/5">
                                <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-900 border-b border-slate-100 pb-2.5">
                                    <span class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-700 flex items-center justify-center"><x-cw-icon name="poll" class="w-3.5 h-3.5" /></span>
                                    Batting Stats
                                </h2>
                                <div class="grid grid-cols-3 gap-4 text-center">
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $battingStats['runs'] }}</div>
                                        <div class="text-xs text-slate-500">Runs</div>
                                    </div>
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $battingStats['balls'] }}</div>
                                        <div class="text-xs text-slate-500">Balls</div>
                                    </div>
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $battingStats['strike_rate'] }}</div>
                                        <div class="text-xs text-slate-500">Strike Rate</div>
                                    </div>
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $battingStats['fours'] }}</div>
                                        <div class="text-xs text-slate-500">4s</div>
                                    </div>
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $battingStats['sixes'] }}</div>
                                        <div class="text-xs text-slate-500">6s</div>
                                    </div>
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $battingStats['matches'] }}</div>
                                        <div class="text-xs text-slate-500">Innings</div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4 shadow-sm shadow-slate-900/5">
                                <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-900 border-b border-slate-100 pb-2.5">
                                    <span class="w-6 h-6 rounded-md bg-sky-50 text-sky-700 flex items-center justify-center"><x-cw-icon name="bolt" class="w-3.5 h-3.5" /></span>
                                    Bowling Stats
                                </h2>
                                <div class="grid grid-cols-2 gap-4 text-center">
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $bowlingStats['wickets'] }}</div>
                                        <div class="text-xs text-slate-500">Wickets</div>
                                    </div>
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $bowlingStats['economy'] }}</div>
                                        <div class="text-xs text-slate-500">Economy</div>
                                    </div>
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ $bowlingStats['runs_conceded'] }}</div>
                                        <div class="text-xs text-slate-500">Runs Conceded</div>
                                    </div>
                                    <div>
                                        <div class="text-lg font-medium text-slate-900 tabular-nums">{{ intdiv($bowlingStats['balls'], 6) }}.{{ $bowlingStats['balls'] % 6 }}</div>
                                        <div class="text-xs text-slate-500">Overs</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                {{-- 3. AWARDS TAB --}}
                @elseif($activeTab === 'awards')
                    @if($momMatches->isNotEmpty() || $mosAwards->isNotEmpty() || $tournamentTitles->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($momMatches as $mm)
                                <a href="{{ $mm->canonicalUrl() }}" class="bg-white bg-gradient-to-br from-amber-50/60 to-white border border-amber-200 rounded-xl p-4 space-y-1.5 shadow-sm shadow-amber-900/5 hover:shadow-md hover:-translate-y-0.5 transition duration-200">
                                    <div class="flex items-center gap-1.5 text-xs font-medium text-amber-700"><x-cw-icon name="trophy" class="w-3.5 h-3.5" /> Man of the Match</div>
                                    <div class="text-sm font-medium text-slate-900">{{ $mm->teamA?->name }} vs {{ $mm->teamB?->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $mm->result_text ?: 'Match completed' }}</div>
                                </a>
                            @endforeach
                            @foreach($mosAwards as $mos)
                                <div class="bg-white border border-amber-200 rounded-xl p-4 space-y-1.5">
                                    <div class="flex items-center gap-1.5 text-xs font-medium text-amber-700"><x-cw-icon name="star" class="w-3.5 h-3.5" /> Man of the Series</div>
                                    <div class="text-sm font-medium text-slate-900">{{ $mos->tournament?->name ?? 'Tournament' }}</div>
                                </div>
                            @endforeach
                            @foreach($tournamentTitles as $tt)
                                <div class="bg-white border border-emerald-200 rounded-xl p-4 space-y-1.5">
                                    <div class="flex items-center gap-1.5 text-xs font-medium text-emerald-700"><x-cw-icon name="trophy" class="w-3.5 h-3.5" /> Tournament Winner</div>
                                    <div class="text-sm font-medium text-slate-900">{{ $tt->tournament?->name ?? 'Tournament' }}</div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-sm text-slate-500">
                            No awards won yet.
                        </div>
                    @endif

                {{-- 4. BADGES TAB --}}
                @elseif($activeTab === 'badges')
                    <div class="bg-white border border-slate-200 rounded-xl p-12 text-center space-y-2">
                        <div class="mx-auto w-12 h-12 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center"><x-cw-icon name="trophy" class="w-5 h-5" /></div>
                        <div class="text-sm font-medium text-slate-700">No badges won</div>
                        <p class="text-xs text-slate-500">Badges earned from matches and milestones will appear here.</p>
                    </div>

                {{-- 5. TEAMS TAB --}}
                @elseif($activeTab === 'teams')
                    @if($teams->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($teams as $t)
                                <a href="{{ route('local-cricket.teams.show', $t->id) }}" class="bg-white border border-slate-200 rounded-xl p-4 flex items-center gap-3.5 shadow-sm shadow-slate-900/5 hover:shadow-md hover:border-slate-300 hover:-translate-y-0.5 transition duration-200">
                                    <div class="w-11 h-11 rounded-full bg-slate-900 text-white flex items-center justify-center text-xs font-medium shrink-0">
                                        {{ strtoupper(substr($t->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-medium text-slate-900 truncate">{{ $t->name }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ collect([$t->city, $t->state])->filter()->implode(', ') ?: 'India' }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-sm text-slate-500">
                            No teams joined yet.
                        </div>
                    @endif

                {{-- 6. PHOTOS TAB --}}
                @elseif($activeTab === 'photos')
                    <div class="bg-white border border-slate-200 rounded-xl p-12 text-center space-y-2">
                        <div class="mx-auto w-12 h-12 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center"><x-cw-icon name="user" class="w-5 h-5" /></div>
                        <div class="text-sm font-medium text-slate-700">No photos added</div>
                        <p class="text-xs text-slate-500">Match moments and photos uploaded by this player will appear here.</p>
                    </div>

                {{-- 7. CONNECTIONS TAB --}}
                @elseif($activeTab === 'connections')
                    @if($connections->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($connections as $conn)
                                <a href="{{ route('local-cricket.players.show', ['identifier' => $conn->captain_username ?: $conn->id]) }}" class="bg-white border border-slate-200 rounded-xl p-4 flex items-center gap-3 shadow-sm shadow-slate-900/5 hover:shadow-md hover:border-slate-300 hover:-translate-y-0.5 transition duration-200">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-medium shrink-0">
                                        {{ strtoupper(substr($conn->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-medium text-slate-900 truncate">{{ $conn->name }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ collect([$conn->city, $conn->state])->filter()->implode(', ') ?: 'Player' }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-sm text-slate-500">
                            No connections yet.
                        </div>
                    @endif

                {{-- 8. PROFILE TAB --}}
                @elseif($activeTab === 'profile')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                            <h2 class="text-sm font-medium text-slate-900 border-b border-slate-100 pb-2">Player Details</h2>
                            <dl class="space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Playing Role</dt>
                                    <dd class="text-slate-900 font-medium flex items-center gap-1.5">
                                        {{ $player->playing_role ? ($roleLabels[$player->playing_role] ?? ucwords(str_replace('_', ' ', $player->playing_role))) : 'Not specified' }}
                                        @if($isWk)
                                            <span class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-700 text-[10px]">WK</span>
                                        @endif
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Age</dt>
                                    <dd class="text-slate-900 font-medium">{{ $playerAge ?: 'Private' }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Batting Style</dt>
                                    <dd class="text-slate-900 font-medium">
                                        {{ $player->batting_style ? ($battingLabels[$player->batting_style] ?? ucwords(str_replace('_', ' ', $player->batting_style))) : 'Not specified' }}
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Bowling Style</dt>
                                    <dd class="text-slate-900 font-medium">
                                        {{ $player->bowling_style ? ($bowlingLabels[$player->bowling_style] ?? ucwords(str_replace('_', ' ', $player->bowling_style))) : 'Not specified' }}
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Location</dt>
                                    <dd class="text-slate-900 font-medium">{{ $placeText }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                            <h2 class="text-sm font-medium text-slate-900 border-b border-slate-100 pb-2">Social Media Profiles</h2>
                            @if(! empty($socialLinks))
                                <div class="flex flex-wrap gap-2.5">
                                    @if(! empty($socialLinks['instagram']))
                                        <a href="{{ $socialLinks['instagram'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-pink-50 border border-pink-200 text-pink-700 text-xs font-medium hover:bg-pink-100 transition">Instagram</a>
                                    @endif
                                    @if(! empty($socialLinks['youtube']))
                                        <a href="{{ $socialLinks['youtube'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-medium hover:bg-red-100 transition">YouTube</a>
                                    @endif
                                    @if(! empty($socialLinks['facebook']))
                                        <a href="{{ $socialLinks['facebook'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 text-xs font-medium hover:bg-blue-100 transition">Facebook</a>
                                    @endif
                                </div>
                            @else
                                <p class="text-sm text-slate-500">No social media profiles added.</p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </main>
</div>
