<?php

namespace PluginPlatform\Shelf\Catalog\Contracts;

use PluginPlatform\Shelf\Catalog\Data\TitleData;

interface SearchesTitles
{
    /** @return list<TitleData> */
    public function searchTitles(string $query, int $page = 1): array;
}
