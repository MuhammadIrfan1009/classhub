@extends('layouts.app')

@section('title', 'Mata Kuliah - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="courses">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Mata Kuliah</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Daftar mata kuliah dan jadwal perkuliahan mingguan.
                    </p>
                </div>

                @if ($canCreate)
                    <a
                        href="{{ route('classes.courses.create', [$classroom, 'semester' => $selectedSemester?->id]) }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Tambah Mata Kuliah
                    </a>
                @endif
            </div>

            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($semesters->isNotEmpty())
                <form method="GET" action="{{ route('classes.courses.index', $classroom) }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                    <div class="min-w-[200px] flex-1">
                        <label for="semester_filter" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Pilih semester</label>
                        <select
                            id="semester_filter"
                            name="semester"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                            @foreach ($semesters as $sem)
                                <option value="{{ $sem->id }}" @selected($selectedSemester?->id === $sem->id)>
                                    Semester {{ $sem->number }} ({{ $sem->term->label() }} {{ $sem->academic_year }}) - {{ $sem->status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <label class="flex min-h-[44px] items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            name="arsip"
                            value="1"
                            @checked($showArchived)
                            class="h-4 w-4 rounded border-slate-300 text-brand dark:border-slate-700"
                        >
                        <span>Tampilkan arsip</span>
                    </label>

                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Terapkan
                    </button>
                </form>
            @endif

            @if ($semesters->isEmpty())
                <section class="rounded-xl border border-slate-200 bg-surface p-8 text-center dark:border-slate-800 dark:bg-surface-dark">
                    <h2 class="text-lg font-semibold">Belum ada semester</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Tambahkan semester terlebih dahulu sebelum membuat mata kuliah.
                    </p>
                </section>
            @elseif ($courses->isEmpty())
                <section class="rounded-xl border border-slate-200 bg-surface p-8 text-center dark:border-slate-800 dark:bg-surface-dark">
                    <h2 class="text-lg font-semibold">
                        {{ $showArchived ? 'Tidak ada mata kuliah diarsipkan' : 'Belum ada mata kuliah' }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        {{ $showArchived ? 'Belum ada mata kuliah yang diarsipkan pada semester ini.' : 'Belum ada mata kuliah pada semester yang dipilih.' }}
                    </p>
                </section>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($courses as $course)
                        <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-surface p-5 dark:border-slate-800 dark:bg-surface-dark">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $course->color->badgeClasses() }}">
                                        <span class="h-2 w-2 rounded-full {{ $course->color->dotClass() }}" aria-hidden="true"></span>
                                        {{ $course->code }} · {{ $course->name }}
                                    </span>
                                    <span class="text-xs font-medium text-slate-600 tabular-nums dark:text-slate-400">
                                        {{ $course->sks }} SKS
                                    </span>
                                </div>

                                <h2 class="mt-3 text-lg font-semibold">{{ $course->name }}</h2>
                                @if ($course->lecturer_name)
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $course->lecturer_name }}</p>
                                @endif

                                @if ($course->activeAssignments->isNotEmpty())
                                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                        PJ: {{ $course->activeAssignments->map(fn ($a) => $a->member->user->name)->join(', ') }}
                                    </p>
                                @endif

                                @if ($course->schedules->isNotEmpty())
                                    <ul class="mt-3 space-y-1 text-xs text-slate-600 dark:text-slate-400">
                                        @foreach ($course->schedules as $schedule)
                                            <li>
                                                {{ $schedule->day_of_week->label() }},
                                                <span class="tabular-nums">{{ $schedule->startsAtFormatted() }} - {{ $schedule->endsAtFormatted() }}</span> WIB
                                                @if ($schedule->room || $course->room)
                                                    · {{ $schedule->room ?: $course->room }}
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                <a
                                    href="{{ route('classes.courses.show', [$classroom, $course]) }}"
                                    class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                                >
                                    Detail
                                </a>

                                @can('restore', [$course, $classroom])
                                    <form method="POST" action="{{ route('classes.courses.restore', [$classroom, $course]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                                        >
                                            Pulihkan
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </article>
                    @endforeach
                </div>

                <div>
                    {{ $courses->links() }}
                </div>
            @endif
        </div>
    </x-class-shell>
@endsection
