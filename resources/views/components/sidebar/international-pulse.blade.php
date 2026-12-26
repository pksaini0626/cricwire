@props([
    'nextIndiaMatch' => null,
    'rankings' => [],
])

<section class="cricket-card" x-data="{ tab: 't20' }">
    <div class="cricket-card-head">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight">International Pulse</h2>
        <a href="{{ route('rankings') }}" wire:navigate class="shrink-0 text-xs font-semibold text-brand-navy hover:underline">
            View All
        </a>
    </div>
    <div class="cricket-card-body space-y-3">
        @if($nextIndiaMatch)
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Next India Match</div>
                <div class="text-xs font-bold text-brand-navy mt-0.5 truncate">{{ $nextIndiaMatch['title'] ?? 'India Match' }}</div>
                @if(!empty($nextIndiaMatch['countdown']))
                    <div class="text-[11px] font-semibold text-amber-700 mt-1">{{ $nextIndiaMatch['countdown'] }}</div>
                @endif
            </div>
        @endif

        <div class="flex items-center gap-1 rounded-lg bg-slate-100 p-1">
            <button type="button" @click="tab = 't20'" :class="tab === 't20' ? 'bg-white text-brand-navy shadow-xs' : 'text-slate-600'" class="flex-1 rounded-md py-1 text-[11px] font-bold transition">T20I</button>
            <button type="button" @click="tab = 'odi'" :class="tab === 'odi' ? 'bg-white text-brand-navy shadow-xs' : 'text-slate-600'" class="flex-1 rounded-md py-1 text-[11px] font-bold transition">ODI</button>
            <button type="button" @click="tab = 'test'" :class="tab === 'test' ? 'bg-white text-brand-navy shadow-xs' : 'text-slate-600'" class="flex-1 rounded-md py-1 text-[11px] font-bold transition">Test</button>
        </div>

        @foreach(['t20', 'odi', 'test'] as $fmt)
            <div x-show="tab === '{{ $fmt }}'" @if($fmt !== 't20') x-cloak @endif class="space-y-1.5">
                @forelse(($rankings[$fmt] ?? collect())->take(5) as $idx => $row)
                    <div class="flex items-center justify-between gap-2 text-xs py-1 border-b border-slate-100 last:border-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-4 text-[11px] font-bold text-slate-400">{{ $idx + 1 }}</span>
                            <span class="font-semibold text-brand-navy truncate">{{ $row['name'] ?? ($row->team_name ?? ($row->name ?? 'Team')) }}</span>
                        </div>
                        <span class="text-[11px] font-bold text-slate-600 shrink-0">{{ $row['rating'] ?? ($row->rating ?? '-') }}</span>
                    </div>
                @empty
                    <p class="text-[11px] text-slate-500 text-center py-2">Rankings updating soon.</p>
                @endforelse
            </div>
        @endforeach
    </div>
</section>
