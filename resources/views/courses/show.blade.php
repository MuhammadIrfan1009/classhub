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
                <h2 class="text-lg font-semibold">Penanggung Jawab (PJ) Mata Kuliah</h2>

                @if ($course->activeAssignments->isEmpty())
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                        Belum ada PJ yang ditunjuk untuk mata kuliah ini.
                    </p>
                @else
                    <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($course->activeAssignments as $assignment)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
                                <span class="font-medium">{{ $assignment->member->user->name }}</span>

                                @can('revoke', [$assignment, $course, $classroom])
                                    <a
                                        href="{{ route('classes.courses.pj.revoke.confirm', [$classroom, $course, $assignment]) }}"
                                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3 py-1.5 text-xs font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                                    >
                                        Cabut PJ
                                    </a>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @endif

                @can('assign', [\App\Models\CourseAssignment::class, $course, $classroom])
                    @if ($eligibleMembers->isNotEmpty())
                        <form method="POST" action="{{ route('classes.courses.pj.store', [$classroom, $course]) }}" class="mt-5 flex flex-wrap items-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                            @csrf

                            <div class="min-w-[200px] flex-1">
                                <label for="class_member_id" class="block text-xs font-medium text-slate-600 dark:text-slate-300">
                                    Tunjuk anggota aktif sebagai PJ
                                </label>
                                <select
                                    id="class_member_id"
                                    name="class_member_id"
                                    required
                                    class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                                >
                                    @foreach ($eligibleMembers as $member)
                                        <option value="{{ $member->id }}">{{ $member->user->name }}</option>
                                    @endforeach
                                </select>
                                @error('class_member_id')
                                    <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                            >
                                Tunjuk PJ
                            </button>
                        </form>
                    @endif
                @endcan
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
            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">Dokumen &amp; Materi</h2>
                    <a
                        href="{{ route('classes.documents.index', [$classroom, 'semester' => $course->semester_id, 'mata_kuliah' => $course->id]) }}"
                        class="text-xs font-medium text-brand hover:underline dark:text-brand-dark"
                    >
                        Buka Pusat Dokumen
                    </a>
                </div>

                @if ($course->documents->isEmpty())
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                        Belum ada dokumen untuk mata kuliah ini.
                    </p>
                @else
                    <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($course->documents as $document)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
                                <div>
                                    <span class="font-medium">{{ $document->title }}</span>
                                    <span class="ml-2 text-xs text-slate-600 dark:text-slate-400">
                                        {{ $document->category->label() }} · {{ $document->type->label() }}
                                    </span>
                                </div>

                                @if ($document->type === \App\Enums\AttachmentType::File)
                                    <a
                                        href="{{ route('classes.documents.download', [$classroom, $document->id]) }}"
                                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-xs font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                                    >
                                        Unduh
                                    </a>
                                @else
                                    <a
                                        href="{{ $document->url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-xs font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                                    >
                                        Buka Tautan
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </x-class-shell>
@endsection
