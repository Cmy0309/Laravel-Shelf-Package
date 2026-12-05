<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfDiscoverServiceInterface
{
    /** One discover tab (trending, year, anime_season, country, library), one card per title across providers. */
    public function getShelfDiscoverList(array $data): array;

    /** Searches the library and every searching provider; provider results become one card per title. */
    public function searchShelfProviders(array $data): array;

    /** Registered providers with their attribution and whether they are configured. */
    public function getShelfProviderList(): array;
}
