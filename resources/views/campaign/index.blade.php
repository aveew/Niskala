@extends('layouts.app')

@section('title', 'Campaign Donasi | ' . config('app.name', 'Niskala'))

@section('content')
    @php
        $hasActiveFilters = $search !== '' || $status !== \App\Models\Campaign::STATUS_ACTIVE;
        $statusLabels = [
            \App\Models\Campaign::STATUS_ACTIVE => 'Aktif',
            \App\Models\Campaign::STATUS_COMPLETED => 'Selesai',
            'all' => 'Semua',
        ];
        $statusFilters = [
            [
                'key' => \App\Models\Campaign::STATUS_ACTIVE,
                'label' => 'Aktif',
                'count' => $activeCampaignCount,
                'url' => route('campaigns.index', array_filter([
                    'q' => $search !== '' ? $search : null,
                ])),
            ],
            [
                'key' => \App\Models\Campaign::STATUS_COMPLETED,
                'label' => 'Selesai',
                'count' => $completedCampaignCount,
                'url' => route('campaigns.index', array_filter([
                    'status' => \App\Models\Campaign::STATUS_COMPLETED,
                    'q' => $search !== '' ? $search : null,
                ])),
            ],
            [
                'key' => 'all',
                'label' => 'Semua',
                'count' => $totalPublicCampaignCount,
                'url' => route('campaigns.index', array_filter([
                    'status' => 'all',
                    'q' => $search !== '' ? $search : null,
                ])),
            ],
        ];
    @endphp

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-gutter-xl px-gutter-lg pb-section pt-gutter-sm md:px-gutter-xl">
        {{-- Header Band: Stacked Web3 Display Headline + Floating Glass Stat Card --}}
        <section aria-labelledby="campaigns-page-heading" class="flex flex-col justify-between gap-gutter-lg lg:flex-row lg:items-end">
            <div class="flex flex-col gap-gutter-sm">
                <h1 id="campaigns-page-heading" class="flex flex-col items-start font-display text-display-lg-mobile uppercase leading-none tracking-tight text-on-surface md:text-display-lg">
                    <span class="block">CAMPAIGN DONASI</span>
                    <span class="mt-gutter-xs inline-block rounded-xl border-2 border-ink-black bg-neon-lime px-gutter-md py-1 text-on-neon-lime">
                        KEMANUSIAAN
                    </span>
                </h1>
                <p class="max-w-2xl font-body text-body-md text-primary-80">
                    Pilih program tanggap darurat untuk melihat rincian kebutuhan dana, riwayat donatur terverifikasi, dan berdonasi cepat via Midtrans Snap tanpa login.
                </p>
            </div>

            <div class="inline-flex w-fit items-center gap-gutter-md rounded-xl border border-on-surface/25 bg-surface-glass/65 px-gutter-lg py-gutter-md text-on-surface-glass backdrop-blur-md">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full border border-ink-black bg-neon-lime text-on-neon-lime" aria-hidden="true">
                    <span class="material-symbols-outlined text-headline-md">volunteer_activism</span>
                </span>
                <div class="flex flex-col">
                    <span class="font-headline text-headline-md leading-tight tabular-nums text-on-surface-glass">
                        {{ $activeCampaignCount }} Campaign Aktif
                    </span>
                    <span class="mt-0.5 font-mono text-label-sm uppercase text-primary-80">
                        @if ($completedCampaignCount > 0)
                            {{ $completedCampaignCount }} selesai terdata
                        @else
                            Siap menerima donasi
                        @endif
                    </span>
                </div>
            </div>
        </section>

        {{-- Filter & Search Glass Panel --}}
        <section aria-label="Filter dan pencarian campaign donasi" class="rounded-4xl border border-on-surface/25 bg-surface-glass/65 p-gutter-lg backdrop-blur-md">
            <div class="flex flex-col gap-gutter-lg lg:flex-row lg:items-end lg:justify-between">
                <div class="flex flex-col gap-gutter-sm">
                    <span class="font-mono text-label-sm uppercase text-primary-80">Status Campaign</span>
                    <nav aria-label="Filter status campaign" class="flex flex-wrap items-center gap-gutter-sm">
                        @foreach ($statusFilters as $filter)
                            @php
                                $isCurrentStatus = $status === $filter['key'];
                            @endphp
                            <a
                                href="{{ $filter['url'] }}"
                                @if ($isCurrentStatus) aria-current="page" @endif
                                class="inline-flex min-h-11 items-center gap-gutter-xs rounded-full border-2 border-ink-black px-gutter-lg py-2 font-headline text-label-md transition-colors duration-state-change {{ $isCurrentStatus ? 'bg-neon-lime text-on-neon-lime' : 'bg-surface-card text-on-surface-card hover:bg-neon-lime hover:text-on-neon-lime' }}"
                            >
                                <span>{{ $filter['label'] }}</span>
                                <span class="font-mono text-label-sm tabular-nums">({{ $filter['count'] }})</span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                <form
                    method="GET"
                    action="{{ route('campaigns.index') }}"
                    role="search"
                    aria-label="Pencarian campaign donasi"
                    class="flex w-full flex-col gap-gutter-sm sm:flex-row sm:items-end lg:w-auto"
                >
                    @if ($status !== \App\Models\Campaign::STATUS_ACTIVE)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif

                    <div class="flex flex-1 flex-col gap-gutter-xs lg:flex-none">
                        <label for="campaign-search" class="font-mono text-label-sm uppercase text-primary-80">
                            Cari Campaign
                        </label>
                        <input
                            id="campaign-search"
                            name="q"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Cari judul atau wilayah bencana..."
                            class="min-h-11 w-full rounded-full border-2 border-ink-black bg-surface-card px-gutter-md py-2.5 font-body text-body-md text-on-surface-card placeholder:text-on-surface-card/55 focus:outline-none focus:ring-2 focus:ring-neon-lime sm:w-64 lg:w-72"
                        >
                    </div>

                    <div class="flex items-center gap-gutter-sm">
                        <button
                            type="submit"
                            class="inline-flex min-h-11 flex-1 items-center justify-center rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-2.5 font-headline text-label-md text-on-neon-lime transition-colors duration-state-change hover:bg-secondary-95 sm:flex-none"
                        >
                            Cari
                        </button>

                        @if ($hasActiveFilters)
                            <a
                                href="{{ route('campaigns.index') }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full border-2 border-on-primary px-gutter-md py-2.5 font-headline text-label-md text-on-primary transition-colors duration-state-change hover:bg-on-primary hover:text-primary"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($hasActiveFilters)
                <div class="mt-gutter-md flex flex-wrap items-center justify-between gap-gutter-sm border-t border-on-surface/15 pt-gutter-sm font-body text-body-md text-primary-80">
                    <p>
                        Menampilkan <span class="font-mono font-bold tabular-nums text-neon-lime">{{ $campaigns->count() }}</span> campaign
                        dengan status <span class="font-semibold text-on-surface">{{ $statusLabels[$status] ?? 'Aktif' }}</span>@if ($search !== '') untuk kata kunci <span class="font-semibold text-on-surface">"{{ $search }}"</span>@endif.
                    </p>
                    <a href="{{ route('campaigns.index') }}" class="font-headline text-label-md text-neon-lime underline-offset-4 hover:underline">
                        Tampilkan semua campaign aktif
                    </a>
                </div>
            @endif
        </section>

        {{-- Campaign Cards Grid --}}
        <section aria-label="Daftar campaign donasi">
            @if ($campaigns->isEmpty())
                <div class="rounded-4xl border-2 border-dashed border-on-surface/35 bg-surface-glass/60 p-gutter-xl text-center backdrop-blur-md">
                    @if ($hasActiveFilters)
                        <p class="font-headline text-title-lg text-on-surface">Tidak ada campaign yang cocok dengan filter Anda.</p>
                        <p class="mt-2 font-body text-body-md text-primary-80">
                            Coba ubah kata kunci pencarian atau kembali ke daftar campaign aktif.
                        </p>
                        <div class="mt-gutter-lg">
                            <a
                                href="{{ route('campaigns.index') }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-2.5 font-headline text-label-lg text-on-neon-lime transition-colors duration-state-change hover:bg-secondary-95"
                            >
                                Reset Filter
                            </a>
                        </div>
                    @else
                        <p class="font-headline text-title-lg text-on-surface">Belum ada campaign aktif saat ini.</p>
                        <p class="mt-2 font-body text-body-md text-primary-80">
                            Jalankan seeder (<code class="font-mono text-neon-lime">php artisan db:seed --class=CampaignSeeder</code>) atau tambahkan campaign aktif di database.
                        </p>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 gap-gutter-lg md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($campaigns as $campaign)
                        @php
                            $targetAmount = (float) $campaign->target_amount;
                            $currentAmount = (float) $campaign->current_amount;
                            $progressPercent = $targetAmount > 0
                                ? min(100, (int) round(($currentAmount / $targetAmount) * 100))
                                : 0;
                            $isActiveCampaign = $campaign->status === \App\Models\Campaign::STATUS_ACTIVE;
                        @endphp

                        <article class="flex h-full flex-col justify-between gap-gutter-lg rounded-4xl border-4 border-ink-black bg-surface-card p-gutter-lg text-on-surface-card transition-transform duration-state-change ease-state-change hover:-translate-y-0.5">
                            <div class="flex flex-col gap-gutter-sm">
                                <div class="flex items-center justify-between gap-gutter-sm">
                                    @if ($isActiveCampaign)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-ink-black bg-neon-lime px-3 py-0.5 font-mono text-label-sm uppercase text-on-neon-lime">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-ink-black bg-surface-muted px-3 py-0.5 font-mono text-label-sm uppercase text-on-surface-muted">
                                            Selesai
                                        </span>
                                    @endif

                                    <span class="font-mono text-label-sm uppercase tabular-nums text-on-surface-card/75">
                                        {{ $campaign->paid_donations_count ?? 0 }} donatur
                                    </span>
                                </div>

                                <h2 class="mt-1 font-headline text-headline-md leading-snug tracking-tight text-on-surface-card">
                                    <a href="{{ route('campaigns.show', $campaign) }}" class="transition-colors duration-state-change hover:underline">
                                        {{ $campaign->title }}
                                    </a>
                                </h2>

                                <p class="text-pretty font-body text-body-md text-on-surface-card/80">
                                    {{ \Illuminate\Support\Str::limit($campaign->description, 130) }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-gutter-md">
                                {{-- High-Contrast Mini Progress Box --}}
                                <div class="flex flex-col gap-2.5 rounded-xl border-2 border-ink-black bg-primary p-gutter-md text-on-primary">
                                    <div class="flex items-center justify-between gap-2 font-mono text-label-sm uppercase">
                                        <span class="text-primary-80">Progres Donasi</span>
                                        <span class="tabular-nums text-neon-lime">
                                            {{ $progressPercent }}% tercapai
                                        </span>
                                    </div>

                                    <div
                                        class="h-3.5 w-full overflow-hidden rounded-full border border-on-surface/25 bg-surface-glass p-0.5"
                                        role="progressbar"
                                        aria-label="Progres donasi {{ $campaign->title }}"
                                        aria-valuenow="{{ $progressPercent }}"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                    >
                                        <div
                                            class="h-full rounded-full bg-neon-lime transition-all"
                                            style="width: {{ $progressPercent }}%"
                                        ></div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-gutter-sm pt-1">
                                        <div class="flex flex-col gap-0.5">
                                            <span class="font-mono text-label-sm uppercase text-primary-80">Terkumpul</span>
                                            <span class="font-headline text-title-md tabular-nums text-neon-lime">
                                                Rp {{ number_format($currentAmount, 0, ',', '.') }}
                                            </span>
                                        </div>
                                        <div class="flex flex-col gap-0.5 text-right">
                                            <span class="font-mono text-label-sm uppercase text-primary-80">Target</span>
                                            <span class="font-headline text-label-lg tabular-nums text-on-primary">
                                                Rp {{ number_format($targetAmount, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                @if ($isActiveCampaign)
                                    <a
                                        href="{{ route('campaigns.show', $campaign) }}"
                                        class="inline-flex min-h-12 w-full items-center justify-between gap-gutter-md rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-3 font-headline text-label-lg text-on-neon-lime transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                    >
                                        <span>Lihat Detail &amp; Donasi</span>
                                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_forward</span>
                                    </a>
                                @else
                                    <a
                                        href="{{ route('campaigns.show', $campaign) }}"
                                        class="inline-flex min-h-12 w-full items-center justify-between gap-gutter-md rounded-full border-2 border-ink-black bg-surface-muted px-gutter-lg py-3 font-headline text-label-lg text-on-surface-muted transition-colors duration-state-change hover:bg-primary hover:text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                    >
                                        <span>Lihat Rincian Campaign</span>
                                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_forward</span>
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
