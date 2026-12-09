@extends('layouts.admin')

@section('title', 'Kelola Donasi | Admin ' . config('app.name', 'Niskala'))
@section('page_title', 'Kelola Donasi')
@section('page_subtitle', 'Pantau seluruh riwayat transaksi donasi, filter berdasarkan status pembayaran, dan tandai paid secara manual bila diperlukan.')

@section('content')
    @php
        $statusTabs = [
            [
                'key' => 'all',
                'label' => 'Semua',
                'count' => $allCount,
                'url' => route('admin.donations.index'),
            ],
            [
                'key' => \App\Models\Donation::STATUS_PAID,
                'label' => 'Paid',
                'count' => $paidCount,
                'url' => route('admin.donations.index', ['status' => \App\Models\Donation::STATUS_PAID]),
            ],
            [
                'key' => \App\Models\Donation::STATUS_PENDING,
                'label' => 'Pending',
                'count' => $pendingCount,
                'url' => route('admin.donations.index', ['status' => \App\Models\Donation::STATUS_PENDING]),
            ],
        ];
    @endphp

    <div class="flex flex-col gap-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm">
                <span class="text-xs font-semibold text-ink-muted">Total Semua Transaksi</span>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-ink">{{ $allCount }}</p>
            </div>
            <div class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm">
                <span class="text-xs font-semibold text-ink-muted">Terverifikasi Lunas (Paid)</span>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-brand-primary">{{ $paidCount }}</p>
            </div>
            <div class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm">
                <span class="text-xs font-semibold text-ink-muted">Menunggu Pembayaran (Pending)</span>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-brand-accent-text">{{ $pendingCount }}</p>
            </div>
        </div>

        <section aria-label="Tabel manajemen donasi" class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-surface-border pb-4">
                <div>
                    <h2 class="text-base font-bold text-ink">Riwayat Transaksi Donasi</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Menandai transaksi menjadi <strong>paid</strong> secara manual otomatis menambah dana terkumpul pada campaign terkait.
                    </p>
                </div>

                <nav aria-label="Filter status pembayaran donasi" class="flex flex-wrap items-center gap-2">
                    @foreach ($statusTabs as $tab)
                        @php
                            $isCurrent = $status === $tab['key'];
                        @endphp
                        <a
                            href="{{ $tab['url'] }}"
                            @if ($isCurrent) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold transition {{ $isCurrent ? 'bg-brand-primary text-surface-card shadow-sm' : 'border border-input-border bg-surface text-ink hover:border-brand-primary hover:text-brand-primary' }}"
                        >
                            <span>{{ $tab['label'] }}</span>
                            <span class="rounded px-1.5 py-0.5 text-xs tabular-nums {{ $isCurrent ? 'bg-brand-primary-dark text-surface-card' : 'bg-surface-card text-ink-muted' }}">
                                {{ $tab['count'] }}
                            </span>
                        </a>
                    @endforeach
                </nav>
            </div>

            @if ($donations->isEmpty())
                <div class="py-12 text-center">
                    <p class="text-sm font-bold text-ink">Tidak ada transaksi donasi pada filter ini.</p>
                    @if ($status !== 'all')
                        <div class="mt-4">
                            <a
                                href="{{ route('admin.donations.index') }}"
                                class="inline-flex min-h-11 items-center rounded-lg bg-brand-primary px-4 py-2 text-xs font-bold text-surface-card hover:bg-brand-primary-dark"
                            >
                                Tampilkan Semua Donasi
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <div class="mt-4 max-h-[500px] overflow-x-auto overflow-y-auto rounded-lg border border-surface-border">
                    <table class="w-full min-w-[960px] border-collapse text-left text-sm">
                        <thead class="sticky top-0 z-20 border-b-2 border-surface-border bg-white">
                            <tr class="text-xs font-bold text-ink-muted">
                                <th class="whitespace-nowrap bg-white px-4 py-3 shadow-[inset_0_-2px_0_0_var(--color-surface-border)]">Nomor Bukti</th>
                                <th class="whitespace-nowrap bg-white px-4 py-3 shadow-[inset_0_-2px_0_0_var(--color-surface-border)]">Email Donatur</th>
                                <th class="whitespace-nowrap bg-white px-4 py-3 shadow-[inset_0_-2px_0_0_var(--color-surface-border)]">Campaign</th>
                                <th class="whitespace-nowrap bg-white px-4 py-3 text-right shadow-[inset_0_-2px_0_0_var(--color-surface-border)]">Nominal</th>
                                <th class="whitespace-nowrap bg-white px-4 py-3 text-center shadow-[inset_0_-2px_0_0_var(--color-surface-border)]">Status</th>
                                <th class="whitespace-nowrap bg-white px-4 py-3 text-right shadow-[inset_0_-2px_0_0_var(--color-surface-border)]">Waktu (WIB)</th>
                                <th class="whitespace-nowrap bg-white px-4 py-3 text-center shadow-[inset_0_-2px_0_0_var(--color-surface-border)]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($donations as $donation)
                                @php
                                    $isPaid = $donation->status_pembayaran === \App\Models\Donation::STATUS_PAID;
                                @endphp
                                <tr>
                                    <td class="max-w-[100px] truncate px-4 py-3 font-mono text-xs font-bold tabular-nums text-ink">
                                        @if ($donation->receipt_token)
                                            <a
                                                href="{{ route('donation.receipt', $donation->receipt_token) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="{{ $donation->receipt_token }}"
                                                class="block max-w-[100px] truncate text-brand-primary underline-offset-2 transition hover:underline"
                                            >
                                                {{ $donation->receipt_token }}
                                            </a>
                                        @else
                                            <span class="text-ink-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-semibold text-ink">{{ $donation->donor_email }}</td>
                                    <td class="min-w-[250px] max-w-sm whitespace-normal px-4 py-3 text-ink-muted">
                                        {{ $donation->campaign?->title ?? 'Campaign #' . $donation->campaign_id }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-ink">
                                        Rp {{ number_format((float) $donation->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $isPaid ? 'bg-brand-primary-soft text-brand-primary' : 'bg-brand-accent-soft text-brand-accent-text' }}">
                                            {{ strtoupper($donation->status_pembayaran) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink-muted">
                                        {{ $donation->created_at?->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if (! $isPaid)
                                            <form
                                                method="POST"
                                                action="{{ route('admin.donations.mark-paid', $donation) }}"
                                                class="inline-block"
                                                onsubmit="return confirm('Tandai donasi Rp {{ number_format((float) $donation->amount, 0, ',', '.') }} dari {{ addslashes($donation->donor_email) }} sebagai paid?');"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-11 items-center rounded-lg bg-brand-accent px-3.5 py-2 text-xs font-bold text-accent-ink shadow-sm transition hover:bg-brand-accent-hover"
                                                >
                                                    Tandai Paid
                                                </button>
                                            </form>
                                        @else
                                            <span class="inline-flex items-center rounded-md bg-brand-primary-soft px-2.5 py-1 text-xs font-semibold text-brand-primary">
                                                Terverifikasi
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($donations->hasPages())
                    <div class="mt-5 border-t border-surface-border pt-4">
                        {{ $donations->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
