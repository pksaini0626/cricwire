@php
    $placeText = collect([$scorer->city, $scorer->state])->filter()->implode(', ') ?: 'India';
    $bannerUrl = $scorer->bannerUrl() ?: asset('images/local-cricket/default-player-banner.jpg');
@endphp

<div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <x-header />

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-teal-700 hover:underline underline-offset-4">Local Cricket</a>
            <span>/</span>
            <span class="text-slate-500">Scorer</span>
            <span>/</span>
            <span class="text-slate-700 truncate">{{ $scorer->name }}</span>
        </nav>

        {{-- Scorer Header Card --}}
        <section class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-md shadow-slate-900/5 ring-1 ring-slate-900/[0.03]">
            <div class="relative h-44 sm:h-56 overflow-hidden bg-slate-900">
                <img src="{{ $bannerUrl }}" alt="{{ $scorer->name }} banner" class="w-full h-full object-cover object-center" />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-slate-950/15 to-transparent"></div>
            </div>

            <div class="px-5 sm:px-7 pb-6 pt-3 sm:pt-4">
                <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                        <div class="shrink-0 -mt-16 sm:-mt-20">
                            <div class="p-1 rounded-2xl bg-white shadow-lg shadow-slate-900/15 ring-1 ring-slate-200">
                                <x-user-avatar :user="$scorer" size="xl" class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl bg-slate-100" />
                            </div>
                        </div>

                        <div class="space-y-1.5 pt-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">{{ $scorer->name }}</h1>
                                <span class="inline-flex items-center rounded-full bg-teal-50 border border-teal-200 px-2 py-0.5 text-[11px] font-medium text-teal-800">
                                    Scorer
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-slate-600">
                                @if($scorer->captain_username)
                                    <span>{{ '@' . $scorer->captain_username }}</span>
                                @endif
                                <span class="inline-flex items-center gap-1 text-slate-500">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.373-6-10a6 6 0 1 1 12 0c0 4.627-6 10-6 10Z" />
                                        <circle cx="12" cy="11" r="2.5" />
                                    </svg>
                                    {{ $placeText }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ $scorer->playerProfileUrl() }}" class="inline-flex items-center px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-medium transition">
                            Player Profile
                        </a>
                        <button type="button"
                                x-data="{ copied: false }"
                                @click="navigator.clipboard.writeText(@js($profileUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs sm:text-sm font-medium transition cursor-pointer">
                            <span x-text="copied ? 'Copied' : 'Share'">Share</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5 pt-5 border-t border-slate-100">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-3 text-center">
                        <div class="text-xl font-medium text-slate-900 tabular-nums">{{ number_format($totalScored) }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Matches Scored</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-3 text-center">
                        <div class="text-xl font-medium text-emerald-700 tabular-nums">{{ number_format($completedCount) }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Completed</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-3 text-center">
                        <div class="text-xl font-medium text-rose-600 tabular-nums">{{ number_format($liveCount) }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Live</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-3 text-center">
                        <div class="text-xl font-medium text-slate-900 tabular-nums">{{ number_format($tournamentsCount) }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Tournaments</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Scored Matches --}}
        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-medium text-slate-900">Matches Scored</h2>
            @if($scoredMatches->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($scoredMatches as $m)
                        @php
                            $mDate = $m->starts_at ? $m->starts_at->copy()->timezone('Asia/Kolkata')->format('d-M-y') : 'TBA';
                            $metaLine = collect([$m->city ?: $m->ground_city, $mDate, $m->overs ? ($m->overs . ' Ov.') : null])->filter()->implode(', ');
                        @endphp
                        <a href="{{ $m->canonicalUrl() }}" class="block bg-white border border-slate-200 rounded-xl p-4 hover:border-teal-200 hover:shadow-sm transition space-y-2">
                            <div class="text-[11px] text-slate-500 truncate">{{ $m->isTournament() ? ($m->tournament?->name ?? 'Tournament Match') : 'Challenge Match' }} · {{ $metaLine ?: 'Venue TBA' }}</div>
                            <div class="text-sm text-slate-900 truncate">{{ $m->teamA?->name ?? 'Team A' }} vs {{ $m->teamB?->name ?? 'Team B' }}</div>
                            @if($m->result_text)
                                <div class="text-xs text-teal-700 truncate">{{ $m->result_text }}</div>
                            @endif
                        </a>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500">No matches scored yet.</p>
            @endif
        </section>
    </main>
</div>
