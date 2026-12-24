@extends('layouts.app')

@section('title', 'Tambah Tugas - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="tasks">
        <div class="max-w-2xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h1 class="text-2xl font-bold tracking-tight">Tambah Tugas</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Tenggat waktu menggunakan zona {{ config('classhub.timezone') }}.
            </p>

            <form method="POST" action="{{ route('classes.tasks.store', $classroom) }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="course_id" class="block text-sm font-medium">Mata kuliah</label>
                    <select
                        id="course_id"
                        name="course_id"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((int) old('course_id', $selectedCourseId) === $course->id)>
                                {{ $course->code }} - {{ $course->name }} (Semester {{ $course->semester->number }})
                            </option>
                        @endforeach
                    </select>
                    @error('course_id')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="title" class="block text-sm font-medium">Judul tugas</label>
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

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="assigned_on" class="block text-sm font-medium">Tanggal pemberian</label>
                        <input
                            id="assigned_on"
                            name="assigned_on"
                            type="date"
                            value="{{ old('assigned_on', now()->timezone(config('classhub.timezone'))->format('Y-m-d')) }}"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('assigned_on')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="deadline_at" class="block text-sm font-medium">Tenggat waktu (WIB)</label>
                        <input
                            id="deadline_at"
                            name="deadline_at"
                            type="datetime-local"
                            value="{{ old('deadline_at') }}"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('deadline_at')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="lecturer_name" class="block text-sm font-medium">Dosen pemberi tugas (opsional)</label>
                        <input
                            id="lecturer_name"
                            name="lecturer_name"
                            type="text"
                            value="{{ old('lecturer_name') }}"
                            placeholder="Kosongkan untuk pakai dosen mata kuliah"
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                    </div>

                    <div>
                        <label for="submission_url" class="block text-sm font-medium">Tautan pengumpulan (http/https, opsional)</label>
                        <input
                            id="submission_url"
                            name="submission_url"
                            type="url"
                            value="{{ old('submission_url') }}"
                            placeholder="https://..."
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('submission_url')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium">Deskripsi / instruksi (opsional)</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium">Catatan tambahan (opsional)</label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >{{ old('notes') }}</textarea>
                </div>

                @include('tasks._attachment-fields')

                <label class="flex min-h-[44px] items-center gap-2.5 pt-2 text-sm">
                    <input
                        name="publish_now"
                        type="checkbox"
                        value="1"
                        @checked(old('publish_now'))
                        class="h-4 w-4 rounded border-slate-300 text-brand dark:border-slate-700"
                    >
                    <span>Terbitkan langsung agar dapat dilihat semua anggota</span>
                </label>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Simpan Tugas
                    </button>
                    <a
                        href="{{ route('classes.tasks.index', $classroom) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </x-class-shell>
@endsection
