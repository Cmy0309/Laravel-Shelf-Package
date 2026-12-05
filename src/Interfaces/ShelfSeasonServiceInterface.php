<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfSeasonServiceInterface
{
    /** Creates or updates a season; with 'units' the season's units become exactly that list (in that order). */
    public function saveShelfSeason(array $data): array;

    public function deleteShelfSeason(array $data): bool;

    /** Raises released_up_to of a season by hand (never lowers it). */
    public function setShelfReleasedUpTo(array $data): bool;
}
