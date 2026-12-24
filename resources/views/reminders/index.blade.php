@extends('layouts.app')

@section('title', 'Pengaturan Pengingat - ' . $classroom->name . ' - CLASSHUB')

@section('content')
    <x-class-shell :classroom="$classroom" active="reminders">
        <div class="mx-auto max-w-3xl space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <div>
                <h1 class="text-2xl font-bold tracking-tight">Aturan Pengingat Otomatis</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Atur jadwal pengingat otomatis sebelum tenggat tugas dan waktu mulai acara.
                </p>
            </div>

            <form method="GET" action="{{ route('classes.reminders.index', $classroom) }}" class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[220px] flex-1">
                        <label for="mata_kuliah" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Cakupan Aturan</label>
                        <select
                            id="mata_kuliah"
                            name="mata_kuliah"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                        >
                            @if ($isAdmin)
                                <option value="">Default Kelas (Semua Mata Kuliah)</option>
                            @endif
                            @foreach ($courses as $course)
                                <option value="{{ $course->getKey() }}" @selected($selectedCourse?->getKey() === $course->getKey())>
                                    {{ $course->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                    >
                        Pilih
                    </button>
                </div>
                @if ($selectedCourse !== null)
                    <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">
                        Aturan khusus mata kuliah ini menggantikan seluruh aturan default kelas untuk jenis yang disimpan.
                    </p>
                @endif
            </form>

            @foreach (['task' => ['label' => 'Pengingat Tenggat Tugas', 'checked' => $taskEnabledOffsets], 'event' => ['label' => 'Pengingat Acara Kelas', 'checked' => $eventEnabledOffsets]] as $subjectKey => $config)
                <form
                    method="POST"
                    action="{{ route('classes.reminders.update', $classroom) }}"
                    class="space-y-4 rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="course_id" value="{{ $selectedCourse?->getKey() }}">
                    <input type="hidden" name="subject" value="{{ $subjectKey }}">

                    <h2 class="text-lg font-semibold">{{ $config['label'] }}</h2>

                    <div class="space-y-2">
                        @foreach ($defaultOffsets as $offset)
                            <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark">
                                <input
                                    type="checkbox"
                                    name="enabled_offsets[]"
                                    value="{{ $offset }}"
                                    @checked(in_array($offset, $config['checked'], true))
                                    class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand dark:border-slate-700"
                                >
                                <span>{{ \App\Models\ReminderRule::formatOffset($offset) }}</span>
                            </label>
                        @endforeach
                    </div>

                    <button
                        type="submit"
                        @disabled(! $classroom->isActive())
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-95 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-brand-dark dark:text-slate-950"
                    >
                        Simpan {{ $config['label'] }}
                    </button>
                </form>
            @endforeach
        </div>
    </x-class-shell>
@endsection
