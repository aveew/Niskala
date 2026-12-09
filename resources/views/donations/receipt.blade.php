@extends('layouts.app')

@section('title', 'Bukti Donasi ' . $donation->receipt_token . ' | ' . config('app.name', 'Niskala'))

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

            header,
            nav,
            footer,
            .no-print,
            [data-admin-topbar],
            [role="region"][aria-label="Navigasi cepat admin"] {
                display: none !important;
            }

            html,
            body,
            main,
            .niskala-grid-bg,
            .receipt-shell,
            .receipt-container {
                background: #FFFFFF !important;
                background-image: none !important;
                color: #000000 !important;
                font-family: Arial, Helvetica, sans-serif !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .print-only {
                display: block !important;
            }

            .receipt-legal-doc,
            .receipt-legal-doc * {
                background: #FFFFFF !important;
                color: #000000 !important;
                font-family: Arial, Helvetica, sans-serif !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            .receipt-legal-header {
                border-bottom: 1px solid #000000 !important;
                padding-bottom: 12px !important;
                margin-bottom: 18px !important;
            }

            .receipt-legal-table {
                width: 100% !important;
                border-collapse: collapse !important;
                margin-top: 12px !important;
                margin-bottom: 18px !important;
                font-size: 10.5pt !important;
            }

            .receipt-legal-table th,
            .receipt-legal-table td {
                border: 1px solid #000000 !important;
                padding: 8px 10px !important;
                text-align: left !important;
                vertical-align: top !important;
            }

            .receipt-legal-table th {
                width: 34% !important;
                font-weight: 700 !important;
            }

            .receipt-legal-footer {
                margin-top: 24px !important;
                border-top: 1px solid #000000 !important;
                padding-top: 12px !important;
                font-size: 9.5pt !important;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $isPaid = $donation->status_pembayaran === \App\Models\Donation::STATUS_PAID;
        $statusLabel = match ($donation->status_pembayaran) {
            \App\Models\Donation::STATUS_PAID => 'PAID (TERVERIFIKASI LUNAS)',
            \App\Models\Donation::STATUS_PENDING => 'PENDING (MENUNGGU PEMBAYARAN)',
            \App\Models\Donation::STATUS_EXPIRED => 'EXPIRED (KADALUARSA)',
            \App\Models\Donation::STATUS_FAILED => 'FAILED (GAGAL)',
            default => strtoupper((string) $donation->status_pembayaran),
        };
        $verifiedAtWib = ($donation->updated_at ?? $donation->created_at ?? now())
            ->copy()
            ->timezone('Asia/Jakarta');
        $printedAtWib = now()->timezone('Asia/Jakarta');
    @endphp

    {{-- Official Monochrome Legal Print Layout (Visible ONLY on @media print) --}}
    <section aria-label="Dokumen cetak kuitansi resmi" class="print-only receipt-legal-doc">
        <div class="receipt-legal-header" style="display: flex; justify-content: space-between; align-items: flex-end; gap: 16px;">
            <div>
                <p style="margin: 0; font-size: 18pt; font-weight: 700; letter-spacing: 0.04em;">NISKALA</p>
                <p style="margin: 4px 0 0 0; font-size: 12pt; font-weight: 700;">Kuitansi Donasi</p>
            </div>
            <div style="text-align: right; font-size: 9.5pt;">
                <p style="margin: 0;">Nomor Bukti: <strong>{{ $donation->receipt_token }}</strong></p>
                <p style="margin: 4px 0 0 0;">Periode Cetak: {{ $printedAtWib->format('d M Y, H:i') }} WIB</p>
            </div>
        </div>

        <p style="margin: 0 0 12px 0; font-size: 10.5pt; line-height: 1.5;">
            @if ($isPaid)
                Dengan ini menyatakan bahwa donasi kemanusiaan di bawah ini telah diterima dan terverifikasi lunas pada sistem Niskala:
            @else
                Berikut merupakan ringkasan resmi catatan transaksi donasi pada sistem Niskala:
            @endif
        </p>

        <table class="receipt-legal-table">
            <tbody>
                <tr>
                    <th scope="row">Nomor Bukti Donasi</th>
                    <td><strong>{{ $donation->receipt_token }}</strong></td>
                </tr>
                <tr>
                    <th scope="row">Nama Campaign</th>
                    <td>{{ $campaign?->title ?? 'Campaign #' . $donation->campaign_id }}</td>
                </tr>
                <tr>
                    <th scope="row">Email Donatur</th>
                    <td>{{ $donation->donor_email }}</td>
                </tr>
                <tr>
                    <th scope="row">Nominal Donasi</th>
                    <td><strong>Rp {{ number_format((float) $donation->amount, 0, ',', '.') }}</strong></td>
                </tr>
                <tr>
                    <th scope="row">Status Pembayaran</th>
                    <td><strong>{{ $statusLabel }}</strong></td>
                </tr>
                <tr>
                    <th scope="row">Waktu Verifikasi</th>
                    <td>{{ $verifiedAtWib->format('d M Y, H:i') }} WIB</td>
                </tr>
            </tbody>
        </table>

        <div class="receipt-legal-footer" style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px;">
            <p style="margin: 0; max-width: 65%; line-height: 1.5;">
                Dokumen ini sah sebagai bukti transaksi digital Niskala dan dihasilkan secara otomatis oleh sistem tanpa memerlukan tanda tangan basah.
            </p>
            <div style="text-align: center; min-width: 160px;">
                <p style="margin: 0;">Diterbitkan oleh,</p>
                <p style="margin: 36px 0 0 0; border-top: 1px solid #000000; padding-top: 4px; font-weight: 700;">Sistem Niskala</p>
            </div>
        </div>
    </section>

    {{-- Interactive Digital Receipt View (Screen Only) --}}
    <section aria-labelledby="receipt-heading" class="no-print receipt-shell py-10 sm:py-14">
        <div class="receipt-container mx-auto max-w-2xl px-4 sm:px-6">
            <article class="receipt-card overflow-hidden rounded-4xl border-4 border-ink-black bg-surface-card text-on-surface-card shadow-sm">
                {{-- Header Band --}}
                <div class="border-b-2 border-ink-black bg-primary px-6 py-7 text-on-primary sm:px-8">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg border-2 border-ink-black bg-neon-lime font-headline text-sm font-extrabold text-on-neon-lime">
                                N
                            </span>
                            <div>
                                <p class="font-mono text-label-sm uppercase text-primary-80">
                                    {{ config('app.name', 'Niskala') }}
                                </p>
                                <h1 id="receipt-heading" class="mt-0.5 font-headline text-headline-md tracking-tight text-on-primary">
                                    Kuitansi Digital Donasi
                                </h1>
                            </div>
                        </div>

                        <span class="inline-flex items-center rounded-full border border-ink-black bg-neon-lime px-3 py-1 font-mono text-label-sm tabular-nums text-on-neon-lime">
                            {{ $donation->receipt_token }}
                        </span>
                    </div>

                    <p class="mt-4 font-body text-body-md leading-relaxed text-primary-80">
                        @if ($isPaid)
                            Terima kasih atas dukungan kemanusiaan Anda. Dokumen ini adalah bukti resmi donasi yang telah terverifikasi lunas di sistem Niskala.
                        @else
                            Berikut adalah ringkasan catatan transaksi donasi Anda di sistem Niskala.
                        @endif
                    </p>
                </div>

                {{-- Receipt Body --}}
                <div class="flex flex-col gap-6 px-6 py-7 sm:px-8">
                    {{-- Highlighted Amount & Status Banner --}}
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border-2 border-ink-black bg-surface-muted/70 p-5">
                        <div class="flex flex-col gap-1">
                            <span class="font-mono text-label-sm uppercase text-on-surface-card/75">Nominal Donasi</span>
                            <span class="font-headline text-headline-lg tabular-nums text-on-surface-card">
                                Rp {{ number_format((float) $donation->amount, 0, ',', '.') }}
                            </span>
                        </div>

                        <span class="inline-flex items-center gap-1.5 rounded-full border border-ink-black px-3.5 py-1.5 font-mono text-label-sm uppercase {{ $isPaid ? 'bg-neon-lime text-on-neon-lime' : 'bg-surface-card text-on-surface-card' }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    {{-- Structured Transaction Details --}}
                    <dl class="divide-y divide-ink-black/15 rounded-xl border-2 border-ink-black bg-surface-card px-5">
                        <div class="flex flex-col gap-1 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                            <dt class="font-mono text-label-sm uppercase text-on-surface-card/75">Nomor Bukti Donasi</dt>
                            <dd class="font-mono text-mono-md font-bold tabular-nums text-on-surface-card">
                                {{ $donation->receipt_token }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-1 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                            <dt class="font-mono text-label-sm uppercase text-on-surface-card/75">Nama Campaign</dt>
                            <dd class="font-headline text-title-md text-on-surface-card sm:text-right">
                                {{ $campaign?->title ?? 'Campaign #' . $donation->campaign_id }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-1 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                            <dt class="font-mono text-label-sm uppercase text-on-surface-card/75">Email Donatur</dt>
                            <dd class="break-all font-body text-body-md font-semibold text-on-surface-card sm:text-right">
                                {{ $donation->donor_email }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-1 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                            <dt class="font-mono text-label-sm uppercase text-on-surface-card/75">Status Pembayaran</dt>
                            <dd class="font-headline text-label-lg text-on-surface-card sm:text-right">
                                {{ strtoupper((string) $donation->status_pembayaran) }}
                            </dd>
                        </div>

                        <div class="flex flex-col gap-1 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                            <dt class="font-mono text-label-sm uppercase text-on-surface-card/75">Waktu Verifikasi</dt>
                            <dd class="font-mono text-label-md font-bold tabular-nums text-on-surface-card sm:text-right">
                                <time datetime="{{ $verifiedAtWib->toIso8601String() }}">
                                    {{ $verifiedAtWib->format('d M Y, H:i') }} WIB
                                </time>
                            </dd>
                        </div>
                    </dl>

                    {{-- Verification Footer Note --}}
                    <p class="font-body text-body-md text-on-surface-card/80">
                        Nomor Bukti Donasi: <code class="font-mono font-bold text-on-surface-card">{{ $donation->receipt_token }}</code>. Simpan tautan halaman ini atau cetak sebagai PDF resmi untuk arsip bukti donasi Anda.
                    </p>

                    {{-- Action Buttons --}}
                    <div class="no-print flex flex-wrap items-center justify-between gap-3 border-t border-ink-black/15 pt-5">
                        @if ($campaign && in_array($campaign->status, [\App\Models\Campaign::STATUS_ACTIVE, \App\Models\Campaign::STATUS_COMPLETED, \App\Models\Campaign::STATUS_CLOSED], true))
                            <a
                                href="{{ route('campaigns.show', $campaign) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full border-2 border-ink-black bg-surface-muted px-5 py-2.5 font-headline text-label-md text-on-surface-muted transition-colors duration-state-change hover:bg-primary hover:text-on-primary"
                            >
                                &larr; Kembali ke Campaign
                            </a>
                        @else
                            <a
                                href="{{ route('campaigns.index') }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full border-2 border-ink-black bg-surface-muted px-5 py-2.5 font-headline text-label-md text-on-surface-muted transition-colors duration-state-change hover:bg-primary hover:text-on-primary"
                            >
                                &larr; Lihat Campaign Donasi
                            </a>
                        @endif

                        <button
                            type="button"
                            id="print-receipt-button"
                            class="inline-flex min-h-11 items-center gap-2 rounded-full border-2 border-ink-black bg-neon-lime px-5 py-2.5 font-headline text-label-md text-on-neon-lime transition-transform duration-state-change hover:-translate-y-0.5 hover:bg-secondary-95"
                        >
                            <span class="material-symbols-outlined text-title-md" aria-hidden="true">print</span>
                            <span>Cetak / Simpan PDF</span>
                        </button>
                    </div>
                </div>
            </article>
        </div>
    </section>
@endsection

@pushOnce('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const printButton = document.getElementById('print-receipt-button');
            printButton?.addEventListener('click', () => window.print());
        });
    </script>
@endPushOnce
