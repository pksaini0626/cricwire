<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />
    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
    <div class="max-w-4xl mx-auto">
        <x-organizer-nav />
        <div class="mb-4">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-amber-700 transition">
                ← Back to Local Cricket
            </a>
        </div>
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Create Local Tournament</h1>
                <p class="text-sm text-slate-600 mt-1">Set up a new tournament on cricwire.in</p>
            </div>
            <a href="{{ route('local-cricket.tournaments.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:text-slate-900 text-sm">
                All Tournaments
            </a>
        </div>

        <x-local-cricket-disclaimer class="mb-6" />

        <form wire:submit="save" class="space-y-6 bg-white/95 border border-slate-200 rounded-2xl p-6 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Tournament Category *</label>
                    <select wire:model="category" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Tournament Name *</label>
                    <input type="text" wire:model="name" placeholder="e.g. Mumbai Monsoon Cup 2026" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                    @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Ball Type *</label>
                    <select wire:model="ball_type" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                        @foreach($ballTypes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('ball_type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Match Type *</label>
                    <select wire:model.live="match_type" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                        @foreach($matchTypes as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    @error('match_type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Pitch Type *</label>
                    <select wire:model="pitch_type" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                        @foreach($pitchTypes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('pitch_type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Squad (Players Per Side) *</label>
                    <select wire:model.live="squad_size_option" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                        <option value="11">11 Players (Standard)</option>
                        <option value="10">10 Players</option>
                        <option value="9">9 Players</option>
                        <option value="8">8 Players</option>
                        <option value="7">7 Players</option>
                        <option value="6">6 Players</option>
                        <option value="5">5 Players</option>
                        <option value="other">Other</option>
                    </select>
                    @error('squad_size_option') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror

                    @if($squad_size_option === 'other')
                        <input type="number" min="2" max="25" wire:model="custom_players_per_side" placeholder="Enter players per side (2-25)" class="mt-2 w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                        @error('custom_players_per_side') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    @endif
                </div>
            </div>

            {{-- Dynamic Overs / Balls / Pairs Config --}}
            <div class="p-4 rounded-xl bg-white/90 border border-slate-200">
                @if($match_type === 'box_cricket')
                    <label class="block text-xs font-semibold uppercase tracking-wider text-amber-700 mb-2">Box Cricket Overs (4 to 8) *</label>
                    <input type="number" min="4" max="8" wire:model="max_overs" class="w-40 rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                    @error('max_overs') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                @elseif($match_type === 'limited_overs')
                    <label class="block text-xs font-semibold uppercase tracking-wider text-amber-700 mb-2">Limited Overs (5 to 50) *</label>
                    <div class="flex flex-wrap gap-2 mb-3">
                        @foreach($limitedPresets as $ov => $label)
                            <button type="button" wire:click="$set('max_overs', {{ $ov }})"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium border {{ $max_overs == $ov ? 'bg-amber-500 text-slate-950 border-amber-400' : 'bg-white text-slate-700 border-slate-300 hover:border-slate-500' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <input type="number" min="5" max="50" wire:model="max_overs" class="w-40 rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                    @error('max_overs') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                @elseif($match_type === 'pair_cricket')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-amber-700 mb-2">Pairs Count (2 to 6) *</label>
                            <input type="number" min="2" max="6" wire:model="pairs_count" class="w-full rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                            @error('pairs_count') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-amber-700 mb-2">Overs Per Pair (2 to 5) *</label>
                            <input type="number" min="2" max="5" wire:model="overs_per_pair" class="w-full rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                            @error('overs_per_pair') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @elseif($match_type === 'test_match')
                    <p class="text-sm text-emerald-700 font-medium">Test Match: Unlimited overs, max 2 innings per team.</p>
                @elseif($match_type === 'the_hundred')
                    <p class="text-sm text-emerald-700 font-medium">The Hundred: 100 balls per innings (no overs counting, max 20 balls per bowler).</p>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Extra Organisers (comma separated)</label>
                    <input type="text" wire:model="organizer_names_input" placeholder="e.g. Rahul Sharma, Amit Patel" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Umpires (comma separated)</label>
                    <input type="text" wire:model="umpires_input" placeholder="e.g. Suresh Raina, Vikram Singh" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">First Prize</label>
                    <input type="text" wire:model="prize_first" placeholder="e.g. â‚¹25,000 + Trophy" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Second Prize</label>
                    <input type="text" wire:model="prize_second" placeholder="e.g. â‚¹10,000" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Third Prize</label>
                    <input type="text" wire:model="prize_third" placeholder="e.g. â‚¹5,000" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500">
                </div>
            </div>

            <div class="space-y-4">
                <livewire:components.state-city-selector :state-id="$stateId" :city-id="$cityId" :required="true" />
                @error('stateId') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                @error('cityId') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Ground Name *</label>
                    <input type="text" wire:model="ground_name" placeholder="e.g. Sector 16 Stadium" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                    @error('ground_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Ground Address</label>
                    <input type="text" wire:model="ground_address" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Entry Fee (₹ per team) *</label>
                    <input type="number" min="1" step="1" wire:model="entry_fee_amount" placeholder="e.g. 500" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                    <p class="text-[11px] text-slate-500 mt-1">Payment site par nahi liya jayega, ye sirf dikhane ke liye hai.</p>
                    @error('entry_fee_amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Max Teams (Optional)</label>
                    <input type="number" min="2" max="256" wire:model="max_teams" placeholder="e.g. 16" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:outline-none">
                    @error('max_teams') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Start Date</label>
                    <input type="date" wire:model="start_date" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">End Date</label>
                    <input type="date" wire:model="end_date" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Entry Closing Date &amp; Time</label>
                    <input type="datetime-local" wire:model="entry_deadline" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500">
                    <p class="text-[11px] text-slate-500 mt-1">No new team entries will be accepted after this date &amp; time.</p>
                    @error('entry_deadline') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Tournament Rules</label>
                <textarea wire:model="tournament_rules" rows="4" placeholder="Enter tournament rules & regulations..." class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Tournament Banner</label>
                    <label class="flex flex-col items-center justify-center w-full min-h-[140px] rounded-xl border-2 border-dashed border-slate-700 bg-slate-900 hover:bg-slate-800 text-white cursor-pointer transition p-4 text-center">
                        <svg class="w-9 h-9 text-amber-400 mb-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
                        </svg>
                        <span class="text-sm font-bold">Upload Tournament Banner</span>
                        <span class="text-[11px] text-slate-300 mt-1">Click to choose image</span>
                        <input type="file" wire:model="banner" accept="image/jpeg,image/png,image/webp" class="hidden">
                    </label>
                    <p class="text-[11px] text-slate-600 mt-1.5">Banner size: 900 x 350 px recommended. Max file size: 300 KB. JPG, PNG ya WebP.</p>
                    @if($banner)
                        <div class="mt-2 space-y-1.5">
                            <div class="relative w-full aspect-[900/350] rounded-lg overflow-hidden border border-slate-300 bg-slate-900">
                                <img src="{{ $banner->temporaryUrl() }}" class="w-full h-full object-cover" alt="Banner preview">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                                <span class="absolute bottom-2 left-3 text-xs font-bold text-white drop-shadow">{{ $name ?: 'Tournament Preview' }}</span>
                            </div>
                            <button type="button" wire:click="$set('banner', null)" class="text-xs font-semibold text-rose-600 hover:underline">Remove Banner</button>
                        </div>
                    @elseif($editingTournament?->banner_path)
                        <div class="mt-2 relative w-full aspect-[900/350] rounded-lg overflow-hidden border border-slate-300 bg-slate-900">
                            <img src="{{ asset('storage/' . $editingTournament->banner_path) }}" class="w-full h-full object-cover" alt="Current banner">
                        </div>
                    @endif
                    @error('banner') <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Logo (max 100KB)</label>
                    <input type="file" wire:model="logo" accept="image/*" class="text-xs text-slate-600">
                    @if($logo)
                        <img src="{{ $logo->temporaryUrl() }}" class="mt-2 h-20 w-20 object-cover rounded-xl border border-slate-300" alt="Logo preview">
                    @endif
                    @error('logo') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed">
                CricWire does not charge any fee for tournaments. This feature is completely free. To avoid financial fraud, please confirm all details with the organiser before making any payment. CricWire is not responsible for any payment made to the organiser.
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm transition">
                    Create Tournament
                </button>
            </div>
        </form>
    </div>
    </main>
    <x-footer />

</div>
