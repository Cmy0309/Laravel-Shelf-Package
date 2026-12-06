<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfUnit;

interface ShelfSeasonRepositoryInterface
{
    public function findSeasonById(int|string $id): ?ShelfSeason;

    public function findSeasonByIdForUpdate(int|string $id): ?ShelfSeason;

    public function findSeasonByNo(int $titleId, int $seasonNo): ?ShelfSeason;

    public function createSeason(array $data): ShelfSeason;

    public function updateSeason(ShelfSeason $season, array $data): bool;

    public function deleteSeason(int|string $id): bool;

    public function findUnitById(int|string $id): ?ShelfUnit;

    public function findUnitBySort(int $seasonId, int $sort): ?ShelfUnit;

    public function createUnit(array $data): ShelfUnit;

    public function updateUnit(ShelfUnit $unit, array $data): bool;

    /** @param list<int> $keepIds units of the season that stay; the others are deleted (their logs cascade) */
    public function deleteUnitsExcept(ShelfSeason $season, array $keepIds): int;

    public function maxUnitSort(ShelfSeason $season): int;

    /** @return Collection<int, ShelfUnit> units of a title in grid order (season sort, unit sort) */
    public function getTitleUnits(int $titleId, ?int $seasonId = null): Collection;

    /** @return Collection<int, ShelfUnit> units with a release time in the range, with season and title */
    public function getUnitsReleasedBetween(Carbon $from, Carbon $to, ?array $titleIds = null): Collection;

    /** @return Collection<int, ShelfSeason> seasons that may have newly released units (not finished, with dated units) */
    public function getSeasonsToAdvance(): Collection;

    /** Number of units of a season whose release time has passed. */
    public function countReleasedUnits(ShelfSeason $season, Carbon $now): int;

    /**
     * Per title: units that count toward progress, and the announced unit total when every season has one.
     *
     * @param  list<int>  $titleIds
     * @return array<int, array{total: int, known_total: ?int}>
     */
    public function getReleaseSummary(array $titleIds): array;

    /**
     * @param  list<int>  $titleIds
     * @return Collection<int, ShelfSeason>
     */
    public function getSeasonsOfTitles(array $titleIds): Collection;

    /**
     * @param  list<int>  $titleIds
     * @return Collection<int, ShelfUnit> units of the titles, each title's units in grid order (season sort, unit sort)
     */
    public function getUnitsOfTitles(array $titleIds): Collection;
}
