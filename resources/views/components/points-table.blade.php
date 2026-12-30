@props([
    'tabs' => [],
    'form' => [],
    'summary' => null,
    'warnings' => [],
    'title' => 'Points Table',
    'subtitle' => 'Updated automatically when a match is completed. ICC all-out rule applied to NRR.',
    'emptyMessage' => 'No teams added yet. Standings will appear once teams join.',
])

@php
    $tabs = array_values($tabs);
    $firstKey = $tabs[0]['key'] ?? 'overall';
    $formBadge = [
        'W' => 'bg-emerald-600 text-white',
        'L' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200',
        'T' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200',
        'NR' => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200',
    ];
    $formTitle = ['W' => 'Won', 'L' => 'Lost', 'T' => 'Tie', 'NR' => 'No result'];
@endphp

<div x-data="{ tab: '{{ $firstKey }}' }" {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">{{ $title }}</h2>
            @if ($subtitle)
                <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @if ($summary)
        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <p class="text-[11px] uppercase tracking-wide text-slate-500 font-semibold">Teams</p>
                <p class="text-lg font-bold text-slate-900 tabular-nums leading-tight">{{ (int) ($summary['teams'] ?? 0) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <p class="text-[11px] uppercase tracking-wide text-slate-500 font-semibold">Matches done</p>
                <p class="text-lg font-bold text-slate-900 tabular-nums leading-tight">{{ (int) ($summary['completed'] ?? 0) }}<span class="text-sm font-medium text-slate-500"> / {{ (int) ($summary['total'] ?? 0) }}</span></p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <p class="text-[11px] uppercase tracking-wide text-slate-500 font-semibold">Remaining</p>
                <p class="text-lg font-bold text-slate-900 tabular-nums leading-tight">{{ (int) ($summary['remaining'] ?? 0) }}</p>
            </div>
        </div>
    @endif

    @foreach ($warnings as $warning)
        <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
            <span>{{ $warning }}</span>
        </div>
    @endforeach

    @if (empty($tabs) || collect($tabs)->every(fn ($t) => count($t['teams'] ?? []) === 0))
        <div class="rounded-xl bg-slate-50 border border-slate-200 p-6 text-center text-sm text-slate-600">
            {{ $emptyMessage }}
        </div>
    @else
        @if (count($tabs) > 1)
            <div class="flex flex-wrap gap-1.5 border-b border-slate-200 pb-2">
                @foreach ($tabs as $tab)
                    <button type="button" @click="tab = '{{ $tab['key'] }}'"
                        :class="tab === '{{ $tab['key'] }}' ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                        {{ $tab['title'] ?? 'Overall' }}
                    </button>
                @endforeach
            </div>
        @endif

        @foreach ($tabs as $tab)
            @php
                $teams = collect($tab['teams'] ?? [])->values();
                $qualify = (int) ($tab['qualify'] ?? 0);
            @endphp
            <div x-show="tab === '{{ $tab['key'] }}'" @if (count($tabs) > 1) x-cloak @endif class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    @if (count($tabs) > 1 || ! empty($tab['title']))
                        <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">{{ $tab['title'] ?? 'Overall' }}</h3>
                    @else
                        <span></span>
                    @endif
                    @if ($qualify > 0 && $teams->isNotEmpty())
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Top {{ $qualify }} qualify
                        </span>
                    @endif
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-xs">
                    <table class="min-w-full text-sm border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-200">
                                <th class="px-2 sm:px-3 py-2.5 text-left font-semibold w-10">#</th>
                                <th class="px-2 sm:px-3 py-2.5 text-left font-semibold">Team</th>
                                <th class="px-2 py-2.5 text-center font-semibold" title="Played">P</th>
                                <th class="px-2 py-2.5 text-center font-semibold" title="Won">W</th>
                                <th class="px-2 py-2.5 text-center font-semibold" title="Lost">L</th>
                                <th class="px-2 py-2.5 text-center font-semibold hidden sm:table-cell" title="Tie">T</th>
                                <th class="px-2 py-2.5 text-center font-semibold hidden sm:table-cell" title="No result">NR</th>
                                <th class="px-2 sm:px-3 py-2.5 text-center font-semibold">Pts</th>
                                <th class="px-2 sm:px-3 py-2.5 text-right font-semibold">NRR</th>
                                <th class="px-2 sm:px-3 py-2.5 text-left font-semibold hidden md:table-cell">Form</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-100">
                            @forelse ($teams as $idx => $team)
                                @php
                                    $rank = $idx + 1;
                                    $inZone = $qualify > 0 && $rank <= $qualify;
                                    $played = (int) ($team->pivot->matches_played ?? 0);
                                    $wins = (int) ($team->pivot->wins ?? 0);
                                    $losses = (int) ($team->pivot->losses ?? 0);
                                    $ties = (int) ($team->pivot->ties ?? 0);
                                    $noResults = (int) ($team->pivot->no_results ?? 0);
                                    $points = (int) ($team->pivot->points ?? 0);
                                    $nrr = (float) ($team->pivot->net_run_rate ?? 0);
                                    $nrrText = \App\Services\LocalCricketNrrService::formatNrr($nrr);
                                    $nrrClass = $nrr > 0 ? 'text-emerald-700' : ($nrr < 0 ? 'text-rose-600' : 'text-slate-500');
                                    $teamForm = $form[$team->id] ?? [];
                                    $initials = strtoupper(mb_substr(preg_replace('/\s+/', '', (string) $team->name), 0, 2));
                                @endphp
                                <tr class="transition {{ $inZone ? 'bg-emerald-50/50 hover:bg-emerald-50' : 'hover:bg-slate-50' }}">
                                    <td class="relative px-2 sm:px-3 py-2.5 align-middle">
                                        @if ($inZone)
                                            <span class="absolute left-0 top-0 bottom-0 w-1 bg-emerald-500"></span>
                                        @endif
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold tabular-nums {{ $inZone ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $rank }}</span>
                                    </td>
                                    <td class="px-2 sm:px-3 py-2.5">
                                        <div class="flex items-center gap-2 min-w-0">
                                            @if (! empty($team->logo_path))
                                                <img src="{{ asset('storage/'.ltrim($team->logo_path, '/')) }}" alt="" class="w-7 h-7 rounded-full object-cover border border-slate-200 shrink-0" loading="lazy">
                                            @else
                                                <span class="w-7 h-7 rounded-full bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-600 inline-flex items-center justify-center shrink-0">{{ $initials }}</span>
                                            @endif
                                            <span class="font-semibold text-slate-900 truncate">{{ $team->name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-2 py-2.5 text-center text-slate-700 tabular-nums">{{ $played }}</td>
                                    <td class="px-2 py-2.5 text-center tabular-nums {{ $wins > 0 ? 'text-slate-900 font-semibold' : 'text-slate-500' }}">{{ $wins }}</td>
                                    <td class="px-2 py-2.5 text-center text-slate-600 tabular-nums">{{ $losses }}</td>
                                    <td class="px-2 py-2.5 text-center text-slate-600 tabular-nums hidden sm:table-cell">{{ $ties }}</td>
                                    <td class="px-2 py-2.5 text-center text-slate-600 tabular-nums hidden sm:table-cell">{{ $noResults }}</td>
                                    <td class="px-2 sm:px-3 py-2.5 text-center font-bold text-slate-900 tabular-nums text-[15px]">{{ $points }}</td>
                                    <td class="px-2 sm:px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap {{ $nrrClass }}">{{ $nrrText }}</td>
                                    <td class="px-2 sm:px-3 py-2.5 hidden md:table-cell">
                                        @if (! empty($teamForm))
                                            <div class="flex items-center gap-1">
                                                @foreach ($teamForm as $result)
                                                    <span title="{{ $formTitle[$result] ?? $result }}" class="w-5 h-5 rounded-full text-[10px] font-bold inline-flex items-center justify-center {{ $formBadge[$result] ?? $formBadge['NR'] }}">{{ $result }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-3 py-5 text-center text-xs text-slate-500">No teams assigned here yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-slate-500 pt-1">
            <span class="inline-flex items-center gap-1.5"><span class="w-1 h-3.5 rounded-full bg-emerald-500"></span> Qualify zone</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded-full bg-emerald-600 text-white text-[9px] font-bold inline-flex items-center justify-center">W</span> Won</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded-full bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200 text-[9px] font-bold inline-flex items-center justify-center">L</span> Lost</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded-full bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200 text-[9px] font-bold inline-flex items-center justify-center">T</span> Tie</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-4 h-4 rounded-full bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 text-[8px] font-bold inline-flex items-center justify-center">NR</span> No result</span>
            <span>Form shows the last 5 results, latest first. P = played, Pts = points.</span>
        </div>
    @endif
</div>
