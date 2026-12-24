@extends('layouts.app')

@section('title', 'Arsipkan Acara - ' . $event->title . ' - CLASSHUB')

@section('content')
    <x-class-shell :classroom="$classroom" active="events">
        <div class="mx-auto max-w-xl space-y-6">
            <div class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <h1 class="text-xl font-bold tracking-tight">Konfirmasi Arsipkan Acara</h1>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                    Anda akan mengarsipkan acara <strong>{{ $event->title }}</strong>. Acara yang diarsipkan tidak akan tampil di daftar utama atau dashboard, tetapi dapat dipulihkan oleh Admin Kelas.
                </p>

                <form method="POST" action="{{ route('classes.events.archive', [$classroom, $event]) }}" class="mt-6 flex flex-wrap items-center gap-3">
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-urgent px-4 py-2 text-sm font-semibold text-white hover:opacity-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                    >
                        Ya, Arsipkan Acara
                    </button>
                    <a
                        href="{{ route('classes.events.show', [$classroom, $event]) }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                    >
                        Batal
                    </a>
                </form>
            </div>
        </div>
    </x-class-shell>
@endsection
