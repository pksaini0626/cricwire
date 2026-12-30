<div class="max-w-5xl mx-auto px-4 py-6 pb-24 space-y-6">
    <x-organizer-nav :tournament="$tournament" />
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

    @php
        $orgContact = trim((string) ($tournament->organizer_contact_number ?: ($tournament->organizer?->organizerProfile?->contact_number ?? '')));
    @endphp
    @if($orgContact === '')
        <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm">
            Apna contact number <a href="{{ route('local-cricket.organizer.edit') }}" class="font-bold underline">organiser profile</a> me add karo, warna teams contact nahi kar payegi aur invite bhejna band rahega.
        </div>
    @endif

    {{-- Approved Teams --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Approved Teams ({{ $approvedTeams->count() }})</h2>
                @if($tournament->entry_fee_amount > 0)
                    <p class="text-xs text-slate-600">Entry Fee <strong>₹{{ number_format($tournament->entry_fee_amount) }} per team</strong></p>
                @endif
            </div>
            <a href="{{ route('local-cricket.tournaments.invite-teams', $tournament->slug) }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold shadow-sm transition">
                Browse and Invite Teams
            </a>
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
                <div class="flex items-center gap-2">
                    @if($groups->isNotEmpty())
                        <select wire:model="teamGroups.{{ $team->id }}" class="text-xs border border-slate-300 rounded-lg px-2 py-1.5">
                            <option value="">No group</option>
                            @foreach($groups as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                        <button wire:click="assignTeamToGroup({{ $team->id }})" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 shadow-sm transition">Save</button>
                    @endif
                    <button wire:click="openRemoveModal({{ $team->id }})" class="px-3 py-1.5 rounded-lg text-xs text-rose-700 border border-rose-200 hover:bg-rose-50">Remove Team</button>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">No approved teams yet.</p>
        @endforelse
    </div>

    {{-- Tournament Groups --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">Tournament Groups</h2>
        @if($groupsLocked)
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs">Groups are locked because fixture matches have been generated. Delete the fixtures to edit groups.</div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-end gap-2">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Number of groups (2 to 8)</label>
                <input type="number" min="2" max="8" wire:model="groupCount" class="w-32 px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white">
            </div>
            <button wire:click="createGroups" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium shadow-sm transition">
                {{ $groups->isEmpty() ? 'Create Groups' : 'Recreate Groups' }}
            </button>
            @if($groups->isNotEmpty())
                <button wire:click="distributeGroups" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-medium shadow-sm transition">Auto Distribute Teams</button>
            @endif
        </div>

        @if($groups->isEmpty())
            <p class="text-sm text-slate-500">No groups yet. Create groups and assign approved teams.</p>
        @else
            <div class="space-y-2">
                @foreach($groups as $g)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border border-slate-200 rounded-lg p-3">
                        <div class="flex items-center gap-2 flex-1">
                            <input type="text" wire:model="groupNames.{{ $g->id }}" class="flex-1 px-3 py-1.5 text-sm rounded-lg border border-slate-300 bg-white">
                            <button wire:click="saveGroupName({{ $g->id }})" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium hover:bg-slate-50">Rename</button>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-500">
                                {{ $approvedTeams->filter(fn ($t) => (int) ($t->pivot->group_id ?? 0) === (int) $g->id)->count() }} teams
                            </span>
                            <button wire:click="deleteGroup({{ $g->id }})" class="px-3 py-1.5 rounded-lg text-xs text-rose-700 border border-rose-200 hover:bg-rose-50">Delete</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col sm:flex-row sm:items-end gap-2 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Qualifiers per group</label>
                    <input type="number" min="1" wire:model="qualifiersPerGroup" class="w-32 px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white" placeholder="e.g. 2">
                </div>
                <button wire:click="saveQualifiers" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium hover:bg-slate-50">Save Qualifiers</button>
                @if($tournament->qualifiers_per_group)
                    <span class="text-xs text-slate-500">Top {{ $tournament->qualifiers_per_group }} per group qualify for next stage.</span>
                @endif
            </div>
        @endif
    </div>

    {{-- Fixtures --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">Fixture Generator</h2>

        @if($fixtures->isEmpty())
            <div class="flex flex-col sm:flex-row sm:items-end gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Format</label>
                    <select wire:model="fixtureMode" class="px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white">
                        <option value="league">Single League (all approved teams)</option>
                        <option value="group">Group Stage (2 groups minimum)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Start date & time</label>
                    <input type="datetime-local" wire:model="fixtureStartAt" class="px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white">
                </div>
                <button wire:click="previewFixtures" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium hover:bg-slate-50">Preview Fixtures</button>
            </div>

            @if(!empty($fixturePreview))
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="text-left px-3 py-2">#</th>
                                <th class="text-left px-3 py-2">Round</th>
                                @if($fixtureMode === 'group')
                                    <th class="text-left px-3 py-2">Group</th>
                                @endif
                                <th class="text-left px-3 py-2">Match</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($fixturePreview as $i => $pf)
                                <tr class="border-t border-slate-100">
                                    <td class="px-3 py-2">{{ $i + 1 }}</td>
                                    <td class="px-3 py-2">Round {{ $pf['round_number'] }}</td>
                                    @if($fixtureMode === 'group')
                                        <td class="px-3 py-2">{{ $pf['group_name'] }}</td>
                                    @endif
                                    <td class="px-3 py-2">{{ $pf['team_a'] }} vs {{ $pf['team_b'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button wire:click="createFixtures" wire:confirm="Generate these fixtures? Groups will be locked until fixtures are deleted." class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium shadow-sm transition">Create {{ count($fixturePreview) }} Fixtures</button>
            @endif
        @else
            <p class="text-xs text-slate-500">Schedule starts at the selected time, 1 hour apart per fixture. Edit date/time or ground on any unstarted fixture.</p>
            <div class="space-y-2">
                @foreach($fixtures as $fx)
                    <div class="border border-slate-200 rounded-lg p-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-sm font-semibold text-slate-900">
                                #{{ $fx->match_number }} · Round {{ $fx->round_number ?? '-' }}
                                @if($fx->group_id)
                                    @php $grpName = optional($groups->firstWhere('id', $fx->group_id))->name; @endphp
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $grpName }}</span>
                                @endif
                                <span class="font-normal text-slate-700">{{ $fx->teamA?->name ?? 'TBD' }} vs {{ $fx->teamB?->name ?? 'TBD' }}</span>
                            </div>
                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ ucfirst(str_replace('_', ' ', $fx->status)) }}</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-end gap-2">
                            <div class="flex-1">
                                <label class="block text-xs text-slate-500 mb-1">Date & time</label>
                                <input type="datetime-local" wire:model="fixtureEdits.{{ $fx->id }}.scheduled_at" class="w-full px-3 py-1.5 text-sm rounded-lg border border-slate-300 bg-white">
                            </div>
                            <div class="flex-1">
                                <label class="block text-xs text-slate-500 mb-1">Ground</label>
                                <input type="text" wire:model="fixtureEdits.{{ $fx->id }}.ground_name" class="w-full px-3 py-1.5 text-sm rounded-lg border border-slate-300 bg-white">
                            </div>
                            <button wire:click="saveFixtureSchedule({{ $fx->id }})" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium shadow-sm transition">Save</button>
                            <button wire:click="deleteFixture({{ $fx->id }})" wire:confirm="Delete this fixture?" class="px-3 py-1.5 rounded-lg text-xs text-rose-700 border border-rose-200 hover:bg-rose-50">Delete</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Points Table (Phase 3C) --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 space-y-4">
        @if($pointsFlashMessage)
            <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                {{ $pointsFlashMessage }}
            </div>
        @endif

        <x-points-table
            :tabs="$standingsTabs"
            :form="$standingsForm"
            :summary="$standingsSummary"
            :warnings="$standingsWarnings"
            title="Points Table"
            subtitle="Auto-calculated from completed league and group matches. Recalculate after editing a result."
            empty-message="No approved teams yet. The table appears once teams are approved."
        >
            <x-slot:actions>
                <a href="{{ route('local-cricket.tournaments.show', $tournament->slug) }}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition">
                    Public page
                </a>
                <button type="button" wire:click="recalculateStandings" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition disabled:opacity-60">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v6h6M20 20v-6h-6M20 9A8 8 0 0 0 6.3 5.3L4 7m16 10-2.3 1.7A8 8 0 0 1 4 15"/></svg>
                    <span wire:loading.remove wire:target="recalculateStandings">Recalculate</span>
                    <span wire:loading wire:target="recalculateStandings">Recalculating...</span>
                </button>
            </x-slot:actions>
        </x-points-table>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Points Settings</h3>
                <p class="text-xs text-slate-500 mt-0.5">Changing these values recalculates the whole table.</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1" for="pointsWin">Win</label>
                    <input id="pointsWin" type="number" min="0" max="10" wire:model="pointsWin" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums">
                    @error('pointsWin') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1" for="pointsTie">Tie</label>
                    <input id="pointsTie" type="number" min="0" max="10" wire:model="pointsTie" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums">
                    @error('pointsTie') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1" for="pointsNr">No result</label>
                    <input id="pointsNr" type="number" min="0" max="10" wire:model="pointsNr" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums">
                    @error('pointsNr') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1" for="pointsLoss">Loss</label>
                    <input id="pointsLoss" type="number" min="-5" max="5" wire:model="pointsLoss" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums">
                    @error('pointsLoss') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-700 mb-1.5">Tie-break order (first match wins)</p>
                <ol class="space-y-1.5">
                    @foreach($tiebreakerOrder as $i => $key)
                        <li class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                            <span class="flex items-center gap-2 text-slate-800">
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-slate-100 text-[11px] font-bold text-slate-600 tabular-nums">{{ $i + 1 }}</span>
                                {{ $tiebreakerLabels[$key] ?? $key }}
                            </span>
                            <span class="flex items-center gap-1">
                                <button type="button" wire:click="moveTiebreaker({{ $i }}, -1)" @disabled($i === 0) title="Move up"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 15 7-7 7 7"/></svg>
                                </button>
                                <button type="button" wire:click="moveTiebreaker({{ $i }}, 1)" @disabled($loop->last) title="Move down"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"/></svg>
                                </button>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="flex justify-end">
                <button type="button" wire:click="savePointsConfig" wire:loading.attr="disabled"
                    class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold shadow-sm transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="savePointsConfig">Save &amp; Recalculate</span>
                    <span wire:loading wire:target="savePointsConfig">Saving...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Knockout Bracket --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4" id="knockout-bracket">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold text-slate-900">Knockout Bracket</h2>
            @if($knockoutSummary['exists'])
                <span class="text-xs text-slate-600">{{ $knockoutSummary['completed'] }}/{{ $knockoutSummary['total'] }} completed · {{ $knockoutSummary['live'] }} live · {{ $knockoutSummary['upcoming'] }} upcoming</span>
            @endif
        </div>

        @if($knockoutFlashMessage)
            <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ $knockoutFlashMessage }}</div>
        @endif

        @if(!$knockoutSummary['exists'])
            <div class="space-y-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">Qualifiers from current standings ({{ count($knockoutQualified) }})</h3>
                    @if(count($knockoutQualified))
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach($knockoutQualified as $q)
                                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">
                                    <span class="font-semibold text-emerald-700">{{ $q['seed_label'] }}</span>
                                    {{ $q['team_name'] }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-1 text-xs text-slate-500">No qualified teams found. Approve teams and set qualifiers per group first.</p>
                    @endif
                    @if(!in_array(count($knockoutQualified), [2, 4, 8], true))
                        <p class="mt-2 text-xs text-amber-700">Knockout bracket needs 2, 4 or 8 qualified teams.</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Start date & time</label>
                        <input type="datetime-local" wire:model="knockoutStartAt" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Matches per day</label>
                        <select wire:model="knockoutPerDay" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach([1, 2, 3, 4, 5, 6] as $n)
                                <option value="{{ $n }}">{{ $n }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Gap between matches</label>
                        <select wire:model="knockoutGapHours" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach([2, 3, 4, 5] as $h)
                                <option value="{{ $h }}">{{ $h }} hours</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model.live="knockoutUseAuto" class="rounded border-slate-300">
                    Auto seeding from standings (uncheck to select teams manually)
                </label>

                @if(!$knockoutUseAuto)
                    <div class="space-y-2">
                        <p class="text-xs text-slate-600">First round slots. Each qualified team can be used only once.</p>
                        @foreach($knockoutManualPairs as $i => $pair)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 items-center">
                                <select wire:model="knockoutManualPairs.{{ $i }}.a" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Select team</option>
                                    @foreach($knockoutQualified as $q)
                                        <option value="{{ $q['team_id'] }}">{{ $q['seed_label'] }} · {{ $q['team_name'] }}</option>
                                    @endforeach
                                </select>
                                <select wire:model="knockoutManualPairs.{{ $i }}.b" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Select team</option>
                                    @foreach($knockoutQualified as $q)
                                        <option value="{{ $q['team_id'] }}">{{ $q['seed_label'] }} · {{ $q['team_name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        @if(empty($knockoutManualPairs))
                            <button wire:click="previewKnockout" class="px-3 py-2 rounded-lg border border-slate-300 text-sm font-medium">Load first round slots</button>
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap gap-2">
                    <button wire:click="previewKnockout" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium">Preview Bracket</button>
                    <button wire:click="createKnockout" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium shadow-sm transition">Generate Bracket</button>
                </div>

                @if(!empty($knockoutPreview))
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Preview</p>
                        <div class="grid gap-3 md:grid-cols-{{ min(3, max(1, count($knockoutPreview))) }}">
                            @foreach($knockoutPreview as $round)
                                <div class="space-y-2">
                                    <p class="text-xs font-semibold text-slate-700">{{ $round['title'] }}</p>
                                    @foreach($round['matches'] as $m)
                                        <div class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700">
                                            <span class="font-semibold text-slate-500 mr-1">{{ $m['label'] }}</span>
                                            {{ $m['a']['team_name'] ?? ($m['source_a'] ?? 'TBD') }}
                                            <span class="text-slate-400 mx-1">vs</span>
                                            {{ $m['b']['team_name'] ?? ($m['source_b'] ?? 'TBD') }}
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($knockoutConfirmPending)
                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm flex flex-wrap items-center justify-between gap-2">
                        <span>Some league/group matches are not complete. Generate the bracket from the current standings anyway?</span>
                        <button wire:click="createKnockout" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-medium">Yes, Generate</button>
                    </div>
                @endif
            </div>
        @else
            <x-knockout-bracket :bracket="$knockoutBracket" />
            <div class="border-t border-slate-100 pt-3">
                @if($knockoutSummary['has_started'])
                    <p class="text-xs text-slate-500">Bracket is locked because a knockout match has started or been completed.</p>
                @else
                    <button wire:click="deleteKnockout" wire:confirm="Delete the whole knockout bracket? All upcoming knockout matches will be removed." class="px-3 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-sm font-medium">Delete Bracket</button>
                    <span class="ml-2 text-xs text-slate-500">You can delete and regenerate before any knockout match starts.</span>
                @endif
            </div>
        @endif
    </div>

    {{-- Tournament Leaderboard (Phase 3E) --}}
    <section id="leaderboard" aria-label="Tournament Leaderboard">
        <x-tournament-leaderboard :tournament="$tournament" />
    </section>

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
