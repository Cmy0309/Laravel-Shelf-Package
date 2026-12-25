<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Http\UploadedFile;
use PluginPlatform\Shelf\DTO\ImageData;
use PluginPlatform\Shelf\Models\ShelfImage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface ShelfImageServiceInterface
{
    /**
     * Best image URL per target and kind: uploaded > cached > provider, then the primary one.
     *
     * @param  list<int>  $targetIds
     * @param  list<string>|null  $kinds
     * @return array<int, array<string, string>>
     */
    public function getImageUrls(string $targetType, array $targetIds, ?array $kinds = null): array;

    public function uploadImage(string $targetType, int $targetId, string $kind, UploadedFile $file): ShelfImage;

    public function attachProviderImage(string $targetType, int $targetId, string $provider, ImageData $image): ShelfImage;

    /** Downloads the primary provider images of the targets into the file storage. Returns how many were cached. */
    public function cacheImages(string $targetType, array $targetIds): int;

    public function previewShelfImage(int $mediaId): BinaryFileResponse|StreamedResponse;
}
