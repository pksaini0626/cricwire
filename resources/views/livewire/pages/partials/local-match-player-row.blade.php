@php
    $u = $member->user;
    $name = $u?->name ?: ($member->player_name ?: 'Player');
    $parts = preg_split('/\s+/', trim($name));
    $initials = strtoupper(substr($parts[0] ?? 'P', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    $role = $member->playing_role ?? $member->role_in_team ?? $member->role ?? $u?->playing_role;
    $isCaptain = ($team && $member->user_id && (int) $team->captain_user_id === (int) $member->user_id)
        || strtolower((string) ($member->role_in_team ?? '')) === 'captain';
    $isWk = in_array(strtolower((string) $role), ['wicketkeeper', 'wicket_keeper', 'wk'], true);
    $isVerified = (bool) ($member->is_verified ?? ($u !== null));
    $age = $u ? (($u->show_age_publicly ?? $u->is_age_public ?? false) ? $u->age : null) : $member->age;
@endphp
<div class="flex items-center justify-between gap-3 bg-slate-950 border border-slate-800 rounded-xl px-3 py-2">
    <div class="flex items-center gap-3 min-w-0">
        @if(!empty($u?->avatar_url) || !empty($u?->profile_photo_path))
            <img src="{{ $u->avatar_url ?? asset('storage/' . $u->profile_photo_path) }}" alt="{{ $name }}" class="w-9 h-9 rounded-full object-cover shrink-0">
        @else
            <div class="w-9 h-9 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-xs font-bold text-amber-400 shrink-0">
                {{ $initials }}
            </div>
        @endif
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="text-sm font-semibold text-white truncate">{{ $name }}</span>
                @if($isVerified)
                    <span title="Verified Player" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-400 shrink-0">
                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    </span>
                @endif
                @if($isCaptain)
                    <span class="px-1.5 py-0.5 rounded bg-amber-500 text-slate-950 text-[10px] font-bold">C</span>
                @endif
                @if($isWk)
                    <span class="px-1.5 py-0.5 rounded bg-sky-500/20 text-sky-300 text-[10px] font-bold">WK</span>
                @endif
            </div>
            <div class="text-[11px] text-slate-400 truncate">
                {{ collect([$role, $u?->batting_style, $u?->bowling_style])->filter()->implode(' · ') ?: 'Player' }}
                @if(!empty($age))
                    &middot; Age {{ $age }}
                @endif
            </div>
        </div>
    </div>
</div>
