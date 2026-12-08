<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Catalog\Contracts\ProvidesPersonCredits;
use PluginPlatform\Shelf\Catalog\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Catalog\Data\ExternalRef;
use PluginPlatform\Shelf\Catalog\Data\TitleData;
use PluginPlatform\Shelf\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfImage;
use PluginPlatform\Shelf\Models\ShelfPerson;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfDiscoverAggregator;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;
use PluginPlatform\Shelf\Services\ShelfPersonService;

class ShelfPersonServiceTest extends BaseTestCase
{
    private ShelfPersonRepositoryInterface&MockObject $personRepository;

    private ShelfExternalIdRepositoryInterface&MockObject $externalIdRepository;

    private ShelfImageServiceInterface&MockObject $imageService;

    private DataAccessManager&MockObject $dataAccessManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->personRepository = $this->createMock(ShelfPersonRepositoryInterface::class);
        $this->externalIdRepository = $this->createMock(ShelfExternalIdRepositoryInterface::class);
        $this->imageService = $this->createMock(ShelfImageServiceInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
        $this->dataAccessManager->method('projectCurrentOutput')->willReturnArgument(0);
        $this->dataAccessManager->method('filterCurrentInput')->willReturnArgument(1);
    }

    public function test_get_shelf_person_by_id_returns_library_titles_and_provider_titles(): void
    {
        $person = $this->person();
        $title = (new ShelfTitle)->forceFill(['id' => 9, 'name' => 'Dune']);
        $credit = (new ShelfCredit)->forceFill(['title_id' => 9, 'person_id' => 4, 'role' => 'actor', 'character_name' => 'Paul']);
        $credit->setRelation('title', $title);
        $this->personRepository->method('findById')->with(4)->willReturn($person);
        $this->personRepository->method('getCreditsOfPerson')->with($person)->willReturn(new Collection([$credit]));
        $this->externalIdRepository->method('getOfTarget')->with('person', 4)->willReturn(new Collection([
            (new ShelfExternalId)->forceFill(['provider' => 'tmdb', 'external_type' => 'person', 'external_id' => '1190668', 'url' => null]),
        ]));
        $this->externalIdRepository->method('findTargetIds')->willReturn([]);
        $this->imageService->method('getImageUrls')->willReturnCallback(
            fn (string $type, array $ids): array => $type === 'person' ? [4 => ['avatar' => 'https://img/avatar.jpg']] : [],
        );
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($person);

        $result = $this->service([$this->creditsProvider([new TitleData(ref: new ExternalRef('tmdb', 'movie', '438631'), name: 'Dune: Part One', type: 'movie')])])
            ->getShelfPersonById(4);

        $this->assertSame('Timothée Chalamet', $result['person']['name']);
        $this->assertSame('https://img/avatar.jpg', $result['person']['avatar_url']);
        $this->assertSame([['provider' => 'tmdb', 'external_type' => 'person', 'external_id' => '1190668', 'url' => null]], $result['person']['external_ids']);
        $this->assertSame(9, $result['titles'][0]['id']);
        $this->assertSame([['role' => 'actor', 'character_name' => 'Paul']], $result['titles'][0]['credits']);
        $this->assertSame(['Dune: Part One'], array_column($result['provider_titles'], 'name'));
    }

    public function test_get_shelf_person_by_id_rejects_a_missing_person(): void
    {
        $this->personRepository->method('findById')->willReturn(null);

        $this->expectException(ShelfException::class);

        $this->service([])->getShelfPersonById(4);
    }

    public function test_edit_shelf_person_locks_the_edited_fields(): void
    {
        $person = $this->person();
        $this->personRepository->method('findById')->willReturn($person);
        $this->personRepository->expects($this->once())->method('update')->with($person, [
            'name' => 'Timothée Hal Chalamet',
            'field_sources' => ['birth_date' => ['source' => 'provider'], 'name' => ['source' => 'manual']],
        ])->willReturn(true);

        $this->assertTrue($this->service([])->editShelfPerson(['id' => 4, 'name' => 'Timothée Hal Chalamet', 'avatar_url' => 'ignored']));
    }

    public function test_edit_shelf_person_rejects_a_missing_id(): void
    {
        $this->personRepository->expects($this->never())->method('update');

        $this->expectException(ShelfException::class);

        $this->service([])->editShelfPerson(['name' => 'x']);
    }

    public function test_upload_shelf_person_image_uploads_an_avatar_and_returns_its_url(): void
    {
        $file = UploadedFile::fake()->image('avatar.jpg');
        $this->personRepository->method('findById')->willReturn($this->person());
        $this->imageService->expects($this->once())->method('uploadImage')->with('person', 4, 'avatar', $file)->willReturn(new ShelfImage);
        $this->imageService->method('getImageUrls')->with('person', [4], ['avatar'])->willReturn([4 => ['avatar' => 'https://img/new.jpg']]);

        $this->assertSame(['url' => 'https://img/new.jpg'], $this->service([])->uploadShelfPersonImage(['person_id' => 4], $file));
    }

    /** @param list<object> $providers */
    private function service(array $providers): ShelfPersonService
    {
        $registry = new ShelfProviderRegistry($providers);
        $seasons = $this->createStub(ShelfSeasonRepositoryInterface::class);
        $seasons->method('getReleaseSummary')->willReturn([]);
        $seasons->method('getSeasonsOfTitles')->willReturn(new Collection);
        $seasons->method('getUnitsOfTitles')->willReturn(new Collection);
        $records = $this->createStub(ShelfRecordRepositoryInterface::class);
        $records->method('getUserTitlesForTitles')->willReturn(new Collection);
        $cardBuilder = new ShelfTitleCardBuilder($this->imageService, $seasons, $records, new ShelfProgressCalculator($seasons, $records));

        return new ShelfPersonService(
            $this->personRepository,
            $this->externalIdRepository,
            $this->imageService,
            $registry,
            $cardBuilder,
            new ShelfDiscoverAggregator($registry, $this->externalIdRepository, $this->createStub(ShelfTitleRepositoryInterface::class), $cardBuilder),
            $this->dataAccessManager,
        );
    }

    /** @param list<TitleData> $titles */
    private function creditsProvider(array $titles): object
    {
        $provider = $this->createStubForIntersectionOfInterfaces([ShelfProviderContract::class, ProvidesPersonCredits::class]);
        $provider->method('name')->willReturn('tmdb');
        $provider->method('isConfigured')->willReturn(true);
        $provider->method('fetchPersonCredits')->willReturn($titles);

        return $provider;
    }

    private function person(): ShelfPerson
    {
        return (new ShelfPerson)->forceFill([
            'id' => 4,
            'name' => 'Timothée Chalamet',
            'original_name' => null,
            'known_for_role' => 'actor',
            'field_sources' => ['birth_date' => ['source' => 'provider']],
        ]);
    }
}
