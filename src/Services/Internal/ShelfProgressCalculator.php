<?php

namespace PluginPlatform\Shelf\Services\Internal;

use Illuminate\Database\Eloquent\Collection;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Enums\ShelfRunStatus;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Models\ShelfUserTitle;

/**
 * Internal: progress of a run and the automatic status changes.
 *
 * - Progress = completed units that count toward progress / units that count, within the run's scope (one season or
 *   the whole title). Units may be watched in any order.
 * - A unit is released when the title or its season is completed, its position in the season is within
 *   released_up_to, or its release time has passed.
 * - A run completes by itself when every counted unit is watched and nothing more is coming (title completed, or
 *   every season's released_up_to reached its known unit_count). A cancelled title completes once every released
 *   counted unit is watched. An ongoing title whose released units are all watched is only "caught up".
 */
final class ShelfProgressCalculator
{
    public function __construct(
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfRecordRepositoryInterface $recordRepository,
    ) {}

    /** @return Collection<int, ShelfUnit> units in the scope of a run, in grid order */
    public function scopeUnits(ShelfTitle $title, ?int $seasonId): Collection
    {
        return $this->seasonRepository->getTitleUnits((int) $title->id, $seasonId);
    }

    /**
     * @param  iterable<ShelfUnit>  $units  in grid order
     * @param  iterable<ShelfSeason>  $seasons
     * @return array<int, bool> unit id => released
     */
    public function releasedMap(ShelfTitle $title, iterable $seasons, iterable $units): array
    {
        $seasonById = [];
        foreach ($seasons as $season) {
            $seasonById[(int) $season->id] = $season;
        }
        $titleDone = in_array($title->release_status, [ShelfReleaseStatus::COMPLETED, ShelfReleaseStatus::COMPLETED->value], true);
        $positions = [];
        $released = [];
        $now = now();
        foreach ($units as $unit) {
            $season = $seasonById[(int) $unit->season_id] ?? null;
            $position = $positions[$unit->season_id] = ($positions[$unit->season_id] ?? 0) + 1;
            $released[(int) $unit->id] = $titleDone
                || ($season !== null && in_array($season->release_status, [ShelfReleaseStatus::COMPLETED, ShelfReleaseStatus::COMPLETED->value], true))
                || ($season !== null && $position <= (int) $season->released_up_to)
                || ($unit->release_at !== null && $unit->release_at->lte($now));
        }

        return $released;
    }

    /**
     * @return array{progress_count: int, progress_total: int, released_total: int, released_watched: int, caught_up: bool, should_complete: bool, next_unit_id: ?int}
     */
    public function evaluate(ShelfTitle $title, ShelfRun $run): array
    {
        $seasons = $title->seasons()->get();
        $units = $this->scopeUnits($title, $run->season_id);
        $released = $this->releasedMap($title, $seasons, $units);
        $logs = $this->recordRepository->getRunLogs($run);

        $counted = $units->filter(fn (ShelfUnit $unit): bool => $unit->counts_toward_progress);
        $done = fn (ShelfUnit $unit): bool => (bool) ($logs->get((int) $unit->id)->is_completed ?? false);

        $progressCount = $counted->filter($done)->count();
        $releasedCounted = $counted->filter(fn (ShelfUnit $unit): bool => $released[(int) $unit->id] ?? false);
        $releasedWatched = $releasedCounted->filter($done)->count();
        $next = $counted->first(fn (ShelfUnit $unit): bool => !$done($unit));

        $scopeSeasons = $run->season_id === null ? $seasons : $seasons->where('id', $run->season_id);
        $nothingMore = in_array($title->release_status, [ShelfReleaseStatus::COMPLETED, ShelfReleaseStatus::COMPLETED->value], true)
            || ($scopeSeasons->isNotEmpty() && $scopeSeasons->every(fn (ShelfSeason $season): bool => in_array($season->release_status, [ShelfReleaseStatus::COMPLETED, ShelfReleaseStatus::COMPLETED->value], true)
                || ($season->unit_count !== null && (int) $season->released_up_to >= (int) $season->unit_count)));
        $allWatched = $counted->isNotEmpty() && $progressCount === $counted->count();
        $cancelledDone = in_array($title->release_status, [ShelfReleaseStatus::CANCELLED, ShelfReleaseStatus::CANCELLED->value], true)
            && $releasedCounted->isNotEmpty() && $releasedWatched === $releasedCounted->count();

        $shouldComplete = ($allWatched && $nothingMore) || $cancelledDone;

        return [
            'progress_count' => $progressCount,
            'progress_total' => $counted->count(),
            'released_total' => $releasedCounted->count(),
            'released_watched' => $releasedWatched,
            'caught_up' => !$shouldComplete && $releasedCounted->isNotEmpty() && $releasedWatched === $releasedCounted->count(),
            'should_complete' => $shouldComplete,
            'next_unit_id' => $next !== null ? (int) $next->id : null,
        ];
    }

    /** Recalculates a run after its logs changed and applies the automatic run and shelf status changes. */
    public function refresh(ShelfTitle $title, ShelfRun $run, ShelfUserTitle $userTitle): array
    {
        $result = $this->evaluate($title, $run);
        $runData = ['progress_count' => $result['progress_count']];
        $isCurrent = (int) $userTitle->current_run_id === (int) $run->id;
        $userStatus = null;

        if ($result['should_complete'] && !in_array($run->status, [ShelfRunStatus::COMPLETED, ShelfRunStatus::COMPLETED->value], true)) {
            $runData['status'] = ShelfRunStatus::COMPLETED->value;
            $userStatus = ShelfUserTitleStatus::COMPLETED->value;
        } elseif (!$result['should_complete'] && in_array($run->status, [ShelfRunStatus::COMPLETED, ShelfRunStatus::COMPLETED->value], true)
            && $result['progress_count'] < $result['progress_total']) {
            $runData['status'] = ShelfRunStatus::IN_PROGRESS->value;
            $userStatus = ShelfUserTitleStatus::IN_PROGRESS->value;
        } elseif (in_array($run->status, [ShelfRunStatus::IN_PROGRESS, ShelfRunStatus::IN_PROGRESS->value], true) && $result['progress_count'] > 0
            && in_array($userTitle->status, [ShelfUserTitleStatus::INTERESTED, ShelfUserTitleStatus::INTERESTED->value, ShelfUserTitleStatus::WAITING, ShelfUserTitleStatus::WAITING->value], true)) {
            $userStatus = ShelfUserTitleStatus::IN_PROGRESS->value;
        }

        $this->recordRepository->updateRun($run, $runData);
        if ($isCurrent && $userStatus !== null && $userStatus !== $userTitle->status) {
            $this->recordRepository->updateUserTitle($userTitle, ['status' => $userStatus]);
        } else {
            $userTitle->touch();
        }

        return $result;
    }
}
