@extends('layouts.app')

@section('title', 'Tambah Mata Kuliah - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="courses">
        <div class="max-w-2xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h1 class="text-2xl font-bold tracking-tight">Tambah Mata Kuliah</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Mata kuliah dapat ditambahkan pada semester Akan Datang atau Aktif.
            </p>

            @if ($semesters->isEmpty())
                <div role="alert" class="mt-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                    Tidak ada semester yang dapat diisi. Buat atau aktifkan semester terlebih dahulu.
                </div>
            @else
                <form method="POST" action="{{ route('classes.courses.store', $classroom) }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="semester_id" class="block text-sm font-medium">Semester</label>
                        <select
                            id="semester_id"
                            name="semester_id"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                            @foreach ($semesters as $sem)
                                <option value="{{ $sem->id }}" @selected((int) old('semester_id', $selectedSemesterId) === $sem->id)>
                                    Semester {{ $sem->number }} ({{ $sem->term->label() }} {{ $sem->academic_year }}) - {{ $sem->status->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('semester_id')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="code" class="block text-sm font-medium">Kode mata kuliah</label>
                            <input
                                id="code"
                                name="code"
                                type="text"
                                value="{{ old('code') }}"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm uppercase text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('code')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="name" class="block text-sm font-medium">Nama mata kuliah</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('name')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="sks" class="block text-sm font-medium">SKS</label>
                            <input
                                id="sks"
                                name="sks"
                                type="number"
                                min="1"
                                max="12"
                                value="{{ old('sks', 3) }}"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('sks')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="color" class="block text-sm font-medium">Warna</label>
                            <select
                                id="color"
                                name="color"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                                @foreach ($colors as $color)
                                    <option value="{{ $color->value }}" @selected(old('color', 'blue') === $color->value)>
                                        {{ $color->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('color')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="room" class="block text-sm font-medium">Ruang utama (opsional)</label>
                            <input
                                id="room"
                                name="room"
                                type="text"
                                value="{{ old('room') }}"
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="lecturer_name" class="block text-sm font-medium">Dosen pengampu (opsional)</label>
                        <input
                            id="lecturer_name"
                            name="lecturer_name"
                            type="text"
                            value="{{ old('lecturer_name') }}"
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium">Deskripsi (opsional)</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="3"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >{{ old('description') }}</textarea>
                    </div>

                    @include('courses._schedule-fields')

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                        >
                            Simpan Mata Kuliah
                        </button>
                        <a
                            href="{{ route('classes.courses.index', $classroom) }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Batal
                        </a>
                    </div>
                </form>
            @endif
        </div>
    </x-class-shell>
@endsection
