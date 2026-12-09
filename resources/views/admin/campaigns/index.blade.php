@extends('layouts.admin')

@section('title', 'Kelola Campaign | Admin ' . config('app.name', 'Niskala'))
@section('page_title', 'Kelola Campaign')
@section('page_subtitle', 'Tambah campaign baru, ubah detail dan target dana, atur status active/closed, atau hapus campaign.')

@section('content')
    <section aria-label="Daftar manajemen campaign donasi" class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-surface-border pb-4">
            <div>
                <h2 class="text-base font-bold text-ink">Daftar Campaign ({{ $campaigns->count() }})</h2>
                <p class="mt-0.5 text-xs text-ink-muted">Seluruh program penggalangan dana Niskala.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('campaigns.index') }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-input-border bg-surface px-4 py-2 text-xs font-bold text-ink transition hover:border-brand-primary hover:text-brand-primary"
                >
                    Lihat Publik
                </a>
                <a
                    href="{{ route('admin.campaigns.create') }}"
                    class="inline-flex min-h-11 items-center rounded-lg bg-brand-accent px-4 py-2 text-xs font-bold text-accent-ink shadow-sm transition hover:bg-brand-accent-hover"
                >
                    + Tambah Campaign Baru
                </a>
            </div>
        </div>

        @if ($campaigns->isEmpty())
            <div class="py-12 text-center">
                <p class="text-sm font-bold text-ink">Belum ada campaign yang dibuat.</p>
                <p class="mt-1 text-xs text-ink-muted">Mulai buat campaign tanggap darurat pertama menggunakan tombol di atas.</p>
            </div>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[820px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-surface-border text-xs font-bold text-ink-muted">
                            <th class="py-3 pr-4">Campaign</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">Progres Dana</th>
                            <th class="px-3 py-3 text-right">Donatur</th>
                            <th class="py-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-border">
                        @foreach ($campaigns as $campaign)
                            @php
                                $target = (float) $campaign->target_amount;
                                $current = (float) $campaign->current_amount;
                                $percent = $target > 0 ? min(100, (int) round(($current / $target) * 100)) : 0;
                                $isActive = $campaign->status === \App\Models\Campaign::STATUS_ACTIVE;
                                $nextStatus = $isActive ? \App\Models\Campaign::STATUS_CLOSED : \App\Models\Campaign::STATUS_ACTIVE;
                            @endphp
                            <tr>
                                <td class="max-w-xs py-4 pr-4">
                                    <p class="font-bold text-ink">{{ $campaign->title }}</p>
                                    <p class="mt-0.5 truncate text-xs text-ink-muted">/campaign/{{ $campaign->slug }}</p>
                                </td>
                                <td class="px-3 py-4">
                                    <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $isActive ? 'bg-brand-primary-soft text-brand-primary' : 'border border-surface-border bg-surface text-ink-muted' }}">
                                        {{ ucfirst($campaign->status) }}
                                    </span>
                                </td>
                                <td class="min-w-[200px] px-3 py-4">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold tabular-nums text-ink">
                                            Rp {{ number_format($current, 0, ',', '.') }}
                                        </span>
                                        <span class="font-semibold tabular-nums text-brand-primary">{{ $percent }}%</span>
                                    </div>
                                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-surface-border">
                                        <div class="h-full rounded-full bg-brand-primary" style="width: {{ $percent }}%"></div>
                                    </div>
                                    <p class="mt-1 text-xs tabular-nums text-ink-muted">
                                        Target: Rp {{ number_format($target, 0, ',', '.') }}
                                    </p>
                                </td>
                                <td class="px-3 py-4 text-right font-semibold tabular-nums text-ink">
                                    {{ $campaign->paid_donations_count ?? 0 }}
                                </td>
                                <td class="py-4 pl-3">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a
                                            href="{{ route('admin.campaigns.edit', $campaign) }}"
                                            class="inline-flex min-h-11 items-center rounded-lg border border-input-border bg-surface px-3 py-2 text-xs font-bold text-ink transition hover:border-brand-primary hover:text-brand-primary"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST" action="{{ route('admin.campaigns.status', $campaign) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $nextStatus }}">
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-xs font-bold transition {{ $isActive ? 'border border-brand-accent-border bg-brand-accent-soft text-brand-accent-text hover:border-brand-accent' : 'bg-brand-primary text-surface-card hover:bg-brand-primary-dark' }}"
                                            >
                                                {{ $isActive ? 'Tutup (Closed)' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.campaigns.destroy', $campaign) }}"
                                            onsubmit="return confirm('Hapus campaign {{ addslashes($campaign->title) }}? Semua donasi terkait juga akan ikut terhapus.');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-11 items-center rounded-lg border border-brand-accent-border bg-surface-card px-3 py-2 text-xs font-bold text-brand-accent-text transition hover:bg-brand-accent-soft"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
