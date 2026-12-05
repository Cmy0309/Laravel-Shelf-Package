<?php

namespace PluginPlatform\Shelf\Catalog\Contracts;

use PluginPlatform\Shelf\Catalog\Data\TitleData;

interface FetchesTitleDetail
{
    /** Full detail: seasons with units, credits, images and cross ids. */
    public function fetchTitle(string $externalType, string $externalId): TitleData;
}
