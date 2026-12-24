@extends('layouts.app')

@section('title', 'Edit Semester - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="semesters">
        <div class="max-w-xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h1 class="text-2xl font-bold tracking-tight">Edit Semester {{ $semester->number }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Status saat ini: {{ $semester->status->label() }}.
            </p>

            <form method="POST" action="{{ route('classes.semesters.update', [$classroom, $semester]) }}" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="number" class="block text-sm font-medium">Nomor semester</label>
                        <input
                            id="number"
                            name="number"
                            type="number"
                            min="1"
                            max="20"
                            value="{{ old('number', $semester->number) }}"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('number')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="term" class="block text-sm font-medium">Jenis semester</label>
                        <select
                            id="term"
                            name="term"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                            @foreach ($terms as $term)
                                <option value="{{ $term->value }}" @selected(old('term', $semester->term->value) === $term->value)>
                                    {{ $term->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('term')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="academic_year" class="block text-sm font-medium">Tahun akademik (contoh: 2026/2027)</label>
                    <input
                        id="academic_year"
                        name="academic_year"
                        type="text"
                        value="{{ old('academic_year', $semester->academic_year) }}"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >
                    @error('academic_year')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="starts_on" class="block text-sm font-medium">Tanggal mulai</label>
                        <input
                            id="starts_on"
                            name="starts_on"
                            type="date"
                            value="{{ old('starts_on', $semester->starts_on->format('Y-m-d')) }}"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('starts_on')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="ends_on" class="block text-sm font-medium">Tanggal selesai</label>
                        <input
                            id="ends_on"
                            name="ends_on"
                            type="date"
                            value="{{ old('ends_on', $semester->ends_on->format('Y-m-d')) }}"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('ends_on')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Simpan Perubahan
                    </button>
                    <a
                        href="{{ route('classes.semesters.index', $classroom) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </x-class-shell>
@endsection
