@extends('layouts.app')

@section('title', $event->title . ' - ' . $classroom->name . ' - CLASSHUB')

@section('content')
    @php
        $eventEndMs = $event->ends_at !== null
            ? $event->ends_at->getTimestampMs()
            : $event->effectiveEndsAt()->getTimestampMs() + 1;
    @endphp

    <x-class-shell :classroom="$classroom" active="events">
        <div class="mx-auto max-w-3xl space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <div>
                <a
                    href="{{ route('classes.events.index', [$classroom, 'semester' => $event->semester_id]) }}"
                    class="text-sm font-medium text-brand hover:underline dark:text-brand-dark"
                >
                    Kembali ke daftar acara
                </a>
            </div>

            <article class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded border border-slate-300 px-2 py-0.5 font-medium dark:border-slate-700">
                                {{ $event->type->label() }}
                            </span>
                            <span class="rounded border border-slate-300 px-2 py-0.5 font-medium dark:border-slate-700">
                                {{ $event->statusLabel() }}
                            </span>
                            @if ($event->isArchived())
                                <span class="rounded border border-amber-400 px-2 py-0.5 font-medium text-amber-800 dark:border-amber-700 dark:text-amber-300">
                                    Diarsipkan
                                </span>
                            @endif
                        </div>

                        <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $event->title }}</h1>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Semester {{ $event->semester->number }} ({{ $event->semester->term->label() }} {{ $event->semester->academic_year }})
                            @if ($event->course)
                                · {{ $event->course->name }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @can('update', [$event, $classroom])
                            <a
                                href="{{ route('classes.events.edit', [$classroom, $event]) }}"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                            >
                                Ubah
                            </a>
                        @endcan

                        @can('delete', [$event, $classroom])
                            <a
                                href="{{ route('classes.events.archive.confirm', [$classroom, $event]) }}"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800"
                            >
                                Arsipkan
                            </a>
                        @endcan

                        @can('restore', [$event, $classroom])
                            <form method="POST" action="{{ route('classes.events.restore', [$classroom, $event->getKey()]) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                                >
                                    Pulihkan
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>

                <x-countdown
                    :target-ms="$event->starts_at->getTimestampMs()"
                    :end-ms="$eventEndMs"
                    label="Hitung Mundur Acara"
                    expired-text="Berlangsung"
                    finished-text="Selesai"
                    :formatted-time="$event->starts_at->timezone($timezone)->format('d M Y H:i') . ' WIB'"
                />

                <dl class="mt-5 grid gap-4 rounded-lg border border-slate-200 bg-canvas p-4 text-sm sm:grid-cols-2 dark:border-slate-700 dark:bg-canvas-dark">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Waktu Mulai</dt>
                        <dd class="mt-1 tabular-nums font-medium">{{ $event->starts_at->timezone($timezone)->format('d M Y H:i') }} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Waktu Selesai</dt>
                        <dd class="mt-1 tabular-nums font-medium">
                            @if ($event->ends_at)
                                {{ $event->ends_at->timezone($timezone)->format('d M Y H:i') }} WIB
                            @else
                                Akhir hari ({{ $event->starts_at->timezone($timezone)->format('d M Y') }} 23:59 WIB)
                            @endif
                        </dd>
                    </div>
                    @if ($event->location)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Lokasi</dt>
                            <dd class="mt-1 font-medium">{{ $event->location }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dibuat oleh</dt>
                        <dd class="mt-1 font-medium">{{ $event->creator->name }}</dd>
                    </div>
                </dl>

                @if ($event->description)
                    <div class="mt-5">
                        <h2 class="text-sm font-semibold">Deskripsi</h2>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ $event->description }}</p>
                    </div>
                @endif
            </article>
        </div>
    </x-class-shell>
@endsection
