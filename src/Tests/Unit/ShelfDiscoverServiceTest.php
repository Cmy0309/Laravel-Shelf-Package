<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Contracts\ShelfDiscoverSourceContract;
use PluginPlatform\Shelf\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Contracts\ShelfTitleSearchSourceContract;
use PluginPlatform\Shelf\DTO\ExternalRef;
use PluginPlatform\Shelf\DTO\TitleData;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfDiscoverAggregator;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleMerger;
use PluginPlatform\Shelf\Services\Internal\ShelfValueMapper;
use PluginPlatform\Shelf\Services\ShelfDiscoverService;
use RuntimeException;

class ShelfDiscoverServiceTest extends BaseTestCase
{
    private ShelfTitleRepositoryInterface&MockObject $titleRepository;

    private DataAccessManager&MockObject $dataAccessManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->titleRepository = $this->createMock(ShelfTitleRepositoryInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
    }

    public function test_get_shelf_discover_list_merges_the_providers_of_the_tab(): void
    {
        $tmdb = $this->discoverProvider('tmdb', ['trending'], [$this->item('tmdb', '1', 'Dune', 'movie')]);
        $anilist = $this->discoverProvider('anilist', ['anime_season'], [$this->item('anilist', '2', 'Frieren', 'anime')]);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $result = $this->service([$tmdb, $anilist])->getShelfDiscoverList(['tab' => 'trending', 'page' => 2]);

        $this->assertSame(2, $result['page']);
        $this->assertTrue($result['has_more']);
        $this->assertSame([], $result['errors']);
        $this->assertTrue($result['infinite_scroll']);
        $this->assertSame(['Dune'], array_column($result['items'], 'name'), 'a provider without the tab is not asked');
    }

    public function test_get_shelf_discover_list_reports_a_failing_provider_and_keeps_the_others(): void
    {
        $broken = $this->discoverProvider('tvmaze', ['trending'], new RuntimeException('down'));
        $tmdb = $this->discoverProvider('tmdb', ['trending'], [$this->item('tmdb', '1', 'Dune', 'movie'), $this->item('tmdb', '3', 'Arcane', 'tv')]);

        $result = $this->service([$broken, $tmdb])->getShelfDiscoverList(['tab' => 'trending', 'type' => 'tv']);

        $this->assertSame(['tvmaze'], $result['errors']);
        $this->assertSame(['Arcane'], array_column($result['items'], 'name'), 'the type filter drops other types');
    }

    public function test_get_shelf_discover_list_library_tab_lists_the_library_titles(): void
    {
        $title = (new ShelfTitle)->forceFill(['id' => 9, 'name' => 'Frieren', 'type' => 'anime']);
        $this->titleRepository->expects($this->once())->method('searchLibraryTitles')->with(1, 30)
            ->willReturn(new LengthAwarePaginator([$title], 1, 30, 1));

        $result = $this->service([])->getShelfDiscoverList(['tab' => 'library']);

        $this->assertFalse($result['has_more']);
        $this->assertTrue($result['infinite_scroll'], 'infinite scroll defaults to on');
        $this->assertSame(9, $result['items'][0]['title_id']);
        $this->assertTrue($result['items'][0]['in_library']);
        $this->assertSame('Frieren', $result['items'][0]['name']);
    }

    public function test_search_shelf_providers_returns_local_titles_and_provider_results(): void
    {
        $provider = $this->createStubForIntersectionOfInterfaces([ShelfProviderContract::class, ShelfTitleSearchSourceContract::class]);
        $provider->method('name')->willReturn('tmdb');
        $provider->method('isConfigured')->willReturn(true);
        $provider->method('searchTitles')->willReturnCallback(fn (string $query, int $page): array => [$this->item('tmdb', '1', $query, 'movie')]);
        $local = (new ShelfTitle)->forceFill(['id' => 9, 'name' => 'Dune']);
        $this->titleRepository->expects($this->once())->method('searchLibraryTitles')->with(1, 12, 'Dune')
            ->willReturn(new LengthAwarePaginator([$local], 1, 12, 1));
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $result = $this->service([$provider])->searchShelfProviders(['keyword' => '  Dune ']);

        $this->assertSame([9], array_column($result['local'], 'id'));
        $this->assertSame(['Dune'], array_column($result['items'], 'name'));
        $this->assertSame([], $result['errors']);
    }

    public function test_search_shelf_providers_skips_local_titles_after_the_first_page(): void
    {
        $this->titleRepository->expects($this->never())->method('searchLibraryTitles');

        $result = $this->service([])->searchShelfProviders(['keyword' => 'Dune', 'page' => 2]);

        $this->assertSame([], $result['local']);
        $this->assertSame(2, $result['page']);
    }

    public function test_get_shelf_provider_list_describes_the_providers_and_the_region(): void
    {
        $provider = $this->discoverProvider('tmdb', [], []);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $result = $this->service([$provider], ['shelf_default_region' => 'JP'])->getShelfProviderList();

        $this->assertSame('JP', $result['default_region']);
        $this->assertSame('tmdb', $result['providers'][0]['name']);
        $this->assertTrue($result['providers'][0]['configured']);
    }

    /** @param list<object> $providers */
    private function service(array $providers, array $settings = []): ShelfDiscoverService
    {
        $settingService = $this->createStub(SettingContract::class);
        $settingService->method('getSettingValueByKey')->willReturnCallback(fn (string $key, mixed $default = null): mixed => $settings[$key] ?? $default);
        $externalIds = $this->createStub(ShelfExternalIdRepositoryInterface::class);
        $externalIds->method('findTargetIds')->willReturn([]);
        $registry = new ShelfProviderRegistry($providers);
        $cardBuilder = $this->cardBuilder();
        $seasonRepository = $this->createStub(ShelfSeasonRepositoryInterface::class);

        return new ShelfDiscoverService(
            $registry,
            new ShelfDiscoverAggregator($registry, $externalIds, $this->titleRepository, $cardBuilder),
            $this->titleRepository,
            $cardBuilder,
            new ShelfTitleMerger(
                $this->titleRepository,
                $seasonRepository,
                $this->createStub(ShelfPersonRepositoryInterface::class),
                $externalIds,
                $this->createStub(ShelfImageServiceInterface::class),
                new ShelfValueMapper($this->createStub(ShelfValueMapRepositoryInterface::class), $this->createStub(DictionaryContract::class)),
                new ShelfSeasonWriter($seasonRepository),
                $settingService,
            ),
            $settingService,
            $this->dataAccessManager,
        );
    }

    private function cardBuilder(): ShelfTitleCardBuilder
    {
        $images = $this->createStub(ShelfImageServiceInterface::class);
        $images->method('getImageUrls')->willReturn([]);
        $seasons = $this->createStub(ShelfSeasonRepositoryInterface::class);
        $seasons->method('getReleaseSummary')->willReturn([]);
        $seasons->method('getSeasonsOfTitles')->willReturn(new Collection);
        $seasons->method('getUnitsOfTitles')->willReturn(new Collection);
        $records = $this->createStub(ShelfRecordRepositoryInterface::class);
        $records->method('getUserTitlesForTitles')->willReturn(new Collection);

        return new ShelfTitleCardBuilder($images, $seasons, $records, new ShelfProgressCalculator($seasons, $records));
    }

    /** @param list<TitleData>|RuntimeException $results */
    private function discoverProvider(string $name, array $tabs, array|RuntimeException $results): object
    {
        $provider = $this->createStubForIntersectionOfInterfaces([ShelfProviderContract::class, ShelfDiscoverSourceContract::class]);
        $provider->method('name')->willReturn($name);
        $provider->method('label')->willReturn(strtoupper($name));
        $provider->method('isConfigured')->willReturn(true);
        $provider->method('attribution')->willReturn([]);
        $provider->method('discoverTabs')->willReturn($tabs);
        $results instanceof RuntimeException
            ? $provider->method('discover')->willThrowException($results)
            : $provider->method('discover')->willReturn($results);

        return $provider;
    }

    private function item(string $provider, string $id, string $name, string $type): TitleData
    {
        return new TitleData(ref: new ExternalRef($provider, $type === 'movie' ? 'movie' : 'tv', $id), name: $name, type: $type, year: 2024);
    }
}
