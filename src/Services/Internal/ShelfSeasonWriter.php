<?php

namespace PluginPlatform\Shelf\Services\Internal;

use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Enums\ShelfUnitKind;
use PluginPlatform\Shelf\Enums\ShelfUnitVariant;
use PluginPlatform\Shelf\Enums\ShelfValueSource;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;

/**
 * Internal: writes seasons and their units for the title form, the season editor and provider imports.
 * released_up_to only grows here; lowering it is an explicit edit in the season editor.
 */
final class ShelfSeasonWriter
{
    public const SEASON_FIELDS = [
        'season_no', 'name', 'unit_kind', 'unit_count', 'release_status', 'first_release_date', 'end_date',
        'released_up_to', 'release_note', 'sort',
    ];

    public function __construct(private readonly ShelfSeasonRepositoryInterface $seasonRepository) {}

    public function createSeason(ShelfTitle $title, array $data, string $source = 'manual'): ShelfSeason
    {
        $input = array_intersect_key($data, array_flip(self::SEASON_FIELDS));
        $input['season_no'] = (int) ($input['season_no'] ?? 1);
        $input['sort'] = (int) ($input['sort'] ?? $input['season_no']);
        $input['unit_kind'] = $input['unit_kind'] ?? ShelfUnitKind::EPISODE->value;
        $input['release_status'] = $input['release_status'] ?? $title->release_status ?? ShelfReleaseStatus::UPCOMING->value;
        $unitCount = isset($input['unit_count']) ? (int) $input['unit_count'] : null;

        if (!isset($input['released_up_to'])) {
            $input['released_up_to'] = in_array($input['release_status'], [ShelfReleaseStatus::COMPLETED, ShelfReleaseStatus::COMPLETED->value], true) ? (int) $unitCount : 0;
        }
        if ((int) $input['released_up_to'] > 0) {
            $input['released_up_to_at'] = now();
            $input['released_up_to_source'] = $source;
        }

        $season = $this->seasonRepository->createSeason([...$input, 'title_id' => $title->id]);
        $this->ensureUnits($season, $unitCount, $source);

        return $season;
    }

    /** Adds units 1..count that do not exist yet (by sort). */
    public function ensureUnits(ShelfSeason $season, ?int $count, string $source = 'manual'): void
    {
        if ($count === null || $count <= 0) {
            return;
        }

        for ($sort = $this->seasonRepository->maxUnitSort($season) + 1; $sort <= $count; $sort++) {
            $this->seasonRepository->createUnit([
                'title_id' => $season->title_id,
                'season_id' => $season->id,
                'unit_no' => $sort,
                'sort' => $sort,
                'variant' => ShelfUnitVariant::REGULAR->value,
                'counts_toward_progress' => true,
                'release_source' => $source,
            ]);
        }
    }

    /** Raises released_up_to; a lower value is ignored. Returns whether it changed. */
    public function raiseReleasedUpTo(ShelfSeason $season, int $value, string $source): bool
    {
        if ($value <= (int) $season->released_up_to) {
            return false;
        }

        // A value typed by hand is never lowered or replaced by a computed one of the same height.
        $this->seasonRepository->updateSeason($season, [
            'released_up_to' => $value,
            'released_up_to_at' => now(),
            'released_up_to_source' => $source,
        ]);

        if (in_array($season->release_status, [ShelfReleaseStatus::UPCOMING, ShelfReleaseStatus::UPCOMING->value], true)) {
            $this->seasonRepository->updateSeason($season, ['release_status' => ShelfReleaseStatus::ONGOING->value]);
        }

        return true;
    }

    public static function isManual(?array $fieldSources, string $field): bool
    {
        return in_array($fieldSources[$field]['source'] ?? null, [ShelfValueSource::MANUAL, ShelfValueSource::MANUAL->value], true);
    }
}
