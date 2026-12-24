@php
    $initialSchedules = old('schedules');
    if (! is_array($initialSchedules)) {
        $initialSchedules = isset($course)
            ? $course->schedules->map(fn ($s) => [
                'id' => $s->id,
                'day_of_week' => $s->day_of_week->value,
                'starts_at' => $s->startsAtFormatted(),
                'ends_at' => $s->endsAtFormatted(),
                'room' => $s->room ?? '',
            ])->values()->all()
            : [];
    }
@endphp

<div
    x-data="{
        rows: @js($initialSchedules),
        addRow() {
            this.rows.push({ id: '', day_of_week: 1, starts_at: '08:00', ends_at: '09:40', room: '' });
        },
        removeRow(index) {
            this.rows.splice(index, 1);
        }
    }"
    class="space-y-3 border-t border-slate-200 pt-4 dark:border-slate-800"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-semibold">Jadwal Mingguan (WIB)</h2>
            <p class="text-xs text-slate-600 dark:text-slate-400">
                Opsional. Satu mata kuliah boleh memiliki beberapa jadwal di hari berbeda atau jam yang tidak bertumpuk.
            </p>
        </div>
        <button
            type="button"
            @click="addRow()"
            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
        >
            Tambah Jadwal
        </button>
    </div>

    @if ($errors->has('schedules.*'))
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900 dark:border-red-800 dark:bg-red-950/60 dark:text-red-200">
            @foreach ($errors->get('schedules.*') as $fieldErrors)
                @foreach ($fieldErrors as $message)
                    <p>{{ $message }}</p>
                @endforeach
            @endforeach
        </div>
    @endif

    <template x-if="rows.length === 0">
        <p class="rounded-lg border border-dashed border-slate-300 bg-canvas p-4 text-center text-xs text-slate-600 dark:border-slate-700 dark:bg-canvas-dark dark:text-slate-400">
            Belum ada jadwal mingguan ditambahkan.
        </p>
    </template>

    <div class="space-y-3">
        <template x-for="(row, index) in rows" :key="index">
            <div class="rounded-lg border border-slate-200 bg-canvas p-4 dark:border-slate-700 dark:bg-canvas-dark">
                <input type="hidden" :name="`schedules[${index}][id]`" x-model="row.id">

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label :for="`day_${index}`" class="block text-xs font-medium">Hari</label>
                        <select
                            :id="`day_${index}`"
                            :name="`schedules[${index}][day_of_week]`"
                            x-model="row.day_of_week"
                            required
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                            @foreach ($days as $day)
                                <option value="{{ $day->value }}">{{ $day->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label :for="`room_${index}`" class="block text-xs font-medium">Ruang (opsional)</label>
                        <input
                            :id="`room_${index}`"
                            :name="`schedules[${index}][room]`"
                            type="text"
                            x-model="row.room"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                    </div>

                    <div>
                        <label :for="`start_${index}`" class="block text-xs font-medium">Jam mulai</label>
                        <input
                            :id="`start_${index}`"
                            :name="`schedules[${index}][starts_at]`"
                            type="time"
                            x-model="row.starts_at"
                            required
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                    </div>

                    <div>
                        <label :for="`end_${index}`" class="block text-xs font-medium">Jam selesai</label>
                        <input
                            :id="`end_${index}`"
                            :name="`schedules[${index}][ends_at]`"
                            type="time"
                            x-model="row.ends_at"
                            required
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                    </div>
                </div>

                <div class="mt-3 flex justify-end">
                    <button
                        type="button"
                        @click="removeRow(index)"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-surface px-3 py-1.5 text-xs font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Hapus Jadwal
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>
