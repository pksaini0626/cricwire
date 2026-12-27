<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />
    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
    <div class="max-w-4xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-amber-400 transition">
                ← Back to Local Cricket
            </a>
        </div>
        <x-local-cricket-disclaimer class="mb-6" />
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Create Normal Match</h1>
            <p class="text-sm text-slate-400 mt-1">Schedule a standalone local cricket match without a tournament</p>
        </div>

        <form wire:submit="save" class="space-y-6 bg-white/95 border border-slate-200 rounded-2xl p-6 shadow-xl">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Match Type *</label>
                    <select wire:model.live="match_type" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                        @foreach($matchTypes as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Ground Name</label>
                    <input type="text" wire:model="ground_name" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">City</label>
                    <input type="text" wire:model="ground_city" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                </div>
            </div>

            {{-- Dynamic Overs / Balls / Pairs --}}
            <div class="p-4 rounded-xl bg-white/90 border border-slate-200">
                @if($match_type === 'box_cricket')
                    <label class="block text-xs font-semibold uppercase tracking-wider text-amber-400 mb-2">Box Cricket Overs (4 to 8) *</label>
                    <input type="number" min="4" max="8" wire:model="max_overs" class="w-40 rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                    @error('max_overs') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                @elseif($match_type === 'limited_overs')
                    <label class="block text-xs font-semibold uppercase tracking-wider text-amber-400 mb-2">Limited Overs (5 to 50) *</label>
                    <div class="flex flex-wrap gap-2 mb-3">
                        @foreach($limitedPresets as $ov => $label)
                            <button type="button" wire:click="$set('max_overs', {{ $ov }})"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium border {{ $max_overs == $ov ? 'bg-amber-500 text-slate-950 border-amber-400' : 'bg-white text-slate-300 border-slate-300' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <input type="number" min="5" max="50" wire:model="max_overs" class="w-40 rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                    @error('max_overs') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                @elseif($match_type === 'pair_cricket')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-amber-400 mb-2">Pairs Count (2 to 6) *</label>
                            <input type="number" min="2" max="6" wire:model="pairs_count" class="w-full rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-amber-400 mb-2">Overs Per Pair (2 to 5) *</label>
                            <input type="number" min="2" max="5" wire:model="overs_per_pair" class="w-full rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                        </div>
                    </div>
                @elseif($match_type === 'test_match')
                    <p class="text-sm text-emerald-400 font-medium">Test Match: Unlimited overs, max 2 innings per team.</p>
                @elseif($match_type === 'the_hundred')
                    <p class="text-sm text-emerald-400 font-medium">The Hundred: 100 balls per innings.</p>
                @endif
            </div>

            {{-- Teams & Captains --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-amber-400">Team A *</label>
                    <select wire:model.live="team_a_id" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        <option value="">Select Team A...</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </select>
                    @error('team_a_id') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

                    @if($team_a_id)
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Captain (Match Only)</label>
                            <select wire:model="team_a_captain_id" class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900">
                                <option value="">-- None --</option>
                                @foreach($teamAMembers as $member)
                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Vice Captain (Optional)</label>
                            <select wire:model="team_a_vice_captain_id" class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900">
                                <option value="">-- None --</option>
                                @foreach($teamAMembers as $member)
                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-emerald-400">Team B *</label>
                    <select wire:model.live="team_b_id" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        <option value="">Select Team B...</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </select>
                    @error('team_b_id') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

                    @if($team_b_id)
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Captain (Match Only)</label>
                            <select wire:model="team_b_captain_id" class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900">
                                <option value="">-- None --</option>
                                @foreach($teamBMembers as $member)
                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Vice Captain (Optional)</label>
                            <select wire:model="team_b_vice_captain_id" class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900">
                                <option value="">-- None --</option>
                                @foreach($teamBMembers as $member)
                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Scorers & Schedule --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Scorer 1 (username) *</label>
                    <input type="text" wire:model="scorer_1_username" placeholder="captain_username" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                    @error('scorer_1_username') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Scorer 2 (backup)</label>
                    <input type="text" wire:model="scorer_2_username" placeholder="captain_username" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                    @error('scorer_2_username') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Date / Time</label>
                    <input type="datetime-local" wire:model="scheduled_at" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm transition">
                    Create Match
                </button>
            </div>
        </form>
    </div>
    </main>
    <x-footer />
    <x-bottom-nav />
</div>
