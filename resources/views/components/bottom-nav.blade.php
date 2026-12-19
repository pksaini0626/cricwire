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

<nav role="navigation" aria-label="Primary" class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-[var(--cp-panel)]/95 border-t border-[var(--cp-line)] pb-[env(safe-area-inset-bottom)]">
    <div class="grid grid-cols-5 h-14 items-center max-w-lg mx-auto">
        <!-- 1. Home -->
        <a href="{{ url('/') }}" wire:navigate @if($active === 'live') aria-current="page" @endif class="flex flex-col items-center justify-center py-1 transition-colors focus-visible:outline-none {{ $active === 'live' ? 'text-amber-400 font-semibold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="text-[10px] mt-0.5">Home</span>
        </a>

        <!-- 2. Matches -->
        <a href="{{ route('schedule') }}" wire:navigate @if($active === 'matches') aria-current="page" @endif class="flex flex-col items-center justify-center py-1 transition-colors focus-visible:outline-none {{ $active === 'matches' ? 'text-amber-400 font-semibold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span class="text-[10px] mt-0.5">Matches</span>
        </a>

        <!-- 3. Local (Subtle highlight) -->
        <a href="{{ route('local-cricket.landing') }}" wire:navigate @if($active === 'local-cricket') aria-current="page" @endif class="flex flex-col items-center justify-center py-1 transition-colors focus-visible:outline-none {{ $active === 'local-cricket' ? 'text-emerald-400 font-semibold' : 'text-emerald-400/85 hover:text-emerald-300' }}">
            <span class="inline-flex items-center justify-center w-6 h-5 rounded-full {{ $active === 'local-cricket' ? 'bg-emerald-500/20' : 'bg-emerald-500/10' }}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </span>
            <span class="text-[10px] font-medium mt-0.5">Local</span>
        </a>

        <!-- 4. News -->
        <a href="{{ route('news.index') }}" wire:navigate @if($active === 'news') aria-current="page" @endif class="flex flex-col items-center justify-center py-1 transition-colors focus-visible:outline-none {{ $active === 'news' ? 'text-amber-400 font-semibold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
            </svg>
            <span class="text-[10px] mt-0.5">News</span>
        </a>

        <!-- 5. More -->
        <a href="{{ route('more') }}" wire:navigate @if($active === 'more') aria-current="page" @endif class="flex flex-col items-center justify-center py-1 transition-colors focus-visible:outline-none {{ $active === 'more' ? 'text-amber-400 font-semibold' : 'text-[var(--cp-muted)] hover:text-[var(--cp-text)]' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <span class="text-[10px] mt-0.5">More</span>
        </a>
    </div>
</nav>
