@extends('layouts.app')

@section('title', 'Konfirmasi Akhiri Semester - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="semesters">
        <div class="max-w-xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h1 class="text-2xl font-bold tracking-tight">Akhiri Semester Aktif</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                Anda akan mengakhiri <strong>Semester {{ $semester->number }} ({{ $semester->term->label() }} {{ $semester->academic_year }})</strong> tanpa semester pengganti.
            </p>

            <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                <p class="font-semibold">Dampak mengakhiri semester:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Semester ini akan berubah status menjadi Diarsipkan (hanya baca).</li>
                    <li>Semester yang sudah diarsipkan tidak dapat diaktifkan kembali.</li>
                    <li>Kelas tidak memiliki semester aktif sampai Anda mengaktifkan semester baru.</li>
                </ul>
            </div>

            <form method="POST" action="{{ route('classes.semesters.archive', [$classroom, $semester]) }}" class="mt-6 flex flex-wrap items-center gap-3">
                @csrf
                @method('PATCH')

                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-semibold text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Ya, Akhiri Semester
                </button>
                <a
                    href="{{ route('classes.semesters.index', $classroom) }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Batal
                </a>
            </form>
        </div>
    </x-class-shell>
@endsection
