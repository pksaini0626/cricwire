<div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <x-header />

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-8">
        {{-- Page Header --}}
        <section class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-1">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-slate-500">
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-emerald-700 hover:underline underline-offset-4">Local Cricket</a>
                    <span>/</span>
                    <span class="text-slate-900">Local Matches</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                    @if($district)
                        Local Matches in {{ $district }}
                    @elseif($state)
                        Local Matches in {{ $state }}
                    @else
                        Local Matches
                    @endif
                </h1>
                <p class="text-sm text-slate-600">
                    Live, upcoming and recent local matches in your district and nearby areas.
                </p>
            </div>

            <a href="{{ route('local-cricket.matches.create') }}" wire:navigate
               class="inline-flex items-center justify-center min-h-[42px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition shrink-0">
                + Create Match
            </a>
        </section>

        {{-- Filters Card --}}
        <section class="rounded-2xl bg-white border border-slate-200 p-4 shadow-xs space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <input
                    type="search"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Search team, ground or city..."
                    class="w-full min-h-[42px] rounded-xl bg-slate-50 border border-slate-300 px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:bg-white focus:outline-none"
                />

                <select
                    wire:model.live="state"
                    class="w-full min-h-[42px] rounded-xl bg-slate-50 border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none"
                >
                    <option value="">All States</option>
                    @foreach($this->states as $st)
                        <option value="{{ $st->name }}">{{ $st->name }}</option>
                    @endforeach
                </select>

                <select
                    wire:model.live="district"
                    @disabled($state === '')
                    class="w-full min-h-[42px] rounded-xl bg-slate-50 border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none disabled:opacity-50"
                >
                    <option value="">All Districts</option>
                    @foreach($this->districts as $dist)
                        <option value="{{ $dist->name }}">{{ $dist->name }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-1.5 overflow-x-auto">
                    @foreach(['all' => 'All', 'live' => 'Live', 'upcoming' => 'Upcoming', 'completed' => 'Recent'] as $key => $label)
                        <button
                            type="button"
                            wire:click="setStatus('{{ $key }}')"
                            class="flex-1 min-h-[42px] px-2.5 rounded-xl text-xs font-bold transition cursor-pointer whitespace-nowrap {{ $status === $key ? 'bg-slate-900 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            @if($state !== '' || $district !== '')
                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                    <span>Showing matches for <strong class="text-slate-900">{{ collect([$district, $state])->filter()->implode(', ') }}</strong></span>
                    <button type="button" wire:click="showAllIndia" class="font-semibold text-emerald-700 hover:underline bg-transparent border-0 p-0 cursor-pointer">
                        Show All India
                    </button>
                </div>
            @endif
        </section>

        {{-- Section 1: Matches in My District --}}
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-slate-900">
                    {{ $district ? "Current Matches in {$district}" : 'Current Matches' }}
                </h2>
                <span class="text-xs font-semibold text-slate-500">{{ $matches->total() }} {{ Str::plural('match', $matches->total()) }}</span>
            </div>

            @if($matches->isEmpty())
                <div class="rounded-2xl bg-white border border-slate-200 p-8 text-center space-y-2">
                    <p class="text-base font-bold text-slate-900">No matches found for this filter</p>
                    <p class="text-xs text-slate-500">Try clearing the district filter or check nearby matches below.</p>
                    @if($district !== '' || $state !== '')
                        <button type="button" wire:click="showAllIndia" class="mt-2 inline-flex items-center min-h-[38px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                            View All India Matches
                        </button>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($matches as $match)
                        @php
                            $teamAName = $match->teamA?->name ?? 'Team A';
                            $teamBName = $match->teamB?->name ?? 'Team B';
                            $resultText = $match->displayResultText();
                            $placeText = collect([$match->ground_name, $match->city ?: $match->ground_city])->filter()->implode(', ');
                            $matchDate = ($match->scheduled_at ?: $match->starts_at)?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A');
                        @endphp
                        <a href="{{ $match->canonicalUrl() }}" wire:navigate
                           class="block rounded-2xl bg-white border border-slate-200 hover:border-emerald-500 p-4 shadow-xs hover:shadow-md transition space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="{{ $match->displayStatusBadgeClasses() }}">
                                    {{ $match->displayStatusLabel() }}
                                </span>
                                @if($match->overs)
                                    <span class="text-[11px] font-semibold text-slate-500">{{ $match->overs }} ov</span>
                                @endif
                            </div>

                            <div class="space-y-1">
                                <p class="text-sm sm:text-base font-extrabold text-slate-900 leading-snug">
                                    {{ $teamAName }} vs {{ $teamBName }}
                                </p>
                                @if($resultText)
                                    <p class="text-xs font-semibold text-emerald-700">({{ $resultText }})</p>
                                @endif
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                <span class="truncate">{{ $placeText ?: ($match->state ?: 'Local Ground') }}</span>
                                @if($matchDate)
                                    <span class="shrink-0">{{ $matchDate }}</span>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>

                <div>
                    {{ $matches->links() }}
                </div>
            @endif
        </section>

        {{-- Section 2: Matches Near Me Carousel (IP / nearest districts) --}}
        <section class="space-y-3" x-data="{
            scrollTrack(dir) {
                const el = this.$refs.carousel;
                if (!el) return;
                el.scrollBy({ left: dir * 320, behavior: 'smooth' });
            }
        }">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Matches Near Me</h2>
                    <p class="text-xs text-slate-500">
                        @if($nearbyFallback)
                            Showing latest active matches across India
                        @elseif($nearDistrict || $nearState)
                            Nearest districts around {{ collect([$nearDistrict, $nearState])->filter()->implode(', ') }} (via your location / IP)
                        @else
                            Active local matches across India
                        @endif
                    </p>
                </div>

                <div class="hidden sm:flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="scrollTrack(-1)" aria-label="Previous matches"
                            class="w-9 h-9 rounded-full bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center shadow-xs cursor-pointer transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    </button>
                    <button type="button" @click="scrollTrack(1)" aria-label="Next matches"
                            class="w-9 h-9 rounded-full bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center shadow-xs cursor-pointer transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                    </button>
                </div>
            </div>

            @if($nearbyMatches->isEmpty())
                <div class="rounded-2xl bg-white border border-slate-200 p-6 text-center text-xs text-slate-500">
                    No nearby matches found right now.
                </div>
            @else
                <div x-ref="carousel" class="flex gap-4 overflow-x-auto pb-2 snap-x snap-mandatory scroll-smooth">
                    @foreach($nearbyMatches as $nm)
                        @php
                            $nmA = $nm->teamA?->name ?? 'Team A';
                            $nmB = $nm->teamB?->name ?? 'Team B';
                            $nmResult = $nm->displayResultText();
                            $nmCity = $nm->city ?: ($nm->ground_city ?: $nm->state ?: 'India');
                        @endphp
                        <a href="{{ $nm->canonicalUrl() }}" wire:navigate
                           class="snap-start shrink-0 w-[280px] sm:w-[310px] rounded-2xl bg-white border border-slate-200 hover:border-emerald-500 p-4 shadow-xs hover:shadow-md transition flex flex-col justify-between gap-3">
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="{{ $nm->displayStatusBadgeClasses() }}">
                                        {{ $nm->displayStatusLabel() }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-slate-500 truncate">{{ $nmCity }}</span>
                                </div>
                                <div class="space-y-1">
                                    <p class="text-sm font-extrabold text-slate-900 line-clamp-2">{{ $nmA }} vs {{ $nmB }}</p>
                                    @if($nmResult)
                                        <p class="text-xs font-semibold text-emerald-700 line-clamp-1">({{ $nmResult }})</p>
                                    @endif
                                </div>
                            </div>
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                                <span class="truncate">{{ $nm->ground_name ?: 'Local Ground' }}</span>
                                <span class="font-semibold text-emerald-700 shrink-0">View &rarr;</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </main>

    <x-footer />
</div>
