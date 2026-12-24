@extends('layouts.app')

@section('title', 'Pengumuman - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="announcements">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Pengumuman</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Informasi dan pemberitahuan resmi kelas.
                    </p>
                </div>

                @if ($canCreate)
                    <a
                        href="{{ route('classes.announcements.create', [$classroom, 'semester' => $selectedSemester?->id]) }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Buat Pengumuman
                    </a>
                @endif
            </div>

            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($semesters->isNotEmpty())
                <form method="GET" action="{{ route('classes.announcements.index', $classroom) }}" class="grid gap-3 rounded-xl border border-slate-200 bg-surface p-4 sm:grid-cols-4 dark:border-slate-800 dark:bg-surface-dark">
                    <div>
                        <label for="semester_filter" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Semester</label>
                        <select
                            id="semester_filter"
                            name="semester"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            @foreach ($semesters as $sem)
                                <option value="{{ $sem->id }}" @selected($selectedSemester?->id === $sem->id)>
                                    Semester {{ $sem->number }} ({{ $sem->term->label() }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="category_filter" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Kategori</label>
                        <select
                            id="category_filter"
                            name="kategori"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected($selectedCategory === $category->value)>
                                    {{ $category->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status_filter" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Status</label>
                        <select
                            id="status_filter"
                            name="status"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            <option value="" @selected($selectedStatus === '')>Terbit</option>
                            @if ($canFilterDraft)
                                <option value="draf" @selected($selectedStatus === 'draf')>Draf & Terjadwal</option>
                            @endif
                            <option value="arsip" @selected($selectedStatus === 'arsip')>Arsip</option>
                        </select>
                    </div>

                    <div class="flex items-end">
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Filter
                        </button>
                    </div>
                </form>
            @endif

            @if ($announcements->isEmpty())
                <section class="rounded-xl border border-slate-200 bg-surface p-8 text-center dark:border-slate-800 dark:bg-surface-dark">
                    <h2 class="text-lg font-semibold">Belum ada pengumuman</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Tidak ada pengumuman yang sesuai dengan filter saat ini.
                    </p>
                </section>
            @else
                <div class="space-y-4">
                    @foreach ($announcements as $announcement)
                        <article class="rounded-xl border border-slate-200 bg-surface p-5 dark:border-slate-800 dark:bg-surface-dark">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($announcement->is_pinned)
                                            <span class="rounded-md border border-brand px-2 py-0.5 text-xs font-semibold text-brand dark:border-brand-dark dark:text-brand-dark">
                                                Disematkan
                                            </span>
                                        @endif
                                        <span class="rounded-md border px-2 py-0.5 text-xs font-semibold {{ $announcement->priority->badgeClasses() }}">
                                            {{ $announcement->priority->label() }}
                                        </span>
                                        <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                            {{ $announcement->category->label() }}
                                        </span>
                                        @if ($announcement->course)
                                            <span class="inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-semibold {{ $announcement->course->color->badgeClasses() }}">
                                                <span class="h-2 w-2 rounded-full {{ $announcement->course->color->dotClass() }}" aria-hidden="true"></span>
                                                {{ $announcement->course->name }}
                                            </span>
                                        @endif
                                    </div>

                                    <h2 class="mt-2 text-lg font-semibold">
                                        <a
                                            href="{{ route('classes.announcements.show', [$classroom, $announcement]) }}"
                                            class="hover:text-brand dark:hover:text-brand-dark"
                                        >
                                            {{ $announcement->title }}
                                        </a>
                                    </h2>

                                    <p class="mt-1 line-clamp-2 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ $announcement->body }}</p>

                                    <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">
                                        Oleh {{ $announcement->creator->name }}
                                        @if ($announcement->effectivePublishedAt())
                                            · <span class="tabular-nums">{{ $announcement->effectivePublishedAt()->timezone($timezone)->format('d M Y H:i') }}</span> WIB
                                        @endif
                                        @if ($announcement->important_date)
                                            · Tanggal penting: <span class="tabular-nums">{{ $announcement->important_date->format('d M Y') }}</span>
                                        @endif
                                    </p>
                                </div>

                                <a
                                    href="{{ route('classes.announcements.show', [$classroom, $announcement]) }}"
                                    class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                                >
                                    Detail
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div>
                    {{ $announcements->links() }}
                </div>
            @endif
        </div>
    </x-class-shell>
@endsection
