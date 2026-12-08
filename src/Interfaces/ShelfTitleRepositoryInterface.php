<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Models\ShelfTitle;

interface ShelfTitleRepositoryInterface
{
    /** @return LengthAwarePaginator<int, ShelfTitle> */
    public function getShelfTitleList(int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator;

    /**
     * Library titles for Discover: newest first, optionally matching a name or alias.
     *
     * @return LengthAwarePaginator<int, ShelfTitle>
     */
    public function searchLibraryTitles(int $pageNumber, int $pageSize, ?string $keyword = null): LengthAwarePaginator;

    public function findById(int|string $id): ?ShelfTitle;

    public function findByIdForUpdate(int|string $id): ?ShelfTitle;

    /** Title with seasons, units, genres, platforms, names, credits (people) for the detail page. */
    public function findDetailById(int|string $id): ?ShelfTitle;

    /** @return Collection<int, ShelfTitle> */
    public function findByIds(array $ids): Collection;

    /** @return Collection<int, ShelfTitle> titles with exactly this name (any of its names), optionally the same year and type */
    public function findByExactName(string $name, ?int $year = null, ?string $type = null): Collection;

    /** @return Collection<int, ShelfTitle> titles a provider sync should refresh */
    public function getSyncableTitles(array $releaseStatuses): Collection;

    /** @return Collection<int, ShelfTitle> upcoming titles whose first release date has come */
    public function getTitlesToStart(): Collection;

    public function create(array $data): ShelfTitle;

    public function update(ShelfTitle $title, array $data): bool;

    public function delete(int|string $id): bool;

    public function syncGenres(ShelfTitle $title, array $genres): void;

    /** @param list<array{platform: ?string, url?: ?string, region?: ?string, is_available?: bool}> $platforms */
    public function syncPlatforms(ShelfTitle $title, array $platforms): void;

    /** @param list<array{name: ?string, locale?: ?string, is_primary?: bool}> $names */
    public function syncNames(ShelfTitle $title, array $names): void;
}
