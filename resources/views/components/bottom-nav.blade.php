@props(['activeTab' => null])

@php
    $currentRoute = request()->route()?->getName();
    $currentPath = request()->path();
    
    // Auto detect active tab if not explicitly passed
    $active = $activeTab ?: match(true) {
        $currentRoute === 'more' || $currentPath === 'more' || $currentPath === 'profile' => 'more',
        $currentRoute === 'games.index' || $currentRoute === 'games.battle.show' || str_starts_with($currentPath, 'games') => 'games',
        $currentRoute === 'polls' || $currentPath === 'polls' => 'polls',
        $currentRoute === 'news.index' || str_starts_with($currentPath, 'cricket-news') => 'news',
        $currentRoute === 'series.index' || $currentRoute === 'series.detail' || str_starts_with($currentPath, 'cricket-series') => 'series',
        $currentRoute === 'schedule' || str_starts_with($currentPath, 'cricket-schedule') => 'schedule',
        default => 'live',
    };
@endphp

<nav role="navigation" aria-label="Primary" class="md:hidden lg:hidden fixed bottom-3 left-4 right-4 z-50 max-w-md mx-auto rounded-2xl bg-[var(--cp-panel)]/90 backdrop-blur-xl border border-[var(--cp-line)] shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)]">
    <div class="grid grid-cols-6 h-14 items-center">
        <!-- Live -->
        <a href="{{ url('/') }}" wire:navigate @if($active === 'live') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'live' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'live' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                ⚡
            </span>
            <span class="text-[10px] {{ $active === 'live' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">Live</span>
        </a>

        <!-- Schedule -->
        <a href="{{ route('schedule') }}" wire:navigate @if($active === 'schedule') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'schedule' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'schedule' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                📅
            </span>
            <span class="text-[10px] {{ $active === 'schedule' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">Schedule</span>
        </a>

        <!-- Games -->
        <a href="{{ route('games.index') }}" wire:navigate @if($active === 'games') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'games' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'games' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                🎮
            </span>
            <span class="text-[10px] {{ $active === 'games' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">Games</span>
        </a>

        <!-- News -->
        <a href="{{ route('news.index') }}" wire:navigate @if($active === 'news') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'news' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'news' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                📰
            </span>
            <span class="text-[10px] {{ $active === 'news' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">News</span>
        </a>

        <!-- Polls -->
        <a href="{{ route('polls') }}" wire:navigate @if($active === 'polls') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'polls' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'polls' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                🗳️
            </span>
            <span class="text-[10px] {{ $active === 'polls' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">Polls</span>
        </a>

        <!-- More -->
        <a href="{{ route('more') }}" wire:navigate @if($active === 'more') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'more' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'more' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                ⚙️
            </span>
            <span class="text-[10px] {{ $active === 'more' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">More</span>
        </a>
    </div>
</nav>
