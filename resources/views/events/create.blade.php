@extends('layouts.app')

@section('title', 'Tambah Acara - ' . $classroom->name . ' - CLASSHUB')

@section('content')
    <x-class-shell :classroom="$classroom" active="events">
        <div class="mx-auto max-w-2xl space-y-6">
            <div>
                <a
                    href="{{ route('classes.events.index', [$classroom, 'semester' => $selectedSemester?->getKey()]) }}"
                    class="text-sm font-medium text-brand hover:underline dark:text-brand-dark"
                >
                    Kembali ke daftar acara
                </a>
                <h1 class="mt-2 text-2xl font-bold tracking-tight">Tambah Acara</h1>
            </div>

            <form
                method="POST"
                action="{{ route('classes.events.store', $classroom) }}"
                class="space-y-5 rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark"
            >
                @csrf

                <div>
                    <label for="semester_id" class="block text-sm font-medium">Semester</label>
                    <select
                        id="semester_id"
                        name="semester_id"
                        required
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                    >
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->getKey() }}" @selected((int) old('semester_id', $selectedSemester?->getKey()) === $semester->getKey())>
                                Semester {{ $semester->number }} ({{ $semester->term->label() }} {{ $semester->academic_year }})
                            </option>
                        @endforeach
                    </select>
                    @error('semester_id')
                        <p class="mt-1 text-xs text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="course_id" class="block text-sm font-medium">
                        Mata Kuliah {{ $isAdmin ? '(Opsional)' : '(Wajib)' }}
                    </label>
                    <select
                        id="course_id"
                        name="course_id"
                        @required(! $isAdmin)
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                    >
                        @if ($isAdmin)
                            <option value="">Umum / Tanpa mata kuliah</option>
                        @endif
                        @foreach ($courses as $course)
                            <option value="{{ $course->getKey() }}" @selected((string) old('course_id') === (string) $course->getKey())>
                                {{ $course->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('course_id')
                        <p class="mt-1 text-xs text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="type" class="block text-sm font-medium">Jenis Acara</label>
                    <select
                        id="type"
                        name="type"
                        required
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                    >
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type') === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('type')
                        <p class="mt-1 text-xs text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="title" class="block text-sm font-medium">Judul Acara</label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        required
                        maxlength="255"
                        value="{{ old('title') }}"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                    >
                    @error('title')
                        <p class="mt-1 text-xs text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="starts_at" class="block text-sm font-medium">Waktu Mulai (WIB)</label>
                        <input
                            id="starts_at"
                            name="starts_at"
                            type="datetime-local"
                            required
                            value="{{ old('starts_at') }}"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                        >
                        @error('starts_at')
                            <p class="mt-1 text-xs text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="ends_at" class="block text-sm font-medium">Waktu Selesai (WIB, Opsional)</label>
                        <input
                            id="ends_at"
                            name="ends_at"
                            type="datetime-local"
                            value="{{ old('ends_at') }}"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                        >
                        @error('ends_at')
                            <p class="mt-1 text-xs text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="location" class="block text-sm font-medium">Lokasi (Opsional)</label>
                    <input
                        id="location"
                        name="location"
                        type="text"
                        maxlength="255"
                        value="{{ old('location') }}"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                    >
                    @error('location')
                        <p class="mt-1 text-xs text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium">Deskripsi (Opsional)</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        maxlength="5000"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            name="show_countdown"
                            value="1"
                            @checked(old('show_countdown'))
                            class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand dark:border-slate-700"
                        >
                        <span>Tampilkan hitung mundur di dashboard semester aktif</span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-white hover:opacity-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:focus-visible:outline-brand-dark"
                    >
                        Simpan Acara
                    </button>
                    <a
                        href="{{ route('classes.events.index', [$classroom, 'semester' => $selectedSemester?->getKey()]) }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </x-class-shell>
@endsection
