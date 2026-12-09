@extends('layouts.admin')

@section('title', 'Dashboard Admin | ' . config('app.name', 'Niskala'))
@section('page_title', 'Dashboard Admin')
@section('page_subtitle', 'Ringkasan pemasukan donasi, analitik periode, statistik donatur, dan 5 transaksi terbaru.')

@pushOnce('head')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js" defer></script>
@endPushOnce

@section('content')
    @php
        $kpiItems = [
            [
                'label' => 'Pemasukan Bulan Ini',
                'sublabel' => $currentMonthLabel,
                'value' => 'Rp '.number_format($monthlyIncome, 0, ',', '.'),
                'trend' => $monthlyIncomeTrend,
                'icon' => 'payments',
            ],
            [
                'label' => 'Pemasukan Tahun Ini',
                'sublabel' => 'Tahun '.$currentYearLabel,
                'value' => 'Rp '.number_format($yearlyIncome, 0, ',', '.'),
                'trend' => $yearlyIncomeTrend,
                'icon' => 'trending_up',
            ],
            [
                'label' => 'Total Donatur Sukses',
                'sublabel' => 'Terverifikasi paid',
                'value' => number_format($paidDonationsCount, 0, ',', '.'),
                'trend' => $paidDonationsTrend,
                'icon' => 'group',
            ],
            [
                'label' => 'Campaign Aktif',
                'sublabel' => 'dari '.$totalCampaignCount.' total campaign',
                'value' => number_format($activeCampaignCount, 0, ',', '.'),
                'trend' => $activeCampaignTrend,
                'icon' => 'bolt',
            ],
        ];

        $defaultMonth = $chartAnalytics['month'];
        $incomeGrowth = $defaultMonth['income']['growth_percent'];
    @endphp

    <div class="flex flex-col gap-gutter-lg">
        {{-- Quick Operational Status & Export Strip --}}
        <section aria-label="Ringkasan status operasional" class="flex flex-wrap items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-sm">
                <span class="inline-flex items-center gap-gutter-xs rounded-full border border-on-surface/25 bg-surface-glass/70 px-gutter-md py-1.5 font-mono text-label-sm uppercase text-on-surface backdrop-blur-md">
                    <span class="size-2 rounded-full bg-neon-lime" aria-hidden="true"></span>
                    <span>{{ $recentDisasterCount }} Bencana Aktif (7H)</span>
                </span>
                <span class="inline-flex items-center rounded-full border border-on-surface/25 bg-surface-glass/70 px-gutter-md py-1.5 font-mono text-label-sm uppercase text-primary-80 backdrop-blur-md">
                    Periode {{ $currentMonthLabel }}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-gutter-sm">
                <a
                    href="{{ route('admin.reports.export') }}"
                    class="inline-flex min-h-11 items-center gap-gutter-xs rounded-full border-2 border-ink-black bg-neon-lime px-gutter-md py-2 font-headline text-label-md text-on-neon-lime transition-transform duration-state-change hover:-translate-y-0.5 hover:bg-secondary-95"
                >
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">download</span>
                    <span>Export Excel</span>
                </a>
                <a
                    href="{{ route('admin.reports.index') }}"
                    class="inline-flex min-h-11 items-center gap-gutter-xs rounded-full border-2 border-on-primary px-gutter-md py-2 font-headline text-label-md text-on-primary transition-colors duration-state-change hover:bg-on-primary hover:text-primary"
                >
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">receipt_long</span>
                    <span>Laporan Keuangan</span>
                </a>
            </div>
        </section>

        {{-- ROW 1: 4 Top Pure White KPI Cards (rounded-3xl border-2 border-ink-black) --}}
        <section aria-label="Indikator Kinerja Utama" class="grid grid-cols-1 gap-gutter-md sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kpiItems as $kpi)
                @php
                    $isNegative = $kpi['trend'] < 0;
                    $trendPrefix = $kpi['trend'] > 0 ? '+' : '';
                    $trendColorClass = $isNegative ? 'text-status-down' : 'text-status-up';
                    $trendIcon = $isNegative ? 'arrow_downward' : 'arrow_upward';
                @endphp
                <article class="flex flex-col justify-between gap-gutter-sm rounded-3xl border-2 border-ink-black bg-surface-card p-gutter-lg text-on-surface-card">
                    <div class="flex items-center justify-between gap-gutter-sm">
                        <span class="font-label text-label-md text-on-surface-card/75">{{ $kpi['label'] }}</span>
                        <span class="material-symbols-outlined text-title-lg text-primary" aria-hidden="true">{{ $kpi['icon'] }}</span>
                    </div>

                    <p class="truncate font-headline text-headline-lg leading-tight tabular-nums text-on-surface-card">
                        {{ $kpi['value'] }}
                    </p>

                    <div class="flex items-center justify-between gap-gutter-xs">
                        <span class="truncate font-mono text-label-sm text-on-surface-card/70">{{ $kpi['sublabel'] }}</span>
                        <span class="inline-flex shrink-0 items-center gap-0.5 font-mono text-label-md tabular-nums {{ $trendColorClass }}">
                            <span class="material-symbols-outlined text-body-lg" aria-hidden="true">{{ $trendIcon }}</span>
                            <span>{{ $trendPrefix }}{{ $kpi['trend'] }}%</span>
                        </span>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- ROW 2: Two Glassmorphism Grouped Bar Chart Containers --}}
        <section aria-label="Grafik Analitik Pemasukan dan Donatur" class="grid grid-cols-1 gap-gutter-lg xl:grid-cols-2">
            {{-- Left Bar Chart Card: Ringkasan Pemasukan Dana --}}
            <article class="flex flex-col justify-between gap-gutter-md rounded-3xl border border-on-surface/25 bg-surface-glass/65 p-gutter-lg text-on-surface-glass backdrop-blur-md">
                <div class="flex flex-wrap items-start justify-between gap-gutter-sm">
                    <div>
                        <h2 id="income-bar-heading" class="font-headline text-title-lg text-on-surface-glass">
                            Ringkasan Pemasukan Dana
                        </h2>
                        <p class="mt-0.5 font-mono text-label-sm uppercase text-primary-80">
                            Periode Berjalan vs Pembanding
                        </p>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Periode grafik pemasukan dana"
                        data-chart-tabs="income"
                        class="inline-flex items-center gap-1 rounded-full border border-on-surface/20 bg-primary/80 p-1"
                    >
                        @foreach (['week' => 'Minggu', 'month' => 'Bulan', 'year' => 'Tahun'] as $periodKey => $periodLabel)
                            <button
                                type="button"
                                role="tab"
                                data-period="{{ $periodKey }}"
                                aria-selected="{{ $periodKey === 'month' ? 'true' : 'false' }}"
                                class="min-h-11 rounded-full px-3.5 py-1.5 font-mono text-label-sm uppercase transition-colors duration-state-change {{ $periodKey === 'month' ? 'bg-neon-lime text-on-neon-lime' : 'text-on-surface/85 hover:text-neon-lime' }}"
                            >
                                {{ $periodLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="w-full flex-1">
                    <div id="chart-income-grouped" class="min-h-[260px] w-full" aria-label="Grafik batang berkelompok ringkasan pemasukan dana"></div>
                    <p id="chart-income-fallback" class="hidden py-10 text-center font-body text-body-md text-primary-80">
                        Grafik pemasukan tidak dapat dimuat.
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-gutter-md border-t border-on-surface/15 pt-gutter-md">
                    <div class="flex flex-wrap items-center gap-gutter-lg">
                        <div class="flex flex-col">
                            <span class="font-mono text-label-sm uppercase text-primary-80">Total Periode Ini</span>
                            <span id="income-summary-current" class="mt-0.5 font-headline text-title-lg tabular-nums text-neon-lime">
                                Rp {{ number_format($defaultMonth['income']['current_total'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex flex-col">
                            <span id="income-summary-label" class="font-mono text-label-sm uppercase text-primary-80">
                                {{ $defaultMonth['income']['comparison_label'] }}
                            </span>
                            <span id="income-summary-previous" class="mt-0.5 font-headline text-title-md tabular-nums text-on-surface-glass">
                                Rp {{ number_format($defaultMonth['income']['previous_total'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <span
                        id="income-summary-growth"
                        class="inline-flex items-center gap-1 rounded-full border border-ink-black px-3 py-1 font-mono text-label-sm tabular-nums {{ $incomeGrowth < 0 ? 'bg-surface-card text-status-down' : 'bg-neon-lime text-on-neon-lime' }}"
                    >
                        {{ ($incomeGrowth > 0 ? '+' : '').$incomeGrowth }}% {{ $incomeGrowth < 0 ? '↘' : '↗' }}
                    </span>
                </div>
            </article>

            {{-- Right Bar Chart Card: Statistik Donatur & Transaksi --}}
            <article class="flex flex-col justify-between gap-gutter-md rounded-3xl border border-on-surface/25 bg-surface-glass/65 p-gutter-lg text-on-surface-glass backdrop-blur-md">
                <div class="flex flex-wrap items-start justify-between gap-gutter-sm">
                    <div>
                        <h2 id="donors-bar-heading" class="font-headline text-title-lg text-on-surface-glass">
                            Statistik Donatur &amp; Transaksi
                        </h2>
                        <p class="mt-0.5 font-mono text-label-sm uppercase text-primary-80">
                            Transaksi Paid vs Donatur Unik
                        </p>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Periode grafik statistik donatur"
                        data-chart-tabs="donors"
                        class="inline-flex items-center gap-1 rounded-full border border-on-surface/20 bg-primary/80 p-1"
                    >
                        @foreach (['week' => 'Minggu', 'month' => 'Bulan', 'year' => 'Tahun'] as $periodKey => $periodLabel)
                            <button
                                type="button"
                                role="tab"
                                data-period="{{ $periodKey }}"
                                aria-selected="{{ $periodKey === 'month' ? 'true' : 'false' }}"
                                class="min-h-11 rounded-full px-3.5 py-1.5 font-mono text-label-sm uppercase transition-colors duration-state-change {{ $periodKey === 'month' ? 'bg-neon-lime text-on-neon-lime' : 'text-on-surface/85 hover:text-neon-lime' }}"
                            >
                                {{ $periodLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="w-full flex-1">
                    <div id="chart-donors-grouped" class="min-h-[260px] w-full" aria-label="Grafik batang berkelompok statistik donatur dan transaksi"></div>
                    <p id="chart-donors-fallback" class="hidden py-10 text-center font-body text-body-md text-primary-80">
                        Grafik donatur tidak dapat dimuat.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-gutter-sm border-t border-on-surface/15 pt-gutter-md sm:grid-cols-3">
                    <div class="flex flex-col">
                        <span class="font-mono text-label-sm uppercase text-primary-80">Transaksi Paid</span>
                        <span id="donors-summary-tx" class="mt-0.5 font-headline text-title-lg tabular-nums text-neon-lime">
                            {{ number_format($defaultMonth['donors']['total_transactions'], 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-mono text-label-sm uppercase text-primary-80">Donatur Unik</span>
                        <span id="donors-summary-unique" class="mt-0.5 font-headline text-title-lg tabular-nums text-on-surface-glass">
                            {{ number_format($defaultMonth['donors']['total_unique_donors'], 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-mono text-label-sm uppercase text-primary-80">Rata-rata Donasi</span>
                        <span id="donors-summary-avg" class="mt-0.5 font-headline text-title-lg tabular-nums text-on-surface-glass">
                            Rp {{ number_format($defaultMonth['donors']['average_donation'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </article>
        </section>

        {{-- ROW 4: Borderless Glassmorphism Table (5 Transaksi Donasi Terbaru) --}}
        <section
            aria-labelledby="latest-donations-table-heading"
            class="flex flex-col gap-gutter-md rounded-3xl border border-on-surface/25 bg-surface-glass/65 p-gutter-lg text-on-surface-glass backdrop-blur-md"
        >
            <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
                <div>
                    <h2 id="latest-donations-table-heading" class="font-headline text-title-lg text-on-surface-glass">
                        5 Transaksi Donasi Terbaru
                    </h2>
                    <p class="mt-0.5 font-mono text-label-sm uppercase text-neon-lime">
                        Catatan Real-Time Donasi Niskala
                    </p>
                </div>

                <a
                    href="{{ route('admin.donations.index') }}"
                    class="inline-flex min-h-11 items-center gap-gutter-xs rounded-full border-2 border-on-primary px-gutter-md py-2 font-headline text-label-md text-on-primary transition-colors duration-state-change hover:bg-on-primary hover:text-primary"
                >
                    <span>Kelola Semua Donasi</span>
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_forward</span>
                </a>
            </div>

            @if ($recentDonations->isEmpty())
                <p class="py-10 text-center font-body text-body-md text-primary-80">Belum ada transaksi donasi yang tercatat.</p>
            @else
                <div class="w-full overflow-x-auto">
                    <table class="w-full min-w-[780px] border-collapse text-left">
                        <thead>
                            <tr class="text-primary-80">
                                <th scope="col" class="px-gutter-md py-3 font-mono text-label-sm uppercase">Donatur</th>
                                <th scope="col" class="px-gutter-md py-3 font-mono text-label-sm uppercase">Campaign</th>
                                <th scope="col" class="px-gutter-md py-3 font-mono text-label-sm uppercase">Nomor Bukti</th>
                                <th scope="col" class="px-gutter-md py-3 text-right font-mono text-label-sm uppercase">Nominal</th>
                                <th scope="col" class="px-gutter-md py-3 font-mono text-label-sm uppercase">Status</th>
                                <th scope="col" class="px-gutter-md py-3 text-right font-mono text-label-sm uppercase">Waktu (WIB)</th>
                                <th scope="col" class="px-gutter-md py-3 text-right font-mono text-label-sm uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentDonations as $donation)
                                @php
                                    $isPaid = $donation->status_pembayaran === \App\Models\Donation::STATUS_PAID;
                                @endphp
                                <tr class="odd:bg-primary/45 even:bg-transparent">
                                    <td class="px-gutter-md py-3.5 font-body text-body-md font-semibold text-on-surface-glass">
                                        {{ $donation->donor_email }}
                                    </td>
                                    <td class="px-gutter-md py-3.5 font-body text-body-md text-on-surface-glass/90">
                                        {{ $donation->campaign?->title ?? 'Campaign #' . $donation->campaign_id }}
                                    </td>
                                    <td class="whitespace-nowrap px-gutter-md py-3.5 font-mono text-mono-md text-primary-80">
                                        {{ $donation->receipt_token ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-gutter-md py-3.5 text-right font-headline text-label-lg tabular-nums text-neon-lime">
                                        Rp {{ number_format((float) $donation->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-gutter-md py-3.5">
                                        <span class="inline-block rounded-full border border-ink-black px-3 py-1 font-mono text-label-sm uppercase {{ $isPaid ? 'bg-neon-lime text-on-neon-lime' : 'bg-surface-muted text-on-surface-muted' }}">
                                            {{ strtoupper($donation->status_pembayaran) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-gutter-md py-3.5 text-right font-mono text-label-sm tabular-nums text-primary-80">
                                        {{ $donation->created_at?->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    </td>
                                    <td class="px-gutter-md py-3.5 text-right">
                                        @if ($donation->receipt_token)
                                            <a
                                                href="{{ route('donation.receipt', $donation->receipt_token) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex min-h-11 items-center justify-center rounded-full border border-on-surface/40 px-gutter-md py-1.5 font-headline text-label-md text-on-surface transition-colors duration-state-change hover:border-ink-black hover:bg-neon-lime hover:text-on-neon-lime"
                                            >
                                                Detail
                                            </a>
                                        @else
                                            <a
                                                href="{{ route('admin.donations.index') }}"
                                                class="inline-flex min-h-11 items-center justify-center rounded-full border border-on-surface/40 px-gutter-md py-1.5 font-headline text-label-md text-on-surface transition-colors duration-state-change hover:border-ink-black hover:bg-neon-lime hover:text-on-neon-lime"
                                            >
                                                Kelola
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection

@pushOnce('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const analytics = @json($chartAnalytics);
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Math.round(Number(value) || 0));
            const formatRupiah = (value) => `Rp ${formatNumber(value)}`;
            const formatCompactRupiah = (value) => {
                const numeric = Number(value) || 0;
                if (numeric >= 1000000000) {
                    return `Rp ${(numeric / 1000000000).toFixed(1).replace('.0', '')}M`;
                }
                if (numeric >= 1000000) {
                    return `Rp ${(numeric / 1000000).toFixed(1).replace('.0', '')}jt`;
                }
                if (numeric >= 1000) {
                    return `Rp ${Math.round(numeric / 1000)}rb`;
                }
                return `Rp ${Math.round(numeric)}`;
            };

            const setTabState = (tabGroup, activePeriod) => {
                tabGroup.querySelectorAll('[role="tab"]').forEach((button) => {
                    const isSelected = button.dataset.period === activePeriod;
                    button.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                    button.classList.toggle('bg-neon-lime', isSelected);
                    button.classList.toggle('text-on-neon-lime', isSelected);
                    button.classList.toggle('text-on-surface/85', ! isSelected);
                    button.classList.toggle('hover:text-neon-lime', ! isSelected);
                });
            };

            const updateIncomeSummaries = (period) => {
                const income = analytics[period]?.income;
                if (! income) {
                    return;
                }
                const currentEl = document.getElementById('income-summary-current');
                const prevEl = document.getElementById('income-summary-previous');
                const labelEl = document.getElementById('income-summary-label');
                const growthEl = document.getElementById('income-summary-growth');

                if (currentEl) currentEl.textContent = formatRupiah(income.current_total);
                if (prevEl) prevEl.textContent = formatRupiah(income.previous_total);
                if (labelEl) labelEl.textContent = income.comparison_label;

                if (growthEl) {
                    const growth = Number(income.growth_percent) || 0;
                    const isNegative = growth < 0;
                    const prefix = growth > 0 ? '+' : '';
                    const arrow = isNegative ? '↘' : '↗';

                    growthEl.textContent = `${prefix}${growth}% ${arrow}`;
                    growthEl.classList.toggle('bg-surface-card', isNegative);
                    growthEl.classList.toggle('text-status-down', isNegative);
                    growthEl.classList.toggle('bg-neon-lime', ! isNegative);
                    growthEl.classList.toggle('text-on-neon-lime', ! isNegative);
                }
            };

            const updateDonorsSummaries = (period) => {
                const donors = analytics[period]?.donors;
                if (! donors) {
                    return;
                }
                const txEl = document.getElementById('donors-summary-tx');
                const uniqueEl = document.getElementById('donors-summary-unique');
                const avgEl = document.getElementById('donors-summary-avg');

                if (txEl) txEl.textContent = formatNumber(donors.total_transactions);
                if (uniqueEl) uniqueEl.textContent = formatNumber(donors.total_unique_donors);
                if (avgEl) avgEl.textContent = formatRupiah(donors.average_donation);
            };

            let incomeChart = null;
            let donorsChart = null;

            const baseFont = 'Space Mono, Instrument Sans, ui-sans-serif, system-ui, sans-serif';
            const baseGrid = {
                borderColor: 'rgba(255, 255, 255, 0.14)',
                strokeDashArray: 4,
                xaxis: { lines: { show: false } },
                yaxis: { lines: { show: true } },
                padding: { left: 8, right: 8 },
            };

            if (typeof window.ApexCharts !== 'undefined') {
                const initialPeriod = 'month';
                const initial = analytics[initialPeriod];

                incomeChart = new window.ApexCharts(document.getElementById('chart-income-grouped'), {
                    chart: {
                        type: 'bar',
                        height: 265,
                        fontFamily: baseFont,
                        background: 'transparent',
                        toolbar: { show: false },
                        animations: { enabled: ! reduceMotion, speed: 350 },
                    },
                    colors: ['#CCF348', '#BAC3FF'],
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '58%',
                            borderRadius: 6,
                            borderRadiusApplication: 'end',
                        },
                    },
                    dataLabels: { enabled: false },
                    stroke: { show: true, width: 3, colors: ['transparent'] },
                    series: [
                        { name: 'Periode Ini', data: initial.income.current },
                        { name: 'Pembanding', data: initial.income.previous },
                    ],
                    xaxis: {
                        categories: initial.categories,
                        axisBorder: { color: 'rgba(255, 255, 255, 0.25)' },
                        axisTicks: { show: false },
                        labels: { style: { colors: '#BAC3FF', fontSize: '11px', fontWeight: 600 } },
                    },
                    yaxis: {
                        min: 0,
                        forceNiceScale: true,
                        labels: {
                            style: { colors: '#BAC3FF', fontSize: '11px', fontWeight: 600 },
                            formatter: (val) => formatCompactRupiah(val),
                        },
                    },
                    grid: baseGrid,
                    legend: {
                        show: true,
                        position: 'bottom',
                        horizontalAlign: 'center',
                        fontSize: '12px',
                        fontWeight: 600,
                        labels: { colors: '#FFFFFF' },
                        markers: { width: 10, height: 10, radius: 3 },
                        itemMargin: { horizontal: 12, vertical: 6 },
                    },
                    tooltip: {
                        theme: 'dark',
                        shared: true,
                        intersect: false,
                        y: { formatter: (val) => formatRupiah(val) },
                    },
                });
                incomeChart.render();

                donorsChart = new window.ApexCharts(document.getElementById('chart-donors-grouped'), {
                    chart: {
                        type: 'bar',
                        height: 265,
                        fontFamily: baseFont,
                        background: 'transparent',
                        toolbar: { show: false },
                        animations: { enabled: ! reduceMotion, speed: 350 },
                    },
                    colors: ['#CCF348', '#FFFFFF'],
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '58%',
                            borderRadius: 6,
                            borderRadiusApplication: 'end',
                        },
                    },
                    dataLabels: { enabled: false },
                    stroke: { show: true, width: 3, colors: ['transparent'] },
                    series: [
                        { name: 'Transaksi Lunas', data: initial.donors.paid_transactions },
                        { name: 'Donatur Unik', data: initial.donors.unique_donors },
                    ],
                    xaxis: {
                        categories: initial.categories,
                        axisBorder: { color: 'rgba(255, 255, 255, 0.25)' },
                        axisTicks: { show: false },
                        labels: { style: { colors: '#BAC3FF', fontSize: '11px', fontWeight: 600 } },
                    },
                    yaxis: {
                        min: 0,
                        forceNiceScale: true,
                        labels: {
                            style: { colors: '#BAC3FF', fontSize: '11px', fontWeight: 600 },
                            formatter: (val) => `${Math.round(val)}`,
                        },
                    },
                    grid: baseGrid,
                    legend: {
                        show: true,
                        position: 'bottom',
                        horizontalAlign: 'center',
                        fontSize: '12px',
                        fontWeight: 600,
                        labels: { colors: '#FFFFFF' },
                        markers: { width: 10, height: 10, radius: 3 },
                        itemMargin: { horizontal: 12, vertical: 6 },
                    },
                    tooltip: {
                        theme: 'dark',
                        shared: true,
                        intersect: false,
                        y: { formatter: (val) => `${formatNumber(val)}` },
                    },
                });
                donorsChart.render();
            } else {
                ['chart-income-fallback', 'chart-donors-fallback'].forEach((id) => {
                    document.getElementById(id)?.classList.remove('hidden');
                });
            }

            // Wire independent interactive Minggu | Bulan | Tahun tab switchers for each chart card
            document.querySelectorAll('[data-chart-tabs]').forEach((tabGroup) => {
                const target = tabGroup.dataset.chartTabs;

                tabGroup.querySelectorAll('[role="tab"]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const period = button.dataset.period;
                        const dataset = analytics[period];
                        if (! dataset) {
                            return;
                        }

                        setTabState(tabGroup, period);

                        if (target === 'income') {
                            updateIncomeSummaries(period);
                            incomeChart?.updateOptions({
                                xaxis: { categories: dataset.categories },
                                series: [
                                    { name: 'Periode Ini', data: dataset.income.current },
                                    { name: 'Pembanding', data: dataset.income.previous },
                                ],
                            });
                        } else if (target === 'donors') {
                            updateDonorsSummaries(period);
                            donorsChart?.updateOptions({
                                xaxis: { categories: dataset.categories },
                                series: [
                                    { name: 'Transaksi Lunas', data: dataset.donors.paid_transactions },
                                    { name: 'Donatur Unik', data: dataset.donors.unique_donors },
                                ],
                            });
                        }
                    });
                });
            });
        });
    </script>
@endPushOnce
