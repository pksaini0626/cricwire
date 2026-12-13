@props(['tournamentId' => null, 'reportedUserId' => null])

@php
    $reportParams = array_filter([
        'tournament_id' => $tournamentId,
        'reported_user_id' => $reportedUserId,
    ]);
    $reportUrl = route('local-cricket.report', $reportParams);
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-xs sm:text-sm text-slate-200']) }}>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="space-y-1">
            <p class="leading-relaxed">
                <strong class="text-amber-400">100% Free Platform — No Fees or Subscription:</strong>
                CricWire does not charge any subscription, registration, or scoring fees for Local Cricket.
                If any organiser or creator asks you for money or charges in CricWire's name, please report them immediately.
                Scores and commentary are entered by local organisers/scorers; CricWire is not responsible for score errors or team disputes.
            </p>
        </div>
        <div class="shrink-0">
            <a href="{{ $reportUrl }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-amber-400/40 bg-amber-500/20 px-3.5 py-2 text-xs font-bold text-amber-300 hover:bg-amber-500/30 transition whitespace-nowrap">
                Report Now →
            </a>
        </div>
    </div>
</div>
