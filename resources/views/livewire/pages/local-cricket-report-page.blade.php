<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />
    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-xs font-semibold text-slate-600 hover:text-amber-700 transition">
                    ← Back to Local Cricket
                </a>
                <a href="{{ route('local-cricket.landing') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-600 transition">
                    Local Cricket
                </a>
            </div>
            <span class="rounded-full border border-rose-500/30 bg-rose-500/10 px-3 py-1 text-[11px] font-bold text-rose-700">
                Fraud &amp; Safety Report
            </span>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Report Organiser / Fraud</h1>
                <p class="mt-1 text-sm text-slate-600">
                    CricWire Local Cricket is 100% free. Report anyone asking for fees, running fake tournaments, or abusing the platform.
                </p>
            </div>

            @if($tournament || $reportedUser)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs space-y-1">
                    @if($tournament)
                        <div><span class="text-slate-600">Tournament:</span> <span class="font-semibold text-slate-900">{{ $tournament->name }}</span></div>
                    @endif
                    @if($reportedUser)
                        <div><span class="text-slate-600">Reported Organiser/Creator:</span> <span class="font-semibold text-amber-700">{{ $reportedUser->name }}</span></div>
                    @endif
                </div>
            @endif

            @if($submitted)
                <div class="rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-5 text-sm text-emerald-700 space-y-2">
                    <div class="font-bold text-base">Thank you — Report Submitted</div>
                    <p>Our admin team has received your report and will review it shortly. If the organiser is found violating our zero-fees policy, their privileges will be suspended immediately.</p>
                    <div class="pt-2">
                        <a href="{{ route('local-cricket.tournaments.index') }}" class="inline-flex items-center rounded-xl bg-emerald-500 px-4 py-2 text-xs font-bold text-slate-950 hover:bg-emerald-400 transition">
                            Browse Tournaments
                        </a>
                    </div>
                </div>
            @else
                <form wire:submit="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Reason *</label>
                        <select wire:model="reason" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-400 focus:outline-none">
                            @foreach($reasons as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('reason') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Details *</label>
                        <textarea wire:model="details" rows="4" placeholder="Describe what happened (e.g. organiser asked for â‚¹500 registration fee in CricWire's name)..."
                                  class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-amber-400 focus:outline-none"></textarea>
                        @error('details') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Your Contact Info (Optional — Phone or Email)</label>
                        <input type="text" wire:model="contact_info" placeholder="Optional phone or email if admin needs follow-up"
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-amber-400 focus:outline-none">
                        @error('contact_info') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-rose-600 px-5 py-3 text-sm font-bold text-white hover:bg-rose-700 transition cursor-pointer">
                        Submit Fraud Report
                    </button>
                </form>
            @endif
        </div>
    </div>
    </main>
    <x-footer />
    <x-bottom-nav />
</div>
