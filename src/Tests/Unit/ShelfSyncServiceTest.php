<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Contracts\ShelfTitleDetailSourceContract;
use PluginPlatform\Shelf\Events\Shelf\MergeShelfTitlesEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleMergeRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfSyncRun;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleMerger;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleSynchronizer;
use PluginPlatform\Shelf\Services\Internal\ShelfValueMapper;
use PluginPlatform\Shelf\Services\ShelfSyncService;
use RuntimeException;

class ShelfSyncServiceTest extends BaseTestCase
{
    private ShelfTitleRepositoryInterface&MockObject $titleRepository;

    private ShelfExternalIdRepositoryInterface&MockObject $externalIdRepository;

    private ShelfImageRepositoryInterface&MockObject $imageRepository;

    private ShelfPersonRepositoryInterface&MockObject $personRepository;

    private ShelfRecordRepositoryInterface&MockObject $recordRepository;

    private ShelfTitleMergeRepositoryInterface&MockObject $mergeRepository;

    private ShelfSyncRunRepositoryInterface&MockObject $syncRunRepository;

    private DataAccessManager&MockObject $dataAccessManager;

    private ShelfSyncService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake();

        $this->titleRepository = $this->createMock(ShelfTitleRepositoryInterface::class);
        $this->externalIdRepository = $this->createMock(ShelfExternalIdRepositoryInterface::class);
        $this->imageRepository = $this->createMock(ShelfImageRepositoryInterface::class);
        $this->personRepository = $this->createMock(ShelfPersonRepositoryInterface::class);
        $this->recordRepository = $this->createMock(ShelfRecordRepositoryInterface::class);
        $this->mergeRepository = $this->createMock(ShelfTitleMergeRepositoryInterface::class);
        $this->syncRunRepository = $this->createMock(ShelfSyncRunRepositoryInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
        $this->dataAccessManager->method('filterCurrentInput')->willReturnArgument(1);

        // The only provider fails, so a sync records the error without merging anything (and without a network call).
        $provider = $this->createStubForIntersectionOfInterfaces([ShelfProviderContract::class, ShelfTitleDetailSourceContract::class]);
        $provider->method('name')->willReturn('tmdb');
        $provider->method('isConfigured')->willReturn(true);
        $provider->method('fetchTitle')->willThrowException(new RuntimeException('provider down'));
        $registry = new ShelfProviderRegistry([$provider]);
        $seasonRepository = $this->createStub(ShelfSeasonRepositoryInterface::class);
        $settings = $this->createStub(SettingContract::class);
        $settings->method('getSettingValueByKey')->willReturnArgument(1);
        $seasonWriter = new ShelfSeasonWriter($seasonRepository);
        $merger = new ShelfTitleMerger(
            $this->titleRepository,
            $seasonRepository,
            $this->personRepository,
            $this->externalIdRepository,
            $this->createStub(ShelfImageServiceInterface::class),
            new ShelfValueMapper($this->createStub(ShelfValueMapRepositoryInterface::class), $this->createStub(DictionaryContract::class)),
            $seasonWriter,
            $settings,
        );

        $this->service = new ShelfSyncService(
            $this->titleRepository,
            $this->externalIdRepository,
            $this->imageRepository,
            $this->personRepository,
            $this->recordRepository,
            $this->mergeRepository,
            new ShelfTitleSynchronizer($registry, $this->titleRepository, $seasonRepository, $this->externalIdRepository, $this->syncRunRepository, $merger, $seasonWriter, $settings),
            $this->dataAccessManager,
        );
    }

    public function test_sync_shelf_title_records_a_manual_sync_run(): void
    {
        $title = $this->title(9);
        $externalId = $this->externalId();
        $this->titleRepository->method('findById')->with(9)->willReturn($title);
        $this->externalIdRepository->method('getOfTarget')->with('title', 9)->willReturn(new Collection([$externalId]));
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($title);
        $this->externalIdRepository->expects($this->once())->method('update')
            ->with($externalId, $this->callback(fn (array $data): bool => $data['sync_status'] === 'failed' && $data['sync_error'] === 'provider down'));
        $this->syncRunRepository->expects($this->once())->method('create')
            ->with($this->callback(fn (array $data): bool => $data['trigger'] === 'manual' && $data['title_id'] === 9 && $data['status'] === 'failed'))
            ->willReturn(new ShelfSyncRun);

        $result = $this->service->syncShelfTitle(['title_id' => 9]);

        $this->assertSame(['status' => 'failed', 'changes' => [], 'errors' => ['tmdb' => 'provider down']], $result);
    }

    public function test_sync_shelf_title_rejects_a_title_without_providers(): void
    {
        $this->titleRepository->method('findById')->willReturn($this->title(9));
        $this->externalIdRepository->method('getOfTarget')->willReturn(new Collection);
        $this->syncRunRepository->expects($this->never())->method('create');

        $this->expectException(ShelfException::class);

        $this->service->syncShelfTitle(['title_id' => 9]);
    }

    public function test_sync_shelf_title_rejects_a_missing_title(): void
    {
        $this->titleRepository->method('findById')->willReturn(null);

        $this->expectException(ShelfException::class);

        $this->service->syncShelfTitle(['title_id' => 9]);
    }

    public function test_set_shelf_primary_provider_switches_the_provider_and_syncs(): void
    {
        $title = $this->title(9);
        $this->titleRepository->method('findById')->willReturn($title);
        $this->externalIdRepository->method('getOfTarget')->willReturn(new Collection([$this->externalId()]));
        $this->titleRepository->expects($this->once())->method('update')->with($title, ['primary_provider' => 'tmdb'])->willReturn(true);
        $this->externalIdRepository->expects($this->once())->method('setPrimary')->with('title', 9, 'tmdb');
        $this->syncRunRepository->method('create')->willReturn(new ShelfSyncRun);

        $result = $this->service->setShelfPrimaryProvider(['title_id' => 9, 'provider' => 'tmdb']);

        $this->assertSame('failed', $result['status']);
    }

    public function test_set_shelf_primary_provider_rejects_a_provider_not_linked_to_the_title(): void
    {
        $this->titleRepository->method('findById')->willReturn($this->title(9));
        $this->externalIdRepository->method('getOfTarget')->willReturn(new Collection([$this->externalId()]));
        $this->titleRepository->expects($this->never())->method('update');

        $this->expectException(ShelfException::class);

        $this->service->setShelfPrimaryProvider(['title_id' => 9, 'provider' => 'anilist']);
    }

    public function test_merge_shelf_titles_moves_everything_into_the_kept_title(): void
    {
        Schema::create('shelf_title_names', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('title_id');
            $table->string('name');
            $table->string('locale')->nullable();
            $table->boolean('is_primary')->default(false);
        });
        $keep = $this->title(9, 'Frieren');
        $merge = $this->title(10, 'Sousou no Frieren');
        $this->titleRepository->method('findById')->willReturnCallback(fn (int|string $id): ShelfTitle => (int) $id === 9 ? $keep : $merge);
        $this->titleRepository->expects($this->once())->method('syncNames')
            ->with($keep, [['name' => 'Sousou no Frieren', 'locale' => null, 'is_primary' => false], ['name' => 'Sōsō no Frieren', 'locale' => null, 'is_primary' => false]]);
        $this->mergeRepository->expects($this->once())->method('mergeGenresAndPlatforms')->with($keep, $merge);
        $this->mergeRepository->expects($this->once())->method('mergeSeasons')->with($keep, $merge);
        $this->externalIdRepository->expects($this->once())->method('moveTarget')->with('title', 10, 9);
        $this->imageRepository->expects($this->once())->method('moveImages')->with('title', 10, 9);
        $this->personRepository->expects($this->once())->method('moveCredits')->with(10, 9);
        $this->recordRepository->expects($this->once())->method('moveUserRecords')->with(10, 9);
        $this->titleRepository->expects($this->once())->method('delete')->with(10)->willReturn(true);

        $this->assertTrue($this->service->mergeShelfTitles(['keep_title_id' => 9, 'merge_title_id' => 10]));
        Event::assertDispatched(MergeShelfTitlesEvent::class, fn (MergeShelfTitlesEvent $event): bool => $event->title === $keep && $event->mergedTitleId === 10);
    }

    public function test_merge_shelf_titles_rejects_merging_a_title_into_itself(): void
    {
        $this->titleRepository->method('findById')->willReturn($this->title(9));
        $this->titleRepository->expects($this->never())->method('delete');

        $this->expectException(ShelfException::class);

        $this->service->mergeShelfTitles(['keep_title_id' => 9, 'merge_title_id' => 9]);
    }

    private function title(int $id, string $name = 'Frieren'): ShelfTitle
    {
        return (new ShelfTitle)->forceFill(['id' => $id, 'name' => $name, 'original_name' => $id === 10 ? 'Sōsō no Frieren' : null, 'type' => 'anime', 'country' => 'JP', 'primary_provider' => 'tmdb']);
    }

    private function externalId(): ShelfExternalId
    {
        return (new ShelfExternalId)->forceFill(['id' => 1, 'target_type' => 'title', 'target_id' => 9, 'provider' => 'tmdb', 'external_type' => 'tv', 'external_id' => '209867']);
    }
}
