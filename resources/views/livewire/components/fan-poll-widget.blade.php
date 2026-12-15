<div>
    @if($polls->isNotEmpty())
        @if($variant === 'sidebar')
            <div class="rounded-2xl bg-[#111B2B] border border-[#253248] p-4 space-y-3 shadow-lg"
                 x-data="{ active: 0, total: {{ $polls->count() }} }">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-sm">🗳️</span>
                        <h3 class="text-xs font-black uppercase tracking-wider text-amber-400">Fan Polls</h3>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if($polls->count() > 1)
                            <button type="button" @click="active = (active - 1 + total) % total"
                                class="w-6 h-6 rounded-lg bg-[#0D1422] border border-[#253248] text-slate-300 hover:text-white text-xs flex items-center justify-center transition">‹</button>
                            <button type="button" @click="active = (active + 1) % total"
                                class="w-6 h-6 rounded-lg bg-[#0D1422] border border-[#253248] text-slate-300 hover:text-white text-xs flex items-center justify-center transition">›</button>
                        @endif
                        <a href="{{ route('polls') }}" wire:navigate class="text-[11px] font-semibold text-[#94A3B8] hover:text-amber-400 transition ml-1">All →</a>
                    </div>
                </div>

                @foreach($polls as $idx => $poll)
                    @php
                        $votesA = (int) ($poll->votes_a ?? 0);
                        $votesB = (int) ($poll->votes_b ?? 0);
                        $votesC = !empty($poll->option_c) ? (int) ($poll->votes_c ?? 0) : 0;
                        $totalVotes = $votesA + $votesB + $votesC;
                        $pctA = $totalVotes > 0 ? (int) round(($votesA / $totalVotes) * 100) : 0;
                        $pctB = $totalVotes > 0 ? (int) round(($votesB / $totalVotes) * 100) : 0;
                        $pctC = !empty($poll->option_c) && $totalVotes > 0 ? max(0, 100 - $pctA - $pctB) : 0;
                        $userChoice = $votedPolls[$poll->id] ?? null;
                    @endphp
                    <div x-show="active === {{ $idx }}" x-cloak class="space-y-2.5">
                        @if($poll->image_url)
                            <img src="{{ $poll->image_url }}" alt="{{ $poll->question }}" class="w-full h-28 object-cover rounded-xl border border-slate-800" loading="lazy">
                        @endif
                        <p class="text-xs font-bold text-white leading-snug">{{ $poll->question }}</p>
                        <div class="space-y-1.5">
                            @foreach(['option_a' => [$poll->option_a, $pctA, 'amber'], 'option_b' => [$poll->option_b, $pctB, 'cyan'], 'option_c' => [$poll->option_c, $pctC, 'emerald']] as $optKey => $optMeta)
                                @if(!empty($optMeta[0]))
                                    @php
                                        $isSelected = $userChoice === $optKey;
                                        $barColor = match($optMeta[2]) {
                                            'cyan' => 'bg-cyan-500/20',
                                            'emerald' => 'bg-emerald-500/20',
                                            default => 'bg-amber-500/20',
                                        };
                                        $pctColor = match($optMeta[2]) {
                                            'cyan' => 'text-cyan-400',
                                            'emerald' => 'text-emerald-400',
                                            default => 'text-amber-400',
                                        };
                                    @endphp
                                    <button type="button"
                                        wire:click="vote({{ $poll->id }}, '{{ $optKey }}')"
                                        @if($userChoice !== null) disabled @endif
                                        class="relative w-full text-left px-3 py-2 rounded-xl border transition overflow-hidden flex items-center justify-between gap-2 {{ $isSelected ? 'border-amber-400 bg-slate-900' : 'border-[#253248] bg-[#0D1422] hover:bg-[#172337]' }} disabled:cursor-default">
                                        @if($totalVotes > 0)
                                            <span class="absolute inset-y-0 left-0 {{ $barColor }} transition-all duration-300" style="width: {{ $optMeta[1] }}%;"></span>
                                        @endif
                                        <span class="relative text-xs font-semibold text-slate-100 truncate">
                                            {{ $optMeta[0] }}
                                            @if($isSelected)
                                                <span class="ml-1 text-[10px] text-amber-400 font-bold">✓</span>
                                            @endif
                                        </span>
                                        <span class="relative text-[11px] font-mono font-bold {{ $pctColor }} shrink-0">{{ $optMeta[1] }}%</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                        <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono pt-0.5">
                            <span>{{ number_format($totalVotes) }} {{ $totalVotes === 1 ? 'vote' : 'votes' }}</span>
                            @if($polls->count() > 1)
                                <span>{{ $idx + 1 }} / {{ $polls->count() }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <section class="rounded-2xl bg-[#111B2B] border border-[#253248] p-4 sm:p-5 space-y-4 shadow-lg"
                     x-data="{ active: 0, total: {{ $polls->count() }} }">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-base">🗳️</span>
                        <h2 class="text-sm sm:text-base font-extrabold text-white">Fan Polls</h2>
                        <span class="text-[10px] font-black uppercase tracking-wider text-amber-400 bg-amber-500/10 border border-amber-500/25 px-2 py-0.5 rounded-full">Live</span>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($polls->count() > 1)
                            <button type="button" @click="active = (active - 1 + total) % total"
                                class="w-7 h-7 rounded-lg bg-[#0D1422] border border-[#253248] text-slate-300 hover:text-white text-sm flex items-center justify-center transition">‹</button>
                            <button type="button" @click="active = (active + 1) % total"
                                class="w-7 h-7 rounded-lg bg-[#0D1422] border border-[#253248] text-slate-300 hover:text-white text-sm flex items-center justify-center transition">›</button>
                        @endif
                        <a href="{{ route('polls') }}" wire:navigate class="text-[11px] font-semibold text-[#94A3B8] hover:text-amber-400 transition">View All →</a>
                    </div>
                </div>

                <div class="relative">
                    @foreach($polls as $idx => $poll)
                        @php
                            $votesA = (int) ($poll->votes_a ?? 0);
                            $votesB = (int) ($poll->votes_b ?? 0);
                            $votesC = !empty($poll->option_c) ? (int) ($poll->votes_c ?? 0) : 0;
                            $totalVotes = $votesA + $votesB + $votesC;
                            $pctA = $totalVotes > 0 ? (int) round(($votesA / $totalVotes) * 100) : 0;
                            $pctB = $totalVotes > 0 ? (int) round(($votesB / $totalVotes) * 100) : 0;
                            $pctC = !empty($poll->option_c) && $totalVotes > 0 ? max(0, 100 - $pctA - $pctB) : 0;
                            $userChoice = $votedPolls[$poll->id] ?? null;
                        @endphp
                        <div x-show="active === {{ $idx }}" x-cloak class="space-y-3">
                            @if($poll->image_url)
                                <img src="{{ $poll->image_url }}" alt="{{ $poll->question }}" class="w-full h-40 sm:h-48 object-cover rounded-xl border border-slate-800" loading="lazy">
                            @endif
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm sm:text-base font-bold text-white leading-snug">{{ $poll->question }}</h3>
                                <span class="text-[11px] text-slate-400 font-mono shrink-0">{{ number_format($totalVotes) }} {{ $totalVotes === 1 ? 'vote' : 'votes' }}</span>
                            </div>

                            <div class="space-y-2">
                                @foreach(['option_a' => [$poll->option_a, $pctA, 'amber'], 'option_b' => [$poll->option_b, $pctB, 'cyan'], 'option_c' => [$poll->option_c, $pctC, 'emerald']] as $optKey => $optMeta)
                                    @if(!empty($optMeta[0]))
                                        @php
                                            $isSelected = $userChoice === $optKey;
                                            $barColor = match($optMeta[2]) {
                                                'cyan' => 'bg-cyan-500/20',
                                                'emerald' => 'bg-emerald-500/20',
                                                default => 'bg-amber-500/20',
                                            };
                                            $pctColor = match($optMeta[2]) {
                                                'cyan' => 'text-cyan-400',
                                                'emerald' => 'text-emerald-400',
                                                default => 'text-amber-400',
                                            };
                                        @endphp
                                        <button type="button"
                                            wire:click="vote({{ $poll->id }}, '{{ $optKey }}')"
                                            @if($userChoice !== null) disabled @endif
                                            class="relative w-full text-left px-3.5 py-2.5 rounded-xl border transition overflow-hidden flex items-center justify-between gap-2 {{ $isSelected ? 'border-amber-400 bg-slate-900' : 'border-[#253248] bg-[#0D1422] hover:bg-[#172337]' }} disabled:cursor-default">
                                            @if($totalVotes > 0)
                                                <span class="absolute inset-y-0 left-0 {{ $barColor }} transition-all duration-300" style="width: {{ $optMeta[1] }}%;"></span>
                                            @endif
                                            <span class="relative text-xs sm:text-sm font-semibold text-slate-100 truncate">
                                                {{ $optMeta[0] }}
                                                @if($isSelected)
                                                    <span class="ml-1 text-[10px] text-amber-400 font-bold">✓ Your vote</span>
                                                @endif
                                            </span>
                                            <span class="relative text-xs font-mono font-bold {{ $pctColor }} shrink-0">{{ $optMeta[1] }}%</span>
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($polls->count() > 1)
                    <div class="flex items-center justify-center gap-1.5 pt-1">
                        @foreach($polls as $idx => $poll)
                            <button type="button" @click="active = {{ $idx }}"
                                :class="active === {{ $idx }} ? 'w-5 bg-amber-400' : 'w-1.5 bg-slate-700 hover:bg-slate-600'"
                                class="h-1.5 rounded-full transition-all"></button>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    @endif
</div>
