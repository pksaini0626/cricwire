@if($entry['kind'] === 'update')
    @php $upd = $entry['item']; @endphp
    <div class="rounded-xl border border-amber-500/35 bg-amber-500/10 px-4 py-3 space-y-1">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-amber-500/20 border border-amber-500/40 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-300">
                    Match Update
                </span>
                <span class="text-xs font-bold text-white">{{ $upd->type_label }}</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[11px] text-slate-400">{{ $upd->created_at?->diffForHumans() }}</span>
                @if($canManageNotes)
                    <button type="button" wire:click="openMatchUpdateModal({{ $upd->id }})" class="text-[11px] font-semibold text-amber-300 hover:text-amber-200">Edit</button>
                    <button type="button" wire:click="deleteMatchUpdate({{ $upd->id }})" class="text-[11px] font-semibold text-rose-400 hover:text-rose-300">Delete</button>
                @endif
            </div>
        </div>
        @if(filled($upd->message))
            <p class="text-xs text-slate-200">{{ $upd->message }}</p>
        @endif
    </div>
@else
    @php $ball = $entry['item']; @endphp
    <div class="rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-3 space-y-1.5">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs">
                <span class="font-mono font-bold text-emerald-400">{{ $ball->over_number }}.{{ $ball->ball_in_over }}</span>
                @if($ball->is_wicket)
                    <span class="rounded bg-rose-500/20 border border-rose-500/40 px-1.5 py-0.5 text-[10px] font-bold text-rose-300">WICKET</span>
                @elseif(!$ball->extra_type && in_array((int) $ball->runs, [4, 6], true))
                    <span class="rounded bg-emerald-500/20 border border-emerald-500/40 px-1.5 py-0.5 text-[10px] font-bold text-emerald-300">{{ $ball->runs }}</span>
                @endif
            </div>
            @if($canManageNotes)
                <button type="button" wire:click="openBallNoteModal({{ $ball->id }})"
                        class="rounded-full border border-slate-700 px-2.5 py-0.5 text-[11px] font-semibold text-slate-300 hover:border-amber-400/60 hover:text-amber-300">
                    {{ filled($ball->scorer_note) ? 'Edit Note' : '+ Note' }}
                </button>
            @endif
        </div>

        <p class="text-sm text-slate-100">{{ \App\Services\LocalCricketNoteService::cleanDisplayText($ball->commentary) }}</p>

        @if(filled($ball->scorer_note))
            <div class="flex items-start gap-2 rounded-lg border border-slate-800 bg-slate-900/80 px-2.5 py-1.5 text-xs text-slate-200">
                <span class="shrink-0 inline-flex items-center gap-1 rounded bg-amber-500/15 border border-amber-500/30 px-1.5 py-0.5 text-[10px] font-bold text-amber-300">
                    📌 Note
                </span>
                <span>{{ $ball->scorer_note }}</span>
            </div>
        @endif
    </div>
@endif
