<?php

namespace PluginPlatform\Shelf\Contracts;

use PluginPlatform\Shelf\DTO\TitleData;

interface ShelfPersonCreditsSourceContract
{
    /** @return list<TitleData> titles a person of this provider appeared in, newest first */
    public function fetchPersonCredits(string $externalId): array;
}
