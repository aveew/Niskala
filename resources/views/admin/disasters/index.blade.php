@extends('layouts.admin')

@section('title', 'Kelola Bencana | Admin ' . config('app.name', 'Niskala'))
@section('page_title', 'Kelola Bencana (7 Hari Terakhir)')
@section('page_subtitle', 'Sinkronkan API PetaBencana.id & GDACS secara manual, tambahkan kejadian darurat, atau hapus data.')

@section('content')
    <div class="flex flex-col gap-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm">
                <span class="text-xs font-semibold text-ink-muted">Total Kejadian (7 Hari)</span>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-ink">{{ $disasterEvents->count() }}</p>
            </div>
            <div class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm">
                <span class="text-xs font-semibold text-ink-muted">Nasional (PetaBencana &amp; Manual)</span>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-brand-primary">{{ $nationalCount }}</p>
            </div>
            <div class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm">
                <span class="text-xs font-semibold text-ink-muted">Internasional (GDACS)</span>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-brand-accent-text">{{ $internationalCount }}</p>
            </div>
        </div>

        <section aria-label="Daftar kejadian bencana 7 hari terakhir" class="rounded-xl border border-surface-border bg-surface-card p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-surface-border pb-4">
                <div>
                    <h2 class="text-base font-bold text-ink">Kejadian Bencana 7 Hari Terakhir</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Cron otomatis berjalan setiap 15 menit, atau picu pembaruan manual kapan saja.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.disasters.sync') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center rounded-lg bg-brand-primary px-4 py-2 text-xs font-bold text-surface-card shadow-sm transition hover:bg-brand-primary-dark"
                        >
                            Sinkronkan API Sekarang
                        </button>
                    </form>

                    <a
                        href="{{ route('admin.disasters.create') }}"
                        class="inline-flex min-h-11 items-center rounded-lg bg-brand-accent px-4 py-2 text-xs font-bold text-accent-ink shadow-sm transition hover:bg-brand-accent-hover"
                    >
                        + Tambah Kejadian Manual
                    </a>
                </div>
            </div>

            @if ($disasterEvents->isEmpty())
                <div class="py-12 text-center">
                    <p class="text-sm font-bold text-ink">Belum ada kejadian bencana dalam 7 hari terakhir.</p>
                    <p class="mt-1 text-xs text-ink-muted">Klik tombol Sinkronkan API Sekarang atau tambahkan kejadian darurat secara manual.</p>
                </div>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[800px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-surface-border text-xs font-bold text-ink-muted">
                                <th class="py-3 pr-4">Kejadian</th>
                                <th class="px-3 py-3">Lokasi</th>
                                <th class="px-3 py-3">Sumber</th>
                                <th class="px-3 py-3">Koordinat</th>
                                <th class="px-3 py-3 text-right">Waktu (WIB)</th>
                                <th class="py-3 pl-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border">
                            @foreach ($disasterEvents as $event)
                                @php
                                    $source = strtolower((string) $event->sumber_api);
                                    $isNational = in_array(
                                        $source,
                                        [\App\Services\DisasterApiService::SOURCE_PETABENCANA, \App\Services\DisasterApiService::SOURCE_MANUAL],
                                        true,
                                    );
                                    $sourceLabel = match ($source) {
                                        \App\Services\DisasterApiService::SOURCE_PETABENCANA => 'PetaBencana.id',
                                        \App\Services\DisasterApiService::SOURCE_MANUAL => 'Manual Admin',
                                        default => 'GDACS',
                                    };
                                @endphp
                                <tr>
                                    <td class="py-3.5 pr-4 font-bold text-ink">{{ $event->nama_bencana }}</td>
                                    <td class="px-3 py-3.5 text-ink-muted">{{ $event->lokasi }}</td>
                                    <td class="px-3 py-3.5">
                                        <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $isNational ? 'bg-brand-primary-soft text-brand-primary' : 'bg-brand-accent-soft text-brand-accent-text' }}">
                                            {{ $sourceLabel }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5 font-mono text-xs tabular-nums text-ink-muted">
                                        {{ number_format((float) $event->koordinat_lat, 4) }}, {{ number_format((float) $event->koordinat_lng, 4) }}
                                    </td>
                                    <td class="px-3 py-3.5 text-right tabular-nums text-ink-muted">
                                        {{ $event->waktu_kejadian?->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    </td>
                                    <td class="py-3.5 pl-3 text-right">
                                        <form
                                            method="POST"
                                            action="{{ route('admin.disasters.destroy', $event) }}"
                                            onsubmit="return confirm('Hapus data bencana {{ addslashes($event->nama_bencana) }}?');"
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
