@push('meta')
    <style>
        .cw-player {
            --pl-bg: var(--color-sig-bg);
            --pl-surface: var(--color-sig-surface);
            --pl-subtle: var(--color-sig-subtle);
            --pl-text: var(--color-sig-ink);
            --pl-heading: var(--color-sig-heading);
            --pl-muted: var(--color-sig-muted);
            --pl-border: var(--color-sig-line);
            --pl-accent: var(--color-sig-accent);
            --pl-radius: var(--radius-sig);
            background: var(--pl-bg);
            color: var(--pl-text);
        }
        .cw-player .player-banner {
            background:
                radial-gradient(ellipse 70% 120% at 78% 120%, rgb(29 78 216 / .42), transparent 65%),
                radial-gradient(ellipse 55% 90% at 12% -10%, rgb(133 235 1 / .18), transparent 70%),
                linear-gradient(120deg, var(--cw-navy, #050E1A) 0%, #132F6E 55%, #0B1F4A 100%);
            position: relative;
        }
        .cw-player .player-banner::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgb(255 255 255 / .09) 1px, transparent 1px);
            background-size: 18px 18px;
            mask-image: linear-gradient(to top, black, transparent 85%);
        }
        .cw-player .pl-card {
            background: var(--pl-surface);
            border: 1px solid var(--pl-border);
            border-radius: var(--pl-radius, 16px);
            box-shadow: var(--shadow-sig, 0 1px 2px rgb(15 23 42 / .04));
        }
        .cw-player .pl-stat-tile {
            border: 1px solid var(--pl-border);
            border-radius: 12px;
            background: var(--pl-bg);
            padding: 10px 12px;
            text-align: center;
        }
        .cw-player .pl-stat-tile.is-win { background: var(--color-sig-ok-soft, #ECFDF5); border-color: rgb(16 185 129 / .22); }
        .cw-player .pl-stat-tile.is-loss { background: var(--color-sig-danger-soft, #FEF2F2); border-color: rgb(239 68 68 / .22); }
        .cw-player .pl-stat-tile.is-gold { background: #FFFBEB; border-color: rgb(245 158 11 / .28); }
    </style>
@endpush

@php
    $returnUri = route('local-cricket.players.show', ['identifier' => $identifier], false);
    $loginUrl = route('google.redirect', ['intended' => $returnUri]);
    $profileUrl = route('local-cricket.players.show', ['identifier' => $player->captain_username ?: $player->id]);

    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = collect($parts)->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        return $letters !== '' ? $letters : 'CW';
    };

    $roleLabels = \App\Livewire\Components\UserCricketProfile::PLAYING_ROLES;
    $battingLabels = \App\Livewire\Components\UserCricketProfile::BATTING_STYLES;
    $bowlingLabels = \App\Livewire\Components\UserCricketProfile::BOWLING_STYLES;

    $district = ($player->hide_district && ! $isOwner) ? null : ($player->city ?: null);
    $state = $player->state ?: null;
    $placeText = collect([$district, $state])->filter()->implode(', ') ?: 'India';
@endphp

<div class="cw-player min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <x-header />

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-8 space-y-5">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-slate-500">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-emerald-700 hover:underline underline-offset-4">Local Cricket</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('local-cricket.players.index') }}" wire:navigate class="hover:text-slate-900 hover:underline underline-offset-4">Players</a>
            <span aria-hidden="true">/</span>
            <span class="text-slate-900 truncate">{{ $player->name }}</span>
        </nav>

        {{-- Social Profile Header Card (Insta / FB Style) --}}
        <section class="pl-card overflow-hidden">
            @php
                $playerBannerUrl = $player->bannerUrl();
            @endphp
            @if($playerBannerUrl)
                <div class="relative h-32 sm:h-44 overflow-hidden bg-slate-900">
                    <img src="{{ $playerBannerUrl }}" alt="{{ $player->name }} banner" class="w-full h-full object-cover" />
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/35 via-transparent to-transparent"></div>
                </div>
            @else
                <div class="player-banner h-32 sm:h-44"></div>
            @endif

            <div class="px-5 sm:px-8 pb-6">
                <div class="-mt-14 sm:-mt-16 relative flex flex-col md:flex-row md:items-end justify-between gap-5">
                    {{-- Avatar + Identity --}}
                    <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                        <div class="shrink-0">
                            <x-user-avatar :user="$player" size="xl" class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl border-4 border-white bg-white shadow-md" />
                        </div>

                        <div class="space-y-1.5 pt-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">{{ $player->name }}</h1>
                                @if($player->is_verified)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-bold text-emerald-700" title="Verified Player">
                                        <x-cw-icon name="shield-check" class="w-3.5 h-3.5" />
                                        <span>Verified</span>
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-slate-600">
                                @if($player->captain_username)
                                    <span class="font-semibold text-slate-700">{{ '@' . $player->captain_username }}</span>
                                @endif
                                @if($player->playing_role)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-xs font-semibold text-blue-700">
                                        {{ $roleLabels[$player->playing_role] ?? ucfirst($player->playing_role) }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1 text-slate-600">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.373-6-10a6 6 0 1 1 12 0c0 4.627-6 10-6 10Z" />
                                        <circle cx="12" cy="11" r="2.5" />
                                    </svg>
                                    <span>{{ $placeText }}</span>
                                </span>
                                @if($friendsCount > 0)
                                    <span class="text-slate-500">
                                        <strong class="text-slate-900">{{ $friendsCount }}</strong> {{ Str::plural('friend', $friendsCount) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons: Add/Remove Friend + Share --}}
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if(! $isOwner)
                            @guest
                                <a href="{{ $loginUrl }}" class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 8v6M22 11h-6" />
                                    </svg>
                                    <span>Add Friend</span>
                                </a>
                            @else
                                @if($friendState === 'friends')
                                    <span class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-semibold">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 6 9 17l-5-5" />
                                        </svg>
                                        <span>Friends</span>
                                    </span>
                                    <button type="button"
                                            wire:click="removeFriend"
                                            wire:confirm="Remove {{ $player->name }} from your friends?"
                                            class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3.5 rounded-xl bg-white hover:bg-rose-50 border border-slate-300 hover:border-rose-300 text-slate-700 hover:text-rose-700 text-sm font-semibold transition cursor-pointer">
                                        <span>Remove Friend</span>
                                    </button>
                                @elseif($friendState === 'sent')
                                    <span class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-600 text-sm font-semibold">
                                        Request Sent
                                    </span>
                                    <button type="button"
                                            wire:click="cancelFriendRequest"
                                            class="inline-flex items-center justify-center min-h-[40px] px-3.5 rounded-xl bg-white hover:bg-rose-50 border border-slate-300 hover:border-rose-300 text-slate-700 hover:text-rose-700 text-sm font-semibold transition cursor-pointer">
                                        Cancel
                                    </button>
                                @elseif($friendState === 'accept')
                                    <button type="button"
                                            wire:click="sendFriendRequest"
                                            class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                                        Accept Request
                                    </button>
                                    <button type="button"
                                            wire:click="removeFriend"
                                            class="inline-flex items-center justify-center min-h-[40px] px-3.5 rounded-xl bg-white hover:bg-rose-50 border border-slate-300 hover:border-rose-300 text-slate-700 hover:text-rose-700 text-sm font-semibold transition cursor-pointer">
                                        Decline
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="sendFriendRequest"
                                            class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 8v6M22 11h-6" />
                                        </svg>
                                        <span>Add Friend</span>
                                    </button>
                                @endif
                            @endguest
                        @endif

                        {{-- Share Profile Link --}}
                        <button type="button"
                                x-data="{ copied: false }"
                                @click="navigator.clipboard.writeText(@js($profileUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-sm font-semibold transition cursor-pointer">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8M16 6l-4-4-4 4M12 2v13" />
                            </svg>
                            <span x-text="copied ? 'Link Copied!' : 'Share'">Share</span>
                        </button>
                    </div>
                </div>

                @if($friendFeedback)
                    <p class="mt-3 text-xs font-semibold text-emerald-700">{{ $friendFeedback }}</p>
                @endif

                {{-- Social Media Links (Only shown if player added them) --}}
                @if(! empty($socialLinks))
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @if(! empty($socialLinks['instagram']))
                            <a href="{{ $socialLinks['instagram'] }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-full bg-pink-50 hover:bg-pink-100 border border-pink-200 px-3 py-1 text-xs font-semibold text-pink-700 transition">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="2" y="2" width="20" height="20" rx="5" />
                                    <circle cx="12" cy="12" r="4" />
                                    <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
                                </svg>
                                <span>Instagram</span>
                            </a>
                        @endif
                        @if(! empty($socialLinks['youtube']))
                            <a href="{{ $socialLinks['youtube'] }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-full bg-red-50 hover:bg-red-100 border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 transition">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="2" y="5" width="20" height="14" rx="4" />
                                    <polygon points="10,9 15,12 10,15" fill="currentColor" stroke="none" />
                                </svg>
                                <span>YouTube</span>
                            </a>
                        @endif
                        @if(! empty($socialLinks['facebook']))
                            <a href="{{ $socialLinks['facebook'] }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 hover:bg-blue-100 border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 transition">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.9.3-1.5 1.6-1.5h1.6V4.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V11H7.3v3H10v8h3.5Z" />
                                </svg>
                                <span>Facebook</span>
                            </a>
                        @endif
                    </div>
                @endif

                {{-- Hero Stats Strip: Played, Won, Lost, Man of the Matches, Trophies --}}
                <div class="mt-5 pt-5 border-t border-slate-200 grid grid-cols-2 sm:grid-cols-5 gap-3">
                    <div class="pl-stat-tile">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Played</p>
                        <p class="text-xl font-extrabold text-slate-900 tabular-nums mt-0.5">{{ $record['played'] }}</p>
                    </div>
                    <div class="pl-stat-tile is-win">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Won</p>
                        <p class="text-xl font-extrabold text-emerald-800 tabular-nums mt-0.5">{{ $record['won'] }}</p>
                    </div>
                    <div class="pl-stat-tile is-loss">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-700">Lost</p>
                        <p class="text-xl font-extrabold text-rose-800 tabular-nums mt-0.5">{{ $record['lost'] }}</p>
                    </div>
                    <div class="pl-stat-tile is-gold">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">MoM Awards</p>
                        <p class="text-xl font-extrabold text-amber-800 tabular-nums mt-0.5">{{ $momCount }}</p>
                    </div>
                    <div class="pl-stat-tile is-gold col-span-2 sm:col-span-1">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Trophies &amp; Titles</p>
                        <p class="text-xl font-extrabold text-amber-800 tabular-nums mt-0.5">{{ $trophiesCount }}</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Main 2-Column Content --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Left Column --}}
            <div class="lg:col-span-2 space-y-5">
                {{-- Cricket Profile --}}
                <section class="pl-card p-5 space-y-3">
                    <h2 class="text-base font-extrabold text-slate-900">Cricket Profile</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                        <div>
                            <p class="text-xs text-slate-500">Playing Role</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $roleLabels[$player->playing_role] ?? 'Cricketer' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Batting Style</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $battingLabels[$player->batting_style] ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Bowling Style</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $bowlingLabels[$player->bowling_style] ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">State</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $state ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">District</p>
                            <p class="font-bold text-slate-900 mt-0.5">{{ $district ?: ($player->hide_district && ! $isOwner ? 'Hidden' : '—') }}</p>
                        </div>
                        @if(! $player->hide_age && $player->age)
                            <div>
                                <p class="text-xs text-slate-500">Age</p>
                                <p class="font-bold text-slate-900 mt-0.5">{{ $player->age }}</p>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Previous 5 Matches (ONLY FRIENDS CAN SEE — Blurred otherwise!) --}}
                <section class="pl-card p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-slate-900">Previous Matches</h2>
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $canViewPreviousMatches ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                            @if($canViewPreviousMatches)
                                <span>Last 5 Matches</span>
                            @else
                                <x-cw-icon name="lock" class="w-3 h-3" />
                                <span>Friends Only</span>
                            @endif
                        </span>
                    </div>

                    @if($canViewPreviousMatches)
                        @if($previousMatches->isEmpty())
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-6 text-center">
                                <p class="text-sm font-medium text-slate-600">No completed matches recorded yet.</p>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach($previousMatches as $rm)
                                    @php
                                        $teamAName = $rm->teamA?->name ?? 'Team A';
                                        $teamBName = $rm->teamB?->name ?? 'Team B';
                                        $resultLine = $rm->displayResultText() ?: $rm->displayStatusLabel();
                                        $matchDate = ($rm->ended_at ?: $rm->starts_at)?->copy()->timezone('Asia/Kolkata')->format('d M Y');
                                    @endphp
                                    <a href="{{ $rm->canonicalUrl() }}" wire:navigate
                                       class="block rounded-xl bg-slate-50 hover:bg-emerald-50/40 border border-slate-200 hover:border-emerald-400 p-4 transition group">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0 space-y-1">
                                                <p class="text-sm sm:text-base font-extrabold text-slate-900 group-hover:text-emerald-800 transition">
                                                    {{ $teamAName }} vs {{ $teamBName }}
                                                </p>
                                                <p class="text-xs sm:text-sm font-semibold text-emerald-700">
                                                    ({{ $resultLine }})
                                                </p>
                                                @if($matchDate || $rm->ground_name || $rm->city)
                                                    <p class="text-[11px] text-slate-500">
                                                        {{ collect([$matchDate, $rm->ground_name ?: $rm->city, $rm->overs ? $rm->overs . ' overs' : null])->filter()->implode(' • ') }}
                                                    </p>
                                                @endif
                                            </div>
                                            <span class="shrink-0 inline-flex items-center gap-1 text-xs font-semibold text-slate-500 group-hover:text-emerald-700 transition pt-0.5">
                                                <span class="hidden sm:inline">Scorecard</span>
                                                <span aria-hidden="true">&rarr;</span>
                                            </span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    @else
                        {{-- Blurred placeholder cards (no real match data exposed to non-friends) --}}
                        <div class="relative rounded-xl overflow-hidden border border-slate-200">
                            <div class="space-y-3 p-3 blur-[6px] select-none pointer-events-none opacity-80" aria-hidden="true">
                                @foreach([1, 2, 3] as $placeholderIdx)
                                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="space-y-1.5 flex-1">
                                                <p class="text-sm sm:text-base font-extrabold text-slate-900">
                                                    Match Team Alpha vs Match Team Beta
                                                </p>
                                                <p class="text-xs sm:text-sm font-semibold text-emerald-700">
                                                    (Team won by 18 runs)
                                                </p>
                                                <p class="text-[11px] text-slate-500">Local Ground • 20 overs</p>
                                            </div>
                                            <span class="text-xs font-semibold text-slate-400">&rarr;</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Centered Lock Overlay --}}
                            <div class="absolute inset-0 bg-white/60 backdrop-blur-[2px] flex flex-col items-center justify-center p-5 text-center">
                                <div class="w-11 h-11 rounded-full bg-slate-900 text-white flex items-center justify-center shadow-sm mb-3">
                                    <x-cw-icon name="lock" class="w-5 h-5" />
                                </div>
                                <p class="text-base font-extrabold text-slate-900">Add friend to see</p>
                                <p class="text-xs text-slate-600 mt-1 max-w-xs">
                                    Previous 5 matches and scorecards are visible only to friends.
                                </p>

                                <div class="mt-4">
                                    @guest
                                        <a href="{{ $loginUrl }}" class="inline-flex items-center justify-center min-h-[38px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                                            Add Friend to See
                                        </a>
                                    @elseif($friendState === 'sent')
                                        <span class="inline-flex items-center justify-center min-h-[38px] px-4 rounded-xl bg-slate-900/10 border border-slate-300 text-slate-700 text-xs font-bold">
                                            Friend Request Sent
                                        </span>
                                    @elseif($friendState === 'accept')
                                        <button type="button" wire:click="sendFriendRequest" class="inline-flex items-center justify-center min-h-[38px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                                            Accept Friend Request
                                        </button>
                                    @else
                                        <button type="button" wire:click="sendFriendRequest" class="inline-flex items-center justify-center min-h-[38px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                                            Add Friend
                                        </button>
                                    @endguest
                                </div>
                            </div>
                        </div>
                    @endif
                </section>

                {{-- Career Batting & Bowling Stats --}}
                <section class="pl-card p-5 space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900">Career Stats</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-[11px] text-slate-500">Runs</p>
                            <p class="text-xl font-extrabold text-slate-900 tabular-nums">{{ $battingStats['runs'] }}</p>
                            <p class="text-[11px] text-slate-500">SR {{ $battingStats['strike_rate'] }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-[11px] text-slate-500">4s / 6s</p>
                            <p class="text-xl font-extrabold text-slate-900 tabular-nums">{{ $battingStats['fours'] }} / {{ $battingStats['sixes'] }}</p>
                            <p class="text-[11px] text-slate-500">Boundaries</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-[11px] text-slate-500">Wickets</p>
                            <p class="text-xl font-extrabold text-slate-900 tabular-nums">{{ $bowlingStats['wickets'] }}</p>
                            <p class="text-[11px] text-slate-500">Econ {{ $bowlingStats['economy'] }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-[11px] text-slate-500">Balls Faced</p>
                            <p class="text-xl font-extrabold text-slate-900 tabular-nums">{{ $battingStats['balls'] }}</p>
                            <p class="text-[11px] text-slate-500">{{ $battingStats['matches'] }} inns</p>
                        </div>
                    </div>
                </section>

                {{-- Trophies, Titles & Man of the Matches --}}
                <section class="pl-card p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-slate-900">Trophies, Titles &amp; Awards</h2>
                        <span class="text-xs font-semibold text-amber-700">
                            {{ $trophiesCount }} {{ Str::plural('trophy', $trophiesCount) }} • {{ $momCount }} MoM
                        </span>
                    </div>

                    @if($tournamentTitles->isEmpty() && $mosAwards->isEmpty() && $momMatches->isEmpty())
                        <p class="text-xs text-slate-500">No trophies or awards yet.</p>
                    @else
                        <div class="space-y-2.5 text-sm">
                            @foreach($tournamentTitles as $titleMatch)
                                <div class="flex items-center gap-2.5 rounded-xl bg-amber-50 border border-amber-200 p-3 text-amber-900">
                                    <x-cw-icon name="trophy" class="w-4 h-4 text-amber-600 shrink-0" />
                                    <div class="min-w-0">
                                        <p class="font-bold truncate">Champion — {{ $titleMatch->tournament?->name ?? 'Tournament' }}</p>
                                        <p class="text-xs text-amber-800/80">Winner with {{ $titleMatch->winnerTeam?->name ?? 'Team' }}</p>
                                    </div>
                                </div>
                            @endforeach

                            @foreach($mosAwards as $award)
                                <div class="flex items-center gap-2.5 rounded-xl bg-amber-50 border border-amber-200 p-3 text-amber-900">
                                    <x-cw-icon name="trophy" class="w-4 h-4 text-amber-600 shrink-0" />
                                    <p class="font-bold truncate">Man of the Series — {{ $award->tournament?->name ?? 'Tournament' }}</p>
                                </div>
                            @endforeach

                            @foreach($momMatches as $mm)
                                <div class="flex items-center gap-2.5 rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-emerald-900">
                                    <x-cw-icon name="star" class="w-4 h-4 text-emerald-600 shrink-0" />
                                    <div class="min-w-0">
                                        <p class="font-bold">Man of the Match</p>
                                        @if($canViewPreviousMatches)
                                            <a href="{{ $mm->canonicalUrl() }}" wire:navigate class="text-xs text-emerald-700 hover:underline">
                                                {{ $mm->teamA?->name ?? 'Team A' }} vs {{ $mm->teamB?->name ?? 'Team B' }}
                                            </a>
                                        @else
                                            <p class="text-xs text-emerald-800/80">Awarded in a local match</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Player Ratings & Reviews --}}
                <section class="pl-card p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-slate-900">Player Ratings</h2>
                        @if($ratingCount > 0)
                            <span class="text-sm font-bold text-amber-600">{{ number_format($ratingAvg, 1) }} ★ ({{ $ratingCount }})</span>
                        @endif
                    </div>

                    @if($ratingFeedback)
                        <p class="text-xs font-semibold text-emerald-700">{{ $ratingFeedback }}</p>
                    @endif

                    @if(! $isOwner)
                        @guest
                            <p class="text-xs text-slate-600">
                                <a href="{{ $loginUrl }}" class="font-semibold text-emerald-700 hover:underline underline-offset-4">Login to rate this player &rarr;</a>
                            </p>
                        @else
                            <form wire:submit="submitRating" class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <label for="ratingScore" class="text-xs font-semibold text-slate-700">Your Rating:</label>
                                    <select id="ratingScore" wire:model="ratingScore" class="rounded-lg bg-white border border-slate-300 px-2.5 py-1.5 text-sm text-slate-900">
                                        <option value="5">5 Stars — Excellent</option>
                                        <option value="4">4 Stars — Very Good</option>
                                        <option value="3">3 Stars — Good</option>
                                        <option value="2">2 Stars — Fair</option>
                                        <option value="1">1 Star — Needs Work</option>
                                    </select>
                                </div>
                                <textarea wire:model="ratingReview" rows="2" maxlength="500" placeholder="Optional short review..." class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none"></textarea>
                                @error('ratingReview') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                                <button type="submit" class="inline-flex items-center min-h-[38px] px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                                    Save Rating
                                </button>
                            </form>
                        @endguest
                    @endif

                    @if($ratings->isNotEmpty())
                        <div class="divide-y divide-slate-100">
                            @foreach($ratings as $r)
                                <div class="py-3 space-y-1">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold text-slate-900">{{ $r->rater?->name ?? 'Player' }}</span>
                                        <span class="font-bold text-amber-600">{{ $r->rating }} / 5 ★</span>
                                    </div>
                                    @if($r->review)
                                        <p class="text-xs text-slate-600">{{ $r->review }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500">No ratings yet.</p>
                    @endif
                </section>
            </div>

            {{-- Right Column: Teams (Phone & Email intentionally NOT shown even to friends) --}}
            <aside class="space-y-5">
                <section class="pl-card p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-slate-900">Teams</h2>
                        <span class="text-xs font-semibold text-slate-500">{{ $teams->count() }}</span>
                    </div>

                    @if($teams->isEmpty())
                        <p class="text-xs text-slate-500">Not part of any team yet.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($teams as $t)
                                @php
                                    $isTeamAdmin = $t->isAdminUserId($player->id);
                                    $isTeamCaptain = $t->isCaptainUserId($player->id);
                                    $isTeamVc = $t->vice_captain_user_id && (int) $t->vice_captain_user_id === (int) $player->id;
                                @endphp
                                <a href="{{ route('local-cricket.teams.show', $t->slug) }}" wire:navigate
                                   class="block rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-500 p-3.5 transition space-y-3">
                                    <div class="flex items-center gap-3">
                                        @if($t->logo_path)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($t->logo_path) }}" alt="{{ $t->name }}" class="w-11 h-11 rounded-xl object-cover border border-slate-200 bg-white shrink-0">
                                        @else
                                            <div class="w-11 h-11 rounded-xl bg-emerald-600/10 border border-emerald-600/20 text-emerald-700 flex items-center justify-center font-extrabold text-sm shrink-0">
                                                {{ $initials($t->name) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="text-sm font-bold text-slate-900 truncate">{{ $t->name }}</p>
                                                @if($isTeamAdmin)
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">Admin</span>
                                                @endif
                                                @if($isTeamCaptain)
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Captain</span>
                                                @elseif($isTeamVc)
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">VC</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-500">{{ collect([$t->city, $t->state])->filter()->implode(', ') ?: 'India' }}</p>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/80 text-center">
                                        <div>
                                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Played</p>
                                            <p class="text-sm font-extrabold text-slate-900 tabular-nums">{{ (int) $t->matches_played }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Won</p>
                                            <p class="text-sm font-extrabold text-emerald-700 tabular-nums">{{ (int) $t->matches_won }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Lost</p>
                                            <p class="text-sm font-extrabold text-rose-600 tabular-nums">{{ (int) $t->matches_lost }}</p>
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            </aside>
        </div>
    </main>

    <x-footer />
</div>
