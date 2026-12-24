@extends('layouts.app')

@section('title', $classroom->name . ' - Dashboard - CLASSHUB')

@section('content')
    <x-class-shell :classroom="$classroom" active="dashboard">
        <div class="space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($classroom->isInactive())
                <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                    Status kelas ini sedang nonaktif (hanya baca).
                </div>
            @endif

            @if ($highlightedAnnouncements->isNotEmpty())
                <section aria-label="Pengumuman penting dan disematkan" class="space-y-3">
                    @foreach ($highlightedAnnouncements as $item)
                        <article class="rounded-xl border p-4 {{ $item->priority->badgeClasses() }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                    @if ($item->is_pinned)
                                        <span>Disematkan</span>
                                    @endif
                                    <span>{{ $item->priority->label() }}</span>
                                    <span>· {{ $item->category->label() }}</span>
                                    @if ($item->course)
                                        <span>· {{ $item->course->name }}</span>
                                    @endif
                                </div>
                                <a
                                    href="{{ route('classes.announcements.show', [$classroom, $item]) }}"
                                    class="text-xs font-semibold underline"
                                >
                                    Baca selengkapnya
                                </a>
                            </div>
                            <h2 class="mt-1.5 text-base font-bold">{{ $item->title }}</h2>
                            <p class="mt-1 line-clamp-2 whitespace-pre-line text-sm">{{ $item->body }}</p>
                        </article>
                    @endforeach
                </section>
            @endif

            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <div class="flex flex-wrap items-start gap-4">
                    @if ($classroom->photo_path)
                        <img
                            src="{{ route('classes.photo', $classroom) }}"
                            alt="Foto kelas {{ $classroom->name }}"
                            class="h-16 w-16 shrink-0 rounded-lg border border-slate-200 object-cover dark:border-slate-700"
                        >
                    @endif

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold tracking-tight">{{ $classroom->name }}</h1>
                            <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                {{ $classroom->status->label() }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            {{ $classroom->study_program }}, {{ $classroom->faculty }}, {{ $classroom->institution }}
                        </p>
                        <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">
                            Angkatan <span class="tabular-nums">{{ $classroom->cohort_year }}</span> ·
                            <span class="tabular-nums font-semibold">{{ $activeMembersCount }}</span> anggota aktif ·
                            Peran Anda: {{ $membership->role->label() }}
                        </p>
                    </div>
                </div>

                @if ($classroom->description)
                    <p class="mt-4 text-sm text-slate-700 dark:text-slate-300">
                        {{ $classroom->description }}
                    </p>
                @endif

                <div class="mt-4 rounded-lg border border-slate-200 bg-canvas p-4 dark:border-slate-700 dark:bg-canvas-dark">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Semester Aktif
                            </p>
                            @if ($activeSemester)
                                <p class="mt-1 text-sm font-semibold">
                                    Semester <span class="tabular-nums">{{ $activeSemester->number }}</span>
                                    ({{ $activeSemester->term->label() }} {{ $activeSemester->academic_year }})
                                </p>
                                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
                                    {{ $activeSemester->starts_on->format('d M Y') }} - {{ $activeSemester->ends_on->format('d M Y') }}
                                </p>
                            @else
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                    Belum ada semester aktif saat ini.
                                </p>
                            @endif
                        </div>

                        <a
                            href="{{ route('classes.semesters.index', $classroom) }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-surface px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-surface-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Lihat Semester
                        </a>
                    </div>
                </div>
            </section>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold">Tugas Terdekat</h2>
                        <a
                            href="{{ route('classes.tasks.index', $classroom) }}"
                            class="text-xs font-medium text-brand hover:underline dark:text-brand-dark"
                        >
                            Lihat semua
                        </a>
                    </div>

                    @if ($upcomingTasks->isEmpty())
                        <div class="mt-4 rounded-lg border border-dashed border-slate-300 bg-canvas p-5 text-center dark:border-slate-700 dark:bg-canvas-dark">
                            <p class="text-sm font-medium">Belum ada tugas terdekat</p>
                            <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                Daftar tugas aktif pada semester ini akan muncul di sini.
                            </p>
                        </div>
                    @else
                        <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($upcomingTasks as $task)
                                <li class="py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <a
                                            href="{{ route('classes.tasks.show', [$classroom, $task]) }}"
                                            class="font-medium text-ink hover:text-brand dark:text-ink-dark dark:hover:text-brand-dark"
                                        >
                                            {{ $task->title }}
                                        </a>
                                        @if ($task->timeLabel())
                                            <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                                {{ $task->timeLabel() }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                        {{ $task->course->name }} · Tenggat
                                        <span class="tabular-nums">{{ $task->deadline_at->timezone(config('classhub.timezone'))->format('d M Y H:i') }}</span> WIB
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold">Pengumuman Terbaru</h2>
                        <a
                            href="{{ route('classes.announcements.index', $classroom) }}"
                            class="text-xs font-medium text-brand hover:underline dark:text-brand-dark"
                        >
                            Lihat semua
                        </a>
                    </div>

                    @if ($recentAnnouncements->isEmpty())
                        <div class="mt-4 rounded-lg border border-dashed border-slate-300 bg-canvas p-5 text-center dark:border-slate-700 dark:bg-canvas-dark">
                            <p class="text-sm font-medium">Belum ada pengumuman</p>
                            <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                Pengumuman penting dan informasi kelas akan tampil di bagian ini.
                            </p>
                        </div>
                    @else
                        <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($recentAnnouncements as $announcement)
                                <li class="py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <a
                                            href="{{ route('classes.announcements.show', [$classroom, $announcement]) }}"
                                            class="font-medium text-ink hover:text-brand dark:text-ink-dark dark:hover:text-brand-dark"
                                        >
                                            {{ $announcement->title }}
                                        </a>
                                        <span class="rounded-md border px-2 py-0.5 text-xs font-medium {{ $announcement->priority->badgeClasses() }}">
                                            {{ $announcement->priority->label() }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                        {{ $announcement->category->label() }}
                                        @if ($announcement->course)
                                            · {{ $announcement->course->name }}
                                        @endif
                                        @if ($announcement->effectivePublishedAt())
                                            · <span class="tabular-nums">{{ $announcement->effectivePublishedAt()->timezone(config('classhub.timezone'))->format('d M Y H:i') }}</span> WIB
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            @if ($upcomingEvents->isNotEmpty())
                <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold">Acara &amp; Hitung Mundur</h2>
                        <a
                            href="{{ route('classes.events.index', $classroom) }}"
                            class="text-xs font-medium text-brand hover:underline dark:text-brand-dark"
                        >
                            Lihat semua
                        </a>
                    </div>

                    <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($upcomingEvents as $event)
                            @php
                                $eventEndMs = $event->ends_at !== null
                                    ? $event->ends_at->getTimestampMs()
                                    : $event->effectiveEndsAt()->getTimestampMs() + 1;
                            @endphp
                            <li class="py-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <a
                                            href="{{ route('classes.events.show', [$classroom, $event]) }}"
                                            class="font-medium text-ink hover:text-brand dark:text-ink-dark dark:hover:text-brand-dark"
                                        >
                                            {{ $event->title }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
                                            {{ $event->type->label() }}
                                            @if ($event->course)
                                                · {{ $event->course->name }}
                                            @endif
                                            · <span class="tabular-nums">{{ $event->starts_at->timezone(config('classhub.timezone'))->format('d M Y H:i') }}</span> WIB
                                        </p>
                                    </div>
                                    <x-countdown
                                        :target-ms="$event->starts_at->getTimestampMs()"
                                        :end-ms="$eventEndMs"
                                        expired-text="Berlangsung"
                                        finished-text="Selesai"
                                        :compact="true"
                                    />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($isAdmin && $recentActivities !== null)
                <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                    <h2 class="text-lg font-semibold">Aktivitas Terbaru</h2>

                    @if ($recentActivities->isEmpty())
                        <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                            Belum ada catatan aktivitas di kelas ini.
                        </p>
                    @else
                        <ul class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($recentActivities as $activity)
                                <li class="flex flex-wrap items-baseline justify-between gap-2 py-2.5 text-sm">
                                    <span>{{ $activity['summary'] }}</span>
                                    <span class="text-xs tabular-nums text-slate-600 dark:text-slate-400">
                                        {{ $activity['time'] }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        </div>
    </x-class-shell>
@endsection
