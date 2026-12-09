<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Dashboard Admin | ' . config('app.name', 'Niskala'))</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
            <style type="text/tailwindcss">
                @theme {
                    --font-sans: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji',
                        'Segoe UI Symbol', 'Noto Color Emoji';
                    --font-display: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
                    --font-headline: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
                    --font-title: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                    --font-body: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                    --font-label: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                    --font-mono: 'Space Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;

                    --color-primary: #0A1A60;
                    --color-on-primary: #FFFFFF;
                    --color-neon-lime: #CCF348;
                    --color-on-neon-lime: #171E00;
                    --color-surface: #F4F6FF;
                    --color-on-surface: #FFFFFF;
                    --color-surface-card: #FFFFFF;
                    --color-on-surface-card: #0A1A60;
                    --color-surface-glass: #1C2A6E;
                    --color-on-surface-glass: #FFFFFF;
                    --color-surface-muted: #DEE0FF;
                    --color-on-surface-muted: #0A1A60;
                    --color-outline: #4C599F;
                    --color-outline-subtle: #344186;
                    --color-ink-black: #171E00;
                    --color-on-ink-black: #FFFFFF;
                    --color-primary-70: #9AA7F2;
                    --color-primary-80: #BAC3FF;
                    --color-secondary-95: #DBFF68;
                    --color-status-up: #15803D;
                    --color-status-down: #B91C1C;

                    --text-headline-lg: 32px;
                    --text-headline-lg--line-height: 38px;
                    --text-headline-lg--letter-spacing: -0.5px;
                    --text-headline-lg--font-weight: 700;

                    --text-headline-md: 24px;
                    --text-headline-md--line-height: 30px;
                    --text-headline-md--letter-spacing: -0.25px;
                    --text-headline-md--font-weight: 700;

                    --text-title-lg: 20px;
                    --text-title-lg--line-height: 26px;
                    --text-title-lg--letter-spacing: 0px;
                    --text-title-lg--font-weight: 700;

                    --text-title-md: 16px;
                    --text-title-md--line-height: 22px;
                    --text-title-md--letter-spacing: 0px;
                    --text-title-md--font-weight: 600;

                    --text-body-lg: 16px;
                    --text-body-lg--line-height: 24px;
                    --text-body-lg--letter-spacing: 0px;
                    --text-body-lg--font-weight: 400;

                    --text-body-md: 14px;
                    --text-body-md--line-height: 20px;
                    --text-body-md--letter-spacing: 0px;
                    --text-body-md--font-weight: 400;

                    --text-label-lg: 15px;
                    --text-label-lg--line-height: 20px;
                    --text-label-lg--letter-spacing: 0.25px;
                    --text-label-lg--font-weight: 700;

                    --text-label-md: 13px;
                    --text-label-md--line-height: 16px;
                    --text-label-md--letter-spacing: 0.25px;
                    --text-label-md--font-weight: 600;

                    --text-label-sm: 11px;
                    --text-label-sm--line-height: 14px;
                    --text-label-sm--letter-spacing: 0.5px;
                    --text-label-sm--font-weight: 700;

                    --text-mono-md: 14px;
                    --text-mono-md--line-height: 20px;
                    --text-mono-md--letter-spacing: 0px;
                    --text-mono-md--font-weight: 700;

                    --radius-sm: 6px;
                    --radius-md: 16px;
                    --radius-lg: 20px;
                    --radius-xl: 24px;
                    --radius-3xl: 28px;
                    --radius-4xl: 32px;

                    --spacing-gutter-xs: 4px;
                    --spacing-gutter-sm: 8px;
                    --spacing-gutter-md: 16px;
                    --spacing-gutter-lg: 24px;
                    --spacing-gutter-xl: 32px;
                    --spacing-section: 48px;

                    --ease-state-change: cubic-bezier(0.2, 0, 0, 1);

                    /* Legacy compatibility tokens for admin CRUD subpages */
                    --color-surface-sage: #DEE0FF;
                    --color-surface-border: #CBD5E1;
                    --color-input-border: #171E00;
                    --color-ink: #0A1A60;
                    --color-ink-muted: #475569;
                    --color-accent-ink: #171E00;
                    --color-brand-primary: #0A1A60;
                    --color-brand-primary-mid: #1C2A6E;
                    --color-brand-primary-surface: #1C2A6E;
                    --color-brand-primary-dark: #071247;
                    --color-brand-primary-soft: #DEE0FF;
                    --color-brand-accent: #CCF348;
                    --color-brand-accent-hover: #DBFF68;
                    --color-brand-accent-text: #0A1A60;
                    --color-brand-accent-soft: #ECFCCB;
                    --color-brand-accent-border: #171E00;
                    --color-trend-up-bg: #DCFCE7;
                    --color-trend-up-text: #15803D;
                    --color-trend-down-bg: #FEE2E2;
                    --color-trend-down-text: #B91C1C;
                    --color-brand-amber-soft: #FEF9C3;
                    --color-brand-amber-text: #854D0E;
                }

                @utility duration-state-change {
                    transition-duration: 150ms;
                }

                @layer base {
                    a[href],
                    button:not(:disabled),
                    summary,
                    select:not(:disabled),
                    label[for],
                    [role="tab"] {
                        cursor: pointer;
                    }

                    button:disabled,
                    select:disabled,
                    input:disabled {
                        cursor: not-allowed;
                    }

                    a:focus-visible,
                    button:focus-visible,
                    input:focus-visible,
                    select:focus-visible,
                    textarea:focus-visible {
                        outline: 2px solid var(--color-neon-lime);
                        outline-offset: 2px;
                    }

                    @media (prefers-reduced-motion: reduce) {
                        *,
                        *::before,
                        *::after {
                            animation-duration: 0.01ms !important;
                            animation-iteration-count: 1 !important;
                            transition-duration: 0.01ms !important;
                            scroll-behavior: auto !important;
                        }
                    }
                }
            </style>
            <style>
                .material-symbols-outlined,
                .material-symbols-rounded,
                .material-symbols-sharp,
                .material-icons {
                    display: inline-block;
                    width: 1em;
                    height: 1em;
                    line-height: 1 !important;
                    box-sizing: content-box;
                    overflow: hidden;
                    white-space: nowrap;
                    direction: ltr;
                    vertical-align: middle;
                }

                .niskala-grid-bg {
                    background-color: #0A1A60;
                    background-image:
                        linear-gradient(to right, rgba(255, 255, 255, 0.06) 1px, transparent 1px),
                        linear-gradient(to bottom, rgba(255, 255, 255, 0.06) 1px, transparent 1px);
                    background-size: 48px 48px;
                }
            </style>
        @endif

        @stack('head')
    </head>
    <body class="min-h-screen bg-primary font-body text-on-primary antialiased selection:bg-neon-lime selection:text-on-neon-lime">
        @php
            $navItems = [
                [
                    'label' => 'Dashboard',
                    'route' => 'admin.dashboard',
                    'active' => request()->routeIs('admin.dashboard'),
                    'icon' => 'dashboard',
                ],
                [
                    'label' => 'Kelola Campaign',
                    'route' => 'admin.campaigns.index',
                    'active' => request()->routeIs('admin.campaigns.*'),
                    'icon' => 'campaign',
                ],
                [
                    'label' => 'Pantauan Bencana',
                    'route' => 'admin.disasters.index',
                    'active' => request()->routeIs('admin.disasters.*'),
                    'icon' => 'public',
                ],
                [
                    'label' => 'Data Donasi',
                    'route' => 'admin.donations.index',
                    'active' => request()->routeIs('admin.donations.*'),
                    'icon' => 'volunteer_activism',
                ],
                [
                    'label' => 'Laporan Keuangan',
                    'route' => 'admin.reports.index',
                    'active' => request()->routeIs('admin.reports.*'),
                    'icon' => 'receipt_long',
                ],
            ];
        @endphp

        <div class="niskala-grid-bg relative flex min-h-screen overflow-x-hidden print:block print:bg-white">
            {{-- Mobile Backdrop --}}
            <div
                id="admin-sidebar-backdrop"
                class="fixed inset-0 z-30 hidden bg-primary/80 backdrop-blur-sm lg:hidden print:hidden"
                aria-hidden="true"
            ></div>

            {{-- Persistent Web3 Glassmorphism Admin Sidebar --}}
            <aside
                id="admin-sidebar"
                aria-label="Sidebar navigasi admin"
                class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col justify-between border-r border-on-surface/20 bg-surface-glass/85 text-on-surface backdrop-blur-md transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:w-68 lg:translate-x-0 print:hidden"
            >
                <div class="flex flex-col gap-gutter-xl overflow-y-auto p-gutter-lg">
                    {{-- Brand Header --}}
                    <div class="flex items-center justify-between gap-gutter-sm">
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="inline-flex min-h-11 items-center gap-gutter-sm rounded-full border-2 border-ink-black bg-surface-card px-gutter-md py-2 text-on-surface-card transition-transform duration-state-change hover:-translate-y-0.5"
                        >
                            <span class="size-2.5 shrink-0 rounded-full border border-ink-black bg-neon-lime" aria-hidden="true"></span>
                            <span class="font-headline text-title-lg tracking-tight">Niskala</span>
                        </a>

                        <div class="flex items-center gap-gutter-xs">
                            <span class="rounded-full border border-ink-black bg-neon-lime px-2.5 py-1 font-mono text-label-sm uppercase text-on-neon-lime">
                                Admin
                            </span>

                            <button
                                type="button"
                                id="admin-sidebar-close"
                                aria-label="Tutup menu sidebar"
                                class="inline-flex size-11 items-center justify-center rounded-full border border-on-surface/30 text-on-surface transition-colors hover:bg-neon-lime hover:text-on-neon-lime lg:hidden"
                            >
                                <span class="material-symbols-outlined text-title-lg" aria-hidden="true">close</span>
                            </button>
                        </div>
                    </div>

                    {{-- Navigation Links --}}
                    <nav aria-label="Navigasi utama admin" class="flex flex-col gap-gutter-sm">
                        @foreach ($navItems as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($item['active']) aria-current="page" @endif
                                class="inline-flex min-h-11 items-center gap-gutter-sm rounded-full px-gutter-md py-2.5 font-headline text-label-lg transition-colors duration-state-change {{ $item['active'] ? 'border-2 border-ink-black bg-neon-lime text-on-neon-lime' : 'text-on-surface/85 hover:bg-primary/60 hover:text-neon-lime' }}"
                            >
                                <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">{{ $item['icon'] }}</span>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                {{-- Sidebar Footer: Public Site Link & Session Logout --}}
                <div class="flex flex-col gap-gutter-sm border-t border-on-surface/15 p-gutter-lg">
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex min-h-11 items-center gap-gutter-sm rounded-full border border-on-surface/25 bg-primary/50 px-gutter-md py-2 font-headline text-label-md text-on-surface transition-colors duration-state-change hover:border-neon-lime hover:text-neon-lime"
                    >
                        <span class="material-symbols-outlined text-title-md shrink-0" aria-hidden="true">open_in_new</span>
                        <span>Lihat Situs Publik</span>
                    </a>

                    <div class="flex items-center justify-between gap-gutter-sm rounded-xl border border-on-surface/20 bg-primary/60 p-3">
                        <div class="min-w-0">
                            <p class="truncate font-headline text-label-md text-on-surface">{{ auth()->user()?->name ?? 'Admin Niskala' }}</p>
                            <p class="truncate font-mono text-label-sm text-primary-80">{{ auth()->user()?->email }}</p>
                        </div>

                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button
                                type="submit"
                                aria-label="Logout"
                                class="inline-flex min-h-11 items-center justify-center gap-1 rounded-full border border-on-surface/35 px-3 py-2 font-headline text-label-md text-on-surface transition-colors duration-state-change hover:border-ink-black hover:bg-neon-lime hover:text-on-neon-lime"
                            >
                                <span class="material-symbols-outlined text-title-md" aria-hidden="true">logout</span>
                                <span class="text-xs">Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Main Content Shell --}}
            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-20 border-b border-on-surface/15 bg-surface-glass/75 backdrop-blur-md print:hidden">
                    <div class="flex items-center justify-between gap-gutter-md px-gutter-md py-3 sm:px-gutter-lg lg:px-gutter-xl">
                        <div class="flex min-w-0 items-center gap-gutter-sm">
                            <button
                                type="button"
                                id="admin-sidebar-toggle"
                                aria-label="Buka menu navigasi admin"
                                aria-expanded="false"
                                aria-controls="admin-sidebar"
                                class="inline-flex min-h-11 items-center gap-gutter-xs rounded-full border-2 border-on-primary bg-primary/70 px-3.5 py-2 font-headline text-label-md text-on-primary transition-colors hover:border-neon-lime hover:text-neon-lime lg:hidden"
                            >
                                <span class="material-symbols-outlined text-title-lg" aria-hidden="true">menu</span>
                                <span>Menu</span>
                            </button>

                            <div class="flex min-w-0 flex-col">
                                <span class="font-mono text-label-sm uppercase text-neon-lime">Panel Operasional Niskala</span>
                                <h1 class="truncate font-headline text-title-lg tracking-tight text-on-surface sm:text-headline-md">
                                    @yield('page_title', 'Dashboard Admin')
                                </h1>
                                @hasSection('page_subtitle')
                                    <p class="hidden truncate font-body text-body-md text-primary-80 sm:block">
                                        @yield('page_subtitle')
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-gutter-sm">
                            <span class="hidden rounded-full border border-on-surface/25 bg-primary/70 px-gutter-md py-2 font-mono text-label-sm uppercase text-on-surface md:inline-flex">
                                Midtrans &amp; Bencana Live
                            </span>
                            <span
                                class="flex size-10 shrink-0 items-center justify-center rounded-full border-2 border-ink-black bg-neon-lime font-mono text-label-md font-bold uppercase text-on-neon-lime"
                                aria-hidden="true"
                            >
                                {{ mb_substr(auth()->user()?->name ?? 'A', 0, 1) }}
                            </span>
                        </div>
                    </div>
                </header>

                <main class="flex-1 px-gutter-md py-gutter-lg sm:px-gutter-lg lg:px-gutter-xl lg:py-gutter-xl print:p-0">
                    @if (session('status'))
                        <div
                            role="status"
                            class="mb-gutter-lg rounded-xl border-2 border-ink-black bg-neon-lime px-gutter-md py-3 font-headline text-label-lg text-on-neon-lime print:hidden"
                        >
                            Info: {{ session('status') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div
                            role="alert"
                            class="mb-gutter-lg rounded-xl border-2 border-ink-black bg-surface-card px-gutter-md py-3 font-headline text-label-lg text-status-down print:hidden"
                        >
                            Perhatian: {{ session('error') }}
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>

        <script>
            (() => {
                const sidebar = document.getElementById('admin-sidebar');
                const backdrop = document.getElementById('admin-sidebar-backdrop');
                const openButton = document.getElementById('admin-sidebar-toggle');
                const closeButton = document.getElementById('admin-sidebar-close');

                if (! sidebar || ! backdrop || ! openButton) {
                    return;
                }

                const openSidebar = () => {
                    sidebar.classList.remove('-translate-x-full');
                    backdrop.classList.remove('hidden');
                    openButton.setAttribute('aria-expanded', 'true');
                };

                const closeSidebar = () => {
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.add('hidden');
                    openButton.setAttribute('aria-expanded', 'false');
                };

                openButton.addEventListener('click', openSidebar);
                closeButton?.addEventListener('click', closeSidebar);
                backdrop.addEventListener('click', closeSidebar);

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && ! backdrop.classList.contains('hidden')) {
                        closeSidebar();
                        openButton.focus();
                    }
                });
            })();
        </script>

        @stack('scripts')
    </body>
</html>
