@extends('layouts.app')

@section('title', 'Pusat Dokumen - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="documents">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Pusat Dokumen</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Materi kuliah, modul praktikum, administrasi, dan referensi kelas.
                    </p>
                </div>

                @if ($canCreate)
                    <a
                        href="{{ route('classes.documents.create', [$classroom, 'semester' => $selectedSemester?->id, 'mata_kuliah' => $selectedCourseId]) }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Tambah Dokumen
                    </a>
                @endif
            </div>

            @if ($isAdmin && $usedBytes !== null)
                <section class="rounded-xl border border-slate-200 bg-surface p-4 text-sm dark:border-slate-800 dark:bg-surface-dark">
                    <span class="font-medium">Total Penyimpanan Kelas:</span>
                    <span class="tabular-nums font-semibold">{{ \App\Support\AttachmentStorage::formatBytes($usedBytes) }}</span>
                    dari batas
                    <span class="tabular-nums">{{ \App\Support\AttachmentStorage::formatBytes($maxBytes) }}</span>
                </section>
            @endif

            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($semesters->isNotEmpty())
                <form method="GET" action="{{ route('classes.documents.index', $classroom) }}" class="grid gap-3 rounded-xl border border-slate-200 bg-surface p-4 sm:grid-cols-2 lg:grid-cols-5 dark:border-slate-800 dark:bg-surface-dark">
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
                        <label for="course_filter" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Mata kuliah</label>
                        <select
                            id="course_filter"
                            name="mata_kuliah"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            <option value="">Semua mata kuliah</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected($selectedCourseId === $course->id)>
                                    {{ $course->code }} - {{ $course->name }}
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
                        <label for="search_q" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Cari judul</label>
                        <input
                            id="search_q"
                            name="q"
                            type="text"
                            value="{{ $search }}"
                            placeholder="Judul dokumen..."
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        @if ($isAdmin)
                            <label class="flex min-h-[44px] items-center gap-1.5 text-xs">
                                <input
                                    type="checkbox"
                                    name="arsip"
                                    value="1"
                                    @checked($showArchived)
                                    class="h-4 w-4 rounded border-slate-300 text-brand dark:border-slate-700"
                                >
                                <span>Arsip</span>
                            </label>
                        @endif

                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                        >
                            Filter
                        </button>
                    </div>
                </form>
            @endif

            @if ($documents->isEmpty())
                <section class="rounded-xl border border-slate-200 bg-surface p-8 text-center dark:border-slate-800 dark:bg-surface-dark">
                    <h2 class="text-lg font-semibold">Belum ada dokumen</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Tidak ada dokumen yang sesuai dengan filter saat ini.
                    </p>
                </section>
            @else
                <div class="space-y-4">
                    @foreach ($documents as $document)
                        <article class="rounded-xl border border-slate-200 bg-surface p-5 dark:border-slate-800 dark:bg-surface-dark">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                            {{ $document->category->label() }}
                                        </span>
                                        <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                            {{ $document->type->label() }}
                                        </span>
                                        @if ($document->course)
                                            <span class="inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-semibold {{ $document->course->color->badgeClasses() }}">
                                                <span class="h-2 w-2 rounded-full {{ $document->course->color->dotClass() }}" aria-hidden="true"></span>
                                                {{ $document->course->name }}
                                            </span>
                                        @endif
                                    </div>

                                    <h2 class="mt-2 text-lg font-semibold">{{ $document->title }}</h2>
                                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                        Diunggah oleh {{ $document->uploader->name }}
                                        @if ($document->type === \App\Enums\AttachmentType::File && $document->size)
                                            · <span class="tabular-nums">{{ \App\Support\AttachmentStorage::formatBytes($document->size) }}</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($document->type === \App\Enums\AttachmentType::File)
                                        <a
                                            href="{{ route('classes.documents.download', [$classroom, $document->id]) }}"
                                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                                        >
                                            Unduh
                                        </a>
                                    @else
                                        <a
                                            href="{{ $document->url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                                        >
                                            Buka Tautan
                                        </a>
                                    @endif

                                    @can('update', [$document, $classroom])
                                        <a
                                            href="{{ route('classes.documents.edit', [$classroom, $document]) }}"
                                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                                        >
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', [$document, $classroom])
                                        <a
                                            href="{{ route('classes.documents.archive.confirm', [$classroom, $document]) }}"
                                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-urgent hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800"
                                        >
                                            Arsipkan
                                        </a>
                                    @endcan

                                    @can('restore', [$document, $classroom])
                                        <form method="POST" action="{{ route('classes.documents.restore', [$classroom, $document->id]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-700 dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300"
                                            >
                                                Pulihkan
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div>
                    {{ $documents->links() }}
                </div>
            @endif
        </div>
    </x-class-shell>
@endsection
