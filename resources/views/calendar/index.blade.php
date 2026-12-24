@extends('layouts.app')

@section('title', 'Kalender - ' . $classroom->name . ' - CLASSHUB')

@section('content')
    @php
        $baseParams = array_filter([
            'semester' => $selectedSemester?->getKey(),
            'mata_kuliah' => $selectedCourse?->getKey(),
            'jenis' => $selectedType !== '' ? $selectedType : null,
        ], fn ($v) => $v !== null && $v !== '');

        $buildUrl = fn (array $overrides = []): string => route(
            'classes.calendar.index',
            array_merge([$classroom], $baseParams, ['tampilan' => $viewMode, 'tanggal' => $anchorDate->toDateString()], $overrides)
        );
    @endphp

    <x-class-shell :classroom="$classroom" active="calendar">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Kalender Akademik</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Gabungan jadwal kuliah, tenggat tugas, acara, dan tanggal penting pengumuman (WIB).
                    </p>
                </div>

                <nav aria-label="Pilih tampilan kalender" class="flex flex-wrap gap-1.5">
                    @foreach (['bulan' => 'Bulan', 'minggu' => 'Minggu', 'hari' => 'Hari', 'daftar' => 'Daftar'] as $modeKey => $modeLabel)
                        <a
                            href="{{ $buildUrl(['tampilan' => $modeKey]) }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg border px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-brand-dark {{ $viewMode === $modeKey ? 'border-brand bg-brand text-white dark:border-brand-dark dark:bg-brand-dark dark:text-slate-950' : 'border-slate-300 bg-surface text-ink hover:bg-slate-200/70 dark:border-slate-700 dark:bg-surface-dark dark:text-ink-dark dark:hover:bg-slate-800' }}"
                        >
                            {{ $modeLabel }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <form method="GET" action="{{ route('classes.calendar.index', $classroom) }}" class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                <input type="hidden" name="tampilan" value="{{ $viewMode }}">
                <input type="hidden" name="tanggal" value="{{ $anchorDate->toDateString() }}">

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="semester" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Semester</label>
                        <select
                            id="semester"
                            name="semester"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                        >
                            @if ($selectedSemester === null)
                                <option value="">Pilih semester</option>
                            @endif
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->getKey() }}" @selected($selectedSemester?->getKey() === $semester->getKey())>
                                    Semester {{ $semester->number }} ({{ $semester->term->label() }} {{ $semester->academic_year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="mata_kuliah" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Mata Kuliah</label>
                        <select
                            id="mata_kuliah"
                            name="mata_kuliah"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                        >
                            <option value="">Semua mata kuliah</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->getKey() }}" @selected($selectedCourse?->getKey() === $course->getKey())>
                                    {{ $course->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="jenis" class="block text-xs font-medium text-slate-600 dark:text-slate-300">Jenis</label>
                        <select
                            id="jenis"
                            name="jenis"
                            class="mt-1 block min-h-[44px] w-full rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm dark:border-slate-700 dark:bg-canvas-dark"
                        >
                            <option value="">Semua jenis</option>
                            <option value="schedule" @selected($selectedType === 'schedule')>Jadwal Kuliah</option>
                            <option value="task" @selected($selectedType === 'task')>Tugas</option>
                            <option value="event" @selected($selectedType === 'event')>Acara</option>
                            <option value="announcement" @selected($selectedType === 'announcement')>Pengumuman</option>
                        </select>
                    </div>

                    <div class="flex items-end">
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-slate-300 bg-canvas px-4 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 sm:w-auto"
                        >
                            Terapkan
                        </button>
                    </div>
                </div>
            </form>

            @if ($selectedSemester === null)
                <section class="rounded-xl border border-dashed border-slate-300 bg-surface p-6 text-center dark:border-slate-700 dark:bg-surface-dark">
                    <h2 class="text-base font-semibold">Belum ada semester aktif</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        @if ($semesters->isNotEmpty())
                            Pilih salah satu semester pada filter di atas untuk melihat kalender akademiknya.
                        @else
                            Belum ada semester yang dibuat pada kelas ini.
                        @endif
                    </p>
                </section>
            @else
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-surface px-4 py-3 dark:border-slate-800 dark:bg-surface-dark">
                    <h2 class="text-lg font-semibold">{{ $periodLabel }}</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ $buildUrl(['tanggal' => $prevDate->toDateString()]) }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                        >
                            Sebelumnya
                        </a>
                        <a
                            href="{{ $buildUrl(['tanggal' => $today->toDateString()]) }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                        >
                            Hari Ini
                        </a>
                        <a
                            href="{{ $buildUrl(['tanggal' => $nextDate->toDateString()]) }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800"
                        >
                            Berikutnya
                        </a>
                    </div>
                </div>

                @if ($viewMode === 'bulan')
                    @php
                        $initialSelectedDate = ($anchorDate->month === $today->month && $anchorDate->year === $today->year)
                            ? $today->toDateString()
                            : $anchorDate->toDateString();
                    @endphp
                    <div x-data="{ selectedDate: @js($initialSelectedDate) }" class="space-y-4">
                        <div class="rounded-xl border border-slate-200 bg-surface p-2 sm:p-4 dark:border-slate-800 dark:bg-surface-dark">
                            <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-slate-600 dark:text-slate-400">
                                <div class="py-1.5">Sen</div>
                                <div class="py-1.5">Sel</div>
                                <div class="py-1.5">Rab</div>
                                <div class="py-1.5">Kam</div>
                                <div class="py-1.5">Jum</div>
                                <div class="py-1.5">Sab</div>
                                <div class="py-1.5">Min</div>
                            </div>

                            <div class="mt-1 grid grid-cols-7 gap-1">
                                @foreach ($monthDays as $day)
                                    @php
                                        $dateKey = $day->toDateString();
                                        $dayItems = $itemsByDate->get($dateKey, collect());
                                        $inCurrentMonth = $day->month === $anchorDate->month;
                                        $isToday = $day->isSameDay($today);
                                    @endphp
                                    <div
                                        class="flex min-h-[56px] flex-col rounded-lg border p-1 sm:min-h-[104px] sm:p-1.5 {{ $inCurrentMonth ? 'border-slate-200 bg-canvas dark:border-slate-700 dark:bg-canvas-dark' : 'border-slate-100 bg-slate-50/70 text-slate-400 dark:border-slate-800/60 dark:bg-slate-900/40 dark:text-slate-500' }}"
                                        :class="selectedDate === '{{ $dateKey }}' ? 'ring-2 ring-brand dark:ring-brand-dark' : ''"
                                    >
                                        <button
                                            type="button"
                                            x-on:click="selectedDate = '{{ $dateKey }}'"
                                            class="flex min-h-[32px] w-full items-center justify-between rounded px-1 text-left text-xs font-semibold focus-visible:outline-2 focus-visible:outline-brand"
                                        >
                                            <span class="tabular-nums {{ $isToday ? 'rounded bg-brand px-1.5 py-0.5 text-white dark:bg-brand-dark dark:text-slate-950' : '' }}">
                                                {{ $day->day }}
                                            </span>
                                            @if ($dayItems->isNotEmpty())
                                                <span class="tabular-nums text-[11px] font-medium text-slate-600 dark:text-slate-300">
                                                    {{ $dayItems->count() }}
                                                </span>
                                            @endif
                                        </button>

                                        @if ($dayItems->isNotEmpty())
                                            <div class="mt-1 flex flex-wrap gap-1 sm:hidden">
                                                @foreach ($dayItems->take(4) as $item)
                                                    <span class="h-2 w-2 rounded-full {{ $item['dot_class'] }}" title="{{ $item['title'] }}"></span>
                                                @endforeach
                                            </div>

                                            <div class="mt-1 hidden space-y-1 sm:block">
                                                @foreach ($dayItems->take(3) as $item)
                                                    <a
                                                        href="{{ $item['url'] }}"
                                                        class="block truncate rounded border px-1.5 py-0.5 text-[11px] font-medium hover:opacity-90 {{ $item['badge_classes'] }}"
                                                    >
                                                        @if ($item['time_label'])
                                                            <span class="tabular-nums">{{ substr($item['sort_time'], 0, 5) }}</span>
                                                        @endif
                                                        {{ $item['title'] }}
                                                    </a>
                                                @endforeach
                                                @if ($dayItems->count() > 3)
                                                    <button
                                                        type="button"
                                                        x-on:click="selectedDate = '{{ $dateKey }}'"
                                                        class="block text-[11px] font-medium text-brand hover:underline dark:text-brand-dark"
                                                    >
                                                        +{{ $dayItems->count() - 3 }} lainnya
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <section class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                            @foreach ($monthDays as $day)
                                @php
                                    $dateKey = $day->toDateString();
                                    $dayItems = $itemsByDate->get($dateKey, collect());
                                @endphp
                                <div x-show="selectedDate === '{{ $dateKey }}'" x-cloak>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="text-base font-semibold">
                                            Agenda {{ $day->translatedFormat('l, d F Y') }}
                                        </h3>
                                        <a
                                            href="{{ $buildUrl(['tampilan' => 'hari', 'tanggal' => $dateKey]) }}"
                                            class="text-xs font-medium text-brand hover:underline dark:text-brand-dark"
                                        >
                                            Buka tampilan hari
                                        </a>
                                    </div>

                                    @if ($dayItems->isEmpty())
                                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                            Tidak ada agenda pada tanggal ini.
                                        </p>
                                    @else
                                        <ul class="mt-3 space-y-2">
                                            @foreach ($dayItems as $item)
                                                <li>
                                                    <a
                                                        href="{{ $item['url'] }}"
                                                        class="block rounded-lg border p-3 hover:opacity-95 {{ $item['badge_classes'] }}"
                                                    >
                                                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold">
                                                            <span>{{ $item['kind_label'] }}</span>
                                                            @if ($item['time_label'])
                                                                <span class="tabular-nums">{{ $item['time_label'] }}</span>
                                                            @else
                                                                <span>Tanggal Penting</span>
                                                            @endif
                                                        </div>
                                                        <p class="mt-1 text-sm font-semibold">{{ $item['title'] }}</p>
                                                        @if ($item['subtitle'])
                                                            <p class="mt-0.5 text-xs opacity-90">{{ $item['subtitle'] }}</p>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endforeach
                        </section>
                    </div>
                @elseif ($viewMode === 'minggu')
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($weekDays as $day)
                            @php
                                $dateKey = $day->toDateString();
                                $dayItems = $itemsByDate->get($dateKey, collect());
                            @endphp
                            <section class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-sm font-semibold">
                                        {{ $day->translatedFormat('l, d M Y') }}
                                    </h3>
                                    @if ($day->isSameDay($today))
                                        <span class="rounded bg-brand px-2 py-0.5 text-[11px] font-semibold text-white dark:bg-brand-dark dark:text-slate-950">
                                            Hari Ini
                                        </span>
                                    @endif
                                </div>

                                @if ($dayItems->isEmpty())
                                    <p class="mt-3 text-xs text-slate-600 dark:text-slate-400">
                                        Tidak ada agenda.
                                    </p>
                                @else
                                    <ul class="mt-3 space-y-2">
                                        @foreach ($dayItems as $item)
                                            <li>
                                                <a
                                                    href="{{ $item['url'] }}"
                                                    class="block rounded-lg border p-2.5 text-xs hover:opacity-95 {{ $item['badge_classes'] }}"
                                                >
                                                    <div class="flex items-center justify-between gap-2 font-semibold">
                                                        <span>{{ $item['kind_label'] }}</span>
                                                        @if ($item['time_label'])
                                                            <span class="tabular-nums">{{ $item['time_label'] }}</span>
                                                        @else
                                                            <span>Tanggal Penting</span>
                                                        @endif
                                                    </div>
                                                    <p class="mt-1 text-sm font-semibold">{{ $item['title'] }}</p>
                                                    @if ($item['subtitle'])
                                                        <p class="mt-0.5 opacity-90">{{ $item['subtitle'] }}</p>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </section>
                        @endforeach
                    </div>
                @elseif ($viewMode === 'hari')
                    @php
                        $dayItems = $itemsByDate->get($anchorDate->toDateString(), collect());
                    @endphp
                    <section class="rounded-xl border border-slate-200 bg-surface p-5 dark:border-slate-800 dark:bg-surface-dark">
                        @if ($dayItems->isEmpty())
                            <div class="rounded-lg border border-dashed border-slate-300 bg-canvas p-6 text-center dark:border-slate-700 dark:bg-canvas-dark">
                                <p class="text-sm font-medium">Tidak ada agenda pada tanggal ini.</p>
                            </div>
                        @else
                            <ul class="space-y-3">
                                @foreach ($dayItems as $item)
                                    <li>
                                        <a
                                            href="{{ $item['url'] }}"
                                            class="block rounded-lg border p-4 hover:opacity-95 {{ $item['badge_classes'] }}"
                                        >
                                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold">
                                                <span>{{ $item['kind_label'] }}</span>
                                                @if ($item['time_label'])
                                                    <span class="tabular-nums">{{ $item['time_label'] }}</span>
                                                @else
                                                    <span>Tanggal Penting</span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-base font-semibold">{{ $item['title'] }}</p>
                                            @if ($item['subtitle'])
                                                <p class="mt-0.5 text-xs opacity-90">{{ $item['subtitle'] }}</p>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @else
                    <div class="space-y-4">
                        @if ($itemsByDate->isEmpty())
                            <div class="rounded-xl border border-dashed border-slate-300 bg-surface p-6 text-center dark:border-slate-700 dark:bg-surface-dark">
                                <p class="text-sm font-medium">Tidak ada agenda dalam 30 hari ke depan.</p>
                            </div>
                        @else
                            @foreach ($itemsByDate as $dateKey => $dayItems)
                                @php
                                    $dateObj = \Carbon\CarbonImmutable::parse($dateKey, config('classhub.timezone'));
                                @endphp
                                <section class="rounded-xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-surface-dark">
                                    <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                        {{ $dateObj->translatedFormat('l, d F Y') }}
                                    </h3>
                                    <ul class="mt-3 space-y-2">
                                        @foreach ($dayItems as $item)
                                            <li>
                                                <a
                                                    href="{{ $item['url'] }}"
                                                    class="block rounded-lg border p-3 hover:opacity-95 {{ $item['badge_classes'] }}"
                                                >
                                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold">
                                                        <span>{{ $item['kind_label'] }}</span>
                                                        @if ($item['time_label'])
                                                            <span class="tabular-nums">{{ $item['time_label'] }}</span>
                                                        @else
                                                            <span>Tanggal Penting</span>
                                                        @endif
                                                    </div>
                                                    <p class="mt-1 text-sm font-semibold">{{ $item['title'] }}</p>
                                                    @if ($item['subtitle'])
                                                        <p class="mt-0.5 text-xs opacity-90">{{ $item['subtitle'] }}</p>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endforeach
                        @endif
                    </div>
                @endif
            @endif
        </div>
    </x-class-shell>
@endsection
