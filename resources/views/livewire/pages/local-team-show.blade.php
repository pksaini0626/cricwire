@push('meta')
    <style>
        .cw-team {
            --team-bg: var(--color-sig-bg);
            --team-surface: var(--color-sig-surface);
            --team-subtle: var(--color-sig-subtle);
            --team-text: var(--color-sig-ink);
            --team-heading: var(--color-sig-heading);
            --team-muted: var(--color-sig-muted);
            --team-border: var(--color-sig-line);
            --team-accent: var(--color-sig-accent);
            --team-radius: var(--radius-sig);
            background: var(--team-bg);
            color: var(--team-text);
        }
        .cw-team main {
            max-width: 1120px;
            padding: 20px 16px 32px;
        }
        .cw-team main > * + * { margin-top: 20px; }
        .cw-team main :is(h1, h2) {
            color: var(--team-heading);
            font-weight: 600;
            letter-spacing: -.02em;
        }
        .cw-team main h1 { font-size: 22px; line-height: 1.3; }
        .cw-team main h2 { font-size: 14px; line-height: 1.5; }
        .cw-team main :is(.font-extrabold, .font-bold) { font-weight: 500; }
        .cw-team main strong { font-weight: 600; font-variant-numeric: tabular-nums; }
        .cw-team main :is(.rounded-2xl, .rounded-xl) { border-radius: var(--team-radius); }
        .cw-team main .bg-white {
            background: var(--team-surface);
            border-color: var(--team-border);
            box-shadow: var(--shadow-sig);
        }
        .cw-team .team-profile {
            box-shadow: var(--shadow-sig-lift);
            border-color: var(--team-border);
        }
        .cw-team .team-profile > .team-profile-banner { height: 160px; }
        .cw-team .team-profile > .team-profile-body { padding: 0 20px 20px; gap: 20px; align-items: flex-start; }
        .cw-team .team-banner-fallback {
            background:
                radial-gradient(ellipse 70% 120% at 78% 120%, rgb(29 78 216 / .42), transparent 65%),
                radial-gradient(ellipse 55% 90% at 12% -10%, rgb(133 235 1 / .16), transparent 70%),
                linear-gradient(120deg, var(--cw-navy) 0%, #132F6E 55%, #0B1F4A 100%);
            position: relative;
        }
        .cw-team .team-banner-fallback::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgb(255 255 255 / .09) 1px, transparent 1px);
            background-size: 18px 18px;
            mask-image: linear-gradient(to top, black, transparent 85%);
        }
        .cw-team .team-profile h1 { margin-bottom: 8px; }
        .cw-team .team-profile .text-sm { font-size: 12px; line-height: 1.7; }
        .cw-team .team-record {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            padding-top: 8px;
            min-width: 285px;
            align-self: flex-start;
            margin-top: 4px;
        }
        .cw-team .team-record > span {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 8px 12px;
            border: 1px solid var(--team-border);
            border-radius: var(--team-radius);
            background: var(--team-bg);
            color: var(--team-muted);
            font-size: 11px;
        }
        .cw-team .team-record strong { font-size: 17px; line-height: 1.4; }
        .cw-team .team-record > span:nth-child(2) { background: var(--color-sig-ok-soft); }
        .cw-team .team-record > span:nth-child(3) { background: var(--color-sig-danger-soft); }
        .cw-team main :is(.text-slate-900, .text-slate-950) { color: var(--team-text); }
        .cw-team main :is(.text-slate-500, .text-slate-600, .text-slate-700) { color: var(--team-muted); }
        .cw-team main .border-slate-200 { border-color: var(--team-border); }
        .cw-team main .bg-slate-50 { background: var(--team-bg); }
        .cw-team main :is(input, select) {
            min-height: 44px;
            width: 100%;
            min-width: 0;
            padding: 10px 12px;
            border: 1px solid var(--color-sig-line-strong);
            border-radius: var(--team-radius);
            background: var(--team-surface);
            color: var(--team-text);
            font-size: 13px;
            line-height: 1.5;
            box-shadow: inset 0 1px 2px rgb(11 18 32 / .025);
            transition: border-color 160ms, box-shadow 160ms;
        }
        .cw-team main input::placeholder { color: var(--team-muted); opacity: 1; }
        .cw-team main :is(input, select):focus {
            outline: none;
            border-color: var(--team-accent);
            box-shadow: 0 0 0 3px rgb(29 78 216 / .16);
        }
        .cw-team main :is(button, a.rounded-lg, a.rounded-xl) {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 10px 14px;
            border-radius: var(--team-radius);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.4;
            transition: background-color 160ms, color 160ms, box-shadow 160ms;
        }
        .cw-team main :is(button, a):focus-visible {
            outline: 2px solid var(--team-accent);
            outline-offset: 3px;
        }
        .cw-team main :is(button.bg-emerald-600, button.bg-amber-500, button.bg-amber-400, a.bg-emerald-600, a.bg-amber-500) {
            background: var(--team-accent);
            color: var(--color-sig-surface);
            border-color: var(--team-accent);
            box-shadow: 0 3px 8px rgb(29 78 216 / .16);
        }
        .cw-team main :is(button.bg-emerald-600, button.bg-amber-500, button.bg-amber-400, a.bg-emerald-600, a.bg-amber-500):hover {
            background: var(--color-sig-accent-hover);
            color: var(--color-sig-surface);
            box-shadow: 0 5px 12px rgb(29 78 216 / .2);
        }
        .cw-team main button.bg-slate-100 {
            background: var(--team-surface);
            color: var(--team-text);
            border: 1px solid var(--color-sig-line-strong);
        }
        .cw-team main button.bg-slate-100:hover { background: var(--team-subtle); }
        .cw-team main button:disabled { opacity: .55; cursor: not-allowed; box-shadow: none; }
        .cw-team .team-role-counts > div {
            display: flex;
            align-items: center;
            gap: 12px;
            text-align: left;
            padding: 12px 14px;
            transition: box-shadow 180ms;
        }
        .cw-team .team-role-counts > div:hover { box-shadow: var(--shadow-sig-lift); }
        .cw-team .team-role-counts .team-role-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: var(--team-radius);
            background: var(--color-sig-accent-soft);
            color: var(--team-accent);
            flex-shrink: 0;
        }
        .cw-team .team-role-counts .text-lg { font-size: 17px; font-weight: 600; font-variant-numeric: tabular-nums; }
        .cw-team .team-role-counts .text-xs { font-size: 11px; }
        .cw-team .team-section-heading { display: flex; align-items: center; gap: 8px; }
        .cw-team .team-section-heading > svg { width: 17px; height: 17px; color: var(--team-accent); flex-shrink: 0; }
        .cw-team .team-invite, .cw-team .team-management > div, .cw-team .team-squad, .cw-team .team-pending { padding: 20px; }
        .cw-team .team-invite form { padding-top: 16px; border-color: var(--team-border); }
        .cw-team .team-invite code { color: var(--team-text); line-height: 1.8; }
        .cw-team .team-squad > h2 { padding-bottom: 14px; border-bottom: 1px solid var(--team-border); }
        .cw-team .team-squad .divide-y { margin-top: 0; }
        .cw-team .team-squad .divide-y > div { padding-top: 16px; padding-bottom: 16px; }
        .cw-team .team-squad a { overflow-wrap: anywhere; }
        .cw-team .team-squad .text-xs { line-height: 1.6; }
        .cw-team .team-squad .shrink-0.flex.flex-wrap { max-width: 100%; }
        .cw-team .team-squad .shrink-0.flex.flex-wrap > * { white-space: normal; }
        .cw-team .team-squad .team-action-btn {
            min-height: 36px;
            padding: 6px 12px;
            white-space: nowrap;
        }
        @media (max-width: 639px) {
            .cw-team main { padding: 12px 12px 24px; }
            .cw-team main > * + * { margin-top: 16px; }
            .cw-team main h1 { font-size: 20px; }
            .cw-team .team-profile > .team-profile-banner { height: 116px; }
            .cw-team .team-profile > .team-profile-body { padding: 0 16px 16px; gap: 12px; }
            .cw-team .team-profile .w-20 { width: 64px; height: 64px; }
            .cw-team .team-record { min-width: 0; width: 100%; margin-top: 0; }
            .cw-team .team-role-counts { gap: 8px; }
            .cw-team .team-role-counts > div { padding: 10px; gap: 8px; }
            .cw-team .team-role-counts .team-role-icon { width: 30px; height: 30px; }
            .cw-team .team-invite, .cw-team .team-management > div, .cw-team .team-squad, .cw-team .team-pending { padding: 16px; }
            .cw-team .team-invite form > .flex { flex-direction: column; align-items: stretch; }
            .cw-team .team-invite form button { width: 100%; }
            .cw-team .team-squad .text-xs { font-size: 11px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .cw-team main *, .cw-team main *::before, .cw-team main *::after { transition: none !important; }
        }
    </style>
@endpush

<div class="cw-team min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1 sm:gap-2 min-w-0">
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1 text-xs font-medium text-slate-600 hover:text-slate-900 transition">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Back to Local Cricket
                </a>
                <span class="text-slate-400" aria-hidden="true">/</span>
                <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-slate-900 transition">
                    <x-cw-icon name="users" class="h-3.5 w-3.5" />
                    All Teams
                </a>
            </nav>
            @if ($isMember)
                <button type="button" wire:click="leaveTeam" wire:confirm="Are you sure you want to leave this team?"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                    <x-cw-icon name="log-out" class="h-3.5 w-3.5" />
                    Leave Team
                </button>
            @endif
        </div>

        @if (session('success'))
            <div role="status" class="flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800"><x-cw-icon name="check" class="h-4 w-4 mt-px shrink-0" /><span>{{ session('success') }}</span></div>
        @endif
        @if (session('error'))
            <div role="alert" class="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-800"><x-cw-icon name="info" class="h-4 w-4 mt-px shrink-0" /><span>{{ session('error') }}</span></div>
        @endif

        {{-- Team Header with Banner --}}
        <div class="team-profile rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="team-profile-banner relative h-36 sm:h-48 w-full bg-slate-100">
                @if ($team->banner_path)
                    <img src="{{ Storage::url($team->banner_path) }}"
                         alt="{{ $team->name }} Banner"
                         class="h-full w-full object-cover">
                @else
                    <div class="team-banner-fallback h-full w-full" role="img" aria-label="{{ $team->name }} banner"></div>
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-slate-900/60 via-slate-900/20 to-transparent"></div>
                @if (auth()->check() && ((int) $team->created_by === (int) auth()->id() || (int) $team->created_by_user_id === (int) auth()->id()))
                    <a href="{{ route('local-cricket.teams.edit', $team->slug) }}" wire:navigate
                       class="absolute top-3 right-3 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-900 shadow-md hover:border-indigo-300 hover:text-indigo-700 transition">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" /></svg>
                        Edit Team
                    </a>
                @endif
            </div>

            <div class="team-profile-body p-4 sm:p-6 pt-0 sm:pt-0 flex flex-col md:flex-row md:items-start gap-3 sm:gap-5 relative">
                @if ($team->logo_path)
                    <img src="{{ Storage::url($team->logo_path) }}" alt="{{ $team->name }}" class="w-20 h-20 rounded-2xl object-cover border-2 border-white bg-slate-100 shrink-0 shadow-lg -mt-8 sm:-mt-10 relative z-10">
                @else
                    <div class="w-20 h-20 rounded-2xl bg-indigo-50 border-2 border-white text-indigo-700 flex items-center justify-center font-extrabold text-2xl shrink-0 shadow-lg -mt-8 sm:-mt-10 relative z-10">
                        {{ strtoupper(substr($team->name, 0, 2)) }}
                    </div>
                @endif
                <div class="flex-1 min-w-0 space-y-2">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ $team->name }}</h1>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs sm:text-sm text-slate-600">
                        <span class="inline-flex items-center gap-1"><x-cw-icon name="map-pin" class="h-3.5 w-3.5 text-slate-500" /><strong class="text-slate-900">City:</strong> {{ $team->city ?: 'Not set' }}</span>
                        <span class="inline-flex items-center gap-1"><x-cw-icon name="home" class="h-3.5 w-3.5 text-slate-500" /><strong class="text-slate-900">State:</strong> {{ $team->state ?: 'Not set' }}</span>
                        <span class="inline-flex items-center gap-1"><x-cw-icon name="award" class="h-3.5 w-3.5 text-slate-500" /><strong class="text-slate-900">Coach:</strong> {{ $team->coach_name ?: 'Not assigned' }}</span>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs pt-1">
                        <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 border border-indigo-200 px-3 py-1 text-indigo-700 font-bold"><x-cw-icon name="shield-check" class="h-3.5 w-3.5" />Admin: {{ $team->admin?->name ?? $team->creator?->name ?? 'N/A' }}</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-3 py-1 text-amber-800 font-bold"><x-cw-icon name="award" class="h-3.5 w-3.5" />Captain: {{ $team->captain?->name ?? 'Not assigned' }}</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 border border-slate-200 px-3 py-1 text-slate-700 font-semibold"><x-cw-icon name="shield-check" class="h-3.5 w-3.5" />Vice Captain: {{ $team->viceCaptain?->name ?? 'Not assigned' }}</span>
                    </div>
                    @if(auth()->check() && !\App\Models\TeamChallenge::isMember($team, auth()->user()))
                        <div class="pt-2">
                            <a href="{{ route('local-cricket.challenges.create', ['opponent' => $team->id]) }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                                <x-cw-icon name="swords" class="h-4 w-4" />
                                Challenge Team
                            </a>
                        </div>
                    @elseif(!auth()->check())
                        <div class="pt-2">
                            <a href="{{ route('google.redirect', ['intended' => route('local-cricket.challenges.create', ['opponent' => $team->id], false)]) }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                                <x-cw-icon name="swords" class="h-4 w-4" />
                                Challenge Team
                                <x-cw-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        </div>
                    @endif
                </div>
                <div class="team-record text-xs text-slate-700">
                    <span>Played <strong class="text-slate-900">{{ (int) $team->matches_played }}</strong></span>
                    <span>Won <strong class="text-emerald-700">{{ (int) $team->matches_won }}</strong></span>
                    <span>Lost <strong class="text-rose-700">{{ (int) $team->matches_lost }}</strong></span>
                </div>
            </div>
        </div>

        {{-- Team Role Counts --}}
        <div class="team-role-counts grid grid-cols-2 sm:grid-cols-4 gap-3">
            @php
                $roleIcons = ['Batsman' => 'swords', 'Bowler' => 'bolt', 'All Rounder' => 'star', 'Wicket Keeper' => 'shield-check'];
            @endphp
            @foreach ($counts as $label => $count)
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 text-center">
                    <span class="team-role-icon" aria-hidden="true"><x-cw-icon :name="$roleIcons[$label] ?? 'users'" class="h-4 w-4" /></span>
                    <div>
                        <div class="text-xl font-extrabold text-slate-900">{{ $count }}</div>
                        <div class="text-xs font-medium text-slate-600 mt-0.5">{{ $label }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Player Invite Link --}}
        @if ($team->team_token)
            <div class="team-invite rounded-2xl border border-slate-200 bg-white shadow-sm p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                 x-data="{ copied: false, link: @js(url('/local-cricket/join-team/' . $team->team_token)), copy() { const done = () => { this.copied = true; setTimeout(() => { this.copied = false; }, 1800); }; const fallback = () => { const t = document.createElement('textarea'); t.value = this.link; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} t.remove(); done(); }; if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(this.link).then(done).catch(fallback); } else { fallback(); } } }">
                <div class="text-xs text-slate-600 break-all min-w-0 flex-1">
                    <strong class="flex items-center gap-1.5 text-slate-900 font-bold mb-1">
                        <svg class="h-3.5 w-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" /></svg>
                        Player Invite Link
                    </strong>
                    <code class="block rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-2 font-mono text-[11px] text-slate-700">{{ url('/local-cricket/join-team/' . $team->team_token) }}</code>
                </div>
                <button type="button"
                        x-on:click="copy()"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-xs font-medium text-slate-900 hover:border-indigo-400 hover:bg-indigo-50 transition shrink-0">
                    <svg class="h-4 w-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                    </svg>
                    <span x-text="copied ? 'Copied!' : 'Copy Link'">Copy Link</span>
                </button>
            </div>

            {{-- Send Team Invite via Email --}}
            <form wire:submit.prevent="sendEmailInvite" class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 sm:p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="flex-1">
                        <label class="block text-xs font-bold text-slate-900 mb-1">Invite Friend via Email</label>
                        <input type="email"
                               wire:model="inviteEmail"
                               placeholder="friend@example.com"
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-amber-500 focus:outline-none" />
                        @error('inviteEmail')
                            <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <button type="submit"
                            class="sm:mt-5 inline-flex items-center justify-center rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition shrink-0">
                        <x-cw-icon name="mail" class="h-4 w-4" />
                        Send Email Invite
                    </button>
                </div>
                @if($inviteEmailMessage)
                    <div class="flex items-center gap-1.5 text-xs font-bold text-emerald-700"><x-cw-icon name="check" class="h-4 w-4" />{{ $inviteEmailMessage }}</div>
                @endif
                @if($inviteEmailError)
                    <div class="flex items-center gap-1.5 text-xs font-bold text-rose-700"><x-cw-icon name="info" class="h-4 w-4" />{{ $inviteEmailError }}</div>
                @endif
            </form>
        @endif

        {{-- Admin / Captain: Add Players --}}
        @if ($this->canManageTeam)
            <div class="team-management grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Add Verified Cricwire Player --}}
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-5 space-y-3">
                    <h2 class="team-section-heading text-sm font-extrabold text-slate-900"><x-cw-icon name="user-plus" class="h-4 w-4 text-indigo-600" />Add Registered Player (Verified)</h2>
                    <div class="flex gap-2">
                        <label for="team-player-search" class="sr-only">Search registered player</label>
                        <input id="team-player-search" type="text" wire:model="playerSearch" placeholder="@username, User ID, Email, or Phone"
                               class="flex-1 rounded-xl bg-slate-50 border border-slate-300 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none">
                        <button type="button" wire:click="searchRegisteredPlayer" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition disabled:opacity-50 disabled:cursor-not-allowed">
                            <x-cw-icon name="search" class="h-4 w-4" />
                            Search
                        </button>
                    </div>
                    @if ($searchError)
                        <p class="flex items-center gap-1.5 text-xs text-red-600"><x-cw-icon name="info" class="h-4 w-4 shrink-0" />{{ $searchError }}</p>
                    @endif
                    @if ($previewUser)
                        <div class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-xs">
                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                    {{ $previewUser->name }}
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold"><x-cw-icon name="check" class="h-3 w-3" />Verified</span>
                                </div>
                                <div class="text-slate-700 mt-0.5">
                                    @if ($previewUser->captain_username) {{ '@' . $previewUser->captain_username }} &bull; @endif
                                    {{ $previewUser->city ?? 'City N/A' }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <label for="team-registered-age" class="sr-only">Age</label>
                                <input id="team-registered-age" type="number" wire:model="registeredAge" min="10" max="80" placeholder="Age*" required
                                       class="w-20 rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-amber-500 outline-none">
                                <button type="button" wire:click="addRegisteredPlayer" wire:loading.attr="disabled"
                                        class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl bg-amber-500 px-4 py-2 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                    <x-cw-icon name="plus" class="h-4 w-4" />
                                    Add
                                </button>
                            </div>
                        </div>
                        @error('registeredAge') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @endif
                </div>

                {{-- Add Unverified Player by Name --}}
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-5 space-y-3">
                    <h2 class="team-section-heading text-sm font-extrabold text-slate-900"><x-cw-icon name="user-plus" class="h-4 w-4 text-indigo-600" />Add Unverified Player (Name Only)</h2>
                    <form wire:submit="addUnverifiedPlayer" class="space-y-3">
                        <div>
                            <label for="team-unverified-name" class="sr-only">Player full name</label>
                            <input id="team-unverified-name" type="text" wire:model="unverifiedName" placeholder="Player full name" required
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none">
                            @error('unverifiedName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label for="team-unverified-email" class="sr-only">Email (optional)</label>
                                <input id="team-unverified-email" type="email" wire:model="unverifiedEmail" placeholder="Email (optional)"
                                       class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 outline-none">
                                @error('unverifiedEmail') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="team-unverified-phone" class="sr-only">Contact number (optional)</label>
                                <input id="team-unverified-phone" type="tel" wire:model="unverifiedContactNumber" maxlength="10" placeholder="Contact number (optional)"
                                       class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 outline-none">
                                @error('unverifiedContactNumber') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-[5.5rem_1fr_auto] gap-2">
                            <div>
                                <label for="team-unverified-age" class="sr-only">Age</label>
                                <input id="team-unverified-age" type="number" wire:model="unverifiedAge" min="10" max="80" placeholder="Age*" required
                                       class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 outline-none">
                            </div>
                            <div>
                                <label for="team-unverified-role" class="sr-only">Playing role</label>
                                <select id="team-unverified-role" wire:model="unverifiedPlayingRole"
                                        class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-amber-500 outline-none">
                                    <option value="Batsman">Batsman</option>
                                    <option value="Bowler">Bowler</option>
                                    <option value="All Rounder">All Rounder</option>
                                    <option value="Wicket Keeper">Wicket Keeper</option>
                                </select>
                            </div>
                            <button type="submit" wire:loading.attr="disabled"
                                    class="inline-flex items-center justify-center gap-1.5 cursor-pointer rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition shrink-0 disabled:opacity-50 disabled:cursor-not-allowed">
                                <x-cw-icon name="plus" class="h-4 w-4" />
                                Add
                            </button>
                        </div>
                        @error('unverifiedAge') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('unverifiedPlayingRole') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </form>
                </div>
            </div>

            {{-- Pending Join Requests --}}
            @if ($pendingRequests->isNotEmpty())
                <div class="team-pending rounded-2xl border border-amber-200 bg-amber-50 p-5 space-y-3">
                    <h2 class="team-section-heading text-sm font-extrabold text-slate-900"><x-cw-icon name="bell" class="h-4 w-4 text-amber-700" />Pending Join Requests ({{ $pendingRequests->count() }})</h2>
                    <div class="divide-y divide-amber-200">
                        @foreach ($pendingRequests as $req)
                            <div class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                <div>
                                    <span class="font-bold text-slate-900">{{ $req->user?->name ?? $req->player_name }}</span>
                                    <span class="text-xs text-slate-600 ml-2">{{ $req->user?->city ?? '' }}</span>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" wire:click="approveRequest({{ $req->id }})" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-extrabold text-slate-900 hover:bg-emerald-700 transition"><x-cw-icon name="check" class="h-3.5 w-3.5" />Approve</button>
                                    <button type="button" wire:click="rejectRequest({{ $req->id }})" class="inline-flex items-center gap-1 rounded-lg bg-red-50 border border-red-200 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 transition"><x-cw-icon name="x" class="h-3.5 w-3.5" />Reject</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        {{-- Squad List --}}
        <div class="team-squad rounded-2xl border border-slate-200 bg-white shadow-sm p-5 space-y-4">
            <h2 class="team-section-heading text-xl sm:text-2xl font-extrabold text-slate-900"><x-cw-icon name="users" class="h-5 w-5 text-indigo-600" />Squad ({{ $activeMembers->count() }} / 15)</h2>
            @if ($activeMembers->isEmpty())
                <div class="py-8 text-center space-y-2">
                    <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-500" aria-hidden="true"><x-cw-icon name="users" class="h-5 w-5" /></span>
                    <p class="text-sm text-slate-600">No players in this team yet.</p>
                </div>
            @else
                <div class="overflow-x-auto -mx-5 sm:mx-0">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-3 sm:pl-4 text-left">Player</th>
                                <th scope="col" class="px-3 py-3 text-left">Role</th>
                                <th scope="col" class="px-3 py-3 text-left hidden sm:table-cell">Status</th>
                                <th scope="col" class="px-3 py-3 text-left hidden md:table-cell">Details</th>
                                @if ($this->canManageTeam)
                                    <th scope="col" class="py-3 pl-3 pr-5 sm:pr-4 text-right whitespace-nowrap">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($activeMembers as $member)
                                @php
                                    $isVerified = $member->is_verified && $member->user_id !== null;
                                    $displayName = $member->user?->name ?? $member->player_name;
                                    $handle = $member->user?->captain_username ? '@' . $member->user->captain_username : null;
                                    $isAdminMember = (bool) $member->is_admin || ($member->user_id && $team->isAdminUserId((int) $member->user_id));
                                    $roleBadge = match ($member->role_in_team) {
                                        'captain' => 'Captain',
                                        'vice_captain' => 'Vice Captain',
                                        default => 'Player',
                                    };
                                    $canLead = (bool) ($member->user_id && $member->is_verified && $member->user?->phone_verified_at);
                                    $details = $isVerified
                                        ? (collect([$member->user?->batting_style, $member->user?->bowling_style, $member->user?->city])->filter()->implode(' • ') ?: '—')
                                        : ($member->playing_role ?: 'Player');
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="py-3 pl-5 pr-3 sm:pl-4">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="h-9 w-9 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-xs font-extrabold text-amber-700 shrink-0">
                                                {{ strtoupper(substr($displayName, 0, 2)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-900 truncate">
                                                    @if($member->user_id)
                                                        <a href="{{ route('local-cricket.players.show', ['identifier' => $member->user?->captain_username ?: $member->user_id]) }}" wire:navigate class="hover:text-emerald-700 hover:underline underline-offset-4">
                                                            {{ $displayName }}
                                                        </a>
                                                    @else
                                                        {{ $displayName }}
                                                    @endif
                                                </div>
                                                @if ($handle || $member->age)
                                                    <div class="text-xs text-slate-500 truncate">
                                                        {{ collect([$handle, $member->age ? 'Age ' . $member->age : null])->filter()->implode(' • ') }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($isAdminMember)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 border border-indigo-200 text-indigo-700">Admin</span>
                                            @endif
                                            @if ($member->role_in_team !== 'player' || !$isAdminMember)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold
                                                    {{ $member->role_in_team === 'captain' ? 'bg-amber-50 border border-amber-200 text-amber-800' : ($member->role_in_team === 'vice_captain' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">
                                                    {{ $roleBadge }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-3 py-3 whitespace-nowrap hidden sm:table-cell">
                                        @if ($isVerified)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">Verified</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold">Not joined yet</span>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3 text-xs text-slate-600 hidden md:table-cell">
                                        {{ $details }}
                                    </td>

                                    @if ($this->canManageTeam)
                                        <td class="py-3 pl-3 pr-5 sm:pr-4 text-right whitespace-nowrap">
                                            @if ($member->role_in_team !== 'captain')
                                                <div
                                                    x-data="{
                                                        open: false,
                                                        top: 0,
                                                        left: 0,
                                                        toggle(el) {
                                                            if (this.open) { this.open = false; return; }
                                                            const r = el.getBoundingClientRect();
                                                            const menuW = 200;
                                                            this.left = Math.max(8, Math.min(r.right - menuW, window.innerWidth - menuW - 8));
                                                            const spaceBelow = window.innerHeight - r.bottom;
                                                            this.top = spaceBelow < 220 ? Math.max(8, r.top - 180) : r.bottom + 6;
                                                            this.open = true;
                                                        }
                                                    }"
                                                    @keydown.escape.window="open = false"
                                                    @scroll.window="open = false"
                                                    @resize.window="open = false"
                                                    class="relative inline-block text-left"
                                                >
                                                    <button
                                                        type="button"
                                                        x-ref="trigger"
                                                        @click.stop="toggle($refs.trigger)"
                                                        :aria-expanded="open"
                                                        class="team-action-btn inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-400 hover:text-slate-900 transition cursor-pointer"
                                                        aria-label="Manage {{ $displayName }}"
                                                    >
                                                        <span>Manage</span>
                                                        <svg class="w-3.5 h-3.5 text-slate-500 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                                        </svg>
                                                    </button>

                                                    <template x-teleport="body">
                                                        <div
                                                            x-show="open"
                                                            x-transition.opacity.duration.120ms
                                                            @click.outside="open = false"
                                                            :style="`top: ${top}px; left: ${left}px;`"
                                                            class="fixed w-[200px] rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-50 text-left"
                                                            style="display: none;"
                                                        >
                                                            <button
                                                                type="button"
                                                                wire:click="transferCaptain({{ $member->id }})"
                                                                wire:confirm="Assign {{ $displayName }} as Captain?"
                                                                @click="open = false"
                                                                @disabled(! $canLead)
                                                                title="{{ $canLead ? 'Assign as Captain' : 'Only OTP-verified players can be assigned as Captain or Vice Captain' }}"
                                                                class="w-full px-3.5 py-2 text-xs font-semibold flex items-center justify-start gap-2 transition {{ $canLead ? 'text-slate-800 hover:bg-amber-50 hover:text-amber-800 cursor-pointer' : 'text-slate-400 cursor-not-allowed' }}"
                                                            >
                                                                <x-cw-icon name="shield-check" class="h-3.5 w-3.5 shrink-0" />
                                                                <span>Assign Captain</span>
                                                            </button>

                                                            @if ($member->role_in_team !== 'vice_captain')
                                                                <button
                                                                    type="button"
                                                                    wire:click="makeViceCaptain({{ $member->id }})"
                                                                    @click="open = false"
                                                                    @disabled(! $canLead)
                                                                    title="{{ $canLead ? 'Assign as Vice Captain' : 'Only OTP-verified players can be assigned as Captain or Vice Captain' }}"
                                                                    class="w-full px-3.5 py-2 text-xs font-semibold flex items-center justify-start gap-2 transition {{ $canLead ? 'text-slate-800 hover:bg-emerald-50 hover:text-emerald-800 cursor-pointer' : 'text-slate-400 cursor-not-allowed' }}"
                                                                >
                                                                    <x-cw-icon name="award" class="h-3.5 w-3.5 shrink-0" />
                                                                    <span>Assign Vice Captain</span>
                                                                </button>
                                                            @endif

                                                            @if (! $member->user_id && $member->contact_number)
                                                                @if ($member->invite_token && ! $member->isInviteUsed() && ! $member->isInviteExpired())
                                                                    @php($claimUrl = url('/claim/' . $member->invite_token))
                                                                    @php($waText = rawurlencode("Hi {$displayName}, you have been added to {$team->name} on Cricwire. Claim your player profile here: {$claimUrl}"))
                                                                    <a href="https://wa.me/91{{ $member->contact_number }}?text={{ $waText }}"
                                                                       target="_blank" rel="noopener noreferrer"
                                                                       @click="open = false"
                                                                       class="w-full px-3.5 py-2 text-xs font-semibold flex items-center justify-start gap-2 text-emerald-700 hover:bg-emerald-50 transition">
                                                                        <x-cw-icon name="phone" class="h-3.5 w-3.5 shrink-0" />
                                                                        <span>WhatsApp Invite</span>
                                                                    </a>
                                                                @else
                                                                    <button
                                                                        type="button"
                                                                        wire:click="regenerateInviteLink({{ $member->id }})"
                                                                        @click="open = false"
                                                                        class="w-full px-3.5 py-2 text-xs font-semibold flex items-center justify-start gap-2 text-emerald-700 hover:bg-emerald-50 transition cursor-pointer"
                                                                    >
                                                                        <x-cw-icon name="phone" class="h-3.5 w-3.5 shrink-0" />
                                                                        <span>New WhatsApp Invite</span>
                                                                    </button>
                                                                @endif
                                                            @endif

                                                            @if (! $isAdminMember)
                                                                <div class="my-1 border-t border-slate-100"></div>
                                                                <button
                                                                    type="button"
                                                                    wire:click="removeMember({{ $member->id }})"
                                                                    wire:confirm="Remove {{ $displayName }} from the team?"
                                                                    @click="open = false"
                                                                    class="w-full px-3.5 py-2 text-xs font-semibold flex items-center justify-start gap-2 text-red-700 hover:bg-red-50 transition cursor-pointer"
                                                                >
                                                                    <x-cw-icon name="x" class="h-3.5 w-3.5 shrink-0" />
                                                                    <span>Remove</span>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </template>
                                                </div>
                                            @else
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
