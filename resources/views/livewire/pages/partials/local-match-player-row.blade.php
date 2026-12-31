@php
    $u = $member->user;
    $name = $u?->name ?: ($member->player_name ?: 'Player');
    $parts = preg_split('/\s+/', trim($name));
    $initials = strtoupper(substr($parts[0] ?? 'P', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    $rawRole = $member->playing_role ?? $member->role_in_team ?? $member->role ?? $u?->playing_role ?? 'player';
    $roleLabel = ucwords(str_replace('_', ' ', (string) $rawRole));
    $roleInTeam = strtolower((string) ($member->role_in_team ?? ''));
    $isCaptain = ($team && $member->user_id && (int) ($team->captain_user_id ?? $team->captain_id ?? 0) === (int) $member->user_id)
        || $roleInTeam === 'captain';
    $isViceCaptain = ! $isCaptain && $roleInTeam === 'vice_captain';
    $isWk = in_array(strtolower((string) $rawRole), ['wicketkeeper', 'wicket_keeper', 'wk'], true);
    $isVerified = (bool) ($member->is_verified ?? ($u !== null));
    $age = $u ? (($u->show_age_publicly ?? $u->is_age_public ?? false) ? $u->age : null) : $member->age;

    $humanize = fn (?string $val): ?string => $val ? ucwords(str_replace('_', ' ', $val)) : null;
    $metaParts = collect([
        $roleLabel,
        $humanize($u?->batting_style),
        $humanize($u?->bowling_style),
    ])->filter()->unique()->implode(' · ');
@endphp
<div class="flex items-center justify-between gap-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 transition">
    <div class="flex items-center gap-3 min-w-0">
        @if(!empty($u?->avatar_url) || !empty($u?->profile_photo_path))
            <img src="{{ $u->avatar_url ?? asset('storage/' . $u->profile_photo_path) }}" alt="{{ $name }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
        @else
            <div class="w-10 h-10 rounded-full bg-slate-900 text-white flex items-center justify-center text-xs font-bold shrink-0">
                {{ $initials }}
            </div>
        @endif
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="text-sm font-bold text-slate-900 truncate">{{ $name }}</span>
                @if($isVerified)
                    <span title="Verified Player" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-100 text-emerald-700 shrink-0">
                        <svg class="w-2.5 h-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    </span>
                @endif
                @if($isCaptain)
                    <span class="px-1.5 py-0.5 rounded bg-amber-100 border border-amber-300 text-amber-800 text-[10px] font-extrabold leading-none">(C)</span>
                @endif
                @if($isViceCaptain)
                    <span class="px-1.5 py-0.5 rounded bg-indigo-100 border border-indigo-200 text-indigo-800 text-[10px] font-extrabold leading-none">(VC)</span>
                @endif
                @if($isWk)
                    <span class="px-1.5 py-0.5 rounded bg-sky-100 border border-sky-200 text-sky-800 text-[10px] font-extrabold leading-none">(WK)</span>
                @endif
            </div>
            <div class="text-[11px] text-slate-500 truncate mt-0.5">
                {{ $metaParts ?: 'Player' }}
                @if(!empty($age))
                    &middot; Age {{ $age }}
                @endif
            </div>
        </div>
    </div>
</div>
