@extends('layouts.app')

@section('title', 'CLASSHUB')

@section('content')
    <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
        <h1 class="text-2xl font-bold tracking-tight">CLASSHUB</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
            Fondasi proyek siap. Zona waktu tampilan aktif:
            <span class="font-semibold tabular-nums">{{ config('classhub.timezone') }}</span>.
        </p>
    </section>
@endsection
