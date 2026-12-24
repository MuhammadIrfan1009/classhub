@extends('layouts.app')

@section('title', 'Undangan Kelas - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="invitations">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Kode Undangan</h1>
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

        @if ($classroom->isActive())
            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <h2 class="text-lg font-semibold">Buat atau Perbarui Kode</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Waktu kedaluwarsa menggunakan zona {{ config('classhub.timezone') }}.
                </p>

                <form method="POST" action="{{ route('classes.invitations.store', $classroom) }}" class="mt-4 space-y-4">
                    @csrf

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="expires_at" class="block text-sm font-medium">Kedaluwarsa (opsional)</label>
                            <input
                                id="expires_at"
                                name="expires_at"
                                type="datetime-local"
                                value="{{ old('expires_at') }}"
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('expires_at')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="max_uses" class="block text-sm font-medium">Batas pemakaian (opsional)</label>
                            <input
                                id="max_uses"
                                name="max_uses"
                                type="number"
                                min="1"
                                max="10000"
                                value="{{ old('max_uses') }}"
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('max_uses')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                        >
                            Buat Kode Baru
                        </button>

                        <button
                            type="submit"
                            formaction="{{ route('classes.invitations.regenerate', $classroom) }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-semibold text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Regenerate (Matikan Kode Lama)
                        </button>
                    </div>
                </form>
            </section>
        @else
            <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                Kelas berstatus nonaktif. Pembuatan kode undangan baru ditutup.
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h2 class="text-lg font-semibold">Riwayat Kode Undangan</h2>

            @if ($invitations->isEmpty())
                <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Belum ada kode undangan yang dibuat.</p>
            @else
                <div class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($invitations as $invitation)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-mono text-base font-bold tracking-wider">{{ $invitation->code }}</p>
                                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
                                    Status:
                                    @if (! $invitation->is_active)
                                        Nonaktif
                                    @elseif ($invitation->isExpired())
                                        Kedaluwarsa
                                    @elseif ($invitation->isExhausted())
                                        Habis
                                    @else
                                        Aktif
                                    @endif
                                    · Dipakai <span class="tabular-nums">{{ $invitation->used_count }}</span>{{ $invitation->max_uses ? ' / ' . $invitation->max_uses : '' }}
                                    @if ($invitation->expires_at)
                                        · Berlaku s.d. {{ $invitation->expires_at->timezone(config('classhub.timezone'))->format('d M Y H:i') }} WIB
                                    @endif
                                </p>
                            </div>

                            @if ($invitation->is_active)
                                <form method="POST" action="{{ route('classes.invitations.deactivate', [$classroom, $invitation]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                                    >
                                        Nonaktifkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $invitations->links() }}
                </div>
            @endif
        </section>
    </div>
    </x-class-shell>
@endsection
