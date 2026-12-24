<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2449c6">
    <title>@yield('title', config('app.name', 'CLASSHUB'))</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                const stored = localStorage.getItem('classhub-theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (_) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-canvas text-ink antialiased transition-colors duration-150 dark:bg-canvas-dark dark:text-ink-dark">
    <div
        x-data="{
            dark: document.documentElement.classList.contains('dark'),
            toggleTheme() {
                this.dark = !this.dark;
                document.documentElement.classList.toggle('dark', this.dark);
                try {
                    localStorage.setItem('classhub-theme', this.dark ? 'dark' : 'light');
                } catch (_) {}
            }
        }"
        class="flex min-h-screen flex-col"
    >
        <header class="border-b border-slate-200 bg-surface dark:border-slate-800 dark:bg-surface-dark">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <a
                    href="{{ url('/') }}"
                    class="inline-flex min-h-[44px] items-center text-lg font-bold tracking-tight text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-brand-dark dark:focus-visible:outline-brand-dark"
                >
                    CLASSHUB
                </a>
                <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-2 sm:gap-3">
                    @auth
                        <a
                            href="{{ route('classes.index') }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Kelas
                        </a>
                        <a
                            href="{{ route('profile.edit') }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Pengaturan
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                            >
                                Keluar
                            </button>
                        </form>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm font-medium text-ink hover:bg-slate-200/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                        >
                            Masuk
                        </a>
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300 dark:focus-visible:outline-brand-dark"
                        >
                            Daftar
                        </a>
                    @endauth
                    <button
                        type="button"
                        @click="toggleTheme()"
                        :aria-pressed="dark.toString()"
                        aria-label="Ubah tema tampilan"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        <span x-text="dark ? 'Mode Terang' : 'Mode Gelap'">Mode Gelap</span>
                    </button>
                </nav>
            </div>
        </header>

        <section
            id="pwa-install-help"
            hidden
            aria-labelledby="pwa-install-heading"
            class="border-b border-slate-200 bg-surface dark:border-slate-800 dark:bg-surface-dark"
        >
            <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="pwa-install-heading" class="font-semibold text-ink dark:text-ink-dark">CLASSHUB di layar utama</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-700 dark:text-slate-300">
                        Di iPhone, buka menu Bagikan di Safari lalu pilih “Tambahkan ke Layar Utama”. Gunakan tombol pasang jika browser menawarkannya.
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button
                        id="pwa-install-button"
                        type="button"
                        hidden
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-brand px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-brand-dark dark:text-slate-950 dark:hover:bg-blue-300"
                    >
                        Pasang aplikasi
                    </button>
                    <button
                        id="pwa-install-dismiss"
                        type="button"
                        class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-canvas px-3.5 py-2 text-sm font-medium text-ink hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark dark:hover:bg-slate-800 dark:focus-visible:outline-brand-dark"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </section>

        <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-8 sm:px-6">
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 bg-surface py-4 text-center text-xs text-slate-600 dark:border-slate-800 dark:bg-surface-dark dark:text-slate-400">
            CLASSHUB. Pusat informasi dan koordinasi akademik kelas.
        </footer>
    </div>
</body>
</html>
