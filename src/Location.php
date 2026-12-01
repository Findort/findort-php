<?php

declare(strict_types=1);

namespace Findort;

final class Location
{
    public function __construct(
        public readonly float $lat,
        public readonly float $lon,
    ) {
    }

    /** Distance to another point in kilometres (haversine). */
    public function distanceTo(Location $other): float
    {
        $r = 6371.0088;
        $dLat = deg2rad($other->lat - $this->lat);
        $dLon = deg2rad($other->lon - $this->lon);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($this->lat)) * cos(deg2rad($other->lat)) * sin($dLon / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($a)));
    }
}
