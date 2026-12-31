@props([
    'player',
    'record' => ['played' => 0, 'won' => 0, 'lost' => 0],
    'friendState' => null,
    'returnUri' => null,
])

@php
    $roleLabels = \App\Livewire\Components\UserCricketProfile::PLAYING_ROLES;
    $battingLabels = \App\Livewire\Components\UserCricketProfile::BATTING_STYLES;
    $bowlingLabels = \App\Livewire\Components\UserCricketProfile::BOWLING_STYLES;

    $redirectUri = $returnUri ?? request()->getRequestUri();
    $playerIdentifier = $player->captain_username ?: ($player->player_code ?? null) ?: $player->id;
    $profileUrl = route('local-cricket.players.show', ['identifier' => $playerIdentifier]);
    $avgRating = $player->player_ratings_received_avg_rating ? number_format((float) $player->player_ratings_received_avg_rating, 1) : null;
    $ratingCount = (int) ($player->player_ratings_received_count ?? 0);
    $placeText = ($player->hide_district ?? false)
        ? ($player->state ?: 'India')
        : (collect([$player->city, $player->state])->filter()->implode(', ') ?: 'India');

    $roleKey = strtolower(str_replace([' ', '-'], '_', trim((string) ($player->playing_role ?? ''))));
    $roleLabel = $roleKey !== ''
        ? ($roleLabels[$roleKey] ?? ucwords(str_replace('_', ' ', (string) $player->playing_role)))
        : 'Player';

    $theme = match ($roleKey) {
        'batsman' => [
            'banner' => 'from-emerald-600 via-teal-600 to-[#050E1A]',
            'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        ],
        'bowler' => [
            'banner' => 'from-indigo-600 via-blue-700 to-[#050E1A]',
            'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        ],
        'wicket_keeper' => [
            'banner' => 'from-sky-600 via-cyan-700 to-[#050E1A]',
            'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
        ],
        default => [
            'banner' => 'from-teal-700 via-emerald-700 to-[#050E1A]',
            'badge' => 'bg-teal-50 text-teal-700 border-teal-200',
        ],
    };

    $bannerUrl = method_exists($player, 'bannerUrl') ? $player->bannerUrl() : null;
    $styleLabel = $battingLabels[$player->batting_style ?? ''] ?? $bowlingLabels[$player->bowling_style ?? ''] ?? null;
    $played = (int) ($record['played'] ?? 0);
    $won = (int) ($record['won'] ?? 0);
    $lost = (int) ($record['lost'] ?? 0);
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex flex-col justify-between overflow-hidden rounded-2xl bg-white border border-slate-200/90 shadow-xs hover:shadow-lg hover:border-emerald-400/80 hover:-translate-y-0.5 transition-all duration-200']) }}>
    <a href="{{ $profileUrl }}" wire:navigate class="block flex-1">
        {{-- Top Accent Banner --}}
        <div class="relative h-16 overflow-hidden bg-gradient-to-br {{ $theme['banner'] }}">
            @if($bannerUrl)
                <img src="{{ $bannerUrl }}" alt="" loading="lazy" class="w-full h-full object-cover object-center opacity-85 group-hover:scale-105 transition-transform duration-300" />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/50 via-transparent to-slate-950/15"></div>
            @else
                <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 85% 20%, rgba(255,255,255,0.65) 0%, transparent 45%), radial-gradient(circle at 15% 110%, rgba(163,230,53,0.45) 0%, transparent 50%);"></div>
            @endif

            @if($avgRating && $ratingCount > 0)
                <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 rounded-full bg-slate-950/75 backdrop-blur-sm border border-white/15 px-2 py-0.5 text-[11px] font-bold text-amber-300 tabular-nums">
                    <x-cw-icon name="star" class="w-3 h-3 fill-current" />
                    {{ $avgRating }}
                    <span class="text-white/70 font-medium">({{ $ratingCount }})</span>
                </span>
            @endif
        </div>

        {{-- Card Body --}}
        <div class="px-4 pb-4">
            {{-- Overlapping Avatar (falls back to default-avatar.png) --}}
            <div class="-mt-8 mb-2.5 flex items-end justify-between gap-2">
                <x-user-avatar
                    :user="$player"
                    size="lg"
                    class="w-16 h-16 rounded-full border-4 border-white bg-slate-100 shadow-md"
                />
                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $theme['badge'] }}">
                    {{ $roleLabel }}
                </span>
            </div>

            {{-- Name + Verified Blue Tick --}}
            <div class="space-y-0.5">
                <div class="flex items-center gap-1.5 min-w-0">
                    <h3 class="text-[15px] font-extrabold text-[#050E1A] group-hover:text-emerald-700 truncate transition-colors">
                        {{ $player->name }}
                    </h3>
                    @if($player->is_verified)
                        <span class="inline-flex items-center justify-center shrink-0" title="Verified Player" aria-label="Verified Player">
                            <svg class="w-4 h-4 text-[#1D9BF0]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
                            </svg>
                        </span>
                    @endif
                </div>
                @if($player->captain_username)
                    <p class="text-xs font-medium text-slate-500 truncate">{{ '@' . ltrim($player->captain_username, '@') }}</p>
                @endif
            </div>

            {{-- Location & Style --}}
            <div class="mt-2.5 space-y-1 text-xs text-slate-600">
                <p class="flex items-center gap-1.5 min-w-0">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.373-6-10a6 6 0 1 1 12 0c0 4.627-6 10-6 10Z" />
                        <circle cx="12" cy="11" r="2.5" />
                    </svg>
                    <span class="truncate">{{ $placeText }}</span>
                </p>
                @if($styleLabel)
                    <p class="truncate text-[11px] text-slate-500 pl-5">{{ $styleLabel }}</p>
                @endif
            </div>

            {{-- Played / Won / Lost Strip --}}
            <div class="mt-3.5 grid grid-cols-3 divide-x divide-slate-200/80 rounded-xl bg-slate-50 border border-slate-200/80 py-2 text-center">
                <div class="px-1">
                    <div class="text-sm font-extrabold text-slate-900 tabular-nums leading-tight">{{ $played }}</div>
                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 mt-0.5">Played</div>
                </div>
                <div class="px-1" title="Matches Won">
                    <div class="text-sm font-extrabold text-emerald-600 tabular-nums leading-tight">{{ $won }}</div>
                    <div class="text-[10px] font-semibold uppercase tracking-wide text-emerald-700/80 mt-0.5">W</div>
                </div>
                <div class="px-1" title="Matches Lost">
                    <div class="text-sm font-extrabold text-rose-600 tabular-nums leading-tight">{{ $lost }}</div>
                    <div class="text-[10px] font-semibold uppercase tracking-wide text-rose-700/80 mt-0.5">L</div>
                </div>
            </div>
        </div>
    </a>

    {{-- Card Footer Actions --}}
    <div class="px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-2">
        <a href="{{ $profileUrl }}" wire:navigate class="text-xs font-semibold text-slate-600 hover:text-[#050E1A] transition">
            View Profile
        </a>

        @guest
            <a href="{{ route('google.redirect', ['intended' => $redirectUri]) }}" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 text-[11px] font-bold transition shadow-2xs">
                + Add Friend
            </a>
        @else
            @if(auth()->id() === (int) $player->id)
                <span class="inline-flex items-center rounded-lg bg-slate-100 text-slate-500 px-2.5 py-1 text-[11px] font-semibold">You</span>
            @elseif($friendState && $friendState['status'] === 'friends')
                <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 px-2.5 py-1 text-[11px] font-bold">Friends &#10003;</span>
            @elseif($friendState && $friendState['status'] === 'sent')
                <span class="inline-flex items-center rounded-lg bg-slate-100 border border-slate-200 text-slate-600 px-2.5 py-1 text-[11px] font-semibold">Sent</span>
            @elseif($friendState && $friendState['status'] === 'accept' && !empty($friendState['id']))
                <button type="button" wire:click="acceptFriendRequest({{ $friendState['id'] }})" class="inline-flex items-center justify-center rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-2.5 py-1.5 text-[11px] font-bold transition cursor-pointer">
                    Accept
                </button>
            @else
                <button type="button" wire:click="sendFriendRequest({{ $player->id }})" wire:loading.attr="disabled" wire:target="sendFriendRequest({{ $player->id }})" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 text-[11px] font-bold transition shadow-2xs cursor-pointer disabled:opacity-60">
                    <span wire:loading.remove wire:target="sendFriendRequest({{ $player->id }})">+ Add Friend</span>
                    <span wire:loading wire:target="sendFriendRequest({{ $player->id }})">Sending...</span>
                </button>
            @endif
        @endguest
    </div>
</article>
