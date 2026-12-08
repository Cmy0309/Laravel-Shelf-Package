<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfValueMap;

class ShelfValueMapRepository implements ShelfValueMapRepositoryInterface
{
    public function getShelfValueMapList(int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator
    {
        $query = ShelfValueMap::query();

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

    public function findById(int|string $id): ?ShelfValueMap
    {
        return ShelfValueMap::find($id);
    }

    public function findByIdForUpdate(int|string $id): ?ShelfValueMap
    {
        return ShelfValueMap::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function create(array $data): ShelfValueMap
    {
        return ShelfValueMap::create($data);
    }

    public function update(ShelfValueMap $model, array $data): bool
    {
        return $model->updateOrFail($data);
    }

    public function findMap(string $provider, string $kind, string $externalValue): ?ShelfValueMap
    {
        return ShelfValueMap::query()
            ->where('provider', $provider)
            ->where('kind', $kind)
            ->where('external_value', $externalValue)
            ->first();
    }
}
