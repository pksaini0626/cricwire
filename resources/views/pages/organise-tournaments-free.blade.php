<x-layouts.app title="Organise Cricket Tournaments & Matches Free | CricWire">
    <div class="min-h-screen bg-[#F8FAFC] text-slate-900 pb-24">
        <x-header />

        <main class="max-w-5xl mx-auto px-4 py-8 sm:py-12 space-y-10">
            <div>
                <a href="{{ route('home') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-emerald-600 transition">
                    &larr; Back to Home
                </a>
            </div>

            {{-- Hero --}}
            <section class="rounded-2xl bg-white border border-slate-200 shadow-xs p-6 sm:p-10 text-center space-y-4">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold uppercase tracking-wider">
                    100% Free Forever &bull; No Hidden Charges
                </span>
                <h1 class="text-2xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                    Organise Cricket Matches &amp; Tournaments Free of Cost
                </h1>
                <p class="text-sm sm:text-base text-slate-600 max-w-2xl mx-auto leading-relaxed">
                    Launch local turf tournaments, box cricket leagues, or friendly matches in your city with live ball-by-ball scoring, automatic Points Table &amp; Net Run Rate, and shareable match links.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <a href="{{ route('local-cricket.tournaments.create') }}"
                       class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xs transition">
                        Start a Free Tournament
                    </a>
                    <a href="{{ route('local-cricket.teams.create') }}"
                       class="px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-900 font-semibold text-sm shadow-xs transition">
                        Create Your Team
                    </a>
                </div>
            </section>

            {{-- How Does It Work --}}
            <section class="space-y-5">
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 text-center">How Does It Work?</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 space-y-2">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-600 text-white font-bold text-sm tabular-nums">1</span>
                        <h3 class="font-bold text-slate-900">Create Tournament or Match</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Choose overs, ball type (leather/tennis), ground location, and squad size in under two minutes.
                        </p>
                    </div>
                    <div class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 space-y-2">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-amber-600 text-white font-bold text-sm tabular-nums">2</span>
                        <h3 class="font-bold text-slate-900">Add Teams &amp; Players</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Invite team captains with a simple link or bulk-add squads. Assign captains, vice-captains, and scorers.
                        </p>
                    </div>
                    <div class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 space-y-2">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-600 text-white font-bold text-sm tabular-nums">3</span>
                        <h3 class="font-bold text-slate-900">Score Live Ball-by-Ball</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Mobile-friendly outdoor scorer interface updates live scorecards, fall of wickets, and commentary instantly.
                        </p>
                    </div>
                    <div class="rounded-2xl bg-white border border-slate-200 shadow-xs p-5 space-y-2">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-900 text-white font-bold text-sm tabular-nums">4</span>
                        <h3 class="font-bold text-slate-900">Auto Points Table &amp; NRR</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Standings and Net Run Rate calculate automatically with the ICC All-Out rule whenever a match ends.
                        </p>
                    </div>
                </div>
            </section>

            {{-- Highlights --}}
            <section class="rounded-2xl bg-white border border-slate-200 shadow-xs p-6 sm:p-8 space-y-4">
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Everything Included for Free</h2>
                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm text-slate-700">
                    <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&check;</span> Unlimited local matches &amp; tournaments</li>
                    <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&check;</span> Daylight-readable live scorecards</li>
                    <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&check;</span> Automated group-wise Points Table &amp; ICC NRR</li>
                    <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&check;</span> Shareable team invite links &amp; squad locks</li>
                    <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&check;</span> Audit trail protection for completed matches</li>
                    <li class="flex items-start gap-2"><span class="text-emerald-600 font-bold">&check;</span> No platform fees or commissions by CricWire</li>
                </ul>
            </section>
        </main>

        <x-footer />
        <x-bottom-nav />
    </div>
</x-layouts.app>
