<?php

// Checks that a release tag matches Findort::VERSION (Composer takes the version from the tag).
//
//   php scripts/check-version.php v1.2.3

declare(strict_types=1);

$source = (string) file_get_contents(__DIR__ . '/../src/Findort.php');
if (!preg_match("/const VERSION = '([^']+)'/", $source, $m)) {
    fwrite(STDERR, "✖ no VERSION constant in src/Findort.php\n");
    exit(1);
}
$version = $m[1];
$tag = preg_replace('#^refs/tags/#', '', $argv[1] ?? '');

if (!preg_match('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', $version)) {
    fwrite(STDERR, "✖ $version is not a semantic version\n");
    exit(1);
}
if ($tag !== '' && $tag !== "v$version") {
    fwrite(STDERR, "✖ tag $tag does not match Findort::VERSION $version (expected v$version)\n");
    exit(1);
}
echo "✔ version $version" . ($tag !== '' ? " matches $tag" : '') . PHP_EOL;
