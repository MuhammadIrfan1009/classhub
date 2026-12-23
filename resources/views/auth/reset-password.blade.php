@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi - CLASSHUB')

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
        <h1 class="text-xl font-bold tracking-tight">Atur Ulang Kata Sandi</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            Buat kata sandi baru untuk akun Anda.
        </p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $request->email) }}"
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
                <label for="password" class="block text-sm font-medium">Kata sandi baru</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                >
                @error('password')
                    <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium">Konfirmasi kata sandi baru</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                >
            </div>

            <button
                type="submit"
                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
            >
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
@endsection
