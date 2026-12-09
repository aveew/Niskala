@extends('layouts.app')

@section('title', config('app.name', 'Niskala') . ' | Bantu Sesama Hari Ini')

@section('content')
    <div id="beranda" class="mx-auto flex w-full max-w-7xl flex-col justify-between gap-section px-gutter-lg pb-gutter-xl pt-gutter-lg md:px-gutter-xl">
        {{-- Hero Section --}}
        <section aria-label="Sorotan Utama" class="relative flex flex-col items-center justify-center pb-gutter-md pt-gutter-md md:pt-gutter-lg">
            {{-- Retro Circular Sticker (Top Left) --}}
            <div class="pointer-events-none absolute left-4 top-2 z-20 hidden -rotate-12 select-none items-center justify-center lg:flex" aria-hidden="true">
                <div class="flex size-28 flex-col items-center justify-center rounded-full border-2 border-ink-black bg-neon-lime p-gutter-sm text-center shadow-sm">
                    <span class="font-mono text-label-sm uppercase leading-tight text-ink-black">RESPON</span>
                    <span class="my-0.5 font-headline text-title-lg leading-none text-ink-black">24/7</span>
                    <span class="font-mono text-label-sm uppercase leading-tight text-ink-black">DARURAT</span>
                </div>
            </div>

            {{-- Hand-drawn Black Doodle Arrow with White Sticker Backing pointing from Retro Sticker to Glass Card --}}
            <div class="pointer-events-none absolute left-32 top-14 z-20 hidden lg:block" aria-hidden="true">
                <svg width="88" height="56" viewBox="0 0 88 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 12C24 4 48 8 76 34" stroke="#FFFFFF" stroke-width="7" stroke-linecap="round"></path>
                    <path d="M63 36L78 36L75 21" stroke="#FFFFFF" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"></path>
                    <path d="M6 12C24 4 48 8 76 34" stroke="#171E00" stroke-width="3.5" stroke-linecap="round"></path>
                    <path d="M63 36L78 36L75 21" stroke="#171E00" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </div>

            {{-- 2 Floating Glassmorphism Stat Cards Above Hero Text (Dynamic Controller Data) --}}
            <div class="z-10 mb-gutter-xl grid w-full max-w-3xl grid-cols-1 gap-gutter-lg sm:grid-cols-2">
                {{-- Floating Card 1: Real-Time Active Disasters (Last 7 Days) --}}
                <a
                    href="{{ route('disasters.index') }}"
                    class="flex -rotate-1 items-center gap-gutter-md rounded-xl border border-on-surface/25 bg-surface-glass/65 px-gutter-lg py-gutter-md text-on-surface-glass backdrop-blur-md transition-transform duration-state-change ease-state-change hover:rotate-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neon-lime"
                >
                    <div class="flex size-12 shrink-0 items-center justify-center rounded-full border border-ink-black bg-neon-lime text-on-neon-lime">
                        <span class="material-symbols-outlined text-headline-md" aria-hidden="true">emergency_heat</span>
                    </div>
                    <div class="flex flex-col">
                        <p class="font-headline text-headline-md leading-tight tabular-nums text-on-surface-glass">
                            {{ $recentDisasterCount }} Bencana Aktif
                        </p>
                        <p class="mt-0.5 font-mono text-label-sm uppercase text-neon-lime">
                            Pantauan Real-Time
                        </p>
                    </div>
                </a>

                {{-- Floating Card 2: Real-Time Active Donation Campaigns --}}
                <a
                    href="{{ route('campaigns.index') }}"
                    class="flex rotate-1 items-center gap-gutter-md rounded-xl border border-on-surface/25 bg-surface-glass/65 px-gutter-lg py-gutter-md text-on-surface-glass backdrop-blur-md transition-transform duration-state-change ease-state-change hover:rotate-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neon-lime"
                >
                    <div class="flex size-12 shrink-0 items-center justify-center rounded-full border border-ink-black bg-surface-card text-on-surface-card">
                        <span class="material-symbols-outlined text-headline-md" aria-hidden="true">volunteer_activism</span>
                    </div>
                    <div class="flex flex-col">
                        <p class="font-headline text-headline-md leading-tight tabular-nums text-on-surface-glass">
                            {{ $activeCampaignCount }} Campaign Donasi
                        </p>
                        <p class="mt-0.5 font-mono text-label-sm uppercase text-primary-80">
                            Terverifikasi Niskala
                        </p>
                    </div>
                </a>
            </div>

            {{-- Giant Stacked Center Hero Headline --}}
            <div class="relative flex w-full flex-col items-center text-center">
                <h1 class="flex flex-col items-center text-balance font-display text-display-xl-mobile uppercase tracking-tight text-on-surface md:text-display-xl">
                    <span class="block">BANTU</span>
                    <span class="block">SESAMA</span>
                    <span class="mt-gutter-xs inline-block rounded-xl border-2 border-ink-black bg-neon-lime px-gutter-lg py-1 text-on-neon-lime">
                        HARI INI
                    </span>
                </h1>

                {{-- Retro Circular Sticker (Bottom Right of Hero) --}}
                <div class="pointer-events-none absolute bottom-2 right-6 z-20 hidden rotate-12 select-none items-center justify-center lg:flex" aria-hidden="true">
                    <div class="flex size-28 flex-col items-center justify-center rounded-full border-2 border-ink-black bg-surface-card p-gutter-sm text-center">
                        <span class="font-mono text-label-sm uppercase leading-tight text-ink-black">100%</span>
                        <span class="my-0.5 font-headline text-title-lg leading-none text-ink-black">DIRECT</span>
                        <span class="font-mono text-label-sm uppercase leading-tight text-ink-black">TANPA LOGIN</span>
                    </div>
                </div>

                {{-- Hand-drawn Black Doodle Arrow pointing down toward Cara Kerja --}}
                <div class="pointer-events-none absolute -bottom-10 right-36 z-20 hidden lg:block" aria-hidden="true">
                    <svg width="72" height="72" viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M58 8C42 20 34 38 36 60" stroke="#FFFFFF" stroke-width="7" stroke-linecap="round"></path>
                        <path d="M25 50L36 62L47 50" stroke="#FFFFFF" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"></path>
                        <path d="M58 8C42 20 34 38 36 60" stroke="#171E00" stroke-width="3.5" stroke-linecap="round"></path>
                        <path d="M25 50L36 62L47 50" stroke="#171E00" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </div>
            </div>
        </section>

        {{-- Bottom Section: Cara Kerja Niskala (3 Horizontal Pure White Cards with rounded-4xl & Neon Lime Capsule CTAs) --}}
        <section aria-label="Cara Kerja Niskala" class="w-full pt-gutter-md">
            <div class="grid grid-cols-1 items-stretch gap-gutter-lg md:grid-cols-3">
                {{-- Card 1: Pantau Bencana Real-time --}}
                <article class="flex h-full flex-col justify-between gap-gutter-lg rounded-4xl border-2 border-ink-black bg-surface-card p-gutter-xl text-on-surface-card">
                    <div class="flex flex-col gap-gutter-sm">
                        <div class="flex items-center justify-between gap-gutter-sm">
                            <span class="rounded-full bg-surface-muted px-3 py-1 font-mono text-label-sm uppercase text-primary">
                                Pantau
                            </span>
                            <span class="material-symbols-outlined text-headline-md text-primary" aria-hidden="true">radar</span>
                        </div>
                        <h2 class="mt-gutter-xs text-balance font-headline text-headline-md text-on-surface-card">
                            Pantau Bencana Real-time
                        </h2>
                    </div>

                    <div>
                        <p class="text-pretty font-body text-body-md text-on-surface-card/80">
                            Lacak titik lokasi bencana aktif, status darurat, dan kebutuhan logistik mendesak secara langsung.
                        </p>
                    </div>

                    <div>
                        <a
                            href="{{ route('disasters.index') }}"
                            class="inline-flex min-h-12 w-full items-center justify-between gap-gutter-md rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-3.5 font-headline text-label-lg text-on-neon-lime transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        >
                            <span>Buka Peta Bencana</span>
                            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_forward</span>
                        </a>
                    </div>
                </article>

                {{-- Card 2: Pilih Campaign --}}
                <article class="flex h-full flex-col justify-between gap-gutter-lg rounded-4xl border-2 border-ink-black bg-surface-card p-gutter-xl text-on-surface-card">
                    <div class="flex flex-col gap-gutter-sm">
                        <div class="flex items-center justify-between gap-gutter-sm">
                            <span class="rounded-full bg-surface-muted px-3 py-1 font-mono text-label-sm uppercase text-primary">
                                Pilih
                            </span>
                            <span class="material-symbols-outlined text-headline-md text-primary" aria-hidden="true">campaign</span>
                        </div>
                        <h2 class="mt-gutter-xs text-balance font-headline text-headline-md text-on-surface-card">
                            Pilih Campaign
                        </h2>
                    </div>

                    <div>
                        <p class="text-pretty font-body text-body-md text-on-surface-card/80">
                            Telusuri penggalangan dana terverifikasi dan lihat transparansi penyaluran dana tiap posko.
                        </p>
                    </div>

                    <div>
                        <a
                            href="{{ route('campaigns.index') }}"
                            class="inline-flex min-h-12 w-full items-center justify-between gap-gutter-md rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-3.5 font-headline text-label-lg text-on-neon-lime transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        >
                            <span>Lihat Campaign</span>
                            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_forward</span>
                        </a>
                    </div>
                </article>

                {{-- Card 3: Donasi Cepat Tanpa Login (via Gmail) --}}
                <article class="relative flex h-full flex-col justify-between gap-gutter-lg rounded-4xl border-2 border-ink-black bg-surface-card p-gutter-xl text-on-surface-card">
                    <div class="flex flex-col gap-gutter-sm">
                        <div class="flex items-center justify-between gap-gutter-sm">
                            <span class="rounded-full bg-surface-muted px-3 py-1 font-mono text-label-sm uppercase text-primary">
                                Salurkan
                            </span>
                            {{-- Hand-drawn Black Doodle Arrow inside white card pointing to CTA --}}
                            <svg class="shrink-0" width="44" height="28" viewBox="0 0 44 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M4 6C16 4 28 10 35 22" stroke="#171E00" stroke-width="2.5" stroke-linecap="round"></path>
                                <path d="M27 21L36 23L38 14" stroke="#171E00" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </div>
                        <h2 class="mt-gutter-xs text-balance font-headline text-headline-md text-on-surface-card">
                            Donasi Cepat Tanpa Login (via Gmail)
                        </h2>
                    </div>

                    <div>
                        <p class="text-pretty font-body text-body-md text-on-surface-card/80">
                            Kirim bantuan instan dalam hitungan detik cukup dengan verifikasi alamat Gmail Anda.
                        </p>
                    </div>

                    <div>
                        <a
                            href="{{ route('campaigns.index') }}"
                            class="inline-flex min-h-12 w-full items-center justify-between gap-gutter-md rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-3.5 font-headline text-label-lg text-on-neon-lime transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        >
                            <span>Donasi via Gmail</span>
                            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_forward</span>
                        </a>
                    </div>
                </article>
            </div>
        </section>
    </div>
@endsection
