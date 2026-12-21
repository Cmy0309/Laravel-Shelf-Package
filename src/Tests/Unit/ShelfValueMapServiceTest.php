<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Core\Tests\Concerns\AssertsIncludeFilters;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfValueMap;
use PluginPlatform\Shelf\Services\Internal\ShelfValueMapper;
use PluginPlatform\Shelf\Services\ShelfValueMapService;

class ShelfValueMapServiceTest extends BaseTestCase
{
    use AssertsIncludeFilters;

    private ShelfValueMapRepositoryInterface&MockObject $repository;

    private DataAccessManager&MockObject $dataAccessManager;

    private DictionaryContract&MockObject $dictionaryService;

    private ShelfValueMapService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = $this->createMock(ShelfValueMapRepositoryInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
        $this->dataAccessManager->method('projectCurrentOutput')->willReturnArgument(0);
        $this->dataAccessManager->method('filterCurrentInput')->willReturnArgument(1);
        $this->dataAccessManager->method('filterCurrentMetadataColumns')->willReturnArgument(0);
        $enumParserService = $this->createStub(EnumParserService::class);
        $enumParserService->method('getEnumDictList')->willReturn(['value' => [['label' => 'Mapped', 'value' => 'mapped']]]);
        $this->dictionaryService = $this->createMock(DictionaryContract::class);
        $this->dictionaryService->method('getDictionaryItems')->willReturn([['value' => 'action'], ['value' => 'drama']]);

        $this->service = new ShelfValueMapService(
            $this->repository,
            new ShelfValueMapper($this->repository, $this->dictionaryService),
            $this->dataAccessManager,
            $enumParserService,
            $this->dictionaryService,
        );
    }

    public function test_get_shelf_value_map_list_authorizes_and_returns_the_page(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->repository->expects($this->once())->method('getShelfValueMapList')->with(1, 10, [], [])
            ->willReturn(new LengthAwarePaginator([$this->map()], 1, 10, 1));
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentRowAbilities')->willReturn(['can_edit' => true]);

        $result = $this->service->getShelfValueMapList([]);

        $this->assertSame(['value_maps', 'total', 'totalPageNumber'], array_keys($result));
        $this->assertSame(1, $result['total']);
        $this->assertSame('Acción', $result['value_maps'][0]['external_value']);
        $this->assertSame('genre', $result['value_maps'][0]['kind']);
        $this->assertSame(['can_edit' => true], $result['value_maps'][0]['abilities']);
    }

    public function test_get_shelf_value_map_filterable_list_has_the_filter_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['provider', 'kind', 'external_value', 'status', 'updated_at'], array_column($this->service->getShelfValueMapFilterableList(), 'value'));
    }

    public function test_the_include_filters_of_the_shelf_value_map_list_split_the_rows(): void
    {
        (require dirname(__DIR__, 3).'/database/migrations/2026_12_06_000011_create_shelf_value_maps_table.php')->up();
        foreach ([['genre', 'Drama', 'mapped'], ['genre', 'Comedy', 'pending'], ['country', 'JP', 'ignored']] as [$kind, $value, $status]) {
            ShelfValueMap::query()->insert(['provider' => 'tmdb', 'kind' => $kind, 'external_value' => $value, 'status' => $status]);
        }

        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->assertIncludeFiltersSplitTheRows(ShelfValueMap::class, $this->service->getShelfValueMapFilterableList());
    }

    public function test_get_shelf_value_map_sortable_list_has_the_sort_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['provider', 'external_value', 'hit_count', 'updated_at'], array_column($this->service->getShelfValueMapSortableList(), 'value'));
    }

    public function test_get_shelf_value_map_frontend_config_uses_no_row(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentFrontendConfig')->with(null)->willReturn(['fields' => []]);

        $this->assertSame(['fields' => []], $this->service->getShelfValueMapFrontendConfig());
    }

    public function test_get_shelf_value_map_options_lists_every_dictionary_by_kind(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->dictionaryService->method('getDictionaryOptions')->willReturnCallback(
            fn (string $key): ?array => $key === 'shelf_genre' ? [['label' => 'Action', 'value' => 'action']] : null,
        );

        $result = $this->service->getShelfValueMapOptions();

        $this->assertSame(['kind', 'status', ...array_keys(ShelfValueMapper::DICTIONARIES)], array_keys($result));
        $this->assertSame([['label' => 'Action', 'value' => 'action']], $result['genre']);
        $this->assertNull($result['country'], 'a missing dictionary passes through as null');
    }

    public function test_edit_shelf_value_map_maps_a_dictionary_value(): void
    {
        $map = $this->map();
        $this->repository->method('findById')->with(3)->willReturn($map);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($map);
        $this->repository->expects($this->once())->method('update')->with($map, ['status' => 'mapped', 'dictionary_value' => 'action'])->willReturn(true);

        $this->assertTrue($this->service->editShelfValueMap(['id' => 3, 'status' => 'mapped', 'dictionary_value' => 'action']));
    }

    public function test_edit_shelf_value_map_clears_the_value_when_ignored(): void
    {
        $this->repository->method('findById')->willReturn($this->map());
        $this->repository->expects($this->once())->method('update')->with($this->anything(), ['status' => 'ignored', 'dictionary_value' => null])->willReturn(true);

        $this->assertTrue($this->service->editShelfValueMap(['id' => 3, 'status' => 'ignored', 'dictionary_value' => 'action']));
    }

    public function test_edit_shelf_value_map_rejects_a_value_outside_the_dictionary(): void
    {
        $this->repository->method('findById')->willReturn($this->map());
        $this->repository->expects($this->never())->method('update');

        $this->expectException(ShelfException::class);

        $this->service->editShelfValueMap(['id' => 3, 'status' => 'mapped', 'dictionary_value' => 'unknown']);
    }

    public function test_edit_shelf_value_map_rejects_a_missing_map(): void
    {
        $this->repository->method('findById')->willReturn(null);

        $this->expectException(ShelfException::class);

        $this->service->editShelfValueMap(['id' => 3, 'status' => 'ignored']);
    }

    private function map(): ShelfValueMap
    {
        return (new ShelfValueMap)->forceFill([
            'id' => 3,
            'provider' => 'tmdb',
            'kind' => 'genre',
            'external_value' => 'Acción',
            'external_label' => null,
            'dictionary_value' => null,
            'status' => 'pending',
            'hit_count' => 2,
        ]);
    }
}
