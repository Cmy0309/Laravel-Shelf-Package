<?php

namespace PluginPlatform\Shelf\Services\Internal;

use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Shelf\Enums\ShelfRunStatus;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Jobs\CacheShelfImagesJob;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUserTitle;

/**
 * Internal: the shelf writes that the discover page's batch actions share with My Shelf ("watched", "want to
 * watch"). The caller authorizes; every write is for the given user only.
 */
final class ShelfRecordWriter
{
    public function __construct(
        private readonly ShelfRecordRepositoryInterface $recordRepository,
        private readonly ShelfProgressCalculator $progressCalculator,
        private readonly SettingContract $settingService,
    ) {}

    public function addToShelf(ShelfTitle $title, int $userId, string $status): ShelfUserTitle
    {
        $record = $this->recordRepository->findUserTitleForUpdate($userId, (int) $title->id);
        if ($record !== null) {
            if ($record->status !== $status && !in_array($record->status, [ShelfUserTitleStatus::COMPLETED, ShelfUserTitleStatus::COMPLETED->value], true)) {
                $this->recordRepository->updateUserTitle($record, ['status' => $status]);
            }

            return $record;
        }

        $record = $this->recordRepository->createUserTitle(['user_id' => $userId, 'title_id' => $title->id, 'status' => $status]);
        if ($this->settingService->getSettingValueByKey('shelf_image_cache_mode', 'library') !== 'none') {
            CacheShelfImagesJob::dispatch('title', [(int) $title->id])->afterCommit();
        }

        return $record;
    }

    /** Every unit of the current run (run 1 when there is none) becomes watched and the title completed. */
    public function markWatched(ShelfTitle $title, int $userId): ShelfUserTitle
    {
        $record = $this->addToShelf($title, $userId, ShelfUserTitleStatus::IN_PROGRESS->value);
        $run = $record->currentRun;
        if ($run === null || in_array($run->status, [ShelfRunStatus::DROPPED, ShelfRunStatus::DROPPED->value], true)) {
            $run = $this->recordRepository->createRun([
                'user_title_id' => $record->id,
                'user_id' => $userId,
                'title_id' => $title->id,
                'run_no' => $this->recordRepository->nextRunNo($record),
                'status' => ShelfRunStatus::IN_PROGRESS->value,
            ]);
        }

        $units = $this->progressCalculator->scopeUnits($title, $run->season_id);
        $this->recordRepository->completeUnits($run, $units->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
        $result = $this->progressCalculator->evaluate($title, $run);
        $this->recordRepository->updateRun($run, [
            'status' => ShelfRunStatus::COMPLETED->value,
            'progress_count' => $result['progress_count'],
            'last_unit_id' => $units->last()?->id,
        ]);
        $this->recordRepository->updateUserTitle($record, ['status' => ShelfUserTitleStatus::COMPLETED->value, 'current_run_id' => $run->id]);

        return $record;
    }
}
