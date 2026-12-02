# Findort for PHP

[![CI](https://github.com/Findort/findort-php/actions/workflows/ci.yml/badge.svg)](https://github.com/Findort/findort-php/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/findort/findort.svg)](https://packagist.org/packages/findort/findort)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Geocoding and address search on OpenStreetMap: a tiny PHP client for the
[Findort](https://findort.ch) API. PHP 8.1 or newer, no dependencies (uses `ext-curl` when it is
there, otherwise `file_get_contents`).

> **Deutsch:** Offizielle PHP-Library für die [Findort](https://findort.ch)-API: Adressen und
> Orte suchen und Koordinaten auflösen. Die Dokumentation auf Deutsch steht auf
> [findort.ch](https://findort.ch).

You need a secret API key (`sk_…`) from [findort.ch](https://findort.ch). Keep it on the server.

## Install

```bash
composer require findort/findort
```

## Use

```php
use Findort\Findort;
use Findort\FindortException;

$findort = new Findort('sk_…', ['lang' => 'de', 'country' => 'ch']);

$place = $findort->geocode('Bundesplatz 3, Bern');        // best match or null
echo $place?->label, ' ', $place?->location->lat, ',', $place?->location->lon;

$places = $findort->search('Bahnhof', ['limit' => 5, 'near' => [46.95, 7.44]]);
$here = $findort->reverse(46.9465, 7.4443, ['limit' => 1]);

try {
    $findort->search('Zytglogge');
} catch (FindortException $e) {
    echo $e->getCode(), ' ', $e->errorCode; // e.g. 429 rate_limited, 0 timeout
}
```

### Options

| Option | Default | |
|---|---|---|
| `baseUrl` | `https://api.findort.ch` | |
| `lang` | none | language of results: `de`, `fr`, `it`, `en` |
| `country` | none | `'ch'` or `['ch', 'li']` |
| `timeout` | `8.0` | seconds |
| `minLength` | `0` (off) | `search` and `geocode` return `[]` without a request for shorter queries, e.g. `3` when you proxy search as you type |
| `transport` | curl or streams | `fn (string $url, array $headers): array{int, string}`, e.g. for tests |

Per call: `limit`, `lang`, `country`, `near`, `bbox`, `types`, `minLength` (search) and `limit`, `lang`,
`radius`, `types` (reverse). Options per call win over the defaults from the constructor.

For search as you type, debounce in the browser (wait about 200 ms after the last keystroke)
and set `minLength` to 3: one or two letters cost a request each and rarely find the right place.

### Results

Each result is a `Findort\Place` with `id`, `label`, `name`, `type`, `category`, `address`,
`location` (`lat`, `lon`, `distanceTo()` in km) and `bbox`, plus the helpers `street()`,
`housenumber()`, `postcode()`, `city()` and `countryCode()`.

### Errors

Everything that goes wrong is a `Findort\FindortException`: `getCode()` is the HTTP status,
`errorCode` the reason, for example `invalid_key`, `rate_limited` or `quota_exceeded`.
`timeout` and `network_error` (status 0) come from the client. The client never follows
redirects (`redirect_refused`), so your key cannot travel to another address.

## Development

```bash
composer install
composer test     # tests/run.php, no PHPUnit needed
composer lint     # PHPStan
```

Without a local PHP: `docker run --rm -v "$PWD":/app -w /app php:8.4-cli php tests/run.php`.

Issues and pull requests are welcome here. Releases: see [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](LICENSE). Map data © [OpenStreetMap contributors](https://www.openstreetmap.org/copyright) (ODbL).
