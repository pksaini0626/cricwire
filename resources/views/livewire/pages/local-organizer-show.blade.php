@php
    $profileUrl = $profile->publicUrl();
    $returnUri = parse_url($profileUrl, PHP_URL_PATH) ?: '/';
    $loginUrl = route('google.redirect', ['intended' => $returnUri]);

    // State & District are ALWAYS public on organizer profiles
    $orgDistrict = $profile->city?->name ?: ($profile->user?->city ?: null);
    $orgState = $profile->state?->name ?: ($profile->user?->state ?: null);
    $placeText = collect([$orgDistrict, $orgState])->filter()->implode(', ') ?: 'India';

    $bannerUrl = $profile->bannerUrl() ?: asset('images/local-cricket/default-player-banner.jpg');
    $avatarUrl = $profile->avatarUrl();
    $cleanWa = $profile->whatsapp_number ? preg_replace('/\D/', '', $profile->whatsapp_number) : null;

    $tabs = [
        'matches' => 'Matches',
        'tournaments' => 'Tournaments',
        'reviews' => 'Reviews',
        'profile' => 'Profile',
    ];
@endphp

<div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <x-header />

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="flex items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-teal-700 hover:underline underline-offset-4">Local Cricket</a>
                <span>/</span>
                <span class="text-slate-500">Organizer</span>
                <span>/</span>
                <span class="text-slate-700 truncate">{{ $profile->display_name }}</span>
            </div>
            @if($isOwner)
                <a href="{{ route('local-cricket.organizer.dashboard') }}" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 shrink-0 transition">
                    Organizer Panel
                </a>
            @endif
        </nav>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        {{-- Organizer Header Card (Matches Player Profile Style) --}}
        <section class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-md shadow-slate-900/5 ring-1 ring-slate-900/[0.03]">
            {{-- Banner --}}
            <div class="relative h-44 sm:h-56 md:h-64 overflow-hidden bg-slate-900">
                <img src="{{ $bannerUrl }}" alt="{{ $profile->display_name }} banner" class="w-full h-full object-cover object-center" />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-slate-950/15 to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-emerald-900/30 via-transparent to-teal-900/20"></div>
            </div>

            <div class="px-5 sm:px-7 pb-6 pt-3 sm:pt-4">
                <div class="relative flex flex-col md:flex-row md:items-start justify-between gap-4">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4 min-w-0">
                        <div class="shrink-0 -mt-16 sm:-mt-20">
                            <div class="p-1 rounded-2xl bg-white shadow-lg shadow-slate-900/15 ring-1 ring-slate-200">
                                @if($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="{{ $profile->display_name }}" class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl object-cover bg-slate-100" />
                                @else
                                    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl bg-slate-100 flex items-center justify-center text-slate-600 font-medium text-3xl">
                                        {{ strtoupper(substr($profile->display_name ?: 'O', 0, 1)) }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-1.5 pt-0.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">{{ $profile->display_name }}</h1>
                                <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-medium text-amber-800">
                                    Organizer
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-slate-600">
                                <span>{{ '@' . $profile->username }}</span>
                                <span class="inline-flex items-center gap-1 text-slate-600">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.373-6-10a6 6 0 1 1 12 0c0 4.627-6 10-6 10Z" />
                                        <circle cx="12" cy="11" r="2.5" />
                                    </svg>
                                    {{ $placeText }}
                                </span>
                                <span class="text-slate-500">{{ number_format($followersCount) }} {{ Str::plural('follower', $followersCount) }}</span>
                            </div>

                            {{-- Direct WhatsApp & Social links --}}
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @if($cleanWa)
                                    <a href="https://wa.me/{{ $cleanWa }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-medium transition">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                        <span>{{ $profile->whatsapp_number }}</span>
                                    </a>
                                @endif
                                @if($profile->show_contact && $profile->contact_number)
                                    <a href="tel:{{ $profile->contact_number }}"
                                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-medium transition">
                                        Call {{ $profile->contact_number }}
                                    </a>
                                @endif
                                @if($profile->instagram_url)
                                    <a href="{{ $profile->instagram_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium transition">
                                        Instagram
                                    </a>
                                @endif
                                @if($profile->youtube_url)
                                    <a href="{{ $profile->youtube_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium transition">
                                        YouTube
                                    </a>
                                @endif
                                @if($profile->facebook_url)
                                    <a href="{{ $profile->facebook_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium transition">
                                        Facebook
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($isOwner)
                            <a href="{{ route('local-cricket.organizer.edit') }}"
                               class="inline-flex items-center px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-medium transition">
                                Edit Profile
                            </a>
                        @else
                            @guest
                                <a href="{{ $loginUrl }}"
                                   class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-medium shadow-sm transition">
                                    Follow
                                </a>
                            @else
                                <button type="button" wire:click="toggleFollow" wire:loading.attr="disabled"
                                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg text-xs sm:text-sm font-medium transition cursor-pointer {{ $isFollowing ? 'bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800' : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm' }}">
                                    <span>{{ $isFollowing ? 'Following' : 'Follow' }}</span>
                                </button>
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

                @if($feedbackMessage)
                    <p class="mt-3 text-xs text-emerald-700">{{ $feedbackMessage }}</p>
                @endif

                {{-- Stats Strip --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-5 pt-5 border-t border-slate-100">
                    <button type="button" wire:click="setTab('matches')" class="rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-100/80 px-3 py-3 text-center transition cursor-pointer">
                        <div class="text-xl font-medium text-slate-900 tabular-nums">{{ number_format($totalMatches) }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Matches Organised</div>
                    </button>
                    <button type="button" wire:click="setTab('tournaments')" class="rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-100/80 px-3 py-3 text-center transition cursor-pointer">
                        <div class="text-xl font-medium text-slate-900 tabular-nums">{{ number_format($totalTournaments) }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Tournaments Organised</div>
                    </button>
                    <button type="button" wire:click="setTab('reviews')" class="rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-100/80 px-3 py-3 text-center transition cursor-pointer">
                        <div class="text-xl font-medium text-amber-600 tabular-nums flex items-center justify-center gap-1">
                            <span>{{ $reviewsCount > 0 ? number_format($avgRating, 1) : '—' }}</span>
                            @if($reviewsCount > 0)
                                <svg class="w-4 h-4 text-amber-500 fill-amber-400" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">Ratings</div>
                    </button>
                    <button type="button" wire:click="setTab('reviews')" class="rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-100/80 px-3 py-3 text-center transition cursor-pointer">
                        <div class="text-xl font-medium text-slate-900 tabular-nums">{{ number_format($reviewsCount) }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Reviews</div>
                    </button>
                    <div class="col-span-2 sm:col-span-1 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-3 text-center">
                        <div class="text-xl font-medium text-emerald-700 tabular-nums">{{ number_format($followersCount) }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Followers</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Navigation Tab Bar (Matches Player Profile Style) --}}
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm shadow-slate-900/5 overflow-hidden">
            <nav class="flex items-center gap-1 overflow-x-auto no-scrollbar px-2 pt-2 border-b border-slate-200 bg-slate-50/60">
                @foreach($tabs as $tabKey => $tabLabel)
                    <button
                        type="button"
                        wire:click="setTab('{{ $tabKey }}')"
                        class="flex-1 min-w-[100px] whitespace-nowrap px-4 py-3 text-sm text-center rounded-t-lg border-b-2 transition cursor-pointer {{ $activeTab === $tabKey ? 'border-rose-600 text-rose-700 font-medium bg-white shadow-[0_-1px_6px_rgba(15,23,42,0.06)]' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-white/70 font-normal' }}"
                    >
                        {{ $tabLabel }}
                        @if($tabKey === 'matches' && $totalMatches > 0)
                            <span class="ml-1 text-xs text-slate-400">({{ $totalMatches }})</span>
                        @elseif($tabKey === 'tournaments' && $totalTournaments > 0)
                            <span class="ml-1 text-xs text-slate-400">({{ $totalTournaments }})</span>
                        @elseif($tabKey === 'reviews' && $reviewsCount > 0)
                            <span class="ml-1 text-xs text-slate-400">({{ $reviewsCount }})</span>
                        @endif
                    </button>
                @endforeach
            </nav>

            <div class="p-5 sm:p-6 bg-slate-50/40">
                {{-- MATCHES TAB --}}
                @if($activeTab === 'matches')
                    @if($organizedMatches->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                            @foreach($organizedMatches as $m)
                                @php
                                    $isLive = in_array($m->status, [\App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK, \App\Models\LocalMatch::STATUS_INTERRUPTED], true);
                                    $isPast = in_array($m->status, [\App\Models\LocalMatch::STATUS_COMPLETED, \App\Models\LocalMatch::STATUS_WALKOVER, \App\Models\LocalMatch::STATUS_ABANDONED, \App\Models\LocalMatch::STATUS_NO_RESULT], true);
                                    $innA = $m->innings->firstWhere('batting_team_id', $m->team_a_id);
                                    $innB = $m->innings->firstWhere('batting_team_id', $m->team_b_id);
                                    $wonA = $isPast && (int) $m->winner_team_id === (int) $m->team_a_id;
                                    $wonB = $isPast && (int) $m->winner_team_id === (int) $m->team_b_id;
                                    $mDate = $m->starts_at ? $m->starts_at->copy()->timezone('Asia/Kolkata')->format('d-M-y') : 'TBA';
                                    $metaLine = collect([$m->city ?: $m->ground_city, $mDate, $m->overs ? ($m->overs . ' Ov.') : null])->filter()->implode(', ');
                                    $footerText = $m->result_text;
                                    if (! $footerText && $m->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $m->tossWinner) {
                                        $footerText = $m->tossWinner->name . ' won the toss and elected to ' . ($m->toss_decision === 'bowl' ? 'bowl' : 'bat');
                                    }
                                    if (! $footerText) {
                                        $footerText = $isLive ? 'Match in progress' : 'Toss is pending';
                                    }
                                @endphp
                                <a href="{{ $m->canonicalUrl() }}" class="group block bg-white border border-slate-200 rounded-xl shadow-sm shadow-slate-900/5 hover:shadow-md hover:border-teal-200 transition overflow-hidden flex flex-col justify-between">
                                    <div class="px-4 py-2.5 border-b border-slate-100 text-xs text-slate-600 truncate">
                                        {{ $m->isTournament() ? ($m->tournament?->name ?? 'Tournament Match') : 'Challenge Match' }}
                                    </div>
                                    <div class="px-4 py-3.5 space-y-3 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="text-[11px] text-slate-500 min-w-0 truncate">
                                                {{ $metaLine ?: 'Venue TBA' }}
                                            </div>
                                            @if($isLive)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-medium shrink-0">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>Live
                                                </span>
                                            @elseif($isPast)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-medium shrink-0">
                                                    Completed
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-medium shrink-0">
                                                    Upcoming
                                                </span>
                                            @endif
                                        </div>

                                        <div class="space-y-2 text-sm">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="truncate {{ $wonB ? 'text-slate-500' : 'text-slate-900 font-medium' }}">{{ $m->teamA?->name ?? 'Team A' }}</span>
                                                <span class="tabular-nums shrink-0 {{ $wonB ? 'text-slate-500' : 'text-slate-900 font-medium' }}">
                                                    @if($innA)
                                                        {{ $innA->total_runs }}/{{ $innA->wickets }} <span class="text-xs font-normal text-slate-500">({{ $innA->overs_display }})</span>
                                                    @else
                                                        <span class="text-xs text-slate-400">—</span>
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="truncate {{ $wonA ? 'text-slate-500' : 'text-slate-900 font-medium' }}">{{ $m->teamB?->name ?? 'Team B' }}</span>
                                                <span class="tabular-nums shrink-0 {{ $wonA ? 'text-slate-500' : 'text-slate-900 font-medium' }}">
                                                    @if($innB)
                                                        {{ $innB->total_runs }}/{{ $innB->wickets }} <span class="text-xs font-normal text-slate-500">({{ $innB->overs_display }})</span>
                                                    @else
                                                        <span class="text-xs text-slate-400">—</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 text-xs text-teal-700 truncate">
                                        {{ $footerText }}
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-sm text-slate-500">
                            No organised matches yet.
                        </div>
                    @endif
                @endif

                {{-- TOURNAMENTS TAB --}}
                @if($activeTab === 'tournaments')
                    <div class="space-y-5">
                        <div class="bg-white border border-slate-200 rounded-xl p-5">
                            <h2 class="text-sm font-medium text-slate-900 mb-3">Upcoming tournaments</h2>
                            @forelse($upcomingTournaments as $t)
                                <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 -mx-2 px-2 rounded-lg transition">
                                    <div class="min-w-0">
                                        <div class="text-sm font-medium text-slate-900 truncate">{{ $t->name }}</div>
                                        <div class="text-xs text-slate-500">{{ $t->city }}{{ $t->city && $t->state ? ', ' : '' }}{{ $t->state }}</div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-[11px] font-medium text-amber-800 shrink-0">Upcoming</span>
                                </a>
                            @empty
                                <p class="text-sm text-slate-500">No upcoming tournaments.</p>
                            @endforelse
                        </div>

                        <div class="bg-white border border-slate-200 rounded-xl p-5">
                            <h2 class="text-sm font-medium text-slate-900 mb-3">Completed tournaments</h2>
                            @forelse($completedTournaments as $t)
                                <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 -mx-2 px-2 rounded-lg transition">
                                    <div class="min-w-0">
                                        <div class="text-sm font-medium text-slate-900 truncate">{{ $t->name }}</div>
                                        <div class="text-xs text-slate-500">{{ $t->city }}{{ $t->city && $t->state ? ', ' : '' }}{{ $t->state }}</div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-medium text-emerald-800 shrink-0">Completed</span>
                                </a>
                            @empty
                                <p class="text-sm text-slate-500">No completed tournaments.</p>
                            @endforelse
                        </div>
                    </div>
                @endif

                {{-- REVIEWS TAB --}}
                @if($activeTab === 'reviews')
                    <div class="space-y-5">
                        <div class="bg-white border border-slate-200 rounded-xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <div class="text-3xl font-medium text-slate-900 tabular-nums">{{ $reviewsCount > 0 ? number_format($avgRating, 1) : '—' }}</div>
                                <div>
                                    <div class="flex items-center gap-0.5">
                                        @for($i = 1; $i <= 5; $i++)
                                            <svg class="w-4 h-4 {{ $i <= round($avgRating) ? 'text-amber-400 fill-amber-400' : 'text-slate-200 fill-slate-200' }}" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                        @endfor
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">Based on {{ number_format($reviewsCount) }} {{ Str::plural('review', $reviewsCount) }}</div>
                                </div>
                            </div>

                            @if(! $isOwner)
                                @guest
                                    <a href="{{ $loginUrl }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-slate-900 text-white text-xs sm:text-sm font-medium hover:bg-slate-800 transition">
                                        Sign in to review
                                    </a>
                                @else
                                    <button type="button" wire:click="$toggle('showReviewForm')" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-slate-900 text-white text-xs sm:text-sm font-medium hover:bg-slate-800 transition cursor-pointer">
                                        {{ $myReview ? 'Edit your review' : 'Write a review' }}
                                    </button>
                                @endguest
                            @endif
                        </div>

                        @if($showReviewForm && auth()->check() && ! $isOwner)
                            <form wire:submit="submitReview" class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-2">Your rating</label>
                                    <div class="flex items-center gap-1.5">
                                        @for($i = 1; $i <= 5; $i++)
                                            <button type="button" wire:click="$set('reviewRating', {{ $i }})" class="p-1 cursor-pointer" aria-label="Rate {{ $i }} stars">
                                                <svg class="w-6 h-6 transition {{ $i <= $reviewRating ? 'text-amber-400 fill-amber-400' : 'text-slate-300 fill-slate-100 hover:text-amber-300' }}" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                            </button>
                                        @endfor
                                    </div>
                                    @error('reviewRating') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Review (optional)</label>
                                    <textarea wire:model="reviewText" rows="3" maxlength="1000" placeholder="Share your experience playing in tournaments or matches organised by {{ $profile->display_name }}" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:border-emerald-500 outline-none"></textarea>
                                    @error('reviewText') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-medium transition cursor-pointer">
                                        Save Review
                                    </button>
                                    <button type="button" wire:click="$set('showReviewForm', false)" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs sm:text-sm font-medium hover:bg-slate-50 cursor-pointer">
                                        Cancel
                                    </button>
                                    @if($myReview)
                                        <button type="button" wire:click="deleteMyReview" wire:confirm="Remove your review?" class="ml-auto px-3 py-2 rounded-lg text-rose-700 hover:bg-rose-50 text-xs font-medium cursor-pointer">
                                            Delete Review
                                        </button>
                                    @endif
                                </div>
                            </form>
                        @endif

                        <div class="bg-white border border-slate-200 rounded-xl divide-y divide-slate-100">
                            @forelse($reviews as $rev)
                                <div class="p-4 sm:p-5 space-y-2">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-600 text-xs font-medium shrink-0">
                                                {{ strtoupper(substr($rev->user?->name ?? 'U', 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-sm font-medium text-slate-900 truncate">{{ $rev->user?->name ?? 'Cricwire User' }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $rev->created_at?->diffForHumans() }}</div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-0.5 shrink-0">
                                            @for($i = 1; $i <= 5; $i++)
                                                <svg class="w-3.5 h-3.5 {{ $i <= $rev->rating ? 'text-amber-400 fill-amber-400' : 'text-slate-200 fill-slate-200' }}" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                            @endfor
                                        </div>
                                    </div>
                                    @if($rev->review)
                                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $rev->review }}</p>
                                    @endif
                                </div>
                            @empty
                                <div class="p-8 text-center text-sm text-slate-500">
                                    No reviews yet. Be the first to rate this organizer.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endif

                {{-- PROFILE TAB --}}
                @if($activeTab === 'profile')
                    <div class="bg-white border border-slate-200 rounded-xl p-5 sm:p-6 space-y-5">
                        @if($profile->about)
                            <div>
                                <h2 class="text-xs uppercase tracking-wider text-slate-400 font-medium mb-1.5">About</h2>
                                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $profile->about }}</p>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                            <div>
                                <div class="text-xs uppercase tracking-wider text-slate-400 font-medium">State</div>
                                <div class="text-sm text-slate-900 mt-1">{{ $orgState ?: 'Not specified' }}</div>
                            </div>
                            <div>
                                <div class="text-xs uppercase tracking-wider text-slate-400 font-medium">District</div>
                                <div class="text-sm text-slate-900 mt-1">{{ $orgDistrict ?: 'Not specified' }}</div>
                            </div>
                            <div>
                                <div class="text-xs uppercase tracking-wider text-slate-400 font-medium">WhatsApp</div>
                                <div class="text-sm text-slate-900 mt-1">
                                    @if($cleanWa)
                                        <a href="https://wa.me/{{ $cleanWa }}" target="_blank" rel="noopener noreferrer" class="text-emerald-700 hover:underline">{{ $profile->whatsapp_number }}</a>
                                    @else
                                        <span class="text-slate-400">Not provided</span>
                                    @endif
                                </div>
                            </div>
                            <div>
                                <div class="text-xs uppercase tracking-wider text-slate-400 font-medium">Contact</div>
                                <div class="text-sm text-slate-900 mt-1">
                                    @if($profile->show_contact && $profile->contact_number)
                                        <a href="tel:{{ $profile->contact_number }}" class="text-teal-700 hover:underline">{{ $profile->contact_number }}</a>
                                    @else
                                        <span class="text-slate-400">Private</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($profile->instagram_url || $profile->youtube_url || $profile->facebook_url)
                            <div class="pt-3 border-t border-slate-100">
                                <div class="text-xs uppercase tracking-wider text-slate-400 font-medium mb-2">Social Media</div>
                                <div class="flex flex-wrap gap-2">
                                    @if($profile->instagram_url)
                                        <a href="{{ $profile->instagram_url }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-medium text-slate-700 transition">Instagram</a>
                                    @endif
                                    @if($profile->youtube_url)
                                        <a href="{{ $profile->youtube_url }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-medium text-slate-700 transition">YouTube</a>
                                    @endif
                                    @if($profile->facebook_url)
                                        <a href="{{ $profile->facebook_url }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-medium text-slate-700 transition">Facebook</a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </main>
</div>
