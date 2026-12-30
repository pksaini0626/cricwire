@props(['tournament'])

@php
    $board = app(\App\Services\LocalTournamentStatsService::class)->forTournament($tournament);
    $tabs = [
        'batting' => ['label' => 'Batting', 'icon' => 'award', 'unit' => 'Runs', 'rows' => $board['batting']],
        'bowling' => ['label' => 'Bowling', 'icon' => 'bolt', 'unit' => 'Wickets', 'rows' => $board['bowling']],
        'mvp' => ['label' => 'MVP', 'icon' => 'star', 'unit' => 'Points', 'rows' => $board['mvp']],
    ];
    $rules = \App\Services\LocalTournamentStatsService::MVP_RULES;
    $podiumStyles = [
        1 => ['ring' => 'ring-amber-400', 'card' => 'from-amber-50 to-white border-amber-200', 'badge' => 'bg-amber-400 text-amber-950'],
        2 => ['ring' => 'ring-slate-300', 'card' => 'from-slate-50 to-white border-slate-200', 'badge' => 'bg-slate-300 text-slate-800'],
        3 => ['ring' => 'ring-orange-300', 'card' => 'from-orange-50 to-white border-orange-200', 'badge' => 'bg-orange-300 text-orange-950'],
    ];
@endphp

<div id="tournament-leaderboard" class="scroll-mt-24"
     @if ($board['has_live']) wire:poll.30s @endif
     x-data="{ tab: 'batting', showAll: { batting: false, bowling: false, mvp: false }, rules: false }">

    <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 px-4 sm:px-6 py-4 sm:py-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400/15 text-amber-300 border border-amber-400/30">
                        <x-cw-icon name="trophy" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-white tracking-tight">Tournament Leaderboard</h2>
                        <p class="text-[11px] sm:text-xs text-slate-300">Batting, bowling and MVP points from live and completed matches</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @if ($board['has_live'])
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 border border-emerald-400/30 px-2.5 py-1 text-[11px] font-bold text-emerald-300">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                            </span>
                            Live
                        </span>
                    @endif
                    <button type="button" x-on:click="rules = !rules"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-white/15 bg-white/10 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-white/20 transition">
                        <x-cw-icon name="info" class="h-3.5 w-3.5" />
                        MVP Rules
                    </button>
                </div>
            </div>

            <div x-show="rules" x-cloak x-transition class="mt-4 rounded-xl bg-white/10 border border-white/15 p-3 sm:p-4">
                <p class="text-xs font-bold text-amber-300 uppercase tracking-wider mb-2">How MVP points are calculated</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-1.5 text-[11px] sm:text-xs text-slate-200">
                    <span>Run <strong class="text-white">{{ $rules['run'] }}</strong></span>
                    <span>Four <strong class="text-white">+{{ $rules['four_bonus'] }}</strong></span>
                    <span>Six <strong class="text-white">+{{ $rules['six_bonus'] }}</strong></span>
                    <span>Fifty <strong class="text-white">+{{ $rules['fifty_bonus'] }}</strong></span>
                    <span>Hundred <strong class="text-white">+{{ $rules['hundred_bonus'] }}</strong></span>
                    <span>Duck (out on 0) <strong class="text-rose-300">{{ $rules['duck'] }}</strong></span>
                    <span>Wicket <strong class="text-white">{{ $rules['wicket'] }}</strong></span>
                    <span>3 wickets in an innings <strong class="text-white">+{{ $rules['three_wicket_bonus'] }}</strong></span>
                    <span>5 wickets in an innings <strong class="text-white">+{{ $rules['five_wicket_bonus'] }}</strong></span>
                    <span>Catch <strong class="text-white">+{{ $rules['catch'] }}</strong></span>
                    <span>Stumping <strong class="text-white">+{{ $rules['stumping'] }}</strong></span>
                    <span>Run out <strong class="text-white">+{{ $rules['run_out'] }}</strong></span>
                    <span>Man of the Match <strong class="text-white">+{{ $rules['man_of_the_match'] }}</strong></span>
                </div>
                <p class="text-[11px] text-slate-300 mt-2">Bonus points are counted per innings. Equal points are separated by wickets, then runs.</p>
            </div>
        </div>

        @if (! $board['has_balls'])
            <div class="px-6 py-12 text-center">
                <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <x-cw-icon name="trophy" class="h-6 w-6" />
                </span>
                <p class="text-sm font-semibold text-slate-700">Leaderboard is waiting for the first ball</p>
                <p class="text-xs text-slate-500 mt-1">Batting, bowling and MVP rankings will appear here once a match starts scoring.</p>
            </div>
        @else
            <div class="px-3 sm:px-6 pt-4">
                <div class="inline-flex w-full sm:w-auto rounded-xl bg-slate-100 p-1 gap-1">
                    @foreach ($tabs as $key => $tab)
                        <button type="button" x-on:click="tab = '{{ $key }}'"
                                x-bind:class="tab === '{{ $key }}' ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800'"
                                class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 rounded-lg px-3 sm:px-5 py-2 text-xs sm:text-sm font-bold transition">
                            <x-cw-icon name="{{ $tab['icon'] }}" class="h-4 w-4" />
                            {{ $tab['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            @foreach ($tabs as $key => $tab)
                @php
                    $rows = $tab['rows'];
                    $total = count($rows);
                    $hasPodium = $total >= 3;
                    $podium = $hasPodium ? array_slice($rows, 0, 3) : [];
                    $listRows = $hasPodium ? array_slice($rows, 3) : $rows;
                    $visibleList = array_slice($listRows, 0, 10);
                    $hiddenCount = count($listRows) - count($visibleList);
                    $podiumOrder = $hasPodium ? [$podium[1], $podium[0], $podium[2]] : [];
                @endphp

                <div x-show="tab === '{{ $key }}'" x-cloak class="px-3 sm:px-6 pt-4 pb-5 space-y-4">
                    @if ($total === 0)
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center">
                            <p class="text-sm font-semibold text-slate-600">No {{ strtolower($tab['label']) }} data yet</p>
                            <p class="text-xs text-slate-500 mt-1">This table will fill up as balls are scored.</p>
                        </div>
                    @else
                        @if ($hasPodium)
                            <div class="grid grid-cols-3 gap-2 sm:gap-4 items-end pt-4 sm:pt-6">
                                @foreach ($podiumOrder as $p)
                                    @php $st = $podiumStyles[$p['rank']]; @endphp
                                    <div x-data="{ d: false }">
                                        <div x-on:click="d = !d" role="button" tabindex="0" x-on:keydown.enter="d = !d" class="cursor-pointer relative rounded-2xl border bg-gradient-to-b {{ $st['card'] }} p-2.5 sm:p-4 text-center shadow-sm hover:shadow-md transition">
                                            <span class="absolute -top-2.5 left-1/2 -translate-x-1/2 inline-flex items-center justify-center gap-0.5 rounded-full {{ $st['badge'] }} px-2.5 py-0.5 text-[10px] sm:text-[11px] font-extrabold shadow-sm whitespace-nowrap">
                                                @if ($p['rank'] === 1)
                                                    <x-cw-icon name="trophy" class="h-3 w-3" />
                                                @endif
                                                #{{ $p['rank'] }}
                                            </span>
                                            <div class="mt-2 mx-auto h-12 w-12 sm:h-16 sm:w-16 rounded-full ring-2 {{ $st['ring'] }} p-0.5 bg-white overflow-hidden flex items-center justify-center">
                                                @if ($p['photo_url'])
                                                    <img src="{{ $p['photo_url'] }}" alt="{{ $p['name'] }}" class="h-full w-full object-cover rounded-full" loading="lazy">
                                                @else
                                                    <span class="flex h-full w-full items-center justify-center rounded-full bg-slate-800 text-white text-base sm:text-xl font-extrabold">{{ $p['initial'] }}</span>
                                                @endif
                                            </div>
                                            <div class="mt-2 min-w-0">
                                                <p class="text-xs sm:text-sm font-bold text-slate-900 truncate" title="{{ $p['name'] }}">{{ $p['name'] }}</p>
                                                <p class="text-[10px] sm:text-[11px] text-slate-500 truncate">{{ $p['team'] ?: '—' }}</p>
                                            </div>
                                            <p class="mt-1.5 text-xl sm:text-3xl font-black text-slate-900 leading-none">{{ $p['main'] }}</p>
                                            <p class="text-[10px] sm:text-[11px] font-semibold text-slate-500 mt-1">{{ $tab['unit'] }}</p>
                                            <p class="mt-1 text-[10px] sm:text-xs text-slate-600 font-medium">{{ $p['sub'] }}</p>
                                            <div x-show="d" x-cloak x-transition class="mt-2 text-[10px] text-slate-500 font-semibold">Tap to close details</div>
                                        </div>
                                        <div x-show="d" x-cloak x-transition class="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-2 space-y-1 text-left">
                                            @foreach ($p['detail'] as $label => $value)
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-semibold text-slate-500">{{ $label }}</span>
                                                    <span class="text-[11px] font-bold text-slate-900 tabular-nums">{{ $value }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if (! empty($visibleList))
                            <div class="rounded-xl border border-slate-200 divide-y divide-slate-100 overflow-hidden">
                                @foreach ($visibleList as $row)
                                    <div x-data="{ d: false }">
                                        <button type="button" x-on:click="d = !d"
                                                class="w-full flex items-center gap-2.5 sm:gap-3 px-3 sm:px-4 py-3 text-left hover:bg-slate-50 transition">
                                            <span class="w-6 text-center text-sm font-extrabold text-slate-400 tabular-nums">{{ $row['rank'] }}</span>
                                            <span class="h-9 w-9 sm:h-10 sm:w-10 rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-slate-100 border border-slate-200">
                                                @if ($row['photo_url'])
                                                    <img src="{{ $row['photo_url'] }}" alt="{{ $row['name'] }}" class="h-full w-full object-cover" loading="lazy">
                                                @else
                                                    <span class="text-sm font-extrabold text-slate-600">{{ $row['initial'] }}</span>
                                                @endif
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-bold text-slate-900 truncate">{{ $row['name'] }}</span>
                                                <span class="block text-[11px] text-slate-500 truncate">{{ $row['team'] ?: '—' }}</span>
                                            </span>
                                            <span class="text-right shrink-0">
                                                <span class="block text-base sm:text-lg font-black text-slate-900 leading-none tabular-nums">{{ $row['main'] }}</span>
                                                <span class="block text-[10px] sm:text-[11px] text-slate-500 mt-0.5 whitespace-nowrap">{{ $row['sub'] }}</span>
                                            </span>
                                            <x-cw-icon name="chevron-down" class="h-4 w-4 text-slate-400 shrink-0 transition-transform" x-bind:class="d ? 'rotate-180' : ''" />
                                        </button>
                                        <div x-show="d" x-cloak x-transition class="px-3 sm:px-4 pb-3 bg-slate-50/70">
                                            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                                @foreach ($row['detail'] as $label => $value)
                                                    <div class="rounded-lg bg-white border border-slate-200 px-2.5 py-2">
                                                        <dt class="text-[10px] uppercase tracking-wide font-semibold text-slate-400">{{ $label }}</dt>
                                                        <dd class="text-sm font-bold text-slate-900 tabular-nums">{{ $value }}</dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        </div>
                                    </div>
                                @endforeach

                                @if ($hiddenCount > 0)
                                    <div x-show="! showAll['{{ $key }}']" class="px-4 py-3 text-center bg-slate-50">
                                        <button type="button" x-on:click="showAll['{{ $key }}'] = true"
                                                class="text-xs sm:text-sm font-bold text-amber-700 hover:text-amber-800">
                                            Show All ({{ $total }} players)
                                        </button>
                                    </div>
                                    <div x-show="showAll['{{ $key }}']" x-cloak>
                                        @foreach (array_slice($listRows, 10) as $row)
                                            <div class="border-t border-slate-100" x-data="{ d: false }">
                                                <button type="button" x-on:click="d = !d"
                                                        class="w-full flex items-center gap-2.5 sm:gap-3 px-3 sm:px-4 py-3 text-left hover:bg-slate-50 transition">
                                                    <span class="w-6 text-center text-sm font-extrabold text-slate-400 tabular-nums">{{ $row['rank'] }}</span>
                                                    <span class="h-9 w-9 sm:h-10 sm:w-10 rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-slate-100 border border-slate-200">
                                                        @if ($row['photo_url'])
                                                            <img src="{{ $row['photo_url'] }}" alt="{{ $row['name'] }}" class="h-full w-full object-cover" loading="lazy">
                                                        @else
                                                            <span class="text-sm font-extrabold text-slate-600">{{ $row['initial'] }}</span>
                                                        @endif
                                                    </span>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block text-sm font-bold text-slate-900 truncate">{{ $row['name'] }}</span>
                                                        <span class="block text-[11px] text-slate-500 truncate">{{ $row['team'] ?: '—' }}</span>
                                                    </span>
                                                    <span class="text-right shrink-0">
                                                        <span class="block text-base sm:text-lg font-black text-slate-900 leading-none tabular-nums">{{ $row['main'] }}</span>
                                                        <span class="block text-[10px] sm:text-[11px] text-slate-500 mt-0.5 whitespace-nowrap">{{ $row['sub'] }}</span>
                                                    </span>
                                                    <x-cw-icon name="chevron-down" class="h-4 w-4 text-slate-400 shrink-0 transition-transform" x-bind:class="d ? 'rotate-180' : ''" />
                                                </button>
                                                <div x-show="d" x-cloak x-transition class="px-3 sm:px-4 pb-3 bg-slate-50/70">
                                                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                                        @foreach ($row['detail'] as $label => $value)
                                                            <div class="rounded-lg bg-white border border-slate-200 px-2.5 py-2">
                                                                <dt class="text-[10px] uppercase tracking-wide font-semibold text-slate-400">{{ $label }}</dt>
                                                                <dd class="text-sm font-bold text-slate-900 tabular-nums">{{ $value }}</dd>
                                                            </div>
                                                        @endforeach
                                                    </dl>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        <p class="text-[11px] text-slate-500 text-center">
                            Tap a player to see full {{ strtolower($tab['label']) }} details.
                            @if ($hiddenCount > 0)
                                Showing top 10 of {{ $total }} players.
                            @endif
                        </p>
                    @endif
                </div>
            @endforeach
        @endif
    </div>
</div>
