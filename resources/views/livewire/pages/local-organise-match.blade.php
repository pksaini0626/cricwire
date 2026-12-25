<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-8 space-y-14">
        <div>
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-amber-400 transition">
                â† Back to Local Cricket
            </a>
        </div>
        {{-- 1. Gully Cricket Banner Section --}}
        <section class="relative overflow-hidden rounded-3xl border border-slate-800 shadow-2xl min-h-[380px] flex items-center">
            {{-- Background Gully Cricket Image --}}
            <img src="{{ asset('images/local-cricket/gully-cricket-banner.jpg') }}"
                 alt="Gully Cricket"
                 class="absolute inset-0 h-full w-full object-cover object-center" />
            {{-- Gradient Overlay for readability & blending --}}
            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/95 via-slate-950/80 to-slate-950/45"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-transparent to-slate-950/30"></div>

            <div class="relative z-10 max-w-3xl p-6 sm:p-12 space-y-5">
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-500/40 bg-emerald-500/15 px-3.5 py-1 text-xs font-bold text-emerald-300 backdrop-blur-sm">
                    <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    100% Free of Cost &bull; Anyone Can Organise
                </span>

                <h1 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white leading-tight drop-shadow-md">
                    Your local matches also deserves live scorecard,
                    <span class="text-amber-400">because every cricket player is special for us</span>
                </h1>

                <p class="text-sm sm:text-base text-slate-200 leading-relaxed max-w-2xl">
                    Whether it's a 5v5 gully clash, a weekend 10-over box cricket knockout, or a 3-match city series â€” bring international-grade live scoring, points tables, NRR, and awards to your ground for free.
                </p>

                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ route('local-cricket.matches.create') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition shadow-lg shadow-amber-500/25">
                        Organise a Single Match
                    </a>
                    <a href="{{ route('local-cricket.tournaments.create') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-amber-400/50 bg-slate-900/80 backdrop-blur-sm px-6 py-3.5 text-sm font-bold text-amber-300 hover:bg-slate-800 transition">
                        Organise a Series / Tournament
                    </a>
                    <a href="{{ route('local-cricket.teams.create') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-700 bg-slate-900/80 backdrop-blur-sm px-5 py-3.5 text-sm font-bold text-white hover:border-slate-500 transition">
                        Create Your Team
                    </a>
                </div>
            </div>
        </section>

        {{-- 2. Step-by-Step Guide: How to Play Local Cricket --}}
        <section class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-400">Step-by-Step Guide</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">How You Can Play &amp; Organise Local Cricket</h2>
                </div>
                <p class="text-sm text-slate-400 max-w-md">
                    From building your squad to sharing live ball-by-ball scorecards with everyone â€” 7 simple steps.
                </p>
            </div>

            @php
                $steps = [
                    [
                        'num' => '01',
                        'title' => 'Create your own team',
                        'desc' => 'Build your squad with Batsmen, Wicketkeepers (wk), All-rounders, Bowlers, Coach, Captain (C) and Vice-Captain (vc).',
                        'link' => route('local-cricket.teams.create'),
                        'cta' => 'Create Team',
                    ],
                    [
                        'num' => '02',
                        'title' => 'Organise a match',
                        'desc' => 'Start a single decider match or a multi-match series / tournament â€” 100% free of cost for every player.',
                        'link' => route('local-cricket.tournaments.create'),
                        'cta' => 'Organise Now',
                    ],
                    [
                        'num' => '03',
                        'title' => 'Create matches',
                        'desc' => 'Choose overs per side, ground type (turf, cement, matting, astroturf), players (5v5, 11v11, etc.), stadium/ground location, and match timing.',
                        'link' => route('local-cricket.matches.create'),
                        'cta' => 'Create Match',
                    ],
                    [
                        'num' => '04',
                        'title' => 'Challenge / invite',
                        'desc' => 'Invite opponent teams and captains via shareable links, or list your match/series so local teams can join.',
                        'link' => route('local-cricket.teams.index'),
                        'cta' => 'Browse Teams',
                    ],
                    [
                        'num' => '05',
                        'title' => 'Choose a scorer',
                        'desc' => 'Assign dedicated scorers â€” you can add 2 scorers for both innings so scoring never stops.',
                        'link' => null,
                        'cta' => null,
                    ],
                    [
                        'num' => '06',
                        'title' => 'Update scores at real time',
                        'desc' => 'Ball-by-ball mobile scoring on the ground: runs, wickets, extras, overs, plus Man of the Match & tournament prizes.',
                        'link' => null,
                        'cta' => null,
                    ],
                    [
                        'num' => '07',
                        'title' => 'Anyone can see scorecard & details',
                        'desc' => 'Live public scorecard, points table with automatic NRR, full squads, rules, venue, and organiser details.',
                        'link' => route('local-cricket.tournaments.index'),
                        'cta' => 'View Tournaments',
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($steps as $step)
                    <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 flex flex-col justify-between space-y-4 hover:border-amber-500/40 transition">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500/15 border border-amber-500/30 text-xs font-black text-amber-400">
                                    {{ $step['num'] }}
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-white">{{ $step['title'] }}</h3>
                            <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">{{ $step['desc'] }}</p>
                        </div>

                        @if($step['link'])
                            <div>
                                <a href="{{ $step['link'] }}"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-400 hover:text-amber-300 transition">
                                    {{ $step['cta'] }} &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </main>
</div>
