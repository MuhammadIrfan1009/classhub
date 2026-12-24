@extends('layouts.app')

@section('title', 'Konfirmasi Arsip Pengumuman - ' . $announcement->title)

@section('content')
    <x-class-shell :classroom="$classroom" active="announcements">
        <div class="max-w-xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h1 class="text-2xl font-bold tracking-tight">Arsipkan Pengumuman</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                Anda akan mengarsipkan pengumuman <strong>{{ $announcement->title }}</strong>.
            </p>

            <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                <p>Pengumuman yang diarsipkan bersifat hanya baca dan tidak tampil di daftar utama maupun dashboard.</p>
            </div>

            <form method="POST" action="{{ route('classes.announcements.archive', [$classroom, $announcement]) }}" class="mt-6 flex flex-wrap items-center gap-3">
                @csrf
                @method('PATCH')

                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-semibold text-urgent hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800"
                >
                    Ya, Arsipkan Pengumuman
                </button>
                <a
                    href="{{ route('classes.announcements.show', [$classroom, $announcement]) }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                >
                    Batal
                </a>
            </form>
        </div>
    </x-class-shell>
@endsection
