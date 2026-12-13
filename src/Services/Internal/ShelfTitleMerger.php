<?php

namespace PluginPlatform\Shelf\Services\Internal;

use Illuminate\Support\Carbon;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Shelf\DTO\CreditData;
use PluginPlatform\Shelf\DTO\ImageData;
use PluginPlatform\Shelf\DTO\PersonData;
use PluginPlatform\Shelf\DTO\SeasonData;
use PluginPlatform\Shelf\DTO\TitleData;
use PluginPlatform\Shelf\DTO\UnitData;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Enums\ShelfSyncStatus;
use PluginPlatform\Shelf\Enums\ShelfUnitVariant;
use PluginPlatform\Shelf\Enums\ShelfValueSource;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfPerson;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;

/**
 * Internal: writes what one provider knows about a title into the local title.
 *
 * - A field typed by hand (field_sources[field].source = manual) is never overwritten.
 * - When several providers know a title, the field priority (setting shelf_field_priority per title type, else the
 *   provider priority shelf_provider_priority) decides which provider's value a field keeps.
 * - Provider values of genres, country, language and credit roles go through value maps.
 * - released_up_to only grows: it follows the release times of the units.
 */
final class ShelfTitleMerger
{
    public function __construct(
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfPersonRepositoryInterface $personRepository,
        private readonly ShelfExternalIdRepositoryInterface $externalIdRepository,
        private readonly ShelfImageServiceInterface $imageService,
        private readonly ShelfValueMapper $valueMapper,
        private readonly ShelfSeasonWriter $seasonWriter,
        private readonly SettingContract $settingService,
    ) {}

    /** A new local title from a provider's detail. */
    public function create(TitleData $data, ?int $userId): ShelfTitle
    {
        $title = $this->titleRepository->create([
            'category' => $data->category,
            'type' => $data->type ?? 'drama',
            'name' => $data->name,
            'release_status' => $data->releaseStatus ?? ShelfReleaseStatus::UPCOMING->value,
            'primary_provider' => $data->ref->provider,
            'created_by' => $userId,
        ]);
        $this->apply($title, $data, true);

        return $title;
    }

    /** @return list<string> fields that changed */
    public function apply(ShelfTitle $title, TitleData $data, bool $import = false): array
    {
        $provider = $data->ref->provider;
        $sources = $title->field_sources ?? [];
        $values = [
            'name' => $data->name ?: null,
            'original_name' => $data->originalName,
            'summary' => $data->summary,
            'release_status' => $data->releaseStatus,
            'country' => $this->valueMapper->map($provider, 'country', $data->country),
            'language' => $this->valueMapper->map($provider, 'language', $data->language),
            'year' => $data->year,
            'first_release_date' => $data->firstReleaseDate,
            'end_date' => $data->endDate,
            'total_seasons' => $data->totalSeasons,
            'total_units' => $data->totalUnits,
            'length_value' => $data->lengthValue,
            'length_unit' => $data->lengthUnit,
            'popularity' => $data->popularity,
        ];
        if ($import && $data->type !== null) {
            $values['type'] = $data->type;
        }

        $changes = [];
        $update = [];
        foreach ($values as $field => $value) {
            if ($value === null || $value === '' || !$this->wins($title, $sources, $field, $provider)) {
                continue;
            }
            $current = $title->getAttribute($field);
            $current = $current instanceof \DateTimeInterface ? $current->format('Y-m-d') : $current;
            if ((string) $current !== (string) $value) {
                $update[$field] = $value;
                $changes[] = $field;
            }
            $sources[$field] = ['source' => ShelfValueSource::PROVIDER->value, 'provider' => $provider];
        }

        if ($data->genres !== [] && $this->wins($title, $sources, 'genres', $provider)) {
            $genres = $this->valueMapper->mapMany($provider, 'genre', $data->genres);
            if ($genres !== []) {
                $this->titleRepository->syncGenres($title, $genres);
                $sources['genres'] = ['source' => ShelfValueSource::PROVIDER->value, 'provider' => $provider];
            }
        }

        $this->titleRepository->update($title, [...$update, 'field_sources' => $sources]);
        $this->mergeNames($title, $data);
        $this->externalIds($title, $data);
        $this->images($title, $data);

        foreach ($data->seasons as $season) {
            if ($this->applySeason($title, $season, $provider)) {
                $changes[] = 'seasons';
            }
        }
        if ($data->credits !== [] && ($import || $provider === $title->primary_provider || $title->credits()->count() === 0)) {
            $this->credits($title, $data->credits, $provider, $title->type === 'anime');
        }

        return array_values(array_unique($changes));
    }

    /** @param array<string, mixed> $sources */
    private function wins(ShelfTitle $title, array $sources, string $field, string $provider): bool
    {
        $current = $sources[$field] ?? null;
        if (in_array($current['source'] ?? null, [ShelfValueSource::MANUAL, ShelfValueSource::MANUAL->value], true)) {
            return false;
        }
        $currentProvider = $current['provider'] ?? null;
        if ($currentProvider === null || $currentProvider === $provider) {
            return true;
        }

        $order = $this->fieldOrder($title, $field);
        $rank = fn (string $name): int => ($index = array_search($name, $order, true)) === false ? 999 : $index;

        return $rank($provider) < $rank($currentProvider);
    }

    /** @return list<string> providers in priority order for one field of a title */
    public function fieldOrder(ShelfTitle $title, string $field): array
    {
        $fields = $this->json('shelf_field_priority');
        $order = $fields[$title->type][$field] ?? null;

        return is_array($order) ? array_values($order) : $this->providerOrder($title->type, $title->country);
    }

    /**
     * The country is a reference_country value (lower case, e.g. 'cn'); the setting keys use the upper-case ISO code
     * ("drama:CN"), so the lookup is case-insensitive.
     *
     * @return list<string>
     */
    public function providerOrder(?string $type, ?string $country): array
    {
        $priority = $this->json('shelf_provider_priority');
        $order = $priority[$type.':'.strtoupper((string) $country)] ?? $priority[$type.':'.strtolower((string) $country)] ?? $priority[(string) $type] ?? $priority['default'] ?? [];

        return is_array($order) ? array_values($order) : [];
    }

    private function mergeNames(ShelfTitle $title, TitleData $data): void
    {
        $names = $title->names()->get()->map->only(['name', 'locale', 'is_primary'])->all();
        foreach ([$data->name, $data->originalName] as $name) {
            if (filled($name)) {
                $names[] = ['name' => $name, 'locale' => null, 'is_primary' => false];
            }
        }
        foreach ($data->names as $name) {
            $names[] = ['name' => $name['name'], 'locale' => $name['locale'] ?? null, 'is_primary' => false];
        }
        $this->titleRepository->syncNames($title, $names);
    }

    private function externalIds(ShelfTitle $title, TitleData $data): void
    {
        $this->externalIdRepository->upsert('title', (int) $title->id, $data->ref->provider, $data->ref->externalType, $data->ref->externalId, [
            'url' => $data->ref->url,
            'is_primary' => $data->ref->provider === $title->primary_provider,
            'last_synced_at' => $data->detailLoaded ? now() : null,
            'sync_status' => $data->detailLoaded ? ShelfSyncStatus::SUCCESS->value : null,
            'sync_error' => null,
            'payload_hash' => sha1(serialize($data)),
            // A result without a score (some list endpoints) keeps the stored one.
            ...($data->rating !== null ? ['rating' => $data->rating, 'rating_count' => $data->ratingCount] : []),
        ]);

        foreach ($data->crossIds as $crossId) {
            $existing = $this->externalIdRepository->find('title', $crossId->provider, $crossId->externalType, $crossId->externalId);
            // A cross id already pointing to another title is left alone: merging titles is an explicit action.
            if ($existing === null) {
                $this->externalIdRepository->upsert('title', (int) $title->id, $crossId->provider, $crossId->externalType, $crossId->externalId, ['url' => $crossId->url]);
            }
        }
    }

    private function images(ShelfTitle $title, TitleData $data): void
    {
        $known = $this->externalIdRepository->getOfTarget('title', (int) $title->id)->pluck('provider')->all();
        foreach ($data->images as $image) {
            $best = null;
            foreach ($this->fieldOrder($title, $image->kind) as $name) {
                if (in_array($name, $known, true)) {
                    $best = $name;
                    break;
                }
            }
            $primary = $best === null || $best === $data->ref->provider;
            $this->imageService->attachProviderImage('title', (int) $title->id, $data->ref->provider, new ImageData(
                $image->kind, $image->path, $image->locale, $image->width, $image->height, $primary,
            ));
        }
    }

    /** @return bool whether anything of the season changed */
    private function applySeason(ShelfTitle $title, SeasonData $data, string $provider): bool
    {
        $season = $this->seasonRepository->findSeasonByNo((int) $title->id, $data->seasonNo);
        $changed = false;
        if ($season === null) {
            $season = $this->seasonWriter->createSeason($title, [
                'season_no' => $data->seasonNo,
                'sort' => $data->seasonNo === 0 ? 1000 : $data->seasonNo,
                'name' => $data->name,
                'unit_kind' => $data->unitKind,
                'unit_count' => $data->units !== [] ? max(count($data->units), (int) $data->unitCount) : $data->unitCount,
                'release_status' => $data->releaseStatus ?? ($data->firstReleaseDate !== null && $data->firstReleaseDate <= now()->format('Y-m-d')
                    ? ShelfReleaseStatus::ONGOING->value : ShelfReleaseStatus::UPCOMING->value),
                'first_release_date' => $data->firstReleaseDate,
                'end_date' => $data->endDate,
                'released_up_to' => 0,
            ], $provider);
            $changed = true;
        } else {
            $sources = $season->field_sources ?? [];
            $update = [];
            foreach ([
                'name' => $data->name,
                'unit_count' => $data->units !== [] ? max(count($data->units), (int) $data->unitCount) : $data->unitCount,
                'release_status' => $data->releaseStatus,
                'first_release_date' => $data->firstReleaseDate,
                'end_date' => $data->endDate,
            ] as $field => $value) {
                if ($value === null || ShelfSeasonWriter::isManual($sources, $field)) {
                    continue;
                }
                $current = $season->getAttribute($field);
                $current = $current instanceof \DateTimeInterface ? $current->format('Y-m-d') : $current;
                if ((string) $current !== (string) $value) {
                    $update[$field] = $value;
                }
            }
            if ($update !== []) {
                $this->seasonRepository->updateSeason($season, $update);
                $changed = true;
            }
        }

        foreach ($data->units as $unit) {
            $changed = $this->applyUnit($title, $season, $unit, $provider) || $changed;
        }
        if ($data->units === []) {
            $this->seasonWriter->ensureUnits($season, $season->unit_count === null ? null : (int) $season->unit_count, $provider);
        }

        // Released so far: by the units' release times; a completed season is released in full.
        $released = $this->seasonRepository->countReleasedUnits($season, now());
        if (in_array($title->release_status, [ShelfReleaseStatus::COMPLETED, ShelfReleaseStatus::COMPLETED->value], true) || in_array($season->release_status, [ShelfReleaseStatus::COMPLETED, ShelfReleaseStatus::COMPLETED->value], true)) {
            $released = max($released, (int) $season->unit_count);
        }
        $changed = $this->seasonWriter->raiseReleasedUpTo($season, $released, $provider) || $changed;

        return $changed;
    }

    private function applyUnit(ShelfTitle $title, ShelfSeason $season, UnitData $data, string $provider): bool
    {
        $unit = $this->seasonRepository->findUnitBySort((int) $season->id, $data->sort);
        $releaseAt = $data->releaseAt === null ? null : Carbon::parse($data->releaseAt)->setTimezone(config('app.timezone'));
        $values = [
            'unit_no' => $data->unitNo,
            'label' => $data->label,
            'name' => $data->name,
            'variant' => $data->variant,
            'counts_toward_progress' => in_array($data->variant, [ShelfUnitVariant::REGULAR, ShelfUnitVariant::REGULAR->value], true),
            'length_value' => $data->lengthValue,
            'length_unit' => $data->lengthUnit,
        ];

        if ($unit === null) {
            $this->seasonRepository->createUnit([
                ...array_filter($values, fn (mixed $value): bool => $value !== null),
                'title_id' => $title->id,
                'season_id' => $season->id,
                'sort' => $data->sort,
                'release_at' => $releaseAt,
                'release_source' => $releaseAt === null ? null : $provider,
                'field_sources' => $releaseAt === null ? null : ['release_at' => ['source' => ShelfValueSource::PROVIDER->value, 'provider' => $provider]],
            ]);

            return true;
        }

        $sources = $unit->field_sources ?? [];
        $update = [];
        foreach ($values as $field => $value) {
            if ($value !== null && !ShelfSeasonWriter::isManual($sources, $field) && (string) $unit->getAttribute($field) !== (string) $value) {
                $update[$field] = $value;
            }
        }
        if ($releaseAt !== null && $this->unitReleaseWins($title, $sources, $provider)
            && $unit->release_at?->toDateTimeString() !== $releaseAt->toDateTimeString()) {
            $update['release_at'] = $releaseAt;
            $update['release_source'] = $provider;
            $sources['release_at'] = ['source' => ShelfValueSource::PROVIDER->value, 'provider' => $provider];
            $update['field_sources'] = $sources;
        }
        if ($update === []) {
            return false;
        }
        $this->seasonRepository->updateUnit($unit, $update);

        return true;
    }

    private function unitReleaseWins(ShelfTitle $title, array $sources, string $provider): bool
    {
        return $this->wins($title, $sources, 'release_at', $provider);
    }

    /** @param list<CreditData> $credits */
    private function credits(ShelfTitle $title, array $credits, string $provider, bool $anime): void
    {
        $rows = [];
        $seen = [];
        foreach ($credits as $credit) {
            $role = $this->valueMapper->map($provider, 'credit_role', $credit->role, $credit->role);
            if ($role === null) {
                continue;
            }
            if ($role === 'actor' && ($anime || $credit->person->knownForRole === 'voice_actor')) {
                $role = 'voice_actor';
            }
            $person = $this->person($credit->person);
            if (isset($seen[$person->id.'|'.$role])) {
                continue;
            }
            $seen[$person->id.'|'.$role] = true;
            $rows[] = ['person_id' => $person->id, 'role' => $role, 'character_name' => $credit->characterName, 'sort' => $credit->sort];
        }
        if ($rows !== []) {
            $this->personRepository->replaceTitleCredits((int) $title->id, $rows);
        }
    }

    private function person(PersonData $data): ShelfPerson
    {
        $ref = $data->ref;
        $existing = $this->externalIdRepository->find('person', $ref->provider, $ref->externalType, $ref->externalId);
        $person = $existing !== null ? $this->personRepository->findById($existing->target_id) : null;

        if ($person === null) {
            $person = $this->personRepository->create([
                'name' => $data->name,
                'original_name' => $data->originalName,
                'birth_date' => $data->birthDate,
                'known_for_role' => $data->knownForRole,
                'field_sources' => ['name' => ['source' => ShelfValueSource::PROVIDER->value, 'provider' => $ref->provider]],
            ]);
            $this->externalIdRepository->upsert('person', (int) $person->id, $ref->provider, $ref->externalType, $ref->externalId, ['url' => $ref->url, 'is_primary' => true]);
        }
        if ($data->image !== null) {
            $this->imageService->attachProviderImage('person', (int) $person->id, $ref->provider, $data->image);
        }

        return $person;
    }

    private function json(string $key): array
    {
        $value = $this->settingService->getSettingValueByKey($key, '{}');
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : [];
    }
}
