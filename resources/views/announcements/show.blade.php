@extends('layouts.app')

@section('title', $announcement->title . ' - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="announcements">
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
                            @if ($announcement->is_pinned)
                                <span class="rounded-md border border-brand px-2.5 py-0.5 text-xs font-semibold text-brand dark:border-brand-dark dark:text-brand-dark">
                                    Disematkan
                                </span>
                            @endif
                            <span class="rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $announcement->priority->badgeClasses() }}">
                                {{ $announcement->priority->label() }}
                            </span>
                            <span class="rounded-md border border-slate-300 px-2.5 py-0.5 text-xs font-medium dark:border-slate-700">
                                {{ $announcement->category->label() }}
                            </span>
                            @if ($announcement->course)
                                <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $announcement->course->color->badgeClasses() }}">
                                    <span class="h-2 w-2 rounded-full {{ $announcement->course->color->dotClass() }}" aria-hidden="true"></span>
                                    {{ $announcement->course->name }}
                                </span>
                            @endif
                            <span class="rounded-md border border-slate-300 px-2.5 py-0.5 text-xs font-medium dark:border-slate-700">
                                {{ $announcement->status->label() }}
                            </span>
                        </div>

                        <h1 class="mt-3 text-2xl font-bold tracking-tight">{{ $announcement->title }}</h1>
                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                            Oleh {{ $announcement->creator->name }} · Semester {{ $announcement->semester->number }}
                            @if ($announcement->effectivePublishedAt())
                                · <span class="tabular-nums">{{ $announcement->effectivePublishedAt()->timezone($timezone)->format('d M Y H:i') }}</span> WIB
                            @endif
                            @if ($announcement->important_date)
                                · Tanggal penting: <span class="tabular-nums">{{ $announcement->important_date->format('d M Y') }}</span>
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @can('publish', [$announcement, $classroom])
                            <form method="POST" action="{{ route('classes.announcements.publish', [$classroom, $announcement]) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300"
                                >
                                    Terbitkan Sekarang
                                </button>
                            </form>
                        @endcan

                        @can('update', [$announcement, $classroom])
                            <a
                                href="{{ route('classes.announcements.edit', [$classroom, $announcement]) }}"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                            >
                                Edit
                            </a>
                        @endcan

                        @can('archive', [$announcement, $classroom])
                            <a
                                href="{{ route('classes.announcements.archive.confirm', [$classroom, $announcement]) }}"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-urgent hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800"
                            >
                                Arsipkan
                            </a>
                        @endcan
                    </div>
                </div>

                <div class="mt-5 border-t border-slate-200 pt-5 dark:border-slate-800">
                    <p class="whitespace-pre-line text-sm leading-relaxed text-slate-800 dark:text-slate-200">{{ $announcement->body }}</p>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <h2 class="text-lg font-semibold">Lampiran</h2>
                @if ($announcement->attachments->isEmpty())
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Tidak ada lampiran.</p>
                @else
                    <ul class="mt-3 divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($announcement->attachments as $attachment)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
                                <span>
                                    <span class="font-medium">{{ $attachment->title }}</span>
                                    <span class="text-xs text-slate-600 dark:text-slate-400">({{ $attachment->type->label() }})</span>
                                </span>

                                @if ($attachment->type === \App\Enums\AttachmentType::File)
                                    <a
                                        href="{{ route('classes.announcements.attachments.download', [$classroom, $announcement, $attachment]) }}"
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
        </div>
    </x-class-shell>
@endsection
