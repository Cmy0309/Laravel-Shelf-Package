<?php

namespace PluginPlatform\Shelf\Catalog\Data;

final readonly class PersonData
{
    public function __construct(
        public ExternalRef $ref,
        public string $name,
        public ?string $originalName = null,
        public ?string $birthDate = null,
        public ?string $knownForRole = null,
        public ?ImageData $image = null,
    ) {}
}
