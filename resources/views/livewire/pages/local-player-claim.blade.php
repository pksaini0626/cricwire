<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />

    <main class="max-w-lg mx-auto px-4 py-12">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-6 sm:p-8 text-center space-y-5">
            @if ($state === 'claimed' && $member)
                <div class="mx-auto h-12 w-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold">
                    ✓
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Profile Claimed</h1>
                <p class="text-sm text-slate-600">
                    You have claimed <strong>{{ $member->player_name }}</strong>
                    @if ($member->team)
                        in <strong>{{ $member->team->name }}</strong>
                    @endif
                    .
                </p>
                @if ($member->team)
                    <a href="{{ route('local-cricket.teams.show', ['slug' => $member->team->slug]) }}" wire:navigate
                       class="inline-flex items-center justify-center rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition">
                        View Team
                    </a>
                @endif
            @elseif ($state === 'ready_guest' && $member)
                <div class="mx-auto h-12 w-12 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-xl font-bold">
                    🏏
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Claim Your Player Profile</h1>
                <p class="text-sm text-slate-600">
                    You were invited to claim <strong>{{ $member->player_name }}</strong>
                    @if ($member->team)
                        for <strong>{{ $member->team->name }}</strong>
                    @endif
                    .
                </p>
                <button type="button" wire:click="redirectToLogin"
                        class="w-full inline-flex items-center justify-center rounded-xl bg-amber-500 px-5 py-3 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition cursor-pointer">
                    Continue with Google to Claim
                </button>
            @elseif ($state === 'expired')
                <div class="mx-auto h-12 w-12 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center text-xl font-bold">
                    !
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Invite Link Expired</h1>
                <p class="text-sm text-slate-600">{{ $message }}</p>
            @elseif ($state === 'used')
                <div class="mx-auto h-12 w-12 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-xl font-bold">
                    !
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Invite Link Already Used</h1>
                <p class="text-sm text-slate-600">{{ $message }}</p>
            @else
                <div class="mx-auto h-12 w-12 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center text-xl font-bold">
                    ?
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Invalid Invite Link</h1>
                <p class="text-sm text-slate-600">{{ $message }}</p>
            @endif

            <div class="pt-2">
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-xs font-bold text-slate-500 hover:text-amber-600 transition">
                    ← Back to Local Cricket
                </a>
            </div>
        </div>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
