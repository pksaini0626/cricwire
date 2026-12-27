@php
    $returnUri = request()->getRequestUri();
    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = collect($parts)->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        return $letters !== '' ? $letters : 'CW';
    };
    $roleLabels = \App\Livewire\Components\UserCricketProfile::PLAYING_ROLES;
    $battingLabels = \App\Livewire\Components\UserCricketProfile::BATTING_STYLES;
    $bowlingLabels = \App\Livewire\Components\UserCricketProfile::BOWLING_STYLES;
@endphp

<div class="min-h-screen flex flex-col bg-[#050E1A] text-slate-900">
    <x-header />

    <main class="flex-1 bg-white text-slate-900 py-8 sm:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Breadcrumbs --}}
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-emerald-700 hover:underline underline-offset-4">Local Cricket</a>
                <span>/</span>
                <span class="text-slate-900">Players</span>
            </nav>

            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#050E1A]">Local Cricket Players</h1>
                    <p class="text-sm text-slate-600 mt-1">Discover batsmen, bowlers, all-rounders and wicket keepers near you.</p>
                </div>
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="min-h-[40px] inline-flex items-center text-sm font-semibold text-emerald-700 hover:underline underline-offset-4">
                    &larr; Back to Local Cricket
                </a>
            </div>

            @if($feedback)
                <div class="text-xs font-semibold text-emerald-700">{{ $feedback }}</div>
            @endif

            {{-- Search & Filters --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input
                    type="text"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Search name or @username..."
                    aria-label="Search players"
                    class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none"
                >
                <select wire:model.live="state" aria-label="Filter by state" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none">
                    <option value="">All States</option>
                    @foreach($this->states as $st)
                        <option value="{{ $st->name }}">{{ $st->name }}</option>
                    @endforeach
                </select>
                <select wire:model.live="district" @disabled($state === '') aria-label="Filter by district" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:opacity-50 focus:border-emerald-600 focus:outline-none">
                    <option value="">All Districts</option>
                    @foreach($this->districts as $dist)
                        <option value="{{ $dist->name }}">{{ $dist->name }}</option>
                    @endforeach
                </select>
                <select wire:model.live="role" aria-label="Filter by playing role" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none">
                    <option value="">All Roles</option>
                    @foreach($roleLabels as $rKey => $rLabel)
                        <option value="{{ $rKey }}">{{ $rLabel }}</option>
                    @endforeach
                </select>
                <select wire:model.live="sort" aria-label="Sort players" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none">
                    <option value="rating">Sort: Highest Rated</option>
                    <option value="recent">Sort: Recently Joined</option>
                </select>
            </div>

            @if($players->isEmpty())
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-8 text-center text-sm text-slate-600">
                    No players matched your filters.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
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
                        <div class="rounded-2xl bg-slate-50 border border-slate-200 hover:border-emerald-500 p-4 flex flex-col justify-between gap-4 transition">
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
                                        <h2 class="text-sm font-bold text-slate-900 group-hover:text-emerald-700 truncate">{{ $player->name }}</h2>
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
                                    <a href="{{ route('google.redirect', ['intended' => $returnUri]) }}" class="inline-flex items-center min-h-[40px] text-xs font-semibold text-emerald-700 hover:underline underline-offset-4">
                                        Send Friend Request &rarr;
                                    </a>
                                @else
                                    @if(auth()->id() === $player->id)
                                        <span class="inline-flex items-center min-h-[40px] text-xs font-semibold text-slate-400">Your Profile</span>
                                    @elseif($fState && $fState['status'] === 'friends')
                                        <span class="inline-flex items-center min-h-[40px] text-xs font-semibold text-emerald-700">Friends &#10003;</span>
                                    @elseif($fState && $fState['status'] === 'sent')
                                        <span class="inline-flex items-center min-h-[40px] text-xs font-semibold text-slate-500">Request Sent</span>
                                    @elseif($fState && $fState['status'] === 'accept')
                                        <button type="button" wire:click="acceptFriendRequest({{ $fState['id'] }})" class="inline-flex items-center min-h-[40px] text-xs font-semibold text-blue-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                            Accept Request &rarr;
                                        </button>
                                    @else
                                        <button type="button" wire:click="sendFriendRequest({{ $player->id }})" class="inline-flex items-center min-h-[40px] text-xs font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                            Send Friend Request &rarr;
                                        </button>
                                    @endif
                                @endguest
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-4">
                    {{ $players->links() }}
                </div>
            @endif
        </div>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
