<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Http\UploadedFile;
use PluginPlatform\Shelf\Models\ShelfTitle;

interface ShelfTitleManagementServiceInterface
{
    public function getShelfTitleList(array $data): array;

    public function getShelfTitleFilterableList(): array;

    public function getShelfTitleSortableList(): array;

    public function getShelfTitleFrontendConfig(string|int|null $id = null): array;

    /** Enum and dictionary options of the title forms, and the registered providers. */
    public function getShelfTitleOptions(): array;

    /** The detail page: title, seasons with units, credits, sources and the signed-in user's own record. */
    public function getShelfTitleById(string|int|null $id): array;

    public function createShelfTitle(array $data): ShelfTitle;

    public function editShelfTitle(array $data): bool;

    public function deleteShelfTitle(string|int|null $id): bool;

    public function uploadShelfTitleImage(array $data, UploadedFile $file): array;
}
