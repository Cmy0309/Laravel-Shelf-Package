<?php

namespace PluginPlatform\Shelf\Interfaces;

use PluginPlatform\Shelf\Models\ShelfTitle;

interface ShelfTitleMergeRepositoryInterface
{
    /** Moves seasons, units, logs, run scopes and release reports of $merge into $keep (matching season_no / sort). */
    public function mergeSeasons(ShelfTitle $keep, ShelfTitle $merge): void;

    public function mergeGenresAndPlatforms(ShelfTitle $keep, ShelfTitle $merge): void;
}
