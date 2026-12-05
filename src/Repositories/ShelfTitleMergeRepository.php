<?php

namespace PluginPlatform\Shelf\Repositories;

use PluginPlatform\Shelf\Interfaces\ShelfTitleMergeRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfLog;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfTitleGenre;
use PluginPlatform\Shelf\Models\ShelfTitlePlatform;
use PluginPlatform\Shelf\Models\ShelfUnit;

class ShelfTitleMergeRepository implements ShelfTitleMergeRepositoryInterface
{
    public function mergeSeasons(ShelfTitle $keep, ShelfTitle $merge): void
    {
        foreach (ShelfSeason::query()->where('title_id', $merge->id)->get() as $season) {
            $target = ShelfSeason::query()->where('title_id', $keep->id)->where('season_no', $season->season_no)->first();

            if ($target === null) {
                // A season the kept title does not have moves over with its units.
                $season->updateOrFail(['title_id' => $keep->id]);
                ShelfUnit::query()->where('season_id', $season->id)->update(['title_id' => $keep->id]);

                continue;
            }

            $nextSort = (int) ShelfUnit::query()->where('season_id', $target->id)->max('sort');
            foreach (ShelfUnit::query()->where('season_id', $season->id)->orderBy('sort')->get() as $unit) {
                $same = ShelfUnit::query()->where('season_id', $target->id)->where('sort', $unit->sort)->first();
                if ($same === null) {
                    $unit->updateOrFail(['title_id' => $keep->id, 'season_id' => $target->id, 'sort' => ++$nextSort]);

                    continue;
                }
                // Logs of the same unit point to the kept unit; runs never hold both units, so (run_id, unit_id) stays unique.
                ShelfLog::query()->where('unit_id', $unit->id)->update(['unit_id' => $same->id]);
                ShelfRun::query()->where('last_unit_id', $unit->id)->update(['last_unit_id' => $same->id]);
            }

            ShelfRun::query()->where('season_id', $season->id)->update(['season_id' => $target->id]);
            ShelfReleaseReport::query()->where('season_id', $season->id)->update(['season_id' => $target->id]);
            if ((int) $season->released_up_to > (int) $target->released_up_to) {
                $target->updateOrFail(['released_up_to' => $season->released_up_to, 'released_up_to_at' => $season->released_up_to_at, 'released_up_to_source' => $season->released_up_to_source]);
            }
            $season->deleteOrFail();
        }
    }

    public function mergeGenresAndPlatforms(ShelfTitle $keep, ShelfTitle $merge): void
    {
        $genres = ShelfTitleGenre::query()->where('title_id', $keep->id)->pluck('genre')->all();
        foreach (ShelfTitleGenre::query()->where('title_id', $merge->id)->get() as $genre) {
            if (!in_array($genre->genre, $genres, true)) {
                ShelfTitleGenre::create(['title_id' => $keep->id, 'genre' => $genre->genre]);
            }
        }

        $platforms = ShelfTitlePlatform::query()->where('title_id', $keep->id)->pluck('platform')->all();
        foreach (ShelfTitlePlatform::query()->where('title_id', $merge->id)->get() as $platform) {
            if (!in_array($platform->platform, $platforms, true)) {
                $platform->updateOrFail(['title_id' => $keep->id]);
            }
        }
    }
}
