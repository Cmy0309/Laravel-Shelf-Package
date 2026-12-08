<?php

namespace PluginPlatform\Shelf\Contracts;

use PluginPlatform\Shelf\DTO\ExternalRef;

/**
 * A title data provider (TMDB, Bangumi, AniList, TVmaze, ...). A provider is registered with the container tag
 * 'shelf.providers' and adds capabilities by implementing ShelfTitleSearchSourceContract, ShelfTitleDetailSourceContract, ShelfDiscoverSourceContract or
 * ShelfPersonCreditsSourceContract. A new provider never needs a migration: provider names are plain strings.
 */
interface ShelfProviderContract
{
    /** Registry name stored in shelf_external_ids.provider, e.g. 'tmdb'. */
    public function name(): string;

    public function label(): string;

    /** False while a required key is missing: the provider is then skipped. */
    public function isConfigured(): bool;

    /** @return array{name: string, notice: string, url: string, logo_url: ?string, licence: ?string} shown wherever its data is shown */
    public function attribution(): array;

    /** Absolute URL of an image path of this provider, in a size fitting the kind. */
    public function imageUrl(string $path, string $kind): string;

    /** Link to the record on the provider's site. */
    public function externalUrl(ExternalRef $ref): ?string;

    /**
     * One small uncached request that proves the API answers with the configured key (for the health check).
     * Throws ShelfException when it does not.
     */
    public function probe(): void;
}
