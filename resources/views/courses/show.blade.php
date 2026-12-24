@extends('layouts.app')

@section('title', $course->name . ' - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="courses">
        <div class="space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($course->isArchived())
                <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                    Mata kuliah ini sedang diarsipkan.
                </div>
            @endif

            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $course->color->badgeClasses() }}">
                            <span class="h-2 w-2 rounded-full {{ $course->color->dotClass() }}" aria-hidden="true"></span>
                            {{ $course->code }} · {{ $course->name }}
                        </span>
                        <h1 class="mt-3 text-2xl font-bold tracking-tight">{{ $course->name }}</h1>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Semester {{ $course->semester->number }} ({{ $course->semester->term->label() }} {{ $course->semester->academic_year }}) ·
                            <span class="tabular-nums">{{ $course->sks }}</span> SKS
                            @if ($course->lecturer_name)
                                · {{ $course->lecturer_name }}
                            @endif
                            @if ($course->room)
                                · Ruang {{ $course->room }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @can('update', [$course, $classroom])
                            <a
                                href="{{ route('classes.courses.edit', [$classroom, $course]) }}"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                            >
                                Edit
                            </a>
                        @endcan

                        @can('archive', [$course, $classroom])
                            <a
                                href="{{ route('classes.courses.archive.confirm', [$classroom, $course]) }}"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                            >
                                Arsipkan
                            </a>
                        @endcan

                        @can('restore', [$course, $classroom])
                            <form method="POST" action="{{ route('classes.courses.restore', [$classroom, $course]) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                                >
                                    Pulihkan
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>

                @if ($course->description)
                    <p class="mt-4 text-sm text-slate-700 dark:text-slate-300">
                        {{ $course->description }}
                    </p>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <h2 class="text-lg font-semibold">Jadwal Mingguan (WIB)</h2>

                @if ($course->schedules->isEmpty())
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                        Belum ada jadwal mingguan yang diatur.
                    </p>
                @else
                    <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($course->schedules as $schedule)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                                <span class="font-medium">{{ $schedule->day_of_week->label() }}</span>
                                <span class="text-slate-600 dark:text-slate-300">
                                    <span class="tabular-nums">{{ $schedule->startsAtFormatted() }} - {{ $schedule->endsAtFormatted() }}</span> WIB
                                    @if ($schedule->room || $course->room)
                                        · {{ $schedule->room ?: $course->room }}
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </x-class-shell>
@endsection
