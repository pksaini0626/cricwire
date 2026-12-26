@props([
    'user' => null,
    'team' => null,
    'nextMatch' => null,
    'pendingChallengeCount' => 0,
])

<section class="cricket-card">
    <div class="cricket-card-head">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight">My Cricket</h2>
        @if($user && $team)
            <a href="{{ route('local-cricket.teams.show', ['slug' => $team->slug]) }}" wire:navigate class="text-xs font-semibold text-brand-navy hover:underline">
                View Team
            </a>
        @endif
    </div>
    <div class="cricket-card-body space-y-3">
        @if(!$user)
            <p class="text-xs text-slate-600 leading-relaxed">
                Build your local squad, challenge nearby teams, and score ball-by-ball live.
            </p>
            <a
                href="{{ route('local-cricket.intent', ['intent' => 'create_team']) }}"
                class="w-full inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2.5 px-4 transition"
            >
                Create Team
            </a>
            <div class="flex items-center justify-center gap-3 text-xs text-slate-600">
                <a href="{{ route('google.redirect') }}" class="font-semibold text-brand-navy hover:underline">Login</a>
                <span class="text-slate-300">|</span>
                <a href="{{ route('local-cricket.intent', ['intent' => 'join_team']) }}" class="font-semibold text-brand-navy hover:underline">Join</a>
            </div>
        @else
            @if($team)
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">My Team</div>
                        <div class="text-sm font-bold text-brand-navy truncate">{{ $team->name }}</div>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-bold">
                        {{ $pendingChallengeCount }} pending
                    </span>
                </div>

                @if($nextMatch)
                    <a href="{{ $nextMatch->canonicalUrl() }}" wire:navigate class="block rounded-xl bg-white hover:bg-slate-50 border border-slate-200 p-3 transition">
                        <div class="text-[11px] font-semibold text-slate-500">Next Match</div>
                        <div class="text-xs font-bold text-brand-navy mt-0.5 truncate">
                            {{ $nextMatch->teamA?->name ?? 'Team A' }} vs {{ $nextMatch->teamB?->name ?? 'Team B' }}
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            {{ $nextMatch->starts_at ? $nextMatch->starts_at->format('D, d M · h:i A') : 'Schedule TBA' }}
                        </div>
                    </a>
                @else
                    <a href="{{ route('local-cricket.challenges.create') }}" wire:navigate class="w-full inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2 px-3 transition">
                        Create Challenge
                    </a>
                @endif
            @else
                <p class="text-xs text-slate-600 leading-relaxed">
                    You haven&apos;t joined a team yet. Start one or join a squad in your city.
                </p>
                <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="w-full inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2.5 px-4 transition">
                    Create Team
                </a>
            @endif
        @endif
    </div>
</section>
