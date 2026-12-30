@props(['tournament' => null])

@php
    $routeName = request()->route()?->getName();
    $user = auth()->user();
    $isOrganizer = $user && ($user->hasRole('organizer') || $user->organizerProfile);
@endphp

@if($isOrganizer)
    <div class="bg-[#111c2d] text-slate-100 rounded-2xl p-2 sm:p-2.5 mb-5 shadow-sm overflow-x-auto">
        <nav class="flex items-center gap-1.5 min-w-max">
            <a href="{{ route('local-cricket.organizer.dashboard') }}"
                class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $routeName === 'local-cricket.organizer.dashboard' ? 'bg-amber-500 text-slate-950' : 'text-slate-200 hover:bg-white/10' }}">
                Dashboard
            </a>
            <a href="{{ route('local-cricket.my-tournaments') }}"
                class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $routeName === 'local-cricket.my-tournaments' ? 'bg-amber-500 text-slate-950' : 'text-slate-200 hover:bg-white/10' }}">
                My Tournaments
            </a>
            <a href="{{ route('local-cricket.tournaments.create') }}"
                class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $routeName === 'local-cricket.tournaments.create' ? 'bg-amber-500 text-slate-950' : 'text-slate-200 hover:bg-white/10' }}">
                + Create Tournament
            </a>
            <a href="{{ route('local-cricket.organizer.edit') }}"
                class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $routeName === 'local-cricket.organizer.edit' ? 'bg-amber-500 text-slate-950' : 'text-slate-200 hover:bg-white/10' }}">
                Edit Profile
            </a>
            @if($tournament)
                <span class="h-5 w-px bg-white/15 mx-1"></span>
                <a href="{{ route('local-cricket.tournaments.manage', $tournament->slug) }}"
                    class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $routeName === 'local-cricket.tournaments.manage' ? 'bg-amber-500 text-slate-950' : 'text-amber-300 hover:bg-white/10' }}">
                    Manage
                </a>
                <a href="{{ route('local-cricket.tournaments.invite-teams', $tournament->slug) }}"
                    class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $routeName === 'local-cricket.tournaments.invite-teams' ? 'bg-amber-500 text-slate-950' : 'text-amber-300 hover:bg-white/10' }}">
                    Invite Teams
                </a>
            @endif
        </nav>
    </div>
@endif
