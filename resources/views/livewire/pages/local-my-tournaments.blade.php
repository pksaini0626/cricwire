<div class="max-w-6xl mx-auto px-4 py-6 pb-24">
    <x-organizer-nav />
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">My Tournaments</h1>
            <p class="text-sm text-slate-600">Manage join requests, your created tournaments, and teams you joined.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('local-cricket.tournaments.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                Discover Tournaments
            </a>
            <a href="{{ route('local-cricket.tournaments.create') }}" class="px-4 py-2 rounded-lg bg-emerald-600 text-slate-900 text-sm font-semibold hover:bg-emerald-700">
                Create Tournament
            </a>
        </div>
    </div>

    {{-- Alerts --}}
    @if($flashMessage)
        <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ $flashMessage }}
        </div>
    @endif
    @if($errorMessage)
        <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            {{ $errorMessage }}
        </div>
    @endif

    @auth
        @php $myOrgProfile = auth()->user()->organizerProfile; @endphp
        @if(!$myOrgProfile)
            <div class="mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <span>You have not created an organiser profile yet. Create one before organising tournaments.</span>
                <a href="{{ route('local-cricket.organizer.create') }}" class="px-3 py-1.5 rounded-lg bg-[#111c2d] text-white text-xs font-medium shadow-sm hover:bg-[#253248] whitespace-nowrap">Create Organiser Profile</a>
            </div>
        @endif
    @endauth

    {{-- Summary Chips --}}
    <div class="grid grid-cols-3 gap-2 sm:gap-3 mb-4">
        <button wire:click="switchTab('inbox')" class="p-3 rounded-xl border text-left transition {{ $tab === 'inbox' ? 'bg-amber-50 border-amber-400' : 'bg-white border-slate-200' }}">
            <div class="text-xs text-slate-500">Inbox Actions</div>
            <div class="text-xl font-bold text-slate-900">{{ $inboxCount }}</div>
        </button>
        <button wire:click="switchTab('created')" class="p-3 rounded-xl border text-left transition {{ $tab === 'created' ? 'bg-emerald-50 border-emerald-400' : 'bg-white border-slate-200' }}">
            <div class="text-xs text-slate-500">Organising</div>
            <div class="text-xl font-bold text-slate-900">{{ $organisingCount }}</div>
        </button>
        <button wire:click="switchTab('joined')" class="p-3 rounded-xl border text-left transition {{ $tab === 'joined' ? 'bg-blue-50 border-blue-400' : 'bg-white border-slate-200' }}">
            <div class="text-xs text-slate-500">Joined</div>
            <div class="text-xl font-bold text-slate-900">{{ $joinedCount }}</div>
        </button>
    </div>

    {{-- Tabs & Search --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div class="flex gap-2 overflow-x-auto pb-1">
            @foreach(['inbox' => 'Inbox', 'created' => 'Created by Me', 'joined' => 'Joined', 'history' => 'History'] as $key => $label)
                <button wire:click="switchTab('{{ $key }}')"
                    class="px-3.5 py-2 rounded-lg text-sm font-medium whitespace-nowrap {{ $tab === $key ? 'bg-white text-slate-900' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    {{ $label }}
                    @if($key === 'inbox' && $inboxCount > 0)
                        <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-xs bg-amber-400 text-slate-900 font-bold">{{ $inboxCount }}</span>
                    @endif
                </button>
            @endforeach
        </div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search tournament or team..."
            class="w-full sm:w-64 px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-emerald-500 focus:border-emerald-500">
    </div>

    {{-- INBOX TAB --}}
    @if($tab === 'inbox')
        <div class="space-y-3">
            @forelse($inboxPendingRequests as $req)
                @php
                    $tel = \App\Models\LocalTournament::formatTelLink($req->captain_contact_number);
                    $wa = \App\Models\LocalTournament::formatWhatsAppLink($req->captain_contact_number);
                    $slotsLeft = $req->tournament?->slotsLeft();
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $req->team?->name }}</span>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ $req->source === 'invite_link' ? 'Invite Link' : 'Public' }}</span>
                                @if($req->is_waitlist)
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Waitlist</span>
                                @endif
                                @if(($req->attempt_number ?? 1) > 1)
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">Attempt #{{ $req->attempt_number }}</span>
                                @endif
                                @if($req->tournament?->isEntryClosed())
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-700">Deadline passed, decision pending</span>
                                @endif
                            </div>
                            <div class="text-sm text-slate-600">
                                Tournament: <a href="{{ route('local-cricket.tournaments.show', $req->tournament->slug) }}" class="font-medium text-emerald-700 hover:underline">{{ $req->tournament?->name }}</a>
                            </div>
                            <div class="text-sm text-slate-700">
                                Captain: <strong>{{ $req->user?->name ?? 'Captain' }}</strong>
                                · Squad: {{ count($req->selected_player_ids ?? []) }} players
                                @if(!is_null($slotsLeft))
                                    · Slots left: <strong>{{ $slotsLeft }}</strong>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <span class="text-xs text-slate-500">Contact: {{ $req->captain_contact_number }}</span>
                                @if($tel)
                                    <a href="{{ $tel }}" class="text-xs px-2.5 py-1 rounded bg-slate-100 text-slate-800 font-medium hover:bg-slate-200">Call</a>
                                @endif
                                @if($wa)
                                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="text-xs px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-medium hover:bg-emerald-200">WhatsApp</a>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-col gap-2 sm:items-end min-w-[210px]">
                            <div class="flex gap-2">
                                <button wire:click="approveRequest({{ $req->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-slate-900 text-sm font-semibold hover:bg-emerald-700">
                                    Approve
                                </button>
                                <button wire:click="rejectRequest({{ $req->id }})" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-sm font-medium hover:bg-rose-100">
                                    Reject
                                </button>
                                <a href="{{ route('local-cricket.tournaments.manage', $req->tournament->slug) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-sm hover:bg-slate-50">
                                    Manage
                                </a>
                            </div>
                            <input type="text" wire:model="rejectReasons.{{ $req->id }}" placeholder="Optional reject reason..."
                                class="w-full px-2.5 py-1 text-xs rounded border border-slate-300">
                        </div>
                    </div>
                </div>
            @empty
            @endforelse

            @foreach($inboxWithdrawals as $wd)
                <div class="bg-amber-50 rounded-xl border border-amber-200 p-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <div class="text-xs font-semibold text-amber-800 uppercase">Withdrawal Request</div>
                            <div class="font-bold text-slate-900">{{ $wd->team_name }} — {{ $wd->tournament_name }}</div>
                            @if($wd->withdrawal_reason)
                                <div class="text-sm text-slate-700 mt-1">Reason: {{ $wd->withdrawal_reason }}</div>
                            @endif
                        </div>
                        <div class="flex gap-2">
                            <button wire:click="approveWithdrawal({{ $wd->local_tournament_id }}, {{ $wd->local_team_id }})" class="px-3 py-1.5 rounded-lg bg-amber-600 text-slate-900 text-sm font-semibold">Approve Withdrawal</button>
                            <button wire:click="declineWithdrawal({{ $wd->local_tournament_id }}, {{ $wd->local_team_id }})" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm">Decline</button>
                        </div>
                    </div>
                </div>
            @endforeach

            @if($inboxPendingRequests->isEmpty() && $inboxWithdrawals->isEmpty())
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
                    No action needed. Join requests and invites will appear here.
                </div>
            @endif
        </div>
    @endif

    {{-- CREATED BY ME TAB --}}
    @if($tab === 'created')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($createdTournaments as $t)
                @php $slotsLeft = $t->slotsLeft(); @endphp
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-bold text-slate-900">{{ $t->name }}</h3>
                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 capitalize">{{ $t->status }}</span>
                        </div>
                        <div class="text-sm text-slate-600 mt-1">
                            {{ $t->ground_city ?: $t->city }} · {{ $t->max_overs ? $t->max_overs . ' overs' : ucfirst($t->match_type) }} · {{ ucfirst($t->ball_type) }} ball
                        </div>
                        <div class="text-sm text-slate-700 mt-1">
                            Entry Fee: <strong>{{ $t->entry_fee_amount > 0 ? 'Rs. ' . $t->entry_fee_amount : 'Free' }}</strong>
                            · Approved: <strong>{{ $t->activeApprovedTeamsCount() }}</strong>{{ $t->max_teams ? ' / ' . $t->max_teams : '' }}
                            @if(!is_null($slotsLeft))
                                ({{ $slotsLeft }} left)
                            @endif
                        </div>
                        @if($t->pending_requests_count > 0)
                            <div class="mt-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                {{ $t->pending_requests_count }} pending request(s)
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                        <a href="{{ route('local-cricket.tournaments.manage', $t->slug) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-slate-900 text-xs font-semibold hover:bg-emerald-700">Manage</a>
                        <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-medium hover:bg-slate-50">View Public</a>
                        <a href="{{ route('local-cricket.tournaments.edit', $t->slug) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-medium hover:bg-slate-50">Edit</a>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-xl border border-slate-200 p-8 text-center">
                    <p class="text-slate-600 text-sm mb-3">You have not created any tournament yet.</p>
                    <a href="{{ route('local-cricket.tournaments.create') }}" class="inline-block px-4 py-2 rounded-lg bg-emerald-600 text-slate-900 text-sm font-semibold">Create Tournament</a>
                </div>
            @endforelse
        </div>
    @endif

    {{-- JOINED TAB --}}
    @if($tab === 'joined')
        <div class="space-y-3">
            @forelse($joinedRequests as $req)
                @php
                    $t = $req->tournament;
                    $canSeeContact = $t && $t->canViewOrganizerContact(auth()->user());
                    $orgTel = $canSeeContact ? \App\Models\LocalTournament::formatTelLink($t->organizer_contact_number) : null;
                    $orgWa = $canSeeContact ? \App\Models\LocalTournament::formatWhatsAppLink($t->organizer_contact_number) : null;
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-slate-900">{{ $t?->name }}</h3>
                                @if($req->status === 'accepted')
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">Approved</span>
                                @elseif($req->is_waitlist)
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Waitlist</span>
                                @else
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-semibold">Pending Approval</span>
                                @endif
                            </div>
                            <div class="text-sm text-slate-600 mt-1">
                                Team: <strong>{{ $req->team?->name }}</strong>
                                · Entry Fee: {{ ($t?->entry_fee_amount ?? 0) > 0 ? 'Rs. ' . $t->entry_fee_amount : 'Free' }}
                            </div>
                            @if($canSeeContact && $t?->organizer_contact_number)
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <span class="text-xs text-slate-500">Organiser: {{ $t->organizer_contact_name ?: ($t->organizer?->name ?? 'Organiser') }}</span>
                                    @if($orgTel)
                                        <a href="{{ $orgTel }}" class="text-xs px-2.5 py-1 rounded bg-slate-100 text-slate-800 font-medium">Call</a>
                                    @endif
                                    @if($orgWa)
                                        <a href="{{ $orgWa }}" target="_blank" rel="noopener" class="text-xs px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-medium">WhatsApp</a>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-medium">View Tournament</a>
                            @if($req->status === 'pending')
                                <button wire:click="withdrawPending({{ $req->id }})" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-medium">Withdraw Request</button>
                            @elseif($req->status === 'accepted')
                                <button wire:click="openWithdrawModal({{ $t->id }}, {{ $req->local_team_id }})" class="px-3 py-1.5 rounded-lg border border-amber-300 text-amber-800 text-xs font-medium">Request Withdrawal</button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center">
                    <p class="text-slate-600 text-sm mb-3">Your team has not joined any tournament yet.</p>
                    <a href="{{ route('local-cricket.tournaments.index') }}" class="inline-block px-4 py-2 rounded-lg bg-emerald-600 text-slate-900 text-sm font-semibold">Discover Tournaments</a>
                </div>
            @endforelse
        </div>
    @endif

    {{-- HISTORY TAB --}}
    @if($tab === 'history')
        <div class="space-y-3">
            @foreach($historyRequests as $req)
                <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <div class="font-bold text-slate-900">{{ $req->tournament?->name }} <span class="text-xs font-normal text-slate-500">({{ $req->team?->name }})</span></div>
                        <div class="text-xs text-slate-600 mt-0.5 capitalize">
                            Status: <strong>{{ $req->status }}</strong>
                            @if($req->rejection_reason) · Reason: {{ $req->rejection_reason }} @endif
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('local-cricket.tournaments.show', $req->tournament->slug) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs">View Tournament</a>
                        @if($req->status === 'rejected' && $req->tournament && !$req->tournament->isEntryClosed() && ($req->attempt_number ?? 1) < 3)
                            <a href="{{ route('local-cricket.tournaments.show', $req->tournament->slug) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-slate-900 text-xs font-semibold">Reapply</a>
                        @endif
                    </div>
                </div>
            @endforeach

            @foreach($historyTournaments as $t)
                <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <div class="font-bold text-slate-900">{{ $t->name }}</div>
                        <div class="text-xs text-slate-600 capitalize">Status: <strong>{{ $t->status }}</strong> @if($t->cancellation_reason) · {{ $t->cancellation_reason }} @endif</div>
                    </div>
                    <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs">View Tournament</a>
                </div>
            @endforeach

            @if($historyRequests->isEmpty() && $historyTournaments->isEmpty())
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
                    No past tournaments yet.
                </div>
            @endif
        </div>
    @endif

    {{-- Withdrawal Request Modal --}}
    @if($withdrawModalTournamentId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl max-w-md w-full p-5 space-y-3">
                <h3 class="text-lg font-bold text-slate-900">Request Team Withdrawal</h3>
                <p class="text-sm text-slate-600">The organiser will review and approve your withdrawal request before your slot is freed.</p>
                <textarea wire:model="withdrawReason" rows="3" placeholder="Reason for withdrawal..." class="w-full rounded-lg border border-slate-300 p-2 text-sm"></textarea>
                <div class="flex justify-end gap-2">
                    <button wire:click="$set('withdrawModalTournamentId', null)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">Cancel</button>
                    <button wire:click="submitTeamWithdrawal" class="px-4 py-2 rounded-lg bg-amber-600 text-slate-900 text-sm font-semibold">Send Request</button>
                </div>
            </div>
        </div>
    @endif
</div>
