<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfSyncRun;

class ShelfSyncRunRepository implements ShelfSyncRunRepositoryInterface
{
    public function getShelfSyncRunList(int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator
    {
        $query = ShelfSyncRun::query();

        if ($filters) {
            $query->filter($filters);
        }

        if ($sorts) {
            $query->sort($sorts);
        } else {
            $query->orderBy('id', 'asc');
        }

        return $query->paginate($pageSize, ['*'], 'page', $pageNumber);
    }

    public function findById(int|string $id): ?ShelfSyncRun
    {
        return ShelfSyncRun::find($id);
    }

    public function findByIdForUpdate(int|string $id): ?ShelfSyncRun
    {
        return ShelfSyncRun::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function create(array $data): ShelfSyncRun
    {
        return ShelfSyncRun::create($data);
    }

    public function update(ShelfSyncRun $model, array $data): bool
    {
        return $model->updateOrFail($data);
    }
}
