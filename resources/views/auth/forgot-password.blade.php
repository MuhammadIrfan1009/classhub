@extends('layouts.app')

@section('title', 'Lupa Kata Sandi - CLASSHUB')

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
        <h1 class="text-xl font-bold tracking-tight">Lupa Kata Sandi</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            Masukkan email Anda untuk menerima tautan atur ulang kata sandi.
        </p>

        @if (session('status'))
            <div role="status" class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                >
                @error('email')
                    <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
            >
                Kirim Tautan Atur Ulang
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600 dark:text-slate-300">
            <a
                href="{{ route('login') }}"
                class="font-medium text-brand hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-brand-dark dark:focus-visible:outline-brand-dark"
            >
                Kembali ke halaman masuk
            </a>
        </p>
    </div>
@endsection
