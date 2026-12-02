<?php

declare(strict_types=1);

namespace Findort;

/**
 * Findort PHP client: geocoding on OpenStreetMap. No dependencies (ext-curl or allow_url_fopen).
 *
 *     $findort = new Findort('sk_…');
 *     $place = $findort->geocode('Bundesplatz 3, Bern');
 *     echo $place?->label;
 */
final class Findort
{
    public const VERSION = '1.1.0';

    public const DEFAULT_BASE_URL = 'https://api.findort.ch';

    /** @var null|callable(string, array<string, string>): array{0: int, 1: string} */
    private $transport;

    /**
     * @param array{baseUrl?: string, lang?: string, country?: string|list<string>, timeout?: float, minLength?: int, transport?: callable} $options
     */
    public function __construct(
        private readonly ?string $key = null,
        private readonly array $options = [],
    ) {
        $this->transport = $options['transport'] ?? null;
    }

    /**
     * Search places by text. Queries shorter than `minLength` characters (trimmed) return []
     * without a request, which saves requests when you proxy search as you type.
     *
     * @param array{limit?: int, lang?: string, country?: string|list<string>, near?: array{0: float, 1: float}|string, bbox?: list<float>|string, types?: list<string>|string, minLength?: int} $options
     * @return list<Place>
     */
    public function search(string $q, array $options = []): array
    {
        $min = (int) ($options['minLength'] ?? $this->options['minLength'] ?? 0);
        unset($options['minLength']);
        if (mb_strlen(trim($q)) < max(1, $min)) {
            return [];
        }
        // Per-call options win over the defaults from the constructor; q always comes from the argument.
        return $this->get('/v1/search', ['q' => $q] + $options + [
            'lang' => $this->options['lang'] ?? null,
            'country' => $this->options['country'] ?? null,
        ]);
    }

    /**
     * What is at this coordinate?
     *
     * @param array{limit?: int, lang?: string, radius?: float, types?: list<string>|string} $options
     * @return list<Place>
     */
    public function reverse(float $lat, float $lon, array $options = []): array
    {
        return $this->get('/v1/reverse', ['lat' => $lat, 'lon' => $lon] + $options + ['lang' => $this->options['lang'] ?? null]);
    }

    /** The single best match, or null. */
    public function geocode(string $q, array $options = []): ?Place
    {
        return $this->search($q, ['limit' => 1] + $options)[0] ?? null;
    }

    /** @return list<Place> */
    private function get(string $path, array $params): array
    {
        $query = [];
        foreach ($params as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $query[$k] = is_array($v) ? implode(',', array_map('strval', $v)) : (is_bool($v) ? ($v ? 'true' : 'false') : (string) $v);
        }
        $url = rtrim($this->options['baseUrl'] ?? self::DEFAULT_BASE_URL, '/') . $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $headers = ['Accept' => 'application/json', 'User-Agent' => 'findort-php/' . self::VERSION];
        if ($this->key !== null) {
            $headers['Authorization'] = 'Bearer ' . $this->key;
        }

        [$status, $body] = ($this->transport ?? $this->defaultTransport(...))($url, $headers);
        $data = json_decode($body, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            throw new FindortException(
                $data['error']['message'] ?? "HTTP $status",
                $status,
                $data['error']['code'] ?? 'http_error',
            );
        }

        return array_map(Place::fromArray(...), $data['results'] ?? []);
    }

    /**
     * @param array<string, string> $headers
     * @return array{0: int, 1: string}
     */
    private function defaultTransport(string $url, array $headers): array
    {
        $timeout = (float) ($this->options['timeout'] ?? 8.0);
        $lines = [];
        foreach ($headers as $k => $v) {
            $lines[] = "$k: $v";
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $lines,
                CURLOPT_TIMEOUT_MS => (int) ($timeout * 1000),
                // No redirects: the key must never travel to another address.
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $body = curl_exec($ch);
            if ($body === false) {
                $error = curl_error($ch);
                if (curl_errno($ch) === 28) { // CURLE_OPERATION_TIMEDOUT
                    throw new FindortException("No answer within {$timeout} s", 0, 'timeout');
                }
                throw new FindortException("Request failed: $error", 0, 'network_error');
            }
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if ($status >= 300 && $status < 400) {
                throw new FindortException('The API answered with a redirect; check baseUrl', $status, 'redirect_refused');
            }
            return [$status, (string) $body];
        }

        $ctx = stream_context_create(['http' => [
            'method' => 'GET',
            'header' => implode("\r\n", $lines),
            'timeout' => $timeout,
            'ignore_errors' => true,
            'follow_location' => 0, // no redirects: the key must never travel to another address
        ]]);
        $started = microtime(true);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            if (microtime(true) - $started >= $timeout) {
                throw new FindortException("No answer within {$timeout} s", 0, 'timeout');
            }
            throw new FindortException('Request failed', 0, 'network_error');
        }
        $status = 0;
        $responseHeaders = function_exists('http_get_last_response_headers')
            ? (http_get_last_response_headers() ?? [])
            : ($http_response_header ?? []);
        foreach ($responseHeaders as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                $status = (int) $m[1];
            }
        }
        if ($status >= 300 && $status < 400) {
            throw new FindortException('The API answered with a redirect; check baseUrl', $status, 'redirect_refused');
        }
        return [$status, $body];
    }
}
