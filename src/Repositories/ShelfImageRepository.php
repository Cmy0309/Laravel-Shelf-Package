<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Database\Eloquent\Collection;
use PluginPlatform\Shelf\Enums\ShelfImageSource;
use PluginPlatform\Shelf\Interfaces\ShelfImageRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfImage;

class ShelfImageRepository implements ShelfImageRepositoryInterface
{
    public function findById(int|string $id): ?ShelfImage
    {
        return ShelfImage::find($id);
    }

    public function getImagesOfTargets(string $targetType, array $targetIds, ?array $kinds = null): Collection
    {
        if ($targetIds === []) {
            return new Collection;
        }

        return ShelfImage::query()
            ->where('target_type', $targetType)
            ->whereIn('target_id', $targetIds)
            ->when($kinds !== null, fn ($query) => $query->whereIn('kind', $kinds))
            ->orderByDesc('is_primary')
            ->orderByDesc('id')
            ->get();
    }

    public function findByMediaId(int $mediaId): ?ShelfImage
    {
        return ShelfImage::query()->where('media_id', $mediaId)->first();
    }

    public function findProviderImage(string $targetType, int $targetId, string $kind, string $provider, string $path): ?ShelfImage
    {
        return ShelfImage::query()
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('kind', $kind)
            ->where('provider', $provider)
            ->where('provider_path', $path)
            ->first();
    }

    public function create(array $data): ShelfImage
    {
        return ShelfImage::create($data);
    }

    public function update(ShelfImage $image, array $data): bool
    {
        return $image->updateOrFail($data);
    }

    public function delete(int|string $id): bool
    {
        return (bool) ShelfImage::findOrFail($id)->deleteOrFail();
    }

    public function clearPrimary(string $targetType, int $targetId, string $kind, int|string|null $exceptId = null): void
    {
        ShelfImage::query()
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('kind', $kind)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->update(['is_primary' => false]);
    }

    public function getUncachedProviderImages(string $targetType, array $targetIds): Collection
    {
        if ($targetIds === []) {
            return new Collection;
        }

        return ShelfImage::query()
            ->where('target_type', $targetType)
            ->whereIn('target_id', $targetIds)
            ->where('source', ShelfImageSource::PROVIDER->value)
            ->where('is_primary', true)
            ->get();
    }

    public function moveImages(string $targetType, int $fromId, int $toId): void
    {
        ShelfImage::query()->where('target_type', $targetType)->where('target_id', $fromId)
            ->update(['target_id' => $toId, $targetType.'_id' => $toId, 'is_primary' => false]);
    }
}
