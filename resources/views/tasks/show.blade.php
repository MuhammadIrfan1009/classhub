@extends('layouts.app')

@section('title', $task->title . ' - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="tasks">
        <div class="space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $task->course->color->badgeClasses() }}">
                                <span class="h-2 w-2 rounded-full {{ $task->course->color->dotClass() }}" aria-hidden="true"></span>
                                {{ $task->course->code }} · {{ $task->course->name }}
                            </span>
                            <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                {{ $task->status->label() }}
                            </span>
                            @if ($task->timeLabel())
                                <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                    {{ $task->timeLabel() }}
                                </span>
                            @endif
                        </div>

                        <h1 class="mt-3 text-2xl font-bold tracking-tight">{{ $task->title }}</h1>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Diberikan {{ $task->assigned_on->format('d M Y') }}
                            @if ($task->lecturer_name)
                                · Dosen: {{ $task->lecturer_name }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @can('publish', [$task, $classroom])
                            <form method="POST" action="{{ route('classes.tasks.publish', [$classroom, $task]) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                                >
                                    Terbitkan
                                </button>
                            </form>
                        @endcan

                        @can('update', [$task, $classroom])
                            <a
                                href="{{ route('classes.tasks.edit', [$classroom, $task]) }}"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                            >
                                Edit
                            </a>
                        @endcan

                        @can('archive', [$task, $classroom])
                            <a
                                href="{{ route('classes.tasks.archive.confirm', [$classroom, $task]) }}"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                            >
                                Arsipkan
                            </a>
                        @endcan
                    </div>
                </div>

                <div
                    x-data="{
                        targetMs: {{ $task->deadline_at->getTimestampMs() }},
                        text: '',
                        init() {
                            this.update();
                            setInterval(() => this.update(), 1000);
                        },
                        update() {
                            const diff = this.targetMs - Date.now();
                            if (diff <= 0) {
                                this.text = 'Tenggat waktu telah lewat';
                                return;
                            }
                            const totalSec = Math.floor(diff / 1000);
                            const days = Math.floor(totalSec / 86400);
                            const hours = Math.floor((totalSec % 86400) / 3600);
                            const mins = Math.floor((totalSec % 3600) / 60);
                            const secs = totalSec % 60;
                            const pad = (n) => String(n).padStart(2, '0');
                            this.text = `${days} hari ${pad(hours)}:${pad(mins)}:${pad(secs)}`;
                        }
                    }"
                    class="mt-5 rounded-lg border border-slate-200 bg-canvas p-4 dark:border-slate-700 dark:bg-canvas-dark"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Hitung Mundur Tenggat Waktu
                            </p>
                            <p class="mt-1 text-xl font-bold tabular-nums text-brand dark:text-brand-dark" x-text="text">
                                Memuat...
                            </p>
                        </div>
                        <p class="text-sm text-slate-600 dark:text-slate-300">
                            <span class="tabular-nums font-semibold">{{ $task->deadline_at->timezone($timezone)->format('d M Y H:i') }}</span> WIB
                        </p>
                    </div>
                </div>

                @if ($task->description)
                    <div class="mt-5">
                        <h2 class="text-sm font-semibold">Instruksi</h2>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ $task->description }}</p>
                    </div>
                @endif

                @if ($task->notes)
                    <div class="mt-4">
                        <h2 class="text-sm font-semibold">Catatan Tambahan</h2>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ $task->notes }}</p>
                    </div>
                @endif

                @if ($task->submission_url)
                    <div class="mt-5">
                        <a
                            href="{{ $task->submission_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                        >
                            Buka Tautan Pengumpulan
                        </a>
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <h2 class="text-lg font-semibold">Lampiran</h2>
                @if ($task->attachments->isEmpty())
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Tidak ada lampiran.</p>
                @else
                    <ul class="mt-3 divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($task->attachments as $attachment)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
                                <span>
                                    <span class="font-medium">{{ $attachment->title }}</span>
                                    <span class="text-xs text-slate-600 dark:text-slate-400">({{ $attachment->type->label() }})</span>
                                </span>

                                @if ($attachment->type === \App\Enums\AttachmentType::File)
                                    <a
                                        href="{{ route('classes.tasks.attachments.download', [$classroom, $task, $attachment]) }}"
                                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-xs font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                                    >
                                        Unduh Berkas
                                    </a>
                                @else
                                    <a
                                        href="{{ $attachment->url }}"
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

            @if ($task->revisions->isNotEmpty())
                <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                    <h2 class="text-lg font-semibold">Riwayat Perubahan</h2>
                    <ul class="mt-3 divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($task->revisions as $revision)
                            <li class="py-3 text-sm">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="font-medium">{{ $revision->user->name }}</span>
                                    <span class="text-xs tabular-nums text-slate-600 dark:text-slate-400">
                                        {{ $revision->created_at->timezone($timezone)->format('d M Y H:i') }} WIB
                                    </span>
                                </div>
                                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs text-slate-600 dark:text-slate-300">
                                    @if (isset($revision->changes['deadline_at']))
                                        <li>
                                            Tenggat waktu diubah menjadi
                                            {{ \Carbon\CarbonImmutable::parse($revision->changes['deadline_at']['after'])->timezone($timezone)->format('d M Y H:i') }} WIB
                                        </li>
                                    @endif
                                    @if (isset($revision->changes['title']))
                                        <li>Judul diubah menjadi "{{ $revision->changes['title']['after'] }}"</li>
                                    @endif
                                    @if (isset($revision->changes['description']) || isset($revision->changes['notes']) || isset($revision->changes['submission_url']) || isset($revision->changes['attachments_added']) || isset($revision->changes['attachments_removed']))
                                        <li>Rincian atau lampiran tugas diperbarui.</li>
                                    @endif
                                </ul>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </x-class-shell>
@endsection
