<?php

namespace PluginPlatform\Shelf\Catalog\Data;

/**
 * A title as one provider describes it. A search or discover result fills the card fields only; a detail fetch also
 * fills seasons, credits and all images. type is a shelf_title_type value the provider is sure about; country,
 * language, genres and platforms are the provider's raw values (mapped through shelf_value_maps). rating is the
 * provider's own score on a 0-10 scale, ratingCount the number of votes behind it when the provider gives one.
 */
final readonly class TitleData
{
    /**
     * @param  list<array{name: string, locale: ?string}>  $names
     * @param  list<array{value: string, label: ?string}>  $genres
     * @param  list<array{value: string, label: ?string, url: ?string}>  $platforms
     * @param  list<SeasonData>  $seasons
     * @param  list<CreditData>  $credits
     * @param  list<ImageData>  $images
     * @param  list<ExternalRef>  $crossIds  the same title on other providers (IMDb, TVDB, MAL, ...)
     */
    public function __construct(
        public ExternalRef $ref,
        public string $name,
        public string $category = 'video',
        public ?string $type = null,
        public ?string $originalName = null,
        public array $names = [],
        public ?string $releaseStatus = null,
        public ?string $country = null,
        public ?string $language = null,
        public ?int $year = null,
        public ?string $firstReleaseDate = null,
        public ?string $endDate = null,
        public ?int $totalSeasons = null,
        public ?int $totalUnits = null,
        public ?int $lengthValue = null,
        public ?string $lengthUnit = null,
        public ?string $summary = null,
        public ?float $popularity = null,
        public ?float $rating = null,
        public ?int $ratingCount = null,
        public array $genres = [],
        public array $platforms = [],
        public array $seasons = [],
        public array $credits = [],
        public array $images = [],
        public array $crossIds = [],
        public bool $detailLoaded = false,
    ) {}

    public function image(string $kind): ?ImageData
    {
        foreach ($this->images as $image) {
            if ($image->kind === $kind) {
                return $image;
            }
        }

        return null;
    }
}
