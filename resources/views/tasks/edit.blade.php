@extends('layouts.app')

@section('title', 'Edit Tugas - ' . $task->title)

@section('content')
    <x-class-shell :classroom="$classroom" active="tasks">
        <div class="max-w-2xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h1 class="text-2xl font-bold tracking-tight">Edit Tugas</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                {{ $task->course->code }} - {{ $task->course->name }} · Status: {{ $task->status->label() }}
            </p>

            <form method="POST" action="{{ route('classes.tasks.update', [$classroom, $task]) }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="title" class="block text-sm font-medium">Judul tugas</label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title', $task->title) }}"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >
                    @error('title')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="assigned_on" class="block text-sm font-medium">Tanggal pemberian</label>
                        <input
                            id="assigned_on"
                            name="assigned_on"
                            type="date"
                            value="{{ old('assigned_on', $task->assigned_on->format('Y-m-d')) }}"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('assigned_on')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="deadline_at" class="block text-sm font-medium">Tenggat waktu (WIB)</label>
                        <input
                            id="deadline_at"
                            name="deadline_at"
                            type="datetime-local"
                            value="{{ old('deadline_at', $task->deadline_at->timezone($timezone)->format('Y-m-d\TH:i')) }}"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('deadline_at')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="lecturer_name" class="block text-sm font-medium">Dosen pemberi tugas (opsional)</label>
                        <input
                            id="lecturer_name"
                            name="lecturer_name"
                            type="text"
                            value="{{ old('lecturer_name', $task->lecturer_name) }}"
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                    </div>

                    <div>
                        <label for="submission_url" class="block text-sm font-medium">Tautan pengumpulan (http/https, opsional)</label>
                        <input
                            id="submission_url"
                            name="submission_url"
                            type="url"
                            value="{{ old('submission_url', $task->submission_url) }}"
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('submission_url')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium">Deskripsi / instruksi (opsional)</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >{{ old('description', $task->description) }}</textarea>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium">Catatan tambahan (opsional)</label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >{{ old('notes', $task->notes) }}</textarea>
                </div>

                @if ($task->attachments->isNotEmpty())
                    <div class="space-y-2 border-t border-slate-200 pt-4 dark:border-slate-800">
                        <p class="text-sm font-semibold">Lampiran Saat Ini</p>
                        @foreach ($task->attachments as $attachment)
                            <label class="flex min-h-[44px] items-center justify-between gap-3 rounded-lg border border-slate-200 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark">
                                <span class="truncate">
                                    [{{ $attachment->type->label() }}] {{ $attachment->title }}
                                </span>
                                <span class="flex shrink-0 items-center gap-2 text-xs text-urgent dark:text-red-400">
                                    <input
                                        type="checkbox"
                                        name="remove_attachment_ids[]"
                                        value="{{ $attachment->id }}"
                                        class="h-4 w-4 rounded border-slate-300 dark:border-slate-700"
                                    >
                                    Hapus
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif

                @include('tasks._attachment-fields')

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Simpan Perubahan
                    </button>
                    <a
                        href="{{ route('classes.tasks.show', [$classroom, $task]) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </x-class-shell>
@endsection
