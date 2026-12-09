<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk Panel Admin | {{ config('app.name', 'Niskala') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600;700&family=Space+Grotesk:wght@500;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
            <style type="text/tailwindcss">
                @theme {
                    --font-sans: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                    --font-display: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
                    --font-headline: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
                    --font-title: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                    --font-body: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                    --font-label: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                    --font-mono: 'Space Mono', ui-monospace, SFMono-Regular, Menlo, monospace;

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

                    --text-headline-md: 24px;
                    --text-headline-md--line-height: 30px;
                    --text-headline-md--letter-spacing: -0.25px;
                    --text-headline-md--font-weight: 700;

                    --text-title-lg: 20px;
                    --text-title-lg--line-height: 26px;
                    --text-title-lg--letter-spacing: 0px;
                    --text-title-lg--font-weight: 700;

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

                    --radius-sm: 6px;
                    --radius-md: 16px;

                    --spacing-gutter-xs: 4px;
                    --spacing-gutter-sm: 8px;
                    --spacing-gutter-md: 16px;
                    --spacing-gutter-lg: 24px;
                    --spacing-gutter-xl: 32px;
                    --spacing-section: 48px;

                    --ease-state-change: cubic-bezier(0.2, 0, 0, 1);
                }

                @utility duration-state-change {
                    transition-duration: 150ms;
                }

                @layer base {
                    a[href],
                    button:not(:disabled),
                    label[for],
                    input[type="checkbox"]:not(:disabled) {
                        cursor: pointer;
                    }

                    a:focus-visible,
                    button:focus-visible,
                    input:focus-visible {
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
    </head>
    <body class="bg-surface font-body text-on-surface antialiased selection:bg-neon-lime selection:text-on-neon-lime">
        <main class="niskala-grid-bg flex min-h-screen flex-col items-center justify-center gap-gutter-xl px-gutter-lg py-section">
            {{-- Centered High-Contrast White Neo-Brutalism Card --}}
            <section
                aria-labelledby="admin-login-heading"
                class="flex w-full max-w-md flex-col gap-gutter-lg rounded-md border-2 border-ink-black bg-surface-card p-gutter-xl text-on-surface-card shadow-[6px_6px_0px_0px_#CCF348]"
            >
                {{-- Card Header --}}
                <header class="flex flex-col items-start gap-gutter-md">
                    <div
                        class="flex size-12 select-none items-center justify-center rounded-md border-2 border-ink-black bg-primary font-headline text-headline-md text-on-primary"
                        aria-hidden="true"
                    >
                        N
                    </div>
                    <div class="flex flex-col gap-1">
                        <h1 id="admin-login-heading" class="font-headline text-headline-md leading-snug tracking-tight text-on-surface-card">
                            Masuk Panel Admin Niskala
                        </h1>
                        <p class="font-body text-body-md text-on-surface-card/75">
                            Akses khusus operator untuk verifikasi bencana dan laporan donasi.
                        </p>
                    </div>
                </header>

                @if (session('status'))
                    <div
                        role="status"
                        class="rounded-md border-2 border-ink-black bg-neon-lime/60 px-gutter-md py-2.5 font-headline text-label-md text-on-neon-lime"
                    >
                        Info: {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div
                        role="alert"
                        class="rounded-md border-2 border-[#DC2626] bg-red-50 px-gutter-md py-2.5 font-body text-body-md font-semibold text-[#DC2626]"
                    >
                        Perhatian: {{ $errors->first() }}
                    </div>
                @endif

                {{-- Login Form --}}
                <form
                    id="admin-login-form"
                    method="POST"
                    action="{{ route('admin.login.submit') }}"
                    class="flex flex-col gap-gutter-md"
                >
                    @csrf

                    {{-- Email Admin Input --}}
                    <div class="flex flex-col gap-gutter-sm">
                        <label for="admin-email" class="font-headline text-label-md text-on-surface-card">
                            Email Admin
                        </label>
                        <input
                            id="admin-email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="admin@niskala.id"
                            class="min-h-12 w-full rounded-md border-2 border-ink-black bg-surface-card px-gutter-md py-3 font-body text-body-lg text-on-surface-card shadow-[4px_4px_0px_0px_#171E00] transition-colors duration-state-change placeholder:text-on-surface-card/45 focus:border-ink-black focus:bg-surface-muted/40 focus:outline-none focus:ring-0"
                        >
                        @error('email')
                            <p class="font-body text-body-md font-semibold text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Kata Sandi Input --}}
                    <div class="flex flex-col gap-gutter-sm">
                        <label for="admin-password" class="font-headline text-label-md text-on-surface-card">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input
                                id="admin-password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="min-h-12 w-full rounded-md border-2 border-ink-black bg-surface-card py-3 pl-gutter-md pr-12 font-body text-body-lg text-on-surface-card shadow-[4px_4px_0px_0px_#171E00] transition-colors duration-state-change placeholder:text-on-surface-card/45 focus:border-ink-black focus:bg-surface-muted/40 focus:outline-none focus:ring-0"
                            >
                            <button
                                id="toggle-password"
                                type="button"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                class="absolute right-2 top-1/2 flex size-9 -translate-y-1/2 items-center justify-center rounded-sm text-on-surface-card transition-colors duration-state-change hover:bg-neon-lime hover:text-on-neon-lime"
                            >
                                <span class="material-symbols-outlined text-title-lg" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                        @error('password')
                            <p class="font-body text-body-md font-semibold text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Remember Me Checkbox --}}
                    <label for="admin-remember" class="inline-flex min-h-11 items-center gap-2.5 font-body text-body-md font-semibold text-on-surface-card/85">
                        <input
                            id="admin-remember"
                            name="remember"
                            type="checkbox"
                            value="1"
                            @checked(old('remember'))
                            class="size-4 rounded-sm border-2 border-ink-black text-primary accent-primary focus:ring-2 focus:ring-neon-lime"
                        >
                        <span>Ingat sesi login pada perangkat ini</span>
                    </label>

                    {{-- Neon Lime CTA Button --}}
                    <button
                        type="submit"
                        class="mt-gutter-xs min-h-12 w-full rounded-md border-2 border-ink-black bg-neon-lime px-gutter-lg py-3.5 font-headline text-label-lg text-on-neon-lime shadow-[4px_4px_0px_0px_#171E00] transition-transform duration-state-change hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0px_0px_#171E00] active:translate-x-[4px] active:translate-y-[4px] active:shadow-none"
                    >
                        <span>Masuk ke Dashboard</span>
                    </button>

                    {{-- Inline Submit Feedback --}}
                    <p
                        id="login-feedback"
                        class="hidden rounded-md border-2 border-ink-black bg-neon-lime/50 px-gutter-md py-2.5 text-center font-headline text-label-md text-on-neon-lime"
                    >
                        Memverifikasi kredensial admin...
                    </p>
                </form>
            </section>

            {{-- Retro Underlined Footer Links Outside/Below Card --}}
            <footer class="flex flex-col items-center gap-gutter-sm text-center font-headline text-label-md text-on-surface">
                <p class="font-body text-body-md text-primary-80">
                    Ingin berdonasi? Pengunjung tidak perlu login, langsung kunjungi
                    <a
                        href="{{ route('campaigns.index') }}"
                        class="font-headline text-neon-lime underline decoration-2 underline-offset-4 transition-colors duration-state-change hover:text-secondary-95"
                    >
                        Campaign Donasi
                    </a>.
                </p>
                <a
                    href="{{ route('home') }}"
                    class="inline-flex min-h-11 items-center rounded-sm px-2 py-1 underline decoration-2 underline-offset-4 transition-colors duration-state-change hover:text-neon-lime"
                >
                    &larr; Kembali ke Beranda Niskala
                </a>
            </footer>
        </main>

        <script>
            (() => {
                const toggleBtn = document.getElementById('toggle-password');
                const passwordInput = document.getElementById('admin-password');
                const form = document.getElementById('admin-login-form');
                const feedback = document.getElementById('login-feedback');

                if (toggleBtn && passwordInput) {
                    toggleBtn.addEventListener('click', () => {
                        const isPassword = passwordInput.getAttribute('type') === 'password';
                        passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                        toggleBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                        toggleBtn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

                        const icon = toggleBtn.querySelector('.material-symbols-outlined');
                        if (icon) {
                            icon.textContent = isPassword ? 'visibility_off' : 'visibility';
                        }
                    });
                }

                if (form && feedback) {
                    form.addEventListener('submit', () => {
                        feedback.classList.remove('hidden');
                    });
                }
            })();
        </script>
    </body>
</html>
