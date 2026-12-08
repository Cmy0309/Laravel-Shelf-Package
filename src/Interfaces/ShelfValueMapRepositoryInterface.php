<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Models\ShelfValueMap;

interface ShelfValueMapRepositoryInterface
{
    /** @return LengthAwarePaginator<int, ShelfValueMap> */
    public function getShelfValueMapList(int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator;

    public function findById(int|string $id): ?ShelfValueMap;

    public function findByIdForUpdate(int|string $id): ?ShelfValueMap;

    public function create(array $data): ShelfValueMap;

    public function update(ShelfValueMap $model, array $data): bool;

    public function findMap(string $provider, string $kind, string $externalValue): ?ShelfValueMap;
}
