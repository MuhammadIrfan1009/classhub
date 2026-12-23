@extends('layouts.app')

@section('title', 'Masuk - CLASSHUB')

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
        <h1 class="text-xl font-bold tracking-tight">Masuk ke CLASSHUB</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            Gunakan email dan kata sandi akun Anda.
        </p>

        @if (session('status'))
            <div role="status" class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-5 space-y-4">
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

            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="block text-sm font-medium">Kata sandi</label>
                    <a
                        href="{{ route('password.request') }}"
                        class="text-sm font-medium text-brand hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-brand-dark dark:focus-visible:outline-brand-dark"
                    >
                        Lupa kata sandi?
                    </a>
                </div>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                >
                @error('password')
                    <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700"
                >
                <label for="remember" class="text-sm">Ingat saya</label>
            </div>

            <button
                type="submit"
                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
            >
                Masuk
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600 dark:text-slate-300">
            Belum punya akun?
            <a
                href="{{ route('register') }}"
                class="font-medium text-brand hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-brand-dark dark:focus-visible:outline-brand-dark"
            >
                Daftar sekarang
            </a>
        </p>
    </div>
@endsection
