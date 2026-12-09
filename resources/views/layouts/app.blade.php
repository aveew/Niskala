<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Niskala') . ' | Pantauan Bencana & Donasi')</title>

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
                    --color-surface: #0A1A60;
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

                    --text-display-xl: 88px;
                    --text-display-xl--line-height: 84px;
                    --text-display-xl--letter-spacing: -2.5px;
                    --text-display-xl--font-weight: 700;

                    --text-display-xl-mobile: 32px;
                    --text-display-xl-mobile--line-height: 36px;
                    --text-display-xl-mobile--letter-spacing: -0.75px;
                    --text-display-xl-mobile--font-weight: 700;

                    --text-display-lg: 56px;
                    --text-display-lg--line-height: 60px;
                    --text-display-lg--letter-spacing: -1.5px;
                    --text-display-lg--font-weight: 700;

                    --text-display-lg-mobile: 30px;
                    --text-display-lg-mobile--line-height: 34px;
                    --text-display-lg-mobile--letter-spacing: -0.5px;
                    --text-display-lg-mobile--font-weight: 700;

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
                    --spacing-page-margin: 32px;

                    --ease-state-change: cubic-bezier(0.2, 0, 0, 1);
                    --ease-surface-enter: cubic-bezier(0.2, 0, 0, 1);

                    /* Legacy compatibility tokens for un-migrated pages */
                    --color-surface-sage: #E5ECE8;
                    --color-surface-border: #DCD5C9;
                    --color-input-border: #847B70;
                    --color-ink: #1E293B;
                    --color-ink-muted: #475569;
                    --color-accent-ink: #140E0A;
                    --color-brand-primary: #14453D;
                    --color-brand-primary-mid: #235E54;
                    --color-brand-primary-surface: #1A4F46;
                    --color-brand-primary-dark: #0E332D;
                    --color-brand-primary-soft: #DCE7E2;
                    --color-brand-accent: #D95D24;
                    --color-brand-accent-hover: #E26B34;
                    --color-brand-accent-text: #9E3C10;
                    --color-brand-accent-soft: #F5E6DC;
                    --color-brand-accent-border: #E5C1AA;
                }

                @utility duration-state-change {
                    transition-duration: 150ms;
                }

                @utility duration-surface-enter {
                    transition-duration: 280ms;
                }

                @layer base {
                    a[href],
                    button:not(:disabled),
                    summary,
                    select:not(:disabled),
                    label[for],
                    [role="button"],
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
                    textarea:focus-visible,
                    [tabindex]:focus-visible {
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
    <body class="bg-surface font-body text-on-surface antialiased selection:bg-neon-lime selection:text-on-neon-lime">
        <div class="niskala-grid-bg relative flex min-h-screen flex-col justify-between overflow-x-hidden">
            @auth
                @if (auth()->user()->is_admin)
                    {{-- Admin Quick-Return Top Bar (Web3 High-Contrast Glass + Neon Lime CTA) --}}
                    <div
                        role="region"
                        aria-label="Navigasi cepat admin"
                        data-admin-topbar
                        class="no-print print:hidden border-b-2 border-ink-black bg-surface-glass/95 text-on-surface backdrop-blur-md"
                    >
                        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-gutter-md gap-y-gutter-sm px-gutter-lg py-2 md:px-gutter-xl">
                            <p class="inline-flex items-center gap-gutter-sm font-label text-label-md text-on-surface">
                                <span class="size-2.5 shrink-0 rounded-full border border-ink-black bg-neon-lime" aria-hidden="true"></span>
                                <span>Anda sedang melihat situs publik sebagai Admin</span>
                            </p>
                            <a
                                href="{{ route('admin.dashboard') }}"
                                class="inline-flex min-h-11 items-center gap-gutter-sm rounded-full border-2 border-ink-black bg-neon-lime px-gutter-md py-2 font-headline text-label-md text-on-neon-lime transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-on-primary"
                            >
                                <span>Kembali ke Dashboard &rarr;</span>
                            </a>
                        </div>
                    </div>
                @endif
            @endauth

            {{-- Floating Transparent Web3 / Neo-Brutalism Navbar --}}
            <header class="no-print print:hidden sticky top-0 z-30 w-full">
                <nav aria-label="Navigasi Utama" class="mx-auto flex max-w-7xl items-center justify-between gap-gutter-md px-gutter-lg py-gutter-lg md:px-gutter-xl">
                    {{-- Left: White Pill Logo --}}
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex min-h-11 items-center gap-gutter-sm rounded-full border-2 border-ink-black bg-surface-card px-gutter-lg py-2.5 text-on-surface-card transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neon-lime"
                    >
                        <span class="size-2.5 shrink-0 rounded-full border border-ink-black bg-neon-lime" aria-hidden="true"></span>
                        <span class="font-headline text-title-lg tracking-tight">Niskala</span>
                    </a>

                    {{-- Center: Glassmorphism Pill Menu Links --}}
                    <div class="hidden items-center gap-gutter-xl rounded-full border border-on-surface/20 bg-surface-glass/70 px-gutter-xl py-1 backdrop-blur-md md:flex">
                        <a
                            href="{{ route('home') }}"
                            @if (request()->routeIs('home')) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center font-headline text-label-lg transition-colors duration-state-change {{ request()->routeIs('home') ? 'text-neon-lime' : 'text-on-surface/85 hover:text-neon-lime' }}"
                        >
                            Beranda
                        </a>
                        <a
                            href="{{ route('disasters.index') }}"
                            @if (request()->routeIs('disasters.*')) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center font-headline text-label-lg transition-colors duration-state-change {{ request()->routeIs('disasters.*') ? 'text-neon-lime' : 'text-on-surface/85 hover:text-neon-lime' }}"
                        >
                            Peta Bencana
                        </a>
                        <a
                            href="{{ route('campaigns.index') }}"
                            @if (request()->routeIs('campaigns.*')) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center font-headline text-label-lg transition-colors duration-state-change {{ request()->routeIs('campaigns.*') ? 'text-neon-lime' : 'text-on-surface/85 hover:text-neon-lime' }}"
                        >
                            Campaign
                        </a>
                    </div>

                    {{-- Right: White Outline Login Admin Button + Mobile Toggle --}}
                    <div class="flex items-center gap-gutter-sm">
                        <a
                            href="{{ route('admin.login') }}"
                            class="hidden min-h-11 items-center justify-center gap-gutter-sm rounded-full border-2 border-on-primary px-gutter-lg py-2.5 font-headline text-label-lg text-on-primary transition-colors duration-state-change hover:bg-on-primary hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neon-lime sm:inline-flex"
                        >
                            <span>Login Admin</span>
                        </a>

                        <button
                            type="button"
                            id="mobile-menu-toggle"
                            aria-label="Buka menu navigasi"
                            aria-expanded="false"
                            aria-controls="mobile-menu"
                            class="inline-flex size-11 items-center justify-center rounded-full border-2 border-on-primary bg-surface-glass/75 text-on-primary backdrop-blur-md transition-colors duration-state-change hover:border-neon-lime hover:text-neon-lime md:hidden"
                        >
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                    </div>
                </nav>

                {{-- Mobile Glassmorphism Navigation Drawer --}}
                <nav
                    id="mobile-menu"
                    class="mx-gutter-lg mb-gutter-md hidden rounded-xl border border-on-surface/20 bg-surface-glass/95 p-gutter-md backdrop-blur-md md:hidden"
                    aria-label="Navigasi mobile"
                >
                    <div class="flex flex-col gap-gutter-xs">
                        <a
                            href="{{ route('home') }}"
                            @if (request()->routeIs('home')) aria-current="page" @endif
                            class="flex min-h-11 items-center rounded-lg px-gutter-md py-2.5 font-headline text-label-lg transition-colors duration-state-change {{ request()->routeIs('home') ? 'bg-neon-lime text-on-neon-lime' : 'text-on-surface hover:bg-primary/60 hover:text-neon-lime' }}"
                        >
                            Beranda
                        </a>
                        <a
                            href="{{ route('disasters.index') }}"
                            @if (request()->routeIs('disasters.*')) aria-current="page" @endif
                            class="flex min-h-11 items-center rounded-lg px-gutter-md py-2.5 font-headline text-label-lg transition-colors duration-state-change {{ request()->routeIs('disasters.*') ? 'bg-neon-lime text-on-neon-lime' : 'text-on-surface hover:bg-primary/60 hover:text-neon-lime' }}"
                        >
                            Peta Bencana
                        </a>
                        <a
                            href="{{ route('campaigns.index') }}"
                            @if (request()->routeIs('campaigns.*')) aria-current="page" @endif
                            class="flex min-h-11 items-center rounded-lg px-gutter-md py-2.5 font-headline text-label-lg transition-colors duration-state-change {{ request()->routeIs('campaigns.*') ? 'bg-neon-lime text-on-neon-lime' : 'text-on-surface hover:bg-primary/60 hover:text-neon-lime' }}"
                        >
                            Campaign
                        </a>
                        <a
                            href="{{ route('admin.login') }}"
                            class="mt-gutter-sm flex min-h-11 items-center justify-center rounded-full border-2 border-on-primary px-gutter-lg py-2.5 font-headline text-label-lg text-on-primary transition-colors duration-state-change hover:bg-on-primary hover:text-primary sm:hidden"
                        >
                            Login Admin
                        </a>
                    </div>
                </nav>
            </header>

            {{-- Page Content --}}
            <main class="flex-1">
                @yield('content')
            </main>

            {{-- Web3 / Neo-Brutalism High-Contrast Footer --}}
            <footer class="no-print print:hidden border-t border-outline-subtle bg-surface-glass/60 backdrop-blur-md">
                <div class="mx-auto flex max-w-7xl flex-col gap-gutter-lg px-gutter-lg py-gutter-xl sm:flex-row sm:items-center sm:justify-between md:px-gutter-xl">
                    <div class="flex flex-col gap-gutter-sm">
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex w-fit items-center gap-gutter-sm rounded-full border-2 border-ink-black bg-surface-card px-gutter-md py-1.5 text-on-surface-card transition-transform duration-state-change hover:-translate-y-0.5"
                        >
                            <span class="size-2 shrink-0 rounded-full border border-ink-black bg-neon-lime" aria-hidden="true"></span>
                            <span class="font-headline text-label-lg tracking-tight">Niskala</span>
                        </a>
                        <p class="max-w-md font-body text-body-md text-primary-80">
                            Pemantauan bencana PetaBencana.id &amp; GDACS serta donasi kemanusiaan terbuka tanpa login.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-gutter-lg gap-y-gutter-sm">
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex min-h-11 items-center font-headline text-label-md text-on-surface/85 transition-colors duration-state-change hover:text-neon-lime"
                        >
                            Beranda
                        </a>
                        <a
                            href="{{ route('disasters.index') }}"
                            class="inline-flex min-h-11 items-center font-headline text-label-md text-on-surface/85 transition-colors duration-state-change hover:text-neon-lime"
                        >
                            Peta Bencana
                        </a>
                        <a
                            href="{{ route('campaigns.index') }}"
                            class="inline-flex min-h-11 items-center font-headline text-label-md text-on-surface/85 transition-colors duration-state-change hover:text-neon-lime"
                        >
                            Campaign
                        </a>
                        <a
                            href="{{ route('admin.login') }}"
                            class="inline-flex min-h-11 items-center font-headline text-label-md text-neon-lime underline-offset-4 transition-colors duration-state-change hover:text-secondary-95 hover:underline"
                        >
                            Login Admin
                        </a>
                        <span class="font-mono text-label-sm uppercase text-primary-70">
                            &copy; {{ date('Y') }} Niskala
                        </span>
                    </div>
                </div>
            </footer>
        </div>

        <script>
            (() => {
                const toggleButton = document.getElementById('mobile-menu-toggle');
                const mobileMenu = document.getElementById('mobile-menu');

                if (! toggleButton || ! mobileMenu) {
                    return;
                }

                const closeMenu = () => {
                    mobileMenu.classList.add('hidden');
                    toggleButton.setAttribute('aria-expanded', 'false');
                };

                toggleButton.addEventListener('click', () => {
                    const isHidden = mobileMenu.classList.toggle('hidden');
                    toggleButton.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && ! mobileMenu.classList.contains('hidden')) {
                        closeMenu();
                        toggleButton.focus();
                    }
                });
            })();
        </script>

        @stack('scripts')
    </body>
</html>
