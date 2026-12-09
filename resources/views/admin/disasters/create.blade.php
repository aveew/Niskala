@extends('layouts.admin')

@section('title', 'Tambah Kejadian Darurat Manual | Admin ' . config('app.name', 'Niskala'))
@section('page_title', 'Tambah Kejadian Darurat Manual')
@section('page_subtitle', 'Masukkan laporan bencana darurat secara manual agar langsung tampil di peta 3D dan daftar pantauan.')

@section('content')
    <div class="mx-auto max-w-3xl">
        <section aria-labelledby="create-disaster-heading" class="rounded-xl border border-surface-border bg-surface-card p-6 shadow-sm sm:p-8">
            <div class="flex items-center justify-between gap-3 border-b border-surface-border pb-4">
                <h2 id="create-disaster-heading" class="text-base font-bold text-ink">
                    Formulir Kejadian Bencana Manual
                </h2>
                <a href="{{ route('admin.disasters.index') }}" class="text-xs font-bold text-brand-primary hover:underline">
                    &larr; Kembali ke Daftar Bencana
                </a>
            </div>

            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-lg border border-brand-accent-border bg-brand-accent-soft px-4 py-3 text-sm font-medium text-brand-accent-text">
                    Perhatian: Mohon periksa kembali data kejadian dan koordinat yang dimasukkan.
                </div>
            @endif

            <form method="POST" action="{{ route('admin.disasters.store') }}" class="mt-6 flex flex-col gap-5">
                @csrf

                <div class="flex flex-col gap-1.5">
                    <label for="disaster-name" class="text-sm font-semibold text-ink">Nama / Jenis Bencana</label>
                    <input
                        id="disaster-name"
                        name="nama_bencana"
                        type="text"
                        value="{{ old('nama_bencana') }}"
                        required
                        placeholder="Contoh: Banjir Bandang Kabupaten Demak"
                        class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted focus:border-brand-primary"
                    >
                    @error('nama_bencana')
                        <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="disaster-location" class="text-sm font-semibold text-ink">Lokasi / Wilayah</label>
                        <input
                            id="disaster-location"
                            name="lokasi"
                            type="text"
                            value="{{ old('lokasi') }}"
                            required
                            placeholder="Contoh: Demak, Jawa Tengah"
                            class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted focus:border-brand-primary"
                        >
                        @error('lokasi')
                            <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="disaster-source" class="text-sm font-semibold text-ink">Kategori / Sumber</label>
                        <select
                            id="disaster-source"
                            name="sumber_api"
                            required
                            class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm text-ink focus:border-brand-primary"
                        >
                            <option value="{{ \App\Services\DisasterApiService::SOURCE_MANUAL }}" @selected(old('sumber_api', \App\Services\DisasterApiService::SOURCE_MANUAL) === \App\Services\DisasterApiService::SOURCE_MANUAL)>
                                Manual Admin (Nasional)
                            </option>
                            <option value="{{ \App\Services\DisasterApiService::SOURCE_PETABENCANA }}" @selected(old('sumber_api') === \App\Services\DisasterApiService::SOURCE_PETABENCANA)>
                                PetaBencana.id (Nasional)
                            </option>
                            <option value="{{ \App\Services\DisasterApiService::SOURCE_GDACS }}" @selected(old('sumber_api') === \App\Services\DisasterApiService::SOURCE_GDACS)>
                                GDACS (Internasional)
                            </option>
                        </select>
                        @error('sumber_api')
                            <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="disaster-lat" class="text-sm font-semibold text-ink">Latitude (-90 s.d. 90)</label>
                        <input
                            id="disaster-lat"
                            name="koordinat_lat"
                            type="number"
                            step="any"
                            min="-90"
                            max="90"
                            value="{{ old('koordinat_lat') }}"
                            required
                            placeholder="-6.8909"
                            class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm tabular-nums text-ink placeholder:text-ink-muted focus:border-brand-primary"
                        >
                        @error('koordinat_lat')
                            <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="disaster-lng" class="text-sm font-semibold text-ink">Longitude (-180 s.d. 180)</label>
                        <input
                            id="disaster-lng"
                            name="koordinat_lng"
                            type="number"
                            step="any"
                            min="-180"
                            max="180"
                            value="{{ old('koordinat_lng') }}"
                            required
                            placeholder="110.6396"
                            class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm tabular-nums text-ink placeholder:text-ink-muted focus:border-brand-primary"
                        >
                        @error('koordinat_lng')
                            <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="disaster-time" class="text-sm font-semibold text-ink">Waktu Kejadian (WIB)</label>
                        <input
                            id="disaster-time"
                            name="waktu_kejadian"
                            type="datetime-local"
                            value="{{ old('waktu_kejadian', now()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}"
                            required
                            class="min-h-11 w-full rounded-lg border border-input-border bg-surface px-3.5 py-2.5 text-sm tabular-nums text-ink focus:border-brand-primary"
                        >
                        @error('waktu_kejadian')
                            <p class="text-xs font-semibold text-brand-accent-text">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-surface-border pt-5">
                    <a
                        href="{{ route('admin.disasters.index') }}"
                        class="inline-flex min-h-11 items-center rounded-lg border border-input-border bg-surface-card px-5 py-2.5 text-sm font-semibold text-ink transition hover:border-brand-primary hover:text-brand-primary"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center rounded-lg bg-brand-primary px-6 py-2.5 text-sm font-bold text-surface-card shadow-sm transition hover:bg-brand-primary-dark"
                    >
                        Simpan Kejadian
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
