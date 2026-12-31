<div class="rounded-sig bg-sig-bg border border-sig-line p-4 sm:p-5 shadow-sig space-y-5 text-sig-ink">
    @if($user)
        {{-- Header & Required Info Badge --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 border-b border-sig-line pb-3">
            <div>
                <h3 class="text-[14px] font-semibold text-sig-heading">Cricket profile</h3>
                <p class="text-[12px] text-sig-muted mt-0.5">Playing style, location, social links and your teams.</p>
            </div>

            @if($missingRequired)
                <span class="cw-chip bg-sig-danger-soft border border-sig-danger-line text-sig-danger shrink-0">
                    Complete: state, city &amp; age
                </span>
            @else
                <span class="cw-chip bg-sig-ok-soft border border-sig-ok-line text-sig-ok shrink-0">
                    ✓ Profile complete
                </span>
            @endif
        </div>

        {{-- Profile Form --}}
        <form wire:submit="saveProfile" class="space-y-5">
            {{-- 1. LinkedIn-Style Banner, Avatar & Username Editor --}}
            @php
                $existingBannerUrl = (!$removeBanner) ? $user->bannerUrl() : null;
            @endphp
            <div class="rounded-sig bg-sig-surface border border-sig-line overflow-hidden">
                {{-- Cover Banner Preview --}}
                <div class="relative w-full h-28 sm:h-36 overflow-hidden"
                     style="background: linear-gradient(120deg, #050E1A 0%, #132F6E 55%, #0B1F4A 100%);">
                    @if($profileBanner)
                        <img src="{{ $profileBanner->temporaryUrl() }}" alt="Banner preview" class="w-full h-full object-cover" />
                    @elseif($existingBannerUrl)
                        <img src="{{ $existingBannerUrl }}" alt="{{ $user->name }} banner" class="w-full h-full object-cover" />
                    @endif

                    <div class="absolute top-2.5 right-2.5 flex items-center gap-2">
                        @if($profileBanner || $existingBannerUrl)
                            <button
                                type="button"
                                wire:click="clearBanner"
                                class="inline-flex items-center min-h-[32px] px-2.5 rounded-lg bg-slate-900/75 hover:bg-rose-700/90 text-white text-[11px] font-semibold backdrop-blur-sm transition cursor-pointer"
                            >
                                Remove
                            </button>
                        @endif
                        <label class="inline-flex items-center min-h-[32px] px-3 rounded-lg bg-white/95 hover:bg-white text-slate-900 text-[11px] font-semibold shadow-sm cursor-pointer transition">
                            <span>{{ ($profileBanner || $existingBannerUrl) ? 'Change banner' : 'Add banner' }}</span>
                            <input type="file" wire:model="profileBanner" accept="image/png,image/jpeg,image/webp" class="sr-only" />
                        </label>
                    </div>
                </div>

                <div class="px-3.5 sm:px-4 pb-4 space-y-3.5">
                    {{-- Overlapping Profile Photo + Banner Guideline --}}
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 -mt-9 sm:-mt-10 relative">
                        <div class="flex items-end gap-3">
                            @if($profilePhoto)
                                <img src="{{ $profilePhoto->temporaryUrl() }}" alt="Preview" class="w-16 h-16 sm:w-20 sm:h-20 rounded-full object-cover border-4 border-white shadow-sig bg-white shrink-0" />
                            @else
                                <x-user-avatar :user="$user" size="lg" class="w-16 h-16 sm:w-20 sm:h-20 border-4 border-white shadow-sig bg-white shrink-0" />
                            @endif

                            <div class="pb-1">
                                <label class="cw-btn-secondary cursor-pointer">
                                    <span>Change photo</span>
                                    <input type="file" wire:model="profilePhoto" accept="image/png,image/jpeg,image/webp" class="sr-only" />
                                </label>
                                <div class="text-[11px] text-sig-faint mt-1">Photo: JPG, PNG, WEBP up to 2MB</div>
                                <div wire:loading wire:target="profilePhoto" class="text-[11px] text-sig-accent font-medium mt-0.5">Uploading photo…</div>
                                @error('profilePhoto') <div class="text-[11px] text-sig-danger font-medium mt-0.5">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="text-[11px] text-sig-faint sm:text-right pb-1">
                            <div><strong class="text-sig-muted">Banner size:</strong> 1200 × 300 px (4:1 ratio)</div>
                            <div>JPG, PNG, WEBP • Max <strong class="text-sig-muted">500 KB</strong></div>
                            <div wire:loading wire:target="profileBanner" class="text-sig-accent font-medium mt-0.5">Uploading banner…</div>
                            @error('profileBanner') <div class="text-sig-danger font-medium mt-0.5">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="space-y-3 min-w-0">
                    <div>
                        <label for="profileName" class="cw-label block mb-1">
                            Full name <span class="text-sig-danger">*</span>
                        </label>
                        <input
                            id="profileName"
                            type="text"
                            wire:model="name"
                            maxlength="100"
                            placeholder="Your full name"
                            class="cw-input"
                        />
                        @error('name') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="captainUsername" class="cw-label block mb-1">
                            Player name / handle <span class="text-sig-danger">*</span>
                        </label>
                        <input
                            id="captainUsername"
                            type="text"
                            wire:model="captainUsername"
                            maxlength="24"
                            placeholder="e.g. Rohit_45"
                            class="cw-input"
                        />
                        <div class="text-[11px] text-sig-faint mt-1">3–24 characters (letters, numbers, underscores only)</div>
                        @error('captainUsername') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                    </div>

                    @if($user && $user->player_code)
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1" x-data="{ copiedProfileId: false, copiedProfileLink: false }">
                            <button
                                type="button"
                                @click="navigator.clipboard.writeText('{{ $user->player_code }}').then(() => { copiedProfileId = true; setTimeout(() => copiedProfileId = false, 2000); })"
                                class="inline-flex items-center gap-2 min-h-[36px] px-3 rounded-sig bg-sig-subtle border border-sig-line text-[12px] font-mono font-semibold text-sig-heading hover:bg-sig-line transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sig-accent"
                            >
                                <span>ID: {{ $user->player_code }}</span>
                                <span x-show="!copiedProfileId" class="text-[11px] font-sans font-semibold text-sig-accent">Copy</span>
                                <span x-show="copiedProfileId" x-cloak class="text-[11px] font-sans font-semibold text-sig-ok">✓ Copied</span>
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
                                class="inline-flex items-center gap-1.5 min-h-[36px] px-3 rounded-sig bg-sig-accent hover:bg-sig-accent-hover text-white text-[12px] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sig-accent focus-visible:ring-offset-2"
                            >
                                <span x-show="!copiedProfileLink">Share profile</span>
                                <span x-show="copiedProfileLink" x-cloak>Link copied</span>
                            </button>
                        </div>
                    @endif
                    </div>
                </div>
            </div>

            {{-- 2. Mandatory Location & Age Section --}}
            <div class="space-y-3">
                <h4 class="cw-label">Location &amp; age (required)</h4>
                <div class="space-y-3">
                    <livewire:components.state-city-selector :state-id="$stateId" :city-id="$cityId" :required="true" />
                    @error('stateId') <div class="text-[11px] text-sig-danger font-medium">{{ $message }}</div> @enderror
                    @error('cityId') <div class="text-[11px] text-sig-danger font-medium">{{ $message }}</div> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="profileAge" class="block text-[11px] font-semibold text-sig-muted mb-1">
                            Age <span class="text-sig-danger">*</span>
                        </label>
                        <input
                            id="profileAge"
                            type="number"
                            min="8"
                            max="90"
                            wire:model="age"
                            placeholder="8 - 90"
                            class="cw-input"
                        />
                        @error('age') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            {{-- 3. Cricket Playing Style & Technique Selector --}}
            <div class="space-y-4">
                <h4 class="cw-label">Cricket playing style &amp; role</h4>

                {{-- Batting Style --}}
                <div>
                    <label class="block text-[11px] font-semibold text-sig-muted mb-1.5">Batting style</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach($battingStyles as $key => $label)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="battingStyle" value="{{ $key }}" class="peer sr-only" />
                                <div class="px-3 min-h-[44px] flex items-center justify-center rounded-sig border border-sig-line-strong bg-sig-surface text-[12px] font-medium text-sig-ink text-center transition peer-checked:border-sig-accent peer-checked:bg-sig-accent-soft peer-checked:text-sig-accent peer-focus-visible:ring-2 peer-focus-visible:ring-sig-accent">
                                    {{ $label }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('battingStyle') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                </div>

                {{-- Bowling Style --}}
                <div>
                    <label class="block text-[11px] font-semibold text-sig-muted mb-1.5">Bowling style</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($bowlingStyles as $key => $label)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="bowlingStyle" value="{{ $key }}" class="peer sr-only" />
                                <div class="px-3 min-h-[44px] flex items-center justify-center rounded-sig border border-sig-line-strong bg-sig-surface text-[12px] font-medium text-sig-ink text-center transition peer-checked:border-sig-accent peer-checked:bg-sig-accent-soft peer-checked:text-sig-accent peer-focus-visible:ring-2 peer-focus-visible:ring-sig-accent">
                                    {{ $label }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('bowlingStyle') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                </div>

                {{-- Playing Role --}}
                <div>
                    <label class="block text-[11px] font-semibold text-sig-muted mb-1.5">Technique / playing role</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($playingRoles as $key => $label)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model="playingRole" value="{{ $key }}" class="peer sr-only" />
                                <div class="px-3 min-h-[44px] flex items-center justify-center rounded-sig border border-sig-line-strong bg-sig-surface text-[12px] font-medium text-sig-ink text-center transition peer-checked:border-sig-accent peer-checked:bg-sig-accent-soft peer-checked:text-sig-accent peer-focus-visible:ring-2 peer-focus-visible:ring-sig-accent">
                                    {{ $label }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('playingRole') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- 4. Social Media Accounts --}}
            <div class="space-y-3">
                <h4 class="cw-label">Social media links</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="instagramUrl" class="block text-[11px] font-semibold text-sig-muted mb-1">Instagram (handle or URL)</label>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 min-h-[44px] flex items-center rounded-sig bg-sig-subtle border border-sig-line text-sig-muted text-[11px] font-semibold">IG</span>
                            <input
                                id="instagramUrl"
                                type="text"
                                wire:model="instagramUrl"
                                placeholder="e.g. rohit_cricket or https://instagram.com/..."
                                class="cw-input flex-1"
                            />
                        </div>
                        @error('instagramUrl') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="youtubeUrl" class="block text-[11px] font-semibold text-sig-muted mb-1">YouTube (channel or URL)</label>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 min-h-[44px] flex items-center rounded-sig bg-sig-subtle border border-sig-line text-sig-muted text-[11px] font-semibold">YT</span>
                            <input
                                id="youtubeUrl"
                                type="text"
                                wire:model="youtubeUrl"
                                placeholder="e.g. https://youtube.com/@..."
                                class="cw-input flex-1"
                            />
                        </div>
                        @error('youtubeUrl') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="facebookUrl" class="block text-[11px] font-semibold text-sig-muted mb-1">Facebook (handle or URL)</label>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 min-h-[44px] flex items-center rounded-sig bg-sig-subtle border border-sig-line text-sig-muted text-[11px] font-semibold">FB</span>
                            <input
                                id="facebookUrl"
                                type="text"
                                wire:model="facebookUrl"
                                placeholder="e.g. rohit.cricket or https://facebook.com/..."
                                class="cw-input flex-1"
                            />
                        </div>
                        @error('facebookUrl') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                @if($user->instagram_url || $user->youtube_url || $user->facebook_url)
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if($user->instagram_url)
                            <a href="{{ $user->instagram_url }}" target="_blank" rel="noopener noreferrer" class="cw-chip bg-sig-surface border border-sig-line text-sig-accent hover:bg-sig-accent-soft transition">
                                <span>Instagram</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                        @endif
                        @if($user->youtube_url)
                            <a href="{{ $user->youtube_url }}" target="_blank" rel="noopener noreferrer" class="cw-chip bg-sig-surface border border-sig-line text-sig-accent hover:bg-sig-accent-soft transition">
                                <span>YouTube</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                        @endif
                        @if($user->facebook_url)
                            <a href="{{ $user->facebook_url }}" target="_blank" rel="noopener noreferrer" class="cw-chip bg-sig-surface border border-sig-line text-sig-accent hover:bg-sig-accent-soft transition">
                                <span>Facebook</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- WhatsApp Number & Privacy --}}
            <div class="space-y-3 pt-3 border-t border-sig-line">
                <h4 class="cw-label">WhatsApp contact</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="whatsappNumber" class="block text-[11px] font-semibold text-sig-muted mb-1">WhatsApp number</label>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 min-h-[44px] flex items-center rounded-sig bg-sig-subtle border border-sig-line text-sig-muted text-[11px] font-semibold">+91</span>
                            <input
                                id="whatsappNumber"
                                type="tel"
                                maxlength="10"
                                wire:model="whatsappNumber"
                                placeholder="10-digit number"
                                class="cw-input flex-1"
                            />
                        </div>
                        @error('whatsappNumber') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="whatsappVisibility" class="block text-[11px] font-semibold text-sig-muted mb-1">Privacy</label>
                        <select
                            id="whatsappVisibility"
                            wire:model="whatsappVisibility"
                            class="cw-input"
                        >
                            <option value="hide">Hide</option>
                            <option value="teammates">Show to Teammates Only</option>
                        </select>
                        @error('whatsappVisibility') <div class="text-[11px] text-sig-danger font-medium mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                @if(!empty($matchingUnclaimedProfiles))
                    <div class="mt-3 rounded-sig border border-sig-line bg-sig-surface p-3.5 space-y-2.5">
                        <div class="text-[12px] font-semibold text-sig-heading">
                            Matching unclaimed player {{ count($matchingUnclaimedProfiles) === 1 ? 'profile' : 'profiles' }} found
                        </div>
                        @foreach($matchingUnclaimedProfiles as $match)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-sig border border-sig-line bg-sig-subtle p-3">
                                <div class="text-[12px] text-sig-ink">
                                    <span class="font-semibold">{{ $match['player_name'] }}</span>
                                    <span class="text-sig-muted"> &bull; {{ $match['team_name'] }}</span>
                                    @if(!empty($match['playing_role']))
                                        <span class="text-sig-faint"> ({{ $match['playing_role'] }})</span>
                                    @endif
                                </div>
                                <button type="button"
                                        wire:click="claimMatchingProfile({{ $match['id'] }})"
                                        class="cw-btn-primary min-h-[36px] px-3 text-[12px] shrink-0">
                                    Claim this profile
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Save Button & Toast --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-sig-line">
                <div>
                    @if($successMessage)
                        <span class="cw-chip bg-sig-ok-soft border border-sig-ok-line text-sig-ok" role="status">
                            <span>✓</span>
                            <span>{{ $successMessage }}</span>
                        </span>
                    @endif
                    @if($errorMessage)
                        <span class="cw-chip bg-sig-danger-soft border border-sig-danger-line text-sig-danger" role="alert">
                            <span>{{ $errorMessage }}</span>
                        </span>
                    @endif
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="cw-btn-primary ml-auto"
                >
                    <span wire:loading.remove wire:target="saveProfile">Save cricket profile</span>
                    <span wire:loading wire:target="saveProfile">Saving…</span>
                </button>
            </div>
        </form>

        {{-- 5. My Teams & Leave Team Section --}}
        <div class="pt-4 border-t border-sig-line space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="cw-label">Teams listed in</h4>
                <span class="text-[11px] font-medium text-sig-muted tabular-nums">{{ count($teams) }} {{ \Illuminate\Support\Str::plural('Team', count($teams)) }}</span>
            </div>

            @if($teamActionMessage)
                <div class="rounded-sig bg-sig-ok-soft border border-sig-ok-line px-3 py-2 text-[12px] font-medium text-sig-ok" role="status">
                    {{ $teamActionMessage }}
                </div>
            @endif
            @if($teamActionError)
                <div class="rounded-sig bg-sig-danger-soft border border-sig-danger-line px-3 py-2 text-[12px] font-medium text-sig-danger" role="alert">
                    {{ $teamActionError }}
                </div>
            @endif

            @if(empty($teams))
                <div class="p-4 rounded-sig bg-sig-surface border border-dashed border-sig-line-strong text-center">
                    <p class="text-[12px] font-medium text-sig-ink">Not listed in any team yet</p>
                    <p class="text-[11px] text-sig-muted mt-1">Create a team or join one via an invite link, and it will appear here.</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($teams as $team)
                        <div class="rounded-sig bg-sig-surface border border-sig-line overflow-hidden flex flex-col justify-between">
                            <a href="{{ !empty($team['slug']) ? route('local-cricket.teams.show', $team['slug']) : '#' }}" wire:navigate class="block p-3.5 space-y-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if(!empty($team['logo_path']))
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($team['logo_path']) }}" alt="{{ $team['name'] }}" class="w-10 h-10 rounded-sig object-cover border border-sig-line bg-sig-surface shrink-0" />
                                    @else
                                        <div class="w-10 h-10 rounded-sig bg-sig-accent-soft border border-sig-accent/25 text-sig-accent flex items-center justify-center font-semibold text-[12px] shrink-0">
                                            {{ strtoupper(substr($team['name'], 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-[13px] font-semibold text-sig-heading truncate">{{ $team['name'] }}</span>
                                            @if(!empty($team['is_admin']))
                                                <span class="cw-chip bg-sig-accent-soft text-sig-accent">Admin</span>
                                            @endif
                                            @if($team['is_captain'] || $team['is_vice_captain'] || empty($team['is_admin']))
                                                <span class="cw-chip {{ $team['is_captain'] ? 'bg-sig-accent-soft text-sig-accent' : ($team['is_vice_captain'] ? 'bg-sig-ok-soft text-sig-ok' : 'bg-sig-subtle text-sig-muted') }}">
                                                    {{ $team['badge'] }}
                                                </span>
                                            @endif
                                        </div>
                                        @if(!empty($team['city']) || !empty($team['state']))
                                            <div class="text-[11px] text-sig-faint mt-0.5 truncate">
                                                {{ collect([$team['city'], $team['state']])->filter()->implode(', ') }}
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-sig-line text-center">
                                    <div>
                                        <div class="text-[10px] uppercase tracking-wider text-sig-faint font-semibold">Played</div>
                                        <div class="text-[13px] font-semibold text-sig-heading tabular-nums">{{ $team['matches_played'] ?? 0 }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] uppercase tracking-wider text-sig-faint font-semibold">Won</div>
                                        <div class="text-[13px] font-semibold text-sig-ok tabular-nums">{{ $team['matches_won'] ?? 0 }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] uppercase tracking-wider text-sig-faint font-semibold">Lost</div>
                                        <div class="text-[13px] font-semibold text-sig-danger tabular-nums">{{ $team['matches_lost'] ?? 0 }}</div>
                                    </div>
                                </div>
                            </a>

                            <div class="px-3.5 py-2 border-t border-sig-line bg-sig-subtle flex items-center justify-between gap-2">
                                @if(!empty($team['slug']))
                                    <a
                                        href="{{ route('local-cricket.teams.show', $team['slug']) }}"
                                        wire:navigate
                                        class="text-[11px] font-semibold text-sig-accent hover:underline"
                                    >
                                        View all players &rarr;
                                    </a>
                                @endif
                                @if(empty($team['is_admin']))
                                    @if($confirmLeaveTeamId === $team['id'])
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="leaveTeam({{ $team['id'] }})"
                                                class="cw-btn-danger min-h-[36px] px-2.5 text-[11px]"
                                            >
                                                Confirm
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="cancelLeave"
                                                class="cw-btn-quiet min-h-[36px] px-2.5 text-[11px]"
                                            >
                                                Cancel
                                            </button>
                                        </div>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="confirmLeave({{ $team['id'] }})"
                                            class="cw-btn-danger-outline min-h-[36px] px-2.5 text-[11px]"
                                        >
                                            Leave team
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
