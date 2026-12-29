<div class="max-w-5xl mx-auto px-4 py-6 pb-24 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ route('local-cricket.my-tournaments') }}" class="text-xs text-slate-500 hover:underline">&larr; Back to My Tournaments</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Manage: {{ $tournament->name }}</h1>
            <p class="text-sm text-slate-600">
                Status: <strong class="capitalize">{{ $tournament->status }}</strong>
                · Approved Teams: <strong>{{ $approvedTeams->count() }}</strong>{{ $tournament->max_teams ? ' / ' . $tournament->max_teams : '' }}
                @if(!is_null($slotsLeft)) · Slots Left: <strong>{{ $slotsLeft }}</strong> @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('local-cricket.tournaments.show', $tournament->slug) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm font-medium">View Public Page</a>
            @if(!$tournament->registration_closed_at && !in_array($tournament->status, ['cancelled', 'completed'], true))
                <button wire:click="closeRegistration" class="px-3 py-2 rounded-lg bg-amber-100 text-amber-900 text-sm font-medium">Close Registration</button>
            @elseif($tournament->registration_closed_at && !in_array($tournament->status, ['cancelled', 'completed'], true))
                <button wire:click="reopenRegistration" class="px-3 py-2 rounded-lg bg-emerald-100 text-emerald-900 text-sm font-medium">Reopen Registration</button>
            @endif
        </div>
    </div>

    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ $flashMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">{{ $errorMessage }}</div>
    @endif

    {{-- Pending Requests --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
        <h2 class="text-lg font-bold text-slate-900">Pending & Waitlist Requests ({{ $pendingRequests->count() }})</h2>
        @forelse($pendingRequests as $req)
            @php
                $tel = \App\Models\LocalTournament::formatTelLink($req->captain_contact_number);
                $wa = \App\Models\LocalTournament::formatWhatsAppLink($req->captain_contact_number);
            @endphp
            <div class="border border-slate-200 rounded-lg p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="font-bold text-slate-900">
                        {{ $req->team?->name }}
                        @if($req->is_waitlist) <span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Waitlist</span> @endif
                        <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ $req->source === 'invite_link' ? 'Invite' : 'Public' }}</span>
                    </div>
                    <div class="text-sm text-slate-600">Captain: {{ $req->user?->name ?? 'N/A' }} · {{ $req->captain_contact_number }}</div>
                    <div class="flex gap-2 mt-1">
                        @if($tel)<a href="{{ $tel }}" class="text-xs px-2 py-1 rounded bg-slate-100 font-medium">Call</a>@endif
                        @if($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="text-xs px-2 py-1 rounded bg-emerald-100 text-emerald-800 font-medium">WhatsApp</a>@endif
                    </div>
                </div>
                <div class="flex flex-col sm:items-end gap-2">
                    <div class="flex gap-2">
                        <button wire:click="approveRequest({{ $req->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold">Approve</button>
                        <button wire:click="rejectRequest({{ $req->id }})" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-sm">Reject</button>
                    </div>
                    <input type="text" wire:model="rejectReasons.{{ $req->id }}" placeholder="Optional reason..." class="px-2.5 py-1 text-xs border border-slate-300 rounded w-52">
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">No pending requests right now.</p>
        @endforelse
    </div>

    {{-- Approved Teams --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="text-lg font-bold text-slate-900">Approved Teams ({{ $approvedTeams->count() }})</h2>
            @if($myTeams->isNotEmpty())
                <div class="flex gap-2">
                    <select wire:model="organiserTeamId" class="text-xs border border-slate-300 rounded-lg px-2 py-1.5">
                        <option value="">Add My Team...</option>
                        @foreach($myTeams as $mt)
                            <option value="{{ $mt->id }}">{{ $mt->name }}</option>
                        @endforeach
                    </select>
                    <button wire:click="addMyTeam" class="px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 hover:bg-amber-400 text-xs font-medium shadow-sm transition">Add</button>
                </div>
            @endif
        </div>
        @forelse($approvedTeams as $team)
            <div class="border border-slate-200 rounded-lg p-3 flex items-center justify-between">
                <div>
                    <div class="font-bold text-slate-900">
                        {{ $team->name }}
                        @if(($team->pivot->source ?? '') === 'organiser_added')
                            <span class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-800">Organiser Team</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500">Source: {{ $team->pivot->source ?? 'public' }}</div>
                </div>
                <button wire:click="openRemoveModal({{ $team->id }})" class="px-3 py-1.5 rounded-lg text-xs text-rose-700 border border-rose-200 hover:bg-rose-50">Remove Team</button>
            </div>
        @empty
            <p class="text-sm text-slate-500">No approved teams yet.</p>
        @endforelse
    </div>

    {{-- Invite Link --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
        <h2 class="text-lg font-bold text-slate-900">Invite Link</h2>
        @if($inviteUrl)
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text" readonly value="{{ $inviteUrl }}" class="flex-1 px-3 py-2 text-xs rounded-lg border border-slate-300 bg-slate-50">
                <a href="https://wa.me/?text={{ urlencode($tournament->shareText()) }}" target="_blank" rel="noopener" class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold text-center">Share WhatsApp</a>
                <button wire:click="regenerateInvite" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-medium">Regenerate</button>
                <button wire:click="revokeInvite" class="px-3 py-2 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-medium">Revoke</button>
            </div>
        @else
            <button wire:click="regenerateInvite" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium shadow-sm transition">Generate Invite Link</button>
        @endif
    </div>

    {{-- Settings --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">Join & Contact Settings</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Join Mode</label>
                <select wire:model="joinMode" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="public">Public Apply</option>
                    <option value="invite_only">Invite Link Only</option>
                    <option value="both">Public & Invite Link</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Contact Visibility</label>
                <select wire:model="contactVisibility" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="everyone">Everyone (Public)</option>
                    <option value="logged_in">Logged-in Users Only</option>
                    <option value="hidden">Hidden</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Organiser Contact Name</label>
                <input type="text" wire:model="contactName" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Organiser Contact Number</label>
                <input type="text" wire:model="contactNumber" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <label class="flex items-start gap-2 pt-2 text-sm text-slate-800">
            <input type="checkbox" wire:model="shareAbandonedPoints" class="mt-1 h-4 w-4 rounded border-slate-300">
            <span>
                Share points when a match is abandoned or has no result
                <span class="block text-xs text-slate-600">When off, both teams get 0 points for abandoned and no-result matches. Cancelled matches never give points.</span>
            </span>
        </label>
        <div class="flex justify-between items-center pt-2">
            <button wire:click="saveSettings" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold">Save Settings</button>
            @if($tournament->status !== 'cancelled')
                <button wire:click="$set('showCancelModal', true)" class="px-4 py-2 rounded-lg text-rose-700 border border-rose-200 text-sm font-medium hover:bg-rose-50">Cancel Tournament</button>
            @endif
        </div>
    </div>

    {{-- Remove Team Modal --}}
    @if($removeTeamId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl max-w-md w-full p-5 space-y-3">
                <h3 class="text-lg font-bold text-slate-900">Remove Approved Team</h3>
                <p class="text-sm text-slate-600">This marks the team as removed without deleting match history.</p>
                <textarea wire:model="removeReason" rows="3" placeholder="Reason required..." class="w-full rounded-lg border border-slate-300 p-2 text-sm"></textarea>
                <div class="flex justify-end gap-2">
                    <button wire:click="$set('removeTeamId', null)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">Cancel</button>
                    <button wire:click="confirmRemoveTeam" class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-semibold">Remove Team</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Cancel Tournament Modal --}}
    @if($showCancelModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl max-w-md w-full p-5 space-y-3">
                <h3 class="text-lg font-bold text-slate-900">Cancel Tournament</h3>
                <p class="text-sm text-slate-600">All pending requests will expire and the public page will show a Cancelled banner.</p>
                <textarea wire:model="cancelReason" rows="3" placeholder="Reason required..." class="w-full rounded-lg border border-slate-300 p-2 text-sm"></textarea>
                <div class="flex justify-end gap-2">
                    <button wire:click="$set('showCancelModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">Back</button>
                    <button wire:click="cancelTournament" class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-semibold">Confirm Cancel</button>
                </div>
            </div>
        </div>
    @endif
</div>
