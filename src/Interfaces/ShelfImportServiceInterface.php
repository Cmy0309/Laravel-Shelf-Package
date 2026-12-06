<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfImportServiceInterface
{
    /**
     * Imports one card (all its provider references). Returns status 'imported' / 'existing' with the title, or
     * 'needs_decision' with local candidates of the same name when the user must choose new or merge.
     */
    public function importShelfTitle(array $data): array;

    /**
     * A card as its provider describes it, without saving anything. A card already in the library returns
     * its title_id instead, so the caller opens the title page.
     */
    public function previewShelfTitle(array $data): array;

    /** Marks many cards as watched or wanted at once, importing those not in the library yet. */
    public function batchMarkShelfTitles(array $data): array;
}
