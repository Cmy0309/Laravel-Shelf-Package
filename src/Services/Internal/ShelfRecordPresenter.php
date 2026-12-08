<?php

namespace PluginPlatform\Shelf\Services\Internal;

use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfLog;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfTitle;

/**
 * Internal: the signed-in user's own record of one title (shelf status, every run with its progress and logs), as the
 * detail page shows it.
 */
final class ShelfRecordPresenter
{
    public function __construct(
        private readonly ShelfRecordRepositoryInterface $recordRepository,
        private readonly ShelfProgressCalculator $progressCalculator,
    ) {}

    /** @return array<string, mixed>|null */
    public function present(ShelfTitle $title, ?int $userId): ?array
    {
        if ($userId === null) {
            return null;
        }

        $userTitle = $this->recordRepository->findUserTitle($userId, (int) $title->id);
        if ($userTitle === null) {
            return null;
        }

        $runs = [];
        $logs = [];
        foreach ($this->recordRepository->getRuns($userTitle) as $run) {
            $runs[] = $this->run($title, $run);
            $logs[$run->id] = $this->recordRepository->getRunLogs($run)
                ->map(fn (ShelfLog $log): array => [
                    'is_completed' => $log->is_completed,
                    'position_value' => $log->position_value,
                    'position_unit' => $log->position_unit,
                    'length_value' => $log->length_value,
                ])
                ->all();
        }

        return [
            'user_title' => [
                'id' => $userTitle->id,
                'title_id' => $userTitle->title_id,
                'status' => $userTitle->status,
                'is_completed' => in_array($userTitle->status, [ShelfUserTitleStatus::COMPLETED, ShelfUserTitleStatus::COMPLETED->value], true),
                'rating' => $userTitle->rating,
                'is_favorite' => $userTitle->is_favorite,
                'note' => $userTitle->note,
                'current_run_id' => $userTitle->current_run_id,
                'created_at' => $userTitle->created_at,
                'updated_at' => $userTitle->updated_at,
            ],
            'runs' => $runs,
            'logs' => $logs,
        ];
    }

    /** @return array<string, mixed> */
    public function run(ShelfTitle $title, ShelfRun $run): array
    {
        return [
            'id' => $run->id,
            'run_no' => $run->run_no,
            'status' => $run->status,
            'season_id' => $run->season_id,
            'platform' => $run->platform,
            'progress_count' => $run->progress_count,
            'last_unit_id' => $run->last_unit_id,
            'note' => $run->note,
            'created_at' => $run->created_at,
            'updated_at' => $run->updated_at,
            'progress' => $this->progressCalculator->evaluate($title, $run),
        ];
    }
}
