<?php

namespace PluginPlatform\Shelf\Catalog\Data;

final readonly class SeasonData
{
    /**
     * @param  list<UnitData>  $units  empty when the provider does not list units (only unitCount is known)
     */
    public function __construct(
        public int $seasonNo,
        public ?string $name = null,
        public string $unitKind = 'episode',
        public ?int $unitCount = null,
        public ?string $releaseStatus = null,
        public ?string $firstReleaseDate = null,
        public ?string $endDate = null,
        public array $units = [],
        public ?ExternalRef $ref = null,
    ) {}
}
