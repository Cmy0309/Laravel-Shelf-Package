<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Core\Tests\Concerns\AssertsIncludeFilters;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfSyncRun;
use PluginPlatform\Shelf\Services\ShelfSyncRunService;

class ShelfSyncRunServiceTest extends BaseTestCase
{
    use AssertsIncludeFilters;

    private ShelfSyncRunRepositoryInterface&MockObject $repository;

    private DataAccessManager&MockObject $dataAccessManager;

    private ShelfSyncRunService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = $this->createMock(ShelfSyncRunRepositoryInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
        $this->dataAccessManager->method('projectCurrentOutput')->willReturnArgument(0);
        $this->dataAccessManager->method('filterCurrentMetadataColumns')->willReturnArgument(0);
        $enumParserService = $this->createStub(EnumParserService::class);
        $enumParserService->method('getEnumDictList')->willReturn(['value' => [['label' => 'Success', 'value' => 'success']]]);

        $this->service = new ShelfSyncRunService($this->repository, $this->dataAccessManager, $enumParserService);
    }

    public function test_get_shelf_sync_run_list_authorizes_and_returns_the_page(): void
    {
        $run = (new ShelfSyncRun)->forceFill(['id' => 4, 'trigger' => 'manual', 'provider' => 'tmdb', 'title_id' => 9, 'status' => 'success', 'title_count' => 1, 'changed_count' => 1, 'failed_count' => 0]);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->repository->expects($this->once())->method('getShelfSyncRunList')->with(2, 5, ['status' => 'success'], [])
            ->willReturn(new LengthAwarePaginator([$run], 6, 5, 2));
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentRowAbilities')->with($run)->willReturn(['can_view' => true]);

        $result = $this->service->getShelfSyncRunList(['pageNumber' => 2, 'pageSize' => 5, 'filters' => ['status' => 'success']]);

        $this->assertSame(['sync_runs', 'total', 'totalPageNumber'], array_keys($result));
        $this->assertSame(6, $result['total']);
        $this->assertSame(2, $result['totalPageNumber']);
        $this->assertSame(4, $result['sync_runs'][0]['id']);
        $this->assertSame('manual', $result['sync_runs'][0]['trigger']);
        $this->assertSame(9, $result['sync_runs'][0]['title_id']);
        $this->assertSame(['can_view' => true], $result['sync_runs'][0]['abilities']);
    }

    public function test_get_shelf_sync_run_list_uses_the_default_page(): void
    {
        $this->repository->expects($this->once())->method('getShelfSyncRunList')->with(1, 10, [], [])
            ->willReturn(new LengthAwarePaginator([], 0, 10, 1));

        $this->assertSame([], $this->service->getShelfSyncRunList([])['sync_runs']);
    }

    public function test_get_shelf_sync_run_filterable_list_has_the_filter_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['trigger', 'status', 'started_at'], array_column($this->service->getShelfSyncRunFilterableList(), 'value'));
    }

    public function test_the_include_filters_of_the_shelf_sync_run_list_split_the_rows(): void
    {
        (require dirname(__DIR__, 3).'/database/migrations/2026_12_06_000012_create_shelf_sync_runs_table.php')->up();
        foreach (['success', 'partial', 'failed'] as $status) {
            ShelfSyncRun::query()->insert(['trigger' => 'manual', 'provider' => 'tmdb', 'status' => $status]);
        }

        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->assertIncludeFiltersSplitTheRows(ShelfSyncRun::class, $this->service->getShelfSyncRunFilterableList());
    }

    public function test_get_shelf_sync_run_sortable_list_has_the_sort_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['started_at'], array_column($this->service->getShelfSyncRunSortableList(), 'value'));
    }

    public function test_get_shelf_sync_run_frontend_config_uses_no_row(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentFrontendConfig')->with(null)->willReturn(['fields' => []]);

        $this->assertSame(['fields' => []], $this->service->getShelfSyncRunFrontendConfig());
    }
}
