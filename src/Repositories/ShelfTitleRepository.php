<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfTitleGenre;
use PluginPlatform\Shelf\Models\ShelfTitleName;
use PluginPlatform\Shelf\Models\ShelfTitlePlatform;

class ShelfTitleRepository implements ShelfTitleRepositoryInterface
{
    public function getShelfTitleList(int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator
    {
        $query = ShelfTitle::query();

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

    /** @return LengthAwarePaginator<int, ShelfTitle> */
    public function searchLibraryTitles(int $pageNumber, int $pageSize, ?string $keyword = null): LengthAwarePaginator
    {
        $query = ShelfTitle::query()->with('genres');

        if (filled($keyword)) {
            $this->whereKeyword($query, (string) $keyword);
        }

        $query->orderByDesc('updated_at')->orderByDesc('id');

        return $query->paginate($pageSize, ['*'], 'page', $pageNumber);
    }

    public function findById(int|string $id): ?ShelfTitle
    {
        return ShelfTitle::find($id);
    }

    public function findByIdForUpdate(int|string $id): ?ShelfTitle
    {
        return ShelfTitle::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function findDetailById(int|string $id): ?ShelfTitle
    {
        return ShelfTitle::query()
            ->with(['seasons.units', 'genres', 'platforms', 'names', 'credits.person', 'externalIds'])
            ->find($id);
    }

    public function findByIds(array $ids): Collection
    {
        return ShelfTitle::query()->whereKey($ids)->get();
    }

    public function findByExactName(string $name, ?int $year = null, ?string $type = null): Collection
    {
        $name = trim($name);

        return ShelfTitle::query()
            ->where(fn (Builder $query) => $query
                ->where('name', $name)
                ->orWhere('original_name', $name)
                ->orWhereHas('names', fn (Builder $names) => $names->where('name', $name)))
            ->when($year !== null, fn (Builder $query) => $query->where('year', $year))
            ->when($type !== null, fn (Builder $query) => $query->where('type', $type))
            ->limit(10)
            ->get();
    }

    public function getSyncableTitles(array $releaseStatuses): Collection
    {
        return ShelfTitle::query()
            ->whereIn('release_status', $releaseStatuses)
            ->whereNotNull('primary_provider')
            ->orderBy('id')
            ->get();
    }

    public function getTitlesToStart(): Collection
    {
        return ShelfTitle::query()
            ->where('release_status', ShelfReleaseStatus::UPCOMING->value)
            ->whereNotNull('first_release_date')
            ->whereDate('first_release_date', '<=', now()->toDateString())
            ->get();
    }

    public function create(array $data): ShelfTitle
    {
        return ShelfTitle::create($data);
    }

    public function update(ShelfTitle $title, array $data): bool
    {
        return $title->updateOrFail($data);
    }

    public function delete(int|string $id): bool
    {
        $title = ShelfTitle::findOrFail($id);

        return (bool) $title->deleteOrFail();
    }

    public function syncGenres(ShelfTitle $title, array $genres): void
    {
        $genres = array_values(array_unique(array_filter(array_map('strval', $genres))));
        $title->genres()->whereNotIn('genre', $genres)->delete();
        $existing = $title->genres()->pluck('genre')->all();
        foreach (array_diff($genres, $existing) as $genre) {
            ShelfTitleGenre::create(['title_id' => $title->id, 'genre' => $genre]);
        }
    }

    public function syncPlatforms(ShelfTitle $title, array $platforms): void
    {
        $title->platforms()->delete();
        foreach ($platforms as $platform) {
            if (!filled($platform['platform'])) {
                continue;
            }
            ShelfTitlePlatform::create([
                'title_id' => $title->id,
                'platform' => $platform['platform'],
                'url' => $platform['url'] ?? null,
                'region' => $platform['region'] ?? null,
                'is_available' => $platform['is_available'] ?? true,
            ]);
        }
    }

    public function syncNames(ShelfTitle $title, array $names): void
    {
        $title->names()->delete();
        $seen = [];
        foreach ($names as $name) {
            $value = trim((string) $name['name']);
            $key = mb_strtolower($value).'|'.($name['locale'] ?? '');
            if ($value === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            ShelfTitleName::create([
                'title_id' => $title->id,
                'name' => $value,
                'locale' => $name['locale'] ?? null,
                'is_primary' => (bool) ($name['is_primary'] ?? false),
            ]);
        }
    }

    private function whereKeyword(Builder $query, string $keyword): void
    {
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($keyword)).'%';
        $query->where(fn (Builder $inner) => $inner
            ->where('name', 'like', $like)
            ->orWhere('original_name', 'like', $like)
            ->orWhereHas('names', fn (Builder $names) => $names->where('name', 'like', $like)));
    }
}
