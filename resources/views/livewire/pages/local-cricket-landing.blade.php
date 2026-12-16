<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-8 space-y-14">
        {{-- 1. Hero Section with Mobile Scorer Visual Mockup --}}
        <section class="relative overflow-hidden rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 p-6 sm:p-10">
            {{-- Subtle decorative glow --}}
            <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-amber-500/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-emerald-500/10 blur-3xl"></div>

            <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-1 text-xs font-bold text-emerald-400">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        100% Free Forever &bull; No Fees
                    </span>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-white leading-tight">
                        Take Your Local Cricket Live — <span class="text-amber-400">100% Free</span>
                    </h1>

                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed max-w-2xl">
                        Create teams, run tournaments, invite captains, and do live ball-by-ball scoring from your mobile on the ground. Completely separate from pro API matches.
                    </p>

                    <div class="flex flex-wrap gap-3 pt-2">
                        <a href="{{ route('local-cricket.organise') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition shadow-lg shadow-amber-500/20">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Organise a Match
                        </a>
                        <a href="{{ route('local-cricket.dashboard') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-700 bg-slate-900/90 px-6 py-3.5 text-sm font-bold text-white hover:border-amber-400/50 transition">
                            Start Free (Dashboard)
                        </a>
                        <a href="{{ route('local-cricket.tournaments.index') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-700 bg-slate-900/90 px-6 py-3.5 text-sm font-bold text-white hover:border-amber-400/50 transition">
                            <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
                            </svg>
                            Browse Tournaments
                        </a>
                    </div>
                </div>

                {{-- Right Column: Live Mobile Scorer Preview Card --}}
                <div class="lg:col-span-5">
                    <div class="rounded-2xl border border-slate-700/80 bg-slate-950/90 p-4 shadow-2xl space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-400">Live Ground Scorer</span>
                            </div>
                            <span class="rounded bg-slate-800 px-2 py-0.5 text-[10px] font-semibold text-slate-300">Box Cricket &bull; 6 Ov</span>
                        </div>
                        <!-- show state and city too  -->
                        <div class="flex items-center justify-between">
                            <div class="text-xs text-slate-400">
                                <div class="flex items-center gap-1.5">
                                <span>Mumbai, Maharashtra</span>
                                </div>
                            </div>
                        </div>  
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-slate-400">Royal Strikers</div>
                                <div class="text-2xl font-black text-white">74/2 <span class="text-xs font-semibold text-amber-400">(4.3 ov)</span></div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] text-slate-400">CRR</div>
                                <div class="text-sm font-bold text-emerald-400">16.44</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 text-[11px]">
                            <span class="text-slate-400 mr-1">This Over:</span>
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-800 font-bold text-slate-200">1</span>
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/20 border border-emerald-500/40 font-bold text-emerald-300">4</span>
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-500/20 border border-amber-500/40 font-bold text-amber-300">6</span>
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-rose-500/20 border border-rose-500/40 font-bold text-rose-300">W</span>
                        </div>

                        <div class="grid grid-cols-5 gap-1.5 pt-1">
                            @foreach(['0', '1', '2', '4', '6'] as $btn)
                                <div class="rounded-lg border border-slate-700 bg-slate-900 py-2 text-center text-xs font-extrabold {{ in_array($btn, ['4', '6']) ? 'text-amber-400 border-amber-500/40' : 'text-white' }}">
                                    {{ $btn }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Live Quick Stats Strip --}}
            <div class="relative mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 pt-6 border-t border-slate-800/80">
                <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4 flex items-center gap-3">
                    <div class="rounded-xl bg-slate-900 p-2.5 text-slate-300 border border-slate-800">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xl sm:text-2xl font-extrabold text-white">{{ number_format(1250 + $teamsCount) }}+</div>
                        <div class="text-xs text-slate-400">Teams</div>
                    </div>
                </div>

                <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4 flex items-center gap-3">
                    <div class="rounded-xl bg-amber-500/10 p-2.5 text-amber-400 border border-amber-500/20">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xl sm:text-2xl font-extrabold text-amber-400">{{ number_format(320 + $organisersCount) }}+</div>
                        <div class="text-xs text-slate-400">Organisers</div>
                    </div>
                </div>

                <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4 flex items-center gap-3">
                    <div class="rounded-xl bg-emerald-500/10 p-2.5 text-emerald-400 border border-emerald-500/20">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xl sm:text-2xl font-extrabold text-emerald-400">{{ number_format(18400 + $playersCount) }}+</div>
                        <div class="text-xs text-slate-400">Players</div>
                    </div>
                </div>

                <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-4 flex items-center gap-3">
                    <div class="rounded-xl bg-slate-900 p-2.5 text-slate-300 border border-slate-800">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xl sm:text-2xl font-extrabold text-white">{{ number_format(180 + $citiesCount) }}+</div>
                        <div class="text-xs text-slate-400">Cities</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. How It Works — 5-Step Architecture Flow --}}
        <section class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-white">How It Works (5 Simple Steps)</h2>
                    <p class="text-sm text-slate-400 mt-1">From setting up your profile to live mobile scoring on the ground.</p>
                </div>
                <a href="{{ route('local-cricket.dashboard') }}" class="text-xs font-bold text-amber-400 hover:underline">
                    Open Hub Dashboard →
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                @php
                    $steps = [
                        [
                            'num' => '1',
                            'title' => 'Complete Cricket Profile',
                            'desc' => 'Set your unique username, State, City, Age, Batting/Bowling style & Role in /more.',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0" />',
                        ],
                        [
                            'num' => '2',
                            'title' => 'Pick Your Role',
                            'desc' => 'Tick Team Creator, Tournament Organiser, or Scorer in Dashboard. One account, multiple roles.',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
                        ],
                        [
                            'num' => '3',
                            'title' => 'Build Teams & Invite',
                            'desc' => 'Organiser creates tournament slots & shares invite links. Creators build squads via username search.',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584m12 0a5.971 5.971 0 0 0-.941-3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />',
                        ],
                        [
                            'num' => '4',
                            'title' => 'Live Mobile Scoring',
                            'desc' => 'Assign 1 Primary + 1 Backup scorer. Score with big tap buttons (0,1,2,3,4,6,Wd,NB,W) + Undo.',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3" />',
                        ],
                        [
                            'num' => '5',
                            'title' => 'Points Table & Awards',
                            'desc' => 'Automatic live Points Table, NRR, 24-hour Scorecard Correction window, MOTM & MOTS.',
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />',
                        ],
                    ];
                @endphp

                @foreach($steps as $step)
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3 hover:border-amber-500/40 transition">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500/20 text-xs font-extrabold text-amber-400 border border-amber-500/30">
                                {{ $step['num'] }}
                            </span>
                            <svg class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                {!! $step['icon'] !!}
                            </svg>
                        </div>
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
                    ['Multiple Roles in 1 Account', 'Switch between Team Creator, Tournament Organiser, and Scorer without extra signups.', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
                    ['Slot Invites & Team Approval', 'Organisers generate tournament slot links and approve submitted squads cleanly.', 'M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244'],
                    ['Dual Scorer Safety', 'Assign a Primary and Backup scorer so live scoring never stops on the ground.', 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z'],
                    ['5 Match Formats', 'Box Cricket, Limited Overs, Test, Pair Cricket, and The Hundred supported out of the box.', 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6Z'],
                    ['Instant Live Scoring + 24h Edit Log', 'Real-time ball-by-ball updates with a 24-hour post-match scorecard correction window.', 'M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z'],
                    ['Auto Points Table, MOTM & MOTS', 'Net Run Rate, standings, Man of the Match, and Man of the Series calculated automatically.', 'M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z'],
                ] as [$title, $desc, $path])
                    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 space-y-2 hover:border-emerald-500/40 transition">
                        <div class="inline-flex rounded-xl bg-emerald-500/10 p-2 text-emerald-400 border border-emerald-500/20">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-white">{{ $title }}</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 4. Why Use CricWire Local Cricket --}}
        <section class="rounded-3xl border border-slate-800 bg-slate-900 p-6 sm:p-8 space-y-5">
            <h2 class="text-xl sm:text-2xl font-extrabold text-white">Why Use CricWire Local Cricket?</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="rounded-xl bg-slate-950/60 border border-slate-800 p-4 flex items-start gap-3">
                    <span class="rounded-lg bg-amber-500/15 p-2 text-amber-400 shrink-0">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33" />
                        </svg>
                    </span>
                    <div>
                        <div class="font-bold text-amber-400">100% Free</div>
                        <p class="text-xs text-slate-400 mt-1">Zero subscription, zero per-match charges, zero hidden fees.</p>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-950/60 border border-slate-800 p-4 flex items-start gap-3">
                    <span class="rounded-lg bg-amber-500/15 p-2 text-amber-400 shrink-0">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5" />
                        </svg>
                    </span>
                    <div>
                        <div class="font-bold text-amber-400">Mobile-First Ground UX</div>
                        <p class="text-xs text-slate-400 mt-1">Big tap buttons built for fast scoring on the boundary line.</p>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-950/60 border border-slate-800 p-4 flex items-start gap-3">
                    <span class="rounded-lg bg-amber-500/15 p-2 text-amber-400 shrink-0">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                        </svg>
                    </span>
                    <div>
                        <div class="font-bold text-amber-400">Pro &amp; Local Separated</div>
                        <p class="text-xs text-slate-400 mt-1">Your local matches never get mixed up with international API feeds.</p>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-950/60 border border-slate-800 p-4 flex items-start gap-3">
                    <span class="rounded-lg bg-amber-500/15 p-2 text-amber-400 shrink-0">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                        </svg>
                    </span>
                    <div>
                        <div class="font-bold text-amber-400">Spoof-Proof &amp; Safe</div>
                        <p class="text-xs text-slate-400 mt-1">Unique username linking plus built-in Fraud Organiser Reporting &amp; Admin Moderation.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- 5. Bottom Zero-Fees Disclaimer + Final CTA --}}
        <section class="space-y-5">
            <x-local-cricket-disclaimer />

            <div class="text-center pt-2">
                <a href="{{ route('local-cricket.dashboard') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-7 py-3.5 text-sm font-extrabold text-slate-950 hover:bg-emerald-400 transition shadow-lg shadow-emerald-500/20">
                    Launch Your Tournament Now →
                </a>
            </div>
        </section>

        {{-- 6. Contact Us CTA Section --}}
        <section id="contact-us" class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl">
            <div class="max-w-3xl mx-auto">
                <div class="text-center mb-6">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/10 border border-amber-500/30 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-400">
                        Need Help or Have a Query?
                    </span>
                    <h2 class="mt-3 text-2xl sm:text-3xl font-black text-white">Contact Us</h2>
                    <p class="mt-1.5 text-sm text-slate-400">
                        Have questions about organising a tournament, team registration, or live scoring? Send us a message directly.
                    </p>
                </div>

                @if($contactSuccess)
                    <div class="mb-5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300 font-semibold">
                        {{ $contactSuccess }}
                    </div>
                @endif

                @if($contactError)
                    <div class="mb-5 rounded-xl bg-rose-500/10 border border-rose-500/30 px-4 py-3 text-sm text-rose-300 font-semibold">
                        {{ $contactError }}
                    </div>
                @endif

                <form wire:submit.prevent="sendContactQuery" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Your Name *</label>
                            <input type="text" wire:model="contactName" placeholder="e.g. Rahul Sharma"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none">
                            @error('contactName') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Your Email *</label>
                            <input type="email" wire:model="contactEmail" placeholder="you@example.com"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none">
                            @error('contactEmail') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Subject *</label>
                        <input type="text" wire:model="contactSubject" placeholder="e.g. Tournament Setup Help"
                               class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none">
                        @error('contactSubject') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Message *</label>
                        <textarea rows="4" wire:model="contactMessage" placeholder="Write your query here..."
                                  class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"></textarea>
                        @error('contactMessage') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="text-center pt-1">
                        <button type="submit"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-400 px-7 py-3 text-sm font-extrabold text-slate-950 transition shadow-lg shadow-amber-500/20 disabled:opacity-50">
                            <span wire:loading.remove wire:target="sendContactQuery">Send Message →</span>
                            <span wire:loading wire:target="sendContactQuery">Sending...</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
