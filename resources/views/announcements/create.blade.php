@extends('layouts.app')

@section('title', 'Buat Pengumuman - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="announcements">
        <div
            x-data="{ publishMode: @js(old('publish_mode', 'publish')) }"
            class="max-w-2xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark"
        >
            <h1 class="text-2xl font-bold tracking-tight">Buat Pengumuman</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Waktu publikasi terjadwal menggunakan zona {{ config('classhub.timezone') }}.
            </p>

            <form method="POST" action="{{ route('classes.announcements.store', $classroom) }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="semester_id" class="block text-sm font-medium">Semester</label>
                        <select
                            id="semester_id"
                            name="semester_id"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            @foreach ($semesters as $sem)
                                <option value="{{ $sem->id }}" @selected((int) old('semester_id', $selectedSemesterId) === $sem->id)>
                                    Semester {{ $sem->number }} ({{ $sem->term->label() }} {{ $sem->academic_year }})
                                </option>
                            @endforeach
                        </select>
                        @error('semester_id')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="course_id" class="block text-sm font-medium">
                            Mata kuliah {{ $isAdmin ? '(opsional, wajib untuk kategori Mata Kuliah)' : '(wajib)' }}
                        </label>
                        <select
                            id="course_id"
                            name="course_id"
                            @if (! $isAdmin) required @endif
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            @if ($isAdmin)
                                <option value="">Tanpa mata kuliah (umum / kelas)</option>
                            @endif
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected((int) old('course_id') === $course->id)>
                                    {{ $course->code }} - {{ $course->name }} (Sem {{ $course->semester->number }})
                                </option>
                            @endforeach
                        </select>
                        @error('course_id')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="category" class="block text-sm font-medium">Kategori</label>
                        <select
                            id="category"
                            name="category"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected(old('category') === $category->value)>
                                    {{ $category->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('category')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="priority" class="block text-sm font-medium">Prioritas</label>
                        <select
                            id="priority"
                            name="priority"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(old('priority', 'normal') === $priority->value)>
                                    {{ $priority->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('priority')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-sm font-medium">Judul pengumuman</label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title') }}"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >
                    @error('title')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="body" class="block text-sm font-medium">Isi pengumuman</label>
                    <textarea
                        id="body"
                        name="body"
                        rows="5"
                        required
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="important_date" class="block text-sm font-medium">Tanggal penting (opsional)</label>
                        <input
                            id="important_date"
                            name="important_date"
                            type="date"
                            value="{{ old('important_date') }}"
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                        @error('important_date')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="publish_mode" class="block text-sm font-medium">Publikasi</label>
                        <select
                            id="publish_mode"
                            name="publish_mode"
                            x-model="publishMode"
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            <option value="publish">Terbitkan Sekarang</option>
                            <option value="schedule">Jadwalkan Publikasi</option>
                            <option value="draft">Simpan sebagai Draf</option>
                        </select>
                        @error('publish_mode')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div x-show="publishMode === 'schedule'" x-cloak>
                    <label for="publish_at" class="block text-sm font-medium">Waktu publikasi (WIB)</label>
                    <input
                        id="publish_at"
                        name="publish_at"
                        type="datetime-local"
                        value="{{ old('publish_at') }}"
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink tabular-nums dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                    >
                    @error('publish_at')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isAdmin)
                    <label class="flex min-h-[44px] items-center gap-2.5 text-sm">
                        <input
                            name="is_pinned"
                            type="checkbox"
                            value="1"
                            @checked(old('is_pinned'))
                            class="h-4 w-4 rounded border-slate-300 text-brand dark:border-slate-700"
                        >
                        <span>Sematkan di bagian atas dashboard</span>
                    </label>
                @endif

                @include('tasks._attachment-fields')

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Simpan Pengumuman
                    </button>
                    <a
                        href="{{ route('classes.announcements.index', $classroom) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </x-class-shell>
@endsection
