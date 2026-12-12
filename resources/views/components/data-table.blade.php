@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-xl border border-[var(--cp-line)] bg-[var(--cp-surface)]']) }}>
    <table class="w-full text-left border-collapse text-xs">
        @if(!empty($headers))
            <thead>
                <tr class="border-b border-[var(--cp-line)] text-[var(--cp-muted)] bg-[var(--cp-panel)]/60">
                    @foreach($headers as $header)
                        <th scope="col" class="px-3 py-2.5 font-semibold whitespace-nowrap">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody class="divide-y divide-[var(--cp-line)]/60 text-[var(--cp-text)]">
            {{ $slot }}
        </tbody>
    </table>
</div>
