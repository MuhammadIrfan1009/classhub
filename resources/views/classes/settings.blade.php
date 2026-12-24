@extends('layouts.app')

@section('title', 'Pengaturan Kelas - ' . $classroom->name)

@section('content')
    <x-class-shell :classroom="$classroom" active="settings">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Pengaturan Kelas</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    {{ $classroom->name }}
                </p>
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

        <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold">Status Kelas: {{ $classroom->status->label() }}</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        @if ($classroom->isActive())
                            Kelas aktif dan dapat diubah oleh admin.
                        @else
                            Kelas sedang nonaktif dan bersifat hanya baca. Aktifkan kembali untuk mengubah data.
                        @endif
                    </p>
                </div>

                <form method="POST" action="{{ route('classes.status.toggle', $classroom) }}">
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-semibold text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        {{ $classroom->isActive() ? 'Nonaktifkan Kelas' : 'Aktifkan Kembali Kelas' }}
                    </button>
                </form>
            </div>
        </section>

        @if ($classroom->isActive())
            <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                <h2 class="text-lg font-semibold">Profil & Konfigurasi</h2>

                <form method="POST" action="{{ route('classes.settings.update', $classroom) }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-sm font-medium">Nama kelas</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $classroom->name) }}"
                            required
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >
                        @error('name')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="study_program" class="block text-sm font-medium">Program studi</label>
                            <input
                                id="study_program"
                                name="study_program"
                                type="text"
                                value="{{ old('study_program', $classroom->study_program) }}"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('study_program')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="faculty" class="block text-sm font-medium">Fakultas</label>
                            <input
                                id="faculty"
                                name="faculty"
                                type="text"
                                value="{{ old('faculty', $classroom->faculty) }}"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('faculty')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="institution" class="block text-sm font-medium">Institusi</label>
                            <input
                                id="institution"
                                name="institution"
                                type="text"
                                value="{{ old('institution', $classroom->institution) }}"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('institution')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="cohort_year" class="block text-sm font-medium">Tahun angkatan</label>
                            <input
                                id="cohort_year"
                                name="cohort_year"
                                type="number"
                                min="1990"
                                max="2100"
                                value="{{ old('cohort_year', $classroom->cohort_year) }}"
                                required
                                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                            >
                            @error('cohort_year')
                                <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium">Deskripsi</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="3"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                        >{{ old('description', $classroom->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <label for="photo" class="block text-sm font-medium">Foto kelas (JPG, PNG, WebP, maks. 2 MB)</label>
                        @if ($classroom->photo_path)
                            <div class="flex items-center gap-4">
                                <img
                                    src="{{ route('classes.photo', $classroom) }}"
                                    alt="Foto kelas {{ $classroom->name }}"
                                    class="h-14 w-14 rounded-lg object-cover border border-slate-200 dark:border-slate-700"
                                >
                                <label class="flex min-h-[44px] items-center gap-2 text-sm">
                                    <input
                                        name="remove_photo"
                                        type="checkbox"
                                        value="1"
                                        class="h-4 w-4 rounded border-slate-300 text-brand dark:border-slate-700"
                                    >
                                    <span>Hapus foto saat ini</span>
                                </label>
                            </div>
                        @endif
                        <input
                            id="photo"
                            name="photo"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-slate-600 file:mr-3 file:min-h-[44px] file:rounded-lg file:border-0 file:bg-canvas file:px-3.5 file:py-2 file:text-sm file:font-medium file:text-ink dark:text-slate-300 dark:file:bg-canvas-dark dark:file:text-ink-dark"
                        >
                        @error('photo')
                            <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2 pt-2">
                        <label class="flex min-h-[44px] items-center gap-2.5 text-sm">
                            <input
                                name="requires_join_approval"
                                type="checkbox"
                                value="1"
                                @checked(old('requires_join_approval', $classroom->requires_join_approval))
                                class="h-4 w-4 rounded border-slate-300 text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700"
                            >
                            <span>Anggota baru perlu persetujuan admin setelah memasukkan kode undangan</span>
                        </label>

                        <label class="flex min-h-[44px] items-center gap-2.5 text-sm">
                            <input
                                name="pj_can_manage_reminders"
                                type="checkbox"
                                value="1"
                                @checked(old('pj_can_manage_reminders', $classroom->pj_can_manage_reminders))
                                class="h-4 w-4 rounded border-slate-300 text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700"
                            >
                            <span>Izinkan PJ mata kuliah mengelola pengingat tugas</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                    >
                        Simpan Perubahan
                    </button>
                </form>
            </section>
        @endif
    </div>
    </x-class-shell>
@endsection
