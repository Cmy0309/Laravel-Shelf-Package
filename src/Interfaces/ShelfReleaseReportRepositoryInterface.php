<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;

interface ShelfReleaseReportRepositoryInterface
{
    /** @return LengthAwarePaginator<int, ShelfReleaseReport> */
    public function getShelfReleaseReportList(int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator;

    public function findById(int|string $id): ?ShelfReleaseReport;

    public function findByIdForUpdate(int|string $id): ?ShelfReleaseReport;

    public function create(array $data): ShelfReleaseReport;

    public function update(ShelfReleaseReport $model, array $data): bool;

    public function hasPendingReport(int $seasonId, int $userId): bool;
}
