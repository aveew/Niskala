@extends('layouts.app')

@section('title', 'Pantauan Bencana 7 Hari Terakhir | ' . config('app.name', 'Niskala'))

@push('head')
    <link href="https://api.mapbox.com/mapbox-gl-js/v3.36.0/mapbox-gl.css" rel="stylesheet">
    <script src="https://api.mapbox.com/mapbox-gl-js/v3.36.0/mapbox-gl.js" defer></script>
    <style>
        .mapboxgl-popup-content {
            border-radius: 20px !important;
            border: 2px solid #171E00 !important;
            background: #FFFFFF !important;
            color: #0A1A60 !important;
            padding: 14px !important;
            box-shadow: none !important;
        }

        .mapboxgl-popup-close-button {
            color: #0A1A60 !important;
            font-size: 18px !important;
            padding: 4px 8px !important;
        }
    </style>
@endpush

@section('content')
    @php
        $mapEvents = $disasterEvents->map(function ($event): array {
            $source = strtolower((string) $event->sumber_api);
            $isNational = in_array(
                $source,
                [\App\Services\DisasterApiService::SOURCE_PETABENCANA, \App\Services\DisasterApiService::SOURCE_MANUAL],
                true,
            );
            $sourceDisplay = match ($source) {
                \App\Services\DisasterApiService::SOURCE_PETABENCANA => 'PetaBencana.id',
                \App\Services\DisasterApiService::SOURCE_MANUAL => 'Manual Admin',
                default => 'GDACS',
            };
            $scopeLabel = $isNational ? 'Nasional' : 'Internasional';
            $badgeLabel = "{$scopeLabel} • {$sourceDisplay}";

            $rawUrl = is_string($event->source_url) ? trim($event->source_url) : '';
            $safeSourceUrl = (
                $rawUrl !== ''
                && filter_var($rawUrl, FILTER_VALIDATE_URL) !== false
                && (str_starts_with($rawUrl, 'https://') || str_starts_with($rawUrl, 'http://'))
            )
                ? $rawUrl
                : match ($source) {
                    \App\Services\DisasterApiService::SOURCE_PETABENCANA => 'https://petabencana.id/map',
                    \App\Services\DisasterApiService::SOURCE_GDACS => 'https://www.gdacs.org/',
                    default => null,
                };

            $externalCtaLabel = match ($source) {
                \App\Services\DisasterApiService::SOURCE_PETABENCANA => 'Lihat Detail Lengkap di PetaBencana.id ↗',
                \App\Services\DisasterApiService::SOURCE_GDACS => 'Lihat Laporan Lengkap di GDACS ↗',
                default => 'Lihat Sumber Informasi ↗',
            };

            $summary = is_string($event->summary) && trim($event->summary) !== ''
                ? trim($event->summary)
                : "Laporan kejadian {$event->nama_bencana} di wilayah {$event->lokasi} tercatat pada sistem pantauan Niskala.";

            $eventTimeWib = $event->waktu_kejadian?->copy()->timezone('Asia/Jakarta');
            $lat = $event->koordinat_lat !== null ? (float) $event->koordinat_lat : null;
            $lng = $event->koordinat_lng !== null ? (float) $event->koordinat_lng : null;

            return [
                'id' => $event->id,
                'nama_bencana' => $event->nama_bencana,
                'lokasi' => $event->lokasi,
                'scope' => $isNational ? 'nasional' : 'internasional',
                'skala' => $scopeLabel,
                'source_key' => $source,
                'sumber' => $sourceDisplay,
                'badge_label' => $badgeLabel,
                'severity' => is_string($event->severity) && trim($event->severity) !== '' ? trim($event->severity) : null,
                'summary' => $summary,
                'source_url' => $safeSourceUrl,
                'external_cta_label' => $externalCtaLabel,
                'lat' => $lat,
                'lng' => $lng,
                'coordinates_text' => ($lat !== null && $lng !== null)
                    ? number_format($lat, 4, '.', '').', '.number_format($lng, 4, '.', '')
                    : 'Tidak tersedia',
                'waktu' => $eventTimeWib ? $eventTimeWib->format('d M Y, H:i').' WIB' : null,
                'iso_time' => $event->waktu_kejadian?->toIso8601String(),
            ];
        })->values()->all();
    @endphp

    <div id="peta-bencana" class="mx-auto flex w-full max-w-7xl flex-col gap-gutter-xl px-gutter-lg pb-gutter-xl pt-gutter-sm md:px-gutter-xl">
        {{-- Header: Stacked Neo-Brutalism Title + Filter Capsule Tabs --}}
        <section aria-labelledby="disaster-page-heading" class="flex flex-col justify-between gap-gutter-lg md:flex-row md:items-end">
            <div class="flex flex-col gap-gutter-sm">
                <h1 id="disaster-page-heading" class="flex flex-col items-start font-display text-display-lg-mobile uppercase leading-none tracking-tight text-on-surface md:text-display-lg">
                    <span class="block">PETA BENCANA</span>
                    <span class="mt-gutter-xs inline-block rounded-xl border-2 border-ink-black bg-neon-lime px-gutter-md py-1 text-on-neon-lime">
                        7 HARI
                    </span>
                </h1>
                <p class="max-w-2xl font-body text-body-md text-primary-80">
                    Pantauan real-time dari <strong class="font-semibold text-on-surface">PetaBencana.id</strong> (Nasional) &amp; <strong class="font-semibold text-on-surface">GDACS</strong> (Internasional). Sinkronisasi berkala 15 menit, terakhir <time id="feed-clock" class="font-mono text-neon-lime">{{ $lastUpdatedAt->format('H:i') }} WIB</time>.
                </p>
            </div>

            {{-- Filter Tab Capsules (Semua, Nasional, Internasional) --}}
            <div role="tablist" aria-label="Filter Wilayah Bencana" class="flex flex-wrap items-center gap-gutter-sm">
                <button
                    type="button"
                    role="tab"
                    data-disaster-filter="all"
                    aria-selected="true"
                    class="inline-flex min-h-11 items-center justify-center gap-gutter-xs rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-2.5 font-headline text-label-lg text-on-neon-lime transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neon-lime"
                >
                    <span>Semua</span>
                    <span class="font-mono text-label-sm tabular-nums">({{ $disasterEvents->count() }})</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    data-disaster-filter="nasional"
                    aria-selected="false"
                    class="inline-flex min-h-11 items-center justify-center gap-gutter-xs rounded-full border-2 border-ink-black bg-surface-card px-gutter-lg py-2.5 font-headline text-label-lg text-on-surface-card transition-colors duration-state-change hover:bg-neon-lime hover:text-on-neon-lime focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neon-lime"
                >
                    <span>Nasional</span>
                    <span class="font-mono text-label-sm tabular-nums">({{ $nationalCount }})</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    data-disaster-filter="internasional"
                    aria-selected="false"
                    class="inline-flex min-h-11 items-center justify-center gap-gutter-xs rounded-full border-2 border-ink-black bg-surface-card px-gutter-lg py-2.5 font-headline text-label-lg text-on-surface-card transition-colors duration-state-change hover:bg-neon-lime hover:text-on-neon-lime focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neon-lime"
                >
                    <span>Internasional</span>
                    <span class="font-mono text-label-sm tabular-nums">({{ $internationalCount }})</span>
                </button>
            </div>
        </section>

        {{-- Workspace Grid: Prominent Mapbox 3D Globe (#map / #disaster-map) + Incident List --}}
        <section aria-label="Visualisasi Globe dan Daftar Kejadian" class="grid grid-cols-1 items-start gap-gutter-lg lg:grid-cols-12">
            {{-- Left Column (8 cols): Mapbox 3D Globe Container --}}
            <div class="flex flex-col gap-gutter-md lg:col-span-8">
                <div
                    id="map"
                    class="relative overflow-hidden rounded-4xl border-4 border-on-surface bg-surface-glass/60 backdrop-blur-md"
                >
                    {{-- Top-Left Telemetry Pill --}}
                    <div class="pointer-events-none absolute left-4 top-4 z-10 inline-flex items-center gap-gutter-sm rounded-full border border-on-surface/25 bg-primary/90 px-gutter-md py-1.5 backdrop-blur-md">
                        <span class="size-2 rounded-full bg-neon-lime" aria-hidden="true"></span>
                        <span class="font-mono text-label-sm uppercase text-on-surface">MAPBOX 3D GLOBE • LIVE</span>
                    </div>

                    {{-- Live Mapbox GL JS 3D Canvas --}}
                    <div
                        id="disaster-map"
                        class="h-[460px] w-full sm:h-[560px] lg:h-[620px]"
                        aria-label="Peta interaktif 3D sebaran bencana 7 hari terakhir"
                    ></div>

                    {{-- Missing Token / Error Notice --}}
                    <div
                        id="disaster-map-notice"
                        class="pointer-events-none absolute inset-x-4 bottom-4 z-20 hidden rounded-xl border-2 border-ink-black bg-surface-card px-gutter-md py-3 font-body text-body-md font-semibold text-on-surface-card"
                    >
                        Peta tidak dapat dimuat. Pastikan <code>MAPBOX_ACCESS_TOKEN</code> di <code>.env</code> sudah diatur dengan benar.
                    </div>
                </div>
            </div>

            {{-- Right Column (4 cols): Incident List Panel --}}
            <aside aria-labelledby="disaster-list-heading" class="flex flex-col gap-gutter-md lg:col-span-4">
                <div class="flex items-center justify-between gap-gutter-sm">
                    <h2 id="disaster-list-heading" class="font-headline text-title-lg text-on-surface">
                        Laporan Terkini
                    </h2>
                    <span id="incident-count" class="rounded-full border border-on-surface/20 bg-surface-glass/75 px-3 py-1 font-mono text-label-sm uppercase tabular-nums text-neon-lime">
                        {{ $disasterEvents->count() }} Kejadian
                    </span>
                </div>

                @if ($disasterEvents->isEmpty())
                    <div
                        id="disaster-empty-initial"
                        class="rounded-xl border-2 border-dashed border-on-surface/35 bg-surface-glass/60 p-gutter-xl text-center backdrop-blur-md"
                    >
                        <p class="font-headline text-title-md text-on-surface">Belum ada data bencana dalam 7 hari terakhir.</p>
                        <p class="mt-2 font-body text-body-md text-primary-80">
                            Jalankan <code class="font-mono text-neon-lime">php artisan disaster:fetch</code> atau tunggu jadwal sinkronisasi 15 menitan berikutnya.
                        </p>
                    </div>
                @endif

                <div
                    id="disaster-filter-empty"
                    class="hidden rounded-xl border-2 border-dashed border-on-surface/35 bg-surface-glass/60 p-gutter-xl text-center backdrop-blur-md"
                >
                    <p class="font-headline text-title-md text-on-surface">
                        Tidak ada kejadian bencana pada kategori ini dalam 7 hari terakhir.
                    </p>
                </div>

                <div id="incident-list" class="flex flex-col gap-gutter-md lg:max-h-[620px] lg:overflow-y-auto lg:pr-1">
                    @foreach ($disasterEvents as $event)
                        @php
                            $item = $mapEvents[$loop->index];
                            $isNational = $item['scope'] === 'nasional';
                            $eventTimeWib = $event->waktu_kejadian?->copy()->timezone('Asia/Jakarta');
                        @endphp

                        <article
                            data-disaster-card
                            data-disaster-scope="{{ $item['scope'] }}"
                            data-event-index="{{ $loop->index }}"
                            class="flex flex-col justify-between gap-gutter-sm rounded-xl border-2 border-ink-black bg-surface-card p-gutter-md text-on-surface-card transition-transform duration-state-change ease-state-change hover:-translate-y-0.5"
                        >
                            <div class="flex flex-col gap-gutter-xs">
                                <div class="flex flex-wrap items-center justify-between gap-gutter-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 rounded-full border border-ink-black px-2.5 py-0.5 font-mono text-label-sm uppercase {{ $isNational ? 'bg-neon-lime text-on-neon-lime' : 'bg-surface-muted text-on-surface-muted' }}">
                                            {{ $item['badge_label'] }}
                                        </span>

                                        @if ($item['severity'] !== null)
                                            <span class="rounded-full border border-ink-black bg-surface-card px-2.5 py-0.5 font-mono text-label-sm uppercase text-on-surface-card">
                                                {{ $item['severity'] }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($eventTimeWib)
                                        <span
                                            data-relative-time="{{ $event->waktu_kejadian->toIso8601String() }}"
                                            class="font-mono text-label-sm tabular-nums text-on-surface-card/75"
                                        >
                                            {{ $eventTimeWib->locale('id')->diffForHumans() }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="mt-1 font-headline text-title-lg leading-snug text-on-surface-card">
                                    {{ $event->nama_bencana }}
                                </h3>

                                <p class="font-body text-body-md text-on-surface-card/85">
                                    {{ $event->lokasi }}
                                    @if ($eventTimeWib)
                                        &bull;
                                        <time datetime="{{ $event->waktu_kejadian->toIso8601String() }}" class="tabular-nums">
                                            {{ $eventTimeWib->format('d M Y, H:i') }} WIB
                                        </time>
                                    @endif
                                </p>

                                @if ($event->summary)
                                    <p class="line-clamp-2 font-body text-body-md text-on-surface-card/80">
                                        {{ \Illuminate\Support\Str::limit($event->summary, 115) }}
                                    </p>
                                @endif
                            </div>

                            <div class="mt-1 flex items-center gap-gutter-sm border-t border-ink-black/15 pt-3">
                                <button
                                    type="button"
                                    data-open-disaster-modal="{{ $loop->index }}"
                                    class="inline-flex min-h-11 flex-1 items-center justify-center rounded-full border-2 border-ink-black bg-neon-lime px-gutter-md py-2 font-headline text-label-md text-on-neon-lime transition-colors duration-state-change hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                >
                                    Lihat Detail Bencana
                                </button>
                                <button
                                    type="button"
                                    data-focus-disaster-map="{{ $loop->index }}"
                                    aria-label="Fokuskan peta ke {{ $event->nama_bencana }}"
                                    class="inline-flex min-h-11 items-center justify-center gap-1 rounded-full border-2 border-ink-black bg-surface-muted px-gutter-md py-2 font-headline text-label-md text-on-surface-muted transition-colors duration-state-change hover:bg-primary hover:text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                >
                                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">my_location</span>
                                    <span>Peta</span>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </aside>
        </section>
    </div>

    {{-- Disaster Detail Modal (Stitch Neo-Brutalism Card & Neon Lime CTA) --}}
    <div
        id="disaster-detail-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center p-gutter-md sm:p-gutter-lg"
        role="dialog"
        aria-modal="true"
        aria-labelledby="disaster-modal-title"
    >
        <div
            id="disaster-modal-backdrop"
            class="fixed inset-0 bg-primary/80 backdrop-blur-sm"
            aria-hidden="true"
        ></div>

        <div class="relative z-10 flex max-h-[90vh] w-full max-w-lg flex-col gap-gutter-md overflow-hidden rounded-4xl border-4 border-ink-black bg-surface-card p-gutter-lg text-on-surface-card sm:p-gutter-xl">
            {{-- Modal Header --}}
            <div class="flex items-start justify-between gap-gutter-sm">
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            id="disaster-modal-scope-badge"
                            class="inline-flex w-fit items-center gap-1.5 rounded-full border border-ink-black px-3 py-0.5 font-mono text-label-sm uppercase"
                        ></span>
                        <span
                            id="disaster-modal-severity"
                            class="hidden rounded-full border border-ink-black px-3 py-0.5 font-mono text-label-sm uppercase"
                        ></span>
                    </div>
                    <h2 id="disaster-modal-title" class="font-headline text-headline-md leading-snug text-on-surface-card">
                        Detail Kejadian Bencana
                    </h2>
                </div>

                <button
                    type="button"
                    id="disaster-modal-close-icon"
                    aria-label="Tutup modal detail bencana"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-full border-2 border-ink-black bg-surface-muted text-on-surface-muted transition-colors duration-state-change hover:bg-neon-lime hover:text-on-neon-lime focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
                    <span class="material-symbols-outlined text-title-lg" aria-hidden="true">close</span>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="flex flex-col gap-gutter-md overflow-y-auto pr-1">
                {{-- Info Grid (Lokasi, Waktu, Koordinat) --}}
                <dl class="grid grid-cols-1 gap-gutter-sm rounded-xl border border-ink-black/20 bg-surface-muted/70 p-gutter-md sm:grid-cols-2">
                    <div class="flex flex-col gap-0.5 sm:col-span-2">
                        <dt class="font-mono text-label-sm uppercase text-on-surface-card/75">Lokasi / Wilayah</dt>
                        <dd id="disaster-modal-location" class="font-label text-label-md font-bold text-on-surface-card"></dd>
                    </div>

                    <div class="flex flex-col gap-0.5">
                        <dt class="font-mono text-label-sm uppercase text-on-surface-card/75">Waktu Kejadian</dt>
                        <dd id="disaster-modal-time" class="font-label text-label-md font-bold tabular-nums text-on-surface-card"></dd>
                    </div>

                    <div class="flex flex-col gap-0.5">
                        <dt class="font-mono text-label-sm uppercase text-on-surface-card/75">Koordinat</dt>
                        <dd id="disaster-modal-coords" class="font-mono text-label-md font-bold tabular-nums text-on-surface-card"></dd>
                    </div>
                </dl>

                {{-- Ringkasan Informasi --}}
                <div class="rounded-xl border-2 border-ink-black/15 bg-surface-card p-gutter-md">
                    <h3 class="font-mono text-label-sm uppercase text-primary">
                        Ringkasan Informasi
                    </h3>
                    <p id="disaster-modal-summary" class="mt-2 text-pretty font-body text-body-md text-on-surface-card/85"></p>
                </div>
            </div>

            {{-- Modal Footer with Hand-drawn Doodle Arrow & External Source Link --}}
            <div class="flex flex-wrap items-center justify-between gap-gutter-sm border-t border-ink-black/15 pt-gutter-md">
                <button
                    type="button"
                    id="disaster-modal-close-button"
                    class="inline-flex min-h-11 items-center justify-center rounded-full border-2 border-ink-black bg-surface-muted px-gutter-lg py-2.5 font-headline text-label-md text-on-surface-muted transition-colors duration-state-change hover:bg-primary hover:text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
                    Tutup
                </button>

                <div class="flex items-center gap-gutter-sm">
                    <svg width="48" height="28" viewBox="0 0 56 32" fill="none" xmlns="http://www.w3.org/2000/svg" class="hidden shrink-0 sm:block" aria-hidden="true">
                        <path d="M4 8C18 4 32 10 46 20" stroke="#171E00" stroke-width="3" stroke-linecap="round"></path>
                        <path d="M38 22L48 21L45 11" stroke="#171E00" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>

                    <a
                        id="disaster-modal-source-link"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center justify-center gap-gutter-xs rounded-full border-2 border-ink-black bg-neon-lime px-gutter-lg py-2.5 font-headline text-label-lg text-on-neon-lime transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        Lihat Detail Lengkap ↗
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const mapContainer = document.getElementById('disaster-map');
            const mapNotice = document.getElementById('disaster-map-notice');
            const initialEmptyState = document.getElementById('disaster-empty-initial');
            const filterEmptyState = document.getElementById('disaster-filter-empty');
            const incidentListEl = document.getElementById('incident-list');
            const incidentCountEl = document.getElementById('incident-count');
            const feedClockEl = document.getElementById('feed-clock');
            let mapEvents = @js($mapEvents);
            let mapMarkers = [];
            let disasterMap = null;
            let activeFetchController = null;
            let renderMapMarkers = () => {};

            // Modal Elements
            const modalEl = document.getElementById('disaster-detail-modal');
            const modalBackdrop = document.getElementById('disaster-modal-backdrop');
            const modalCloseIcon = document.getElementById('disaster-modal-close-icon');
            const modalCloseButton = document.getElementById('disaster-modal-close-button');
            const modalScopeBadge = document.getElementById('disaster-modal-scope-badge');
            const modalSeverity = document.getElementById('disaster-modal-severity');
            const modalTitle = document.getElementById('disaster-modal-title');
            const modalLocation = document.getElementById('disaster-modal-location');
            const modalTime = document.getElementById('disaster-modal-time');
            const modalCoords = document.getElementById('disaster-modal-coords');
            const modalSummary = document.getElementById('disaster-modal-summary');
            const modalSourceLink = document.getElementById('disaster-modal-source-link');
            let lastFocusedTrigger = null;

            const applySeverityBadgeStyle = (el, severityText) => {
                el.className = 'rounded-full border border-ink-black px-3 py-0.5 font-mono text-label-sm uppercase';
                const normalized = String(severityText ?? '').toLowerCase();

                if (normalized === 'red' || normalized === 'orange') {
                    el.classList.add('bg-neon-lime', 'text-on-neon-lime');
                } else {
                    el.classList.add('bg-surface-muted', 'text-on-surface-muted');
                }
            };

            const openDisasterModal = (eventIndex, triggerEl = null) => {
                const eventItem = mapEvents[eventIndex];
                if (! modalEl || ! eventItem) {
                    return;
                }

                lastFocusedTrigger = triggerEl ?? document.activeElement;

                const isNational = eventItem.scope === 'nasional';
                modalScopeBadge.className = isNational
                    ? 'inline-flex w-fit items-center gap-1.5 rounded-full border border-ink-black bg-neon-lime px-3 py-0.5 font-mono text-label-sm uppercase text-on-neon-lime'
                    : 'inline-flex w-fit items-center gap-1.5 rounded-full border border-ink-black bg-surface-muted px-3 py-0.5 font-mono text-label-sm uppercase text-on-surface-muted';
                modalScopeBadge.textContent = eventItem.badge_label;

                if (eventItem.severity) {
                    applySeverityBadgeStyle(modalSeverity, eventItem.severity);
                    modalSeverity.textContent = `Peringatan: ${eventItem.severity}`;
                    modalSeverity.classList.remove('hidden');
                } else {
                    modalSeverity.textContent = '';
                    modalSeverity.classList.add('hidden');
                }

                modalTitle.textContent = eventItem.nama_bencana;
                modalLocation.textContent = eventItem.lokasi;
                modalTime.textContent = eventItem.waktu ?? 'Tidak tersedia';
                modalCoords.textContent = eventItem.coordinates_text;
                modalSummary.textContent = eventItem.summary;

                if (eventItem.source_url) {
                    modalSourceLink.href = eventItem.source_url;
                    modalSourceLink.textContent = eventItem.external_cta_label;
                    modalSourceLink.classList.remove('hidden');
                } else {
                    modalSourceLink.removeAttribute('href');
                    modalSourceLink.classList.add('hidden');
                }

                modalEl.classList.remove('hidden');
                modalEl.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                modalCloseIcon?.focus();
            };

            const closeDisasterModal = () => {
                if (! modalEl || modalEl.classList.contains('hidden')) {
                    return;
                }

                modalEl.classList.add('hidden');
                modalEl.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');

                if (lastFocusedTrigger && typeof lastFocusedTrigger.focus === 'function') {
                    lastFocusedTrigger.focus();
                }
            };

            modalBackdrop?.addEventListener('click', closeDisasterModal);
            modalCloseIcon?.addEventListener('click', closeDisasterModal);
            modalCloseButton?.addEventListener('click', closeDisasterModal);

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && modalEl && ! modalEl.classList.contains('hidden')) {
                    closeDisasterModal();
                }
            });

            const wibDateFormatter = typeof Intl !== 'undefined'
                ? new Intl.DateTimeFormat('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    timeZone: 'Asia/Jakarta',
                    hour12: false,
                })
                : null;

            const wibClockFormatter = typeof Intl !== 'undefined'
                ? new Intl.DateTimeFormat('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    timeZone: 'Asia/Jakarta',
                    hour12: false,
                })
                : null;

            const formatWibDateTime = (isoString) => {
                if (! isoString) {
                    return null;
                }

                const parsed = new Date(isoString);
                if (Number.isNaN(parsed.getTime())) {
                    return null;
                }

                if (! wibDateFormatter) {
                    return parsed.toISOString();
                }

                return `${wibDateFormatter.format(parsed).replace('.', ':')} WIB`;
            };

            const sanitizeSourceUrl = (rawUrl, sourceKey) => {
                if (typeof rawUrl === 'string') {
                    const trimmed = rawUrl.trim();
                    if (trimmed.startsWith('https://') || trimmed.startsWith('http://')) {
                        return trimmed;
                    }
                }

                if (sourceKey === 'petabencana') {
                    return 'https://petabencana.id/map';
                }

                if (sourceKey === 'gdacs') {
                    return 'https://www.gdacs.org/';
                }

                return null;
            };

            const normalizeApiEvent = (rawEvent) => {
                const sourceKey = String(rawEvent?.sumber_api ?? '').toLowerCase();
                const isNational = sourceKey === 'petabencana' || sourceKey === 'manual';
                const sourceDisplay = sourceKey === 'petabencana'
                    ? 'PetaBencana.id'
                    : (sourceKey === 'manual' ? 'Manual Admin' : 'GDACS');
                const scopeLabel = isNational ? 'Nasional' : 'Internasional';
                const badgeLabel = `${scopeLabel} • ${sourceDisplay}`;
                const externalCtaLabel = sourceKey === 'petabencana'
                    ? 'Lihat Detail Lengkap di PetaBencana.id ↗'
                    : (sourceKey === 'gdacs' ? 'Lihat Laporan Lengkap di GDACS ↗' : 'Lihat Sumber Informasi ↗');

                const parsedLat = rawEvent?.koordinat_lat !== null && rawEvent?.koordinat_lat !== undefined
                    ? Number(rawEvent.koordinat_lat)
                    : null;
                const parsedLng = rawEvent?.koordinat_lng !== null && rawEvent?.koordinat_lng !== undefined
                    ? Number(rawEvent.koordinat_lng)
                    : null;
                const lat = Number.isFinite(parsedLat) ? parsedLat : null;
                const lng = Number.isFinite(parsedLng) ? parsedLng : null;
                const namaBencana = String(rawEvent?.nama_bencana ?? 'Kejadian Bencana');
                const lokasi = String(rawEvent?.lokasi ?? 'Lokasi tidak diketahui');
                const rawSummary = typeof rawEvent?.summary === 'string' ? rawEvent.summary.trim() : '';
                const summary = rawSummary !== ''
                    ? rawSummary
                    : `Laporan kejadian ${namaBencana} di wilayah ${lokasi} tercatat pada sistem pantauan Niskala.`;
                const rawSeverity = typeof rawEvent?.severity === 'string' ? rawEvent.severity.trim() : '';
                const isoTime = rawEvent?.waktu_kejadian ? String(rawEvent.waktu_kejadian) : null;

                return {
                    id: rawEvent?.id ?? null,
                    nama_bencana: namaBencana,
                    lokasi,
                    scope: isNational ? 'nasional' : 'internasional',
                    skala: scopeLabel,
                    source_key: sourceKey,
                    sumber: sourceDisplay,
                    badge_label: badgeLabel,
                    severity: rawSeverity !== '' ? rawSeverity : null,
                    summary,
                    source_url: sanitizeSourceUrl(rawEvent?.source_url, sourceKey),
                    external_cta_label: externalCtaLabel,
                    lat,
                    lng,
                    coordinates_text: lat !== null && lng !== null
                        ? `${lat.toFixed(4)}, ${lng.toFixed(4)}`
                        : 'Tidak tersedia',
                    waktu: formatWibDateTime(isoTime),
                    iso_time: isoTime,
                };
            };

            const createDisasterCardElement = (eventItem, index) => {
                const isNational = eventItem.scope === 'nasional';
                const article = document.createElement('article');
                article.setAttribute('data-disaster-card', '');
                article.dataset.disasterScope = eventItem.scope;
                article.dataset.eventIndex = String(index);
                article.className = 'flex flex-col justify-between gap-gutter-sm rounded-xl border-2 border-ink-black bg-surface-card p-gutter-md text-on-surface-card transition-transform duration-state-change ease-state-change hover:-translate-y-0.5';

                const topSection = document.createElement('div');
                topSection.className = 'flex flex-col gap-gutter-xs';

                const metaRow = document.createElement('div');
                metaRow.className = 'flex flex-wrap items-center justify-between gap-gutter-xs';

                const badgesWrap = document.createElement('div');
                badgesWrap.className = 'flex flex-wrap items-center gap-1.5';

                const scopeBadge = document.createElement('span');
                scopeBadge.className = `inline-flex items-center gap-1 rounded-full border border-ink-black px-2.5 py-0.5 font-mono text-label-sm uppercase ${isNational ? 'bg-neon-lime text-on-neon-lime' : 'bg-surface-muted text-on-surface-muted'}`;
                scopeBadge.textContent = eventItem.badge_label;
                badgesWrap.appendChild(scopeBadge);

                if (eventItem.severity) {
                    const severityBadge = document.createElement('span');
                    severityBadge.className = 'rounded-full border border-ink-black bg-surface-card px-2.5 py-0.5 font-mono text-label-sm uppercase text-on-surface-card';
                    severityBadge.textContent = eventItem.severity;
                    badgesWrap.appendChild(severityBadge);
                }

                metaRow.appendChild(badgesWrap);

                if (eventItem.iso_time) {
                    const relTime = document.createElement('span');
                    relTime.setAttribute('data-relative-time', eventItem.iso_time);
                    relTime.className = 'font-mono text-label-sm tabular-nums text-on-surface-card/75';
                    metaRow.appendChild(relTime);
                }

                const titleEl = document.createElement('h3');
                titleEl.className = 'mt-1 font-headline text-title-lg leading-snug text-on-surface-card';
                titleEl.textContent = eventItem.nama_bencana;

                const locationEl = document.createElement('p');
                locationEl.className = 'font-body text-body-md text-on-surface-card/85';
                locationEl.textContent = eventItem.lokasi;

                if (eventItem.waktu && eventItem.iso_time) {
                    locationEl.append(' • ');
                    const timeEl = document.createElement('time');
                    timeEl.setAttribute('datetime', eventItem.iso_time);
                    timeEl.className = 'tabular-nums';
                    timeEl.textContent = eventItem.waktu;
                    locationEl.appendChild(timeEl);
                }

                topSection.append(metaRow, titleEl, locationEl);

                if (eventItem.summary) {
                    const summaryEl = document.createElement('p');
                    summaryEl.className = 'line-clamp-2 font-body text-body-md text-on-surface-card/80';
                    summaryEl.textContent = eventItem.summary.length > 115
                        ? `${eventItem.summary.slice(0, 112)}...`
                        : eventItem.summary;
                    topSection.appendChild(summaryEl);
                }

                const actionsRow = document.createElement('div');
                actionsRow.className = 'mt-1 flex items-center gap-gutter-sm border-t border-ink-black/15 pt-3';

                const detailBtn = document.createElement('button');
                detailBtn.type = 'button';
                detailBtn.setAttribute('data-open-disaster-modal', String(index));
                detailBtn.className = 'inline-flex min-h-11 flex-1 items-center justify-center rounded-full border-2 border-ink-black bg-neon-lime px-gutter-md py-2 font-headline text-label-md text-on-neon-lime transition-colors duration-state-change hover:bg-secondary-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary';
                detailBtn.textContent = 'Lihat Detail Bencana';

                const focusBtn = document.createElement('button');
                focusBtn.type = 'button';
                focusBtn.setAttribute('data-focus-disaster-map', String(index));
                focusBtn.setAttribute('aria-label', `Fokuskan peta ke ${eventItem.nama_bencana}`);
                focusBtn.className = 'inline-flex min-h-11 items-center justify-center gap-1 rounded-full border-2 border-ink-black bg-surface-muted px-gutter-md py-2 font-headline text-label-md text-on-surface-muted transition-colors duration-state-change hover:bg-primary hover:text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary';

                const focusIcon = document.createElement('span');
                focusIcon.className = 'material-symbols-outlined text-title-md';
                focusIcon.setAttribute('aria-hidden', 'true');
                focusIcon.textContent = 'my_location';

                const focusLabel = document.createElement('span');
                focusLabel.textContent = 'Peta';

                focusBtn.append(focusIcon, focusLabel);
                actionsRow.append(detailBtn, focusBtn);

                article.append(topSection, actionsRow);

                return article;
            };

            const renderDisasterCards = (events) => {
                if (! incidentListEl) {
                    return;
                }

                incidentListEl.replaceChildren(
                    ...events.map((eventItem, index) => createDisasterCardElement(eventItem, index)),
                );

                if (initialEmptyState) {
                    initialEmptyState.classList.add('hidden');
                }

                if (filterEmptyState) {
                    filterEmptyState.classList.toggle('hidden', events.length > 0);
                }

                if (incidentCountEl) {
                    incidentCountEl.textContent = `${events.length} Kejadian`;
                }

                updateRelativeTimes();
            };

            const fitMapToCoordinates = (coords) => {
                if (! disasterMap || coords.length === 0) {
                    return;
                }

                if (coords.length === 1) {
                    disasterMap.flyTo({
                        center: coords[0],
                        zoom: 12,
                        pitch: 50,
                        bearing: -15,
                        essential: true,
                    });

                    return;
                }

                const bounds = new mapboxgl.LngLatBounds();
                coords.forEach((coord) => bounds.extend(coord));
                disasterMap.fitBounds(bounds, {
                    padding: 56,
                    maxZoom: 12,
                    pitch: 50,
                    bearing: -15,
                });
            };

            if (mapContainer && typeof mapboxgl !== 'undefined') {
                const accessToken = @js((string) config('services.mapbox.token', ''));

                if (! accessToken) {
                    if (mapNotice) {
                        mapNotice.classList.remove('hidden');
                    }
                } else {
                    mapboxgl.accessToken = accessToken;

                    try {
                        disasterMap = new mapboxgl.Map({
                            container: 'disaster-map',
                            style: 'mapbox://styles/mapbox/outdoors-v12',
                            center: [118.0149, -2.5489],
                            zoom: 2.5,
                            minZoom: 2.5,
                            maxZoom: 18,
                            pitch: 50,
                            bearing: -15,
                            antialias: true,
                        });

                        disasterMap.addControl(
                            new mapboxgl.NavigationControl({ visualizePitch: true }),
                            'top-right',
                        );

                        disasterMap.on('load', () => {
                            if (! disasterMap.getSource('mapbox-dem')) {
                                disasterMap.addSource('mapbox-dem', {
                                    type: 'raster-dem',
                                    url: 'mapbox://mapbox.mapbox-terrain-dem-v1',
                                    tileSize: 512,
                                    maxzoom: 14,
                                });
                            }

                            disasterMap.setTerrain({
                                source: 'mapbox-dem',
                                exaggeration: 1.5,
                            });

                            disasterMap.setFog({
                                color: '#DEE0FF',
                                'high-color': '#1C2A6E',
                                'horizon-blend': 0.08,
                                'space-color': '#0A1A60',
                                'star-intensity': 0.15,
                            });

                            const layers = disasterMap.getStyle()?.layers ?? [];
                            const labelLayerId = layers.find(
                                (layer) => layer.type === 'symbol' && layer.layout && layer.layout['text-field'],
                            )?.id;

                            if (disasterMap.getSource('composite') && ! disasterMap.getLayer('3d-buildings')) {
                                disasterMap.addLayer(
                                    {
                                        id: '3d-buildings',
                                        source: 'composite',
                                        'source-layer': 'building',
                                        filter: ['==', 'extrude', 'true'],
                                        type: 'fill-extrusion',
                                        minzoom: 12,
                                        paint: {
                                            'fill-extrusion-color': '#DEE0FF',
                                            'fill-extrusion-height': [
                                                'interpolate',
                                                ['linear'],
                                                ['zoom'],
                                                12,
                                                0,
                                                12.5,
                                                ['get', 'height'],
                                            ],
                                            'fill-extrusion-base': [
                                                'interpolate',
                                                ['linear'],
                                                ['zoom'],
                                                12,
                                                0,
                                                12.5,
                                                ['get', 'min_height'],
                                            ],
                                            'fill-extrusion-opacity': 0.85,
                                        },
                                    },
                                    labelLayerId,
                                );
                            }
                        });

                        disasterMap.on('error', () => {
                            if (mapNotice) {
                                mapNotice.classList.remove('hidden');
                            }
                        });

                        renderMapMarkers = (events) => {
                            if (! disasterMap) {
                                return;
                            }

                            mapMarkers.forEach((marker) => {
                                if (marker) {
                                    marker.remove();
                                }
                            });
                            mapMarkers = [];

                            const validCoordinates = [];

                            events.forEach((eventItem, index) => {
                                const lat = Number(eventItem.lat);
                                const lng = Number(eventItem.lng);

                                if (
                                    eventItem.lat === null
                                    || eventItem.lng === null
                                    || ! Number.isFinite(lat)
                                    || ! Number.isFinite(lng)
                                ) {
                                    mapMarkers.push(null);

                                    return;
                                }

                                const popupEl = document.createElement('div');
                                popupEl.className = 'flex min-w-[210px] flex-col gap-1.5 text-xs text-on-surface-card';

                                const badgeEl = document.createElement('span');
                                badgeEl.className = eventItem.scope === 'nasional'
                                    ? 'w-fit rounded-full border border-ink-black bg-neon-lime px-2.5 py-0.5 font-mono text-[11px] font-bold uppercase text-on-neon-lime'
                                    : 'w-fit rounded-full border border-ink-black bg-surface-muted px-2.5 py-0.5 font-mono text-[11px] font-bold uppercase text-on-surface-muted';
                                badgeEl.textContent = eventItem.badge_label;

                                const titleEl = document.createElement('strong');
                                titleEl.className = 'font-headline text-sm font-bold leading-snug text-on-surface-card';
                                titleEl.textContent = eventItem.nama_bencana;

                                const locationEl = document.createElement('span');
                                locationEl.className = 'font-body text-xs text-on-surface-card/85';
                                locationEl.textContent = eventItem.lokasi;

                                const timeEl = document.createElement('span');
                                timeEl.className = 'font-mono text-[11px] text-on-surface-card/75';
                                timeEl.textContent = eventItem.waktu ?? '';

                                const detailButton = document.createElement('button');
                                detailButton.type = 'button';
                                detailButton.className = 'mt-1.5 inline-flex min-h-11 w-full items-center justify-center rounded-full border-2 border-ink-black bg-neon-lime px-3 py-2 font-headline text-xs font-bold text-on-neon-lime transition hover:bg-secondary-95';
                                detailButton.textContent = 'Lihat Detail Bencana';
                                detailButton.addEventListener('click', () => {
                                    openDisasterModal(index, detailButton);
                                });

                                popupEl.append(badgeEl, titleEl, locationEl, timeEl, detailButton);

                                const popup = new mapboxgl.Popup({ offset: 20 }).setDOMContent(popupEl);

                                const marker = new mapboxgl.Marker({
                                    color: eventItem.scope === 'nasional' ? '#D95D24' : '#0A1A60',
                                })
                                    .setLngLat([lng, lat])
                                    .setPopup(popup)
                                    .addTo(disasterMap);

                                validCoordinates.push([lng, lat]);
                                mapMarkers.push(marker);
                            });

                            fitMapToCoordinates(validCoordinates);
                        };

                        renderMapMarkers(mapEvents);
                    } catch {
                        if (mapNotice) {
                            mapNotice.classList.remove('hidden');
                        }
                    }
                }
            }

            const filterButtons = document.querySelectorAll('[data-disaster-filter]');

            const focusEventOnMap = (index) => {
                const eventItem = mapEvents[index];
                const marker = mapMarkers[index];

                if (disasterMap && eventItem && eventItem.lng !== null && eventItem.lat !== null) {
                    disasterMap.flyTo({
                        center: [eventItem.lng, eventItem.lat],
                        zoom: 12,
                        pitch: 55,
                        bearing: -15,
                        essential: true,
                    });

                    if (marker) {
                        marker.togglePopup();
                    }

                    mapContainer?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            };

            incidentListEl?.addEventListener('click', (event) => {
                const detailButton = event.target.closest('[data-open-disaster-modal]');
                if (detailButton) {
                    const index = Number(detailButton.dataset.openDisasterModal);
                    openDisasterModal(index, detailButton);

                    return;
                }

                const focusButton = event.target.closest('[data-focus-disaster-map]');
                if (focusButton) {
                    const index = Number(focusButton.dataset.focusDisasterMap);
                    focusEventOnMap(index);
                }
            });

            const activeTabClasses = ['bg-neon-lime', 'text-on-neon-lime'];
            const inactiveTabClasses = ['bg-surface-card', 'text-on-surface-card', 'hover:bg-neon-lime', 'hover:text-on-neon-lime'];

            const getDisasterApiEndpoint = (selectedScope) => {
                if (selectedScope === 'nasional') {
                    return '/api/disasters?source=petabencana';
                }

                if (selectedScope === 'internasional') {
                    return '/api/disasters?source=gdacs';
                }

                return '/api/disasters';
            };

            filterButtons.forEach((button) => {
                button.addEventListener('click', async () => {
                    const selectedScope = button.dataset.disasterFilter ?? 'all';

                    filterButtons.forEach((btn) => {
                        const scope = btn.dataset.disasterFilter ?? 'all';
                        const isSelected = scope === selectedScope;
                        btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                        btn.classList.remove(...activeTabClasses, ...inactiveTabClasses);
                        btn.classList.add(...(isSelected ? activeTabClasses : inactiveTabClasses));
                    });

                    if (activeFetchController) {
                        activeFetchController.abort();
                    }
                    activeFetchController = new AbortController();

                    if (incidentCountEl) {
                        incidentCountEl.textContent = 'Memuat...';
                    }
                    incidentListEl?.setAttribute('aria-busy', 'true');

                    try {
                        const response = await fetch(getDisasterApiEndpoint(selectedScope), {
                            headers: {
                                Accept: 'application/json',
                            },
                            signal: activeFetchController.signal,
                        });

                        if (! response.ok) {
                            throw new Error(`HTTP ${response.status}`);
                        }

                        const payload = await response.json();
                        const rawEvents = Array.isArray(payload?.data) ? payload.data : [];
                        mapEvents = rawEvents.map(normalizeApiEvent);

                        renderDisasterCards(mapEvents);

                        if (typeof renderMapMarkers === 'function') {
                            renderMapMarkers(mapEvents);
                        }

                        const countLabel = button.querySelector('span:last-child');
                        if (countLabel) {
                            countLabel.textContent = `(${mapEvents.length})`;
                        }

                        if (feedClockEl && wibClockFormatter) {
                            feedClockEl.textContent = `${wibClockFormatter.format(new Date()).replace('.', ':')} WIB`;
                        }
                    } catch (error) {
                        if (error instanceof DOMException && error.name === 'AbortError') {
                            return;
                        }

                        if (incidentCountEl) {
                            incidentCountEl.textContent = `${mapEvents.length} Kejadian`;
                        }
                    } finally {
                        incidentListEl?.removeAttribute('aria-busy');
                    }
                });
            });

            const relativeFormatter = typeof Intl !== 'undefined' && typeof Intl.RelativeTimeFormat === 'function'
                ? new Intl.RelativeTimeFormat('id', { numeric: 'auto' })
                : null;

            const updateRelativeTimes = () => {
                if (! relativeFormatter) {
                    return;
                }

                const nowMs = Date.now();

                document.querySelectorAll('[data-relative-time]').forEach((el) => {
                    const iso = el.getAttribute('data-relative-time');
                    const parsedMs = iso ? Date.parse(iso) : Number.NaN;

                    if (Number.isNaN(parsedMs)) {
                        return;
                    }

                    const diffSeconds = Math.round((parsedMs - nowMs) / 1000);
                    const absSeconds = Math.abs(diffSeconds);

                    if (absSeconds < 60) {
                        el.textContent = relativeFormatter.format(diffSeconds, 'second');
                    } else if (absSeconds < 3600) {
                        el.textContent = relativeFormatter.format(Math.round(diffSeconds / 60), 'minute');
                    } else if (absSeconds < 86400) {
                        el.textContent = relativeFormatter.format(Math.round(diffSeconds / 3600), 'hour');
                    } else {
                        el.textContent = relativeFormatter.format(Math.round(diffSeconds / 86400), 'day');
                    }
                });
            };

            updateRelativeTimes();
            window.setInterval(updateRelativeTimes, 30000);
        });
    </script>
@endpush
