@extends('layouts.app')

@section('title', 'Daftar Kelas - CLASSHUB')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Kelas Saya</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Pilih kelas yang ingin Anda buka atau gabung dengan kode undangan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('classes.join.create') }}"
                    class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-semibold text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Gabung Kelas
                </a>

                @if ($canCreateClass)
                    <a
                        href="{{ route('classes.create') }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Buat Kelas Baru
                    </a>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($pendingClasses->isNotEmpty())
            <section class="rounded-xl border border-amber-300 bg-amber-50 p-5 dark:border-amber-800 dark:bg-amber-950/40">
                <h2 class="text-base font-semibold text-amber-950 dark:text-amber-200">Menunggu Persetujuan Admin</h2>
                <ul class="mt-2 space-y-1 text-sm text-amber-900 dark:text-amber-200">
                    @foreach ($pendingClasses as $pendingClass)
                        <li>
                            {{ $pendingClass->name }} ({{ $pendingClass->study_program }}): permintaan bergabung Anda sedang menunggu persetujuan admin.
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($classes->isEmpty())
            <section class="rounded-xl border border-slate-200 bg-surface p-8 text-center dark:border-slate-800 dark:bg-surface-dark">
                <h2 class="text-lg font-semibold">Belum ada kelas aktif</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Anda belum tergabung sebagai anggota aktif di kelas mana pun.
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <a
                        href="{{ route('classes.join.create') }}"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-semibold text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Masukkan Kode Undangan
                    </a>
                    @if ($canCreateClass)
                        <a
                            href="{{ route('classes.create') }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                        >
                            Buat Kelas Pertama
                        </a>
                    @endif
                </div>
            </section>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($classes as $classroom)
                    <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-surface p-5 dark:border-slate-800 dark:bg-surface-dark">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="text-lg font-semibold leading-snug">{{ $classroom->name }}</h2>
                                <span class="shrink-0 rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                    {{ $classroom->status->label() }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                {{ $classroom->study_program }}, {{ $classroom->institution }}
                            </p>
                            <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">
                                Angkatan <span class="tabular-nums">{{ $classroom->cohort_year }}</span> ·
                                <span class="tabular-nums">{{ $classroom->active_members_count }}</span> anggota aktif
                            </p>
                        </div>

                        <div class="mt-4">
                            <a
                                href="{{ route('classes.show', $classroom) }}"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                            >
                                Buka Kelas
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>
                {{ $classes->links() }}
            </div>
        @endif
    </div>
@endsection
