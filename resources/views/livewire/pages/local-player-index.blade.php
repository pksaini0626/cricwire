@php
    $returnUri = request()->getRequestUri();
    $roleLabels = \App\Livewire\Components\UserCricketProfile::PLAYING_ROLES;
@endphp

<div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <x-header />

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 sm:py-10 space-y-6">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-slate-500">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-emerald-700 hover:underline underline-offset-4">Local Cricket</a>
            <span>/</span>
            <span class="text-slate-900 font-semibold">Players</span>
        </nav>

        {{-- Page Header --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#050E1A]">Local Cricket Players</h1>
                    <span class="inline-flex items-center rounded-full bg-white border border-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-700 shadow-2xs tabular-nums">
                        {{ $players->total() }} {{ Str::plural('player', $players->total()) }}
                    </span>
                </div>
                <p class="text-sm text-slate-600 mt-1">Discover batsmen, bowlers, all-rounders and wicket keepers near you.</p>
            </div>
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="min-h-[40px] inline-flex items-center text-sm font-semibold text-emerald-700 hover:underline underline-offset-4">
                &larr; Back to Local Cricket
            </a>
        </div>

        @if($feedback)
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-xs sm:text-sm font-semibold text-emerald-800">
                {{ $feedback }}
            </div>
        @endif

        {{-- Search & Filters Card --}}
        <section class="rounded-2xl bg-white border border-slate-200 p-4 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                    </svg>
                    <input
                        type="search"
                        wire:model.live.debounce.350ms="search"
                        placeholder="Search name or @username..."
                        aria-label="Search players"
                        class="w-full min-h-[42px] rounded-xl bg-slate-50 border border-slate-300 pl-9 pr-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:bg-white focus:outline-none transition"
                    >
                </div>
                <select wire:model.live="state" aria-label="Filter by state" class="w-full min-h-[42px] rounded-xl bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none transition">
                    <option value="">All States</option>
                    @foreach($this->states as $st)
                        <option value="{{ $st->name }}">{{ $st->name }}</option>
                    @endforeach
                </select>
                <select wire:model.live="district" @disabled($state === '') aria-label="Filter by district" class="w-full min-h-[42px] rounded-xl bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:opacity-50 focus:border-emerald-600 focus:bg-white focus:outline-none transition">
                    <option value="">All Districts</option>
                    @foreach($this->districts as $dist)
                        <option value="{{ $dist->name }}">{{ $dist->name }}</option>
                    @endforeach
                </select>
                <select wire:model.live="role" aria-label="Filter by playing role" class="w-full min-h-[42px] rounded-xl bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none transition">
                    <option value="">All Roles</option>
                    @foreach($roleLabels as $rKey => $rLabel)
                        <option value="{{ $rKey }}">{{ $rLabel }}</option>
                    @endforeach
                </select>
                <select wire:model.live="sort" aria-label="Sort players" class="w-full min-h-[42px] rounded-xl bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:bg-white focus:outline-none transition">
                    <option value="rating">Sort: Highest Rated</option>
                    <option value="recent">Sort: Recently Joined</option>
                </select>
            </div>
        </section>

        @if($players->isEmpty())
            <div class="rounded-2xl bg-white border border-slate-200 p-10 text-center space-y-2 shadow-xs">
                <p class="text-base font-bold text-slate-900">No players matched your filters.</p>
                <p class="text-xs text-slate-500">Try clearing search or changing state, district, or role.</p>
            </div>
        @else
            {{-- Player Cards Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($players as $player)
                    <x-local-player-card
                        wire:key="player-card-{{ $player->id }}"
                        :player="$player"
                        :record="$playerRecords[$player->id] ?? ['played' => 0, 'won' => 0, 'lost' => 0]"
                        :friend-state="$friendStates[$player->id] ?? null"
                        :return-uri="$returnUri"
                    />
                @endforeach
            </div>

            {{-- Pagination Bar --}}
            <nav aria-label="Players pagination" class="rounded-2xl bg-white border border-slate-200 px-4 py-3 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3 text-xs sm:text-sm text-slate-600">
                    <span>
                        Showing
                        <strong class="font-semibold text-slate-900 tabular-nums">{{ $players->firstItem() ?? 0 }}</strong>–<strong class="font-semibold text-slate-900 tabular-nums">{{ $players->lastItem() ?? 0 }}</strong>
                        of
                        <strong class="font-semibold text-slate-900 tabular-nums">{{ $players->total() }}</strong>
                        {{ Str::plural('player', $players->total()) }}
                    </span>
                    <span class="hidden sm:inline text-slate-300">|</span>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                        <span>Per page:</span>
                        <select wire:model.live="perPage" aria-label="Players per page" class="rounded-lg bg-slate-50 border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-800 focus:border-emerald-600 focus:outline-none">
                            <option value="12">12</option>
                            <option value="24">24</option>
                            <option value="48">48</option>
                        </select>
                    </label>
                </div>

                @if($players->hasPages())
                    <div class="w-full sm:w-auto">
                        {{ $players->links() }}
                    </div>
                @else
                    <div class="inline-flex items-center gap-1.5 self-start sm:self-auto" aria-label="Pagination navigation">
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-400 cursor-not-allowed select-none">
                            &laquo; Prev
                        </span>
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#050E1A] text-white text-xs font-bold tabular-nums">
                            Page {{ $players->currentPage() }} of {{ $players->lastPage() }}
                        </span>
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-400 cursor-not-allowed select-none">
                            Next &raquo;
                        </span>
                    </div>
                @endif
            </nav>
        @endif
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
