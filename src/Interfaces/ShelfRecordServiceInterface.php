<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfRecordServiceInterface
{
    /** The signed-in user's shelf as poster cards, by status. */
    public function getShelfRecordList(array $data): array;

    /** Fields of the my-shelf filter panel (record fields and title fields), limited by Data Access. */
    public function getShelfRecordFilterableList(): array;

    public function getShelfRecordSortableList(): array;

    public function getShelfRecordFrontendConfig(): array;

    /** Counts per status, the continue-watching row and this week's releases of the user's titles. */
    public function getShelfHomeSummary(): array;

    /** Adds a title to the shelf or changes its status, rating, favourite or note. */
    public function saveShelfUserTitle(array $data): array;

    public function removeShelfUserTitle(array $data): bool;

    /** "Watched": the current run (run 1 when there is none) gets every unit and the title becomes completed. */
    public function markShelfTitleWatched(array $data): array;

    /** Watches the next unwatched unit of the current run (+1). */
    public function plusOneShelfRun(array $data): array;

    public function startShelfRun(array $data): array;

    public function setShelfCurrentRun(array $data): array;

    public function updateShelfRun(array $data): array;

    public function deleteShelfRun(array $data): array;

    public function toggleShelfUnit(array $data): array;

    public function markShelfUnitsUpTo(array $data): array;

    public function saveShelfUnitPosition(array $data): array;
}
