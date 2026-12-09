<?php

namespace Tests\Feature\Services;

use App\Services\DisasterApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\TestCase;

class DisasterApiServiceTest extends TestCase
{
    public function test_fetches_petabencana_geojson_features_for_seven_days(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response([
                'statusCode' => 200,
                'result' => [
                    'type' => 'FeatureCollection',
                    'features' => [
                        [
                            'type' => 'Feature',
                            'geometry' => [
                                'type' => 'Point',
                                'coordinates' => [106.8456, -6.2088],
                            ],
                            'properties' => [
                                'pkey' => '307014',
                                'disaster_type' => 'flood',
                                'created_at' => '2026-12-01T07:55:03.649Z',
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $features = app(DisasterApiService::class)->fetchPetaBencana();

        $this->assertCount(1, $features);
        $this->assertSame('307014', $features[0]['properties']['pkey']);
        $this->assertSame([106.8456, -6.2088], $features[0]['geometry']['coordinates']);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === 'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson'
            && $request->hasHeader('User-Agent', 'NiskalaApp/1.0'));
    }

    public function test_returns_empty_list_when_petabencana_result_is_null(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response([
                'statusCode' => 200,
                'result' => null,
            ]),
        ]);

        $features = app(DisasterApiService::class)->fetchPetaBencana();

        $this->assertSame([], $features);
        Http::assertSentCount(1);
    }

    public function test_fetches_and_parses_gdacs_rss_xml_with_namespaces_and_coordinates(): void
    {
        $rssXml = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"
     xmlns:geo="http://www.w3.org/2003/01/geo/wgs84_pos#"
     xmlns:gdacs="http://www.gdacs.org">
    <channel>
        <title>GDACS RSS Feed</title>
        <item>
            <title>Orange earthquake alert (Magnitude 6.2M) in Indonesia</title>
            <description><![CDATA[<p>On 12/01/2026 an <b>earthquake</b> occurred in Indonesia.</p>]]></description>
            <link>https://www.gdacs.org/report.aspx?eventid=1557413&amp;eventtype=EQ</link>
            <pubDate>Tue, 01 Dec 2026 06:00:00 GMT</pubDate>
            <geo:Point>
                <geo:lat>-7.2279</geo:lat>
                <geo:long>107.9087</geo:long>
            </geo:Point>
            <gdacs:eventtype>EQ</gdacs:eventtype>
            <gdacs:eventid>1557413</gdacs:eventid>
            <gdacs:alertlevel>Orange</gdacs:alertlevel>
            <gdacs:country>Indonesia</gdacs:country>
            <gdacs:fromdate>Tue, 01 Dec 2026 05:45:00 GMT</gdacs:fromdate>
        </item>
        <item>
            <title>Green flood alert in Philippines</title>
            <description>Flooding reported across Luzon.</description>
            <link>https://www.gdacs.org/report.aspx?eventid=20045&amp;eventtype=FL</link>
            <pubDate>Wed, 02 Dec 2026 09:00:00 GMT</pubDate>
            <geo:lat>14.5995</geo:lat>
            <geo:long>120.9842</geo:long>
            <gdacs:eventtype>FL</gdacs:eventtype>
            <gdacs:eventid>20045</gdacs:eventid>
            <gdacs:alertlevel>Green</gdacs:alertlevel>
            <gdacs:country>Philippines</gdacs:country>
            <gdacs:fromdate>Wed, 02 Dec 2026 08:30:00 GMT</gdacs:fromdate>
        </item>
    </channel>
</rss>
XML;

        Http::preventStrayRequests();
        Http::fake([
            'https://www.gdacs.org/xml/rss.xml' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
        ]);

        $items = app(DisasterApiService::class)->fetchGDACS();

        $this->assertCount(2, $items);
        $this->assertSame('EQ', $items[0]['eventtype']);
        $this->assertSame('1557413', $items[0]['eventid']);
        $this->assertSame('Orange', $items[0]['alertlevel']);
        $this->assertSame('Indonesia', $items[0]['country']);
        $this->assertSame('-7.2279', $items[0]['lat']);
        $this->assertSame('107.9087', $items[0]['long']);
        $this->assertSame('https://www.gdacs.org/report.aspx?eventid=1557413&eventtype=EQ', $items[0]['link']);

        $this->assertSame('FL', $items[1]['eventtype']);
        $this->assertSame('14.5995', $items[1]['lat']);
        $this->assertSame('120.9842', $items[1]['long']);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === 'https://www.gdacs.org/xml/rss.xml'
            && $request->hasHeader('User-Agent', 'NiskalaApp/1.0'));
    }

    public function test_throws_runtime_exception_when_gdacs_returns_malformed_xml(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.gdacs.org/xml/rss.xml' => Http::response('<rss><broken', 200),
        ]);

        $this->expectException(RuntimeException::class);

        app(DisasterApiService::class)->fetchGDACS();
    }

    public function test_retries_and_throws_request_exception_on_500_server_error(): void
    {
        Sleep::fake();
        Http::preventStrayRequests();
        Http::fake([
            'https://www.gdacs.org/xml/rss.xml' => Http::response('Server Error', 500),
        ]);

        try {
            app(DisasterApiService::class)->fetchGDACS();
            $this->fail('Expected RequestException to be thrown on 500 response.');
        } catch (RequestException $exception) {
            $this->assertSame(500, $exception->response->status());
        }

        Http::assertSentCount(3);
        Sleep::assertSleptTimes(2);
    }

    public function test_does_not_retry_and_throws_request_exception_on_404_not_found(): void
    {
        Sleep::fake();
        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response(
                ['error' => 'Not found'],
                404,
            ),
        ]);

        try {
            app(DisasterApiService::class)->fetchPetaBencana();
            $this->fail('Expected RequestException to be thrown on 404 response.');
        } catch (RequestException $exception) {
            $this->assertSame(404, $exception->response->status());
        }

        Http::assertSentCount(1);
        Sleep::assertNeverSlept();
    }

    public function test_uses_configured_urls_from_services_config(): void
    {
        config()->set('services.petabencana.url', 'https://custom.petabencana.test/v2/reports');
        config()->set('services.gdacs.url', 'https://custom.gdacs.test/rss.xml');

        Http::preventStrayRequests();
        Http::fake([
            'https://custom.petabencana.test/v2/reports?timeperiod=604800&geoformat=geojson' => Http::response([
                'result' => ['features' => []],
            ]),
            'https://custom.gdacs.test/rss.xml' => Http::response('<rss version="2.0"><channel></channel></rss>', 200),
        ]);

        $service = app(DisasterApiService::class);
        $this->assertSame([], $service->fetchPetaBencana());
        $this->assertSame([], $service->fetchGDACS());

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://custom.petabencana.test/v2/reports?timeperiod=604800&geoformat=geojson');
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://custom.gdacs.test/rss.xml');
    }
}
