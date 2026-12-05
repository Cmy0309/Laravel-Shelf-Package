<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfSyncRunServiceInterface
{
    public function getShelfSyncRunList(array $data): array;

    public function getShelfSyncRunFilterableList(): array;

    public function getShelfSyncRunSortableList(): array;

    public function getShelfSyncRunFrontendConfig(): array;
}
