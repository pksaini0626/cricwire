@props([
    'balls' => [],
])

@if(!empty($balls))
    <div
        class="cw-recent-balls-strip"
        role="region"
        aria-label="Recent balls"
        x-data="{
            isDown: false,
            startX: 0,
            scrollLeft: 0,
            startDrag(e) {
                this.isDown = true;
                this.startX = e.pageX - this.$el.offsetLeft;
                this.scrollLeft = this.$el.scrollLeft;
            },
            stopDrag() {
                this.isDown = false;
            },
            moveDrag(e) {
                if (!this.isDown) return;
                e.preventDefault();
                const x = e.pageX - this.$el.offsetLeft;
                const walk = (x - this.startX) * 1.5;
                this.$el.scrollLeft = this.scrollLeft - walk;
            }
        }"
        :class="{ 'is-dragging': isDown }"
        @mousedown="startDrag($event)"
        @mouseleave="stopDrag()"
        @mouseup="stopDrag()"
        @mousemove="moveDrag($event)"
    >
        @foreach($balls as $ball)
            @php
                $label = is_array($ball) ? ($ball['label'] ?? $ball['runs'] ?? '•') : $ball;
                $isWicket = is_array($ball) ? !empty($ball['is_wicket']) : str_contains((string) $label, 'W');
                $isSix = is_array($ball) ? !empty($ball['is_six']) : ((string) $label === '6');
                $isFour = is_array($ball) ? !empty($ball['is_four']) : ((string) $label === '4');
                $pillClass = $isWicket
                    ? 'bg-rose-500/20 border-rose-500/50 text-rose-300'
                    : ($isSix
                        ? 'bg-amber-500/20 border-amber-400/50 text-[var(--cp-accent)]'
                        : ($isFour
                            ? 'bg-emerald-500/20 border-emerald-400/50 text-[var(--cp-success)]'
                            : 'bg-[var(--cp-surface)] border-[var(--cp-line)] text-[var(--cp-text)]'));
            @endphp
            <span class="inline-flex items-center justify-center min-w-[30px] h-7 px-2 rounded-lg border text-xs font-mono font-semibold shrink-0 snap-start {{ $pillClass }}">
                {{ $label }}
            </span>
        @endforeach
    </div>
@endif
