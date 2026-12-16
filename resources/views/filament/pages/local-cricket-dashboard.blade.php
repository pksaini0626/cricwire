<x-filament-panels::page>
    @php
        $stats = $this->getStats();
        $upcomingMatches = $this->getUpcomingMatches();
        $upcomingTournaments = $this->getUpcomingTournaments();
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <x-filament::section>
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Teams</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_teams']) }}</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Organisers</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_organisers']) }}</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Players</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_players']) }}</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">States Covered</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['states_covered']) }}</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Cities Covered</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['cities_covered']) }}</div>
        </x-filament::section>

        <x-filament::section class="{{ $stats['pending_reports'] > 0 ? 'ring-2 ring-amber-500/70' : '' }}">
            <div class="text-xs font-medium {{ $stats['pending_reports'] > 0 ? 'text-amber-500' : 'text-gray-500 dark:text-gray-400' }}">
                Pending Fraud Reports
            </div>
            <div class="mt-1 text-2xl font-bold {{ $stats['pending_reports'] > 0 ? 'text-rose-500' : 'text-gray-900 dark:text-white' }}">
                {{ number_format($stats['pending_reports']) }}
            </div>
        </x-filament::section>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6">
        <x-filament::section>
            <x-slot name="heading">Upcoming Matches</x-slot>

            @if($upcomingMatches->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">No upcoming local matches scheduled.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 dark:border-gray-700 text-xs uppercase text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="py-2 pr-4">Match</th>
                                <th class="py-2 pr-4">Tournament</th>
                                <th class="py-2 pr-4">Ground / City</th>
                                <th class="py-2 pr-4">Type</th>
                                <th class="py-2 pr-4">Scorer(s)</th>
                                <th class="py-2 pr-4">Date</th>
                                <th class="py-2">Link</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($upcomingMatches as $match)
                                <tr>
                                    <td class="py-2.5 pr-4 font-medium text-gray-900 dark:text-white">
                                        {{ $match->teamA?->name ?? 'Team A' }} vs {{ $match->teamB?->name ?? 'Team B' }}
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ $match->tournament?->name ?? 'Normal 1v1' }}
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ trim(($match->ground_name ?? '') . ($match->ground_city ? ', ' . $match->ground_city : ''), ', ') ?: '—' }}
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ is_object($match->match_type) ? $match->match_type->value : $match->match_type }}
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ $match->scorers->map(fn ($s) => $s->user?->name)->filter()->implode(', ') ?: 'Unassigned' }}
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ $match->scheduled_at?->format('d M Y, H:i') ?? 'TBD' }}
                                    </td>
                                    <td class="py-2.5">
                                        <a href="{{ route('local-cricket.matches.show', $match->id) }}" target="_blank" class="text-primary-600 hover:underline text-xs font-medium">
                                            View →
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Upcoming Tournaments</x-slot>

            @if($upcomingTournaments->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">No upcoming local tournaments.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 dark:border-gray-700 text-xs uppercase text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="py-2 pr-4">Tournament</th>
                                <th class="py-2 pr-4">Main Organiser</th>
                                <th class="py-2 pr-4">City / State</th>
                                <th class="py-2 pr-4">Match / Ball Type</th>
                                <th class="py-2 pr-4">Teams</th>
                                <th class="py-2 pr-4">Start Date</th>
                                <th class="py-2">Link</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($upcomingTournaments as $tournament)
                                <tr>
                                    <td class="py-2.5 pr-4 font-medium text-gray-900 dark:text-white">
                                        {{ $tournament->name }}
                                    </td>
                                    <td class="py-2.5 pr-4">
                                        <span class="text-gray-700 dark:text-gray-300">{{ $tournament->organizer?->name ?? 'Unknown' }}</span>
                                        @if($tournament->organizer?->isLocalBlocked())
                                            <span class="ml-1 inline-flex items-center rounded bg-rose-500/20 px-1.5 py-0.5 text-[10px] font-semibold text-rose-400">Blocked</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ trim(($tournament->city ?? '') . ', ' . ($tournament->state ?? ''), ', ') ?: '—' }}
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ is_object($tournament->match_type) ? $tournament->match_type->value : $tournament->match_type }} / {{ $tournament->ball_type ?? '—' }}
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ $tournament->teams_count }}
                                    </td>
                                    <td class="py-2.5 pr-4 text-gray-600 dark:text-gray-300">
                                        {{ $tournament->start_date?->format('d M Y') ?? 'TBD' }}
                                    </td>
                                    <td class="py-2.5">
                                        <a href="{{ route('local-cricket.tournaments.show', $tournament->slug) }}" target="_blank" class="text-primary-600 hover:underline text-xs font-medium">
                                            View →
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
