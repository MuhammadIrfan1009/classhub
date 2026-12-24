@extends('layouts.app')

@section('title', 'Konfirmasi Cabut PJ - ' . $course->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="courses">
        <div class="max-w-xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h1 class="text-2xl font-bold tracking-tight">Cabut Penugasan PJ</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                Anda akan mencabut penugasan <strong>{{ $assignment->member->user->name }}</strong> sebagai PJ mata kuliah <strong>{{ $course->name }}</strong>.
            </p>

            <form method="POST" action="{{ route('classes.courses.pj.destroy', [$classroom, $course, $assignment]) }}" class="mt-6 flex flex-wrap items-center gap-3">
                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-semibold text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Ya, Cabut PJ
                </button>
                <a
                    href="{{ route('classes.courses.show', [$classroom, $course]) }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Batal
                </a>
            </form>
        </div>
    </x-class-shell>
@endsection
