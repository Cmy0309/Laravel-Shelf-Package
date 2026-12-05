<?php

namespace PluginPlatform\Shelf\Services\Internal;

use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUserTitle;

/**
 * Internal: the poster card of a title shared by every page (my shelf, discover, person, calendar, admin list):
 * images, release progress and, for a signed-in user, that user's own status and progress.
 */
final class ShelfTitleCardBuilder
{
    public function __construct(
        private readonly ShelfImageServiceInterface $imageService,
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfRecordRepositoryInterface $recordRepository,
    ) {}

    /**
     * @param  iterable<ShelfTitle>  $titles
     * @return list<array<string, mixed>>
     */
    public function build(iterable $titles, ?int $userId): array
    {
        $titles = is_array($titles) ? $titles : iterator_to_array($titles, false);
        $ids = array_values(array_map(fn (ShelfTitle $title): int => (int) $title->id, $titles));
        $images = $this->imageService->getImageUrls('title', $ids, ['poster', 'backdrop', 'banner']);
        $summary = $this->seasonRepository->getReleaseSummary($ids);
        $records = $userId === null ? collect() : $this->recordRepository->getUserTitlesForTitles($userId, $ids);

        return array_map(function (ShelfTitle $title) use ($images, $summary, $records): array {
            $release = $summary[$title->id] ?? ['released' => 0, 'total' => 0, 'known_total' => null];
            $record = $records->get($title->id);

            return [
                'id' => $title->id,
                'name' => $title->name,
                'original_name' => $title->original_name,
                'category' => $title->category,
                'type' => $title->type,
                'year' => $title->year,
                'country' => $title->country,
                'release_status' => $title->release_status,
                'first_release_date' => $title->first_release_date?->format('Y-m-d'),
                'total_units' => $title->total_units ?? $release['known_total'] ?? ($release['total'] ?: null),
                'released_units' => $release['released'],
                'counted_units' => $release['total'],
                'poster_url' => $images[$title->id]['poster'] ?? null,
                'backdrop_url' => $images[$title->id]['backdrop'] ?? $images[$title->id]['banner'] ?? null,
                'primary_provider' => $title->primary_provider,
                'my' => $record instanceof ShelfUserTitle ? $this->record($record, $release['total']) : null,
            ];
        }, $titles);
    }

    /** @return array<string, mixed> */
    public function buildOne(ShelfTitle $title, ?int $userId): array
    {
        return $this->build([$title], $userId)[0];
    }

    private function record(ShelfUserTitle $record, int $countedUnits): array
    {
        $run = $record->currentRun;

        return [
            'id' => $record->id,
            'status' => $record->status,
            'rating' => $record->rating,
            'is_favorite' => $record->is_favorite,
            'current_run_id' => $record->current_run_id,
            'run_no' => $run?->run_no,
            'run_status' => $run?->status,
            'progress_count' => $run !== null ? (int) $run->progress_count : 0,
            'progress_total' => $countedUnits,
            'updated_at' => $record->updated_at,
        ];
    }
}
