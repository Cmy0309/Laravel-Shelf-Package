<?php

namespace PluginPlatform\Shelf\Services;

use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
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

        $paginator = $this->valueMapRepository->getValueMapList(
            (int) ($data['pageNumber'] ?? 1),
            (int) ($data['pageSize'] ?? 20),
            $data['filters'] ?? [],
            $data['sorts'] ?? [],
        );

        return [
            'value_maps' => $paginator->getCollection()->map(fn (ShelfValueMap $map): array => $this->dataAccessManager->projectCurrentOutput([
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
            ]))->values()->all(),
            'total' => $paginator->total(),
            'totalPageNumber' => $paginator->lastPage(),
        ];
    }

    public function getShelfValueMapFilterableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return $this->dataAccessManager->filterCurrentMetadataColumns(
            DataPipelineService::process('filters.shelf_value_map_list', $this->buildFilterSortList('filters')),
        );
    }

    public function getShelfValueMapSortableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return $this->dataAccessManager->filterCurrentMetadataColumns(
            DataPipelineService::process('sorts.shelf_value_map_list', $this->buildFilterSortList('sorts')),
        );
    }

    public function getShelfValueMapFrontendConfig(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return $this->dataAccessManager->resolveCurrentFrontendConfig(null);
    }

    public function getShelfValueMapOptions(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $options = [];
        foreach (ShelfValueMapper::DICTIONARIES as $kind => $dictionary) {
            $options[$kind] = $this->dictionaryService->getDictionaryOptions($dictionary) ?? [];
        }

        return [
            'kind' => $this->enumParserService->getEnumDictList(ShelfValueMapKind::class)['value'],
            'status' => $this->enumParserService->getEnumDictList(ShelfValueMapStatus::class)['value'],
            'dictionary' => $options,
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

    private function buildFilterSortList(string $type): array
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
