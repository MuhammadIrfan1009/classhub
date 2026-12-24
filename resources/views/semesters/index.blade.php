@extends('layouts.app')

@section('title', 'Semester - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="semesters">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Daftar Semester</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Riwayat dan pengaturan semester kelas.
                    </p>
                </div>

                @if ($canManage)
                    <a
                        href="{{ route('classes.semesters.create', $classroom) }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Tambah Semester
                    </a>
                @endif
            </div>

            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->has('semester'))
                <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900 dark:border-red-800 dark:bg-red-950/60 dark:text-red-200">
                    {{ $errors->first('semester') }}
                </div>
            @endif

            @if ($semesters->isEmpty())
                <section class="rounded-xl border border-slate-200 bg-surface p-8 text-center dark:border-slate-800 dark:bg-surface-dark">
                    <h2 class="text-lg font-semibold">Belum ada semester</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Belum ada data semester untuk kelas ini.
                    </p>
                </section>
            @else
                <div class="space-y-4">
                    @foreach ($semesters as $semester)
                        <article class="rounded-xl border border-slate-200 bg-surface p-5 dark:border-slate-800 dark:bg-surface-dark">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-lg font-semibold">
                                            Semester <span class="tabular-nums">{{ $semester->number }}</span>
                                        </h2>
                                        <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                            {{ $semester->status->label() }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                        {{ $semester->term->label() }} {{ $semester->academic_year }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                        {{ $semester->starts_on->format('d M Y') }} s.d. {{ $semester->ends_on->format('d M Y') }}
                                        @if ($semester->archived_at)
                                            · Diarsipkan {{ $semester->archived_at->timezone(config('classhub.timezone'))->format('d M Y H:i') }} WIB
                                        @endif
                                    </p>
                                </div>

                                @if ($canManage && ! $semester->isArchived())
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            href="{{ route('classes.semesters.edit', [$classroom, $semester]) }}"
                                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                                        >
                                            Edit
                                        </a>

                                        @if ($semester->isUpcoming())
                                            <a
                                                href="{{ route('classes.semesters.activate.confirm', [$classroom, $semester]) }}"
                                                class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                                            >
                                                Aktifkan
                                            </a>
                                        @elseif ($semester->isActive())
                                            <a
                                                href="{{ route('classes.semesters.archive.confirm', [$classroom, $semester]) }}"
                                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                                            >
                                                Akhiri Semester
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div>
                    {{ $semesters->links() }}
                </div>
            @endif
        </div>
    </x-class-shell>
@endsection
