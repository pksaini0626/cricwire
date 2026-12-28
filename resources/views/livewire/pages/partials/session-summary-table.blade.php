@if(\App\Helpers\SystemSetting::isMarketRatesEnabled() && !empty($sessionSummary))
    @php
        $activeInning = $sessionSummary['active_inning'] ?? 1;
        $inng1 = $sessionSummary['innings_1'] ?? null;
        $inng2 = $sessionSummary['innings_2'] ?? null;
    @endphp

    <div class="space-y-3" x-data="{ openInning: {{ $activeInning === 2 ? 2 : 1 }} }">
        <div class="flex items-center justify-between pb-1">
            <h3 class="text-xs font-bold text-amber-700 uppercase tracking-wider flex items-center gap-1.5">
                <x-cw-icon name="poll" class="w-3.5 h-3.5" />
                <span>Session Summary</span>
            </h3>
            <span class="text-[10px] text-slate-600 font-mono">Rates &amp; Pass/Fail</span>
        </div>

        @foreach([1 => $inng1, 2 => $inng2] as $inngNo => $inng)
            @continue(empty($inng['rows']))
            @if($inngNo === 2 && !($activeInning >= 2 || !empty($match['team_b_scores']) || ($inng['is_completed'] ?? false)))
                @continue
            @endif
            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm transition-all">
                <button
                    type="button"
                    @click="openInning = (openInning === {{ $inngNo }} ? null : {{ $inngNo }})"
                    class="w-full flex items-center justify-between p-3.5 bg-white hover:bg-slate-50 transition text-left"
                >
                    <div class="flex items-center space-x-2.5">
                        <div class="w-6 h-6 rounded-full overflow-hidden bg-slate-50 border border-slate-200 flex items-center justify-center shrink-0">
                            @if(!empty($inng['team_logo']))
                                <img src="{{ $inng['team_logo'] }}" alt="{{ $inng['team_name'] }}" class="w-full h-full object-cover" onerror="this.style.display='none'">
                            @else
                                <span class="text-[10px] font-bold text-amber-700">{{ $inngNo }}</span>
                            @endif
                        </div>
                        <span class="text-xs font-bold text-slate-900 tracking-wide">
                            {{ $inngNo === 1 ? '1st' : '2nd' }} Innings - <span class="text-amber-700">{{ $inng['team_name'] }}</span>
                        </span>
                        @if($activeInning === $inngNo && !($inng['is_completed'] ?? false))
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                        @endif
                    </div>
                    <div class="flex items-center space-x-2">
                        <x-cw-icon name="chevron-down" class="w-4 h-4 text-slate-500 transition-transform duration-200" x-bind:class="{ 'rotate-180': openInning === {{ $inngNo }} }" />
                    </div>
                </button>

                <div x-show="openInning === {{ $inngNo }}" x-collapse>
                    <div class="overflow-x-auto border-t border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="bg-slate-50 text-slate-600 text-[10px] uppercase font-semibold border-b border-slate-200">
                                    <th class="py-2.5 px-3">Over</th>
                                    <th class="py-2.5 px-3 text-center">Session Rate</th>
                                    <th class="py-2.5 px-3 text-center">Score</th>
                                    <th class="py-2.5 px-3 text-right">Match Odds</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 font-mono">
                                @forelse($inng['rows'] as $r)
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="py-2.5 px-3 font-bold text-slate-900">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-amber-700">{{ $r['over'] }}</span>
                                                <span class="text-[10px] text-slate-500 font-sans font-normal">ov</span>
                                            </div>
                                        </td>

                                        <td class="py-2.5 px-3 text-center">
                                            <div class="inline-flex flex-col items-center">
                                                <span class="font-bold text-slate-900 text-xs">
                                                    {{ $r['rate_display'] ?? '-' }}
                                                </span>
                                                @if(!empty($r['lowest']) || !empty($r['highest']))
                                                    <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[9px] font-sans font-medium bg-slate-50 text-slate-600 border border-slate-200">
                                                        L: <strong class="text-rose-700">{{ $r['lowest'] ?? '-' }}</strong> | H: <strong class="text-emerald-700">{{ $r['highest'] ?? '-' }}</strong>
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="py-2.5 px-3 text-center">
                                            <div class="inline-flex items-center gap-1.5">
                                                <span class="font-bold text-slate-700">
                                                    {{ $r['score'] ?? '-' }}
                                                </span>
                                                @if($r['passed'] === true)
                                                    <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-100 text-emerald-700" title="Session Passed (Yes)">
                                                        <x-cw-icon name="check" class="w-2.5 h-2.5" />
                                                    </span>
                                                @elseif($r['passed'] === false)
                                                    <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-rose-100 text-rose-700" title="Session Failed (No)">
                                                        <x-cw-icon name="x" class="w-2.5 h-2.5" />
                                                    </span>
                                                @else
                                                    <span class="text-slate-500 text-xs">-</span>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="py-2.5 px-3 text-right">
                                            <span class="text-slate-600 font-medium text-[11px]">
                                                {{ $r['match_odds'] ?? '-' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-3 px-3 text-center text-slate-600 text-xs font-sans">
                                            No session data for {{ $inngNo === 1 ? '1st' : '2nd' }} Innings yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
