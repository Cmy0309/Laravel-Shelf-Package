<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfUnit;

class ShelfSeasonRepository implements ShelfSeasonRepositoryInterface
{
    public function findSeasonById(int|string $id): ?ShelfSeason
    {
        return ShelfSeason::find($id);
    }

    public function findSeasonByIdForUpdate(int|string $id): ?ShelfSeason
    {
        return ShelfSeason::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function findSeasonByNo(int $titleId, int $seasonNo): ?ShelfSeason
    {
        return ShelfSeason::query()->where('title_id', $titleId)->where('season_no', $seasonNo)->first();
    }

    public function createSeason(array $data): ShelfSeason
    {
        return ShelfSeason::create($data);
    }

    public function updateSeason(ShelfSeason $season, array $data): bool
    {
        return $season->updateOrFail($data);
    }

    public function deleteSeason(int|string $id): bool
    {
        return (bool) ShelfSeason::findOrFail($id)->deleteOrFail();
    }

    public function findUnitById(int|string $id): ?ShelfUnit
    {
        return ShelfUnit::find($id);
    }

    public function findUnitBySort(int $seasonId, int $sort): ?ShelfUnit
    {
        return ShelfUnit::query()->where('season_id', $seasonId)->where('sort', $sort)->first();
    }

    public function createUnit(array $data): ShelfUnit
    {
        return ShelfUnit::create($data);
    }

    public function updateUnit(ShelfUnit $unit, array $data): bool
    {
        return $unit->updateOrFail($data);
    }

    public function deleteUnitsExcept(ShelfSeason $season, array $keepIds): int
    {
        return ShelfUnit::query()->where('season_id', $season->id)->whereNotIn('id', $keepIds)->delete();
    }

    public function maxUnitSort(ShelfSeason $season): int
    {
        return (int) ShelfUnit::query()->where('season_id', $season->id)->max('sort');
    }

    public function getTitleUnits(int $titleId, ?int $seasonId = null): Collection
    {
        return ShelfUnit::query()
            ->join('shelf_seasons', 'shelf_seasons.id', '=', 'shelf_units.season_id')
            ->where('shelf_units.title_id', $titleId)
            ->when($seasonId !== null, fn (Builder $query) => $query->where('shelf_units.season_id', $seasonId))
            ->orderBy('shelf_seasons.sort')
            ->orderBy('shelf_seasons.season_no')
            ->orderBy('shelf_units.sort')
            ->select('shelf_units.*')
            ->get();
    }

    public function getUnitsReleasedBetween(Carbon $from, Carbon $to, ?array $titleIds = null): Collection
    {
        return ShelfUnit::query()
            ->with(['season', 'title'])
            ->whereBetween('release_at', [$from, $to])
            ->whereHas('title')
            ->when($titleIds !== null, fn (Builder $query) => $query->whereIn('title_id', $titleIds))
            ->orderBy('release_at')
            ->orderBy('sort')
            ->get();
    }

    public function getSeasonsToAdvance(): Collection
    {
        return ShelfSeason::query()
            ->with('title')
            ->whereHas('title')
            ->whereNotIn('release_status', [ShelfReleaseStatus::CANCELLED->value])
            ->whereHas('units', fn (Builder $query) => $query->whereNotNull('release_at'))
            ->get();
    }

    public function countReleasedUnits(ShelfSeason $season, Carbon $now): int
    {
        // released_up_to is a position: the last unit (in sort order) whose release time has passed.
        $last = ShelfUnit::query()
            ->where('season_id', $season->id)
            ->whereNotNull('release_at')
            ->where('release_at', '<=', $now)
            ->max('sort');

        if ($last === null) {
            return 0;
        }

        return ShelfUnit::query()->where('season_id', $season->id)->where('sort', '<=', $last)->count();
    }

    public function getReleaseSummary(array $titleIds): array
    {
        if ($titleIds === []) {
            return [];
        }

        $summary = [];
        foreach (ShelfSeason::query()->whereIn('title_id', $titleIds)->get(['title_id', 'unit_count']) as $season) {
            $row = $summary[$season->title_id] ?? ['total' => 0, 'known_total' => 0];
            $row['known_total'] = $row['known_total'] === null || $season->unit_count === null ? null : $row['known_total'] + (int) $season->unit_count;
            $summary[$season->title_id] = $row;
        }
        $counts = ShelfUnit::query()->whereIn('title_id', $titleIds)->where('counts_toward_progress', true)
            ->selectRaw('title_id, COUNT(*) as total')->groupBy('title_id')->pluck('total', 'title_id');
        foreach ($counts as $titleId => $total) {
            $summary[$titleId] = [...($summary[$titleId] ?? ['known_total' => null]), 'total' => (int) $total];
        }

        return $summary;
    }

    public function getSeasonsOfTitles(array $titleIds): Collection
    {
        return $titleIds === [] ? new Collection : ShelfSeason::query()->whereIn('title_id', $titleIds)->get();
    }

    public function getUnitsOfTitles(array $titleIds): Collection
    {
        if ($titleIds === []) {
            return new Collection;
        }

        return ShelfUnit::query()
            ->join('shelf_seasons', 'shelf_seasons.id', '=', 'shelf_units.season_id')
            ->whereIn('shelf_units.title_id', $titleIds)
            ->orderBy('shelf_units.title_id')
            ->orderBy('shelf_seasons.sort')
            ->orderBy('shelf_seasons.season_no')
            ->orderBy('shelf_units.sort')
            ->select('shelf_units.*')
            ->get();
    }
}
