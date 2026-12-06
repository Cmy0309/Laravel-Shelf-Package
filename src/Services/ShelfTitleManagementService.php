<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Mechanisms\Html\Services\HtmlSanitizer;
use PluginPlatform\Core\Mechanisms\Pipeline\Services\DataPipelineService;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Enums\ShelfCategory;
use PluginPlatform\Shelf\Enums\ShelfImageKind;
use PluginPlatform\Shelf\Enums\ShelfMeasureUnit;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Enums\ShelfRunStatus;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Enums\ShelfValueSource;
use PluginPlatform\Shelf\Events\Title\CreateShelfTitleEvent;
use PluginPlatform\Shelf\Events\Title\DeleteShelfTitleEvent;
use PluginPlatform\Shelf\Events\Title\EditShelfTitleEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleManagementServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;
use PluginPlatform\Shelf\Services\Internal\ShelfRecordPresenter;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;

/**
 * The shared title catalogue: admin list, title form, detail page and title images. Titles are shared by every user;
 * a user's own status and runs live in shelf_user_titles / shelf_runs (ShelfRecordService).
 */
class ShelfTitleManagementService extends BaseService implements ShelfTitleManagementServiceInterface
{
    private const WRITABLE_FIELDS = [
        'category', 'type', 'name', 'original_name', 'release_status', 'country', 'language', 'year',
        'first_release_date', 'end_date', 'total_seasons', 'total_units', 'length_value', 'length_unit', 'summary',
    ];

    /** Types with exactly one unit when no season is given (the unit is "the movie"). */
    private const SINGLE_UNIT_TYPES = ['movie', 'mv'];

    public function __construct(
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfImageServiceInterface $imageService,
        private readonly ShelfProviderRegistry $providerRegistry,
        private readonly ShelfTitleCardBuilder $cardBuilder,
        private readonly ShelfRecordPresenter $recordPresenter,
        private readonly ShelfProgressCalculator $progressCalculator,
        private readonly ShelfSeasonWriter $seasonWriter,
        private readonly DataAccessManager $dataAccessManager,
        private readonly EnumParserService $enumParserService,
        private readonly DictionaryContract $dictionaryService,
        private readonly HtmlSanitizer $htmlSanitizer,
        private readonly SettingContract $settingService,
    ) {}

    public function getShelfTitleList(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $paginator = $this->titleRepository->getTitleList(
            (int) ($data['pageNumber'] ?? 1),
            (int) ($data['pageSize'] ?? 20),
            $data['filters'] ?? [],
            $data['sorts'] ?? [],
            $data['keyword'] ?? null,
        );

        $titles = $paginator->getCollection()->all();
        $cards = $this->cardBuilder->build($titles, $this->userId());
        foreach ($titles as $index => $title) {
            $cards[$index] = $this->dataAccessManager->projectCurrentOutput([
                ...$cards[$index],
                'genres' => $title->genres->pluck('genre')->all(),
                'language' => $title->language,
                'created_at' => $title->created_at,
                'updated_at' => $title->updated_at,
                'abilities' => $this->dataAccessManager->resolveCurrentRowAbilities($title),
            ]);
        }

        return [
            'titles' => $cards,
            'total' => $paginator->total(),
            'totalPageNumber' => $paginator->lastPage(),
        ];
    }

    public function getShelfTitleFilterableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return $this->dataAccessManager->filterCurrentMetadataColumns(
            DataPipelineService::process('filters.shelf_title_list', $this->buildFilterSortList('filters')),
        );
    }

    public function getShelfTitleSortableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return $this->dataAccessManager->filterCurrentMetadataColumns(
            DataPipelineService::process('sorts.shelf_title_list', $this->buildFilterSortList('sorts')),
        );
    }

    public function getShelfTitleFrontendConfig(string|int|null $id = null): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return $this->dataAccessManager->resolveCurrentFrontendConfig($id === null ? null : $this->findTitle($id));
    }

    public function getShelfTitleOptions(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return [
            'category' => $this->enumParserService->getEnumDictList(ShelfCategory::class)['value'],
            'release_status' => $this->enumParserService->getEnumDictList(ShelfReleaseStatus::class)['value'],
            'user_title_status' => $this->enumParserService->getEnumDictList(ShelfUserTitleStatus::class)['value'],
            'run_status' => $this->enumParserService->getEnumDictList(ShelfRunStatus::class)['value'],
            'measure_unit' => $this->enumParserService->getEnumDictList(ShelfMeasureUnit::class)['value'],
            'image_kind' => $this->enumParserService->getEnumDictList(ShelfImageKind::class)['value'],
            // Type options depend on the category (dictionary depends_on), keyed by category for the form.
            'type' => [
                ShelfCategory::VIDEO->value => $this->dictionaryService->getDictionaryOptions('shelf_title_type', ['category' => ShelfCategory::VIDEO->value]) ?? [],
            ],
            'type_all' => $this->dictionaryService->getDictionaryOptions('shelf_title_type') ?? [],
            'unit_kind' => $this->dictionaryService->getDictionaryOptions('shelf_unit_kind') ?? [],
            'unit_variant' => $this->dictionaryService->getDictionaryOptions('shelf_unit_variant') ?? [],
            'genre' => $this->dictionaryService->getDictionaryOptions('shelf_genre') ?? [],
            'country' => $this->dictionaryService->getDictionaryOptions('shelf_country') ?? [],
            'language' => $this->dictionaryService->getDictionaryOptions('shelf_language') ?? [],
            'platform' => $this->dictionaryService->getDictionaryOptions('shelf_platform') ?? [],
            'credit_role' => $this->dictionaryService->getDictionaryOptions('shelf_credit_role') ?? [],
            'providers' => $this->providerRegistry->describe(),
            // Page settings the pages read with the options (setting shelf_infinite_scroll).
            'infinite_scroll' => filter_var($this->settingService->getSettingValueByKey('shelf_infinite_scroll', true), FILTER_VALIDATE_BOOL),
        ];
    }

    public function getShelfTitleById(string|int|null $id): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $this->findTitle($id);
        $title = $this->titleRepository->findDetailById($id) ?? throw ShelfException::titleNotFound();
        $card = $this->cardBuilder->buildOne($title, $this->userId());
        $images = $this->imageService->getImageUrls('title', [(int) $title->id]);

        $units = $title->seasons->flatMap(fn (ShelfSeason $season) => $season->units);
        $released = $this->progressCalculator->releasedMap($title, $title->seasons, $units);

        $people = $title->credits->map(fn (ShelfCredit $credit): int => (int) $credit->person_id)->unique()->values()->all();
        $avatars = $this->imageService->getImageUrls('person', $people, ['avatar']);

        return [
            'title' => $this->dataAccessManager->projectCurrentOutput([
                ...$card,
                'language' => $title->language,
                'end_date' => $title->end_date?->format('Y-m-d'),
                'total_seasons' => $title->total_seasons,
                'length_value' => $title->length_value,
                'length_unit' => $title->length_unit,
                'summary' => $title->summary,
                'popularity' => $title->popularity,
                'field_sources' => $title->field_sources ?? [],
                'extra' => $title->extra ?? [],
                'banner_url' => $images[$title->id]['banner'] ?? $images[$title->id]['backdrop'] ?? null,
                'genres' => $title->genres->pluck('genre')->all(),
                'platforms' => $title->platforms->map->only(['platform', 'url', 'region', 'is_available'])->values()->all(),
                'names' => $title->names->map->only(['name', 'locale', 'is_primary'])->values()->all(),
                'created_at' => $title->created_at,
                'updated_at' => $title->updated_at,
                'abilities' => $this->dataAccessManager->resolveCurrentRowAbilities($title),
            ]),
            'seasons' => $title->seasons->map(fn (ShelfSeason $season): array => [
                'id' => $season->id,
                'season_no' => $season->season_no,
                'name' => $season->name,
                'unit_kind' => $season->unit_kind,
                'unit_count' => $season->unit_count,
                'release_status' => $season->release_status,
                'first_release_date' => $season->first_release_date?->format('Y-m-d'),
                'end_date' => $season->end_date?->format('Y-m-d'),
                'released_up_to' => $season->released_up_to,
                'released_up_to_at' => $season->released_up_to_at,
                'released_up_to_source' => $season->released_up_to_source,
                'release_note' => $season->release_note,
                'sort' => $season->sort,
                'units' => $season->units->map(fn (ShelfUnit $unit): array => [
                    'id' => $unit->id,
                    'season_id' => $unit->season_id,
                    'unit_no' => $unit->unit_no,
                    'label' => $unit->label,
                    'sort' => $unit->sort,
                    'name' => $unit->name,
                    'variant' => $unit->variant,
                    'counts_toward_progress' => $unit->counts_toward_progress,
                    'release_at' => $unit->release_at,
                    'release_source' => $unit->release_source,
                    'length_value' => $unit->length_value,
                    'length_unit' => $unit->length_unit,
                    'released' => $released[$unit->id] ?? false,
                ])->values()->all(),
            ])->values()->all(),
            'credits' => $title->credits->filter(fn (ShelfCredit $credit): bool => $credit->person !== null)
                ->map(fn (ShelfCredit $credit): array => [
                    'id' => $credit->id,
                    'person_id' => $credit->person_id,
                    'name' => $credit->person->name,
                    'original_name' => $credit->person->original_name,
                    'role' => $credit->role,
                    'character_name' => $credit->character_name,
                    'avatar_url' => $avatars[$credit->person_id]['avatar'] ?? null,
                ])->values()->all(),
            'external_ids' => $title->externalIds->map(fn (ShelfExternalId $externalId): array => [
                'id' => $externalId->id,
                'provider' => $externalId->provider,
                'provider_label' => $this->providerRegistry->has($externalId->provider) ? $this->providerRegistry->get($externalId->provider)->label() : $externalId->provider,
                'external_type' => $externalId->external_type,
                'external_id' => $externalId->external_id,
                'url' => $externalId->url,
                'is_primary' => $externalId->is_primary,
                'last_synced_at' => $externalId->last_synced_at,
                'sync_status' => $externalId->sync_status,
                'sync_error' => $externalId->sync_error,
            ])->values()->all(),
            // Each linked provider's own score, as stored at the last import or sync.
            'ratings' => $title->externalIds->filter(fn (ShelfExternalId $externalId): bool => $externalId->rating !== null)
                ->map(fn (ShelfExternalId $externalId): array => [
                    'provider' => $externalId->provider,
                    'provider_label' => $this->providerRegistry->has($externalId->provider) ? $this->providerRegistry->get($externalId->provider)->label() : $externalId->provider,
                    'rating' => $externalId->rating,
                    'rating_count' => $externalId->rating_count,
                    'url' => $externalId->url,
                ])->values()->all(),
            'attributions' => $this->attributions($title),
            'record' => $this->recordPresenter->present($title, $this->userId()),
        ];
    }

    public function createShelfTitle(array $data): ShelfTitle
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $input = $this->prepareInput($this->dataAccessManager->filterCurrentInput(null, $data));

        return DB::transaction(function () use ($input, $data): ShelfTitle {
            $title = $this->titleRepository->create([
                ...$input,
                'category' => $input['category'] ?? ShelfCategory::VIDEO->value,
                'created_by' => $this->userId(),
            ]);

            $this->titleRepository->syncGenres($title, $data['genres'] ?? []);
            $this->titleRepository->syncPlatforms($title, $data['platforms'] ?? []);
            $this->titleRepository->syncNames($title, $data['names'] ?? []);

            $seasons = $data['seasons'] ?? [];
            if ($seasons === []) {
                $single = in_array($title->type, self::SINGLE_UNIT_TYPES, true);
                $seasons = [[
                    'season_no' => 1,
                    'unit_count' => $single ? 1 : ($title->total_units ?? null),
                    'release_status' => $title->release_status,
                    'first_release_date' => $title->first_release_date?->format('Y-m-d'),
                ]];
            }
            foreach (array_values($seasons) as $index => $season) {
                $this->seasonWriter->createSeason($title, ['season_no' => $index + 1, ...$season]);
            }
            $this->titleRepository->update($title, ['total_seasons' => $title->total_seasons ?? count($seasons)]);

            event(new CreateShelfTitleEvent($title));

            return $title;
        });
    }

    public function editShelfTitle(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['id'] ?? null);
        $input = $this->prepareInput($this->dataAccessManager->filterCurrentInput($title, $data));

        return DB::transaction(function () use ($title, $input, $data): bool {
            $locked = $this->titleRepository->findByIdForUpdate($title->id) ?? throw ShelfException::titleNotFound();

            // A field changed by hand is locked: provider syncs no longer overwrite it.
            $sources = $locked->field_sources ?? [];
            foreach ($input as $field => $value) {
                if ($this->differs($locked->getAttribute($field), $value)) {
                    $sources[$field] = ['source' => ShelfValueSource::MANUAL->value];
                }
            }
            if (array_key_exists('genres', $data)) {
                $this->titleRepository->syncGenres($locked, $data['genres'] ?? []);
                $sources['genres'] = ['source' => ShelfValueSource::MANUAL->value];
            }
            if (array_key_exists('platforms', $data)) {
                $this->titleRepository->syncPlatforms($locked, $data['platforms'] ?? []);
            }
            if (array_key_exists('names', $data)) {
                $this->titleRepository->syncNames($locked, $data['names'] ?? []);
            }
            if (array_key_exists('unlock_fields', $data)) {
                foreach ((array) $data['unlock_fields'] as $field) {
                    unset($sources[$field]);
                }
            }

            $this->titleRepository->update($locked, [...$input, 'field_sources' => $sources]);

            event(new EditShelfTitleEvent($locked));

            return true;
        });
    }

    public function deleteShelfTitle(string|int|null $id): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($id);

        $result = $this->titleRepository->delete($title->id);
        if ($result) {
            event(new DeleteShelfTitleEvent($title));
        }

        return $result;
    }

    public function uploadShelfTitleImage(array $data, UploadedFile $file): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['title_id'] ?? null);
        $image = $this->imageService->uploadImage('title', (int) $title->id, (string) $data['kind'], $file);

        return [
            'id' => $image->id,
            'kind' => $image->kind,
            'url' => $this->imageService->getImageUrls('title', [(int) $title->id], [$image->kind])[$title->id][$image->kind] ?? null,
        ];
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

    private function prepareInput(array $data): array
    {
        $input = array_intersect_key($data, array_flip(self::WRITABLE_FIELDS));

        if (is_string($input['summary'] ?? null)) {
            $input['summary'] = $this->htmlSanitizer->toPlainText($input['summary']);
        }
        if (empty($input['year']) && !empty($input['first_release_date'])) {
            $input['year'] = (int) substr((string) $input['first_release_date'], 0, 4);
        }

        return $input;
    }

    private function differs(mixed $current, mixed $new): bool
    {
        if ($current instanceof \DateTimeInterface) {
            $current = $current->format('Y-m-d');
        }

        return (string) ($current ?? '') !== (string) ($new ?? '');
    }

    /** @return list<array<string, mixed>> attribution of every provider whose data this title shows */
    private function attributions(ShelfTitle $title): array
    {
        $providers = $title->externalIds->pluck('provider')->unique()->values()->all();

        return array_values(array_filter(array_map(
            fn (string $provider): ?array => $this->providerRegistry->has($provider)
                ? ['provider' => $provider, ...$this->providerRegistry->get($provider)->attribution()]
                : null,
            $providers,
        )));
    }

    private function userId(): ?int
    {
        $id = auth()->id();

        return $id === null ? null : (int) $id;
    }

    private function buildFilterSortList(string $type): array
    {
        $baseList = [
            ['label' => __('shelf::filter_sort.name'), 'value' => 'name', 'type' => 'text', 'show_in' => ['filters', 'sorts']],
            [
                'label' => __('shelf::filter_sort.type'),
                'value' => 'type',
                'type' => 'dict',
                'options' => $this->dictionaryService->getDictionaryOptions('shelf_title_type') ?? [],
                'show_in' => ['filters'],
            ],
            [
                'label' => __('shelf::filter_sort.release_status'),
                'value' => 'release_status',
                'type' => 'enum',
                'options' => $this->enumParserService->getEnumDictList(ShelfReleaseStatus::class)['value'],
                'show_in' => ['filters'],
            ],
            [
                'label' => __('shelf::filter_sort.country'),
                'value' => 'country',
                'type' => 'dict',
                'options' => $this->dictionaryService->getDictionaryOptions('shelf_country') ?? [],
                'show_in' => ['filters'],
            ],
            ['label' => __('shelf::filter_sort.year'), 'value' => 'year', 'type' => 'text', 'show_in' => ['filters', 'sorts']],
            ['label' => __('shelf::filter_sort.primary_provider'), 'value' => 'primary_provider', 'type' => 'text', 'show_in' => ['filters']],
            ['label' => __('shelf::filter_sort.first_release_date'), 'value' => 'first_release_date', 'type' => 'date', 'show_in' => ['filters', 'sorts']],
            ['label' => __('shelf::filter_sort.updated_at'), 'value' => 'updated_at', 'type' => 'date', 'show_in' => ['filters', 'sorts']],
        ];

        $filtered = array_filter($baseList, fn ($item) => in_array($type, $item['show_in'], true));

        return array_values(array_map(fn ($item) => array_diff_key($item, ['show_in' => '']), $filtered));
    }
}
