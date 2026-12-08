<?php

namespace PluginPlatform\Shelf\Contracts;

use PluginPlatform\Shelf\DTO\TitleData;

interface ShelfTitleDetailSourceContract
{
    /** Full detail: seasons with units, credits, images and cross ids. */
    public function fetchTitle(string $externalType, string $externalId): TitleData;
}
