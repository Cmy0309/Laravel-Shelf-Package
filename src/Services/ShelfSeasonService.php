<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Support\Facades\DB;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Enums\ShelfUnitVariant;
use PluginPlatform\Shelf\Enums\ShelfValueSource;
use PluginPlatform\Shelf\Events\Shelf\EditShelfSeasonEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;

/**
 * Seasons and units of a title (the "edit units" dialog) and the manual released-up-to button. Every route is a
 * shelf.title edit: seasons belong to the shared catalogue.
 */
class ShelfSeasonService extends BaseService implements ShelfSeasonServiceInterface
{
    private const UNIT_FIELDS = ['unit_no', 'label', 'name', 'variant', 'counts_toward_progress', 'release_at', 'length_value', 'length_unit', 'sort'];

    /** Temporary offset so units can swap their sort without hitting the (season_id, sort) unique index. */
    private const SORT_OFFSET = 1000000;

    public function __construct(
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfSeasonWriter $seasonWriter,
        private readonly DataAccessManager $dataAccessManager,
    ) {}

    public function saveShelfSeason(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $data = $this->dataAccessManager->filterCurrentInput(null, $data);
        $title = $this->findTitle($data['title_id'] ?? null);

        return DB::transaction(function () use ($title, $data): array {
            $season = isset($data['id'])
                ? $this->updateSeason($title, $data)
                : $this->seasonWriter->createSeason($title, $data);

            if (array_key_exists('units', $data) && is_array($data['units'])) {
                $this->syncUnits($season, $data['units']);
            } else {
                $this->seasonWriter->ensureUnits($season, $season->unit_count === null ? null : (int) $season->unit_count);
            }

            $this->titleRepository->update($title, ['total_seasons' => max((int) $title->total_seasons, $title->seasons()->count())]);

            event(new EditShelfSeasonEvent($season));

            return ['id' => $season->id];
        });
    }

    public function deleteShelfSeason(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $season = $this->findSeason($data['id'] ?? null);

        return $this->seasonRepository->deleteSeason($season->id);
    }

    public function setShelfReleasedUpTo(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $season = $this->findSeason($data['season_id'] ?? null);
        $value = (int) $data['released_up_to'];

        if ($value < (int) $season->released_up_to) {
            throw ShelfException::releasedUpToCannotDecrease();
        }

        return DB::transaction(function () use ($season, $value): bool {
            $locked = $this->seasonRepository->findSeasonByIdForUpdate($season->id) ?? throw ShelfException::seasonNotFound();
            $this->seasonWriter->raiseReleasedUpTo($locked, $value, ShelfValueSource::MANUAL->value);
            if ($locked->unit_count !== null && $value > (int) $locked->unit_count) {
                $this->seasonRepository->updateSeason($locked, ['unit_count' => $value]);
            }
            $this->seasonWriter->ensureUnits($locked, max($value, (int) $locked->unit_count));

            event(new EditShelfSeasonEvent($locked));

            return true;
        });
    }

    private function updateSeason(ShelfTitle $title, array $data): ShelfSeason
    {
        $season = $this->seasonRepository->findSeasonByIdForUpdate($data['id']) ?? throw ShelfException::seasonNotFound();
        if ((int) $season->title_id !== (int) $title->id) {
            throw ShelfException::seasonNotFound();
        }

        $input = array_intersect_key($data, array_flip(ShelfSeasonWriter::SEASON_FIELDS));
        $sources = $season->field_sources ?? [];
        foreach ($input as $field => $value) {
            if ((string) ($season->getAttribute($field) instanceof \DateTimeInterface ? $season->getAttribute($field)->format('Y-m-d') : $season->getAttribute($field)) !== (string) $value) {
                $sources[$field] = ['source' => ShelfValueSource::MANUAL->value];
            }
        }
        if (array_key_exists('released_up_to', $input) && (int) $input['released_up_to'] !== (int) $season->released_up_to) {
            $input['released_up_to_at'] = now();
            $input['released_up_to_source'] = ShelfValueSource::MANUAL->value;
        }

        $this->seasonRepository->updateSeason($season, [...$input, 'field_sources' => $sources]);

        return $season;
    }

    /** @param list<array<string, mixed>> $units */
    private function syncUnits(ShelfSeason $season, array $units): void
    {
        $keep = array_values(array_filter(array_map(fn (array $unit): ?int => isset($unit['id']) ? (int) $unit['id'] : null, $units)));
        $this->seasonRepository->deleteUnitsExcept($season, $keep);

        // Move kept units out of the way first, then write the final order.
        foreach ($keep as $unitId) {
            $unit = $this->seasonRepository->findUnitById($unitId);
            if ($unit !== null && (int) $unit->season_id === (int) $season->id) {
                $this->seasonRepository->updateUnit($unit, ['sort' => self::SORT_OFFSET + (int) $unit->id]);
            }
        }

        foreach ($units as $index => $row) {
            $input = array_intersect_key($row, array_flip(self::UNIT_FIELDS));
            $input['sort'] = $index + 1;
            $input['variant'] = $input['variant'] ?? ShelfUnitVariant::REGULAR->value;

            if (isset($row['id'])) {
                $unit = $this->seasonRepository->findUnitById($row['id']);
                if ($unit === null || (int) $unit->season_id !== (int) $season->id) {
                    throw ShelfException::unitNotFound();
                }
                $sources = $unit->field_sources ?? [];
                if (array_key_exists('release_at', $input) && (string) $unit->release_at?->toDateTimeString() !== (string) ($input['release_at'] ? date('Y-m-d H:i:s', strtotime((string) $input['release_at'])) : '')) {
                    $sources['release_at'] = ['source' => ShelfValueSource::MANUAL->value];
                    $input['release_source'] = ShelfValueSource::MANUAL->value;
                }
                $this->seasonRepository->updateUnit($unit, [...$input, 'field_sources' => $sources]);

                continue;
            }

            $this->seasonRepository->createUnit([
                ...$input,
                'title_id' => $season->title_id,
                'season_id' => $season->id,
                'counts_toward_progress' => $input['counts_toward_progress'] ?? in_array($input['variant'], [ShelfUnitVariant::REGULAR, ShelfUnitVariant::REGULAR->value], true),
                'release_source' => ShelfValueSource::MANUAL->value,
            ]);
        }

        $count = count($units);
        if ($season->unit_count === null || (int) $season->unit_count < $count) {
            $this->seasonRepository->updateSeason($season, ['unit_count' => $count]);
        }
    }

    private function findTitle(string|int|null $id): ShelfTitle
    {
        if (!$id) {
            throw ShelfException::titleNotFound();
        }

        $title = $this->titleRepository->findById($id) ?? throw ShelfException::titleNotFound();
        $this->dataAccessManager->authorizeCurrentRow($title);

        return $title;
    }

    private function findSeason(string|int|null $id): ShelfSeason
    {
        if (!$id) {
            throw ShelfException::seasonNotFound();
        }

        $season = $this->seasonRepository->findSeasonById($id) ?? throw ShelfException::seasonNotFound();
        $this->findTitle($season->title_id);

        return $season;
    }
}
