@extends('layouts.admin')

@section('title', 'Edit Campaign | Admin ' . config('app.name', 'Niskala'))
@section('page_title', 'Edit Campaign')
@section('page_subtitle', 'Perbarui judul, deskripsi, target dana, atau status penggalangan dana.')

@section('content')
    <div class="mx-auto max-w-3xl">
        <section aria-labelledby="edit-campaign-heading" class="rounded-xl border border-surface-border bg-surface-card p-6 shadow-sm sm:p-8">
            <div class="flex items-center justify-between gap-3 border-b border-surface-border pb-4">
                <div>
                    <h2 id="edit-campaign-heading" class="text-base font-bold text-ink">
                        Ubah Data Campaign
                    </h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Slug publik: <code>/campaign/{{ $campaign->slug }}</code></p>
                </div>
                <a href="{{ route('admin.campaigns.index') }}" class="text-xs font-bold text-brand-primary hover:underline">
                    &larr; Kembali ke Daftar
                </a>
            </div>

            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-lg border border-brand-accent-border bg-brand-accent-soft px-4 py-3 text-sm font-medium text-brand-accent-text">
                    Perhatian: Mohon periksa kembali isian formulir di bawah ini.
                </div>
            @endif

            <form method="POST" action="{{ route('admin.campaigns.update', $campaign) }}" class="mt-6 flex flex-col gap-5">
                @csrf
                @method('PUT')

                <div class="flex flex-col gap-1.5">
                    <label for="campaign-title" class="text-sm font-semibold text-ink">Judul Campaign</label>
                    <input
                        id="campaign-title"
                        name="title"
                        type="text"
                        value="{{ old('title', $campaign->title) }}"
                        required
                        class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm text-ink focus:border-brand-primary"
                    >
                    @error('title')
                        <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="campaign-description" class="text-sm font-semibold text-ink">Deskripsi &amp; Kebutuhan Bantuan</label>
                    <textarea
                        id="campaign-description"
                        name="description"
                        rows="5"
                        required
                        class="w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm leading-relaxed text-ink focus:border-brand-primary"
                    >{{ old('description', $campaign->description) }}</textarea>
                    @error('description')
                        <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="campaign-target" class="text-sm font-semibold text-ink">Target Dana (Rp)</label>
                        <input
                            id="campaign-target"
                            name="target_amount"
                            type="number"
                            min="100000"
                            step="10000"
                            value="{{ old('target_amount', (int) $campaign->target_amount) }}"
                            required
                            class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm tabular-nums text-ink focus:border-brand-primary"
                        >
                        @error('target_amount')
                            <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="campaign-status" class="text-sm font-semibold text-ink">Status Campaign</label>
                        <select
                            id="campaign-status"
                            name="status"
                            required
                            class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm text-ink focus:border-brand-primary"
                        >
                            <option value="{{ \App\Models\Campaign::STATUS_ACTIVE }}" @selected(old('status', $campaign->status) === \App\Models\Campaign::STATUS_ACTIVE)>
                                Active (Tampil &amp; Menerima Donasi)
                            </option>
                            <option value="{{ \App\Models\Campaign::STATUS_CLOSED }}" @selected(old('status', $campaign->status) === \App\Models\Campaign::STATUS_CLOSED)>
                                Closed (Ditutup / Selesai)
                            </option>
                            <option value="{{ \App\Models\Campaign::STATUS_DRAFT }}" @selected(old('status', $campaign->status) === \App\Models\Campaign::STATUS_DRAFT)>
                                Draft (Internal / Belum Publik)
                            </option>
                        </select>
                        @error('status')
                            <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="rounded-lg bg-surface p-4 text-xs text-ink-muted">
                    Dana terkumpul saat ini: <strong class="font-bold tabular-nums text-ink">Rp {{ number_format((float) $campaign->current_amount, 0, ',', '.') }}</strong> (diperbarui otomatis dari transaksi donasi berstatus paid).
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-surface-border pt-5">
                    <a
                        href="{{ route('admin.campaigns.index') }}"
                        class="inline-flex min-h-11 items-center rounded-lg border border-input-border bg-surface-card px-5 py-2.5 text-sm font-semibold text-ink transition hover:border-brand-primary hover:text-brand-primary"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center rounded-lg bg-brand-primary px-6 py-2.5 text-sm font-bold text-surface-card shadow-sm transition hover:bg-brand-primary-dark"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
