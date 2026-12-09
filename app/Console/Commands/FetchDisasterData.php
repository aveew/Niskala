<?php

namespace App\Console\Commands;

use App\Models\DisasterEvent;
use App\Services\DisasterApiService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

#[Signature('disaster:fetch')]
#[Description('Fetch disaster event data from PetaBencana.id (7-day GeoJSON) and GDACS (GeoRSS XML) and prune older records')]
class FetchDisasterData extends Command
{
    private const int RETENTION_DAYS = 7;

    private const int SUMMARY_MAX_LENGTH = 220;

    private const string PETABENCANA_SOURCE_URL = 'https://petabencana.id/map';

    private const string GDACS_FALLBACK_URL = 'https://www.gdacs.org/';

    /**
     * Indonesian translations for PetaBencana disaster_type values.
     *
     * @var array<string, string>
     */
    private const array PETABENCANA_DISASTER_LABELS = [
        'flood' => 'Banjir',
        'earthquake' => 'Gempa Bumi',
        'fire' => 'Kebakaran Hutan',
        'haze' => 'Kabut Asap',
        'volcano' => 'Gunung Api',
        'wind' => 'Angin Kencang',
        'landslide' => 'Tanah Longsor',
        'tsunami' => 'Tsunami',
        'drought' => 'Kekeringan',
    ];

    /**
     * Indonesian province/region names for ISO 3166-2:ID and PetaBencana region codes.
     *
     * @var array<string, string>
     */
    private const array INDONESIA_REGION_LABELS = [
        'ID-AC' => 'Aceh',
        'ID-SU' => 'Sumatera Utara',
        'ID-SB' => 'Sumatera Barat',
        'ID-RI' => 'Riau',
        'ID-KR' => 'Kepulauan Riau',
        'ID-JA' => 'Jambi',
        'ID-SS' => 'Sumatera Selatan',
        'ID-BB' => 'Kepulauan Bangka Belitung',
        'ID-BE' => 'Bengkulu',
        'ID-LA' => 'Lampung',
        'ID-JK' => 'DKI Jakarta',
        'ID-BT' => 'Banten',
        'ID-JB' => 'Jawa Barat',
        'ID-JT' => 'Jawa Tengah',
        'ID-YO' => 'DI Yogyakarta',
        'ID-JI' => 'Jawa Timur',
        'ID-BA' => 'Bali',
        'ID-NB' => 'Nusa Tenggara Barat',
        'ID-NT' => 'Nusa Tenggara Timur',
        'ID-KB' => 'Kalimantan Barat',
        'ID-KT' => 'Kalimantan Tengah',
        'ID-KS' => 'Kalimantan Selatan',
        'ID-KI' => 'Kalimantan Timur',
        'ID-KU' => 'Kalimantan Utara',
        'ID-SA' => 'Sulawesi Utara',
        'ID-GO' => 'Gorontalo',
        'ID-ST' => 'Sulawesi Tengah',
        'ID-SR' => 'Sulawesi Barat',
        'ID-SN' => 'Sulawesi Selatan',
        'ID-SG' => 'Sulawesi Tenggara',
        'ID-MA' => 'Maluku',
        'ID-MU' => 'Maluku Utara',
        'ID-PA' => 'Papua',
        'ID-PB' => 'Papua Barat',
        'ID-PD' => 'Papua Barat Daya',
        'ID-PS' => 'Papua Selatan',
        'ID-PT' => 'Papua Tengah',
        'ID-PE' => 'Papua Pegunungan',
        'JBD' => 'Jabodetabek',
        'SBY' => 'Surabaya, Jawa Timur',
        'BDG' => 'Bandung, Jawa Barat',
        'SMG' => 'Semarang, Jawa Tengah',
    ];

    /**
     * Human-readable labels for GDACS hazard eventtype codes.
     *
     * @var array<string, string>
     */
    private const array GDACS_EVENT_TYPE_LABELS = [
        'EQ' => 'Earthquake',
        'TC' => 'Tropical Cyclone',
        'FL' => 'Flood',
        'VO' => 'Volcano',
        'DR' => 'Drought',
        'WF' => 'Wildfire',
    ];

    /**
     * Execute the console command.
     */
    public function handle(DisasterApiService $disasterApiService): int
    {
        $hasError = false;
        $windowEnd = now();
        $windowStart = $windowEnd->copy()->subDays(self::RETENTION_DAYS);
        $maxEventTime = $windowEnd->copy()->endOfDay();

        $petaBencanaCount = 0;
        $gdacsCount = 0;

        try {
            $petaBencanaFeatures = $disasterApiService->fetchPetaBencana();
            $petaBencanaCount = $this->syncEvents(
                $petaBencanaFeatures,
                fn (array $feature): ?array => $this->normalizePetaBencanaFeature($feature, $windowStart, $maxEventTime),
            );

            $this->info("PetaBencana.id (Nasional): {$petaBencanaCount} kejadian berhasil disimpan.");
        } catch (Throwable $exception) {
            $hasError = true;

            Log::error('Failed to fetch disaster data from PetaBencana.id.', [
                'source' => DisasterApiService::SOURCE_PETABENCANA,
                'url' => $disasterApiService->petaBencanaUrl(),
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            $this->error("Gagal mengambil data PetaBencana.id: {$exception->getMessage()}");
        }

        try {
            $gdacsItems = $disasterApiService->fetchGDACS();
            $gdacsCount = $this->syncEvents(
                $gdacsItems,
                fn (array $item): ?array => $this->normalizeGdacsItem($item, $windowStart, $maxEventTime),
            );

            $this->info("GDACS (Internasional): {$gdacsCount} kejadian berhasil disimpan.");
        } catch (Throwable $exception) {
            $hasError = true;

            Log::error('Failed to fetch disaster data from GDACS.', [
                'source' => DisasterApiService::SOURCE_GDACS,
                'url' => $disasterApiService->gdacsUrl(),
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            $this->error("Gagal mengambil data GDACS: {$exception->getMessage()}");
        }

        $deletedCount = DisasterEvent::query()
            ->where('waktu_kejadian', '<', $windowStart)
            ->delete();

        $this->info("Menghapus {$deletedCount} data bencana kadaluarsa (> ".self::RETENTION_DAYS.' hari).');

        $nationalTotal = DisasterEvent::query()
            ->whereIn('sumber_api', [DisasterApiService::SOURCE_PETABENCANA, DisasterApiService::SOURCE_MANUAL])
            ->count();

        $internationalTotal = DisasterEvent::query()
            ->where('sumber_api', DisasterApiService::SOURCE_GDACS)
            ->count();

        $this->info("Total database (7 hari terakhir): Nasional = {$nationalTotal}, Internasional = {$internationalTotal}.");

        Log::info('Sinkronisasi API Bencana selesai', [
            'petabencana_synced' => $petaBencanaCount,
            'gdacs_synced' => $gdacsCount,
            'pruned_expired' => $deletedCount,
            'national_total' => $nationalTotal,
            'international_total' => $internationalTotal,
            'has_error' => $hasError,
        ]);

        return $hasError ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Normalize and upsert a batch of disaster events keyed strictly by unique external_id.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  callable(array<string, mixed>): ?array{
     *     sumber_api: string,
     *     external_id: string,
     *     nama_bencana: string,
     *     lokasi: string,
     *     koordinat_lat: float,
     *     koordinat_lng: float,
     *     waktu_kejadian: string,
     *     summary: string,
     *     severity: ?string,
     *     source_url: string,
     * }  $normalizer
     */
    private function syncEvents(array $items, callable $normalizer): int
    {
        $syncedCount = 0;

        foreach ($items as $item) {
            $event = $normalizer($item);

            if ($event === null) {
                continue;
            }

            DisasterEvent::query()->updateOrCreate(
                ['external_id' => $event['external_id']],
                [
                    'sumber_api' => $event['sumber_api'],
                    'nama_bencana' => $event['nama_bencana'],
                    'lokasi' => $event['lokasi'],
                    'koordinat_lat' => $event['koordinat_lat'],
                    'koordinat_lng' => $event['koordinat_lng'],
                    'waktu_kejadian' => $event['waktu_kejadian'],
                    'summary' => $event['summary'],
                    'severity' => $event['severity'],
                    'source_url' => $event['source_url'],
                ],
            );

            $syncedCount++;
        }

        return $syncedCount;
    }

    /**
     * Transform a PetaBencana.id GeoJSON feature (Point, Polygon, or MultiPolygon) into a DisasterEvent payload.
     *
     * @param  array<string, mixed>  $feature
     * @return ?array{
     *     sumber_api: string,
     *     external_id: string,
     *     nama_bencana: string,
     *     lokasi: string,
     *     koordinat_lat: float,
     *     koordinat_lng: float,
     *     waktu_kejadian: string,
     *     summary: string,
     *     severity: ?string,
     *     source_url: string,
     * }
     */
    private function normalizePetaBencanaFeature(array $feature, Carbon $windowStart, Carbon $windowEnd): ?array
    {
        $properties = Arr::get($feature, 'properties');
        $coordinates = $this->extractGeoJsonCoordinates($feature);

        if (! is_array($properties) || $coordinates === null) {
            return null;
        }

        $eventTime = $this->parseEventTime(Arr::get($properties, 'created_at'));

        if ($eventTime === null || ! $eventTime->betweenIncluded($windowStart, $windowEnd)) {
            return null;
        }

        $rawDisasterType = Arr::get($properties, 'disaster_type');
        $translatedDisasterType = $this->translateDisasterType($rawDisasterType);

        $rawTitle = Arr::get($properties, 'title');
        $trimmedTitle = is_string($rawTitle) ? trim($rawTitle) : '';
        $isTitleJustRawType = $trimmedTitle !== ''
            && is_string($rawDisasterType)
            && strcasecmp($trimmedTitle, trim($rawDisasterType)) === 0;

        $namaBencana = ($trimmedTitle !== '' && ! $isTitleJustRawType)
            ? Str::limit($trimmedTitle, 252)
            : ($translatedDisasterType ?? 'Bencana Alam');

        $rawRegion = $this->firstNonEmptyString([
            Arr::get($properties, 'tags.instance_region_code'),
            Arr::get($properties, 'tags.region_code'),
            Arr::get($properties, 'area_name'),
            Arr::get($properties, 'tags.district_id'),
        ], 'Indonesia');

        $lokasi = $this->translateIndonesianRegion($rawRegion);

        $summary = $this->cleanSummary(
            Arr::get($properties, 'text'),
            "Laporan kejadian {$namaBencana} di wilayah {$lokasi} berdasarkan pemantauan PetaBencana.id.",
        );

        $floodDepth = Arr::get($properties, 'report_data.flood_depth');
        $statusText = Arr::get($properties, 'status');
        $severity = null;

        if (is_numeric($floodDepth) && (float) $floodDepth > 0) {
            $severity = 'Tinggi Air '.(int) round((float) $floodDepth).' cm';
        } elseif (is_string($statusText) && trim($statusText) !== '') {
            $severity = Str::substr(Str::headline(trim($statusText)), 0, 50);
        }

        $rawPkey = Arr::get($properties, 'pkey');
        $pkeyPart = is_scalar($rawPkey) && trim((string) $rawPkey) !== ''
            ? trim((string) $rawPkey)
            : md5((string) json_encode($feature));

        $externalId = Str::substr('pb_'.$pkeyPart, 0, 120);

        return [
            'sumber_api' => DisasterApiService::SOURCE_PETABENCANA,
            'external_id' => $externalId,
            'nama_bencana' => $namaBencana,
            'lokasi' => $lokasi,
            'koordinat_lat' => $coordinates['lat'],
            'koordinat_lng' => $coordinates['lng'],
            'waktu_kejadian' => $eventTime->format('Y-m-d H:i:s'),
            'summary' => $summary,
            'severity' => $severity,
            'source_url' => self::PETABENCANA_SOURCE_URL,
        ];
    }

    /**
     * Transform a parsed GDACS RSS XML item into a DisasterEvent payload within the 7-day window.
     *
     * @param  array<string, mixed>  $item
     * @return ?array{
     *     sumber_api: string,
     *     external_id: string,
     *     nama_bencana: string,
     *     lokasi: string,
     *     koordinat_lat: float,
     *     koordinat_lng: float,
     *     waktu_kejadian: string,
     *     summary: string,
     *     severity: ?string,
     *     source_url: string,
     * }
     */
    private function normalizeGdacsItem(array $item, Carbon $windowStart, Carbon $windowEnd): ?array
    {
        $rawLat = Arr::get($item, 'lat');
        $rawLng = Arr::get($item, 'long');

        if (! is_numeric($rawLat) || ! is_numeric($rawLng)) {
            return null;
        }

        $coordinates = $this->validateCoordinates((float) $rawLng, (float) $rawLat);

        if ($coordinates === null) {
            return null;
        }

        $eventTime = $this->parseEventTime(
            Arr::get($item, 'fromdate') ?: Arr::get($item, 'pubDate'),
        );

        if ($eventTime === null || ! $eventTime->betweenIncluded($windowStart, $windowEnd)) {
            return null;
        }

        $rawEventType = is_string(Arr::get($item, 'eventtype')) ? strtoupper(trim((string) Arr::get($item, 'eventtype'))) : '';
        $eventTypeCode = $rawEventType !== '' ? $rawEventType : 'EVENT';
        $eventTypeLabel = self::GDACS_EVENT_TYPE_LABELS[$eventTypeCode] ?? $eventTypeCode;

        $rawEventId = Arr::get($item, 'eventid');
        $eventIdPart = is_scalar($rawEventId) && trim((string) $rawEventId) !== ''
            ? trim((string) $rawEventId)
            : md5((string) json_encode($item));

        $externalId = Str::substr("gdacs_{$eventTypeCode}_{$eventIdPart}", 0, 120);

        $namaBencana = $this->firstNonEmptyString([
            Arr::get($item, 'title'),
            $eventTypeLabel,
        ], 'International Disaster');

        $lokasi = $this->firstNonEmptyString([
            Arr::get($item, 'country'),
        ], 'Internasional');

        $rawAlertLevel = Arr::get($item, 'alertlevel');
        $severity = is_string($rawAlertLevel) && trim($rawAlertLevel) !== ''
            ? Str::substr(trim($rawAlertLevel), 0, 50)
            : null;

        $fallbackSummary = $severity !== null
            ? "Peringatan {$severity} untuk kejadian {$namaBencana} di {$lokasi} dari GDACS."
            : "Laporan kejadian {$namaBencana} di {$lokasi} dari GDACS.";

        $summary = $this->cleanSummary(
            Arr::get($item, 'description'),
            $fallbackSummary,
        );

        $sourceUrl = $this->resolveSafeUrl(
            Arr::get($item, 'link'),
            self::GDACS_FALLBACK_URL,
        );

        return [
            'sumber_api' => DisasterApiService::SOURCE_GDACS,
            'external_id' => $externalId,
            'nama_bencana' => $namaBencana,
            'lokasi' => $lokasi,
            'koordinat_lat' => $coordinates['lat'],
            'koordinat_lng' => $coordinates['lng'],
            'waktu_kejadian' => $eventTime->format('Y-m-d H:i:s'),
            'summary' => $summary,
            'severity' => $severity,
            'source_url' => $sourceUrl,
        ];
    }

    /**
     * Translate PetaBencana disaster_type slugs into clean Indonesian labels.
     */
    private function translateDisasterType(mixed $rawType): ?string
    {
        if (! is_string($rawType) || trim($rawType) === '') {
            return null;
        }

        $key = strtolower(trim($rawType));

        return self::PETABENCANA_DISASTER_LABELS[$key] ?? Str::headline($key);
    }

    /**
     * Translate Indonesian province ISO codes (e.g. ID-JK) into full province names.
     */
    private function translateIndonesianRegion(string $rawRegion): string
    {
        $normalizedCode = strtoupper(trim($rawRegion));

        if (isset(self::INDONESIA_REGION_LABELS[$normalizedCode])) {
            return self::INDONESIA_REGION_LABELS[$normalizedCode];
        }

        return $rawRegion;
    }

    /**
     * Extract a representative [lat, lng] coordinate from any GeoJSON geometry type
     * (Point, MultiPoint, LineString, Polygon, MultiPolygon, GeometryCollection, or bbox).
     *
     * GeoJSON stores coordinates in [longitude, latitude] order.
     *
     * @param  array<string, mixed>  $feature
     * @return ?array{lat: float, lng: float}
     */
    private function extractGeoJsonCoordinates(array $feature): ?array
    {
        $geometry = Arr::get($feature, 'geometry');

        if (is_array($geometry)) {
            $extracted = $this->extractFromGeometry($geometry);

            if ($extracted !== null) {
                return $extracted;
            }
        }

        // Direct geometry object fallback (e.g. TopoJSON Point)
        if (isset($feature['coordinates'])) {
            $extracted = $this->extractFromGeometry($feature);

            if ($extracted !== null) {
                return $extracted;
            }
        }

        $bbox = Arr::get($feature, 'bbox');

        if (
            is_array($bbox)
            && count($bbox) >= 4
            && is_numeric($bbox[0])
            && is_numeric($bbox[1])
            && is_numeric($bbox[2])
            && is_numeric($bbox[3])
        ) {
            return $this->validateCoordinates(
                ((float) $bbox[0] + (float) $bbox[2]) / 2,
                ((float) $bbox[1] + (float) $bbox[3]) / 2,
            );
        }

        return null;
    }

    /**
     * Extract centroid or first valid [lat, lng] from a GeoJSON geometry array.
     *
     * @param  array<string, mixed>  $geometry
     * @return ?array{lat: float, lng: float}
     */
    private function extractFromGeometry(array $geometry): ?array
    {
        $type = strtolower((string) Arr::get($geometry, 'type', ''));

        if ($type === 'geometrycollection') {
            $geometries = Arr::get($geometry, 'geometries');

            if (is_array($geometries)) {
                foreach ($geometries as $childGeometry) {
                    if (! is_array($childGeometry)) {
                        continue;
                    }

                    $coords = $this->extractFromGeometry($childGeometry);

                    if ($coords !== null) {
                        return $coords;
                    }
                }
            }

            return null;
        }

        $coordinates = Arr::get($geometry, 'coordinates');

        if (! is_array($coordinates) || $coordinates === []) {
            return null;
        }

        // Point: [lng, lat]
        if (count($coordinates) >= 2 && is_numeric($coordinates[0]) && is_numeric($coordinates[1])) {
            return $this->validateCoordinates((float) $coordinates[0], (float) $coordinates[1]);
        }

        // MultiPoint / LineString: [[lng, lat], ...]
        if (in_array($type, ['multipoint', 'linestring'], true)) {
            return $this->averageRingCoordinates($coordinates);
        }

        // Polygon: [[[lng, lat], ...], ...] -> outer ring is $coordinates[0]
        if ($type === 'polygon' && isset($coordinates[0]) && is_array($coordinates[0])) {
            return $this->averageRingCoordinates($coordinates[0]);
        }

        // MultiPolygon: [[[[lng, lat], ...]], ...] -> first polygon's outer ring is $coordinates[0][0]
        if ($type === 'multipolygon' && isset($coordinates[0][0]) && is_array($coordinates[0][0])) {
            return $this->averageRingCoordinates($coordinates[0][0]);
        }

        // Recursive fallback for untyped nested coordinate rings
        $flatPoints = $this->collectNestedPoints($coordinates);

        return $this->averageRingCoordinates($flatPoints);
    }

    /**
     * Compute the arithmetic centroid of a coordinate ring or point list, ignoring duplicate closing vertex.
     *
     * @param  array<int, mixed>  $points
     * @return ?array{lat: float, lng: float}
     */
    private function averageRingCoordinates(array $points): ?array
    {
        $validPoints = [];

        foreach ($points as $point) {
            if (! is_array($point) || count($point) < 2 || ! is_numeric($point[0]) || ! is_numeric($point[1])) {
                continue;
            }

            $validated = $this->validateCoordinates((float) $point[0], (float) $point[1]);

            if ($validated !== null) {
                $validPoints[] = $validated;
            }
        }

        $count = count($validPoints);

        if ($count === 0) {
            return null;
        }

        // Remove closing vertex if identical to opening vertex in a polygon ring
        if (
            $count > 1
            && $validPoints[0]['lat'] === $validPoints[$count - 1]['lat']
            && $validPoints[0]['lng'] === $validPoints[$count - 1]['lng']
        ) {
            array_pop($validPoints);
            $count--;
        }

        $sumLat = 0.0;
        $sumLng = 0.0;

        foreach ($validPoints as $point) {
            $sumLat += $point['lat'];
            $sumLng += $point['lng'];
        }

        return $this->validateCoordinates($sumLng / $count, $sumLat / $count);
    }

    /**
     * Recursively flatten nested GeoJSON coordinate arrays into [lng, lat] pairs.
     *
     * @param  array<mixed>  $node
     * @return list<array{0: float, 1: float}>
     */
    private function collectNestedPoints(array $node): array
    {
        if (count($node) >= 2 && is_numeric($node[0]) && is_numeric($node[1])) {
            return [[(float) $node[0], (float) $node[1]]];
        }

        $collected = [];

        foreach ($node as $child) {
            if (is_array($child)) {
                foreach ($this->collectNestedPoints($child) as $point) {
                    $collected[] = $point;
                }
            }
        }

        return $collected;
    }

    /**
     * Validate WGS84 longitude and latitude bounds.
     *
     * @return ?array{lat: float, lng: float}
     */
    private function validateCoordinates(float $lng, float $lat): ?array
    {
        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            return null;
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
        ];
    }

    /**
     * Strip HTML tags, normalize whitespace, and cap a disaster summary at 220 characters.
     */
    private function cleanSummary(mixed $rawText, string $fallback): string
    {
        if (is_string($rawText)) {
            $stripped = html_entity_decode(strip_tags($rawText), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $normalized = trim((string) preg_replace('/\s+/u', ' ', $stripped));

            if ($normalized !== '') {
                return Str::limit($normalized, self::SUMMARY_MAX_LENGTH, '');
            }
        }

        return Str::limit($fallback, self::SUMMARY_MAX_LENGTH, '');
    }

    /**
     * Validate that an external source URL uses http/https before storing it.
     */
    private function resolveSafeUrl(mixed $candidate, string $fallback): string
    {
        if (is_string($candidate)) {
            $trimmed = trim($candidate);

            if (
                $trimmed !== ''
                && filter_var($trimmed, FILTER_VALIDATE_URL) !== false
                && (str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'http://'))
            ) {
                return Str::substr($trimmed, 0, 500);
            }
        }

        return $fallback;
    }

    /**
     * Parse an external timestamp string into an application-timezone Carbon instance.
     */
    private function parseEventTime(mixed $rawTime): ?Carbon
    {
        if (! is_string($rawTime) || trim($rawTime) === '') {
            return null;
        }

        try {
            return Carbon::parse($rawTime)
                ->setTimezone((string) config('app.timezone', 'UTC'))
                ->startOfSecond();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Return the first trimmed non-empty string from candidate values.
     *
     * @param  list<mixed>  $candidates
     */
    private function firstNonEmptyString(array $candidates, string $fallback): string
    {
        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return Str::limit(trim($candidate), 252);
            }
        }

        return $fallback;
    }
}
