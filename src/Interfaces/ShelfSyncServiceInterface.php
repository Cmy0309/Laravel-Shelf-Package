<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfSyncServiceInterface
{
    /** @return array{status: string, changes: list<string>, errors: array<string, string>} */
    public function syncShelfTitle(array $data): array;

    public function setShelfPrimaryProvider(array $data): array;

    /** Moves everything of merge_title_id (sources, seasons, logs, users' records) into keep_title_id. */
    public function mergeShelfTitles(array $data): bool;
}
