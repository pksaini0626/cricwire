@props([
    'user' => auth()->user(),
    'size' => 'md', // 'sm', 'md', 'lg', 'xl'
    'imgClass' => '',
])

@php
    $sizeClasses = match($size) {
        'sm' => 'w-8 h-8',
        'lg' => 'w-14 h-14',
        'xl' => 'w-24 h-24',
        default => 'w-10 h-10',
    };

    $name = trim($user->name ?? '');
    $defaultAvatarUrl = asset(\App\Services\ProfileCompletionService::DEFAULT_AVATAR_PATH);
    $avatarSrc = \App\Services\ProfileCompletionService::avatarUrl($user);
@endphp

<div {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full shrink-0 relative overflow-hidden flex items-center justify-center select-none bg-slate-100 border border-slate-200"]) }}>
    <img src="{{ $avatarSrc }}"
         alt="{{ $name ?: 'Player' }}"
         class="w-full h-full object-cover {{ $imgClass }}"
         loading="lazy"
         onerror="this.onerror=null; this.src='{{ $defaultAvatarUrl }}';" />
</div>
