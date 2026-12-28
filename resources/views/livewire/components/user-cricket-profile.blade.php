<div class="rounded-2xl bg-white border border-slate-300 p-4 sm:p-6 shadow-sm space-y-6 text-slate-900">
    @if($user)
        {{-- Header & Required Info Badge --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 pb-4">
            <div>
                <h3 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>🏏</span>
                    <span>Cricket Profile</span>
                </h3>
                <p class="text-xs text-slate-700 mt-0.5">Customize your playing style, location, social links, and squad memberships.</p>
            </div>

            @if($missingRequired)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-100 border border-amber-400 text-amber-900 text-[11px] font-black uppercase tracking-wider shrink-0">
                    <span>⚠️</span>
                    <span>Complete Required Info: State, City &amp; Age</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-100 border border-emerald-400 text-emerald-900 text-[11px] font-black uppercase tracking-wider shrink-0">
                    <span>✓</span>
                    <span>Profile Complete</span>
                </span>
            @endif
        </div>

        {{-- Profile Form --}}
        <form wire:submit="saveProfile" class="space-y-6">
            {{-- 1. Avatar & Username Editor --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="flex items-center gap-4">
                    @if($profilePhoto)
                        <img src="{{ $profilePhoto->temporaryUrl() }}" alt="Preview" class="w-16 h-16 rounded-full object-cover border-2 border-amber-400 shadow-lg" />
                    @else
                        <x-user-avatar :user="$user" size="lg" class="ring-2 ring-amber-400/30" />
                    @endif

                    <div>
                        <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-300 text-xs font-bold text-slate-200 cursor-pointer transition">
                            <span>📷</span>
                            <span>Change Photo</span>
                            <input type="file" wire:model="profilePhoto" accept="image/png,image/jpeg,image/webp" class="hidden" />
                        </label>
                        <div class="text-[11px] text-slate-500 mt-1">JPG, PNG, WEBP up to 2MB</div>
                        <div wire:loading wire:target="profilePhoto" class="text-[11px] text-amber-300 font-semibold mt-1">Uploading preview...</div>
                        @error('profilePhoto') <div class="text-[11px] text-rose-400 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="flex-1 sm:ml-4 space-y-3">
                    <div>
                        <label for="profileName" class="block text-xs font-bold uppercase tracking-wider text-slate-800 mb-1.5">
                            Full Name <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="profileName"
                            type="text"
                            wire:model="name"
                            maxlength="100"
                            placeholder="Your full name"
                            class="w-full bg-white border border-slate-400 focus:border-amber-500 rounded-xl px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400"
                        />
                        @error('name') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="captainUsername" class="block text-xs font-bold uppercase tracking-wider text-slate-800 mb-1.5">
                            Player Name / Handle <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="captainUsername"
                            type="text"
                            wire:model="captainUsername"
                            maxlength="24"
                            placeholder="e.g. Rohit_45"
                            class="w-full bg-white border border-slate-400 focus:border-amber-500 rounded-xl px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400"
                        />
                        <div class="text-[11px] text-slate-600 mt-1">3–24 characters (letters, numbers, underscores only)</div>
                        @error('captainUsername') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>

                    @if($user && $user->player_code)
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1" x-data="{ copiedProfileId: false, copiedProfileLink: false }">
                            <button
                                type="button"
                                @click="navigator.clipboard.writeText('{{ $user->player_code }}').then(() => { copiedProfileId = true; setTimeout(() => copiedProfileId = false, 2000); })"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-mono font-bold text-amber-300 hover:border-amber-500/50 transition"
                            >
                                <span>ID: {{ $user->player_code }}</span>
                                <span x-show="!copiedProfileId" class="text-slate-400">📋</span>
                                <span x-show="copiedProfileId" x-cloak class="text-emerald-400">✓ Copied</span>
                            </button>

                            <button
                                type="button"
                                @click="
                                    const url = '{{ url('/more?add_friend=' . $user->player_code . '&ref=' . $user->player_code) }}';
                                    if (navigator.share) {
                                        navigator.share({ title: 'Join me on Cricwire!', text: 'My Player ID: {{ $user->player_code }}', url }).catch(() => {});
                                    } else {
                                        navigator.clipboard.writeText(url).then(() => { copiedProfileLink = true; setTimeout(() => copiedProfileLink = false, 2000); });
                                    }
                                "
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black transition active:scale-95"
                            >
                                <span x-show="!copiedProfileLink">Share Profile</span>
                                <span x-show="copiedProfileLink" x-cloak>Link copied</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            {{-- 2. Mandatory Location & Age Section --}}
            <div class="space-y-3">
                <h4 class="text-xs font-black uppercase tracking-wider text-amber-800">Location &amp; Age (Required)</h4>
                <div class="space-y-3">
                    <livewire:components.state-city-selector :state-id="$stateId" :city-id="$cityId" :required="true" />
                    @error('stateId') <div class="text-[11px] text-rose-700 font-semibold">{{ $message }}</div> @enderror
                    @error('cityId') <div class="text-[11px] text-rose-700 font-semibold">{{ $message }}</div> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">

                    <div>
                        <label for="profileAge" class="block text-xs font-bold text-slate-800 mb-1">
                            Age <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="profileAge"
                            type="number"
                            min="8"
                            max="90"
                            wire:model="age"
                            placeholder="8 - 90"
                            class="w-full bg-white border border-slate-400 focus:border-amber-500 rounded-xl px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400"
                        />
                        @error('age') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            {{-- 3. Cricket Playing Style & Technique Selector --}}
            <div class="space-y-4">
                <h4 class="text-xs font-black uppercase tracking-wider text-emerald-800">Cricket Playing Style &amp; Role</h4>

                {{-- Batting Style --}}
                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-2">Batting Style</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach($battingStyles as $key => $label)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="battingStyle" value="{{ $key }}" class="peer sr-only" />
                                <div class="px-3.5 py-2.5 rounded-xl border border-slate-400 bg-white text-xs font-bold text-slate-800 text-center transition peer-checked:border-amber-600 peer-checked:bg-amber-100 peer-checked:text-amber-900">
                                    {{ $label }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('battingStyle') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                </div>

                {{-- Bowling Style --}}
                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-2">Bowling Style</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($bowlingStyles as $key => $label)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="bowlingStyle" value="{{ $key }}" class="peer sr-only" />
                                <div class="px-3 py-2 rounded-xl border border-slate-400 bg-white text-[11px] font-bold text-slate-800 text-center transition peer-checked:border-emerald-600 peer-checked:bg-emerald-100 peer-checked:text-emerald-900">
                                    {{ $label }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('bowlingStyle') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                </div>

                {{-- Playing Role --}}
                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-2">Technique / Playing Role</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($playingRoles as $key => $label)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="playingRole" value="{{ $key }}" class="peer sr-only" />
                                <div class="px-3 py-2.5 rounded-xl border border-slate-400 bg-white text-xs font-bold text-slate-800 text-center transition peer-checked:border-amber-600 peer-checked:bg-amber-100 peer-checked:text-amber-900">
                                    {{ $label }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('playingRole') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- 4. Social Media Accounts --}}
            <div class="space-y-3">
                <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Social Media Links</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="instagramUrl" class="block text-xs font-bold text-slate-800 mb-1">Instagram (Handle or URL)</label>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-2 rounded-xl bg-pink-100 border border-pink-300 text-pink-800 text-xs font-bold">IG</span>
                            <input
                                id="instagramUrl"
                                type="text"
                                wire:model="instagramUrl"
                                placeholder="e.g. rohit_cricket or https://instagram.com/..."
                                class="flex-1 bg-white border border-slate-400 focus:border-amber-500 rounded-xl px-3 py-2 text-sm text-slate-900 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400"
                            />
                        </div>
                        @error('instagramUrl') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="youtubeUrl" class="block text-xs font-bold text-slate-800 mb-1">YouTube (Channel or URL)</label>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-2 rounded-xl bg-red-100 border border-red-300 text-red-800 text-xs font-bold">YT</span>
                            <input
                                id="youtubeUrl"
                                type="text"
                                wire:model="youtubeUrl"
                                placeholder="e.g. https://youtube.com/@..."
                                class="flex-1 bg-white border border-slate-400 focus:border-amber-500 rounded-xl px-3 py-2 text-sm text-slate-900 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400"
                            />
                        </div>
                        @error('youtubeUrl') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="facebookUrl" class="block text-xs font-bold text-slate-800 mb-1">Facebook (Handle or URL)</label>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-2 rounded-xl bg-blue-100 border border-blue-300 text-blue-800 text-xs font-bold">FB</span>
                            <input
                                id="facebookUrl"
                                type="text"
                                wire:model="facebookUrl"
                                placeholder="e.g. rohit.cricket or https://facebook.com/..."
                                class="flex-1 bg-white border border-slate-400 focus:border-amber-500 rounded-xl px-3 py-2 text-sm text-slate-900 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400"
                            />
                        </div>
                        @error('facebookUrl') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                @if($user->instagram_url || $user->youtube_url || $user->facebook_url)
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if($user->instagram_url)
                            <a href="{{ $user->instagram_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-pink-500/15 border border-pink-500/30 text-pink-300 text-xs font-bold hover:bg-pink-500/25 transition">
                                <span>Instagram</span>
                                <span>↗</span>
                            </a>
                        @endif
                        @if($user->youtube_url)
                            <a href="{{ $user->youtube_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-500/15 border border-red-500/30 text-red-300 text-xs font-bold hover:bg-red-500/25 transition">
                                <span>YouTube</span>
                                <span>↗</span>
                            </a>
                        @endif
                        @if($user->facebook_url)
                            <a href="{{ $user->facebook_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/15 border border-blue-500/30 text-blue-300 text-xs font-bold hover:bg-blue-500/25 transition">
                                <span>Facebook</span>
                                <span>↗</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- WhatsApp Number & Privacy --}}
            <div class="space-y-3 pt-2 border-t border-slate-200/80">
                <h4 class="text-xs font-black uppercase tracking-wider text-emerald-800">WhatsApp Contact</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="whatsappNumber" class="block text-xs font-bold text-slate-800 mb-1">WhatsApp Number</label>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-2 rounded-xl bg-emerald-100 border border-emerald-300 text-emerald-800 text-xs font-bold">+91</span>
                            <input
                                id="whatsappNumber"
                                type="tel"
                                maxlength="10"
                                wire:model="whatsappNumber"
                                placeholder="10-digit number"
                                class="flex-1 bg-white border border-slate-400 focus:border-amber-500 rounded-xl px-3 py-2 text-sm text-slate-900 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-amber-400"
                            />
                        </div>
                        @error('whatsappNumber') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="whatsappVisibility" class="block text-xs font-bold text-slate-800 mb-1">Privacy</label>
                        <select
                            id="whatsappVisibility"
                            wire:model="whatsappVisibility"
                            class="w-full bg-white border border-slate-400 focus:border-amber-500 rounded-xl px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-400"
                        >
                            <option value="hide">Hide</option>
                            <option value="teammates">Show to Teammates Only</option>
                        </select>
                        @error('whatsappVisibility') <div class="text-[11px] text-rose-700 font-semibold mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                @if(!empty($matchingUnclaimedProfiles))
                    <div class="mt-3 rounded-xl border border-amber-500/40 bg-amber-500/10 p-3.5 space-y-2.5">
                        <div class="text-xs font-extrabold text-amber-300">
                            Matching Unclaimed Player {{ count($matchingUnclaimedProfiles) === 1 ? 'Profile' : 'Profiles' }} Found
                        </div>
                        @foreach($matchingUnclaimedProfiles as $match)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-lg border border-amber-500/20 bg-white/80 p-3">
                                <div class="text-xs text-slate-800">
                                    <span class="font-bold">{{ $match['player_name'] }}</span>
                                    <span class="text-slate-600"> &bull; {{ $match['team_name'] }}</span>
                                    @if(!empty($match['playing_role']))
                                        <span class="text-slate-500"> ({{ $match['playing_role'] }})</span>
                                    @endif
                                </div>
                                <button type="button"
                                        wire:click="claimMatchingProfile({{ $match['id'] }})"
                                        class="inline-flex items-center justify-center rounded-lg bg-amber-500 px-3.5 py-1.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition shrink-0 cursor-pointer">
                                    Claim this profile
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Save Button & Toast --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <div>
                    @if($successMessage)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-bold">
                            <span>✓</span>
                            <span>{{ $successMessage }}</span>
                        </span>
                    @endif
                    @if($errorMessage)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs font-bold">
                            <span>{{ $errorMessage }}</span>
                        </span>
                    @endif
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-slate-950 text-xs font-black uppercase tracking-wider shadow-lg shadow-amber-500/20 transition active:scale-95"
                >
                    <span wire:loading.remove wire:target="saveProfile">Save Cricket Profile</span>
                    <span wire:loading wire:target="saveProfile">Saving...</span>
                </button>
            </div>
        </form>

        {{-- 5. My Teams & Leave Team Section --}}
        <div class="pt-5 border-t border-slate-200 space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-xs font-black uppercase tracking-wider text-slate-300">Teams Listed In</h4>
                <span class="text-[11px] font-bold text-slate-500">{{ count($teams) }} {{ \Illuminate\Support\Str::plural('Team', count($teams)) }}</span>
            </div>

            @if($teamActionMessage)
                <div class="px-3.5 py-2 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-bold">
                    {{ $teamActionMessage }}
                </div>
            @endif
            @if($teamActionError)
                <div class="px-3.5 py-2 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs font-bold">
                    {{ $teamActionError }}
                </div>
            @endif

            @if(empty($teams))
                <div class="p-4 rounded-xl bg-slate-100/80 border border-slate-200 text-center text-xs text-slate-400 font-semibold">
                    Not listed in any team yet.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($teams as $team)
                        <div class="rounded-xl bg-white/90 border border-slate-200 hover:border-amber-500/40 transition overflow-hidden flex flex-col justify-between">
                            <a href="{{ !empty($team['slug']) ? route('local-cricket.teams.show', $team['slug']) : '#' }}" wire:navigate class="block p-3.5 space-y-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if(!empty($team['logo_path']))
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($team['logo_path']) }}" alt="{{ $team['name'] }}" class="w-11 h-11 rounded-xl object-cover border border-slate-300 bg-white shrink-0" />
                                    @else
                                        <div class="w-11 h-11 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 flex items-center justify-center font-black text-sm shrink-0">
                                            {{ strtoupper(substr($team['name'], 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-sm font-black text-white truncate">{{ $team['name'] }}</span>
                                            @if(!empty($team['is_admin']))
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">Admin</span>
                                            @endif
                                            @if($team['is_captain'] || $team['is_vice_captain'] || empty($team['is_admin']))
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider {{ $team['is_captain'] ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : ($team['is_vice_captain'] ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-slate-800 text-slate-300 border border-slate-300') }}">
                                                    {{ $team['badge'] }}
                                                </span>
                                            @endif
                                        </div>
                                        @if(!empty($team['city']) || !empty($team['state']))
                                            <div class="text-[11px] text-slate-400 mt-0.5 truncate">
                                                {{ collect([$team['city'], $team['state']])->filter()->implode(', ') }}
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-slate-200/80 text-center">
                                    <div>
                                        <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Played</div>
                                        <div class="text-sm font-black text-white tabular-nums">{{ $team['matches_played'] ?? 0 }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Won</div>
                                        <div class="text-sm font-black text-emerald-400 tabular-nums">{{ $team['matches_won'] ?? 0 }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Lost</div>
                                        <div class="text-sm font-black text-rose-400 tabular-nums">{{ $team['matches_lost'] ?? 0 }}</div>
                                    </div>
                                </div>
                            </a>

                            <div class="px-3.5 py-2.5 border-t border-slate-200/80 bg-slate-100/80 flex items-center justify-between gap-2">
                                @if(!empty($team['slug']))
                                    <a
                                        href="{{ route('local-cricket.teams.show', $team['slug']) }}"
                                        wire:navigate
                                        class="text-[11px] font-bold text-amber-300 hover:text-amber-200 transition"
                                    >
                                        View All Players &rarr;
                                    </a>
                                @endif
                                @if(empty($team['is_admin']))
                                    @if($confirmLeaveTeamId === $team['id'])
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="leaveTeam({{ $team['id'] }})"
                                                class="px-2.5 py-1 rounded-lg bg-rose-500 hover:bg-rose-400 text-white text-[11px] font-black transition"
                                            >
                                                Confirm
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="cancelLeave"
                                                class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-bold transition"
                                            >
                                                Cancel
                                            </button>
                                        </div>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="confirmLeave({{ $team['id'] }})"
                                            class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-300 text-[11px] font-bold transition"
                                        >
                                            Leave Team
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
