@extends('layouts.app')

@section('title', 'Verifikasi Email - CLASSHUB')

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
        <h1 class="text-xl font-bold tracking-tight">Verifikasi Alamat Email</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
            Kami telah mengirim tautan verifikasi ke email Anda. Silakan buka tautan tersebut sebelum mengakses area kelas.
        </p>

        @if (session('status') === 'verification-link-sent')
            <div role="status" class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                Tautan verifikasi baru telah dikirim ke alamat email Anda.
            </div>
        @endif

        <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand sm:w-auto dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                >
                    Kirim Ulang Email Verifikasi
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand sm:w-auto dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                >
                    Keluar
                </button>
            </form>
        </div>
    </div>
@endsection
