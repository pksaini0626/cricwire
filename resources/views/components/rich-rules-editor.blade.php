@props(['wireModel' => 'tournament_rules', 'label' => 'Match / Tournament Rules', 'placeholder' => 'Write all rules for the match or series here...'])

<div x-data="{
        content: @entangle($wireModel),
        exec(cmd, val = null) {
            document.execCommand(cmd, false, val);
            this.$refs.editor.focus();
            this.content = this.$refs.editor.innerHTML;
        }
    }"
    x-init="$refs.editor.innerHTML = content || ''"
    class="space-y-2">
    <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">{{ $label }}</label>

    <div class="rounded-xl border border-slate-700 bg-slate-900 overflow-hidden">
        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center gap-1 border-b border-slate-800 bg-slate-950/70 px-3 py-2">
            <button type="button" @click="exec('bold')" class="rounded px-2 py-1 text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white" title="Bold">B</button>
            <button type="button" @click="exec('italic')" class="rounded px-2 py-1 text-xs italic text-slate-300 hover:bg-slate-800 hover:text-white" title="Italic">I</button>
            <button type="button" @click="exec('underline')" class="rounded px-2 py-1 text-xs underline text-slate-300 hover:bg-slate-800 hover:text-white" title="Underline">U</button>
            <span class="mx-1 h-4 w-px bg-slate-800"></span>
            <button type="button" @click="exec('insertUnorderedList')" class="rounded px-2 py-1 text-xs text-slate-300 hover:bg-slate-800 hover:text-white" title="Bullet List">&bull; List</button>
            <button type="button" @click="exec('insertOrderedList')" class="rounded px-2 py-1 text-xs text-slate-300 hover:bg-slate-800 hover:text-white" title="Numbered List">1. List</button>
            <span class="mx-1 h-4 w-px bg-slate-800"></span>
            <button type="button" @click="exec('formatBlock', 'H3')" class="rounded px-2 py-1 text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white" title="Heading">H3</button>
            <button type="button" @click="exec('removeFormat')" class="rounded px-2 py-1 text-xs text-slate-400 hover:bg-slate-800 hover:text-rose-300" title="Clear Formatting">Clear</button>
        </div>

        {{-- Editable Area --}}
        <div x-ref="editor"
             contenteditable="true"
             @input="content = $refs.editor.innerHTML"
             data-placeholder="{{ $placeholder }}"
             class="min-h-[150px] max-h-[320px] overflow-y-auto px-4 py-3 text-sm text-slate-100 focus:outline-none prose prose-invert prose-sm max-w-none">
        </div>
    </div>
</div>
