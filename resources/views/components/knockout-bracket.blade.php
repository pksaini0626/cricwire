@props(['bracket' => []])

@php
    $rounds = $bracket['rounds'] ?? [];
    $champion = $bracket['champion'] ?? null;
@endphp

@if(!empty($rounds))
    <div class="space-y-4">
        @if($champion)
            <div class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2">
                <svg class="h-4 w-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8M12 17v4M7 4h10v4a5 5 0 01-10 0V4zM17 5h3v2a3 3 0 01-3 3M7 5H4v2a3 3 0 003 3"/></svg>
                <span class="text-sm text-amber-900">Champion: <strong>{{ $champion }}</strong></span>
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-{{ min(3, max(1, count($rounds))) }}">
            @foreach($rounds as $round)
                <div class="space-y-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $round['title'] }}</h3>
                    <div class="space-y-2">
                        @foreach($round['matches'] as $match)
                            <a href="{{ $match['url'] }}" class="block rounded-xl border border-slate-200 bg-white p-3 shadow-xs hover:border-emerald-300 hover:shadow-sm transition">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-semibold text-slate-500">{{ $match['label'] }}</span>
                                    @if($match['is_live'])
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700"><span class="h-1.5 w-1.5 rounded-full bg-rose-500 animate-pulse"></span>Live</span>
                                    @elseif($match['is_done'])
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Completed</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Upcoming</span>
                                    @endif
                                </div>
                                <div class="space-y-1">
                                    @foreach(['a', 'b'] as $side)
                                        @php
                                            $name = $match['team_' . $side . '_name'] ?? null;
                                            $source = $match['team_' . $side . '_source'] ?? 'TBD';
                                            $isWinner = ($match['winner_side'] ?? null) === $side;
                                        @endphp
                                        <div class="flex items-center justify-between text-sm {{ $isWinner ? 'font-semibold text-emerald-700' : 'text-slate-800' }}">
                                            <span class="truncate">{{ $name ?: $source }}</span>
                                            @if($isWinner)
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                @if($match['is_done'] && $match['result_text'])
                                    <p class="mt-2 text-[11px] text-slate-500 truncate">{{ $match['result_text'] }}</p>
                                @elseif($match['scheduled_at'])
                                    <p class="mt-2 text-[11px] text-slate-500">{{ $match['scheduled_at']->format('d M, h:i A') }}</p>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    <p class="text-sm text-slate-500">Knockout bracket has not been generated yet.</p>
@endif
