<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Enums\ShelfReportStatus;
use PluginPlatform\Shelf\Interfaces\ShelfReleaseReportRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;

class ShelfReleaseReportRepository implements ShelfReleaseReportRepositoryInterface
{
    public function getReleaseReportList(int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator
    {
        $query = ShelfReleaseReport::query()->with('season.title');

        if ($filters) {
            $query->filter($filters);
        }

        if ($sorts) {
            $query->sort($sorts);
        } else {
            $query->orderByDesc('id');
        }

        return $query->paginate($pageSize, ['*'], 'page', $pageNumber);
    }

    public function findById(int|string $id): ?ShelfReleaseReport
    {
        return ShelfReleaseReport::find($id);
    }

    public function findByIdForUpdate(int|string $id): ?ShelfReleaseReport
    {
        return ShelfReleaseReport::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function create(array $data): ShelfReleaseReport
    {
        return ShelfReleaseReport::create($data);
    }

    public function update(ShelfReleaseReport $model, array $data): bool
    {
        return $model->updateOrFail($data);
    }

    public function hasPendingReport(int $seasonId, int $userId): bool
    {
        return ShelfReleaseReport::query()
            ->where('season_id', $seasonId)
            ->where('reported_by', $userId)
            ->where('status', ShelfReportStatus::PENDING->value)
            ->exists();
    }
}
