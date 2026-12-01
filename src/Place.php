<?php

declare(strict_types=1);

namespace Findort;

/** One search result. */
final class Place
{
    /**
     * @param array{street?: string, housenumber?: string, postcode?: string, locality?: string, district?: string, city?: string, county?: string, state?: string, country?: string, countryCode?: string} $address
     * @param null|array{0: float, 1: float, 2: float, 3: float} $bbox [minLon, minLat, maxLon, maxLat]
     */
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $name,
        /** address, street, poi, locality, city, district, county, state, country */
        public readonly string $type,
        public readonly string $category,
        public readonly array $address,
        public readonly Location $location,
        public readonly ?array $bbox = null,
    ) {
    }

    public static function fromArray(array $a): self
    {
        return new self(
            id: (string) ($a['id'] ?? ''),
            label: (string) ($a['label'] ?? ''),
            name: (string) ($a['name'] ?? ''),
            type: (string) ($a['type'] ?? ''),
            category: (string) ($a['category'] ?? ''),
            address: (array) ($a['address'] ?? []),
            location: new Location((float) ($a['location']['lat'] ?? 0), (float) ($a['location']['lon'] ?? 0)),
            bbox: $a['bbox'] ?? null,
        );
    }

    public function street(): ?string { return $this->address['street'] ?? null; }
    public function housenumber(): ?string { return $this->address['housenumber'] ?? null; }
    public function postcode(): ?string { return $this->address['postcode'] ?? null; }
    public function city(): ?string { return $this->address['city'] ?? $this->address['locality'] ?? null; }
    public function countryCode(): ?string { return $this->address['countryCode'] ?? null; }
}
