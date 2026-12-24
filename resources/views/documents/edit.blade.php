@extends('layouts.app')

@section('title', 'Edit Dokumen - ' . $document->title)

@section('content')
    <x-class-shell :classroom="$classroom" active="documents">
        <div
            x-data="{ docType: @js(old('type', $document->type->value)) }"
            class="max-w-2xl rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark"
        >
            <h1 class="text-2xl font-bold tracking-tight">Edit Dokumen</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Semester {{ $document->semester->number }} ({{ $document->semester->term->label() }} {{ $document->semester->academic_year }})
            </p>

            <form method="POST" action="{{ route('classes.documents.update', [$classroom, $document]) }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="course_id" class="block text-sm font-medium">
                        Mata kuliah {{ $isAdmin ? '(opsional)' : '(wajib)' }}
                    </label>
                    <select
                        id="course_id"
                        name="course_id"
                        @if (! $isAdmin) required @endif
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                    >
                        @if ($isAdmin)
                            <option value="">Dokumen umum kelas</option>
                        @endif
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((int) old('course_id', $document->course_id) === $course->id)>
                                {{ $course->code }} - {{ $course->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('course_id')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="category" class="block text-sm font-medium">Kategori</label>
                        <select
                            id="category"
                            name="category"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected(old('category', $document->category->value) === $category->value)>
                                    {{ $category->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-medium">Tipe dokumen</label>
                        <select
                            id="type"
                            name="type"
                            x-model="docType"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                        >
                            <option value="file">Berkas</option>
                            <option value="link">Tautan</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-sm font-medium">Judul dokumen</label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title', $document->title) }}"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                    >
                    @error('title')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div x-show="docType === 'file'" x-cloak>
                    <label for="file" class="block text-sm font-medium">
                        Ganti berkas (opsional, maks. 10 MB)
                    </label>
                    <input
                        id="file"
                        name="file"
                        type="file"
                        accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png"
                        class="mt-1.5 block w-full text-sm text-slate-600 file:mr-3 file:min-h-[44px] file:rounded-lg file:border-0 file:bg-canvas file:px-3.5 file:py-2 file:text-sm file:font-medium file:text-ink dark:text-slate-300 dark:file:bg-canvas-dark dark:file:text-ink-dark"
                    >
                    @error('file')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div x-show="docType === 'link'" x-cloak>
                    <label for="url" class="block text-sm font-medium">Tautan (http/https)</label>
                    <input
                        id="url"
                        name="url"
                        type="url"
                        value="{{ old('url', $document->url) }}"
                        placeholder="https://..."
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
                    >
                    @error('url')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300"
                    >
                        Simpan Perubahan
                    </button>
                    <a
                        href="{{ route('classes.documents.index', $classroom) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium text-ink hover:bg-slate-100 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </x-class-shell>
@endsection
