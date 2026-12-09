@extends('layouts.app')

@section('title', $campaign->title . ' | ' . config('app.name', 'Niskala'))

@php
    $isActiveCampaign = $campaign->status === \App\Models\Campaign::STATUS_ACTIVE;
    $targetAmount = (float) $campaign->target_amount;
    $currentAmount = (float) $campaign->current_amount;
    $remainingAmount = max(0, $targetAmount - $currentAmount);
    $progressPercent = $targetAmount > 0
        ? min(100, (int) round(($currentAmount / $targetAmount) * 100))
        : 0;
    $updatedAtWib = $campaign->updated_at?->copy()->timezone('Asia/Jakarta');
@endphp

@pushOnce('head')
    @if ($isActiveCampaign && config('services.midtrans.client_key'))
        <script
            src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('services.midtrans.client_key') }}"
            defer
        ></script>
    @endif
@endPushOnce

@section('content')
    <div id="campaign" class="mx-auto flex w-full max-w-7xl flex-col gap-gutter-lg px-gutter-lg pb-section pt-gutter-sm md:px-gutter-xl">
        {{-- Compact Glass Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="inline-flex w-fit max-w-full flex-wrap items-center gap-gutter-sm rounded-full border border-on-surface/20 bg-surface-glass/65 px-gutter-md py-2 font-mono text-label-sm uppercase text-primary-80 backdrop-blur-md">
            <a href="{{ route('home') }}" class="transition-colors duration-state-change hover:text-neon-lime">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('campaigns.index') }}" class="transition-colors duration-state-change hover:text-neon-lime">Campaign</a>
            <span aria-hidden="true">/</span>
            <span class="truncate text-on-surface">{{ $campaign->title }}</span>
        </nav>

        {{-- Main 2-Column Layout --}}
        <div class="grid grid-cols-1 items-start gap-gutter-xl lg:grid-cols-12">
            {{-- Left Column (7 cols): Detail Campaign, Progress, Breakdown & Masked Donor History --}}
            <section aria-label="Detail Campaign" class="flex flex-col gap-gutter-lg lg:col-span-7">
                <div class="flex flex-wrap items-center gap-gutter-sm">
                    @if ($isActiveCampaign)
                        <span class="rounded-full border border-ink-black bg-neon-lime px-3 py-1 font-mono text-label-sm uppercase text-on-neon-lime">
                            Campaign Aktif
                        </span>
                    @else
                        <span class="rounded-full border border-ink-black bg-surface-muted px-3 py-1 font-mono text-label-sm uppercase text-on-surface-muted">
                            Campaign Selesai
                        </span>
                    @endif

                    <span class="rounded-full border border-on-surface/25 bg-surface-glass/70 px-3 py-1 font-mono text-label-sm uppercase tabular-nums text-on-surface-glass">
                        {{ $campaign->paid_donations_count ?? 0 }} donasi terverifikasi
                    </span>
                </div>

                {{-- Giant White Campaign Title --}}
                <h1 class="text-balance font-display text-display-lg-mobile uppercase tracking-tight text-on-surface md:text-display-lg">
                    {{ $campaign->title }}
                </h1>

                {{-- Glassmorphism Campaign Progress, Breakdown & Donor History Card --}}
                <article class="flex flex-col gap-gutter-lg rounded-4xl border border-on-surface/25 bg-surface-glass/65 p-gutter-lg text-on-surface-glass backdrop-blur-md md:p-gutter-xl">
                    {{-- Donation Progress Summary --}}
                    <div class="flex flex-col gap-gutter-md">
                        <div class="flex flex-col justify-between gap-gutter-sm sm:flex-row sm:items-end">
                            <div>
                                <span class="font-mono text-label-sm uppercase text-primary-80">Dana Terkumpul</span>
                                <p class="mt-0.5 font-headline text-headline-lg tabular-nums text-neon-lime">
                                    Rp {{ number_format($currentAmount, 0, ',', '.') }}
                                </p>
                            </div>
                            <div class="sm:text-right">
                                <span class="font-mono text-label-sm uppercase text-primary-80">Target Campaign</span>
                                <p class="mt-0.5 font-headline text-title-lg tabular-nums text-on-surface-glass">
                                    Rp {{ number_format($targetAmount, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        {{-- Thick Neon Lime Progress Bar --}}
                        <div
                            class="h-5 w-full overflow-hidden rounded-full border border-on-surface/25 bg-primary/80 p-1"
                            role="progressbar"
                            aria-valuenow="{{ $progressPercent }}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-label="Progres donasi {{ $campaign->title }}"
                        >
                            <div
                                class="h-full rounded-full bg-neon-lime transition-all"
                                style="width: {{ $progressPercent }}%"
                            ></div>
                        </div>

                        {{-- Meta Metrics Row (Real Database Figures) --}}
                        <div class="grid grid-cols-1 gap-gutter-md border-t border-on-surface/15 pt-gutter-sm sm:grid-cols-3">
                            <div>
                                <span class="block font-mono text-label-sm uppercase text-primary-80">Capaian</span>
                                <span class="font-headline text-title-lg tabular-nums text-on-surface-glass">
                                    {{ $progressPercent }}% tercapai
                                </span>
                            </div>
                            <div>
                                <span class="block font-mono text-label-sm uppercase text-primary-80">Donatur Lunas</span>
                                <span class="font-headline text-title-lg tabular-nums text-on-surface-glass">
                                    {{ $campaign->paid_donations_count ?? 0 }}
                                </span>
                            </div>
                            <div>
                                <span class="block font-mono text-label-sm uppercase text-primary-80">Sisa Kebutuhan Dana</span>
                                <span class="font-headline text-title-lg tabular-nums text-on-surface-glass">
                                    Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                                </span>
                                @if ($remainingAmount <= 0)
                                    <span class="mt-0.5 block font-mono text-label-sm uppercase text-neon-lime">
                                        Target kebutuhan telah terpenuhi
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Description & Rincian Kebutuhan Dana --}}
                    <div class="flex flex-col gap-gutter-md border-t border-on-surface/15 pt-gutter-md">
                        <div class="flex flex-col gap-gutter-xs">
                            <h2 class="font-headline text-title-lg text-on-surface-glass">Deskripsi Campaign</h2>
                            <p class="whitespace-pre-line font-body text-body-lg leading-relaxed text-on-surface/90">
                                {{ $campaign->description }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-on-surface/15 bg-primary/55 p-gutter-md">
                            <div class="flex flex-wrap items-center justify-between gap-gutter-xs">
                                <h2 class="font-headline text-title-md text-on-surface-glass">Rincian Kebutuhan Dana</h2>
                                @if ($updatedAtWib)
                                    <span class="font-mono text-label-sm uppercase text-primary-80">
                                        Diperbarui <time datetime="{{ $campaign->updated_at->toIso8601String() }}">{{ $updatedAtWib->format('d M Y, H:i') }} WIB</time>
                                    </span>
                                @endif
                            </div>

                            <dl class="mt-gutter-sm grid grid-cols-1 gap-gutter-sm sm:grid-cols-2">
                                <div class="rounded-lg border border-on-surface/15 bg-surface-glass/60 px-gutter-md py-3">
                                    <dt class="font-mono text-label-sm uppercase text-primary-80">Target Kebutuhan</dt>
                                    <dd class="mt-0.5 font-headline text-title-md tabular-nums text-on-surface-glass">
                                        Rp {{ number_format($targetAmount, 0, ',', '.') }}
                                    </dd>
                                </div>
                                <div class="rounded-lg border border-on-surface/15 bg-surface-glass/60 px-gutter-md py-3">
                                    <dt class="font-mono text-label-sm uppercase text-primary-80">Terverifikasi Lunas</dt>
                                    <dd class="mt-0.5 font-headline text-title-md tabular-nums text-neon-lime">
                                        Rp {{ number_format($currentAmount, 0, ',', '.') }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    {{-- Donor History List (Masked Gmail format: raf***@gmail.com) --}}
                    <div class="flex flex-col gap-gutter-md border-t border-on-surface/15 pt-gutter-md">
                        <div class="flex flex-wrap items-center justify-between gap-gutter-sm">
                            <div>
                                <h2 class="font-headline text-title-lg text-on-surface-glass">Riwayat Donatur Terbaru</h2>
                                <p class="mt-0.5 font-body text-body-md text-primary-80">
                                    Menampilkan donasi berstatus paid (email disensor demi privasi).
                                </p>
                            </div>
                            <span class="rounded-full border border-ink-black bg-neon-lime px-3 py-1 font-mono text-label-sm uppercase tabular-nums text-on-neon-lime">
                                {{ $campaign->paid_donations_count ?? 0 }} Lunas
                            </span>
                        </div>

                        @if ($recentDonations->isEmpty())
                            <div class="rounded-xl border border-dashed border-on-surface/30 bg-primary/50 px-gutter-lg py-gutter-xl text-center">
                                <p class="font-headline text-title-md text-on-surface-glass">Belum ada donatur terverifikasi.</p>
                                <p class="mt-1 font-body text-body-md text-primary-80">
                                    @if ($isActiveCampaign)
                                        Gunakan formulir Donasi Cepat di samping untuk menjadi donatur pertama pada campaign ini.
                                    @else
                                        Tidak ada catatan donasi terverifikasi untuk campaign ini.
                                    @endif
                                </p>
                            </div>
                        @else
                            <ul class="flex flex-col gap-gutter-sm">
                                @foreach ($recentDonations as $donation)
                                    @php
                                        $donatedAtWib = $donation->created_at?->copy()->timezone('Asia/Jakarta');
                                        $maskedEmail = $donation->maskedDonorEmail();
                                    @endphp
                                    <li class="flex items-center justify-between gap-gutter-md rounded-xl border border-on-surface/15 bg-primary/55 px-gutter-md py-3">
                                        <div class="flex min-w-0 items-center gap-gutter-sm">
                                            <span
                                                class="flex size-9 shrink-0 items-center justify-center rounded-full border border-ink-black font-mono text-label-sm uppercase {{ $loop->odd ? 'bg-neon-lime text-on-neon-lime' : 'bg-surface-card text-on-surface-card' }}"
                                                aria-hidden="true"
                                            >
                                                {{ mb_substr($maskedEmail, 0, 1) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate font-mono text-mono-md text-on-surface-glass">
                                                    {{ $maskedEmail }}
                                                </p>
                                                @if ($donatedAtWib)
                                                    <p class="font-mono text-label-sm tabular-nums text-primary-80">
                                                        <time datetime="{{ $donation->created_at->toIso8601String() }}">
                                                            {{ $donatedAtWib->format('d M Y, H:i') }} WIB
                                                        </time>
                                                    </p>
                                                @endif
                                            </div>
                                        </div>

                                        <span class="shrink-0 font-headline text-title-md tabular-nums text-neon-lime">
                                            Rp {{ number_format((float) $donation->amount, 0, ',', '.') }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </article>
            </section>

            {{-- Right Column (5 cols): Sticky White Solid Neo-Brutalism Guest Checkout Form --}}
            <aside aria-labelledby="direct-donation-heading" class="lg:sticky lg:top-24 lg:col-span-5">
                @if ($isActiveCampaign)
                    <form
                        id="direct-donation-form"
                        action="{{ route('donations.store') }}"
                        method="POST"
                        class="relative flex flex-col gap-gutter-lg rounded-4xl border-4 border-ink-black bg-surface-card p-gutter-lg text-on-surface-card sm:p-gutter-xl"
                        novalidate
                    >
                        <input type="hidden" name="campaign_id" id="direct-campaign-id" value="{{ $campaign->id }}">
                        <input type="hidden" name="amount" id="direct-donation-amount" value="50000">

                        <div class="flex flex-col gap-gutter-xs">
                            <span class="w-fit rounded-full bg-surface-muted px-3 py-1 font-mono text-label-sm uppercase text-primary">
                                Tanpa Login
                            </span>
                            <h2 id="direct-donation-heading" class="mt-1 font-headline text-headline-md text-on-surface-card">
                                Donasi Cepat
                            </h2>
                            <p class="font-body text-body-md text-on-surface-card/80">
                                Salurkan bantuan langsung untuk <strong class="font-semibold text-on-surface-card">{{ $campaign->title }}</strong> tanpa perlu membuat akun.
                            </p>
                        </div>

                        <div
                            id="direct-donation-feedback"
                            class="hidden rounded-xl border-2 border-ink-black px-gutter-md py-3 font-body text-body-md font-semibold"
                            role="status"
                            aria-live="polite"
                        ></div>

                        {{-- Email Gmail Field --}}
                        <div class="flex flex-col gap-gutter-sm">
                            <label for="direct-donor-email" class="font-headline text-label-lg text-on-surface-card">
                                Email Gmail Anda
                            </label>
                            <input
                                id="direct-donor-email"
                                name="donor_email"
                                type="email"
                                required
                                autocomplete="email"
                                placeholder="nama@gmail.com"
                                class="min-h-12 w-full rounded-xl border-2 border-ink-black bg-surface-card px-gutter-md py-3 font-body text-body-lg text-on-surface-card placeholder:text-on-surface-card/55 focus:border-primary focus:outline-none focus:ring-2 focus:ring-neon-lime"
                            >
                            <p data-error-for="donor_email" class="hidden font-label text-label-md font-bold text-status-down"></p>
                        </div>

                        {{-- Quick Nominal Capsule Options + Toggleable Custom Nominal --}}
                        <div class="flex flex-col gap-gutter-sm">
                            <span class="font-headline text-label-lg text-on-surface-card">Pilih Nominal Cepat</span>
                            <div class="grid grid-cols-2 gap-gutter-sm sm:grid-cols-4" role="group" aria-label="Pilihan nominal donasi">
                                @foreach ([10000 => '10k', 50000 => '50k', 100000 => '100k'] as $presetValue => $presetLabel)
                                    @php
                                        $isDefaultSelected = $presetValue === 50000;
                                    @endphp
                                    <button
                                        type="button"
                                        data-direct-preset="{{ $presetValue }}"
                                        aria-pressed="{{ $isDefaultSelected ? 'true' : 'false' }}"
                                        class="min-h-11 rounded-full border-2 border-ink-black px-gutter-md py-2.5 font-headline text-label-lg tabular-nums transition-colors duration-state-change {{ $isDefaultSelected ? 'bg-neon-lime text-on-neon-lime' : 'bg-surface-card text-on-surface-card hover:bg-neon-lime hover:text-on-neon-lime' }}"
                                    >
                                        {{ $presetLabel }}
                                    </button>
                                @endforeach

                                <button
                                    type="button"
                                    data-direct-preset="custom"
                                    aria-pressed="false"
                                    class="min-h-11 rounded-full border-2 border-ink-black bg-surface-card px-gutter-md py-2.5 font-headline text-label-lg text-on-surface-card transition-colors duration-state-change hover:bg-neon-lime hover:text-on-neon-lime"
                                >
                                    Lainnya
                                </button>
                            </div>

                            {{-- Optional Custom Nominal Input (shown when Lainnya clicked) --}}
                            <div id="custom-amount-wrap" class="mt-gutter-xs hidden">
                                <label for="direct-custom-amount" class="mb-1 block font-label text-label-md text-on-surface-card">
                                    Masukkan Nominal Lainnya (Rp, minimal 10.000)
                                </label>
                                <input
                                    id="direct-custom-amount"
                                    type="number"
                                    min="10000"
                                    step="1000"
                                    placeholder="Contoh: 250000"
                                    class="min-h-11 w-full rounded-xl border-2 border-ink-black bg-surface-card px-gutter-md py-2.5 font-mono text-mono-md tabular-nums text-on-surface-card placeholder:text-on-surface-card/55 focus:border-primary focus:outline-none focus:ring-2 focus:ring-neon-lime"
                                >
                            </div>

                            <p data-error-for="amount" class="hidden font-label text-label-md font-bold text-status-down"></p>
                            <p data-error-for="campaign_id" class="hidden font-label text-label-md font-bold text-status-down"></p>
                        </div>

                        {{-- Giant Neon Lime Submit Button with Round 'SECURE' Sticker on Corner --}}
                        <div class="relative pt-gutter-md">
                            <div
                                class="pointer-events-none absolute -right-2 -top-2 z-10 flex size-16 rotate-12 select-none flex-col items-center justify-center rounded-full border-2 border-ink-black bg-surface-card"
                                aria-hidden="true"
                            >
                                <span class="material-symbols-outlined text-body-lg leading-none text-ink-black" aria-hidden="true">verified_user</span>
                                <span class="mt-0.5 font-mono text-label-sm uppercase leading-none text-ink-black">SECURE</span>
                            </div>

                            <button
                                id="direct-donation-submit"
                                type="submit"
                                class="inline-flex min-h-14 w-full items-center justify-center gap-gutter-sm rounded-full border-2 border-ink-black bg-neon-lime py-4 pl-gutter-lg pr-14 font-headline text-label-lg text-on-neon-lime transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60"
                            >
                                <span>Kirim Donasi (Midtrans Snap)</span>
                            </button>
                        </div>

                        {{-- Small Receipt Note Below Button --}}
                        <p class="text-pretty text-center font-body text-body-md text-on-surface-card/80">
                            Kuitansi digital dengan Nomor Bukti Donasi NanoID akan dikirim ke email Anda setelah pembayaran terverifikasi.
                        </p>
                    </form>
                @else
                    <div class="flex flex-col gap-gutter-md rounded-4xl border-4 border-ink-black bg-surface-card p-gutter-lg text-on-surface-card sm:p-gutter-xl">
                        <span class="w-fit rounded-full bg-surface-muted px-3 py-1 font-mono text-label-sm uppercase text-primary">
                            Status Penggalangan Dana
                        </span>
                        <h2 id="direct-donation-heading" class="font-headline text-headline-md text-on-surface-card">
                            Penggalangan Dana Selesai
                        </h2>
                        <p class="font-body text-body-md leading-relaxed text-on-surface-card/80">
                            Campaign ini sudah tidak menerima donasi baru. Total dana terverifikasi yang terkumpul sebesar <strong class="font-bold text-on-surface-card">Rp {{ number_format($currentAmount, 0, ',', '.') }}</strong>.
                        </p>
                        <a
                            href="{{ route('campaigns.index') }}"
                            class="mt-gutter-xs inline-flex min-h-12 w-full items-center justify-center gap-gutter-sm rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-3 font-headline text-label-lg text-on-neon-lime transition-transform duration-state-change hover:-translate-y-0.5 hover:bg-secondary-95"
                        >
                            <span>Lihat Campaign Aktif Lainnya</span>
                            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_forward</span>
                        </a>
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection

@if ($isActiveCampaign)
    @pushOnce('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('direct-donation-form');
                const campaignIdInput = document.getElementById('direct-campaign-id');
                const emailInput = document.getElementById('direct-donor-email');
                const amountHiddenInput = document.getElementById('direct-donation-amount');
                const customAmountWrap = document.getElementById('custom-amount-wrap');
                const customAmountInput = document.getElementById('direct-custom-amount');
                const submitButton = document.getElementById('direct-donation-submit');
                const feedbackBox = document.getElementById('direct-donation-feedback');
                const presetButtons = Array.from(document.querySelectorAll('[data-direct-preset]'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

                if (! form) {
                    return;
                }

                const setActivePreset = (presetValue) => {
                    const isCustom = presetValue === 'custom';

                    presetButtons.forEach((button) => {
                        const isSelected = button.dataset.directPreset === presetValue;
                        button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                        button.classList.toggle('bg-neon-lime', isSelected);
                        button.classList.toggle('text-on-neon-lime', isSelected);
                        button.classList.toggle('bg-surface-card', ! isSelected);
                        button.classList.toggle('text-on-surface-card', ! isSelected);
                    });

                    if (customAmountWrap) {
                        customAmountWrap.classList.toggle('hidden', ! isCustom);
                    }

                    if (isCustom) {
                        amountHiddenInput.value = customAmountInput?.value.trim() ?? '';
                        customAmountInput?.focus();
                    } else {
                        amountHiddenInput.value = presetValue;
                    }
                };

                const clearErrors = () => {
                    form.querySelectorAll('[data-error-for]').forEach((el) => {
                        el.textContent = '';
                        el.classList.add('hidden');
                    });
                };

                const showFeedback = (type, message) => {
                    const prefix = type === 'success' ? 'Berhasil: ' : 'Perhatian: ';
                    feedbackBox.textContent = `${prefix}${message}`;
                    feedbackBox.classList.remove(
                        'hidden',
                        'bg-neon-lime', 'text-on-neon-lime',
                        'bg-surface-muted', 'text-status-down',
                    );

                    if (type === 'success') {
                        feedbackBox.classList.add('bg-neon-lime', 'text-on-neon-lime');
                    } else {
                        feedbackBox.classList.add('bg-surface-muted', 'text-status-down');
                    }
                };

                const hideFeedback = () => {
                    feedbackBox.textContent = '';
                    feedbackBox.classList.add('hidden');
                };

                presetButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        setActivePreset(button.dataset.directPreset ?? '50000');
                    });
                });

                customAmountInput?.addEventListener('input', () => {
                    amountHiddenInput.value = customAmountInput.value.trim();
                });

                form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    clearErrors();
                    hideFeedback();

                    submitButton.disabled = true;
                    const labelEl = submitButton.querySelector('span');
                    const originalLabel = labelEl ? labelEl.textContent : 'Kirim Donasi (Midtrans Snap)';
                    if (labelEl) {
                        labelEl.textContent = 'Memproses...';
                    }

                    try {
                        const rawAmount = amountHiddenInput.value.trim();
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({
                                campaign_id: campaignIdInput.value === '' ? null : Number(campaignIdInput.value),
                                donor_email: emailInput.value.trim(),
                                amount: rawAmount === '' ? null : Number(rawAmount),
                            }),
                        });

                        const payload = await response.json().catch(() => ({}));

                        if (response.ok) {
                            const receiptToken = payload?.data?.receipt_token ?? payload?.receipt_token ?? '';
                            const receiptSuffix = receiptToken ? ` (Nomor Bukti Donasi: ${receiptToken})` : '';
                            const snapToken = payload?.snap_token ?? payload?.data?.snap_token;

                            emailInput.value = '';
                            if (customAmountInput) {
                                customAmountInput.value = '';
                            }
                            setActivePreset('50000');

                            if (snapToken && typeof window.snap !== 'undefined') {
                                window.snap.pay(snapToken, {
                                    onSuccess: () => {
                                        window.location.reload();
                                    },
                                    onPending: () => {
                                        showFeedback('success', `Donasi${receiptSuffix} berhasil dibuat dan menunggu pembayaran Anda.`);
                                    },
                                    onError: () => {
                                        showFeedback('error', 'Pembayaran gagal diproses oleh Midtrans. Silakan coba lagi.');
                                    },
                                    onClose: () => {
                                        showFeedback('error', 'Popup pembayaran ditutup sebelum transaksi selesai.');
                                    },
                                });

                                return;
                            }

                            showFeedback(
                                'success',
                                `${payload.message ?? 'Donasi berhasil dibuat.'}${receiptSuffix} Cek email Anda untuk rincian pembayaran.`,
                            );

                            return;
                        }

                        if (response.status === 422 && payload.errors) {
                            Object.entries(payload.errors).forEach(([field, messages]) => {
                                const errorEl = form.querySelector(`[data-error-for="${field}"]`);
                                if (errorEl && Array.isArray(messages) && messages.length > 0) {
                                    errorEl.textContent = messages[0];
                                    errorEl.classList.remove('hidden');
                                }
                            });

                            showFeedback('error', 'Mohon periksa kembali email dan nominal donasi Anda.');

                            return;
                        }

                        showFeedback('error', payload.message ?? 'Terjadi kesalahan saat memproses donasi.');
                    } catch {
                        showFeedback('error', 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.');
                    } finally {
                        submitButton.disabled = false;
                        if (labelEl) {
                            labelEl.textContent = originalLabel;
                        }
                    }
                });
            });
        </script>
    @endPushOnce
@endif
