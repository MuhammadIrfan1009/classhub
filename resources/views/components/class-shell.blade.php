@props([
    'classroom',
    'active' => 'dashboard',
])

@php
    $isAdmin = auth()->user()?->isAdminOf($classroom) ?? false;
    $canLeave = auth()->user()?->can('leave', [\App\Models\ClassMember::class, $classroom]) ?? false;
@endphp

<div x-data="{ mobileMenuOpen: false }" class="flex flex-col gap-6 md:flex-row">
    <aside aria-label="Menu kelas" class="hidden w-60 shrink-0 md:block">
        <div class="rounded-xl border border-slate-200 bg-surface p-3 dark:border-slate-800 dark:bg-surface-dark">
            <div class="mb-3 border-b border-slate-200 px-3 pb-3 dark:border-slate-800">
                <p class="truncate text-sm font-bold">{{ $classroom->name }}</p>
                <p class="truncate text-xs text-slate-600 dark:text-slate-400">{{ $classroom->study_program }}</p>
            </div>

            <nav class="space-y-1">
                <a
                    href="{{ route('classes.show', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'dashboard' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Dashboard
                </a>
                <a
                    href="{{ route('classes.semesters.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'semesters' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Semester
                </a>
                <a
                    href="{{ route('classes.courses.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'courses' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Mata Kuliah
                </a>
                <a
                    href="{{ route('classes.tasks.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'tasks' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Tugas
                </a>
                <a
                    href="{{ route('classes.announcements.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'announcements' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Pengumuman
                </a>
                <a
                    href="{{ route('classes.documents.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'documents' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Dokumen
                </a>
                <a
                    href="{{ route('classes.events.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'events' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Acara
                </a>
                <a
                    href="{{ route('classes.calendar.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'calendar' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Kalender
                </a>
                @can('viewAny', [\App\Models\ReminderRule::class, $classroom])
                    <a
                        href="{{ route('classes.reminders.index', $classroom) }}"
                        class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'reminders' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                    >
                        Pengingat
                    </a>
                @endcan

                @if ($isAdmin)
                    <div class="pt-3">
                        <p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Menu Admin
                        </p>
                        <a
                            href="{{ route('classes.members.index', $classroom) }}"
                            class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'members' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                        >
                            Anggota
                        </a>
                        <a
                            href="{{ route('classes.invitations.index', $classroom) }}"
                            class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'invitations' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                        >
                            Undangan
                        </a>
                        <a
                            href="{{ route('classes.settings.edit', $classroom) }}"
                            class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $active === 'settings' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                        >
                            Pengaturan Kelas
                        </a>
                    </div>
                @endif

                <div class="border-t border-slate-200 pt-3 dark:border-slate-800">
                    <a
                        href="{{ route('classes.index') }}"
                        class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Semua Kelas
                    </a>
                    <a
                        href="{{ route('profile.edit') }}"
                        class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Pengaturan Akun
                    </a>
                    @if ($canLeave)
                        <form method="POST" action="{{ route('classes.leave', $classroom) }}" class="mt-1">
                            @csrf
                            <button
                                type="submit"
                                class="flex min-h-[44px] w-full items-center rounded-lg px-3 py-2 text-left text-sm font-medium text-urgent hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-red-400 dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                            >
                                Keluar Kelas
                            </button>
                        </form>
                    @endif
                </div>
            </nav>
        </div>
    </aside>

    <div class="min-w-0 flex-1 pb-20 md:pb-0">
        <div class="mb-4 flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-surface px-4 py-2.5 md:hidden dark:border-slate-800 dark:bg-surface-dark">
            <span class="truncate text-sm font-semibold">{{ $classroom->name }}</span>
            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen.toString()"
                class="inline-flex min-h-[44px] shrink-0 items-center rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm font-medium text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark"
            >
                <span x-text="mobileMenuOpen ? 'Tutup Menu' : 'Menu Kelas'">Menu Kelas</span>
            </button>
        </div>

        <div
            x-show="mobileMenuOpen"
            x-cloak
            class="mb-4 rounded-xl border border-slate-200 bg-surface p-3 md:hidden dark:border-slate-800 dark:bg-surface-dark"
        >
            <nav aria-label="Navigasi seluler" class="space-y-1">
                <a
                    href="{{ route('classes.show', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'dashboard' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Dashboard
                </a>
                <a
                    href="{{ route('classes.semesters.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'semesters' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Semester
                </a>
                <a
                    href="{{ route('classes.courses.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'courses' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Mata Kuliah
                </a>
                <a
                    href="{{ route('classes.tasks.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'tasks' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Tugas
                </a>
                <a
                    href="{{ route('classes.announcements.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'announcements' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Pengumuman
                </a>
                <a
                    href="{{ route('classes.documents.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'documents' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Dokumen
                </a>
                <a
                    href="{{ route('classes.events.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'events' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Acara
                </a>
                <a
                    href="{{ route('classes.calendar.index', $classroom) }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'calendar' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                >
                    Kalender
                </a>
                @can('viewAny', [\App\Models\ReminderRule::class, $classroom])
                    <a
                        href="{{ route('classes.reminders.index', $classroom) }}"
                        class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'reminders' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                    >
                        Pengingat
                    </a>
                @endcan
                @if ($isAdmin)
                    <a
                        href="{{ route('classes.members.index', $classroom) }}"
                        class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'members' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                    >
                        Anggota
                    </a>
                    <a
                        href="{{ route('classes.invitations.index', $classroom) }}"
                        class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'invitations' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                    >
                        Undangan
                    </a>
                    <a
                        href="{{ route('classes.settings.edit', $classroom) }}"
                        class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active === 'settings' ? 'bg-brand text-white dark:bg-brand-dark dark:text-slate-950' : 'text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800' }}"
                    >
                        Pengaturan Kelas
                    </a>
                @endif
                <a
                    href="{{ route('classes.index') }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800"
                >
                    Semua Kelas
                </a>
                <a
                    href="{{ route('profile.edit') }}"
                    class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 dark:text-ink-dark dark:hover:bg-slate-800"
                >
                    Pengaturan Akun
                </a>
                @if ($canLeave)
                    <form method="POST" action="{{ route('classes.leave', $classroom) }}">
                        @csrf
                        <button
                            type="submit"
                            class="flex min-h-[44px] w-full items-center rounded-lg px-3 py-2 text-left text-sm font-medium text-urgent hover:bg-slate-200/70 dark:text-red-400 dark:hover:bg-slate-800"
                        >
                            Keluar Kelas
                        </button>
                    </form>
                @endif
            </nav>
        </div>

        {{ $slot }}
    </div>

    <nav
        aria-label="Navigasi bawah"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-surface px-2 py-1 md:hidden dark:border-slate-800 dark:bg-surface-dark"
    >
        <div class="mx-auto flex max-w-md items-center justify-around gap-1">
            <a
                href="{{ route('classes.show', $classroom) }}"
                class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'dashboard' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
            >
                Beranda
            </a>
            @if ($isAdmin)
                <a
                    href="{{ route('classes.members.index', $classroom) }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'members' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
                >
                    Anggota
                </a>
                <a
                    href="{{ route('classes.invitations.index', $classroom) }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'invitations' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
                >
                    Undangan
                </a>
                <a
                    href="{{ route('classes.settings.edit', $classroom) }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'settings' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
                >
                    Pengaturan
                </a>
            @else
                <a
                    href="{{ route('classes.semesters.index', $classroom) }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'semesters' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
                >
                    Semester
                </a>
                <a
                    href="{{ route('classes.courses.index', $classroom) }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'courses' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
                >
                    Matkul
                </a>
                <a
                    href="{{ route('classes.tasks.index', $classroom) }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'tasks' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
                >
                    Tugas
                </a>
                <a
                    href="{{ route('classes.announcements.index', $classroom) }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'announcements' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
                >
                    Info
                </a>
                <a
                    href="{{ route('classes.documents.index', $classroom) }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium {{ $active === 'documents' ? 'text-brand dark:text-brand-dark font-semibold' : 'text-ink dark:text-ink-dark' }}"
                >
                    Dokumen
                </a>
                <a
                    href="{{ route('classes.index') }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium text-ink dark:text-ink-dark"
                >
                    Kelas
                </a>
                <a
                    href="{{ route('profile.edit') }}"
                    class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg px-2 text-xs font-medium text-ink dark:text-ink-dark"
                >
                    Akun
                </a>
            @endif
        </div>
    </nav>
</div>
