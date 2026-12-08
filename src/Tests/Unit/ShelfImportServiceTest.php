<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Catalog\Contracts\FetchesTitleDetail;
use PluginPlatform\Shelf\Catalog\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Catalog\Data\ExternalRef;
use PluginPlatform\Shelf\Catalog\Data\ImageData;
use PluginPlatform\Shelf\Catalog\Data\TitleData;
use PluginPlatform\Shelf\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use PluginPlatform\Shelf\Jobs\CacheShelfImagesJob;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUserTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;
use PluginPlatform\Shelf\Services\Internal\ShelfRecordWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleImporter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleMerger;
use PluginPlatform\Shelf\Services\Internal\ShelfValueMapper;
use PluginPlatform\Shelf\Services\ShelfImportService;

class ShelfImportServiceTest extends BaseTestCase
{
    private ShelfTitleRepositoryInterface&MockObject $titleRepository;

    private ShelfExternalIdRepositoryInterface&MockObject $externalIdRepository;

    private ShelfRecordRepositoryInterface&MockObject $recordRepository;

    private DataAccessManager&MockObject $dataAccessManager;

    private ShelfImportService $service;

    private ?TitleData $fetched = null;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();

        $this->titleRepository = $this->createMock(ShelfTitleRepositoryInterface::class);
        $this->externalIdRepository = $this->createMock(ShelfExternalIdRepositoryInterface::class);
        $this->recordRepository = $this->createMock(ShelfRecordRepositoryInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);

        // A provider answering from memory: no network call.
        $provider = $this->createStubForIntersectionOfInterfaces([ShelfProviderContract::class, FetchesTitleDetail::class]);
        $provider->method('name')->willReturn('tmdb');
        $provider->method('label')->willReturn('TMDB');
        $provider->method('isConfigured')->willReturn(true);
        $provider->method('attribution')->willReturn(['text' => 'Data by TMDB']);
        $provider->method('externalUrl')->willReturnCallback(fn (ExternalRef $ref): string => 'https://www.themoviedb.org/'.$ref->externalType.'/'.$ref->externalId);
        $provider->method('imageUrl')->willReturnCallback(fn (string $path, string $kind): string => 'https://image.tmdb.org'.$path);
        $provider->method('fetchTitle')->willReturnCallback(fn (): TitleData => $this->fetched ?? throw ShelfException::providerTitleNotFound('tmdb'));
        $registry = new ShelfProviderRegistry([$provider]);

        $settings = $this->createStub(SettingContract::class);
        $settings->method('getSettingValueByKey')->willReturnArgument(1);
        $seasonRepository = $this->createStub(ShelfSeasonRepositoryInterface::class);
        $seasonRepository->method('getReleaseSummary')->willReturn([]);
        $seasonRepository->method('getSeasonsOfTitles')->willReturn(new Collection);
        $seasonRepository->method('getUnitsOfTitles')->willReturn(new Collection);
        $imageService = $this->createStub(ShelfImageServiceInterface::class);
        $imageService->method('getImageUrls')->willReturn([]);
        $cardRecords = $this->createStub(ShelfRecordRepositoryInterface::class);
        $cardRecords->method('getUserTitlesForTitles')->willReturn(new Collection);
        $progressCalculator = new ShelfProgressCalculator($seasonRepository, $this->recordRepository);
        $merger = new ShelfTitleMerger(
            $this->titleRepository,
            $seasonRepository,
            $this->createStub(ShelfPersonRepositoryInterface::class),
            $this->externalIdRepository,
            $imageService,
            new ShelfValueMapper($this->createStub(ShelfValueMapRepositoryInterface::class), $this->createStub(DictionaryContract::class)),
            new ShelfSeasonWriter($seasonRepository),
            $settings,
        );

        $this->service = new ShelfImportService(
            new ShelfTitleImporter($registry, $this->externalIdRepository, $this->titleRepository, $merger),
            new ShelfRecordWriter($this->recordRepository, $progressCalculator, $settings),
            $this->titleRepository,
            new ShelfTitleCardBuilder($imageService, $seasonRepository, $cardRecords, $progressCalculator),
            $registry,
            $this->dataAccessManager,
        );
    }

    public function test_preview_shelf_title_points_to_a_title_already_in_the_library(): void
    {
        $this->externalIdRepository->method('findTargetIds')->willReturn(['tmdb|movie|438631' => 9]);
        $this->titleRepository->method('findById')->with(9)->willReturn($this->title());
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['title_id' => 9], $this->service->previewShelfTitle(['refs' => [$this->ref()]]));
    }

    public function test_preview_shelf_title_presents_the_provider_detail(): void
    {
        $this->externalIdRepository->method('findTargetIds')->willReturn([]);
        $this->fetched = new TitleData(
            ref: new ExternalRef('tmdb', 'movie', '438631'),
            name: 'Dune',
            type: 'movie',
            year: 2021,
            rating: 7.8,
            ratingCount: 12000,
            genres: [['value' => 'sci-fi', 'label' => 'Science Fiction']],
            images: [new ImageData('poster', '/poster.jpg')],
        );

        $result = $this->service->previewShelfTitle(['refs' => [$this->ref()]]);

        $this->assertNull($result['title_id']);
        $this->assertSame('Dune', $result['preview']['name']);
        $this->assertSame('TMDB', $result['preview']['provider_label']);
        $this->assertSame('https://www.themoviedb.org/movie/438631', $result['preview']['external_url']);
        $this->assertSame('https://image.tmdb.org/poster.jpg', $result['preview']['poster_url']);
        $this->assertSame(['Science Fiction'], $result['preview']['genres']);
        $this->assertSame(7.8, $result['preview']['ratings'][0]['rating']);
    }

    public function test_import_shelf_title_adds_an_existing_title_to_the_shelf(): void
    {
        $this->actingAs(new GenericUser(['id' => 7]));
        $title = $this->title();
        $this->externalIdRepository->method('findTargetIds')->willReturn(['tmdb|movie|438631' => 9]);
        $this->externalIdRepository->method('find')->willReturn(new ShelfExternalId);
        $this->titleRepository->method('findById')->willReturn($title);
        $this->recordRepository->method('findUserTitleForUpdate')->with(7, 9)->willReturn(null);
        $this->recordRepository->expects($this->once())->method('createUserTitle')
            ->with(['user_id' => 7, 'title_id' => 9, 'status' => 'interested'])
            ->willReturn(new ShelfUserTitle);

        $result = $this->service->importShelfTitle(['refs' => [$this->ref()], 'status' => 'interested']);

        $this->assertSame('existing', $result['status']);
        $this->assertSame(9, $result['title_id']);
        $this->assertSame('Dune', $result['card']['name']);
        Bus::assertDispatched(CacheShelfImagesJob::class);
    }

    public function test_import_shelf_title_asks_for_a_decision_on_a_same_name_title(): void
    {
        $this->externalIdRepository->method('findTargetIds')->willReturn([]);
        $this->fetched = new TitleData(ref: new ExternalRef('tmdb', 'movie', '438631'), name: 'Dune', type: 'movie', year: 2021);
        $this->titleRepository->method('findByExactName')->with('Dune', 2021, 'movie')->willReturn(new Collection([$this->title()]));
        $this->titleRepository->expects($this->never())->method('create');

        $result = $this->service->importShelfTitle(['refs' => [$this->ref()]]);

        $this->assertSame('needs_decision', $result['status']);
        $this->assertSame([9], array_column($result['candidates'], 'id'));
        $this->assertSame('Dune', $result['name']);
        $this->assertSame(2021, $result['year']);
    }

    public function test_batch_mark_shelf_titles_marks_each_item_and_reports_failures(): void
    {
        $this->actingAs(new GenericUser(['id' => 7]));
        $record = (new ShelfUserTitle)->forceFill(['id' => 3, 'user_id' => 7, 'title_id' => 9, 'status' => 'waiting']);
        $this->titleRepository->method('findById')->willReturnCallback(fn (int|string $id): ?ShelfTitle => (int) $id === 9 ? $this->title() : null);
        $this->recordRepository->method('findUserTitleForUpdate')->willReturn($record);
        $this->recordRepository->expects($this->once())->method('updateUserTitle')->with($record, ['status' => 'interested'])->willReturn(true);

        $result = $this->service->batchMarkShelfTitles(['status' => 'interested', 'items' => [['title_id' => 9], ['title_id' => 404], ['refs' => []]]]);

        $this->assertSame([9], $result['title_ids']);
        $this->assertSame([1, 2], array_column($result['failed'], 'index'));
    }

    public function test_batch_mark_shelf_titles_requires_a_signed_in_user(): void
    {
        $this->recordRepository->expects($this->never())->method('updateUserTitle');

        $this->expectException(ShelfException::class);

        $this->service->batchMarkShelfTitles(['status' => 'interested', 'items' => [['title_id' => 9]]]);
    }

    private function ref(): array
    {
        return ['provider' => 'tmdb', 'external_type' => 'movie', 'external_id' => '438631'];
    }

    private function title(): ShelfTitle
    {
        return (new ShelfTitle)->forceFill(['id' => 9, 'name' => 'Dune', 'type' => 'movie', 'year' => 2021]);
    }
}
