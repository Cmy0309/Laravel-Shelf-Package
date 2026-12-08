<?php

namespace PluginPlatform\Shelf\Services;

use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Mechanisms\Pipeline\Services\DataPipelineService;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Enums\ShelfSyncStatus;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunServiceInterface;
use PluginPlatform\Shelf\Models\ShelfSyncRun;

/** Read-only history of provider syncs (scheduled, manual, import). */
class ShelfSyncRunService extends BaseService implements ShelfSyncRunServiceInterface
{
    public function __construct(
        private readonly ShelfSyncRunRepositoryInterface $syncRunRepository,
        private readonly DataAccessManager $dataAccessManager,
        private readonly EnumParserService $enumParserService,
    ) {}

    public function getShelfSyncRunList(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $paginator = $this->syncRunRepository->getShelfSyncRunList(
            $data['pageNumber'] ?? 1,
            $data['pageSize'] ?? 10,
            $data['filters'] ?? [],
            $data['sorts'] ?? [],
        );

        return [
            'sync_runs' => $paginator->getCollection()->map(fn (ShelfSyncRun $run): array => $this->dataAccessManager->projectCurrentOutput([
                'id' => $run->id,
                'trigger' => $run->trigger,
                'provider' => $run->provider,
                'title_id' => $run->title_id,
                'status' => $run->status,
                'title_count' => $run->title_count,
                'changed_count' => $run->changed_count,
                'failed_count' => $run->failed_count,
                'message' => $run->message,
                'started_at' => $run->started_at,
                'finished_at' => $run->finished_at,
                'abilities' => $this->dataAccessManager->resolveCurrentRowAbilities($run),
            ]))->values()->all(),
            'total' => $paginator->total(),
            'totalPageNumber' => $paginator->lastPage(),
        ];
    }

    public function getShelfSyncRunFilterableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $filters = DataPipelineService::process('filters.shelf_sync_run_list', $this->buildShelfSyncRunFilterSortList('filters'));

        return $this->dataAccessManager->filterCurrentMetadataColumns($filters);
    }

    public function getShelfSyncRunSortableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $sorts = DataPipelineService::process('sorts.shelf_sync_run_list', $this->buildShelfSyncRunFilterSortList('sorts'));

        return $this->dataAccessManager->filterCurrentMetadataColumns($sorts);
    }

    public function getShelfSyncRunFrontendConfig(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return $this->dataAccessManager->resolveCurrentFrontendConfig(null);
    }

    private function buildShelfSyncRunFilterSortList(string $type): array
    {
        $baseList = [
            ['label' => __('shelf::filter_sort.trigger'), 'value' => 'trigger', 'type' => 'text', 'show_in' => ['filters']],
            [
                'label' => __('shelf::filter_sort.status'),
                'value' => 'status',
                'type' => 'enum',
                'options' => $this->enumParserService->getEnumDictList(ShelfSyncStatus::class)['value'],
                'show_in' => ['filters'],
            ],
            ['label' => __('shelf::filter_sort.started_at'), 'value' => 'started_at', 'type' => 'date', 'show_in' => ['filters', 'sorts']],
        ];

        $filtered = array_filter($baseList, fn ($item) => in_array($type, $item['show_in'], true));

        return array_values(array_map(fn ($item) => array_diff_key($item, ['show_in' => '']), $filtered));
    }
}
