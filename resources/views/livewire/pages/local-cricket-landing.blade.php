@php
    $returnUri = route('local-cricket.landing', [], false);
    $loginUrl = route('google.redirect', ['intended' => $returnUri]);
    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = collect($parts)->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        return $letters !== '' ? $letters : 'CW';
    };
    $roleLabels = [
        'batsman' => 'Batsman',
        'bowler' => 'Bowler',
        'all_rounder' => 'All Rounder',
        'wicket_keeper' => 'Wicket Keeper',
    ];
    $battingLabels = \App\Livewire\Components\UserCricketProfile::BATTING_STYLES;
    $bowlingLabels = \App\Livewire\Components\UserCricketProfile::BOWLING_STYLES;
@endphp

<div class="min-h-screen flex flex-col overflow-x-clip bg-slate-50 text-slate-900">
    <x-header />

    <main class="flex-1">
        {{-- SECTION 1: HERO (Daylight Light Theme) --}}
        <section aria-labelledby="hero-heading" class="relative overflow-hidden bg-white border-b border-slate-200 text-slate-900">
            <div class="relative max-w-7xl mx-auto">
                <div class="relative min-h-[420px] sm:min-h-[480px] lg:min-h-[520px] flex items-center">
                    <img
                        src="{{ asset('images/local-cricket/hero-local-cricket.webp') }}"
                        alt="Indian local cricket team celebrating with trophy under stadium floodlights"
                        width="1600"
                        height="900"
                        loading="eager"
                        fetchpriority="high"
                        class="absolute inset-0 w-full h-full object-cover object-right opacity-20"
                    >
                    <div class="absolute inset-0 bg-gradient-to-r from-white via-white/95 to-lime-50/60"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-white via-transparent to-white/60"></div>

                    <div class="relative z-10 w-full px-4 sm:px-6 lg:px-8 py-12 sm:py-16 lg:py-20 max-w-3xl space-y-6">
                        <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-brand-lime-ink bg-brand-lime-soft border border-lime-300 px-3 py-1 rounded-full">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            LOCAL CRICKET, LIVE NEAR YOU
                        </p>

                        <h1 id="hero-heading" class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-brand-navy leading-[1.15]">
                            Local Cricket Matches, Teams &amp; Tournaments Near You
                        </h1>

                        <p class="text-sm sm:text-base lg:text-lg text-slate-600 leading-relaxed max-w-2xl">
                            Create your player profile and team, find players around you, challenge local teams, organise series and tournaments, and follow every local match live, ball by ball.
                        </p>

                        {{-- Hero Main Actions --}}
                        <div class="flex flex-wrap items-center gap-x-7 gap-y-3 pt-1">
                            <a
                                href="{{ auth()->check() ? route('local-cricket.teams.create') : route('google.redirect', ['intended' => route('local-cricket.teams.create', [], false)]) }}"
                                @if(auth()->check()) wire:navigate @endif
                                class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-xl bg-brand-lime hover:bg-brand-lime-hover text-sm sm:text-base font-bold text-slate-900 shadow-xs transition"
                            >
                                <span>Create Your Team</span>
                                <x-cw-icon name="arrow-right" class="w-4 h-4" />
                            </a>

                            <a
                                href="#players-around-you"
                                class="inline-flex items-center gap-2 min-h-[44px] text-sm sm:text-base font-bold text-brand-navy hover:text-emerald-700 hover:underline underline-offset-4 transition"
                            >
                                <span>Find Players Near You</span>
                                <x-cw-icon name="arrow-right" class="w-4 h-4" />
                            </a>

                            <a
                                href="{{ auth()->check() ? route('local-cricket.challenges.create') : route('google.redirect', ['intended' => route('local-cricket.challenges.create', [], false)]) }}"
                                @if(auth()->check()) wire:navigate @endif
                                class="inline-flex items-center gap-2 min-h-[44px] text-sm sm:text-base font-bold text-emerald-700 hover:underline underline-offset-4 transition"
                            >
                                <span>Challenge a Team</span>
                                <x-cw-icon name="arrow-right" class="w-4 h-4" />
                            </a>

                            <a
                                href="{{ auth()->check() ? route('local-cricket.tournaments.create') : route('google.redirect', ['intended' => route('local-cricket.tournaments.create', [], false)]) }}"
                                @if(auth()->check()) wire:navigate @endif
                                class="inline-flex items-center gap-2 min-h-[44px] text-sm sm:text-base font-bold text-amber-700 hover:underline underline-offset-4 transition"
                            >
                                <span>Organise a Tournament</span>
                                <x-cw-icon name="arrow-right" class="w-4 h-4" />
                            </a>
                        </div>

                        {{-- Trust Row --}}
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 pt-2 text-xs sm:text-sm text-slate-700">
                            <span class="inline-flex items-center gap-1.5 font-medium">
                                <x-cw-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Live Local Scoring</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 font-medium">
                                <x-cw-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Teams and Challenges</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 font-medium">
                                <x-cw-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Players and Tournaments Near You</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- SECTION 2: PERSONAL HUB STRIP (Logged In Only, #071626) --}}
        @auth
            @if($personal)
                <section id="personal-hub" aria-labelledby="personal-hub-heading" class="bg-white border-y border-slate-200 text-slate-900 shadow-xs">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                                <h2 id="personal-hub-heading" class="text-sm sm:text-base font-bold text-slate-900">
                                    Welcome back, <span class="text-emerald-700">{{ auth()->user()->name }}</span>
                                </h2>

                                <nav aria-label="Personal Cricket Hub" class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs sm:text-sm">
                                    @if($personal['myTeams']->isNotEmpty())
                                        <a href="#my-teams" class="inline-flex items-center gap-1 min-h-[40px] font-semibold text-slate-700 hover:text-emerald-700 hover:underline underline-offset-4">
                                            My Teams <span class="text-amber-700">({{ $personal['myTeams']->count() }})</span>
                                        </a>
                                    @endif

                                    @if($personal['myUpcomingMatchesCount'] > 0)
                                        <a href="#matches-near-you" wire:click="setMatchTab('upcoming')" class="inline-flex items-center gap-1 min-h-[40px] font-semibold text-slate-700 hover:text-emerald-700 hover:underline underline-offset-4">
                                            My Upcoming Matches <span class="text-amber-700">({{ $personal['myUpcomingMatchesCount'] }})</span>
                                        </a>
                                    @endif

                                    @if($personal['isScorer'] || $personal['myScoringMatches']->isNotEmpty())
                                        <button type="button" wire:click="$toggle('showPersonalDetails')" class="inline-flex items-center gap-1 min-h-[40px] font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                            Matches to Score @if($personal['myScoringMatches']->isNotEmpty())<span>({{ $personal['myScoringMatches']->count() }})</span>@endif
                                        </button>
                                    @endif

                                    @if($personal['isOrganizer'] || $personal['myTournaments']->isNotEmpty())
                                        <a href="#tournaments-near-you" class="inline-flex items-center gap-1 min-h-[40px] font-semibold text-slate-700 hover:text-amber-700 hover:underline underline-offset-4">
                                            My Tournaments @if($personal['myTournaments']->isNotEmpty())<span>({{ $personal['myTournaments']->count() }})</span>@endif
                                        </a>
                                    @endif

                                    @if($personal['pendingRequestsCount'] > 0)
                                        <button type="button" wire:click="$toggle('showPersonalDetails')" class="inline-flex items-center gap-1 min-h-[40px] font-semibold text-amber-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                            Pending Requests <span>({{ $personal['pendingRequestsCount'] }})</span>
                                        </button>
                                    @endif

                                    <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="inline-flex items-center gap-1 min-h-[40px] font-semibold text-emerald-700 hover:underline underline-offset-4">
                                        Create Team &rarr;
                                    </a>

                                    <a href="{{ route('local-cricket.tournaments.create') }}" wire:navigate class="inline-flex items-center gap-1 min-h-[40px] font-semibold text-slate-700 hover:text-amber-700 hover:underline underline-offset-4">
                                        Organise Tournament &rarr;
                                    </a>
                                </nav>
                            </div>

                            <button
                                type="button"
                                wire:click="$toggle('showPersonalDetails')"
                                class="inline-flex items-center gap-1.5 min-h-[40px] text-xs font-semibold text-slate-600 hover:text-slate-900 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer"
                            >
                                <span>{{ $showPersonalDetails ? 'Hide Activity & Roles' : 'Manage Activity & Roles' }}</span>
                                <x-cw-icon name="chevron-down" class="w-4 h-4 transition-transform {{ $showPersonalDetails ? 'rotate-180' : '' }}" />
                            </button>
                        </div>

                        @if($actionFeedback)
                            <div class="text-xs font-semibold text-emerald-700 py-1">
                                {{ $actionFeedback }}
                            </div>
                        @endif

                        {{-- Expanded Personal Hub (Migrated Dashboard Features: Roles, Requests, Challenges, Venue/Change Requests, Scoring Matches) --}}
                        @if($showPersonalDetails || $personal['pendingRequestsCount'] > 0)
                            <div class="pt-4 border-t border-slate-200 space-y-6">
                                {{-- Venue Pending & Change Requests --}}
                                @if($personal['venuePendingCreatorMatches']->isNotEmpty() || $personal['venuePendingOpponentMatches']->isNotEmpty() || $personal['pendingChangeRequests']->isNotEmpty())
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        @foreach($personal['venuePendingCreatorMatches'] as $vm)
                                            <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 flex items-center justify-between gap-3">
                                                <div>
                                                    <p class="text-xs font-bold text-amber-800">Complete match venue &amp; time</p>
                                                    <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ $vm->teamA?->name ?? 'Team A' }} vs {{ $vm->teamB?->name ?? 'Team B' }}</p>
                                                </div>
                                                <a href="{{ $vm->canonicalUrl() }}" wire:navigate class="text-xs font-semibold text-emerald-700 hover:underline underline-offset-4 shrink-0">Set Venue &rarr;</a>
                                            </div>
                                        @endforeach

                                        @foreach($personal['venuePendingOpponentMatches'] as $vm)
                                            <div class="rounded-xl bg-sky-50 border border-sky-200 p-3.5 flex items-center justify-between gap-3">
                                                <div>
                                                    <p class="text-xs font-bold text-sky-800">Match accepted, waiting for venue</p>
                                                    <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ $vm->teamA?->name ?? 'Team A' }} vs {{ $vm->teamB?->name ?? 'Team B' }}</p>
                                                </div>
                                                <a href="{{ $vm->canonicalUrl() }}" wire:navigate class="text-xs font-semibold text-sky-700 hover:underline underline-offset-4 shrink-0">View &rarr;</a>
                                            </div>
                                        @endforeach

                                        @foreach($personal['pendingChangeRequests'] as $creq)
                                            <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 flex flex-wrap items-center justify-between gap-3">
                                                <div>
                                                    <p class="text-xs font-bold text-rose-800">Pending {{ ucfirst($creq->type) }} Request</p>
                                                    <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ $creq->localMatch?->teamA?->name }} vs {{ $creq->localMatch?->teamB?->name }}</p>
                                                </div>
                                                <div class="flex items-center gap-4">
                                                    <button type="button" wire:click="approveChangeRequest({{ $creq->id }})" class="min-h-[40px] text-xs font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">Approve</button>
                                                    <button type="button" wire:click="rejectChangeRequest({{ $creq->id }})" class="min-h-[40px] text-xs font-semibold text-rose-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">Reject</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Incoming Friend Requests & Contact Requests --}}
                                @if($personal['incomingFriendRequests']->isNotEmpty() || $personal['incomingContactRequests']->isNotEmpty())
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        @if($personal['incomingFriendRequests']->isNotEmpty())
                                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Pending Friend Requests</h3>
                                                @foreach($personal['incomingFriendRequests'] as $freq)
                                                    <div class="flex items-center justify-between gap-3 py-1 border-b border-slate-200/70 last:border-0">
                                                        <a href="{{ route('local-cricket.players.show', ['identifier' => $freq->sender?->captain_username ?: $freq->sender_id]) }}" wire:navigate class="text-sm font-semibold text-slate-900 hover:text-emerald-700 hover:underline">
                                                            {{ $freq->sender?->name ?? 'Player' }}
                                                        </a>
                                                        <div class="flex items-center gap-4">
                                                            <button type="button" wire:click="acceptFriendRequest({{ $freq->id }})" class="min-h-[40px] text-xs font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">Accept</button>
                                                            <button type="button" wire:click="declineFriendRequest({{ $freq->id }})" class="min-h-[40px] text-xs font-semibold text-slate-600 hover:text-rose-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">Decline</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if($personal['incomingContactRequests']->isNotEmpty())
                                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Contact Information Requests</h3>
                                                @foreach($personal['incomingContactRequests'] as $creq)
                                                    <div class="flex items-center justify-between gap-3 py-1 border-b border-slate-200/70 last:border-0">
                                                        <div>
                                                            <a href="{{ route('local-cricket.players.show', ['identifier' => $creq->requester?->captain_username ?: $creq->requester_id]) }}" wire:navigate class="text-sm font-semibold text-slate-900 hover:text-emerald-700 hover:underline">
                                                                {{ $creq->requester?->name ?? 'Player' }}
                                                            </a>
                                                            @if($creq->message)
                                                                <p class="text-xs text-slate-600 mt-0.5">{{ $creq->message }}</p>
                                                            @endif
                                                        </div>
                                                        <div class="flex items-center gap-4 shrink-0">
                                                            <button type="button" wire:click="respondContactRequest({{ $creq->id }}, 'accept')" class="min-h-[40px] text-xs font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">Accept</button>
                                                            <button type="button" wire:click="respondContactRequest({{ $creq->id }}, 'reject')" class="min-h-[40px] text-xs font-semibold text-slate-600 hover:text-rose-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">Reject</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                @if($showPersonalDetails)
                                    {{-- Team Challenges Hub --}}
                                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex items-center gap-5">
                                                <h3 class="text-sm font-bold text-slate-900">Team Challenges</h3>
                                                <button type="button" wire:click="setChallengeTab('received')" class="min-h-[40px] text-xs font-semibold pb-1 bg-transparent border-0 cursor-pointer {{ $challengeTab === 'received' ? 'text-emerald-700 border-b-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900' }}">
                                                    Received ({{ $personal['receivedChallenges']->count() }})
                                                </button>
                                                <button type="button" wire:click="setChallengeTab('sent')" class="min-h-[40px] text-xs font-semibold pb-1 bg-transparent border-0 cursor-pointer {{ $challengeTab === 'sent' ? 'text-emerald-700 border-b-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900' }}">
                                                    Sent ({{ $personal['sentChallenges']->count() }})
                                                </button>
                                                <button type="button" wire:click="setChallengeTab('upcoming')" class="min-h-[40px] text-xs font-semibold pb-1 bg-transparent border-0 cursor-pointer {{ $challengeTab === 'upcoming' ? 'text-emerald-700 border-b-2 border-emerald-600' : 'text-slate-600 hover:text-slate-900' }}">
                                                    Accepted ({{ $personal['upcomingChallenges']->count() }})
                                                </button>
                                            </div>
                                            <div class="flex items-center gap-4 text-xs">
                                                <a href="{{ route('local-cricket.challenges.open') }}" wire:navigate class="font-semibold text-slate-700 hover:text-slate-900 hover:underline underline-offset-4">Open Challenges &rarr;</a>
                                                <a href="{{ route('local-cricket.challenges.create') }}" wire:navigate class="font-semibold text-emerald-700 hover:underline underline-offset-4">Challenge a Team &rarr;</a>
                                            </div>
                                        </div>

                                        @php
                                            $activeChallenges = match($challengeTab) {
                                                'sent' => $personal['sentChallenges'],
                                                'upcoming' => $personal['upcomingChallenges'],
                                                default => $personal['receivedChallenges'],
                                            };
                                        @endphp
                                        @if($activeChallenges->isEmpty())
                                            <p class="text-xs text-slate-500">No challenges in this tab yet.</p>
                                        @else
                                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                                @foreach($activeChallenges as $ch)
                                                    <a href="{{ route('local-cricket.challenges.show', $ch->id) }}" wire:navigate class="block rounded-lg bg-white border border-slate-200 hover:border-emerald-500 p-3 transition">
                                                        <p class="text-xs font-bold text-slate-900">{{ $ch->challengerTeam?->name ?? 'Team' }} vs {{ $ch->opponentTeam?->name ?? 'Open Challenge' }}</p>
                                                        <p class="text-[11px] text-slate-500 mt-1">{{ ucfirst(str_replace('_', ' ', $ch->status)) }} @if($ch->match_date) &bull; {{ \Carbon\Carbon::parse($ch->match_date)->format('d M') }} @endif</p>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Matches to Score --}}
                                    @if($personal['myScoringMatches']->isNotEmpty())
                                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                                            <h3 class="text-sm font-bold text-slate-900">Matches Assigned to You for Scoring</h3>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                                @foreach($personal['myScoringMatches'] as $sm)
                                                    <div class="rounded-lg bg-white border border-slate-200 p-3 flex items-center justify-between gap-2">
                                                        <div class="min-w-0">
                                                            <p class="text-xs font-bold text-slate-900 truncate">{{ $sm->teamA?->name ?? 'Team A' }} vs {{ $sm->teamB?->name ?? 'Team B' }}</p>
                                                            <p class="text-[11px] text-slate-500">{{ ucfirst(str_replace('_', ' ', $sm->status)) }}</p>
                                                        </div>
                                                        <a href="{{ route('local-cricket.matches.score', $sm->id) }}" wire:navigate class="text-xs font-semibold text-emerald-700 hover:underline underline-offset-4 shrink-0">Score &rarr;</a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Local Cricket Roles Selector --}}
                                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <h3 class="text-sm font-bold text-slate-900">Your Local Cricket Roles</h3>
                                            <button type="button" wire:click="saveRoles" class="min-h-[40px] text-xs font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                                Save Roles &rarr;
                                            </button>
                                        </div>
                                        <div class="flex flex-wrap gap-5">
                                            @foreach(['creator' => 'Team Creator / Captain', 'organizer' => 'Tournament Organiser', 'scorer' => 'Live Match Scorer'] as $roleKey => $roleTitle)
                                                @php $hasR = in_array($roleKey, $selectedRoles, true); @endphp
                                                <button
                                                    type="button"
                                                    wire:click="toggleRole('{{ $roleKey }}')"
                                                    class="inline-flex items-center gap-2 min-h-[40px] text-xs font-semibold bg-transparent border-0 p-0 cursor-pointer {{ $hasR ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}"
                                                >
                                                    <x-cw-icon name="{{ $hasR ? 'shield-check' : 'plus' }}" class="w-4 h-4" />
                                                    <span>{{ $roleTitle }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        @endauth

        {{-- SECTION 3: MATCHES NEAR YOU (Light Section) --}}
        <section id="matches-near-you" aria-labelledby="matches-heading" class="bg-slate-50 text-slate-900 py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 id="matches-heading" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#050E1A]">
                            Matches Near You
                        </h2>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-600">
                            <x-cw-icon name="map-pin" class="w-4 h-4 text-[#22C55E]" />
                            <span>Showing matches near <strong class="text-slate-900">{{ $locationLabel }}</strong></span>
                            <button
                                type="button"
                                wire:click="openLocationModal"
                                class="min-h-[40px] inline-flex items-center text-xs sm:text-sm font-semibold text-emerald-700 hover:text-emerald-900 underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer ml-1"
                            >
                                Change
                            </button>
                        </div>
                        @if($matchesScopeNote)
                            <p class="mt-1 text-xs text-slate-500">{{ $matchesScopeNote }}</p>
                        @endif
                    </div>

                    {{-- Text Tabs with Active Underline --}}
                    <div class="flex items-center gap-6 border-b border-slate-200">
                        <button
                            type="button"
                            wire:click="setMatchTab('live')"
                            class="min-h-[40px] pb-2 text-sm font-semibold transition bg-transparent border-0 cursor-pointer {{ $matchTab === 'live' ? 'text-emerald-700 border-b-2 border-emerald-600' : 'text-slate-500 hover:text-slate-900' }}"
                        >
                            Live ({{ $liveMatches->count() }})
                        </button>
                        <button
                            type="button"
                            wire:click="setMatchTab('upcoming')"
                            class="min-h-[40px] pb-2 text-sm font-semibold transition bg-transparent border-0 cursor-pointer {{ $matchTab === 'upcoming' ? 'text-emerald-700 border-b-2 border-emerald-600' : 'text-slate-500 hover:text-slate-900' }}"
                        >
                            Upcoming ({{ $upcomingMatches->count() }})
                        </button>
                        <button
                            type="button"
                            wire:click="setMatchTab('recent')"
                            class="min-h-[40px] pb-2 text-sm font-semibold transition bg-transparent border-0 cursor-pointer {{ $matchTab === 'recent' ? 'text-emerald-700 border-b-2 border-emerald-600' : 'text-slate-500 hover:text-slate-900' }}"
                        >
                            Recent ({{ $recentMatches->count() }})
                        </button>
                    </div>
                </div>

                @php
                    $activeMatchList = match($matchTab) {
                        'upcoming' => $upcomingMatches,
                        'recent' => $recentMatches,
                        default => $liveMatches,
                    };
                @endphp

                @if($activeMatchList->isEmpty())
                    <div class="rounded-2xl bg-white border border-slate-200 p-8 text-center space-y-3">
                        <p class="text-sm sm:text-base font-semibold text-slate-800">
                            No {{ $matchTab }} local matches found right now.
                        </p>
                        <div class="flex flex-wrap items-center justify-center gap-6">
                            <button
                                type="button"
                                wire:click="openLocationModal"
                                class="min-h-[40px] text-sm font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer"
                            >
                                Change Location &rarr;
                            </button>
                            <a
                                href="{{ auth()->check() ? route('local-cricket.challenges.create') : route('google.redirect', ['intended' => route('local-cricket.challenges.create', [], false)]) }}"
                                @if(auth()->check()) wire:navigate @endif
                                class="inline-flex items-center min-h-[40px] text-sm font-semibold text-[#050E1A] hover:text-emerald-700 hover:underline underline-offset-4"
                            >
                                Challenge a Team &rarr;
                            </a>
                        </div>
                    </div>
                @else
                    <div x-data class="relative">
                        <div class="hidden md:flex items-center justify-end gap-4 mb-3">
                            <button
                                type="button"
                                @click="$refs.matchCarousel.scrollBy({ left: -380, behavior: 'smooth' })"
                                aria-label="Previous matches"
                                class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center text-slate-600 hover:text-[#050E1A] bg-transparent border-0 p-0 cursor-pointer"
                            >
                                <x-cw-icon name="chevron-left" class="w-5 h-5" />
                            </button>
                            <button
                                type="button"
                                @click="$refs.matchCarousel.scrollBy({ left: 380, behavior: 'smooth' })"
                                aria-label="Next matches"
                                class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center text-slate-600 hover:text-[#050E1A] bg-transparent border-0 p-0 cursor-pointer"
                            >
                                <x-cw-icon name="chevron-right" class="w-5 h-5" />
                            </button>
                        </div>

                        <div
                            x-ref="matchCarousel"
                            class="flex gap-4 overflow-x-auto snap-x snap-mandatory pb-2 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                        >
                            @if(($delayedMatches ?? collect())->isNotEmpty())
                                <div class="shrink-0 w-full space-y-2 pb-3">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-amber-700">Delayed matches</h3>
                                        <span class="text-[11px] text-slate-500">{{ $delayedMatches->count() }} awaiting update</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                        @foreach($delayedMatches as $dm)
                                            <a href="{{ $dm->canonicalUrl() }}" wire:navigate class="rounded-xl border border-amber-300 bg-amber-50/70 p-3 space-y-1.5 hover:border-amber-500 transition">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="{{ $dm->displayStatusBadgeClasses() }}">{{ $dm->displayStatusLabel() }}</span>
                                                    <span class="text-[11px] text-slate-600">{{ $dm->scheduled_at?->copy()->timezone('Asia/Kolkata')->format('d M, h:i A') }}</span>
                                                </div>
                                                <div class="text-xs sm:text-sm font-semibold text-slate-900 leading-snug truncate">{{ $dm->teamA?->name ?? 'Team A' }} <span class="text-slate-400 font-normal">vs</span> {{ $dm->teamB?->name ?? 'Team B' }}</div>
                                                @if($dm->delayPublicLine())
                                                    <p class="text-[11px] text-slate-700 break-words">{{ $dm->delayPublicLine() }}</p>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @foreach($activeMatchList as $lm)
                                @php
                                    $innA = $lm->innings->firstWhere('batting_team_id', $lm->team_a_id);
                                    $innB = $lm->innings->firstWhere('batting_team_id', $lm->team_b_id);
                                    $ballLabel = $lm->ball_type ? ucfirst($lm->ball_type) . ' Ball' : 'Local Match';
                                    $oversLabel = $lm->overs ? $lm->overs . ' Ov' : ($lm->max_overs ? $lm->max_overs . ' Ov' : null);
                                @endphp
                                <a
                                    href="{{ $lm->canonicalUrl() }}"
                                    wire:navigate
                                    class="snap-start shrink-0 w-[85%] sm:w-[48%] lg:w-[31.5%] block rounded-2xl bg-white border border-slate-200 hover:border-emerald-500 p-4 shadow-sm hover:shadow-md transition space-y-3"
                                >
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="{{ $lm->displayStatusBadgeClasses() }}">{{ $lm->displayStatusLabel() }}</span>

                                        <span class="text-slate-500 font-medium">
                                            {{ $ballLabel }}@if($oversLabel) &bull; {{ $oversLabel }}@endif
                                        </span>
                                    </div>

                                    @if($lm->tournament)
                                        <p class="text-[11px] font-semibold text-blue-700 truncate">
                                            {{ $lm->tournament->name }}
                                        </p>
                                    @endif

                                    <div class="space-y-2.5">
                                        {{-- Team A --}}
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                @if($lm->teamA?->logo_path)
                                                    <img src="{{ asset('storage/' . $lm->teamA->logo_path) }}" alt="{{ $lm->teamA->name }}" width="32" height="32" loading="lazy" class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200">
                                                @else
                                                    <span class="w-8 h-8 rounded-full bg-gradient-to-br from-[#050E1A] to-emerald-700 text-slate-900 text-xs font-bold flex items-center justify-center shrink-0">
                                                        {{ $initials($lm->teamA?->name) }}
                                                    </span>
                                                @endif
                                                <h3 class="text-xs sm:text-sm font-medium text-slate-900 truncate">{{ $lm->teamA?->name ?? 'Team A' }}</h3>
                                            </div>
                                            @if($innA)
                                                <span class="text-xs sm:text-sm font-medium text-slate-900 tabular-nums shrink-0">
                                                    {{ (int) $innA->total_runs }}/{{ (int) $innA->wickets }} <span class="text-[11px] font-light text-slate-500">({{ $innA->overs_display ?? '0.0' }})</span>
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Team B --}}
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                @if($lm->teamB?->logo_path)
                                                    <img src="{{ asset('storage/' . $lm->teamB->logo_path) }}" alt="{{ $lm->teamB->name }}" width="32" height="32" loading="lazy" class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200">
                                                @else
                                                    <span class="w-8 h-8 rounded-full bg-gradient-to-br from-slate-700 to-blue-700 text-slate-900 text-xs font-bold flex items-center justify-center shrink-0">
                                                        {{ $initials($lm->teamB?->name) }}
                                                    </span>
                                                @endif
                                                <h3 class="text-xs sm:text-sm font-medium text-slate-900 truncate">{{ $lm->teamB?->name ?? 'Team B' }}</h3>
                                            </div>
                                            @if($innB)
                                                <span class="text-xs sm:text-sm font-medium text-slate-900 tabular-nums shrink-0">
                                                    {{ (int) $innB->total_runs }}/{{ (int) $innB->wickets }} <span class="text-[11px] font-light text-slate-500">({{ $innB->overs_display ?? '0.0' }})</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    @php $recentResult = $matchTab === 'recent' ? $lm->displayResultText() : null; @endphp
                                    <div class="pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-1">
                                        @if($matchTab === 'recent')
                                            @if($recentResult)
                                                <p class="font-semibold text-emerald-700 truncate">{{ $recentResult }}</p>
                                            @else
                                                <p class="truncate text-slate-500">{{ $lm->ground_name ?: 'Result Pending' }}</p>
                                            @endif
                                        @elseif($matchTab === 'upcoming' && $lm->starts_at)
                                            <p class="font-semibold text-slate-800">
                                                {{ $lm->starts_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}
                                            </p>
                                            <p class="truncate text-slate-500">
                                                {{ $lm->ground_name ?: 'Ground TBA' }}@if($lm->city || $lm->ground_city) &bull; {{ $lm->city ?: $lm->ground_city }}@endif
                                            </p>
                                        @else
                                            <p class="truncate text-slate-500">
                                                {{ $lm->ground_name ?: 'Ground TBA' }}@if($lm->city || $lm->ground_city) &bull; {{ $lm->city ?: $lm->ground_city }}@endif
                                            </p>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- SECTION 4: MY TEAMS (Light Theme) --}}
        <section id="my-teams" aria-labelledby="my-teams-heading" class="bg-slate-50 border-t border-slate-200 text-slate-900 py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h2 id="my-teams-heading" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-brand-navy">
                        My Teams
                    </h2>
                    <div class="flex items-center gap-6">
                        @auth
                            <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="inline-flex items-center gap-1 min-h-[40px] text-sm font-semibold text-slate-600 hover:text-brand-navy hover:underline underline-offset-4">
                                View All &rarr;
                            </a>
                        @endauth
                        <a
                            href="{{ auth()->check() ? route('local-cricket.teams.create') : route('google.redirect', ['intended' => route('local-cricket.teams.create', [], false)]) }}"
                            @if(auth()->check()) wire:navigate @endif
                            class="inline-flex items-center gap-1 min-h-[40px] text-sm font-bold text-emerald-700 hover:underline underline-offset-4"
                        >
                            Create New Team &rarr;
                        </a>
                    </div>
                </div>

                @auth
                    <div class="flex gap-4 overflow-x-auto snap-x snap-mandatory pb-2 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        @foreach($personal['myTeams'] as $team)
                            <a
                                href="{{ filled($team->slug) ? route('local-cricket.teams.show', $team->slug) : route('local-cricket.teams.index') }}"
                                wire:navigate
                                class="snap-start shrink-0 w-[85%] sm:w-[48%] lg:w-[31.5%] block rounded-2xl bg-white border border-slate-200 hover:border-brand-navy/40 shadow-xs overflow-hidden transition"
                            >
                                <div class="h-24 relative bg-gradient-to-r from-brand-navy to-slate-700">
                                    @if($team->banner_path)
                                        <img src="{{ asset('storage/' . $team->banner_path) }}" alt="{{ $team->name }} banner" width="480" height="160" loading="lazy" class="w-full h-full object-cover">
                                    @endif
                                </div>
                                <div class="px-4 pb-4 -mt-7 relative">
                                    @if($team->logo_path)
                                        <img src="{{ asset('storage/' . $team->logo_path) }}" alt="{{ $team->name }} logo" width="56" height="56" loading="lazy" class="w-14 h-14 rounded-xl object-cover border-2 border-white bg-white shadow-xs">
                                    @else
                                        <div class="w-14 h-14 rounded-xl bg-brand-navy border-2 border-white text-slate-900 font-extrabold text-lg flex items-center justify-center shadow-xs">
                                            {{ $initials($team->name) }}
                                        </div>
                                    @endif

                                    <h3 class="mt-2.5 text-base font-bold text-slate-900 truncate">{{ $team->name }}</h3>
                                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                                        {{ $team->city ?: $team->state ?: 'India' }}
                                    </p>
                                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                                        <span>{{ $team->members_count }} {{ Str::plural('Player', $team->members_count) }}</span>
                                        @if($team->captain)
                                            <span>Capt: {{ $team->captain->name }}</span>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        @endforeach

                        {{-- Last Card: Create New Team --}}
                        <a
                            href="{{ route('local-cricket.teams.create') }}"
                            wire:navigate
                            class="snap-start shrink-0 w-[85%] sm:w-[48%] lg:w-[31.5%] flex flex-col items-center justify-center rounded-2xl bg-white border border-dashed border-slate-300 hover:border-brand-navy p-6 text-center transition min-h-[210px]"
                        >
                            <x-cw-icon name="plus" class="w-8 h-8 text-emerald-600" />
                            <h3 class="mt-3 text-base font-bold text-brand-navy">Create New Team</h3>
                            <p class="mt-1 text-xs text-slate-500">Build your squad, invite players &amp; challenge teams nearby.</p>
                        </a>
                    </div>
                @else
                    {{-- Guest Teaser Card --}}
                    <div class="rounded-2xl bg-white border border-slate-200 shadow-xs p-6 sm:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                        <div class="space-y-2 max-w-2xl">
                            <h3 class="text-xl font-extrabold text-brand-navy">Your Team Starts Here</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                Register your local cricket team for free, invite teammates with a link, challenge squads in your district, and track live match scorecards and player stats.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-6 shrink-0">
                            <a
                                href="{{ route('google.redirect', ['intended' => route('local-cricket.teams.create', [], false)]) }}"
                                class="inline-flex items-center gap-1.5 min-h-[44px] px-4 py-2 rounded-xl bg-brand-lime hover:bg-brand-lime-hover text-sm sm:text-base font-bold text-slate-900 transition"
                            >
                                Create Your Team &rarr;
                            </a>
                            <a
                                href="{{ $loginUrl }}"
                                class="inline-flex items-center gap-1.5 min-h-[44px] text-sm sm:text-base font-semibold text-slate-900 hover:text-[#FACC15] hover:underline underline-offset-4"
                            >
                                Login to see your teams &rarr;
                            </a>
                        </div>
                    </div>
                @endauth
            </div>
        </section>

        {{-- SECTION 5: PLAYERS AROUND YOU (White Section) --}}
        <section id="players-around-you" aria-labelledby="players-heading" class="bg-white text-slate-900 py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 id="players-heading" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#050E1A]">
                            Players Around You
                        </h2>
                        @if($playersScopeNote)
                            <p class="mt-1 text-xs sm:text-sm text-slate-500">{{ $playersScopeNote }}</p>
                        @endif
                    </div>

                    <a
                        href="{{ route('local-cricket.players.index') }}"
                        wire:navigate
                        class="inline-flex items-center gap-1 min-h-[40px] text-sm font-semibold text-emerald-700 hover:underline underline-offset-4"
                    >
                        View All Players &rarr;
                    </a>
                </div>

                @if($players->isEmpty())
                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-8 text-center">
                        <p class="text-sm text-slate-600">No public player profiles found in this area yet.</p>
                    </div>
                @else
                    <div class="flex gap-4 overflow-x-auto snap-x snap-mandatory pb-2 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        @foreach($players as $player)
                            @php
                                $playerIdentifier = $player->captain_username ?: $player->id;
                                $profileUrl = route('local-cricket.players.show', ['identifier' => $playerIdentifier]);
                                $avgRating = $player->player_ratings_received_avg_rating ? number_format((float) $player->player_ratings_received_avg_rating, 1) : null;
                                $ratingCount = (int) ($player->player_ratings_received_count ?? 0);
                                $placeText = $player->hide_district
                                    ? ($player->state ?: 'India')
                                    : (collect([$player->city, $player->state])->filter()->implode(', ') ?: 'India');
                                $fState = $friendStates[$player->id] ?? null;
                            @endphp
                            <div class="snap-start shrink-0 w-[85%] sm:w-[48%] lg:w-[24%] rounded-2xl bg-slate-50 border border-slate-200 hover:border-emerald-500 p-4 flex flex-col justify-between gap-4 transition">
                                <a href="{{ $profileUrl }}" wire:navigate class="block space-y-3 group">
                                    <div class="flex items-center gap-3">
                                        @if($player->avatar)
                                            <img src="{{ $player->avatar }}" alt="{{ $player->name }}" width="48" height="48" loading="lazy" class="w-12 h-12 rounded-full object-cover border border-slate-200 shrink-0">
                                        @else
                                            <span class="w-12 h-12 rounded-full bg-gradient-to-br from-[#050E1A] to-emerald-600 text-slate-900 font-bold text-sm flex items-center justify-center shrink-0">
                                                {{ $initials($player->name) }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-bold text-slate-900 group-hover:text-emerald-700 truncate">{{ $player->name }}</h3>
                                            @if($player->captain_username)
                                                <p class="text-xs text-slate-500 truncate">{{ '@' . $player->captain_username }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold">
                                            {{ $roleLabels[$player->playing_role] ?? ucfirst((string) $player->playing_role) }}
                                        </span>
                                        @if($avgRating && $ratingCount > 0)
                                            <span class="inline-flex items-center gap-1 text-amber-600 font-bold">
                                                <x-cw-icon name="star" class="w-3.5 h-3.5 fill-current" />
                                                {{ $avgRating }} ({{ $ratingCount }})
                                            </span>
                                        @endif
                                    </div>

                                    <div class="text-xs text-slate-600 space-y-1">
                                        <p class="truncate">{{ $placeText }}</p>
                                        @if($player->batting_style || $player->bowling_style)
                                            <p class="truncate text-slate-500">
                                                {{ $battingLabels[$player->batting_style] ?? $bowlingLabels[$player->bowling_style] ?? '' }}
                                            </p>
                                        @endif
                                    </div>
                                </a>

                                <div class="pt-2 border-t border-slate-200">
                                    @guest
                                        <a
                                            href="{{ route('google.redirect', ['intended' => $returnUri]) }}"
                                            class="inline-flex items-center min-h-[40px] text-xs font-semibold text-emerald-700 hover:underline underline-offset-4"
                                        >
                                            Send Friend Request &rarr;
                                        </a>
                                    @else
                                        @if($fState && $fState['status'] === 'friends')
                                            <span class="inline-flex items-center min-h-[40px] text-xs font-semibold text-emerald-700">
                                                Friends &#10003;
                                            </span>
                                        @elseif($fState && $fState['status'] === 'sent')
                                            <span class="inline-flex items-center min-h-[40px] text-xs font-semibold text-slate-500">
                                                Request Sent
                                            </span>
                                        @elseif($fState && $fState['status'] === 'accept')
                                            <button
                                                type="button"
                                                wire:click="acceptFriendRequest({{ $fState['id'] }})"
                                                class="inline-flex items-center min-h-[40px] text-xs font-semibold text-blue-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer"
                                            >
                                                Accept Request &rarr;
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="sendFriendRequest({{ $player->id }})"
                                                class="inline-flex items-center min-h-[40px] text-xs font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer"
                                            >
                                                Send Friend Request &rarr;
                                            </button>
                                        @endif
                                    @endguest
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- SECTION 6: TOURNAMENTS NEAR YOU (Light Theme) --}}
        <section id="tournaments-near-you" aria-labelledby="tournaments-heading" class="bg-white border-t border-slate-200 text-slate-900 py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 id="tournaments-heading" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-brand-navy">
                            Tournaments Near You
                        </h2>
                        @if($tournamentsScopeNote)
                            <p class="mt-1 text-xs sm:text-sm text-slate-600">{{ $tournamentsScopeNote }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-6">
                        <button
                            type="button"
                            wire:click="openLocationModal"
                            class="min-h-[40px] text-sm font-semibold text-slate-600 hover:text-brand-navy underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer"
                        >
                            Change Location
                        </button>
                        <a
                            href="{{ route('local-cricket.tournaments.index') }}"
                            wire:navigate
                            class="inline-flex items-center gap-1 min-h-[40px] text-sm font-bold text-emerald-700 hover:underline underline-offset-4"
                        >
                            View All Tournaments &rarr;
                        </a>
                    </div>
                </div>

                {{-- Filters & Sort --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <input
                        type="text"
                        wire:model.live.debounce.350ms="tournamentSearch"
                        placeholder="Search tournament or ground..."
                        aria-label="Search tournament"
                        class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 focus:border-brand-navy focus:bg-white focus:outline-none"
                    >
                    <select wire:model.live="tournamentBallType" aria-label="Filter by ball type" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-navy focus:bg-white focus:outline-none">
                        <option value="">All Ball Types</option>
                        <option value="tennis">Tennis</option>
                        <option value="leather">Leather</option>
                        <option value="other">Other</option>
                    </select>
                    <select wire:model.live="tournamentFormat" aria-label="Filter by format" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-navy focus:bg-white focus:outline-none">
                        <option value="">All Formats</option>
                        <option value="limited_overs">Limited Overs</option>
                        <option value="box_cricket">Box Cricket</option>
                        <option value="test_match">Test Match</option>
                    </select>
                    <select wire:model.live="tournamentStatus" aria-label="Filter by status" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-navy focus:bg-white focus:outline-none">
                        <option value="">All Statuses</option>
                        <option value="upcoming">Upcoming</option>
                        <option value="live">Live</option>
                        <option value="completed">Completed</option>
                    </select>
                    <select wire:model.live="tournamentSort" aria-label="Sort tournaments" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-brand-navy focus:bg-white focus:outline-none">
                        <option value="nearest">Sort: Nearest</option>
                        <option value="starting_soon">Starting Soon</option>
                        <option value="prize_high">Prize High to Low</option>
                        <option value="recently_added">Recently Added</option>
                    </select>
                </div>

                @if($tournaments->isEmpty())
                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-8 text-center space-y-3">
                        <p class="text-sm sm:text-base font-semibold text-slate-800">No tournaments matched your filters.</p>
                        <div class="flex flex-wrap items-center justify-center gap-6">
                            <button type="button" wire:click="openLocationModal" class="min-h-[40px] text-sm font-bold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                Change Location &rarr;
                            </button>
                            <a
                                href="{{ auth()->check() ? route('local-cricket.challenges.create') : route('google.redirect', ['intended' => route('local-cricket.challenges.create', [], false)]) }}"
                                @if(auth()->check()) wire:navigate @endif
                                class="inline-flex items-center gap-2 min-h-[44px] text-sm sm:text-base font-bold text-emerald-700 hover:underline underline-offset-4 transition"
                            >
                                <span>Challenge a Team</span>
                                <x-cw-icon name="arrow-right" class="w-4 h-4" />
                            </a>

                            <a
                                href="{{ auth()->check() ? route('local-cricket.tournaments.create') : route('google.redirect', ['intended' => route('local-cricket.tournaments.create', [], false)]) }}"
                                @if(auth()->check()) wire:navigate @endif
                                class="inline-flex items-center min-h-[40px] text-sm font-bold text-amber-700 hover:underline underline-offset-4"
                            >
                                Organise a Tournament &rarr;
                            </a>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach($tournaments as $t)
                            <a
                                href="{{ route('local-cricket.tournaments.show', $t->slug) }}"
                                wire:navigate
                                class="block rounded-2xl bg-white border border-slate-200 hover:border-brand-navy/40 shadow-xs overflow-hidden transition group"
                            >
                                <div class="h-36 relative bg-gradient-to-br from-brand-navy-soft via-slate-100 to-lime-50">
                                    @if($t->banner_path)
                                        <img src="{{ asset('storage/' . $t->banner_path) }}" alt="{{ $t->name }}" width="480" height="200" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center">
                                            <x-cw-icon name="trophy" class="w-10 h-10 text-amber-600/80" />
                                        </div>
                                    @endif
                                    <span class="absolute top-3 right-3 px-2.5 py-0.5 rounded bg-brand-navy text-[11px] font-bold uppercase text-slate-900 shadow-xs">
                                        {{ ucfirst((string) $t->status) }}
                                    </span>
                                </div>

                                <div class="p-4 space-y-2.5">
                                    <h3 class="text-base font-bold text-slate-900 group-hover:text-brand-navy transition truncate">{{ $t->name }}</h3>

                                    <p class="text-xs text-slate-600 truncate">
                                        {{ collect([$t->ground_name, $t->city ?: $t->ground_city])->filter()->implode(' • ') ?: ($t->state ?: 'India') }}
                                    </p>

                                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                        @if($t->ball_type)
                                            <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">{{ ucfirst($t->ball_type) }}</span>
                                        @endif
                                        @if($t->max_overs)
                                            <span class="px-2 py-0.5 rounded bg-purple-50 border border-purple-200 text-purple-700 font-semibold">{{ $t->max_overs }} Overs</span>
                                        @endif
                                        @if($t->start_date)
                                            <span class="text-slate-400">Starts {{ $t->start_date->format('d M Y') }}</span>
                                        @endif
                                    </div>

                                    <div class="pt-2 border-t border-white/10 flex items-center justify-between text-xs text-slate-400">
                                        <span>{{ $t->teams_count }} {{ Str::plural('Team', $t->teams_count) }} joined</span>
                                        @if($t->organizer)
                                            <span class="truncate max-w-[140px]">By {{ $t->organizer->name }}</span>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- SECTION 7: TESTIMONIALS (Light Section) --}}
        <section id="testimonials" aria-labelledby="testimonials-heading" class="bg-slate-50 text-slate-900 py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <h2 id="testimonials-heading" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#050E1A]">
                    From Local Captains &amp; Organisers
                </h2>

                @if($testimonials->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach($testimonials as $item)
                            <div class="rounded-2xl bg-white border border-slate-200 p-6 space-y-4 shadow-sm">
                                <x-cw-icon name="quote" class="w-6 h-6 text-[#22C55E]" />
                                <p class="text-sm text-slate-700 leading-relaxed">{{ $item['quote'] }}</p>
                                <div class="flex items-center gap-3 pt-2 border-t border-slate-100">
                                    <span class="w-10 h-10 rounded-full bg-gradient-to-br from-[#050E1A] to-emerald-600 text-slate-900 text-xs font-bold flex items-center justify-center shrink-0">
                                        {{ $initials($item['name'] ?? '') }}
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900">{{ $item['name'] ?? '' }}</h3>
                                        <p class="text-xs text-slate-500">{{ collect([$item['team'] ?? null, $item['city'] ?? null])->filter()->implode(' • ') }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl bg-white border border-slate-200 p-6 text-sm text-slate-600">
                        Verified stories from local cricket captains, scorers, and tournament organisers will appear here as our community grows.
                    </div>
                @endif
            </div>
        </section>

        {{-- SECTION 8: HELP AND QUERY (Light Theme) --}}
        <section id="help-query" aria-labelledby="help-heading" class="bg-gradient-to-br from-slate-50 via-white to-lime-50/70 border-t border-slate-200 text-slate-900 py-12 sm:py-16">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="space-y-2">
                    <h2 id="help-heading" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-brand-navy">
                        Need Help With Your Team or Tournament?
                    </h2>
                    <p class="text-sm text-slate-600">
                        Have a question about team registration, live scoring, or organising a tournament? Send us a message and our team will respond.
                    </p>
                </div>

                @if($helpSuccess)
                    <div class="rounded-xl bg-brand-lime-soft border border-lime-300 p-4 text-sm font-semibold text-brand-lime-ink">
                        {{ $helpSuccess }}
                    </div>
                @endif

                @if($helpError)
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm font-semibold text-rose-700">
                        {{ $helpError }}
                    </div>
                @endif

                <form wire:submit="submitHelpQuery" class="space-y-4">
                    {{-- Honeypot --}}
                    <div class="hidden" aria-hidden="true">
                        <input type="text" wire:model="helpWebsite" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="helpName" class="block text-xs font-semibold text-slate-700 mb-1">Name</label>
                            <input id="helpName" type="text" wire:model="helpName" required class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-brand-navy focus:outline-none">
                            @error('helpName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="helpContact" class="block text-xs font-semibold text-slate-700 mb-1">Mobile or Email</label>
                            <input id="helpContact" type="text" wire:model="helpContact" required class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-brand-navy focus:outline-none">
                            @error('helpContact') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="helpCategory" class="block text-xs font-semibold text-slate-700 mb-1">Category</label>
                        <select id="helpCategory" wire:model="helpCategory" class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-brand-navy focus:outline-none">
                            @foreach(\App\Models\HelpQuery::CATEGORIES as $catKey => $catLabel)
                                <option value="{{ $catKey }}">{{ $catLabel }}</option>
                            @endforeach
                        </select>
                        @error('helpCategory') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="helpMessage" class="block text-xs font-semibold text-slate-700 mb-1">Message</label>
                        <textarea id="helpMessage" rows="4" wire:model="helpMessage" required class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-brand-navy focus:outline-none"></textarea>
                        @error('helpMessage') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl bg-brand-lime hover:bg-brand-lime-hover text-sm sm:text-base font-bold text-slate-900 shadow-xs transition cursor-pointer"
                        >
                            <span>Send Query</span>
                            <x-cw-icon name="arrow-right" class="w-4 h-4" />
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    {{-- CHANGE LOCATION MODAL (Searchable State -> District) --}}
    @if($showLocationModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 text-slate-900 space-y-5 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900">Select Location</h3>
                    <button
                        type="button"
                        wire:click="$set('showLocationModal', false)"
                        aria-label="Close location modal"
                        class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 bg-transparent border-0 p-0 cursor-pointer"
                    >
                        <x-cw-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <div class="space-y-4">
                    {{-- Step 1: Searchable State --}}
                    <div class="space-y-1.5">
                        <label for="modalStateSearch" class="block text-xs font-semibold text-slate-700">State</label>
                        <input
                            id="modalStateSearch"
                            type="text"
                            wire:model.live.debounce.200ms="modalStateSearch"
                            placeholder="Search state..."
                            class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none"
                        >
                        <select
                            aria-label="Select state"
                            wire:change="selectModalState($event.target.value)"
                            class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none"
                        >
                            <option value="">-- Select State --</option>
                            @foreach($this->filteredStates as $st)
                                <option value="{{ $st->id }}" @selected($modalStateId === $st->id)>{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Step 2: Searchable District (Disabled until State selected) --}}
                    <div class="space-y-1.5">
                        <label for="modalDistrictSearch" class="block text-xs font-semibold text-slate-700">District / City</label>
                        <input
                            id="modalDistrictSearch"
                            type="text"
                            wire:model.live.debounce.200ms="modalDistrictSearch"
                            placeholder="{{ $modalStateId ? 'Search district...' : 'Select a state first' }}"
                            @disabled(!$modalStateId)
                            class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:opacity-50 focus:border-emerald-600 focus:bg-white focus:outline-none"
                        >
                        <select
                            aria-label="Select district"
                            wire:change="selectModalDistrict($event.target.value)"
                            @disabled(!$modalStateId)
                            class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:opacity-50 focus:border-emerald-600 focus:bg-white focus:outline-none"
                        >
                            <option value="">-- All Districts in State --</option>
                            @foreach($this->filteredDistricts as $dist)
                                <option value="{{ $dist->id }}" @selected($modalDistrictId === $dist->id)>{{ $dist->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                    <button
                        type="button"
                        wire:click="clearLocation"
                        class="min-h-[40px] text-sm font-semibold text-slate-600 hover:text-slate-900 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer"
                    >
                        Clear Location
                    </button>
                    <button
                        type="button"
                        wire:click="applyLocation"
                        class="min-h-[40px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-sm font-bold text-white transition cursor-pointer"
                    >
                        Apply Location
                    </button>
                </div>
            </div>
        </div>
    @endif

    <x-footer />
    <x-bottom-nav />
</div>
