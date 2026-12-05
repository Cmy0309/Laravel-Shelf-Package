<?php

namespace PluginPlatform\Shelf\Catalog\Contracts;

use PluginPlatform\Shelf\Catalog\Data\TitleData;

interface ProvidesDiscover
{
    /** @return list<string> discover tabs this provider can fill: trending, year, anime_season, country */
    public function discoverTabs(): array;

    /**
     * @param  array{year?: int, season?: string, country?: string, type?: string}  $params
     * @return list<TitleData>
     */
    public function discover(string $tab, array $params = [], int $page = 1): array;
}
