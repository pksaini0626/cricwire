@props([
    'user' => null,
    'team' => null,
    'nextMatch' => null,
    'pendingChallengeCount' => 0,
])

<section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight">My Cricket</h2>
        @if($user && $team)
            <a href="{{ filled($team->slug) ? route('local-cricket.teams.show', ['slug' => $team->slug]) : route('local-cricket.teams.index') }}" wire:navigate class="text-xs font-semibold text-brand-navy hover:text-amber-600 transition-colors">
                View Team
            </a>
        @endif
    </div>
    <div class="p-4 space-y-3">
        @if(!$user)
            <p class="text-xs text-slate-600 leading-relaxed">
                Build your local squad, challenge nearby teams, and score ball-by-ball live.
            </p>
            <a
                href="{{ route('local-cricket.intent', ['intent' => 'create_team']) }}"
                class="w-full inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2.5 px-4 shadow-xs transition"
            >
                Create Team
            </a>
            <div class="flex items-center justify-center gap-3 pt-0.5 text-xs text-slate-600">
                <a href="{{ route('google.redirect') }}" class="font-semibold text-brand-navy hover:text-amber-600 hover:underline transition-colors">Login</a>
                <span class="text-slate-300">|</span>
                <a href="{{ route('local-cricket.intent', ['intent' => 'join_team']) }}" class="font-semibold text-brand-navy hover:text-amber-600 hover:underline transition-colors">Join</a>
            </div>
        @else
            @if($team)
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">My Team</div>
                        <div class="text-sm font-bold text-brand-navy truncate mt-0.5">{{ $team->name }}</div>
                    </div>
                    <span class="shrink-0 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-bold">
                        {{ $pendingChallengeCount }} pending
                    </span>
                </div>

                @if($nextMatch)
                    <a href="{{ $nextMatch->canonicalUrl() }}" wire:navigate class="block rounded-xl bg-white hover:bg-slate-50 border border-slate-200 hover:border-amber-400/60 p-3 transition shadow-2xs">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Next Match</div>
                        <div class="text-xs font-bold text-brand-navy mt-1 truncate">
                            {{ $nextMatch->teamA?->name ?? 'Team A' }} vs {{ $nextMatch->teamB?->name ?? 'Team B' }}
                        </div>
                        <div class="text-[11px] text-slate-500 mt-1">
                            {{ $nextMatch->starts_at ? $nextMatch->starts_at->format('D, d M · h:i A') : 'Schedule TBA' }}
                        </div>
                    </a>
                @else
                    <a href="{{ route('local-cricket.challenges.create') }}" wire:navigate class="w-full inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2.5 px-4 shadow-xs transition">
                        Create Challenge
                    </a>
                @endif
            @else
                <p class="text-xs text-slate-600 leading-relaxed">
                    You haven&apos;t joined a team yet. Start one or join a squad in your city.
                </p>
                <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="w-full inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2.5 px-4 shadow-xs transition">
                    Create Team
                </a>
            @endif
        @endif
    </div>
</section>
