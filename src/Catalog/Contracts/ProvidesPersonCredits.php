<?php

namespace PluginPlatform\Shelf\Catalog\Contracts;

use PluginPlatform\Shelf\Catalog\Data\TitleData;

interface ProvidesPersonCredits
{
    /** @return list<TitleData> titles a person of this provider appeared in, newest first */
    public function fetchPersonCredits(string $externalId): array;
}
