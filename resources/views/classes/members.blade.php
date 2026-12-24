@extends('layouts.app')

@section('title', 'Anggota Kelas - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="members">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Anggota Kelas</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $classroom->name }}</p>
            </div>
            <a
                href="{{ route('classes.show', $classroom) }}"
                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
            >
                Kembali ke Kelas
            </a>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($pendingMembers->isNotEmpty())
            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <h2 class="text-lg font-semibold">Menunggu Persetujuan</h2>
                <div class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($pendingMembers as $pending)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-medium">{{ $pending->user->name }}</p>
                                <p class="text-xs text-slate-600 dark:text-slate-400">{{ $pending->user->email }}</p>
                            </div>

                            @if ($classroom->isActive())
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="{{ route('classes.members.approve', [$classroom, $pending]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                                        >
                                            Setujui
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('classes.members.reject', [$classroom, $pending]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                                        >
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h2 class="text-lg font-semibold">Anggota Aktif</h2>
            <div class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                @foreach ($activeMembers as $member)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium">{{ $member->user->name }}</p>
                                <span class="rounded-md border border-slate-300 px-2 py-0.5 text-xs font-medium dark:border-slate-700">
                                    {{ $member->role->label() }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-400">{{ $member->user->email }}</p>
                        </div>

                        @if ($member->role !== \App\Enums\MemberRole::Admin)
                            <form method="POST" action="{{ route('classes.members.destroy', [$classroom, $member]) }}">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-urgent hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                                >
                                    Keluarkan
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $activeMembers->links() }}
            </div>
        </section>
    </div>
    </x-class-shell>
@endsection
