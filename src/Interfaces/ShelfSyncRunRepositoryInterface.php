<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Models\ShelfSyncRun;

interface ShelfSyncRunRepositoryInterface
{
    /** @return LengthAwarePaginator<int, ShelfSyncRun> */
    public function getShelfSyncRunList(int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator;

    public function findById(int|string $id): ?ShelfSyncRun;

    public function findByIdForUpdate(int|string $id): ?ShelfSyncRun;

    public function create(array $data): ShelfSyncRun;

    public function update(ShelfSyncRun $model, array $data): bool;
}
