@extends('layouts.app')

@section('title', $classroom->name . ' - CLASSHUB')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($classroom->isInactive())
            <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                Status kelas ini sedang nonaktif (hanya baca).
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-4">
                    @if ($classroom->photo_path)
                        <img
                            src="{{ route('classes.photo', $classroom) }}"
                            alt="Foto kelas {{ $classroom->name }}"
                            class="h-16 w-16 rounded-lg object-cover border border-slate-200 dark:border-slate-700"
                        >
                    @endif
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold tracking-tight">{{ $classroom->name }}</h1>
                            <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                {{ $classroom->status->label() }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            {{ $classroom->study_program }}, {{ $classroom->faculty }}, {{ $classroom->institution }}
                        </p>
                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                            Angkatan <span class="tabular-nums">{{ $classroom->cohort_year }}</span> ·
                            <span class="tabular-nums">{{ $classroom->active_members_count }}</span> anggota aktif ·
                            Peran Anda: {{ $membership->role->label() }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @can('toggleStatus', $classroom)
                        <a
                            href="{{ route('classes.invitations.index', $classroom) }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Undangan
                        </a>
                        <a
                            href="{{ route('classes.members.index', $classroom) }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Anggota
                        </a>
                        <a
                            href="{{ route('classes.settings.edit', $classroom) }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Pengaturan Kelas
                        </a>
                    @endcan

                    @can('leave', [\App\Models\ClassMember::class, $classroom])
                        <form method="POST" action="{{ route('classes.leave', $classroom) }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                            >
                                Keluar Kelas
                            </button>
                        </form>
                    @endcan
                </div>
            </div>

            @if ($classroom->description)
                <p class="mt-4 text-sm text-slate-700 dark:text-slate-300">
                    {{ $classroom->description }}
                </p>
            @endif
        </section>
    </div>
@endsection
