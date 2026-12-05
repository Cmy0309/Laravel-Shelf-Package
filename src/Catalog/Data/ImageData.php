<?php

namespace PluginPlatform\Shelf\Catalog\Data;

/** An image on a provider: path is the provider's own path (TMDB '/abc.jpg') or an absolute URL. */
final readonly class ImageData
{
    public function __construct(
        public string $kind,
        public string $path,
        public ?string $locale = null,
        public ?int $width = null,
        public ?int $height = null,
        public bool $isPrimary = true,
    ) {}
}
