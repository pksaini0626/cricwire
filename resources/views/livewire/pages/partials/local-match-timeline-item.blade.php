@if($entry['kind'] === 'update')
    @php $upd = $entry['item']; @endphp
    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 space-y-1">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-amber-100 border border-amber-300 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-amber-800">
                    Match Update
                </span>
                <span class="text-xs font-semibold text-slate-900">{{ $upd->type_label }}</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[11px] text-slate-600">{{ $upd->created_at?->diffForHumans() }}</span>
                @if($canManageNotes)
                    <button type="button" wire:click="openMatchUpdateModal({{ $upd->id }})" class="text-[11px] font-medium text-amber-700 hover:text-amber-800">Edit</button>
                    <button type="button" wire:click="deleteMatchUpdate({{ $upd->id }})" class="text-[11px] font-medium text-rose-700 hover:text-rose-800">Delete</button>
                @endif
            </div>
        </div>
        @if(filled($upd->message))
            <p class="text-xs text-slate-700">{{ $upd->message }}</p>
        @endif
    </div>
@else
    @php $ball = $entry['item']; @endphp
    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 space-y-1.5">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs">
                <span class="font-mono font-semibold text-emerald-700">{{ $ball->over_number }}.{{ $ball->ball_in_over }}</span>
                @if($ball->is_wicket)
                    <span class="rounded bg-rose-100 border border-rose-300 px-1.5 py-0.5 text-[10px] font-semibold text-rose-800">WICKET</span>
                @elseif(!$ball->extra_type && in_array((int) $ball->runs, [4, 6], true))
                    <span class="rounded bg-emerald-100 border border-emerald-300 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800">{{ $ball->runs }}</span>
                @endif
            </div>
            @if($canManageNotes)
                <button type="button" wire:click="openBallNoteModal({{ $ball->id }})"
                        class="rounded-full border border-slate-300 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 hover:border-amber-400 hover:text-amber-700">
                    {{ filled($ball->scorer_note) ? 'Edit Note' : '+ Note' }}
                </button>
            @endif
        </div>

        <p class="text-sm text-slate-900">{{ \App\Services\LocalCricketNoteService::cleanDisplayText($ball->commentary) }}</p>

        @if(filled($ball->scorer_note))
            <div class="flex items-start gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700">
                <span class="shrink-0 inline-flex items-center gap-1 rounded bg-amber-100 border border-amber-300 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">
                    <x-cw-icon name="info" class="w-3 h-3" />
                    <span>Note</span>
                </span>
                <span>{{ $ball->scorer_note }}</span>
            </div>
        @endif
    </div>
@endif
