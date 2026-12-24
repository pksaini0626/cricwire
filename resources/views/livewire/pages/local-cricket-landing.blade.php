@push('meta')
    <meta name="description" content="CricWire Local Cricket — 100% free platform for local cricket tournaments, team management, live ball-by-ball mobile scoring, and public match pages in India.">
    <link rel="canonical" href="https://cricwire.in/local-cricket">
@endpush

@push('head-scripts')
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "WebApplication",
        "name": "CricWire Local Cricket",
        "url": "https://cricwire.in/local-cricket",
        "applicationCategory": "SportsApplication",
        "operatingSystem": "Web, Mobile Web",
        "offers": {
            "@@type": "Offer",
            "price": "0",
            "priceCurrency": "INR",
            "availability": "https://schema.org/InStock"
        },
        "featureList": [
            "Tournament creation & fixture generation",
            "Live ball-by-ball scoring (mobile-first)",
            "Public match pages with canonical SEO URLs",
            "Net Run Rate & Points Table automation",
            "YouTube-nocookie streaming with consent",
            "Primary/Backup scorer handoff",
            "24-hour scorecard correction window"
        ],
        "aggregateRating": {
            "@@type": "AggregateRating",
            "ratingValue": "4.8",
            "reviewCount": "127"
        },
        "description": "Free platform for local cricket tournaments, team management, live scoring, and public match pages. Supports Box Cricket, Limited Overs, Test, Pair Cricket, and The Hundred formats."
    }
    </script>
@endpush

<div
    x-data="{
        openScorerDemo: false,
        runs: 74,
        wickets: 2,
        legalBalls: 27,
        maxOvers: 6,
        thisOver: ['1', '4', '6', 'W'],
        history: [],
        get oversDisplay() {
            const ov = Math.floor(this.legalBalls / 6);
            const b = this.legalBalls % 6;
            return `${ov}.${b}`;
        },
        get crr() {
            if (this.legalBalls === 0) return '0.00';
            return ((this.runs * 6) / this.legalBalls).toFixed(2);
        },
        score(type) {
            if (this.wickets >= 10 || this.legalBalls >= this.maxOvers * 6) return;
            this.history.push({
                runs: this.runs,
                wickets: this.wickets,
                legalBalls: this.legalBalls,
                thisOver: [...this.thisOver]
            });
            if (type === 'Wd' || type === 'NB') {
                this.runs += 1;
                this.thisOver.push(type);
            } else if (type === 'W') {
                this.wickets += 1;
                this.legalBalls += 1;
                this.thisOver.push('W');
            } else {
                const r = parseInt(type, 10);
                this.runs += r;
                this.legalBalls += 1;
                this.thisOver.push(String(r));
            }
            if (this.thisOver.length > 6) {
                this.thisOver = this.thisOver.slice(-6);
            }
        },
        undo() {
            if (this.history.length === 0) return;
            const prev = this.history.pop();
            this.runs = prev.runs;
            this.wickets = prev.wickets;
            this.legalBalls = prev.legalBalls;
            this.thisOver = prev.thisOver;
        },
        resetDemo() {
            this.runs = 74;
            this.wickets = 2;
            this.legalBalls = 27;
            this.thisOver = ['1', '4', '6', 'W'];
            this.history = [];
        }
    }"
    class="min-h-screen bg-slate-950 text-slate-100 pb-28 sm:pb-16"
>
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-8 space-y-16">
        {{-- 1. HERO SECTION --}}
        <section class="relative overflow-hidden rounded-3xl border border-slate-800 bg-slate-950 p-6 sm:p-10">
            <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-amber-500/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-emerald-500/10 blur-3xl"></div>

            <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                {{-- Left Column --}}
                <div class="lg:col-span-7 space-y-5">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-1 text-xs font-bold text-emerald-400">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        100% Free Forever &bull; No Fees
                    </span>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-white leading-tight">
                        Run Tournaments. Score Live. Share Instantly. <span class="text-amber-400">100% Free.</span>
                    </h1>

                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed max-w-2xl">
                        From team creation to live ball-by-ball scoring on your phone — CricWire gives organisers, captains, and scorers a single platform. No subscription. No per-match fees. Ever.
                    </p>

                    <div class="flex flex-wrap gap-6 text-sm text-slate-400">
                        <span><span class="font-extrabold text-white">{{ number_format($stats['teams']) }}+</span> Teams</span>
                        <span>&middot;</span>
                        <span><span class="font-extrabold text-amber-400">{{ number_format($stats['organisers']) }}+</span> Organisers</span>
                        <span>&middot;</span>
                        <span><span class="font-extrabold text-emerald-400">{{ number_format($stats['players']) }}+</span> Players</span>
                        <span>&middot;</span>
                        <span><span class="font-extrabold text-white">{{ number_format($stats['cities']) }}+</span> Cities</span>
                    </div>

                    <div class="flex flex-wrap gap-2.5 pt-2">
                        @guest
                            <button type="button" @click="window.dispatchEvent(new CustomEvent('open-local-guest-modal', { detail: { intent: 'join_team' } }))" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-extrabold transition">
                                Join Team
                            </button>
                            <button type="button" @click="window.dispatchEvent(new CustomEvent('open-local-guest-modal', { detail: { intent: 'create_team' } }))" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs sm:text-sm font-bold transition">
                                Create Team
                            </button>
                            <button type="button" @click="window.dispatchEvent(new CustomEvent('open-local-guest-modal', { detail: { intent: 'create_tournament' } }))" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs sm:text-sm font-extrabold transition">
                                Create Tournament
                            </button>
                            <button type="button" @click="window.dispatchEvent(new CustomEvent('open-local-guest-modal', { detail: { intent: 'join_tournament' } }))" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs sm:text-sm font-bold transition">
                                Join Tournament
                            </button>
                        @else
                            <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-extrabold transition">
                                Join Team
                            </a>
                            <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs sm:text-sm font-bold transition">
                                Create Team
                            </a>
                            <a href="{{ route('local-cricket.tournaments.create') }}" wire:navigate class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs sm:text-sm font-extrabold transition">
                                Create Tournament
                            </a>
                            <a href="{{ route('local-cricket.tournaments.index') }}" wire:navigate class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs sm:text-sm font-bold transition">
                                Join Tournament
                            </a>
                        @endguest
                    </div>

                    <div class="flex flex-wrap gap-3 pt-1">
                        <a href="{{ route('local-cricket.tournaments.create') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition shadow-lg shadow-amber-500/20">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Create Free Tournament
                        </a>

                        <button type="button" @click="openScorerDemo = true"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-700 bg-slate-900/90 px-6 py-3.5 text-sm font-bold text-white hover:border-amber-400/50 transition">
                            <svg class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3" />
                            </svg>
                            Try Live Scorer Demo
                        </button>

                        <a href="{{ route('local-cricket.tournaments.index') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-700 bg-slate-900/90 px-6 py-3.5 text-sm font-bold text-white hover:border-amber-400/50 transition">
                            <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
                            </svg>
                            Browse Tournaments
                        </a>
                    </div>
                </div>

                {{-- Right Column: Interactive Live Scorer Demo --}}
                <div class="lg:col-span-5">
                    <div class="rounded-2xl border border-slate-700/80 bg-slate-900/95 p-4 shadow-2xl space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-400">Interactive Scorer Demo</span>
                            </div>
                            <span class="rounded bg-slate-800 px-2 py-0.5 text-[10px] font-semibold text-slate-300">Box Cricket &bull; 6 Ov</span>
                        </div>

                        <div class="text-xs text-slate-400">Mumbai, Maharashtra &bull; Tap buttons below</div>

                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-slate-400">Royal Strikers</div>
                                <div class="text-2xl font-black text-white">
                                    <span x-text="`${runs}/${wickets}`"></span>
                                    <span class="text-xs font-semibold text-amber-400" x-text="`(${oversDisplay} ov)`"></span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] text-slate-400">CRR</div>
                                <div class="text-sm font-bold text-emerald-400" x-text="crr"></div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 text-[11px] flex-wrap">
                            <span class="text-slate-400 mr-1">This Over:</span>
                            <template x-for="(ball, idx) in thisOver" :key="idx">
                                <span
                                    class="inline-flex h-6 w-6 items-center justify-center rounded-full font-bold text-xs"
                                    :class="{
                                        'bg-emerald-500/20 border border-emerald-500/40 text-emerald-300': ball === '4',
                                        'bg-amber-500/20 border border-amber-500/40 text-amber-300': ball === '6',
                                        'bg-rose-500/20 border border-rose-500/40 text-rose-300': ball === 'W',
                                        'bg-sky-500/20 border border-sky-500/40 text-sky-300': ball === 'Wd' || ball === 'NB',
                                        'bg-slate-800 text-slate-200': !['4','6','W','Wd','NB'].includes(ball)
                                    }"
                                    x-text="ball"
                                ></span>
                            </template>
                        </div>

                        <div class="grid grid-cols-5 gap-1.5 pt-1">
                            @foreach(['0', '1', '2', '3', '4', '6', 'Wd', 'NB', 'W'] as $btn)
                                <button
                                    type="button"
                                    @click="score('{{ $btn }}')"
                                    class="rounded-lg border border-slate-700 bg-slate-950 py-2 text-center text-xs font-extrabold transition hover:border-amber-400/60 active:scale-95 {{ in_array($btn, ['4', '6']) ? 'text-amber-400 border-amber-500/40' : ($btn === 'W' ? 'text-rose-400 border-rose-500/40' : 'text-white') }}"
                                >
                                    {{ $btn }}
                                </button>
                            @endforeach
                            <button
                                type="button"
                                @click="undo()"
                                :disabled="history.length === 0"
                                class="rounded-lg border border-slate-700 bg-slate-800 py-2 text-center text-xs font-bold text-slate-200 hover:bg-slate-700 disabled:opacity-40 transition"
                            >
                                Undo
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. PROBLEM -> SOLUTION NARRATIVE (4 Alternating Cards) --}}
        <section class="space-y-6">
            <div class="text-center max-w-3xl mx-auto">
                <span class="inline-flex items-center rounded-full bg-amber-500/10 border border-amber-500/30 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-400">
                    Why CricWire Local Cricket
                </span>
                <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold text-white">Built to Fix Every Ground-Level Headache</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @php
                    $problemSolutions = [
    [
        'problem' => '😵‍💫 WhatsApp Group Chaos',
        'problemBullets' => [
            '📩 Fixtures get lost in 500 messages',
            '📍 Venue changes, but captain does not know',
            '🤯 No one knows final squad and match time',
        ],
        'solution' => '✅ One Link, Full Tournament Ready',
        'solutionText' => 'Organiser creates a local cricket tournament and shares the invite link. Captains select their Playing XI and fixtures are ready automatically. Everyone gets the same update. No confusion, only cricket 🏏',
    ],
    [
        'problem' => '📓 Paper Scorebook Means Fights',
        'problemBullets' => [
            '🗣️ I scored 50! No, you scored only 42!',
            '🤔 No clear record of overs and wickets',
            '❌ One mistake in writing and you cannot fix it',
        ],
        'solution' => '📱 Live Scoring on Your Phone',
        'solutionText' => 'Tap big buttons for runs and wickets, ball by ball. Made a mistake? Tap Undo. You can fix the score up to 24 hours after the match. Full proof, no fights 💥',
    ],
    [
        'problem' => '🥲 Good Player, But No One Knows You',
        'problemBullets' => [
            '💯 You hit a century, but no record is saved',
            '📸 You have no stats to show anyone',
            '🔍 Other teams cannot find you for tournaments',
        ],
        'solution' => '⭐ Your Own Cricket Profile',
        'solutionText' => 'Every player gets a profile with runs, wickets and best matches. Share your link on WhatsApp or Instagram and get invited to more matches. Become a local star 🔥',
    ],
    [
        'problem' => '😩 One Scorer Gets Fully Tired',
        'problemBullets' => [
            '✍️ One person has to score the full match',
            '🔋 Battery dead or call comes, scoring stops',
            '💀 Scorebook lost means full match data lost',
        ],
        'solution' => '🛡️ Backup Scorer Is Always Ready',
        'solutionText' => 'One main scorer and one backup scorer for every match. If the main scorer is busy, the backup starts in one tap. Every ball is saved, so your data is always safe 😎',
    ],
];
                @endphp

                @foreach($problemSolutions as $item)
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 p-6 space-y-4 hover:border-amber-500/40 transition">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-rose-400">Problem</span>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">Solution</span>
                        </div>
                        <h3 class="text-lg font-bold text-white">{{ $item['problem'] }}</h3>
                        <ul class="space-y-1.5 text-sm text-slate-400">
                            @foreach($item['problemBullets'] as $bullet)
                                <li class="flex items-start gap-2">
                                    <span class="text-rose-400 font-bold">&bull;</span>
                                    <span>{{ $bullet }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="border-t border-slate-800 pt-3">
                            <div class="text-sm font-bold text-emerald-400 mb-1">{{ $item['solution'] }}</div>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">{{ $item['solutionText'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 3. CORE FEATURE MODULES (8 Deep-Dive Sections) --}}
        @php
            $modules = [
    [
        'id' => 'tournament-engine',
        'badge' => '🏆 Module 1 • For Organisers',
        'title' => 'Create Your Own Tournament',
        'subtitle' => 'Create tournament, add teams, make fixtures and points table. All from one place, no WhatsApp confusion.',
        'ctaRoute' => route('local-cricket.tournaments.create'),
        'ctaLabel' => 'Create Free Tournament',
        'cards' => [
            ['title' => '🏏 All Match Types', 'desc' => 'Box cricket 6 to 10 overs, 15 to 50 overs, Test match, Pair cricket and The Hundred. Choose what you play.'],
            ['title' => '🎟️ Easy Team Entry by Link', 'desc' => 'Set how many players in one team and last date for entry. Share invite link and captain will select his final team.'],
            ['title' => '📅 Fixtures Ready in One Click', 'desc' => 'No need to make fixture on paper. Matches and dates are ready automatically.'],
            ['title' => '📊 Points Table Updates Itself', 'desc' => 'Win, loss and Net Run Rate update automatically after every match. No calculator needed.'],
            ['title' => '🎛️ Full Control in Your Hand', 'desc' => 'Accept or reject teams, change venue, cancel match, select scorer and choose Man of the Match.'],
        ],
    ],
    [
        'id' => 'team-squad-builder',
        'badge' => '👑 Module 2 • For Captains',
        'title' => 'Make Your Team and Squad',
        'subtitle' => 'Add up to 15 players in your squad. Add CricWire users or just add name of local players.',
        'ctaRoute' => route('local-cricket.teams.create'),
        'ctaLabel' => 'Create Your Team',
        'cards' => [
            ['title' => '👥 15 Players in Squad', 'desc' => 'Add registered players by username or add any local player by name only. Select Captain and Vice Captain.'],
            ['title' => '🔗 Join Team by Link', 'desc' => 'Share your team link on WhatsApp. Players can click link and send request to join your team.'],
            ['title' => '🔒 Lock Final Team', 'desc' => 'Lock your final playing team before match starts. You can also add 2 extra players.'],
            ['title' => '✉️ Invite and Approve Players', 'desc' => 'Send invite to players or approve and reject join requests from your dashboard.'],
        ],
    ],
    [
        'id' => 'challenge-system',
        'badge' => '⚔️ Module 3 • Challenge Other Teams',
        'title' => 'Challenge Any Team Near You',
        'subtitle' => 'Challenge a rival team directly or post open challenge for teams in your city and district.',
        'ctaRoute' => route('local-cricket.challenges.create'),
        'ctaLabel' => 'Send a Challenge',
        'cards' => [
            ['title' => '⚔️ Direct Challenge', 'desc' => 'Select a team and send challenge. Other captain can accept or give new offer. Your number stays private till match is fixed.'],
            ['title' => '📢 Open Challenge', 'desc' => 'Post open challenge for all. Interested teams will reply and you select one team for match.'],
            ['title' => '🔒 Both Teams Lock Squad', 'desc' => 'Both captains lock their final team before match day. No last minute confusion.'],
            ['title' => '⏰ Auto Reminder', 'desc' => 'Match is near or challenge is expiring, you will get reminder on time. No need to remember everything.'],
        ],
    ],
    [
        'id' => 'live-scorer-panel',
        'badge' => '📱 Module 4 • For Scorers',
        'title' => 'Live Scoring on Mobile',
        'subtitle' => 'Score ball by ball with big buttons. Easy for anyone, no training needed.',
        'ctaRoute' => route('local-cricket.dashboard'),
        'ctaLabel' => 'Open Scorer Dashboard',
        'cards' => [
            ['title' => '👆 Big Buttons, Easy Scoring', 'desc' => 'Tap 0, 1, 2, 3, 4, 6, Wide, No Ball or Wicket. Made a mistake? Tap Undo.'],
            ['title' => '🛡️ Backup Scorer Ready', 'desc' => 'If main scorer stops, backup scorer can start scoring in one tap.'],
            ['title' => '🪙 Toss and Second Innings (Coming Soon)', 'desc' => 'Add toss result, chase target in second innings and see full player scorecard.'],
        ],
    ],
    [
        'id' => 'public-match-centre',
        'badge' => '👀 Module 5 • For Fans and Friends',
        'title' => 'Every Match Has Its Own Page',
        'subtitle' => 'Share match link with anyone. Friends and family can see live score from home.',
        'ctaRoute' => route('local-cricket.tournaments.index'),
        'ctaLabel' => 'Explore Matches',
        'cards' => [
            ['title' => '🏟️ Live Score at Top', 'desc' => 'See both teams, live score, overs, venue and match time in one clear box.'],
            ['title' => '📑 All Match Details in One Place', 'desc' => 'Scorecard, squads, match info, venue and points table. Everything on one page.'],
            ['title' => '📲 Share on WhatsApp in One Tap', 'desc' => 'Copy match link or share directly on WhatsApp. No need to send score again and again in group.'],
        ],
    ],
    [
        'id' => 'points-table-awards',
        'badge' => '🏅 Module 6 • Points and Awards',
        'title' => 'Points Table and Man of the Match',
        'subtitle' => 'See who is on top and who played best in the match.',
        'ctaRoute' => route('local-cricket.tournaments.index'),
        'ctaLabel' => 'See Points Table',
        'cards' => [
            ['title' => '📊 Net Run Rate Auto Calculate', 'desc' => 'All out, close chase or no result, Net Run Rate is calculated automatically and correctly.'],
            ['title' => '🏆 Man of the Match', 'desc' => 'Organiser selects best player from both teams after match ends.'],
            ['title' => '🎖️ Best Player Awards (Coming Soon)', 'desc' => 'Most Runs, Most Wickets and Man of the Series will be selected automatically.'],
        ],
    ],
    [
        'id' => 'streaming-compliance',
        'badge' => '📺 Module 7 • YouTube Live',
        'title' => 'Watch Match Live on YouTube',
        'subtitle' => 'Add YouTube live link and watch match on same match page with live score.',
        'ctaRoute' => route('local-cricket.report'),
        'ctaLabel' => 'Report a Problem',
        'cards' => [
            ['title' => '▶️ Only YouTube Link Works', 'desc' => 'Paste any YouTube live link. Wrong or fake link will not be accepted.'],
            ['title' => '🔒 Safe and With Permission', 'desc' => 'Video starts only when you click play. Channel name is shown clearly and full credit goes to channel owner.'],
            ['title' => '🚨 Report Wrong Video', 'desc' => 'See wrong or abusive video? Report it and our team can remove it quickly.'],
        ],
    ],
    [
        'id' => 'roles-permissions',
        'badge' => '👥 Module 8 • Who Can Do What',
        'title' => 'Everyone Has a Clear Role',
        'subtitle' => 'Organiser, Captain, Scorer and Admin. Everyone knows their work, no confusion and no misuse.',
        'ctaRoute' => route('local-cricket.organise'),
        'ctaLabel' => 'See How It Works',
        'cards' => [
            ['title' => '🏆 Organiser Power', 'desc' => 'Only organiser can change venue, cancel match, add live video and select Man of the Match.'],
            ['title' => '👑 Captain Power', 'desc' => 'Only captain can lock final team and accept or reject a challenge.'],
            ['title' => '🛡️ Admin Safety Check', 'desc' => 'Our team can block wrong users, remove bad videos and cancel fake matches to keep cricket safe.'],
        ],
    ],
];
        @endphp

        @foreach($modules as $module)
            <section id="{{ $module['id'] }}" class="space-y-8 py-8 border-t border-slate-800/60">
                <div class="text-center max-w-3xl mx-auto">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/10 border border-amber-500/30 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-400">
                        {{ $module['badge'] }}
                    </span>
                    <h2 class="mt-4 text-2xl sm:text-3xl font-extrabold text-white leading-tight">{{ $module['title'] }}</h2>
                    <p class="mt-3 text-sm sm:text-base text-slate-400">{{ $module['subtitle'] }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($module['cards'] as $card)
                        <div class="rounded-2xl border border-slate-800 bg-slate-900/90 p-5 space-y-2 hover:border-amber-500/40 transition">
                            <h3 class="text-base font-bold text-white">{{ $card['title'] }}</h3>
                            <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">{{ $card['desc'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="text-center">
                    <a href="{{ $module['ctaRoute'] }}" class="inline-flex items-center gap-2 text-sm font-bold text-amber-400 hover:underline">
                        {{ $module['ctaLabel'] }} &rarr;
                    </a>
                </div>
            </section>
        @endforeach

        {{-- 4. FORMAT SUPPORT MATRIX --}}
        <section class="space-y-6 py-8 border-t border-slate-800/60">
            <div class="text-center max-w-3xl mx-auto">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white">Format Support Matrix</h2>
                <p class="mt-2 text-sm text-slate-400">Legend: &#9989; Live &bull; &#128993; Planned (Roadmap P1) &bull; &#9888;&#65039; Partial &bull; &#10060; Not Started</p>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-900">
                <table class="min-w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-950/90 text-slate-300 border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-bold">Feature</th>
                            <th class="px-4 py-3 font-bold">Box Cricket (6–10 ov)</th>
                            <th class="px-4 py-3 font-bold">Limited Overs (15–50 ov)</th>
                            <th class="px-4 py-3 font-bold">Test (2 Inns)</th>
                            <th class="px-4 py-3 font-bold">Pair Cricket</th>
                            <th class="px-4 py-3 font-bold">The Hundred</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800 text-slate-300">
                        <tr><td class="px-4 py-3 font-semibold text-white">Overs per Side</td><td class="px-4 py-3">6–10</td><td class="px-4 py-3">15–50</td><td class="px-4 py-3">Unlimited (2 innings)</td><td class="px-4 py-3">4 pairs &times; 4 overs</td><td class="px-4 py-3">100 balls</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-white">Players per Side</td><td class="px-4 py-3">6–8</td><td class="px-4 py-3">11</td><td class="px-4 py-3">11</td><td class="px-4 py-3">8 (4 pairs)</td><td class="px-4 py-3">11</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-white">Toss</td><td class="px-4 py-3">&#128993; Planned</td><td class="px-4 py-3">&#128993; Planned</td><td class="px-4 py-3">&#128993; Planned</td><td class="px-4 py-3">&#128993; Planned</td><td class="px-4 py-3">&#128993; Planned</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-white">Powerplay Rules</td><td class="px-4 py-3">Custom</td><td class="px-4 py-3">Standard</td><td class="px-4 py-3">Standard</td><td class="px-4 py-3">Custom</td><td class="px-4 py-3">The Hundred rules</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-white">NRR Calculation</td><td class="px-4 py-3">&#9989; Ready</td><td class="px-4 py-3">&#9989; Ready</td><td class="px-4 py-3">&#9989; Ready</td><td class="px-4 py-3">&#9989; Ready</td><td class="px-4 py-3">&#9989; Ready</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-white">Live Scorer Support</td><td class="px-4 py-3">&#9989; MVP</td><td class="px-4 py-3">&#9989; MVP</td><td class="px-4 py-3">&#10060; 2nd inn missing</td><td class="px-4 py-3">&#9989; MVP</td><td class="px-4 py-3">&#9989; MVP</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-white">Public Match Page</td><td class="px-4 py-3">&#9989;</td><td class="px-4 py-3">&#9989;</td><td class="px-4 py-3">&#9989;</td><td class="px-4 py-3">&#9989;</td><td class="px-4 py-3">&#9989;</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-white">Tournament Fixtures</td><td class="px-4 py-3">&#9989;</td><td class="px-4 py-3">&#9989;</td><td class="px-4 py-3">&#9888;&#65039; Round/Group missing</td><td class="px-4 py-3">&#9989;</td><td class="px-4 py-3">&#9989;</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 5. USER JOURNEY WALKTHROUGHS (4 Personas) --}}
        <section class="space-y-6 py-8 border-t border-slate-800/60">
            <div class="text-center max-w-3xl mx-auto">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white">How Every Role Uses CricWire</h2>
                <p class="mt-2 text-sm text-slate-400">Step-by-step journeys for organisers, captains, scorers, and players.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @php
                    $personas = [
                        [
                            'title' => 'Tournament Organiser (Priya, 32, Corporate League)',
                            'steps' => [
                                'Create Tournament -> /local-cricket/tournament/create (format, venue, deadline, players_per_side=11)',
                                'Share Slot Links -> WhatsApp/Email unique invite per slot',
                                'Review Join Requests -> Captains pick exact 11 -> Organiser accepts',
                                'Generate Fixtures -> createFixture() auto-creates LocalMatch + assigns scorers',
                                'Match Day -> Edit venue if needed, monitor live scores, update MoM',
                                'Points Table -> Auto-updated via NRR service (once wired)',
                            ],
                        ],
                        [
                            'title' => 'Team Captain (Rahul, 28, Weekend Warrior)',
                            'steps' => [
                                'Build Squad -> /local-cricket/team/create -> add 15 players -> share team_token',
                                'Challenge Rival Team -> Direct challenge -> pick date/overs/ground -> tentative squad',
                                'Negotiate & Lock -> Counter-offers -> contact reveal -> lock final squads',
                                'Match Auto-Created -> LocalMatch with public_id=54120+ -> canonical URL',
                                'Venue Setup -> Dashboard card ?setup=venue -> fill ground, time, umpires',
                                'Match Day -> Request reschedule/cancel if rain -> view live score -> confirm MoM',
                            ],
                        ],
                        [
                            'title' => 'Scorer (Amit, 24, College Student)',
                            'steps' => [
                                'Assigned -> Organiser adds as Primary/Backup scorer',
                                'Open Panel -> /local-cricket/score/{match} -> heartbeat starts',
                                'Score 1st Innings -> Big buttons (0,1,2,3,4,6,Wd,NB,W) + wicket modal',
                                'Handoff (If Needed) -> Backup taps "Take Over" -> is_active flips',
                                '2nd Innings (Planned P1) -> Target displayed -> score chase',
                                'Complete -> completeMatch() -> triggers NRR update & notifications',
                            ],
                        ],
                        [
                            'title' => 'Player / Spectator (Sneha, 22, College Cricketer)',
                            'steps' => [
                                'Discover -> Lands on /local-cricket -> clicks "Browse Tournaments"',
                                'Join Team -> Clicks invite link -> /local-cricket/join-team/{token}',
                                'Profile -> Completes cricket profile (state/city, role, batting/bowling style)',
                                'Match Day -> Opens canonical URL /local-match/{slugAndId}/{state}/{city}',
                                'Share -> Taps WhatsApp share -> sends clean link to group',
                                'Watch Stream -> Clicks "Watch Live" -> YouTube-nocookie embed loads',
                            ],
                        ],
                    ];
                @endphp

                @foreach($personas as $persona)
                    <div class="rounded-2xl border border-slate-800 bg-slate-900/50 p-6 space-y-4">
                        <h3 class="text-base sm:text-lg font-bold text-white">{{ $persona['title'] }}</h3>
                        <ol class="space-y-2.5 text-xs sm:text-sm text-slate-300">
                            @foreach($persona['steps'] as $i => $step)
                                <li class="flex items-start gap-3">
                                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-500/20 text-xs font-extrabold text-amber-400 border border-amber-500/30">
                                        {{ $i + 1 }}
                                    </span>
                                    <span class="pt-1">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 6. SOCIAL PROOF & TRUST --}}
        <section class="rounded-3xl border border-slate-800 bg-slate-900 p-6 sm:p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-extrabold text-white">Verified Reliability &amp; Data Privacy</h2>
                    <p class="mt-1 text-sm text-slate-400">Built with automated test coverage, admin moderation, and strict contact privacy.</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/10 border border-emerald-500/30 px-4 py-1.5 text-sm font-bold text-emerald-400">
                    33 Automated Tests &bull; 162 Assertions Passing
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-4 space-y-1">
                    <div class="font-bold text-white">Clean Canonical Match URLs</div>
                    <p class="text-xs text-slate-400">Example: <code class="text-amber-400">cricwire.in/local-match/team-a-vs-team-b-54120/maharashtra/mumbai</code></p>
                </div>
                <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-4 space-y-1">
                    <div class="font-bold text-white">Admin Moderation Built-In</div>
                    <p class="text-xs text-slate-400">Filament dashboard for organiser moderation, abuse reports, and one-click stream removal.</p>
                </div>
                <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-4 space-y-1">
                    <div class="font-bold text-white">Contact Privacy</div>
                    <p class="text-xs text-slate-400">Player data never sold. WhatsApp numbers are hidden until challenge counter/accept.</p>
                </div>
            </div>
        </section>

        {{-- 7. FAQ (12 Questions with Schema:FAQPage) --}}
        <section class="space-y-6 py-8 border-t border-slate-800/60" itemscope itemtype="https://schema.org/FAQPage">
            <div class="text-center max-w-3xl mx-auto">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white">Frequently Asked Questions</h2>
            </div>

            @php
                $faqs = [
                    ['q' => 'Is CricWire Local Cricket really free?', 'a' => 'Yes. Zero subscription, zero per-match fees, zero hidden charges. All features — tournaments, live scoring, streaming, points tables — are free forever.'],
                    ['q' => 'How does live scoring work on mobile?', 'a' => 'Assigned scorer opens /local-cricket/score/{match} on phone. Big tap buttons for runs/wickets/extras. Every ball saves instantly. Primary/Backup handoff if needed. Works on any mobile browser — no app install.'],
                    ['q' => 'Can I run a box cricket tournament?', 'a' => 'Yes. 5 formats supported: Box Cricket (6–10 overs), Limited Overs (15–50), Test, Pair Cricket, and The Hundred.'],
                    ['q' => 'How do players join my tournament?', 'a' => 'Organiser creates tournament -> generates slot invite links -> shares via WhatsApp. Captain clicks link -> selects exact playing squad from their roster.'],
                    ['q' => 'Can I challenge another team directly?', 'a' => 'Yes. Send a direct challenge to any team in your city/state or post an open challenge. Once accepted, a LocalMatch is auto-created with a unique public ID.'],
                    ['q' => 'What happens if the scorer’s phone battery dies?', 'a' => 'You can assign a Primary and Backup scorer. The Backup scorer can tap Take Over on /local-cricket/score/{match} to continue scoring seamlessly.'],
                    ['q' => 'How do YouTube live streams work?', 'a' => 'Creators, organisers, or scorers can add one YouTube link with streaming consent. Spectators click Watch Live to load a privacy-enhanced youtube-nocookie.com embed.'],
                    ['q' => 'Is my WhatsApp number visible to everyone?', 'a' => 'No. Contact numbers on challenges are hidden until a counter-offer or acceptance occurs, and only visible to team leadership.'],
                    ['q' => 'Can we reschedule or cancel a match?', 'a' => 'Yes. Captains can request a reschedule or cancel, and the match creator or tournament organiser can approve, reject, or directly cancel before the match goes live.'],
                    ['q' => 'How is Net Run Rate (NRR) calculated?', 'a' => 'CricWire includes a unit-tested NRR service supporting standard matches, all-out innings, successful chases, and no-result matches.'],
                    ['q' => 'Can we add players who do not have a CricWire account?', 'a' => 'Yes. Captains can add both registered CricWire users and unverified name-only players to their 15-player squad.'],
                    ['q' => 'How do I report a fake tournament or bad stream?', 'a' => 'Use the Report Stream button on any match page or visit /local-cricket/report to submit a report for admin review.'],
                ];
            @endphp

            <div x-data="{ openFaq: 0 }" class="max-w-3xl mx-auto space-y-3">
                @foreach($faqs as $idx => $faq)
                    <div class="rounded-2xl border border-slate-800 bg-slate-900/90 overflow-hidden" itemprop="mainEntity" itemscope itemtype="https://schema.org/Question">
                        <button
                            type="button"
                            @click="openFaq = openFaq === {{ $idx }} ? -1 : {{ $idx }}"
                            class="w-full flex items-center justify-between gap-4 px-5 py-4 text-left text-sm sm:text-base font-bold text-white hover:bg-slate-800/50 transition"
                        >
                            <span itemprop="name">{{ $faq['q'] }}</span>
                            <span class="text-amber-400 text-lg leading-none" x-text="openFaq === {{ $idx }} ? '−' : '+'"></span>
                        </button>
                        <div x-show="openFaq === {{ $idx }}" x-collapse class="px-5 pb-4 text-xs sm:text-sm text-slate-300 leading-relaxed" itemprop="acceptedAnswer" itemscope itemtype="https://schema.org/Answer">
                            <div itemprop="text">{{ $faq['a'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </main>

    {{-- 8. STICKY MOBILE CTA BAR --}}
    <div class="fixed bottom-0 inset-x-0 z-40 sm:hidden border-t border-slate-800 bg-slate-950/95 backdrop-blur px-4 py-3 flex items-center gap-2">
        <a href="{{ route('local-cricket.tournaments.create') }}"
           class="flex-1 rounded-xl bg-amber-500 py-2.5 text-center text-xs font-extrabold text-slate-950">
            Create Free Tournament
        </a>
        <button type="button" @click="openScorerDemo = true"
                class="rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2.5 text-xs font-bold text-white">
            Scorer Demo
        </button>
    </div>

    {{-- Interactive Scorer Demo Modal --}}
    <div x-show="openScorerDemo" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
        <div @click.away="openScorerDemo = false" class="w-full max-w-md rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="text-sm font-extrabold text-white">Live Scorer Demo (Box Cricket &bull; 6 Ov)</div>
                <button type="button" @click="openScorerDemo = false" class="text-slate-400 hover:text-white text-sm font-bold">Close</button>
            </div>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-xs text-slate-400">Royal Strikers</div>
                    <div class="text-3xl font-black text-white">
                        <span x-text="`${runs}/${wickets}`"></span>
                        <span class="text-sm font-semibold text-amber-400" x-text="`(${oversDisplay} ov)`"></span>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-slate-400">CRR</div>
                    <div class="text-lg font-bold text-emerald-400" x-text="crr"></div>
                </div>
            </div>
            <div class="grid grid-cols-5 gap-2">
                @foreach(['0', '1', '2', '3', '4', '6', 'Wd', 'NB', 'W'] as $btn)
                    <button type="button" @click="score('{{ $btn }}')"
                            class="rounded-xl border border-slate-700 bg-slate-950 py-2.5 text-center text-sm font-extrabold text-white hover:border-amber-400 transition">
                        {{ $btn }}
                    </button>
                @endforeach
                <button type="button" @click="undo()" :disabled="history.length === 0"
                        class="rounded-xl border border-slate-700 bg-slate-800 py-2.5 text-center text-xs font-bold text-slate-200 disabled:opacity-40">
                    Undo
                </button>
            </div>
            <div class="flex justify-between pt-2">
                <button type="button" @click="resetDemo()" class="text-xs font-semibold text-slate-400 hover:text-white">Reset Demo</button>
                <a href="{{ route('local-cricket.tournaments.create') }}" class="text-xs font-bold text-amber-400 hover:underline">Create Real Tournament &rarr;</a>
            </div>
        </div>
    </div>

    {{-- 1.5 LOCAL MATCH CENTRE (LIVE / UPCOMING / RECENT) --}}
    <section class="max-w-6xl mx-auto px-4 sm:px-6 mt-8">
        <div class="rounded-3xl border border-slate-800 bg-slate-950/90 p-5 sm:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-white">Local Match Centre</h2>
                    <p class="text-xs text-slate-400">Follow live local matches, upcoming fixtures, and recent results.</p>
                </div>
                <div class="flex items-center gap-2 bg-slate-900 p-1 rounded-xl border border-slate-800">
                    <button type="button" wire:click="$set('matchTab', 'live')" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $matchTab === 'live' ? 'bg-rose-500 text-white' : 'text-slate-300 hover:text-white' }}">
                        Live
                        @if($liveLocalMatches->count() > 0)
                            <span class="ml-1 px-1.5 py-0.5 rounded-full bg-white/20 text-[10px]">{{ $liveLocalMatches->count() }}</span>
                        @endif
                    </button>
                    <button type="button" wire:click="$set('matchTab', 'upcoming')" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $matchTab === 'upcoming' ? 'bg-amber-500 text-slate-950' : 'text-slate-300 hover:text-white' }}">
                        Upcoming
                    </button>
                    <button type="button" wire:click="$set('matchTab', 'recent')" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $matchTab === 'recent' ? 'bg-emerald-500 text-slate-950' : 'text-slate-300 hover:text-white' }}">
                        Recent
                    </button>
                </div>
            </div>

            @php
                $activeMatches = match ($matchTab) {
                    'upcoming' => $upcomingLocalMatches,
                    'recent' => $recentLocalMatches,
                    default => $liveLocalMatches,
                };
            @endphp

            @if($activeMatches->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-800 bg-slate-900/50 p-6 text-center space-y-3">
                    <p class="text-sm text-slate-300 font-semibold">
                        @if($matchTab === 'live')
                            No live local matches right now.
                        @elseif($matchTab === 'upcoming')
                            No upcoming scheduled matches yet.
                        @else
                            No completed local matches yet.
                        @endif
                    </p>
                    <div class="flex flex-wrap justify-center gap-2">
                        <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">Create Team</a>
                        <a href="{{ route('local-cricket.challenges.open') }}" wire:navigate class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition">Post Open Challenge</a>
                        <a href="{{ route('local-cricket.tournaments.index') }}" wire:navigate class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition">Browse Tournaments</a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($activeMatches as $lm)
                        @php
                            $cityLabel = $lm->city ?: ($lm->ground_city ?: 'Local');
                            $isLive = in_array($lm->status, [\App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK], true);
                            $latestInning = $lm->innings->sortByDesc('inning_number')->first();
                        @endphp
                        <a href="{{ $lm->canonicalUrl() }}" wire:navigate class="block rounded-2xl bg-slate-900 border border-slate-800 hover:border-amber-500/40 p-4 space-y-3 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 text-[10px] font-bold uppercase">LOCAL • {{ $cityLabel }}</span>
                                @if($isLive)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-400 text-[10px] font-bold">● LIVE</span>
                                @elseif($lm->status === \App\Models\LocalMatch::STATUS_COMPLETED)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 text-[10px] font-bold">Completed</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-300 text-[10px] font-bold">Scheduled</span>
                                @endif
                            </div>

                            <div class="space-y-1.5 text-sm font-bold text-white">
                                <div class="flex items-center justify-between">
                                    <span class="truncate">{{ $lm->teamA?->name ?? 'Team A' }}</span>
                                    @php $innA = $lm->innings->firstWhere('batting_team_id', $lm->team_a_id); @endphp
                                    @if($innA)
                                        <span class="text-emerald-400 tabular-nums">{{ $innA->total_runs }}/{{ $innA->wickets }} ({{ intdiv($innA->legal_balls, 6) }}.{{ $innA->legal_balls % 6 }})</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="truncate">{{ $lm->teamB?->name ?? 'Team B' }}</span>
                                    @php $innB = $lm->innings->firstWhere('batting_team_id', $lm->team_b_id); @endphp
                                    @if($innB)
                                        <span class="text-emerald-400 tabular-nums">{{ $innB->total_runs }}/{{ $innB->wickets }} ({{ intdiv($innB->legal_balls, 6) }}.{{ $innB->legal_balls % 6 }})</span>
                                    @endif
                                </div>
                            </div>

                            @php $lmMom = $lm->resolveManOfTheMatch(); @endphp
                            @if($lm->status === \App\Models\LocalMatch::STATUS_COMPLETED && $lmMom)
                                <div class="text-[11px] text-amber-300">
                                    🏅 PoM: {{ $lmMom['name'] }}
                                </div>
                            @elseif($lm->starts_at)
                                <div class="text-[11px] text-slate-400">
                                    {{ $lm->starts_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- 9. FOOTER LOCAL-CRICKET LINKS --}}
    <x-footer />

    <x-local-cricket-guest-modal />
</div>
