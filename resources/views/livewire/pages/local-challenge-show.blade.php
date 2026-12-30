<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />
    <main class="max-w-4xl mx-auto px-4 py-5 space-y-5">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ auth()->check() ? route('local-cricket.challenges.my') : route('local-cricket.landing') }}" class="inline-flex items-center gap-1 text-xs font-bold text-slate-600 hover:text-emerald-700 transition">
                ← {{ auth()->check() ? 'My Challenges' : 'Local Cricket' }}
            </a>
            <span class="px-3 py-1 rounded-full border text-xs font-bold shadow-sm {{ $challenge->status === 'expired' ? 'bg-rose-50 border-rose-200 text-rose-700' : ($challenge->status === 'accepted' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-300 text-amber-800') }}">
                {{ $challenge->statusLabel() }}
            </span>
        </div>

        @error('status')
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs sm:text-sm text-rose-700 font-semibold shadow-sm">
                {{ $message }}
            </div>
        @enderror

        @if(session('challenge_status'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-800 font-semibold shadow-sm">
                {{ session('challenge_status') }}
            </div>
        @endif

        @if(session('challenge_error'))
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-700 font-semibold shadow-sm">
                {{ session('challenge_error') }}
            </div>
        @endif

        {{-- Main Ticket --}}
        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if($challenge->challengerTeam?->logo_path)
                        <img src="{{ asset('storage/' . $challenge->challengerTeam->logo_path) }}"
                             alt="{{ $challenge->challengerTeam->name }}"
                             class="w-12 h-12 rounded-xl object-cover border border-slate-200 bg-slate-50 shrink-0">
                    @else
                        <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-800 font-extrabold text-sm flex items-center justify-center shrink-0">
                            {{ strtoupper(mb_substr(trim($challenge->challengerTeam?->name ?? 'TM'), 0, 2)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        @if($challenge->mode === 'open')
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                                Open Match &middot; {{ $challenge->openMatchCode() }}
                            </div>
                        @endif
                        <h1 class="text-lg font-bold text-slate-900 truncate">
                            {{ $challenge->challengerTeam?->name }}
                            @if($challenge->opponentTeam)
                                <span class="text-slate-600 font-normal">vs</span> {{ $challenge->opponentTeam->name }}
                            @elseif($challenge->mode === 'open' && $challenge->target_district)
                                <span class="text-emerald-700 font-normal">• {{ $challenge->target_district }}</span>
                            @endif
                        </h1>
                    </div>
                </div>
                @if($challenge->expires_at && in_array($challenge->status, \App\Models\TeamChallenge::ACTIVE_STATUSES, true))
                    <span class="text-[11px] text-slate-600 shrink-0">
                        Expires: {{ $challenge->expires_at->format('d M Y, h:i A') }}
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs bg-slate-100/80 rounded-xl p-3.5 border border-slate-200">
                <div>
                    <div class="text-slate-500">Date &amp; Time</div>
                    <div class="font-semibold text-slate-900">{{ $challenge->match_date?->format('d M Y') }}</div>
                    <div class="text-slate-600">{{ \Carbon\Carbon::parse($challenge->start_time)->format('h:i A') }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Location</div>
                    <div class="font-semibold text-slate-900">{{ $challenge->target_district ?: 'TBD' }}</div>
                    @if($challenge->target_state)
                        <div class="text-slate-600">{{ $challenge->target_state }}</div>
                    @endif
                </div>
                <div>
                    <div class="text-slate-500">Ground</div>
                    <div class="font-semibold text-slate-900">{{ $challenge->ground_name ?: ($groundChoices[$challenge->ground_choice] ?? $challenge->ground_choice) }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Ball Type</div>
                    <div class="font-semibold text-slate-900">{{ ucfirst($challenge->ball_type) }} Ball</div>
                    @if($challenge->pitch_type)
                        <div class="text-slate-600">{{ ucfirst($challenge->pitch_type) }} Pitch</div>
                    @endif
                </div>
                <div>
                    <div class="text-slate-500">Overs</div>
                    <div class="font-semibold text-slate-900">{{ $challenge->overs ? $challenge->overs . ' Overs' : ucfirst(str_replace('_', ' ', $challenge->match_type)) }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Players Per Side</div>
                    <div class="font-semibold text-slate-900">{{ $challenge->players_per_side }} Players ({{ $challenge->players_per_side }}v{{ $challenge->players_per_side }})</div>
                </div>
                @if(filled($challenge->match_fee))
                    <div>
                        <div class="text-slate-500">Match Fees</div>
                        <div class="font-semibold text-slate-900">{{ $challenge->match_fee }}</div>
                    </div>
                @endif
                @if(filled($challenge->prize))
                    <div>
                        <div class="text-slate-500">Prize</div>
                        <div class="font-semibold text-slate-900">{{ $challenge->prize }}</div>
                    </div>
                @endif
            </div>

            @if(!empty($challenge->rules) || filled($challenge->rules_note))
                <div class="text-xs space-y-1.5">
                    @if(!empty($challenge->rules))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($challenge->rules as $r)
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px]">
                                    {{ \App\Models\TeamChallenge::RULE_PRESETS[$r] ?? $r }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                    @if(filled($challenge->rules_note))
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rules / Notes</div>
                            <p class="text-slate-700 mt-1 whitespace-pre-line">{{ $challenge->rules_note }}</p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Contact Numbers (Leadership Only) --}}
            <div class="pt-3 border-t border-slate-200 text-xs">
                @if($canViewContacts)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3">
                            <div class="text-emerald-700 font-bold">Challenger Contact</div>
                            <div class="text-slate-900 mt-0.5">{{ $challenge->challenger_contact_name }}: {{ $challenge->challenger_contact_number }}</div>
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $challenge->challenger_contact_number) }}" target="_blank"
                               class="inline-block mt-1.5 text-[11px] text-emerald-700 hover:underline">
                                Chat on WhatsApp →
                            </a>
                        </div>
                        @if($challenge->opponent_contact_number)
                            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3">
                                <div class="text-emerald-700 font-bold">Opponent Contact</div>
                                <div class="text-slate-900 mt-0.5">{{ $challenge->opponent_contact_name }}: {{ $challenge->opponent_contact_number }}</div>
                                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $challenge->opponent_contact_number) }}" target="_blank"
                                   class="inline-block mt-1.5 text-[11px] text-emerald-700 hover:underline">
                                    Chat on WhatsApp →
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <p class="text-slate-600">
                        Contact numbers are hidden and shared only with team leadership after counter, interest, or acceptance.
                    </p>
                @endif
            </div>
        </section>

        {{-- Captain Approval Actions --}}
        @can('approveCaptain', $challenge)
            <section class="bg-amber-50 border border-amber-300 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs">
                    <div class="font-bold text-amber-700">Captain Approval Required</div>
                    <div class="text-slate-600">Requested by {{ $challenge->createdBy?->name }}. Approve to send to opponent.</div>
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="approveCaptain" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold shadow-sm shadow-emerald-500/30">Approve & Send</button>
                    <button type="button" wire:click="rejectCaptain" class="px-4 py-2 rounded-xl bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold">Reject</button>
                </div>
            </section>
        @endcan

        {{-- Direct Challenge Opponent Actions --}}
        @if($challenge->mode === 'direct' && in_array($challenge->status, ['pending', 'countered'], true))
            @if(($challenge->status === 'pending' && $isOpponentLeader) || ($challenge->status === 'countered' && ($isChallengerLeader || $isOpponentLeader)))
                <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 space-y-4">
                    <h2 class="text-sm font-bold text-slate-900">Respond to Challenge</h2>
                    @if($errors->any())
                        <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-700 space-y-1">
                            @foreach($errors->all() as $err)
                                <div>{{ $err }}</div>
                            @endforeach
                        </div>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" wire:model="actionContactName" placeholder="Your Contact Name *" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                        <input type="text" wire:model="actionContactNumber" placeholder="Your Mobile / WhatsApp *" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                    </div>

                    <div class="grid grid-cols-1 sm:flex sm:flex-wrap gap-2">
                        @if($challenge->status === 'pending' && $isOpponentLeader)
                            <button type="button" wire:click="acceptDirect" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm">Accept Challenge</button>
                        @endif
                        <button type="button" wire:click="$toggle('showCounterForm')" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs sm:text-sm font-bold shadow-sm">
                            {{ $showCounterForm ? 'Hide Counter Form' : 'Send Counter Proposal' }}
                        </button>
                        @if($isOpponentLeader)
                            <button type="button" wire:click="declineDirect" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs sm:text-sm font-bold">Decline</button>
                        @endif
                    </div>

                    @if($showCounterForm)
                        <div class="pt-3 border-t border-slate-200 space-y-3">
                            <p class="text-[11px] text-amber-700">Sending a counter will share your number with the other team's captain, creator, or vice-captain so you can settle quickly.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <input type="date" wire:model="counterDate" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                <input type="time" wire:model="counterTime" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                <input type="number" wire:model="counterOvers" placeholder="Overs" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                <input type="text" wire:model="counterMatchFee" placeholder="Match Fee (optional)" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                                <input type="text" wire:model="counterAward" placeholder="Prize (optional)" class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                            </div>
                            <textarea wire:model="actionMessage" rows="2" placeholder="Message (optional)" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900"></textarea>
                            <button type="button" wire:click="sendCounter" class="px-5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold shadow-sm shadow-amber-500/30">Submit Counter</button>
                        </div>
                    @endif
                </section>
            @endif
        @endif

        {{-- Counter History --}}
        @if($challenge->mode === 'direct' && $challenge->responses->where('response_type', 'counter')->isNotEmpty())
            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-900">Counter History</h2>
                @foreach($challenge->responses->where('response_type', 'counter') as $resp)
                    <div class="rounded-xl bg-slate-100/80 border border-slate-200 p-3 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900">{{ $resp->respondingTeam?->name }}</span>
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] text-amber-700">{{ ucfirst($resp->status) }}</span>
                        </div>
                        @if($resp->message)
                            <p class="text-slate-600">{{ $resp->message }}</p>
                        @endif
                        @php
                            $respTerms = $resp->proposed_terms ?? [];
                        @endphp
                        @if(array_key_exists('match_fee', $respTerms))
                            <div class="text-slate-600">Match Fee: <span class="font-semibold text-slate-900">{{ filled($respTerms['match_fee']) ? $respTerms['match_fee'] : 'Not set' }}</span></div>
                        @endif
                        @if(array_key_exists('prize', $respTerms))
                            <div class="text-slate-600">Prize: <span class="font-semibold text-slate-900">{{ filled($respTerms['prize']) ? $respTerms['prize'] : 'Not set' }}</span></div>
                        @endif
                        @if($resp->status === 'pending' && $challenge->status === 'countered')
                            @php
                                $canAcceptThisCounter = ((int)$resp->responding_team_id === (int)$challenge->opponent_team_id && $isChallengerLeader)
                                    || ((int)$resp->responding_team_id === (int)$challenge->challenger_team_id && $isOpponentLeader);
                            @endphp
                            @if($canAcceptThisCounter)
                                <button type="button" wire:click="acceptCounter({{ $resp->id }})"
                                        class="mt-1 px-3 py-1.5 rounded-lg bg-emerald-500 text-slate-950 text-xs font-bold shadow-sm shadow-emerald-500/30">
                                    Accept This Counter
                                </button>
                            @endif
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        {{-- Open Challenge: Guest CTA, Challenge Form, or Manage Interests --}}
        @if($challenge->mode === 'open' && $challenge->status === 'open')
            @guest
                <section class="bg-white border border-emerald-200 rounded-2xl shadow-sm p-5 text-center space-y-3">
                    <h2 class="text-base font-extrabold text-slate-900">Ready to play {{ $challenge->challengerTeam?->name }}?</h2>
                    <p class="text-xs text-slate-600">
                        Login and select or create your team to send a challenge. You will return right back to this Open Match.
                    </p>
                    <button type="button" wire:click="challengeAsGuest"
                            class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-black uppercase tracking-wide shadow-lg shadow-emerald-600/20 active:scale-[0.99] transition">
                        Challenge Now
                    </button>
                </section>
            @else
                @php
                    $isOwnOpenMatch = (int) auth()->id() === (int) $challenge->created_by_user_id
                        || \App\Models\TeamChallenge::isMember($challenge->challengerTeam, auth()->user());
                @endphp

                @if(!$isOwnOpenMatch)
                    @if($myLedTeams->isNotEmpty())
                        <section class="bg-white border border-emerald-200 rounded-2xl shadow-sm p-5 space-y-3.5">
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900">Challenge {{ $challenge->challengerTeam?->name }}</h2>
                                <p class="text-xs text-slate-600">Select your created or captain team to send a challenge.</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <select wire:model="interestTeamId" class="rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs font-semibold text-slate-900">
                                    @foreach($myLedTeams as $lt)
                                        <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" wire:model="actionContactName" placeholder="Your Name *" class="rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs text-slate-900">
                                <input type="text" wire:model="actionContactNumber" placeholder="Mobile / WhatsApp (Optional)" class="rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-xs text-slate-900">
                            </div>
                            @error('actionContactName') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                            @error('actionContactNumber') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                            <textarea wire:model="actionMessage" rows="2" placeholder="Optional message for the host captain..." class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2 text-xs text-slate-900"></textarea>
                            <button type="button" wire:click="submitInterest"
                                    class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide shadow-md shadow-emerald-600/20 transition">
                                Challenge Now
                            </button>
                        </section>
                    @else
                        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 text-center space-y-3">
                            <h2 class="text-sm font-extrabold text-slate-900">You need your own team to challenge</h2>
                            <p class="text-xs text-slate-600">Create a team for free and you will return straight to this Open Match.</p>
                            <button type="button" wire:click="goToCreateTeamForChallenge"
                                    class="w-full sm:w-auto px-7 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wide shadow-md shadow-emerald-600/20 transition">
                                Create a Team to Challenge
                            </button>
                        </section>
                    @endif
                @elseif(!$isChallengerLeader)
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs font-semibold text-amber-800 text-center">
                        You are a member of {{ $challenge->challengerTeam?->name }} and cannot challenge your own team's Open Match.
                    </div>
                @endif
            @endguest

            @if($isChallengerLeader)
                <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 space-y-3">
                    <h2 class="text-sm font-bold text-slate-900">Challenges Received</h2>
                    @php $interests = $challenge->responses->where('response_type', 'interest'); @endphp
                    @if($interests->isEmpty())
                        <p class="text-xs text-slate-600">No teams have challenged this Open Match yet.</p>
                    @else
                        @foreach($interests as $int)
                            <div class="rounded-xl bg-slate-100/80 border border-slate-200 p-3.5 text-xs space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900">{{ $int->respondingTeam?->name }} ({{ $int->respondingTeam?->city }})</span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] text-amber-700">{{ ucfirst($int->status) }}</span>
                                </div>
                                @if($challenge->canViewResponseContact($int, auth()->user()) && filled($int->contact_number))
                                    <div class="text-emerald-700">Contact: {{ $int->contact_name }} ({{ $int->contact_number }})</div>
                                @endif
                                @if($int->message)
                                    <p class="text-slate-600">{{ $int->message }}</p>
                                @endif
                                @if($int->status === 'pending')
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="selectInterest({{ $int->id }})" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold shadow-sm">Accept Opponent</button>
                                        <button type="button" wire:click="declineInterest({{ $int->id }})" class="px-3.5 py-2 rounded-lg bg-rose-100 text-rose-700 font-bold">Reject</button>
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
                <section class="bg-emerald-50 border border-emerald-300 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">Match Accepted &middot; #{{ $acceptedLocalMatch->public_id }}</div>
                        <p class="text-sm text-slate-900 font-medium mt-0.5">
                            @if($acceptedLocalMatch->status === \App\Models\LocalMatch::STATUS_VENUE_PENDING)
                                {{ $isChallengeCreator ? 'Enter and verify venue & match details to publish the match page.' : 'Waiting for match creator to complete venue & time.' }}
                            @else
                                Match page is live and scheduled.
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ $acceptedLocalMatch->canonicalUrl() }}"
                           class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-slate-950 shadow-sm shadow-emerald-500/30 text-xs font-bold transition">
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
            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Select Playing {{ $challenge->players_per_side }} ({{ $myTeam->name }})</h2>
                    <span class="text-xs {{ $isLocked ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ $isLocked ? 'Locked' : 'Unlocked' }}
                    </span>
                </div>

                @if($isLocked)
                    <p class="text-xs text-slate-600">Your final playing {{ $challenge->players_per_side }} squad is locked.</p>
                    @if($challenge->canEditFinalSquad())
                        <button type="button" wire:click="unlockFinalSquad" wire:loading.attr="disabled"
                                class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-amber-700 disabled:opacity-60">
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
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                            <span>Select Playing {{ $challenge->players_per_side }} + up to 2 extras</span>
                            <span class="font-semibold text-slate-700">
                                Playing: <span x-text="playingIds.length" :class="playingIds.length === maxPlaying ? 'text-emerald-700' : 'text-amber-700'"></span>/{{ $challenge->players_per_side }}
                                &middot; Extras: <span x-text="extraIds.length" class="text-amber-700"></span>/2
                            </span>
                        </div>

                        @error('squad')
                            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $message }}</div>
                        @enderror
                        @error('auth')
                            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $message }}</div>
                        @enderror
                        @error('status')
                            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $message }}</div>
                        @enderror

                        <div class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-slate-100/80 overflow-hidden">
                            @foreach($activeMembers as $member)
                                @php
                                    $isCaptain = $myTeam->captain_user_id && (int) $member->user_id === (int) $myTeam->captain_user_id;
                                    $isViceCaptain = $myTeam->vice_captain_user_id && (int) $member->user_id === (int) $myTeam->vice_captain_user_id;
                                    $isLockedLeader = $isCaptain || $isViceCaptain;
                                @endphp
                                <div class="flex items-center justify-between gap-3 px-3 py-2 text-xs"
                                     :class="roleOf({{ $member->id }}) === 'playing' ? 'bg-emerald-50' : (roleOf({{ $member->id }}) === 'extra' ? 'bg-amber-50' : '')">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-semibold text-slate-900 truncate">{{ $member->player_name }}</span>
                                        @if($isCaptain)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[9px] font-bold shrink-0">C &#128274;</span>
                                        @elseif($isViceCaptain)
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[9px] font-bold shrink-0">VC &#128274;</span>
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
                                            <span class="text-[11px]" :class="roleOf({{ $member->id }}) === 'playing' ? 'text-emerald-700 font-semibold' : 'text-slate-600'">Play</span>
                                        </label>

                                        <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                            <input type="radio"
                                                   name="squad_role_{{ $member->id }}"
                                                   value="extra"
                                                   :checked="roleOf({{ $member->id }}) === 'extra'"
                                                   @change="setRole({{ $member->id }}, 'extra')"
                                                   :disabled="{{ $isLockedLeader ? 'true' : 'false' }} || (roleOf({{ $member->id }}) !== 'extra' && extraIds.length >= 2)"
                                                   class="accent-amber-500 h-3.5 w-3.5">
                                            <span class="text-[11px]" :class="roleOf({{ $member->id }}) === 'extra' ? 'text-amber-700 font-semibold' : 'text-slate-600'">Extra</span>
                                        </label>

                                        <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                            <input type="radio"
                                                   name="squad_role_{{ $member->id }}"
                                                   value="bench"
                                                   :checked="roleOf({{ $member->id }}) === 'bench'"
                                                   @change="setRole({{ $member->id }}, 'bench')"
                                                   @if($isLockedLeader) disabled @endif
                                                   class="accent-slate-400 h-3.5 w-3.5">
                                            <span class="text-[11px]" :class="roleOf({{ $member->id }}) === 'bench' ? 'text-slate-700 font-semibold' : 'text-slate-500'">Out</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <button type="button"
                                @click="$wire.lockFinalSquad(playingIds, extraIds)"
                                wire:loading.attr="disabled"
                                wire:target="lockFinalSquad"
                                class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-slate-950 shadow-sm shadow-emerald-500/30 text-xs font-bold transition disabled:opacity-60">
                            <span wire:loading.remove wire:target="lockFinalSquad">Lock Final Squad</span>
                            <span wire:loading wire:target="lockFinalSquad">Locking Squad...</span>
                        </button>
                    </div>
                @endif
            </section>
        @endif

        {{-- Cancel Challenge --}}
        @can('cancel', $challenge)
            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4">
                @if(!$showCancelForm)
                    <button type="button" wire:click="$set('showCancelForm', true)" class="text-xs text-rose-600 hover:underline">
                        Cancel Challenge
                    </button>
                @else
                    <div class="space-y-2.5">
                        @if($challenge->status === 'accepted')
                            <input type="text" wire:model="cancelReason" placeholder="Reason for cancellation (required) *"
                                   class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-900">
                        @endif
                        <div class="flex gap-2">
                            <button type="button" wire:click="cancelChallenge" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white shadow-sm shadow-rose-500/30 text-xs font-bold">Confirm Cancel</button>
                            <button type="button" wire:click="$set('showCancelForm', false)" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs">Keep</button>
                        </div>
                    </div>
                @endif
            </section>
        @endcan
    </main>

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', () => {
                const firstErr = document.querySelector('.text-rose-700, .text-rose-600');
                if (firstErr && firstErr.offsetParent !== null) {
                    firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        });
    </script>
</div>
