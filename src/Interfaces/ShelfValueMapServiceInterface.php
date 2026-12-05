<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfValueMapServiceInterface
{
    public function getShelfValueMapList(array $data): array;

    public function getShelfValueMapFilterableList(): array;

    public function getShelfValueMapSortableList(): array;

    public function getShelfValueMapFrontendConfig(): array;

    /** Kinds, statuses and the dictionary options of every kind. */
    public function getShelfValueMapOptions(): array;

    public function editShelfValueMap(array $data): bool;
}
