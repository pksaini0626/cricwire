<div class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-5 shadow-xl">
        <div class="flex items-center justify-between">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-xs font-semibold text-slate-400 hover:text-amber-400 transition">
                â† Back to Local Cricket
            </a>
        </div>
        <div class="space-y-1 text-center">
            <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-semibold uppercase tracking-wider">
                Scorer Invite
            </span>
            <h1 class="text-xl font-bold text-white pt-1">
                {{ $match->teamA?->name ?? 'Team A' }} vs {{ $match->teamB?->name ?? 'Team B' }}
            </h1>
            <p class="text-xs text-slate-400">
                Enter the 4-digit secret PIN shared by the match organiser to access the scorer panel for this match.
            </p>
        </div>

        <form wire:submit.prevent="verifyPin" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">4-Digit Secret PIN</label>
                <input
                    type="password"
                    inputmode="numeric"
                    maxlength="4"
                    wire:model="pin"
                    placeholder="â€¢â€¢â€¢â€¢"
                    autofocus
                    class="w-full text-center text-2xl tracking-[0.6em] rounded-xl bg-slate-950 border border-slate-700 px-4 py-3 text-white focus:border-emerald-500 focus:ring-emerald-500"
                >
                @error('pin')
                    <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm transition">
                Verify PIN &amp; Open Scorer Panel
            </button>
        </form>
    </div>
</div>
