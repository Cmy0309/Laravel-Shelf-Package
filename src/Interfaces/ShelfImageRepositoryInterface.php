<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use PluginPlatform\Shelf\Models\ShelfImage;

interface ShelfImageRepositoryInterface
{
    public function findById(int|string $id): ?ShelfImage;

    /** @return Collection<int, ShelfImage> images of many targets of one type */
    public function getImagesOfTargets(string $targetType, array $targetIds, ?array $kinds = null): Collection;

    public function findByMediaId(int $mediaId): ?ShelfImage;

    public function findProviderImage(string $targetType, int $targetId, string $kind, string $provider, string $path): ?ShelfImage;

    public function create(array $data): ShelfImage;

    public function update(ShelfImage $image, array $data): bool;

    public function delete(int|string $id): bool;

    /** Unmarks the other primary images of a target and kind. */
    public function clearPrimary(string $targetType, int $targetId, string $kind, int|string|null $exceptId = null): void;

    /** @return Collection<int, ShelfImage> provider images not cached yet, of the given targets */
    public function getUncachedProviderImages(string $targetType, array $targetIds): Collection;

    public function moveImages(string $targetType, int $fromId, int $toId): void;
}
