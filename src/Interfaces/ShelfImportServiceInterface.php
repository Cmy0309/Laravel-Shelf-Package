<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfImportServiceInterface
{
    /**
     * Imports one card (all its provider references). Returns status 'imported' / 'existing' with the title, or
     * 'needs_decision' with local candidates of the same name when the user must choose new or merge.
     */
    public function importShelfTitle(array $data): array;

    /** Marks many cards as watched or wanted at once, importing those not in the library yet. */
    public function batchMarkShelfTitles(array $data): array;
}
