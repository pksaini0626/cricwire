<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <main class="max-w-4xl mx-auto px-4 py-6 space-y-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('local-cricket.landing') }}" class="text-xs text-slate-400 hover:text-slate-900">← Back to Local Cricket</a>
            <span class="px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/40 text-amber-300 text-xs font-bold">
                {{ $challenge->statusLabel() }}
            </span>
        </div>

        @if(session('challenge_status'))
            <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-3.5 text-xs text-emerald-300 font-medium">
                {{ session('challenge_status') }}
            </div>
        @endif

        @if(session('challenge_error'))
            <div class="rounded-xl bg-rose-500/10 border border-rose-500/30 p-3.5 text-xs text-rose-300 font-medium">
                {{ session('challenge_error') }}
            </div>
        @endif

        {{-- Main Ticket --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <h1 class="text-lg font-bold text-slate-900">
                    {{ $challenge->challengerTeam?->name }}
                    @if($challenge->opponentTeam)
                        <span class="text-slate-400 font-normal">vs</span> {{ $challenge->opponentTeam->name }}
                    @else
                        <span class="text-emerald-400 font-normal">• Open Challenge ({{ $challenge->target_district }})</span>
                    @endif
                </h1>
                @if($challenge->expires_at && in_array($challenge->status, \App\Models\TeamChallenge::ACTIVE_STATUSES, true))
                    <span class="text-[11px] text-slate-400">
                        Expires: {{ $challenge->expires_at->diffForHumans() }}
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs bg-slate-100/80 rounded-xl p-3.5 border border-slate-200">
                <div>
                    <div class="text-slate-500">Date & Time</div>
                    <div class="font-semibold text-slate-900">{{ $challenge->match_date?->format('d M Y') }}</div>
                    <div class="text-slate-300">{{ \Carbon\Carbon::parse($challenge->start_time)->format('h:i A') }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Format</div>
                    <div class="font-semibold text-slate-900">{{ $challenge->overs ? $challenge->overs . ' Overs' : ucfirst(str_replace('_', ' ', $challenge->match_type)) }}</div>
                    <div class="text-slate-300">{{ $challenge->players_per_side }}v{{ $challenge->players_per_side }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Ball & Pitch</div>
                    <div class="font-semibold text-slate-900">{{ ucfirst($challenge->ball_type) }} Ball</div>
                    <div class="text-slate-300">{{ $challenge->pitch_type ? ucfirst($challenge->pitch_type) : 'Any Pitch' }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Ground</div>
                    <div class="font-semibold text-slate-900">{{ $groundChoices[$challenge->ground_choice] ?? $challenge->ground_choice }}</div>
                    @if($challenge->ground_name)
                        <div class="text-slate-300 truncate">{{ $challenge->ground_name }}</div>
                    @endif
                </div>
            </div>

            @if(!empty($challenge->rules) || $challenge->rules_note)
                <div class="text-xs space-y-1.5">
                    @if(!empty($challenge->rules))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($challenge->rules as $r)
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-800 text-slate-300 text-[11px]">
                                    {{ \App\Models\TeamChallenge::RULE_PRESETS[$r] ?? $r }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                    @if($challenge->rules_note)
                        <p class="text-slate-400">Note: {{ $challenge->rules_note }}</p>
                    @endif
                </div>
            @endif

            {{-- Contact Numbers (Leadership Only) --}}
            <div class="pt-3 border-t border-slate-200 text-xs">
                @if($canViewContacts)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-3">
                            <div class="text-emerald-300 font-bold">Challenger Contact</div>
                            <div class="text-slate-900 mt-0.5">{{ $challenge->challenger_contact_name }}: {{ $challenge->challenger_contact_number }}</div>
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $challenge->challenger_contact_number) }}" target="_blank"
                               class="inline-block mt-1.5 text-[11px] text-emerald-400 hover:underline">
                                Chat on WhatsApp →
                            </a>
                        </div>
                        @if($challenge->opponent_contact_number)
                            <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-3">
                                <div class="text-emerald-300 font-bold">Opponent Contact</div>
                                <div class="text-slate-900 mt-0.5">{{ $challenge->opponent_contact_name }}: {{ $challenge->opponent_contact_number }}</div>
                                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $challenge->opponent_contact_number) }}" target="_blank"
                                   class="inline-block mt-1.5 text-[11px] text-emerald-400 hover:underline">
                                    Chat on WhatsApp →
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <p class="text-slate-400">
                        Contact numbers are hidden and shared only with team leadership after counter, interest, or acceptance.
                    </p>
                @endif
            </div>
        </section>

        {{-- Captain Approval Actions --}}
        @can('approveCaptain', $challenge)
            <section class="bg-amber-500/10 border border-amber-500/40 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs">
                    <div class="font-bold text-amber-300">Captain Approval Required</div>
                    <div class="text-slate-300">Requested by {{ $challenge->createdBy?->name }}. Approve to send to opponent.</div>
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="approveCaptain" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold">Approve & Send</button>
                    <button type="button" wire:click="rejectCaptain" class="px-4 py-2 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/40 text-xs font-bold">Reject</button>
                </div>
            </section>
        @endcan

        {{-- Direct Challenge Opponent Actions --}}
        @if($challenge->mode === 'direct' && in_array($challenge->status, ['pending', 'countered'], true))
            @if(($challenge->status === 'pending' && $isOpponentLeader) || ($challenge->status === 'countered' && ($isChallengerLeader || $isOpponentLeader)))
                <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                    <h2 class="text-sm font-bold text-slate-900">Respond to Challenge</h2>
                    @if($errors->any())
                        <div class="rounded-xl bg-rose-500/10 border border-rose-500/30 p-3 text-xs text-rose-300 space-y-1">
                            @foreach($errors->all() as $err)
                                <div>{{ $err }}</div>
                            @endforeach
                        </div>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" wire:model="actionContactName" placeholder="Your Contact Name *" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                        <input type="text" wire:model="actionContactNumber" placeholder="Your Mobile / WhatsApp *" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if($challenge->status === 'pending' && $isOpponentLeader)
                            <button type="button" wire:click="acceptDirect" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold">Accept Challenge</button>
                        @endif
                        <button type="button" wire:click="$toggle('showCounterForm')" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">
                            {{ $showCounterForm ? 'Hide Counter Form' : 'Send Counter Proposal' }}
                        </button>
                        @if($isOpponentLeader)
                            <button type="button" wire:click="declineDirect" class="px-4 py-2 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/40 text-xs font-bold">Decline</button>
                        @endif
                    </div>

                    @if($showCounterForm)
                        <div class="pt-3 border-t border-slate-200 space-y-3">
                            <p class="text-[11px] text-amber-300">Sending a counter will share your number with the other team's captain, creator, or vice-captain so you can settle quickly.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <input type="date" wire:model="counterDate" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                <input type="time" wire:model="counterTime" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                <input type="number" wire:model="counterOvers" placeholder="Overs" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                            </div>
                            <textarea wire:model="actionMessage" rows="2" placeholder="Message (optional)" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900"></textarea>
                            <button type="button" wire:click="sendCounter" class="px-5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">Submit Counter</button>
                        </div>
                    @endif
                </section>
            @endif
        @endif

        {{-- Counter History --}}
        @if($challenge->mode === 'direct' && $challenge->responses->where('response_type', 'counter')->isNotEmpty())
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-900">Counter History</h2>
                @foreach($challenge->responses->where('response_type', 'counter') as $resp)
                    <div class="rounded-xl bg-slate-100/80 border border-slate-200 p-3 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900">{{ $resp->respondingTeam?->name }}</span>
                            <span class="px-2 py-0.5 rounded bg-slate-800 text-[10px] text-amber-300">{{ ucfirst($resp->status) }}</span>
                        </div>
                        @if($resp->message)
                            <p class="text-slate-300">{{ $resp->message }}</p>
                        @endif
                        @if($resp->status === 'pending' && $challenge->status === 'countered')
                            @php
                                $canAcceptThisCounter = ((int)$resp->responding_team_id === (int)$challenge->opponent_team_id && $isChallengerLeader)
                                    || ((int)$resp->responding_team_id === (int)$challenge->challenger_team_id && $isOpponentLeader);
                            @endphp
                            @if($canAcceptThisCounter)
                                <button type="button" wire:click="acceptCounter({{ $resp->id }})"
                                        class="mt-1 px-3 py-1.5 rounded-lg bg-emerald-500 text-slate-950 text-xs font-bold">
                                    Accept This Counter
                                </button>
                            @endif
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        {{-- Open Challenge: Submit Interest or Manage Interests --}}
        @if($challenge->mode === 'open' && $challenge->status === 'open')
            @if(!$isChallengerLeader && $myLedTeams->isNotEmpty())
                <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                    <h2 class="text-sm font-bold text-slate-900">Show Interest in This Open Challenge</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <select wire:model="interestTeamId" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                            @foreach($myLedTeams as $lt)
                                <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" wire:model="actionContactName" placeholder="Contact Name *" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                        <input type="text" wire:model="actionContactNumber" placeholder="Mobile / WhatsApp *" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                    </div>
                    <textarea wire:model="actionMessage" rows="2" placeholder="Optional message or proposed changes..." class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900"></textarea>
                    <button type="button" wire:click="submitInterest" class="px-5 py-2.5 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold">
                        Submit Interest
                    </button>
                </section>
            @endif

            @if($isChallengerLeader)
                <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                    <h2 class="text-sm font-bold text-slate-900">Interested Teams</h2>
                    @php $interests = $challenge->responses->where('response_type', 'interest'); @endphp
                    @if($interests->isEmpty())
                        <p class="text-xs text-slate-400">No teams have shown interest yet.</p>
                    @else
                        @foreach($interests as $int)
                            <div class="rounded-xl bg-slate-100/80 border border-slate-200 p-3.5 text-xs space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900">{{ $int->respondingTeam?->name }} ({{ $int->respondingTeam?->city }})</span>
                                    <span class="px-2 py-0.5 rounded bg-slate-800 text-[10px] text-amber-300">{{ ucfirst($int->status) }}</span>
                                </div>
                                @if($challenge->canViewResponseContact($int, auth()->user()))
                                    <div class="text-emerald-300">Contact: {{ $int->contact_name }} ({{ $int->contact_number }})</div>
                                @endif
                                @if($int->message)
                                    <p class="text-slate-300">{{ $int->message }}</p>
                                @endif
                                @if($int->status === 'pending')
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="selectInterest({{ $int->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-slate-950 font-bold">Select Opponent</button>
                                        <button type="button" wire:click="declineInterest({{ $int->id }})" class="px-3 py-1.5 rounded-lg bg-rose-500/20 text-rose-300 font-bold">Decline</button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </section>
            @endif
        @endif

        @if($challenge->status === 'accepted')
            @php
                $acceptedLocalMatch = \App\Models\LocalMatch::where('source_type', \App\Models\LocalMatch::SOURCE_CHALLENGE)
                    ->where('source_id', $challenge->id)
                    ->first();
                if (!$acceptedLocalMatch) {
                    $acceptedLocalMatch = app(\App\Services\LocalMatchService::class)->createFromChallenge($challenge);
                }
                $isChallengeCreator = auth()->check() && (
                    (int) auth()->id() === (int) $challenge->created_by_user_id
                    || (int) auth()->id() === (int) ($challenge->challengerTeam?->captain_user_id)
                );
            @endphp
            @if($acceptedLocalMatch)
                <section class="bg-emerald-500/10 border border-emerald-500/40 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-emerald-400">Match Accepted &middot; #{{ $acceptedLocalMatch->public_id }}</div>
                        <p class="text-sm text-slate-900 font-medium mt-0.5">
                            @if($acceptedLocalMatch->status === \App\Models\LocalMatch::STATUS_VENUE_PENDING)
                                {{ $isChallengeCreator ? 'Enter and verify venue & match details to publish the match page.' : 'Waiting for match creator to complete venue & time.' }}
                            @else
                                Match page is live and scheduled.
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if($isChallengeCreator)
                            <a href="{{ route('local-cricket.matches.create', ['challenge_id' => $challenge->id]) }}"
                               class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                                Enter / Verify Match Details
                            </a>
                        @endif
                        <a href="{{ $acceptedLocalMatch->canonicalUrl() }}"
                           class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition">
                            Open Match Page
                        </a>
                    </div>
                </section>
            @endif
        @endif

        {{-- Final Squad Lock (After Acceptance) --}}
        @if($challenge->status === 'accepted' && $myTeam)
            @php
                $isChallengerTeam = (int)$myTeam->id === (int)$challenge->challenger_team_id;
                $isLocked = $isChallengerTeam ? (bool)$challenge->challenger_squad_locked_at : (bool)$challenge->opponent_squad_locked_at;
            @endphp
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Select Playing {{ $challenge->players_per_side }} ({{ $myTeam->name }})</h2>
                    <span class="text-xs {{ $isLocked ? 'text-emerald-400' : 'text-amber-400' }}">
                        {{ $isLocked ? 'Locked' : 'Unlocked' }}
                    </span>
                </div>

                @if($isLocked)
                    <p class="text-xs text-slate-400">Your final playing {{ $challenge->players_per_side }} squad is locked.</p>
                    @if($challenge->canEditFinalSquad())
                        <button type="button" wire:click="unlockFinalSquad" wire:loading.attr="disabled"
                                class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-amber-300 disabled:opacity-60">
                            <span wire:loading.remove wire:target="unlockFinalSquad">Unlock to Edit</span>
                            <span wire:loading wire:target="unlockFinalSquad">Unlocking...</span>
                        </button>
                    @endif
                @else
                    @php
                        $activeMembers = $myTeam->members->where('status', 'active')->values();
                    @endphp
                    <div
                        x-data="{
                            playingIds: @js(array_values(array_map('intval', $finalPlayingIds))),
                            extraIds: @js(array_values(array_map('intval', $finalExtraIds))),
                            lockedIds: @js(array_values(array_map('intval', $lockedLeaderIds))),
                            maxPlaying: {{ (int) $challenge->players_per_side }},
                            roleOf(id) {
                                if (this.playingIds.includes(id)) return 'playing';
                                if (this.extraIds.includes(id)) return 'extra';
                                return 'bench';
                            },
                            setRole(id, role) {
                                if (this.lockedIds.includes(id)) return;
                                if (role === 'playing') {
                                    if (!this.playingIds.includes(id)) {
                                        if (this.playingIds.length >= this.maxPlaying) return;
                                        this.playingIds.push(id);
                                    }
                                    this.extraIds = this.extraIds.filter(x => x !== id);
                                } else if (role === 'extra') {
                                    if (!this.extraIds.includes(id)) {
                                        if (this.extraIds.length >= 2) return;
                                        this.extraIds.push(id);
                                    }
                                    this.playingIds = this.playingIds.filter(x => x !== id);
                                } else {
                                    this.playingIds = this.playingIds.filter(x => x !== id);
                                    this.extraIds = this.extraIds.filter(x => x !== id);
                                }
                            }
                        }"
                        class="space-y-3"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
                            <span>Select Playing {{ $challenge->players_per_side }} + up to 2 extras</span>
                            <span class="font-semibold text-slate-200">
                                Playing: <span x-text="playingIds.length" :class="playingIds.length === maxPlaying ? 'text-emerald-400' : 'text-amber-300'"></span>/{{ $challenge->players_per_side }}
                                &middot; Extras: <span x-text="extraIds.length" class="text-amber-300"></span>/2
                            </span>
                        </div>

                        @error('squad')
                            <div class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs text-rose-300">{{ $message }}</div>
                        @enderror
                        @error('auth')
                            <div class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs text-rose-300">{{ $message }}</div>
                        @enderror
                        @error('status')
                            <div class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs text-rose-300">{{ $message }}</div>
                        @enderror

                        <div class="divide-y divide-slate-800/80 rounded-xl border border-slate-200 bg-slate-100/80 overflow-hidden">
                            @foreach($activeMembers as $member)
                                @php
                                    $isCaptain = $myTeam->captain_user_id && (int) $member->user_id === (int) $myTeam->captain_user_id;
                                    $isViceCaptain = $myTeam->vice_captain_user_id && (int) $member->user_id === (int) $myTeam->vice_captain_user_id;
                                    $isLockedLeader = $isCaptain || $isViceCaptain;
                                @endphp
                                <div class="flex items-center justify-between gap-3 px-3 py-2 text-xs"
                                     :class="roleOf({{ $member->id }}) === 'playing' ? 'bg-emerald-500/10' : (roleOf({{ $member->id }}) === 'extra' ? 'bg-amber-500/10' : '')">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-semibold text-slate-900 truncate">{{ $member->player_name }}</span>
                                        @if($isCaptain)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 text-[9px] font-bold shrink-0">C ðŸ”’</span>
                                        @elseif($isViceCaptain)
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-500/20 text-indigo-300 text-[9px] font-bold shrink-0">VC ðŸ”’</span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-3 shrink-0">
                                        <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                            <input type="radio"
                                                   name="squad_role_{{ $member->id }}"
                                                   value="playing"
                                                   :checked="roleOf({{ $member->id }}) === 'playing'"
                                                   @change="setRole({{ $member->id }}, 'playing')"
                                                   :disabled="{{ $isLockedLeader ? 'true' : 'false' }} || (roleOf({{ $member->id }}) !== 'playing' && playingIds.length >= maxPlaying)"
                                                   class="accent-emerald-500 h-3.5 w-3.5">
                                            <span class="text-[11px]" :class="roleOf({{ $member->id }}) === 'playing' ? 'text-emerald-300 font-semibold' : 'text-slate-400'">Play</span>
                                        </label>

                                        <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                            <input type="radio"
                                                   name="squad_role_{{ $member->id }}"
                                                   value="extra"
                                                   :checked="roleOf({{ $member->id }}) === 'extra'"
                                                   @change="setRole({{ $member->id }}, 'extra')"
                                                   :disabled="{{ $isLockedLeader ? 'true' : 'false' }} || (roleOf({{ $member->id }}) !== 'extra' && extraIds.length >= 2)"
                                                   class="accent-amber-500 h-3.5 w-3.5">
                                            <span class="text-[11px]" :class="roleOf({{ $member->id }}) === 'extra' ? 'text-amber-300 font-semibold' : 'text-slate-400'">Extra</span>
                                        </label>

                                        <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                            <input type="radio"
                                                   name="squad_role_{{ $member->id }}"
                                                   value="bench"
                                                   :checked="roleOf({{ $member->id }}) === 'bench'"
                                                   @change="setRole({{ $member->id }}, 'bench')"
                                                   @if($isLockedLeader) disabled @endif
                                                   class="accent-slate-400 h-3.5 w-3.5">
                                            <span class="text-[11px]" :class="roleOf({{ $member->id }}) === 'bench' ? 'text-slate-200 font-semibold' : 'text-slate-500'">Out</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <button type="button"
                                @click="$wire.lockFinalSquad(playingIds, extraIds)"
                                wire:loading.attr="disabled"
                                wire:target="lockFinalSquad"
                                class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition disabled:opacity-60">
                            <span wire:loading.remove wire:target="lockFinalSquad">Lock Final Squad</span>
                            <span wire:loading wire:target="lockFinalSquad">Locking Squad...</span>
                        </button>
                    </div>
                @endif
            </section>
        @endif

        {{-- Cancel Challenge --}}
        @can('cancel', $challenge)
            <section class="bg-white border border-slate-200 rounded-2xl p-4">
                @if(!$showCancelForm)
                    <button type="button" wire:click="$set('showCancelForm', true)" class="text-xs text-rose-400 hover:underline">
                        Cancel Challenge
                    </button>
                @else
                    <div class="space-y-2.5">
                        @if($challenge->status === 'accepted')
                            <input type="text" wire:model="cancelReason" placeholder="Reason for cancellation (required) *"
                                   class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                        @endif
                        <div class="flex gap-2">
                            <button type="button" wire:click="cancelChallenge" class="px-4 py-2 rounded-xl bg-rose-500 text-slate-900 text-xs font-bold">Confirm Cancel</button>
                            <button type="button" wire:click="$set('showCancelForm', false)" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs">Keep</button>
                        </div>
                    </div>
                @endif
            </section>
        @endcan
    </main>
</div>
