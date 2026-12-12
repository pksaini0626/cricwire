@props([
    'data' => ['available' => false],
    'teams' => ['Team A', 'Team B'],
])

@php
    $available = !empty($data['available']);
    $teamA = $teams[0] ?? 'Team A';
    $teamB = $teams[1] ?? 'Team B';
    $probA = (int) ($data['home'] ?? $data['team_a'] ?? 50);
    $probB = (int) ($data['away'] ?? $data['team_b'] ?? (100 - $probA));
@endphp

@if($available)
    <x-section-card padding="p-3.5" aria-label="Win probability">
        <div class="flex items-center justify-between text-xs font-semibold mb-2">
            <span class="text-[var(--cp-accent)]">{{ $teamA }} {{ $probA }}%</span>
            <span class="text-[var(--cp-muted)] uppercase tracking-wider text-xs">Win Probability</span>
            <span class="text-cyan-400">{{ $probB }}% {{ $teamB }}</span>
        </div>
        <div class="w-full h-2.5 rounded-full bg-[var(--cp-surface)] overflow-hidden flex border border-[var(--cp-line)]" role="progressbar" aria-valuenow="{{ $probA }}" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full bg-[var(--cp-accent)] transition-all duration-300" style="width: {{ $probA }}%"></div>
            <div class="h-full bg-cyan-400 transition-all duration-300" style="width: {{ $probB }}%"></div>
        </div>
    </x-section-card>
@endif
