<?php

namespace PluginPlatform\Shelf\Contracts;

use PluginPlatform\Shelf\DTO\TitleData;

interface ShelfTitleSearchSourceContract
{
    /** @return list<TitleData> */
    public function searchTitles(string $query, int $page = 1): array;
}
