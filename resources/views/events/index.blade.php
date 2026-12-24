@extends('layouts.app')

@section('title', 'Acara - ' . $classroom->name . ' - CLASSHUB')

@section('content')
    <x-class-shell :classroom="$classroom" active="events">
        <div class="space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Acara Kelas</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Agenda UTS, UAS, presentasi, praktikum, dan kegiatan kelas dalam zona waktu WIB.
                    </p>
                </div>

                @if ($canCreate)
                    <a
                        href="{{ route('classes.events.create', [$classroom, 'semester' => $selectedSemester?->getKey()]) }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:focus-visible:outline-brand-dark"
                    >
                        Tambah Acara
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('classes.events.index', $classroom) }}" class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="semester" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Semester</label>
                        <select
                            id="semester"
                            name="semester"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                        >
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->getKey() }}" @selected($selectedSemester?->getKey() === $semester->getKey())>
                                    Semester {{ $semester->number }} ({{ $semester->term->label() }} {{ $semester->academic_year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="jenis" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Jenis Acara</label>
                        <select
                            id="jenis"
                            name="jenis"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                        >
                            <option value="">Semua jenis</option>
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected($selectedType === $type->value)>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($isAdmin)
                        <div class="flex items-end">
                            <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    name="arsip"
                                    value="1"
                                    @checked($showArchived)
                                    class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand dark:border-slate-700"
                                >
                                <span>Tampilkan arsip</span>
                            </label>
                        </div>
                    @endif

                    <div class="flex items-end gap-2">
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Terapkan
                        </button>
                    </div>
                </div>
            </form>

            @if ($showArchived)
                <section class="space-y-3">
                    <h2 class="text-lg font-semibold">Acara Diarsipkan</h2>
                    @if ($archivedEvents->isEmpty())
                        <div class="rounded-xl border border-dashed border-slate-300 bg-surface p-6 text-center dark:border-slate-700 dark:bg-surface-dark">
                            <p class="text-sm font-medium">Tidak ada acara yang diarsipkan.</p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($archivedEvents as $event)
                                <article class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                                <span class="rounded border border-slate-300 px-2 py-0.5 font-medium dark:border-slate-700">
                                                    {{ $event->type->label() }}
                                                </span>
                                                @if ($event->course)
                                                    <span>{{ $event->course->name }}</span>
                                                @endif
                                                <span>· Diarsipkan</span>
                                            </div>
                                            <a
                                                href="{{ route('classes.events.show', [$classroom, $event]) }}"
                                                class="mt-1 block text-base font-semibold text-ink hover:text-brand dark:text-ink-dark dark:hover:text-brand-dark"
                                            >
                                                {{ $event->title }}
                                            </a>
                                            <p class="mt-1 text-xs tabular-nums text-slate-600 dark:text-slate-400">
                                                {{ $event->starts_at->timezone($timezone)->format('d M Y H:i') }} WIB
                                            </p>
                                        </div>

                                        @can('restore', [$event, $classroom])
                                            <form method="POST" action="{{ route('classes.events.restore', [$classroom, $event->getKey()]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                                                >
                                                    Pulihkan
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @else
                <section class="space-y-3">
                    <h2 class="text-lg font-semibold">Acara Mendatang &amp; Berlangsung</h2>
                    @if ($upcomingEvents->isEmpty())
                        <div class="rounded-xl border border-dashed border-slate-300 bg-surface p-6 text-center dark:border-slate-700 dark:bg-surface-dark">
                            <p class="text-sm font-medium">Belum ada acara mendatang</p>
                            <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                Acara baru pada semester terpilih akan tampil di sini.
                            </p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($upcomingEvents as $event)
                                @php
                                    $eventEndMs = $event->ends_at !== null
                                        ? $event->ends_at->getTimestampMs()
                                        : $event->effectiveEndsAt()->getTimestampMs() + 1;
                                @endphp
                                <article class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                                <span class="rounded border border-slate-300 px-2 py-0.5 font-medium dark:border-slate-700">
                                                    {{ $event->type->label() }}
                                                </span>
                                                <span class="rounded border border-slate-300 px-2 py-0.5 font-medium dark:border-slate-700">
                                                    {{ $event->statusLabel() }}
                                                </span>
                                                @if ($event->course)
                                                    <span class="text-slate-600 dark:text-slate-400">{{ $event->course->name }}</span>
                                                @endif
                                            </div>
                                            <a
                                                href="{{ route('classes.events.show', [$classroom, $event]) }}"
                                                class="mt-1.5 block text-base font-semibold text-ink hover:text-brand dark:text-ink-dark dark:hover:text-brand-dark"
                                            >
                                                {{ $event->title }}
                                            </a>
                                            <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                                Mulai: <span class="tabular-nums font-medium">{{ $event->starts_at->timezone($timezone)->format('d M Y H:i') }}</span> WIB
                                                @if ($event->ends_at)
                                                    · Selesai: <span class="tabular-nums font-medium">{{ $event->ends_at->timezone($timezone)->format('d M Y H:i') }}</span> WIB
                                                @endif
                                                @if ($event->location)
                                                    · Lokasi: {{ $event->location }}
                                                @endif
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
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="space-y-3">
                    <h2 class="text-lg font-semibold">Acara Lewat</h2>
                    @if ($pastEvents->isEmpty())
                        <div class="rounded-xl border border-dashed border-slate-300 bg-surface p-6 text-center dark:border-slate-700 dark:bg-surface-dark">
                            <p class="text-sm font-medium">Belum ada acara yang telah selesai.</p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($pastEvents as $event)
                                <article class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                                <span class="rounded border border-slate-300 px-2 py-0.5 font-medium dark:border-slate-700">
                                                    {{ $event->type->label() }}
                                                </span>
                                                <span class="rounded border border-slate-300 px-2 py-0.5 font-medium dark:border-slate-700">
                                                    {{ $event->statusLabel() }}
                                                </span>
                                                @if ($event->course)
                                                    <span>{{ $event->course->name }}</span>
                                                @endif
                                            </div>
                                            <a
                                                href="{{ route('classes.events.show', [$classroom, $event]) }}"
                                                class="mt-1.5 block text-base font-semibold text-ink hover:text-brand dark:text-ink-dark dark:hover:text-brand-dark"
                                            >
                                                {{ $event->title }}
                                            </a>
                                            <p class="mt-1 text-xs tabular-nums text-slate-600 dark:text-slate-400">
                                                {{ $event->starts_at->timezone($timezone)->format('d M Y H:i') }} WIB
                                                @if ($event->location)
                                                    · {{ $event->location }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </x-class-shell>
@endsection
