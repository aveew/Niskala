<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

class DisasterApiService
{
    public const string SOURCE_PETABENCANA = 'petabencana';

    public const string SOURCE_GDACS = 'gdacs';

    public const string SOURCE_MANUAL = 'manual';

    public const int SEVEN_DAYS_SECONDS = 604800;

    public const string USER_AGENT = 'NiskalaApp/1.0';

    /**
     * Get the configured PetaBencana.id 7-day GeoJSON reports endpoint URL.
     */
    public function petaBencanaUrl(): string
    {
        return (string) config(
            'services.petabencana.url',
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson',
        );
    }

    /**
     * Get the configured GDACS official XML/GeoRSS feed URL.
     */
    public function gdacsUrl(): string
    {
        return (string) config('services.gdacs.url', 'https://www.gdacs.org/xml/rss.xml');
    }

    /**
     * Fetch disaster reports from PetaBencana.id for the last 7 days (604800 seconds) in GeoJSON format.
     *
     * @param  array<string, scalar>  $query
     * @return list<array<string, mixed>>
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function fetchPetaBencana(array $query = []): array
    {
        $url = $this->petaBencanaUrl();
        $queryString = (string) parse_url($url, PHP_URL_QUERY);
        $baseUrl = $queryString !== '' ? strstr($url, '?', true) : $url;

        $existingParams = [];
        if ($queryString !== '') {
            parse_str($queryString, $existingParams);
        }

        $params = array_merge(
            [
                'timeperiod' => self::SEVEN_DAYS_SECONDS,
                'geoformat' => 'geojson',
            ],
            $existingParams,
            $query,
        );

        $response = $this->client(
            timeout: (int) config('services.petabencana.timeout', 20),
            accept: 'application/json',
        )->get((string) $baseUrl, $params)
            ->throw();

        if ($response->status() === 204 || trim($response->body()) === '') {
            return [];
        }

        $features = $response->json('result.features')
            ?? $response->json('features')
            ?? $response->json('result.objects.output.geometries');

        if (! is_array($features)) {
            return [];
        }

        return array_values(array_filter($features, is_array(...)));
    }

    /**
     * Fetch and parse international disaster events from the official GDACS GeoRSS XML feed.
     *
     * @return list<array{
     *     title: string,
     *     description: string,
     *     link: string,
     *     pubDate: string,
     *     eventtype: string,
     *     eventid: string,
     *     alertlevel: string,
     *     country: string,
     *     fromdate: string,
     *     lat: ?string,
     *     long: ?string,
     * }>
     *
     * @throws ConnectionException
     * @throws RequestException
     * @throws RuntimeException
     */
    public function fetchGDACS(): array
    {
        $response = $this->client(
            timeout: (int) config('services.gdacs.timeout', 20),
            accept: 'application/xml, application/rss+xml, text/xml',
        )->get($this->gdacsUrl())
            ->throw();

        $body = trim($response->body());

        if ($response->status() === 204 || $body === '') {
            return [];
        }

        $previousErrorState = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);

            if ($xml === false) {
                $errorMessages = array_map(
                    fn ($error): string => trim($error->message),
                    libxml_get_errors(),
                );
                libxml_clear_errors();

                throw new RuntimeException('Invalid GDACS XML feed: '.implode('; ', $errorMessages));
            }
        } finally {
            libxml_use_internal_errors($previousErrorState);
        }

        $items = $xml->channel->item ?? null;

        if ($items === null) {
            return [];
        }

        $namespaces = $xml->getNamespaces(true);
        $gdacsNs = (string) ($namespaces['gdacs'] ?? 'http://www.gdacs.org');
        $geoNs = (string) ($namespaces['geo'] ?? 'http://www.w3.org/2003/01/geo/wgs84_pos#');
        $georssNs = (string) ($namespaces['georss'] ?? 'http://www.georss.org/georss');

        $parsedItems = [];

        foreach ($items as $item) {
            $gdacs = $item->children($gdacsNs);
            $geo = $item->children($geoNs);
            $geoPoint = isset($geo->Point) ? $geo->Point->children($geoNs) : null;

            $lat = $this->firstNonEmptyXmlValue([
                $geo->lat ?? null,
                $geoPoint?->lat ?? null,
            ]);

            $long = $this->firstNonEmptyXmlValue([
                $geo->long ?? null,
                $geo->lon ?? null,
                $geoPoint?->long ?? null,
                $geoPoint?->lon ?? null,
            ]);

            if ($lat === null || $long === null) {
                $georss = $item->children($georssNs);
                $rawPoint = isset($georss->point) ? trim((string) $georss->point) : '';

                if ($rawPoint !== '') {
                    $parts = preg_split('/\s+/', $rawPoint);

                    if (is_array($parts) && count($parts) >= 2) {
                        $lat ??= $parts[0];
                        $long ??= $parts[1];
                    }
                }
            }

            $parsedItems[] = [
                'title' => trim((string) ($item->title ?? '')),
                'description' => trim((string) ($item->description ?? '')),
                'link' => trim((string) ($item->link ?? '')),
                'pubDate' => trim((string) ($item->pubDate ?? '')),
                'eventtype' => trim((string) ($gdacs->eventtype ?? '')),
                'eventid' => trim((string) ($gdacs->eventid ?? '')),
                'alertlevel' => trim((string) ($gdacs->alertlevel ?? '')),
                'country' => trim((string) ($gdacs->country ?? '')),
                'fromdate' => trim((string) ($gdacs->fromdate ?? '')),
                'lat' => $lat,
                'long' => $long,
            ];
        }

        return $parsedItems;
    }

    /**
     * Extract the first non-empty trimmed string value from candidate XML nodes.
     *
     * @param  list<mixed>  $nodes
     */
    private function firstNonEmptyXmlValue(array $nodes): ?string
    {
        foreach ($nodes as $node) {
            if ($node === null) {
                continue;
            }

            $value = trim((string) $node);

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Build a resilient HTTP client with SSL compatibility, Niskala User-Agent, timeout, and safe GET retries.
     */
    private function client(int $timeout, string $accept): PendingRequest
    {
        return Http::withoutVerifying()
            ->withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => $accept,
            ])
            ->connectTimeout(5)
            ->timeout($timeout)
            ->retry([200, 500], 0, function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429));
            });
    }
}
