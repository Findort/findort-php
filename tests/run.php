<?php

// Plain test runner, no PHPUnit needed: php tests/run.php [baseUrl]
declare(strict_types=1);

spl_autoload_register(fn ($c) => is_file($f = __DIR__ . '/../src/' . substr($c, strlen('Findort\\')) . '.php') && require $f);

use Findort\Findort;
use Findort\FindortException;

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? '✔ ' : '✖ ') . $name . PHP_EOL;
    $fails += $ok ? 0 : 1;
}

// Unit tests with a fake transport
$seen = [];
$fake = function (int $status, array $body) use (&$seen) {
    return function (string $url, array $headers) use ($status, $body, &$seen) {
        $seen[] = [$url, $headers];
        return [$status, json_encode($body)];
    };
};

$o = new Findort('sk_x', ['baseUrl' => 'http://api.test/', 'lang' => 'de', 'country' => ['ch', 'li'], 'transport' => $fake(200, ['results' => [[
    'id' => 'N1', 'label' => 'Bundesplatz 3, 3011 Bern', 'name' => 'Bundesplatz 3', 'type' => 'address', 'category' => 'place:house',
    'address' => ['street' => 'Bundesplatz', 'housenumber' => '3', 'postcode' => '3011', 'city' => 'Bern', 'countryCode' => 'CH'],
    'location' => ['lat' => 46.9465, 'lon' => 7.4443],
]]])]);
$p = $o->geocode('Bundesplatz 3', ['near' => [46.9, 7.4], 'types' => ['address']]);
parse_str(parse_url($seen[0][0], PHP_URL_QUERY), $q);
check('geocode maps result', $p?->city() === 'Bern' && $p->location->lat === 46.9465);
check('query params', $q['country'] === 'ch,li' && $q['near'] === '46.9,7.4' && $q['limit'] === '1' && $q['lang'] === 'de');
check('auth header', $seen[0][1]['Authorization'] === 'Bearer sk_x');
$o->search('Bahnhof', ['country' => 'de', 'lang' => 'en']);
parse_str(parse_url($seen[1][0], PHP_URL_QUERY), $q2);
check('per-call options win over defaults', $q2['country'] === 'de' && $q2['lang'] === 'en' && $q2['q'] === 'Bahnhof');
$o->reverse(46.9, 7.4, ['lang' => 'fr']);
parse_str(parse_url($seen[2][0], PHP_URL_QUERY), $q3);
check('reverse lang per call', $q3['lang'] === 'fr');
check('distance Bern–Zürich ~95 km', abs((new \Findort\Location(46.948, 7.447))->distanceTo(new \Findort\Location(47.377, 8.540)) - 95) < 3);

$short = [];
$o2 = new Findort(null, ['minLength' => 3, 'transport' => function (string $url) use (&$short) {
    $short[] = $url;
    return [200, json_encode(['results' => []])];
}]);
$o2->search('Be ');
$o2->search('  ');
check('minLength skips short queries', $short === []);
$o2->search('Bär');
check('minLength counts characters, not bytes', count($short) === 1);
$o2->search('Au', ['minLength' => 1]);
parse_str(parse_url($short[1], PHP_URL_QUERY), $q4);
check('minLength per call wins and is not sent', count($short) === 2 && !isset($q4['minLength']));

$err = new Findort(null, ['transport' => $fake(429, ['error' => ['code' => 'rate_limited', 'message' => 'slow']])]);
try {
    $err->search('x');
    check('error throws', false);
} catch (FindortException $e) {
    check('error throws', $e->getCode() === 429 && $e->errorCode === 'rate_limited');
}

// Default transport against a local server: no redirects (the key stays here), timeouts as their own error.
$port = random_int(20000, 40000);
$proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/fixtures/router.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
usleep(300000);
try {
    (new Findort('sk_x', ['baseUrl' => "http://127.0.0.1:$port"]))->search('x');
    check('redirect refused', false);
} catch (FindortException $e) {
    check('redirect refused', $e->errorCode === 'redirect_refused');
}
try {
    (new Findort('sk_x', ['baseUrl' => "http://127.0.0.1:$port/slow", 'timeout' => 0.3]))->search('x');
    check('timeout', false);
} catch (FindortException $e) {
    check('timeout', $e->errorCode === 'timeout');
}
proc_terminate($proc);

// Live test against a running server
if ($base = $argv[1] ?? null) {
    $live = new Findort(getenv('FINDORT_KEY') ?: null, ['baseUrl' => $base, 'lang' => 'de']);
    $hit = $live->geocode('Bundesplatz 3, Bern', ['country' => 'ch']);
    check('live geocode: ' . ($hit?->label ?? 'null'), $hit !== null && $hit->countryCode() === 'CH');
    $rev = $live->reverse(46.9465, 7.4443, ['limit' => 1]);
    check('live reverse: ' . ($rev[0]->label ?? 'null'), count($rev) === 1);
}

exit($fails ? 1 : 0);
