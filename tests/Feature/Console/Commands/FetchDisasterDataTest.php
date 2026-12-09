<?php

namespace Tests\Feature\Console\Commands;

use App\Models\DisasterEvent;
use App\Services\DisasterApiService;
use Illuminate\Console\Scheduling\Event as ScheduleEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class FetchDisasterDataTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_fetches_petabencana_point_polygon_multipolygon_with_indonesian_translations_and_gdacs_rss(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $longReportText = 'Banjir setinggi 80 cm merendam kawasan permukiman warga di bantaran kali setelah hujan deras mengguyur sejak malam. '.str_repeat('Warga telah dievakuasi ke posko terdekat. ', 4);

        $gdacsRss = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"
     xmlns:geo="http://www.w3.org/2003/01/geo/wgs84_pos#"
     xmlns:gdacs="http://www.gdacs.org">
    <channel>
        <item>
            <title>M 5.8 Earthquake in Indonesia</title>
            <description><![CDATA[<p><b>Orange alert</b> for earthquake M 5.8 in Indonesia with <i>moderate</i> impact.</p>]]></description>
            <link>https://www.gdacs.org/report.aspx?eventid=1557413&amp;eventtype=EQ</link>
            <pubDate>Mon, 30 Nov 2026 06:00:00 GMT</pubDate>
            <geo:Point>
                <geo:lat>-7.22790612</geo:lat>
                <geo:long>107.90869934</geo:long>
            </geo:Point>
            <gdacs:eventtype>EQ</gdacs:eventtype>
            <gdacs:eventid>1557413</gdacs:eventid>
            <gdacs:alertlevel>Orange</gdacs:alertlevel>
            <gdacs:country>Indonesia</gdacs:country>
            <gdacs:fromdate>Mon, 30 Nov 2026 06:00:00 GMT</gdacs:fromdate>
        </item>
        <item>
            <title>Tropical Cyclone in Philippines</title>
            <description>Strong winds and heavy rainfall in Luzon.</description>
            <link>https://www.gdacs.org/report.aspx?eventid=1001245&amp;eventtype=TC</link>
            <pubDate>Thu, 03 Dec 2026 04:15:00 GMT</pubDate>
            <geo:lat>11.25000000</geo:lat>
            <geo:long>125.50000000</geo:long>
            <gdacs:eventtype>TC</gdacs:eventtype>
            <gdacs:eventid>1001245</gdacs:eventid>
            <gdacs:alertlevel>Green</gdacs:alertlevel>
            <gdacs:country>Philippines</gdacs:country>
            <gdacs:fromdate>Thu, 03 Dec 2026 04:15:00 GMT</gdacs:fromdate>
        </item>
    </channel>
</rss>
XML;

        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response([
                'statusCode' => 200,
                'result' => [
                    'type' => 'FeatureCollection',
                    'features' => [
                        // Point geometry
                        [
                            'type' => 'Feature',
                            'geometry' => [
                                'type' => 'Point',
                                'coordinates' => [106.84561234, -6.20884321],
                            ],
                            'properties' => [
                                'pkey' => '307014',
                                'disaster_type' => 'flood',
                                'title' => null,
                                'text' => $longReportText,
                                'report_data' => ['flood_depth' => 80],
                                'created_at' => '2026-11-28T07:55:03.649Z',
                                'tags' => ['instance_region_code' => 'ID-JK'],
                            ],
                        ],
                        // Polygon geometry -> centroid should be [107.62, -6.92]
                        [
                            'type' => 'Feature',
                            'geometry' => [
                                'type' => 'Polygon',
                                'coordinates' => [
                                    [
                                        [107.60, -6.90],
                                        [107.64, -6.90],
                                        [107.64, -6.94],
                                        [107.60, -6.94],
                                        [107.60, -6.90],
                                    ],
                                ],
                            ],
                            'properties' => [
                                'pkey' => '307099',
                                'disaster_type' => 'earthquake',
                                'title' => null,
                                'text' => '',
                                'status' => 'confirmed',
                                'created_at' => '2026-12-01T14:20:00Z',
                                'tags' => ['instance_region_code' => 'ID-JB'],
                            ],
                        ],
                        // MultiPolygon geometry -> centroid should be [115.20, -8.65]
                        [
                            'type' => 'Feature',
                            'geometry' => [
                                'type' => 'MultiPolygon',
                                'coordinates' => [
                                    [
                                        [
                                            [115.18, -8.63],
                                            [115.22, -8.63],
                                            [115.22, -8.67],
                                            [115.18, -8.67],
                                            [115.18, -8.63],
                                        ],
                                    ],
                                ],
                            ],
                            'properties' => [
                                'pkey' => '307150',
                                'disaster_type' => 'wind',
                                'title' => null,
                                'text' => 'Angin kencang menumbangkan pohon di Denpasar.',
                                'created_at' => '2026-12-02T10:00:00Z',
                                'tags' => ['instance_region_code' => 'ID-BA'],
                            ],
                        ],
                    ],
                ],
            ]),
            'https://www.gdacs.org/xml/rss.xml' => Http::response($gdacsRss, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan('disaster:fetch')
            ->expectsOutput('PetaBencana.id (Nasional): 3 kejadian berhasil disimpan.')
            ->expectsOutput('GDACS (Internasional): 2 kejadian berhasil disimpan.')
            ->expectsOutput('Menghapus 0 data bencana kadaluarsa (> 7 hari).')
            ->expectsOutput('Total database (7 hari terakhir): Nasional = 3, Internasional = 2.')
            ->assertSuccessful();

        $this->assertDatabaseCount('disaster_events', 5);

        $this->assertDatabaseHas('disaster_events', [
            'sumber_api' => DisasterApiService::SOURCE_PETABENCANA,
            'external_id' => 'pb_307014',
            'nama_bencana' => 'Banjir',
            'lokasi' => 'DKI Jakarta',
            'severity' => 'Tinggi Air 80 cm',
            'source_url' => 'https://petabencana.id/map',
        ]);

        $polygonEvent = DisasterEvent::query()->where('external_id', 'pb_307099')->firstOrFail();
        $this->assertSame('Gempa Bumi', $polygonEvent->nama_bencana);
        $this->assertSame('Jawa Barat', $polygonEvent->lokasi);
        $this->assertEqualsWithDelta(-6.92, (float) $polygonEvent->koordinat_lat, 0.0001);
        $this->assertEqualsWithDelta(107.62, (float) $polygonEvent->koordinat_lng, 0.0001);
        $this->assertSame('https://petabencana.id/map', $polygonEvent->source_url);

        $multiPolygonEvent = DisasterEvent::query()->where('external_id', 'pb_307150')->firstOrFail();
        $this->assertSame('Angin Kencang', $multiPolygonEvent->nama_bencana);
        $this->assertSame('Bali', $multiPolygonEvent->lokasi);
        $this->assertEqualsWithDelta(-8.65, (float) $multiPolygonEvent->koordinat_lat, 0.0001);
        $this->assertEqualsWithDelta(115.20, (float) $multiPolygonEvent->koordinat_lng, 0.0001);

        $this->assertDatabaseHas('disaster_events', [
            'sumber_api' => DisasterApiService::SOURCE_GDACS,
            'external_id' => 'gdacs_EQ_1557413',
            'nama_bencana' => 'M 5.8 Earthquake in Indonesia',
            'lokasi' => 'Indonesia',
            'summary' => 'Orange alert for earthquake M 5.8 in Indonesia with moderate impact.',
            'severity' => 'Orange',
            'source_url' => 'https://www.gdacs.org/report.aspx?eventid=1557413&eventtype=EQ',
        ]);

        $this->assertDatabaseHas('disaster_events', [
            'sumber_api' => DisasterApiService::SOURCE_GDACS,
            'external_id' => 'gdacs_TC_1001245',
            'nama_bencana' => 'Tropical Cyclone in Philippines',
            'lokasi' => 'Philippines',
            'severity' => 'Green',
            'source_url' => 'https://www.gdacs.org/report.aspx?eventid=1001245&eventtype=TC',
        ]);

        $petaBencanaPoint = DisasterEvent::query()->where('external_id', 'pb_307014')->firstOrFail();
        $this->assertLessThanOrEqual(220, mb_strlen((string) $petaBencanaPoint->summary));
    }

    public function test_prunes_events_older_than_seven_days_and_filters_out_stale_rss_and_geojson_events(): void
    {
        $this->travelTo('2026-12-03 12:00:00');

        $expiredEvent = DisasterEvent::query()->create([
            'sumber_api' => DisasterApiService::SOURCE_GDACS,
            'external_id' => 'gdacs_EQ_900001',
            'nama_bencana' => 'Old Earthquake 8 Days Ago',
            'lokasi' => 'Chile',
            'koordinat_lat' => -33.44889000,
            'koordinat_lng' => -70.66926500,
            'waktu_kejadian' => '2026-11-25 11:59:59',
        ]);

        $recentExistingEvent = DisasterEvent::query()->create([
            'sumber_api' => DisasterApiService::SOURCE_PETABENCANA,
            'external_id' => 'pb_305000',
            'nama_bencana' => 'Banjir 3 Hari Lalu',
            'lokasi' => 'Jawa Barat',
            'koordinat_lat' => -6.91746400,
            'koordinat_lng' => 107.61912300,
            'waktu_kejadian' => '2026-11-30 12:00:00',
        ]);

        $gdacsRss = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"
     xmlns:geo="http://www.w3.org/2003/01/geo/wgs84_pos#"
     xmlns:gdacs="http://www.gdacs.org">
    <channel>
        <item>
            <title>Current Earthquake Today</title>
            <description>Recent quake in Japan.</description>
            <link>https://www.gdacs.org/report.aspx?eventid=1558001&amp;eventtype=EQ</link>
            <geo:lat>35.68</geo:lat>
            <geo:long>139.69</geo:long>
            <gdacs:eventtype>EQ</gdacs:eventtype>
            <gdacs:eventid>1558001</gdacs:eventid>
            <gdacs:country>Japan</gdacs:country>
            <gdacs:fromdate>Thu, 03 Dec 2026 11:30:00 GMT</gdacs:fromdate>
        </item>
        <item>
            <title>Stale GDACS Event 9 Days Ago</title>
            <description>Expired event should be filtered out.</description>
            <link>https://www.gdacs.org/report.aspx?eventid=1558002&amp;eventtype=EQ</link>
            <geo:lat>35.68</geo:lat>
            <geo:long>139.69</geo:long>
            <gdacs:eventtype>EQ</gdacs:eventtype>
            <gdacs:eventid>1558002</gdacs:eventid>
            <gdacs:country>Japan</gdacs:country>
            <gdacs:fromdate>Tue, 24 Nov 2026 10:00:00 GMT</gdacs:fromdate>
        </item>
    </channel>
</rss>
XML;

        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response([
                'statusCode' => 200,
                'result' => [
                    'type' => 'FeatureCollection',
                    'features' => [
                        [
                            'type' => 'Feature',
                            'geometry' => ['type' => 'Point', 'coordinates' => [106.85, -6.21]],
                            'properties' => [
                                'pkey' => '300001',
                                'title' => 'Stale Flood Just Over 7 Days',
                                'created_at' => '2026-11-26T11:59:59Z',
                                'tags' => ['instance_region_code' => 'ID-JK'],
                            ],
                        ],
                        [
                            'type' => 'Feature',
                            'geometry' => ['type' => 'Point', 'coordinates' => [106.85, -6.21]],
                            'properties' => [
                                'pkey' => '300002',
                                'title' => 'Boundary Flood Exactly 7 Days',
                                'created_at' => '2026-11-26T12:00:00Z',
                                'tags' => ['instance_region_code' => 'ID-JK'],
                            ],
                        ],
                    ],
                ],
            ]),
            'https://www.gdacs.org/xml/rss.xml' => Http::response($gdacsRss, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan('disaster:fetch')
            ->expectsOutput('PetaBencana.id (Nasional): 1 kejadian berhasil disimpan.')
            ->expectsOutput('GDACS (Internasional): 1 kejadian berhasil disimpan.')
            ->expectsOutput('Menghapus 1 data bencana kadaluarsa (> 7 hari).')
            ->assertSuccessful();

        $this->assertDatabaseMissing('disaster_events', ['id' => $expiredEvent->id]);
        $this->assertDatabaseHas('disaster_events', ['id' => $recentExistingEvent->id]);
        $this->assertDatabaseHas('disaster_events', ['external_id' => 'pb_300002']);
        $this->assertDatabaseHas('disaster_events', ['external_id' => 'gdacs_EQ_1558001']);
        $this->assertDatabaseMissing('disaster_events', ['external_id' => 'pb_300001']);
        $this->assertDatabaseMissing('disaster_events', ['external_id' => 'gdacs_EQ_1558002']);
        $this->assertDatabaseCount('disaster_events', 3);
    }

    public function test_updates_existing_event_by_unique_external_id_without_overwriting_different_events(): void
    {
        $this->travelTo('2026-12-03 12:00:00');

        DisasterEvent::query()->create([
            'sumber_api' => DisasterApiService::SOURCE_PETABENCANA,
            'external_id' => 'pb_307014',
            'nama_bencana' => 'Banjir',
            'lokasi' => 'Indonesia',
            'koordinat_lat' => -6.20000000,
            'koordinat_lng' => 106.80000000,
            'waktu_kejadian' => '2026-12-01 06:00:00',
        ]);

        DisasterEvent::query()->create([
            'sumber_api' => DisasterApiService::SOURCE_GDACS,
            'external_id' => 'gdacs_EQ_1557413',
            'nama_bencana' => 'M 5.8 Earthquake in Java',
            'lokasi' => 'Java',
            'koordinat_lat' => -7.10000000,
            'koordinat_lng' => 107.10000000,
            'waktu_kejadian' => '2026-12-02 06:00:00',
        ]);

        $gdacsRss = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"
     xmlns:geo="http://www.w3.org/2003/01/geo/wgs84_pos#"
     xmlns:gdacs="http://www.gdacs.org">
    <channel>
        <item>
            <title>M 6.2 Earthquake in Indonesia</title>
            <description>Updated earthquake magnitude.</description>
            <link>https://www.gdacs.org/report.aspx?eventid=1557413&amp;eventtype=EQ</link>
            <geo:lat>-7.22790612</geo:lat>
            <geo:long>107.90869934</geo:long>
            <gdacs:eventtype>EQ</gdacs:eventtype>
            <gdacs:eventid>1557413</gdacs:eventid>
            <gdacs:alertlevel>Red</gdacs:alertlevel>
            <gdacs:country>Indonesia</gdacs:country>
            <gdacs:fromdate>Wed, 02 Dec 2026 06:15:00 GMT</gdacs:fromdate>
        </item>
    </channel>
</rss>
XML;

        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response([
                'statusCode' => 200,
                'result' => [
                    'type' => 'FeatureCollection',
                    'features' => [
                        [
                            'type' => 'Feature',
                            'geometry' => ['type' => 'Point', 'coordinates' => [106.84561234, -6.20884321]],
                            'properties' => [
                                'pkey' => '307014',
                                'title' => 'Banjir Jakarta Pusat',
                                'disaster_type' => 'flood',
                                'created_at' => '2026-12-01T06:05:00Z',
                                'tags' => ['instance_region_code' => 'ID-JK'],
                            ],
                        ],
                        [
                            'type' => 'Feature',
                            'geometry' => ['type' => 'Point', 'coordinates' => [110.3695, -7.7956]],
                            'properties' => [
                                'pkey' => '307015',
                                'disaster_type' => 'volcano',
                                'created_at' => '2026-12-01T06:05:00Z',
                                'tags' => ['instance_region_code' => 'ID-YO'],
                            ],
                        ],
                    ],
                ],
            ]),
            'https://www.gdacs.org/xml/rss.xml' => Http::response($gdacsRss, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan('disaster:fetch')->assertSuccessful();
        $this->artisan('disaster:fetch')->assertSuccessful();

        $this->assertDatabaseCount('disaster_events', 3);

        $petaBencana = DisasterEvent::query()->where('external_id', 'pb_307014')->firstOrFail();
        $this->assertSame('Banjir Jakarta Pusat', $petaBencana->nama_bencana);
        $this->assertSame('DKI Jakarta', $petaBencana->lokasi);

        $secondPetaBencana = DisasterEvent::query()->where('external_id', 'pb_307015')->firstOrFail();
        $this->assertSame('Gunung Api', $secondPetaBencana->nama_bencana);
        $this->assertSame('DI Yogyakarta', $secondPetaBencana->lokasi);

        $gdacs = DisasterEvent::query()->where('external_id', 'gdacs_EQ_1557413')->firstOrFail();
        $this->assertSame('M 6.2 Earthquake in Indonesia', $gdacs->nama_bencana);
        $this->assertSame('Red', $gdacs->severity);
    }

    public function test_skips_malformed_features_with_invalid_coordinates_or_timestamp(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response([
                'statusCode' => 200,
                'result' => [
                    'type' => 'FeatureCollection',
                    'features' => [
                        [
                            'type' => 'Feature',
                            'geometry' => ['type' => 'Point', 'coordinates' => [250.0, -95.0]],
                            'properties' => [
                                'pkey' => 'bad-1',
                                'disaster_type' => 'flood',
                                'created_at' => '2026-12-03T07:55:03Z',
                            ],
                        ],
                        [
                            'type' => 'Feature',
                            'geometry' => ['type' => 'Point', 'coordinates' => [106.8, -6.2]],
                            'properties' => [
                                'pkey' => 'bad-2',
                                'disaster_type' => 'flood',
                                'created_at' => 'invalid-date',
                            ],
                        ],
                    ],
                ],
            ]),
            'https://www.gdacs.org/xml/rss.xml' => Http::response('<rss version="2.0"><channel></channel></rss>', 200),
        ]);

        $this->artisan('disaster:fetch')
            ->expectsOutput('PetaBencana.id (Nasional): 0 kejadian berhasil disimpan.')
            ->expectsOutput('GDACS (Internasional): 0 kejadian berhasil disimpan.')
            ->assertSuccessful();

        $this->assertDatabaseCount('disaster_events', 0);
    }

    public function test_continues_syncing_gdacs_and_returns_failure_when_petabencana_returns_500(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        Sleep::fake();

        $gdacsRss = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"
     xmlns:geo="http://www.w3.org/2003/01/geo/wgs84_pos#"
     xmlns:gdacs="http://www.gdacs.org">
    <channel>
        <item>
            <title>Volcano Alert Merapi</title>
            <description>Volcanic ash observed.</description>
            <link>https://www.gdacs.org/report.aspx?eventid=98001&amp;eventtype=VO</link>
            <geo:lat>-7.7956</geo:lat>
            <geo:long>110.3695</geo:long>
            <gdacs:eventtype>VO</gdacs:eventtype>
            <gdacs:eventid>98001</gdacs:eventid>
            <gdacs:country>Indonesia</gdacs:country>
            <gdacs:fromdate>Thu, 03 Dec 2026 08:00:00 GMT</gdacs:fromdate>
        </item>
    </channel>
</rss>
XML;

        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response(
                ['error' => 'Service unavailable'],
                500,
            ),
            'https://www.gdacs.org/xml/rss.xml' => Http::response($gdacsRss, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan('disaster:fetch')
            ->expectsOutput('GDACS (Internasional): 1 kejadian berhasil disimpan.')
            ->assertFailed();

        $this->assertDatabaseCount('disaster_events', 1);
        $this->assertDatabaseHas('disaster_events', [
            'sumber_api' => DisasterApiService::SOURCE_GDACS,
            'external_id' => 'gdacs_VO_98001',
            'nama_bencana' => 'Volcano Alert Merapi',
            'lokasi' => 'Indonesia',
        ]);
    }

    public function test_schedules_fetch_disaster_data_command_every_fifteen_minutes_without_overlapping(): void
    {
        $events = app(Schedule::class)->events();

        $scheduledEvent = collect($events)->first(
            fn (ScheduleEvent $event): bool => is_string($event->command) && str_contains($event->command, 'disaster:fetch'),
        );

        $this->assertInstanceOf(ScheduleEvent::class, $scheduledEvent);
        $this->assertSame('*/15 * * * *', $scheduledEvent->expression);
        $this->assertTrue($scheduledEvent->withoutOverlapping);
        $this->assertSame(14, $scheduledEvent->expiresAt);
    }
}
