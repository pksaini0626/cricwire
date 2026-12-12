@props([
    'players' => [],
    'type' => 'batting', // batting | bowling
])

@php
    $isBatting = $type === 'batting';
    $headers = $isBatting
        ? ['Batter', 'R', 'B', '4s', '6s', 'SR']
        : ['Bowler', 'O', 'M', 'R', 'W', 'ER'];
@endphp

@if(!empty($players))
    <x-data-table :headers="$headers">
        @foreach($players as $player)
            <tr class="hover:bg-[var(--cp-panel)]/40 transition-colors">
                <td class="px-3 py-2 font-medium text-[var(--cp-text)] whitespace-nowrap">
                    {{ $player['name'] ?? $player['player'] ?? '-' }}
                    @if(!empty($player['on_strike']))
                        <span class="text-[var(--cp-accent)] ml-1" aria-label="On strike">*</span>
                    @endif
                </td>
                @if($isBatting)
                    <td class="px-3 py-2 font-mono font-semibold">{{ $player['runs'] ?? 0 }}</td>
                    <td class="px-3 py-2 font-mono text-[var(--cp-muted)]">{{ $player['balls'] ?? 0 }}</td>
                    <td class="px-3 py-2 font-mono text-[var(--cp-muted)]">{{ $player['fours'] ?? 0 }}</td>
                    <td class="px-3 py-2 font-mono text-[var(--cp-muted)]">{{ $player['sixes'] ?? 0 }}</td>
                    <td class="px-3 py-2 font-mono text-[var(--cp-muted)]">{{ $player['strike_rate'] ?? $player['sr'] ?? '-' }}</td>
                @else
                    <td class="px-3 py-2 font-mono">{{ $player['overs'] ?? 0 }}</td>
                    <td class="px-3 py-2 font-mono text-[var(--cp-muted)]">{{ $player['maidens'] ?? 0 }}</td>
                    <td class="px-3 py-2 font-mono text-[var(--cp-muted)]">{{ $player['runs'] ?? 0 }}</td>
                    <td class="px-3 py-2 font-mono font-semibold text-[var(--cp-accent)]">{{ $player['wickets'] ?? 0 }}</td>
                    <td class="px-3 py-2 font-mono text-[var(--cp-muted)]">{{ $player['economy'] ?? $player['er'] ?? '-' }}</td>
                @endif
            </tr>
        @endforeach
    </x-data-table>
@endif
