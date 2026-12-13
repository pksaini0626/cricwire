<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-8 space-y-12">
        {{-- 1. Hero Section --}}
        <section class="relative overflow-hidden rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 p-6 sm:p-10">
            <div class="max-w-3xl space-y-5">
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-1 text-xs font-bold text-emerald-400">
                    100% Free Forever &bull; No Fees
                </span>

                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-white leading-tight">
                    Take Your Local Cricket Live — <span class="text-amber-400">100% Free</span>
                </h1>

                <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                    Create teams, run tournaments, invite captains, and do live ball-by-ball scoring from your mobile on the ground. Completely separate from pro API matches.
                </p>

                <div class="flex flex-col sm:flex-row gap-3 pt-2">
                    <a href="{{ route('local-cricket.dashboard') }}"
                       class="inline-flex items-center justify-center rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition">
                        Start Free (Dashboard)
                    </a>
                    <a href="{{ route('local-cricket.tournaments.index') }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-700 bg-slate-900 px-6 py-3.5 text-sm font-bold text-white hover:border-amber-400/50 transition">
                        Browse Tournaments
                    </a>
                </div>
            </div>

            {{-- Live Quick Stats Strip --}}
            <div class="mt-8 grid grid-cols-2 sm:grid-cols-4 gap-3 pt-6 border-t border-slate-800/80">
                <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4">
                    <div class="text-2xl font-extrabold text-white">{{ number_format($teamsCount) }}+</div>
                    <div class="text-xs text-slate-400 mt-0.5">Teams</div>
                </div>
                <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4">
                    <div class="text-2xl font-extrabold text-amber-400">{{ number_format($organisersCount) }}+</div>
                    <div class="text-xs text-slate-400 mt-0.5">Organisers</div>
                </div>
                <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4">
                    <div class="text-2xl font-extrabold text-emerald-400">{{ number_format($playersCount) }}+</div>
                    <div class="text-xs text-slate-400 mt-0.5">Players</div>
                </div>
                <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4">
                    <div class="text-2xl font-extrabold text-white">{{ number_format($citiesCount) }}+</div>
                    <div class="text-xs text-slate-400 mt-0.5">Cities</div>
                </div>
            </div>
        </section>

        {{-- 2. How It Works — 5-Step Architecture Flow --}}
        <section class="space-y-5">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-white">How It Works (5 Simple Steps)</h2>
                <p class="text-sm text-slate-400 mt-1">From setting up your profile to live mobile scoring on the ground.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                @php
                    $steps = [
                        ['num' => '1', 'title' => 'Complete Cricket Profile', 'desc' => 'Set your unique username, State, City, Age, Batting/Bowling style & Role in /more.'],
                        ['num' => '2', 'title' => 'Pick Your Role', 'desc' => 'Tick Team Creator, Tournament Organiser, or Scorer in Dashboard. One account, multiple roles.'],
                        ['num' => '3', 'title' => 'Build Teams & Invite', 'desc' => 'Organiser creates tournament slots & shares invite links. Creators build squads via username search.'],
                        ['num' => '4', 'title' => 'Live Mobile Scoring', 'desc' => 'Assign 1 Primary + 1 Backup scorer. Score with big tap buttons (0,1,2,3,4,6,Wd,NB,W) + Undo.'],
                        ['num' => '5', 'title' => 'Points Table & Awards', 'desc' => 'Automatic live Points Table, NRR, 24-hour Scorecard Correction window, MOTM & MOTS.'],
                    ];
                @endphp

                @foreach($steps as $step)
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-2">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500/20 text-xs font-extrabold text-amber-400 border border-amber-500/30">
                            {{ $step['num'] }}
                        </span>
                        <h3 class="text-sm font-bold text-white">{{ $step['title'] }}</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">{{ $step['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 3. Key Features Grid --}}
        <section class="space-y-5">
            <h2 class="text-xl sm:text-2xl font-extrabold text-white">Key Features</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach([
                    ['Multiple Roles in 1 Account', 'Switch between Team Creator, Tournament Organiser, and Scorer without extra signups.'],
                    ['Slot Invites & Team Approval', 'Organisers generate tournament slot links and approve submitted squads cleanly.'],
                    ['Dual Scorer Safety', 'Assign a Primary and Backup scorer so live scoring never stops on the ground.'],
                    ['5 Match Formats', 'Box Cricket, Limited Overs, Test, Pair Cricket, and The Hundred supported out of the box.'],
                    ['Instant Live Scoring + 24h Edit Log', 'Real-time ball-by-ball updates with a 24-hour post-match scorecard correction window.'],
                    ['Auto Points Table, MOTM & MOTS', 'Net Run Rate, standings, Man of the Match, and Man of the Series calculated automatically.'],
                ] as [$title, $desc])
                    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 space-y-1.5">
                        <h3 class="text-sm font-bold text-emerald-400">{{ $title }}</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 4. Why Use CricWire Local Cricket --}}
        <section class="rounded-3xl border border-slate-800 bg-slate-900 p-6 sm:p-8 space-y-5">
            <h2 class="text-xl sm:text-2xl font-extrabold text-white">Why Use CricWire Local Cricket?</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="rounded-xl bg-slate-950/60 border border-slate-800 p-4">
                    <div class="font-bold text-amber-400">100% Free</div>
                    <p class="text-xs text-slate-400 mt-1">Zero subscription, zero per-match charges, zero hidden fees.</p>
                </div>
                <div class="rounded-xl bg-slate-950/60 border border-slate-800 p-4">
                    <div class="font-bold text-amber-400">Mobile-First Ground UX</div>
                    <p class="text-xs text-slate-400 mt-1">Big tap buttons built for fast scoring on the boundary line.</p>
                </div>
                <div class="rounded-xl bg-slate-950/60 border border-slate-800 p-4">
                    <div class="font-bold text-amber-400">Pro &amp; Local Separated</div>
                    <p class="text-xs text-slate-400 mt-1">Your local matches never get mixed up with international API feeds.</p>
                </div>
                <div class="rounded-xl bg-slate-950/60 border border-slate-800 p-4">
                    <div class="font-bold text-amber-400">Spoof-Proof &amp; Safe</div>
                    <p class="text-xs text-slate-400 mt-1">Unique username linking plus built-in Fraud Organiser Reporting &amp; Admin Moderation.</p>
                </div>
            </div>
        </section>

        {{-- 5. Bottom Zero-Fees Disclaimer + Final CTA --}}
        <section class="space-y-5">
            <x-local-cricket-disclaimer />

            <div class="text-center pt-2">
                <a href="{{ route('local-cricket.dashboard') }}"
                   class="inline-flex items-center justify-center rounded-xl bg-emerald-500 px-7 py-3.5 text-sm font-extrabold text-slate-950 hover:bg-emerald-400 transition">
                    Launch Your Tournament Now
                </a>
            </div>
        </section>
    </main>
</div>
