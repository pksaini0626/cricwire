@props(['activeTab' => null])

@php
    $currentRoute = request()->route()?->getName();
    $currentPath = request()->path();
    
    // Auto detect active tab if not explicitly passed
    $active = $activeTab ?: match(true) {
        $currentRoute === 'more' || $currentPath === 'more' || $currentPath === 'profile' => 'more',
        $currentRoute === 'games.index' || $currentRoute === 'games.battle.show' || str_starts_with($currentPath, 'games') => 'games',
        $currentRoute === 'news.index' || str_starts_with($currentPath, 'cricket-news') => 'news',
        str_starts_with((string) $currentRoute, 'local-cricket.') || str_starts_with($currentPath, 'local-cricket') => 'local-cricket',
        default => 'live',
    };
@endphp

<nav role="navigation" aria-label="Primary" class="md:hidden lg:hidden fixed bottom-3 left-4 right-4 z-50 max-w-md mx-auto rounded-2xl bg-[var(--cp-panel)]/90 backdrop-blur-xl border border-[var(--cp-line)] shadow-2xl overflow-hidden pb-[env(safe-area-inset-bottom)]">
    <div class="grid grid-cols-5 h-14 items-center">
        <!-- 1. Live -->
        <a href="{{ url('/') }}" wire:navigate @if($active === 'live') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'live' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'live' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                ⚡
            </span>
            <span class="text-[10px] {{ $active === 'live' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">Live</span>
        </a>

        <!-- 2. Local Cricket -->
        <a href="{{ route('local-cricket.landing') }}" wire:navigate @if($active === 'local-cricket') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'local-cricket' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'local-cricket' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                🏏
            </span>
            <span class="text-[10px] {{ $active === 'local-cricket' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">Local</span>
        </a>

        <!-- 3. News -->
        <a href="{{ route('news.index') }}" wire:navigate @if($active === 'news') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'news' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'news' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                📰
            </span>
            <span class="text-[10px] {{ $active === 'news' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">News</span>
        </a>

        <!-- 4. Games -->
        <a href="{{ route('games.index') }}" wire:navigate @if($active === 'games') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'games' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'games' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                🎮
            </span>
            <span class="text-[10px] {{ $active === 'games' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">Games</span>
        </a>

        <!-- 5. More -->
        <a href="{{ route('more') }}" wire:navigate @if($active === 'more') aria-current="page" @endif class="flex flex-col items-center justify-center transition-all group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] {{ $active === 'more' ? 'text-[var(--cp-accent)] font-bold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <span class="text-base group-hover:scale-110 transition-transform {{ $active === 'more' ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]' : '' }}">
                ⚙️
            </span>
            <span class="text-[10px] {{ $active === 'more' ? 'font-black uppercase tracking-wider text-neon-gold' : 'font-medium tracking-tight' }} mt-0.5">More</span>
        </a>
    </div>
</nav>
