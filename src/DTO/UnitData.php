<?php

namespace PluginPlatform\Shelf\DTO;

use PluginPlatform\Shelf\Enums\ShelfUnitVariant;

/** One episode / issue. releaseAt is an ISO 8601 date or date-time; a date alone means the start of that day. */
final readonly class UnitData
{
    public function __construct(
        public int $sort,
        public ?int $unitNo = null,
        public ?string $label = null,
        public ?string $name = null,
        public string $variant = ShelfUnitVariant::REGULAR->value,
        public ?string $releaseAt = null,
        public ?int $lengthValue = null,
        public ?string $lengthUnit = null,
    ) {}
}
