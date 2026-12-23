@extends('layouts.app')

@section('title', 'Gabung Kelas - CLASSHUB')

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
        <h1 class="text-xl font-bold tracking-tight">Gabung ke Kelas</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            Masukkan kode undangan yang diberikan oleh Admin Kelas.
        </p>

        <form method="POST" action="{{ route('classes.join.store') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="code" class="block text-sm font-medium">Kode undangan</label>
                <input
                    id="code"
                    name="code"
                    type="text"
                    value="{{ old('code') }}"
                    required
                    autofocus
                    autocomplete="off"
                    class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 font-mono text-sm uppercase tracking-wider text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                >
                @error('code')
                    <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                >
                    Gabung Kelas
                </button>
                <a
                    href="{{ route('classes.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
