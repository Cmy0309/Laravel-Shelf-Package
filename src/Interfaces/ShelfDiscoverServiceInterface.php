<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfDiscoverServiceInterface
{
    /**
     * One discover tab (trending, year, anime_season, country, library), one card per title across providers.
     *
     * @standard-exception list.filterSort: the cards come live from the catalogue providers by tab and page (infinite scroll), not from a table with a filter / sort drawer
     */
    public function getShelfDiscoverList(array $data): array;

    /** Searches the library and every searching provider; provider results become one card per title. */
    public function searchShelfProviders(array $data): array;

    /**
     * Registered providers with their attribution and whether they are configured.
     *
     * @standard-exception list.filterSort: the registered catalogue providers, a short fixed list read from code; no filter / sort drawer
     */
    public function getShelfProviderList(): array;
}
