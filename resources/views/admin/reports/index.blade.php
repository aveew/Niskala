@extends('layouts.admin')

@section('title', 'Laporan Keuangan & Ekspor | Admin ' . config('app.name', 'Niskala'))
@section('page_title', 'Laporan Keuangan')
@section('page_subtitle', 'Rekapitulasi pemasukan dana terverifikasi (paid) per bulan, per tahun, dan per campaign lengkap dengan ekspor CSV & cetak PDF.')

@push('head')
    <style>
        .print-only {
            display: none;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 16mm;
            }

            aside,
            nav,
            header:not(.print-only),
            #admin-sidebar,
            #admin-sidebar-backdrop,
            .no-print {
                display: none !important;
            }

            html,
            body,
            main,
            .niskala-grid-bg {
                background: #FFFFFF !important;
                background-image: none !important;
                color: #000000 !important;
                font-family: Arial, Helvetica, sans-serif !important;
                font-size: 10.5pt !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .print-only {
                display: block !important;
            }

            .print-only,
            .print-only *,
            .print-table-card,
            .print-table-card * {
                background: #FFFFFF !important;
                color: #000000 !important;
                font-family: Arial, Helvetica, sans-serif !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                backdrop-filter: none !important;
            }

            .print-letterhead {
                border-bottom: 1px solid #000000 !important;
                padding-bottom: 12px !important;
                margin-bottom: 16px !important;
            }

            .print-table-card {
                border: none !important;
                padding: 0 !important;
            }

            .print-table-wrap {
                overflow: visible !important;
                margin-top: 8px !important;
            }

            .print-table {
                width: 100% !important;
                min-width: 0 !important;
                border-collapse: collapse !important;
                font-size: 9.5pt !important;
            }

            .print-table thead {
                display: table-header-group;
            }

            .print-table tfoot {
                display: table-footer-group;
            }

            .print-table tr {
                background: #FFFFFF !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .print-table th,
            .print-table td {
                border: 1px solid #000000 !important;
                padding: 6px 8px !important;
                background: #FFFFFF !important;
                color: #000000 !important;
            }

            .print-table thead th,
            .print-table tfoot td {
                font-weight: 700 !important;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $isYearly = $reportType === \App\Http\Controllers\Admin\ReportController::REPORT_TYPE_YEARLY;
        $reportTypeLabel = $isYearly ? 'Laporan Tahunan' : 'Laporan Bulanan';
        $campaignScopeLabel = $selectedCampaign ? $selectedCampaign->title : 'Semua Campaign';
    @endphp

    <div class="flex flex-col gap-gutter-lg">
        {{-- Official Monochrome Legal Print Letterhead (Visible only on @media print) --}}
        <header class="print-only print-letterhead">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 16px;">
                <div>
                    <p style="margin: 0; font-size: 18pt; font-weight: 700; letter-spacing: 0.04em;">NISKALA</p>
                    <p style="margin: 4px 0 0 0; font-size: 12pt; font-weight: 700;">LAPORAN PEMASUKAN DANA DONASI</p>
                </div>
                <div style="text-align: right; font-size: 9.5pt;">
                    <p style="margin: 0;">Periode Laporan: <strong>{{ $periodLabel }}</strong></p>
                    <p style="margin: 4px 0 0 0;">Dicetak: {{ $generatedAtWib->format('d M Y, H:i') }} WIB</p>
                </div>
            </div>

            <table class="print-table" style="margin-top: 12px;">
                <tbody>
                    <tr>
                        <th scope="row" style="width: 22%; text-align: left;">Jenis Dokumen</th>
                        <td style="width: 28%;">{{ $reportTypeLabel }}</td>
                        <th scope="row" style="width: 22%; text-align: left;">Total Dana Masuk</th>
                        <td style="width: 28%; text-align: right;"><strong>Rp {{ number_format($totalIncome, 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr>
                        <th scope="row" style="text-align: left;">Cakupan Campaign</th>
                        <td>{{ $campaignScopeLabel }}</td>
                        <th scope="row" style="text-align: left;">Jumlah Transaksi</th>
                        <td style="text-align: right;"><strong>{{ $transactionCount }} Transaksi (PAID)</strong></td>
                    </tr>
                </tbody>
            </table>
        </header>

        {{-- Filter & Export Controls Bar (Screen only, Web3 Glassmorphism) --}}
        <section aria-label="Filter laporan pemasukan dana" class="no-print rounded-3xl border border-on-surface/25 bg-surface-glass/65 p-gutter-lg text-on-surface-glass backdrop-blur-md">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-col gap-gutter-md">
                <div class="grid grid-cols-1 gap-gutter-md sm:grid-cols-2 xl:grid-cols-4">
                    <div class="flex flex-col gap-gutter-xs">
                        <label for="report-type" class="font-mono text-label-sm uppercase text-primary-80">Jenis Laporan</label>
                        <select
                            id="report-type"
                            name="type"
                            class="min-h-11 w-full rounded-xl border-2 border-ink-black bg-surface-card px-3.5 py-2.5 font-body text-body-md font-semibold text-on-surface-card focus:outline-none focus:ring-2 focus:ring-neon-lime"
                        >
                            <option value="{{ \App\Http\Controllers\Admin\ReportController::REPORT_TYPE_MONTHLY }}" @selected(! $isYearly)>
                                Laporan Bulanan
                            </option>
                            <option value="{{ \App\Http\Controllers\Admin\ReportController::REPORT_TYPE_YEARLY }}" @selected($isYearly)>
                                Laporan Tahunan
                            </option>
                        </select>
                    </div>

                    <div id="report-month-field" class="flex flex-col gap-gutter-xs {{ $isYearly ? 'hidden' : '' }}">
                        <label for="report-month" class="font-mono text-label-sm uppercase text-primary-80">Pilih Bulan</label>
                        <select
                            id="report-month"
                            name="month"
                            @disabled($isYearly)
                            class="min-h-11 w-full rounded-xl border-2 border-ink-black bg-surface-card px-3.5 py-2.5 font-body text-body-md font-semibold text-on-surface-card focus:outline-none focus:ring-2 focus:ring-neon-lime"
                        >
                            @foreach ($monthOptions as $monthNumber => $monthName)
                                <option value="{{ $monthNumber }}" @selected($selectedMonth === $monthNumber)>
                                    {{ $monthName }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-gutter-xs">
                        <label for="report-year" class="font-mono text-label-sm uppercase text-primary-80">Pilih Tahun</label>
                        <select
                            id="report-year"
                            name="year"
                            class="min-h-11 w-full rounded-xl border-2 border-ink-black bg-surface-card px-3.5 py-2.5 font-mono text-body-md font-semibold tabular-nums text-on-surface-card focus:outline-none focus:ring-2 focus:ring-neon-lime"
                        >
                            @foreach ($yearOptions as $yearOption)
                                <option value="{{ $yearOption }}" @selected($selectedYear === $yearOption)>
                                    {{ $yearOption }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-gutter-xs">
                        <label for="report-campaign" class="font-mono text-label-sm uppercase text-primary-80">Filter Campaign</label>
                        <select
                            id="report-campaign"
                            name="campaign_id"
                            class="min-h-11 w-full rounded-xl border-2 border-ink-black bg-surface-card px-3.5 py-2.5 font-body text-body-md font-semibold text-on-surface-card focus:outline-none focus:ring-2 focus:ring-neon-lime"
                        >
                            <option value="all" @selected($selectedCampaignId === null)>Semua Campaign</option>
                            @foreach ($campaigns as $campaignOption)
                                <option value="{{ $campaignOption->id }}" @selected($selectedCampaignId === $campaignOption->id)>
                                    {{ $campaignOption->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-gutter-sm border-t border-on-surface/15 pt-gutter-md">
                    <div class="flex flex-wrap items-center gap-gutter-sm">
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-2.5 font-headline text-label-md text-on-neon-lime transition-transform duration-state-change hover:-translate-y-0.5 hover:bg-secondary-95"
                        >
                            Tampilkan Laporan
                        </button>
                        <a
                            href="{{ route('admin.reports.index') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-full border-2 border-on-primary px-gutter-md py-2.5 font-headline text-label-md text-on-primary transition-colors duration-state-change hover:bg-on-primary hover:text-primary"
                        >
                            Reset
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-gutter-sm">
                        <a
                            href="{{ $exportUrl }}"
                            class="inline-flex min-h-11 items-center gap-gutter-xs rounded-full border-2 border-ink-black bg-surface-card px-gutter-md py-2.5 font-headline text-label-md text-on-surface-card transition-colors duration-state-change hover:bg-neon-lime hover:text-on-neon-lime"
                        >
                            <span class="material-symbols-outlined text-title-md" aria-hidden="true">download</span>
                            <span>Export Excel (.xlsx)</span>
                        </a>

                        <button
                            type="button"
                            id="print-report-button"
                            class="inline-flex min-h-11 items-center gap-gutter-xs rounded-full border-2 border-ink-black bg-neon-lime px-gutter-md py-2.5 font-headline text-label-md text-on-neon-lime transition-transform duration-state-change hover:-translate-y-0.5 hover:bg-secondary-95"
                        >
                            <span class="material-symbols-outlined text-title-md" aria-hidden="true">print</span>
                            <span>Cetak / Simpan PDF</span>
                        </button>
                    </div>
                </div>
            </form>
        </section>

        {{-- Summary Metrics (Screen Only; Print uses formal summary table in letterhead) --}}
        <section aria-label="Ringkasan pemasukan periode terpilih" class="no-print grid grid-cols-1 gap-gutter-md sm:grid-cols-3">
            <article class="print-card flex flex-col justify-between gap-gutter-xs rounded-3xl border-2 border-ink-black bg-surface-card p-gutter-lg text-on-surface-card">
                <div class="flex items-center justify-between gap-gutter-sm">
                    <span class="font-label text-label-md text-on-surface-card/75">Total Dana Masuk (Status Paid)</span>
                    <span class="material-symbols-outlined text-title-lg text-primary" aria-hidden="true">payments</span>
                </div>
                <p class="font-headline text-headline-lg tabular-nums text-on-surface-card">
                    Rp {{ number_format($totalIncome, 0, ',', '.') }}
                </p>
                <span class="font-mono text-label-sm uppercase text-on-surface-card/70">Periode {{ $periodLabel }}</span>
            </article>

            <article class="print-card flex flex-col justify-between gap-gutter-xs rounded-3xl border-2 border-ink-black bg-surface-card p-gutter-lg text-on-surface-card">
                <div class="flex items-center justify-between gap-gutter-sm">
                    <span class="font-label text-label-md text-on-surface-card/75">Jumlah Transaksi Berhasil</span>
                    <span class="material-symbols-outlined text-title-lg text-primary" aria-hidden="true">verified</span>
                </div>
                <p class="font-headline text-headline-lg tabular-nums text-on-surface-card">
                    {{ $transactionCount }}
                </p>
                <span class="font-mono text-label-sm uppercase text-on-surface-card/70">Transaksi terverifikasi lunas</span>
            </article>

            <article class="print-card flex flex-col justify-between gap-gutter-xs rounded-3xl border-2 border-ink-black bg-surface-card p-gutter-lg text-on-surface-card">
                <div class="flex items-center justify-between gap-gutter-sm">
                    <span class="font-label text-label-md text-on-surface-card/75">Cakupan Filter Laporan</span>
                    <span class="material-symbols-outlined text-title-lg text-primary" aria-hidden="true">filter_alt</span>
                </div>
                <p class="font-headline text-title-lg text-on-surface-card">
                    {{ $reportTypeLabel }} ({{ $periodLabel }})
                </p>
                <span class="truncate font-mono text-label-sm uppercase text-on-surface-card/70">{{ $campaignScopeLabel }}</span>
            </article>
        </section>

        {{-- Detailed Paid Transactions Borderless Glass Table --}}
        <section aria-labelledby="report-transactions-heading" class="print-table-card flex flex-col gap-gutter-md rounded-3xl border border-on-surface/25 bg-surface-glass/65 p-gutter-lg text-on-surface-glass backdrop-blur-md">
            <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
                <div>
                    <h2 id="report-transactions-heading" class="font-headline text-title-lg text-on-surface-glass">
                        Rincian Transaksi Pemasukan ({{ $periodLabel }})
                    </h2>
                    <p class="mt-0.5 font-body text-body-md text-primary-80">
                        Hanya memuat transaksi donasi dengan status pembayaran <strong class="text-on-surface">paid</strong>.
                    </p>
                </div>
                <span class="no-print rounded-full border border-ink-black bg-neon-lime px-3 py-1 font-mono text-label-sm uppercase tabular-nums text-on-neon-lime">
                    {{ $transactionCount }} Transaksi
                </span>
            </div>

            @if ($donations->isEmpty())
                <div class="py-12 text-center">
                    <p class="font-headline text-title-md text-on-surface-glass">Tidak ada transaksi donasi berstatus paid pada periode ini.</p>
                    <p class="mt-1 font-body text-body-md text-primary-80">
                        Coba pilih bulan, tahun, atau campaign lain untuk melihat laporan pemasukan.
                    </p>
                </div>
            @else
                <div class="print-table-wrap overflow-x-auto">
                    <table class="print-table w-full min-w-[760px] border-collapse text-left">
                        <thead>
                            <tr class="text-primary-80">
                                <th scope="col" class="px-gutter-md py-3 font-mono text-label-sm uppercase">Tanggal</th>
                                <th scope="col" class="px-gutter-md py-3 font-mono text-label-sm uppercase">Nomor Bukti</th>
                                <th scope="col" class="px-gutter-md py-3 font-mono text-label-sm uppercase">Nama Campaign</th>
                                <th scope="col" class="px-gutter-md py-3 font-mono text-label-sm uppercase">Email Donatur</th>
                                <th scope="col" class="px-gutter-md py-3 text-right font-mono text-label-sm uppercase">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($donations as $donation)
                                @php
                                    $dateWib = $donation->created_at?->copy()->timezone('Asia/Jakarta');
                                @endphp
                                <tr class="odd:bg-primary/45 even:bg-transparent">
                                    <td class="whitespace-nowrap px-gutter-md py-3.5 font-mono text-label-sm tabular-nums text-primary-80">
                                        {{ $dateWib ? $dateWib->format('d M Y, H:i') . ' WIB' : '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-gutter-md py-3.5 font-mono text-mono-md tabular-nums text-primary-80">
                                        {{ $donation->receipt_token ?: 'DONATION-' . $donation->id }}
                                    </td>
                                    <td class="px-gutter-md py-3.5 font-body text-body-md font-semibold text-on-surface-glass">
                                        {{ $donation->campaign?->title ?? 'Campaign #' . $donation->campaign_id }}
                                    </td>
                                    <td class="px-gutter-md py-3.5 font-body text-body-md text-on-surface-glass/90">
                                        {{ $donation->donor_email }}
                                    </td>
                                    <td class="whitespace-nowrap px-gutter-md py-3.5 text-right font-headline text-label-lg tabular-nums text-neon-lime">
                                        Rp {{ number_format((float) $donation->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-on-surface/30 bg-primary/70">
                                <td colspan="4" class="px-gutter-md py-3.5 font-headline text-title-md text-on-surface-glass">
                                    Total Akumulasi Dana ({{ $transactionCount }} Transaksi Berhasil)
                                </td>
                                <td class="whitespace-nowrap px-gutter-md py-3.5 text-right font-headline text-title-lg tabular-nums text-neon-lime">
                                    Rp {{ number_format($totalIncome, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>

        {{-- Official Print Footer / Verification Block (Visible only on @media print) --}}
        <footer class="print-only" style="margin-top: 24px; border-top: 1px solid #000000; padding-top: 12px; font-size: 9.5pt;">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px;">
                <p style="margin: 0; max-width: 65%; line-height: 1.5;">
                    Dokumen ini merupakan laporan pemasukan dana resmi yang dihasilkan otomatis oleh sistem Niskala berdasarkan seluruh transaksi donasi berstatus <strong>PAID</strong> pada periode {{ $periodLabel }}.
                </p>
                <div style="min-width: 180px; text-align: center;">
                    <p style="margin: 0; font-weight: 700;">Disahkan oleh,</p>
                    <div style="margin-top: 40px; border-top: 1px solid #000000; padding-top: 4px; font-weight: 700;">
                        {{ auth()->user()?->name ?? 'Admin Niskala' }}
                    </div>
                    <p style="margin: 2px 0 0 0;">Administrator Niskala</p>
                </div>
            </div>
        </footer>
    </div>
@endsection

@pushOnce('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const typeSelect = document.getElementById('report-type');
            const monthField = document.getElementById('report-month-field');
            const monthSelect = document.getElementById('report-month');
            const printButton = document.getElementById('print-report-button');

            const syncMonthVisibility = () => {
                if (! typeSelect || ! monthField || ! monthSelect) {
                    return;
                }

                const isYearly = typeSelect.value === 'yearly';
                monthField.classList.toggle('hidden', isYearly);
                monthSelect.disabled = isYearly;
            };

            typeSelect?.addEventListener('change', syncMonthVisibility);
            syncMonthVisibility();

            printButton?.addEventListener('click', () => {
                window.print();
            });
        });
    </script>
@endPushOnce
