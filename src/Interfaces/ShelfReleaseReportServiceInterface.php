<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfReleaseReportServiceInterface
{
    public function getShelfReleaseReportList(array $data): array;

    public function getShelfReleaseReportFilterableList(): array;

    public function getShelfReleaseReportSortableList(): array;

    public function getShelfReleaseReportFrontendConfig(): array;

    /** Reports that a season is released up to a higher position than recorded. */
    public function createShelfReleaseReport(array $data): bool;

    /** Accepts (raises released_up_to) or rejects a pending report. */
    public function handleShelfReleaseReport(array $data): bool;
}
