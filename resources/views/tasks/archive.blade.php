@extends('layouts.app')

@section('title', 'Konfirmasi Arsip Tugas - ' . $task->title)

@section('content')
    <x-class-shell :classroom="$classroom" active="tasks">
        <div class="max-w-xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h1 class="text-2xl font-bold tracking-tight">Arsipkan Tugas</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                Anda akan mengarsipkan tugas <strong>{{ $task->title }}</strong>.
            </p>

            <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                <p>Tugas yang sudah diarsipkan bersifat hanya baca dan tidak dapat diubah lagi.</p>
            </div>

            <form method="POST" action="{{ route('classes.tasks.archive', [$classroom, $task]) }}" class="mt-6 flex flex-wrap items-center gap-3">
                @csrf
                @method('PATCH')

                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-semibold text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Ya, Arsipkan Tugas
                </button>
                <a
                    href="{{ route('classes.tasks.show', [$classroom, $task]) }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Batal
                </a>
            </form>
        </div>
    </x-class-shell>
@endsection
