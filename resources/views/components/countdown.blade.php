@props([
    'targetMs',
    'endMs' => null,
    'label' => 'Hitung Mundur',
    'expiredText' => 'Berlangsung',
    'finishedText' => 'Selesai',
    'formattedTime' => null,
    'compact' => false,
])

<div
    x-data="{
        targetMs: {{ (int) $targetMs }},
        endMs: {{ $endMs !== null ? (int) $endMs : 'null' }},
        expiredText: @js($expiredText),
        finishedText: @js($finishedText),
        text: '',
        init() {
            this.update();
            setInterval(() => this.update(), 1000);
        },
        update() {
            const now = Date.now();
            if (this.endMs !== null && now >= this.endMs) {
                this.text = this.finishedText;
                return;
            }
            const diff = this.targetMs - now;
            if (diff <= 0) {
                this.text = this.expiredText;
                return;
            }
            const totalSec = Math.max(0, Math.floor(diff / 1000));
            const days = Math.floor(totalSec / 86400);
            const hours = Math.floor((totalSec % 86400) / 3600);
            const mins = Math.floor((totalSec % 3600) / 60);
            const secs = totalSec % 60;
            const pad = (n) => String(n).padStart(2, '0');
            this.text = `${days} hari ${pad(hours)}:${pad(mins)}:${pad(secs)}`;
        }
    }"
    {{ $attributes->merge([
        'class' => $compact
            ? 'inline-flex items-center rounded-md border border-slate-300 bg-canvas px-2.5 py-1 text-xs font-semibold tabular-nums text-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-brand-dark'
            : 'mt-5 rounded-lg border border-slate-200 bg-canvas p-4 dark:border-slate-700 dark:bg-canvas-dark',
    ]) }}
>
    @if ($compact)
        <span x-text="text">Memuat...</span>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $label }}
                </p>
                <p class="mt-1 text-xl font-bold tabular-nums text-brand dark:text-brand-dark" x-text="text">
                    Memuat...
                </p>
            </div>
            @if ($formattedTime)
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    <span class="tabular-nums font-semibold">{{ $formattedTime }}</span>
                </p>
            @endif
        </div>
    @endif
</div>
