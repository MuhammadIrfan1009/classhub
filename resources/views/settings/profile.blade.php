@extends('layouts.app')

@section('title', 'Pengaturan Akun - CLASSHUB')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Pengaturan Akun</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Perbarui nama, email, dan kata sandi akun Anda.
            </p>
        </div>

        <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h2 class="text-lg font-semibold">Informasi Profil</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Jika email diubah, Anda harus memverifikasi ulang alamat email yang baru.
            </p>

            @if (session('status') === 'profile-information-updated')
                <div role="status" class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    Informasi profil berhasil diperbarui.
                </div>
            @endif

            <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-sm font-medium">Nama lengkap</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', auth()->user()->name) }}"
                        required
                        autocomplete="name"
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >
                    @error('name', 'updateProfileInformation')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', auth()->user()->email) }}"
                        required
                        autocomplete="email"
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >
                    @error('email', 'updateProfileInformation')
                        <p class="mt-1 text-sm text-urgent dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                >
                    Simpan Profil
                </button>
            </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
            <h2 class="text-lg font-semibold">Ubah Kata Sandi</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Masukkan kata sandi saat ini untuk keamanan perubahan.
            </p>

            @if (session('status') === 'password-updated')
                <div role="status" class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    Kata sandi berhasil diperbarui.
                </div>
            @endif

            <form method="POST" action="{{ route('user-password.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium">Kata sandi saat ini</label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:focus-visible:outline-brand-dark"
                    >
                    @error('current_password', 'updatePassword')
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
                    @error('password', 'updatePassword')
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
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                >
                    Perbarui Kata Sandi
                </button>
            </form>
        </section>

        <section
            id="push-device-settings"
            data-vapid-public-key="{{ $vapidPublicKey }}"
            data-subscription-url="{{ route('push-subscriptions.store') }}"
            data-current-subscription-url="{{ route('push-subscriptions.destroy-current') }}"
            data-test-notification-url="{{ route('push-subscriptions.test') }}"
            class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark"
        >
            <h2 class="text-lg font-semibold">Notifikasi di perangkat ini</h2>
            <p class="mt-1 text-sm leading-6 text-slate-600 dark:text-slate-300">
                Izin browser hanya diminta setelah Anda memilih aktifkan. Pengaturan kelas di bawah tetap berlaku untuk semua perangkat.
            </p>
            <p id="push-device-status" role="status" aria-live="polite" class="mt-3 text-sm text-slate-700 dark:text-slate-300">
                Memeriksa dukungan notifikasi perangkat.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button
                    id="push-device-enable"
                    type="button"
                    hidden
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 active:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand disabled:opacity-50 dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:active:bg-blue-200 dark:focus-visible:outline-brand-dark"
                >
                    Aktifkan di perangkat ini
                </button>
                <button
                    id="push-device-disable"
                    type="button"
                    hidden
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium hover:bg-slate-100 active:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand disabled:opacity-50 dark:border-slate-700 dark:bg-canvas-dark dark:hover:bg-slate-800 dark:active:bg-slate-700 dark:focus-visible:outline-brand-dark"
                >
                    Matikan di perangkat ini
                </button>
                <button
                    id="push-device-test"
                    type="button"
                    hidden
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2.5 text-sm font-medium hover:bg-slate-100 active:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand disabled:opacity-50 dark:border-slate-700 dark:bg-canvas-dark dark:hover:bg-slate-800 dark:active:bg-slate-700 dark:focus-visible:outline-brand-dark"
                >
                    Kirim notifikasi uji
                </button>
            </div>
        </section>

        <section aria-labelledby="class-notification-settings-heading" class="space-y-4">
            <div>
                <h2 id="class-notification-settings-heading" class="text-lg font-semibold">Preferensi notifikasi per kelas</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Pilihan yang belum pernah disimpan dianggap aktif.
                </p>
            </div>

            @if (session('status') === 'notification-settings-updated')
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    Preferensi notifikasi diperbarui.
                </div>
            @endif

            @forelse ($memberships as $membership)
                @php($settings = $membership->notificationSetting)
                <section class="rounded-xl border border-slate-200 bg-surface p-6 dark:border-slate-800 dark:bg-surface-dark">
                    <h3 class="text-base font-semibold">{{ $membership->classroom->name }}</h3>
                    <form
                        method="POST"
                        action="{{ route('profile.notifications.update', $membership->getKey()) }}"
                        class="mt-4 space-y-4"
                    >
                        @csrf
                        @method('PATCH')

                        <label class="flex min-h-[44px] items-start gap-3">
                            <input type="hidden" name="push_enabled" value="0">
                            <input
                                type="checkbox"
                                name="push_enabled"
                                value="1"
                                @checked(old('push_enabled', $settings?->push_enabled ?? true))
                                class="mt-1 size-4 accent-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                            >
                            <span>
                                <span class="block text-sm font-medium">Notifikasi untuk kelas ini</span>
                                <span class="mt-1 block text-sm text-slate-600 dark:text-slate-300">Matikan untuk menghentikan semua notifikasi kelas ini di perangkat yang aktif.</span>
                            </span>
                        </label>

                        <label class="flex min-h-[44px] items-start gap-3">
                            <input type="hidden" name="notify_tasks" value="0">
                            <input
                                type="checkbox"
                                name="notify_tasks"
                                value="1"
                                @checked(old('notify_tasks', $settings?->notify_tasks ?? true))
                                class="mt-1 size-4 accent-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                            >
                            <span>
                                <span class="block text-sm font-medium">Tugas</span>
                                <span class="mt-1 block text-sm text-slate-600 dark:text-slate-300">Tugas baru, perubahan tenggat, dan pengingat tugas.</span>
                            </span>
                        </label>

                        <label class="flex min-h-[44px] items-start gap-3">
                            <input type="hidden" name="notify_announcements" value="0">
                            <input
                                type="checkbox"
                                name="notify_announcements"
                                value="1"
                                @checked(old('notify_announcements', $settings?->notify_announcements ?? true))
                                class="mt-1 size-4 accent-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                            >
                            <span>
                                <span class="block text-sm font-medium">Pengumuman</span>
                                <span class="mt-1 block text-sm text-slate-600 dark:text-slate-300">Pengumuman yang diterbitkan.</span>
                            </span>
                        </label>

                        <label class="flex min-h-[44px] items-start gap-3">
                            <input type="hidden" name="notify_events" value="0">
                            <input
                                type="checkbox"
                                name="notify_events"
                                value="1"
                                @checked(old('notify_events', $settings?->notify_events ?? true))
                                class="mt-1 size-4 accent-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                            >
                            <span>
                                <span class="block text-sm font-medium">Acara</span>
                                <span class="mt-1 block text-sm text-slate-600 dark:text-slate-300">Saat ini hanya mengatur pengingat acara, bukan pemberitahuan saat acara dibuat atau diubah.</span>
                            </span>
                        </label>

                        <label class="flex min-h-[44px] items-start gap-3">
                            <input type="hidden" name="reminders_enabled" value="0">
                            <input
                                type="checkbox"
                                name="reminders_enabled"
                                value="1"
                                @checked(old('reminders_enabled', $settings?->reminders_enabled ?? true))
                                class="mt-1 size-4 accent-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                            >
                            <span>
                                <span class="block text-sm font-medium">Pengingat</span>
                                <span class="mt-1 block text-sm text-slate-600 dark:text-slate-300">Pengingat tugas memerlukan Tugas aktif; pengingat acara memerlukan Acara aktif.</span>
                            </span>
                        </label>

                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 active:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:active:bg-blue-200 dark:focus-visible:outline-brand-dark"
                        >
                            Simpan preferensi
                        </button>
                    </form>
                </section>
            @empty
                <p class="rounded-xl border border-slate-200 bg-surface p-6 text-sm text-slate-600 dark:border-slate-800 dark:bg-surface-dark dark:text-slate-300">
                    Anda belum memiliki keanggotaan kelas aktif untuk diatur.
                </p>
            @endforelse
        </section>
    </div>
@endsection
