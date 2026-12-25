@props(['activeTab' => 'live', 'liveCount' => null, 'localCount' => null, 'upcomingCount' => null, 'finishedCount' => null])

<div class="flex gap-1 p-1 bg-slate-100 rounded-xl border border-slate-200 overflow-x-auto no-scrollbar">
    <!-- Live Tab -->
    <button 
        type="button"
        @click="activeTab = 'live'" 
        :class="activeTab === 'live' ? 'bg-red-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white font-semibold'"
        class="relative flex items-center justify-center gap-1.5 min-h-[44px] py-2 px-3 rounded-lg text-xs transition-all duration-100 shrink-0"
    >
        @if(!is_null($liveCount) && $liveCount > 0)
            <span class="relative flex h-1.5 w-1.5">
                <span :class="activeTab === 'live' ? 'bg-white' : 'bg-red-600'" class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75"></span>
                <span :class="activeTab === 'live' ? 'bg-white' : 'bg-red-600'" class="relative inline-flex rounded-full h-1.5 w-1.5"></span>
            </span>
        @endif
        <span>Live</span>
        @if(!is_null($liveCount) && $liveCount > 0)
            <span :class="activeTab === 'live' ? 'bg-white/25 text-white' : 'bg-red-50 text-red-700 border border-red-200'" class="text-[10px] px-1.5 py-px font-bold rounded">
                {{ $liveCount }}
            </span>
        @endif
    </button>

    <!-- Local Tab -->
    <button 
        type="button"
        @click="activeTab = 'local'" 
        :class="activeTab === 'local' ? 'bg-brand-lime text-brand-navy font-bold shadow-xs' : 'text-emerald-700 hover:text-brand-navy hover:bg-white font-semibold'"
        class="relative flex items-center justify-center gap-1.5 min-h-[44px] py-2 px-3 rounded-lg text-xs transition-all duration-100 shrink-0"
    >
        <span>Local</span>
        @if(!is_null($localCount) && $localCount > 0)
            <span :class="activeTab === 'local' ? 'bg-brand-navy/15 text-brand-navy' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'" class="text-[10px] px-1.5 py-px font-bold rounded">
                {{ $localCount }}
            </span>
        @endif
    </button>

    <!-- Upcoming Tab -->
    <button 
        type="button"
        @click="activeTab = 'upcoming'" 
        :class="activeTab === 'upcoming' ? 'bg-brand-navy text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white font-semibold'"
        class="relative flex items-center justify-center gap-1.5 min-h-[44px] py-2 px-3 rounded-lg text-xs transition-all duration-100 shrink-0"
    >
        <span>Upcoming</span>
    </button>

    <!-- Finished Tab -->
    <button 
        type="button"
        @click="activeTab = 'finished'" 
        :class="activeTab === 'finished' ? 'bg-white text-brand-navy border border-slate-300 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white font-semibold'"
        class="relative flex items-center justify-center gap-1.5 min-h-[44px] py-2 px-3 rounded-lg text-xs transition-all duration-100 shrink-0"
    >
        <span>Finished</span>
    </button>
</div>
