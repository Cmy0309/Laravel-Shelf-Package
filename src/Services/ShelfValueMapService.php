<?php

namespace PluginPlatform\Shelf\Services;

use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\DataPermission\Traits\ResolvesFrontendConfig;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Mechanisms\Pipeline\Services\DataPipelineService;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Enums\ShelfValueMapKind;
use PluginPlatform\Shelf\Enums\ShelfValueMapStatus;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapServiceInterface;
use PluginPlatform\Shelf\Models\ShelfValueMap;
use PluginPlatform\Shelf\Services\Internal\ShelfValueMapper;

/**
 * Provider values (genre names, country codes, type words...) that ShelfValueMapper could not match to a dictionary
 * value. An editor maps each to a dictionary value or ignores it; later imports and syncs use the mapping.
 */
class ShelfValueMapService extends BaseService implements ShelfValueMapServiceInterface
{
    use ResolvesFrontendConfig;

    public function __construct(
        private readonly ShelfValueMapRepositoryInterface $valueMapRepository,
        private readonly ShelfValueMapper $valueMapper,
        private readonly DataAccessManager $dataAccessManager,
        private readonly EnumParserService $enumParserService,
        private readonly DictionaryContract $dictionaryService,
    ) {}

    public function getShelfValueMapList(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $paginator = $this->valueMapRepository->getShelfValueMapList(
            $data['pageNumber'] ?? 1,
            $data['pageSize'] ?? 10,
            $data['filters'] ?? [],
            $data['sorts'] ?? [],
        );

        $items = $paginator->getCollection()->map(fn (ShelfValueMap $map): array => $this->dataAccessManager->projectCurrentOutput([
            'id' => $map->id,
            'provider' => $map->provider,
            'kind' => $map->kind,
            'external_value' => $map->external_value,
            'external_label' => $map->external_label,
            'dictionary_value' => $map->dictionary_value,
            'status' => $map->status,
            'hit_count' => $map->hit_count,
            'last_seen_at' => $map->last_seen_at,
            'updated_at' => $map->updated_at,
            'abilities' => $this->dataAccessManager->resolveCurrentRowAbilities($map),
        ]))->values()->all();

        return [
            'value_maps' => $items,
            'total' => $paginator->total(),
            'totalPageNumber' => $paginator->lastPage(),
        ];
    }

    public function getShelfValueMapFilterableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $filters = DataPipelineService::process('filters.shelf_value_map_list', $this->buildShelfValueMapFilterSortList('filters'));

        return $this->dataAccessManager->filterCurrentMetadataColumns($filters);
    }

    public function getShelfValueMapSortableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $sorts = DataPipelineService::process('sorts.shelf_value_map_list', $this->buildShelfValueMapFilterSortList('sorts'));

        return $this->dataAccessManager->filterCurrentMetadataColumns($sorts);
    }

    public function getShelfValueMapFrontendConfig(): array
    {
        return $this->currentFrontendConfig();
    }

    public function getShelfValueMapOptions(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return [
            'kind' => $this->enumParserService->getEnumDictList(ShelfValueMapKind::class)['value'],
            'status' => $this->enumParserService->getEnumDictList(ShelfValueMapStatus::class)['value'],
            // The dictionary each kind maps to (ShelfValueMapper::DICTIONARIES), keyed by kind.
            'genre' => $this->dictionaryService->getDictionaryOptions('shelf_genre'),
            'country' => $this->dictionaryService->getDictionaryOptions('reference_country'),
            'language' => $this->dictionaryService->getDictionaryOptions('reference_language'),
            'credit_role' => $this->dictionaryService->getDictionaryOptions('shelf_credit_role'),
            'platform' => $this->dictionaryService->getDictionaryOptions('shelf_platform'),
            'type' => $this->dictionaryService->getDictionaryOptions('shelf_title_type'),
        ];
    }

    public function editShelfValueMap(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $map = $this->valueMapRepository->findById((int) $data['id']) ?? throw ShelfException::valueMapNotFound();
        $this->dataAccessManager->authorizeCurrentRow($map);
        $data = $this->dataAccessManager->filterCurrentInput($map, $data);

        $status = (string) $data['status'];
        $value = $data['dictionary_value'] ?? null;
        if (in_array($status, [ShelfValueMapStatus::MAPPED, ShelfValueMapStatus::MAPPED->value], true)) {
            if (!is_string($value) || !$this->valueMapper->isDictionaryValue($map->kind, $value)) {
                throw ShelfException::valueMapDictionaryInvalid();
            }
        } else {
            $value = null;
        }

        return $this->valueMapRepository->update($map, ['status' => $status, 'dictionary_value' => $value]);
    }

    private function buildShelfValueMapFilterSortList(string $type): array
    {
        $baseList = [
            ['label' => __('shelf::filter_sort.provider'), 'value' => 'provider', 'type' => 'text', 'show_in' => ['filters', 'sorts']],
            [
                'label' => __('shelf::filter_sort.kind'),
                'value' => 'kind',
                'type' => 'enum',
                'options' => $this->enumParserService->getEnumDictList(ShelfValueMapKind::class)['value'],
                'show_in' => ['filters'],
            ],
            ['label' => __('shelf::filter_sort.external_value'), 'value' => 'external_value', 'type' => 'text', 'show_in' => ['filters', 'sorts']],
            [
                'label' => __('shelf::filter_sort.status'),
                'value' => 'status',
                'type' => 'enum',
                'options' => $this->enumParserService->getEnumDictList(ShelfValueMapStatus::class)['value'],
                'show_in' => ['filters'],
            ],
            ['label' => __('shelf::filter_sort.hit_count'), 'value' => 'hit_count', 'type' => 'text', 'show_in' => ['sorts']],
            ['label' => __('shelf::filter_sort.updated_at'), 'value' => 'updated_at', 'type' => 'date', 'show_in' => ['filters', 'sorts']],
        ];

        $filtered = array_filter($baseList, fn ($item) => in_array($type, $item['show_in'], true));

        return array_values(array_map(fn ($item) => array_diff_key($item, ['show_in' => '']), $filtered));
    }
}
