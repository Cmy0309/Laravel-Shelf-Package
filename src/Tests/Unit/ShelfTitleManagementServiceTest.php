<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Mechanisms\Html\Services\HtmlSanitizer;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Core\Tests\Concerns\AssertsIncludeFilters;
use PluginPlatform\Shelf\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Events\Shelf\CreateShelfTitleEvent;
use PluginPlatform\Shelf\Events\Shelf\DeleteShelfTitleEvent;
use PluginPlatform\Shelf\Events\Shelf\EditShelfTitleEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfImage;
use PluginPlatform\Shelf\Models\ShelfPerson;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfTitleGenre;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;
use PluginPlatform\Shelf\Services\Internal\ShelfRecordPresenter;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;
use PluginPlatform\Shelf\Services\ShelfTitleManagementService;

class ShelfTitleManagementServiceTest extends BaseTestCase
{
    use AssertsIncludeFilters;

    private ShelfTitleRepositoryInterface&MockObject $titleRepository;

    private ShelfSeasonRepositoryInterface&MockObject $seasonRepository;

    private ShelfImageServiceInterface&MockObject $imageService;

    private DataAccessManager&MockObject $dataAccessManager;

    private ShelfTitleManagementService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake();

        $this->titleRepository = $this->createMock(ShelfTitleRepositoryInterface::class);
        $this->seasonRepository = $this->createMock(ShelfSeasonRepositoryInterface::class);
        $this->imageService = $this->createMock(ShelfImageServiceInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
        $this->dataAccessManager->method('projectCurrentOutput')->willReturnArgument(0);
        $this->dataAccessManager->method('filterCurrentInput')->willReturnArgument(1);
        $this->dataAccessManager->method('filterCurrentMetadataColumns')->willReturnArgument(0);
        $enumParserService = $this->createStub(EnumParserService::class);
        $enumParserService->method('getEnumDictList')->willReturn(['value' => [['label' => 'Video', 'value' => 'video']]]);
        $dictionaryService = $this->createStub(DictionaryContract::class);
        $dictionaryService->method('getDictionaryOptions')->willReturnCallback(
            fn (string $key, array $context = []): ?array => match ($key) {
                'shelf_genre' => [['label' => 'Drama', 'value' => 'drama']],
                'shelf_title_type' => [['label' => 'Anime', 'value' => 'anime', 'conditions' => ['category' => 'video']]],
                default => null,
            },
        );
        $provider = $this->createStub(ShelfProviderContract::class);
        $provider->method('name')->willReturn('tmdb');
        $provider->method('label')->willReturn('TMDB');
        $provider->method('isConfigured')->willReturn(true);
        $provider->method('attribution')->willReturn(['text' => 'Data by TMDB']);

        $cardSeasons = $this->createStub(ShelfSeasonRepositoryInterface::class);
        $cardSeasons->method('getReleaseSummary')->willReturn([]);
        $cardSeasons->method('getSeasonsOfTitles')->willReturn(new Collection);
        $cardSeasons->method('getUnitsOfTitles')->willReturn(new Collection);
        $records = $this->createStub(ShelfRecordRepositoryInterface::class);
        $records->method('getUserTitlesForTitles')->willReturn(new Collection);
        $progressCalculator = new ShelfProgressCalculator($cardSeasons, $records);

        $this->service = new ShelfTitleManagementService(
            $this->titleRepository,
            $this->imageService,
            new ShelfProviderRegistry([$provider]),
            new ShelfTitleCardBuilder($this->imageService, $cardSeasons, $records, $progressCalculator),
            new ShelfRecordPresenter($records, $progressCalculator),
            $progressCalculator,
            new ShelfSeasonWriter($this->seasonRepository),
            $this->dataAccessManager,
            $enumParserService,
            $dictionaryService,
            new HtmlSanitizer,
        );
    }

    public function test_get_shelf_title_list_returns_cards_with_abilities(): void
    {
        $title = $this->title();
        $title->setRelation('genres', new Collection([(new ShelfTitleGenre)->forceFill(['genre' => 'drama'])]));
        $this->imageService->method('getImageUrls')->willReturn([]);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->dataAccessManager->method('resolveCurrentRowAbilities')->with($title)->willReturn(['can_edit' => true]);
        $this->titleRepository->expects($this->once())->method('getShelfTitleList')->with(1, 10, ['name' => 'fri'], [])
            ->willReturn(new LengthAwarePaginator([$title], 1, 10, 1));

        $result = $this->service->getShelfTitleList(['filters' => ['name' => 'fri']]);

        $this->assertSame(1, $result['total']);
        $this->assertSame('Frieren', $result['titles'][0]['name']);
        $this->assertSame(['drama'], $result['titles'][0]['genres']);
        $this->assertSame(['can_edit' => true], $result['titles'][0]['abilities']);
    }

    public function test_get_shelf_title_filterable_list_has_the_filter_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(
            ['name', 'original_name', 'type', 'release_status', 'country', 'year', 'primary_provider', 'first_release_date', 'updated_at'],
            array_column($this->service->getShelfTitleFilterableList(), 'value'),
        );
    }

    public function test_get_shelf_title_filterable_list_searches_the_names(): void
    {
        $search = array_column(array_filter($this->service->getShelfTitleFilterableList(), fn (array $filter): bool => $filter['search'] ?? false), 'value');

        $this->assertSame(['name', 'original_name'], $search);
    }

    public function test_the_include_filters_of_the_shelf_title_list_split_the_rows(): void
    {
        (require dirname(__DIR__, 3).'/database/migrations/2026_12_06_000001_create_shelf_titles_table.php')->up();
        foreach ([['anime', 'jp', 'ongoing'], ['drama', 'kr', 'ended'], ['movie', null, 'upcoming']] as $i => [$type, $country, $releaseStatus]) {
            ShelfTitle::query()->insert(['type' => $type, 'name' => "Title {$i}", 'country' => $country, 'release_status' => $releaseStatus]);
        }

        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->assertIncludeFiltersSplitTheRows(ShelfTitle::class, $this->service->getShelfTitleFilterableList());
    }

    public function test_get_shelf_title_sortable_list_has_the_sort_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['name', 'year', 'first_release_date', 'updated_at'], array_column($this->service->getShelfTitleSortableList(), 'value'));
    }

    public function test_get_shelf_title_frontend_config_resolves_the_row_when_an_id_is_given(): void
    {
        $title = $this->title();
        $this->titleRepository->method('findById')->with(9)->willReturn($title);
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentFrontendConfig')->with($title)->willReturn(['fields' => ['name']]);

        $this->assertSame(['fields' => ['name']], $this->service->getShelfTitleFrontendConfig(9));
    }

    public function test_get_shelf_title_frontend_config_without_id_uses_no_row(): void
    {
        $this->titleRepository->expects($this->never())->method('findById');
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentFrontendConfig')->with(null)->willReturn([]);

        $this->assertSame([], $this->service->getShelfTitleFrontendConfig());
    }

    public function test_get_shelf_title_options_lists_enums_and_dictionaries(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $result = $this->service->getShelfTitleOptions();

        $this->assertSame(
            ['category', 'release_status', 'user_title_status', 'run_status', 'measure_unit', 'image_kind', 'type', 'unit_kind', 'unit_variant', 'genre', 'country', 'language', 'platform', 'credit_role'],
            array_keys($result),
        );
        $this->assertSame([['label' => 'Drama', 'value' => 'drama']], $result['genre']);
        $this->assertNull($result['country'], 'a missing dictionary passes through as null');
        $this->assertSame([['label' => 'Anime', 'value' => 'anime', 'conditions' => ['category' => 'video']]], $result['type']);
        $this->assertSame([['label' => 'Video', 'value' => 'video']], $result['unit_kind']);
        $this->assertSame([['label' => 'Video', 'value' => 'video']], $result['unit_variant']);
    }

    public function test_get_shelf_title_by_id_returns_the_detail_page(): void
    {
        $title = $this->title(['release_status' => 'completed']);
        $season = (new ShelfSeason)->forceFill(['id' => 5, 'title_id' => 9, 'season_no' => 1, 'released_up_to' => 0, 'release_status' => 'completed']);
        $season->setRelation('units', new Collection([(new ShelfUnit)->forceFill(['id' => 51, 'season_id' => 5, 'unit_no' => 1, 'release_at' => null])]));
        $credit = (new ShelfCredit)->forceFill(['id' => 2, 'person_id' => 4, 'role' => 'director']);
        $credit->setRelation('person', (new ShelfPerson)->forceFill(['id' => 4, 'name' => 'Keiichirō Saitō']));
        $externalId = (new ShelfExternalId)->forceFill(['id' => 1, 'provider' => 'tmdb', 'external_type' => 'tv', 'external_id' => '209867', 'rating' => 8.9, 'rating_count' => 500]);
        $title->setRelation('seasons', new Collection([$season]));
        $title->setRelation('credits', new Collection([$credit]));
        $title->setRelation('externalIds', new Collection([$externalId]));
        $title->setRelation('genres', new Collection);
        $title->setRelation('platforms', new Collection);
        $title->setRelation('names', new Collection);
        $this->titleRepository->method('findById')->with(9)->willReturn($title);
        $this->titleRepository->method('findDetailById')->with(9)->willReturn($title);
        $this->imageService->method('getImageUrls')->willReturnCallback(
            fn (string $type, array $ids, ?array $kinds = null): array => $type === 'person' ? [4 => ['avatar' => 'https://img/a.jpg']] : [9 => ['backdrop' => 'https://img/b.jpg']],
        );
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($title);

        $result = $this->service->getShelfTitleById(9);

        $this->assertSame('Frieren', $result['title']['name']);
        $this->assertSame('https://img/b.jpg', $result['title']['banner_url']);
        $this->assertTrue($result['seasons'][0]['units'][0]['released'], 'every unit of a completed title is released');
        $this->assertSame('https://img/a.jpg', $result['credits'][0]['avatar_url']);
        $this->assertSame('TMDB', $result['external_ids'][0]['provider_label']);
        $this->assertSame(8.9, $result['ratings'][0]['rating']);
        $this->assertSame([['provider' => 'tmdb', 'text' => 'Data by TMDB']], $result['attributions']);
        $this->assertNull($result['record'], 'a guest has no record');
    }

    public function test_get_shelf_title_by_id_rejects_a_missing_title(): void
    {
        $this->titleRepository->method('findById')->willReturn(null);

        $this->expectException(ShelfException::class);

        $this->service->getShelfTitleById(9);
    }

    public function test_create_shelf_title_creates_one_season_with_one_unit_for_a_movie(): void
    {
        $title = $this->title(['type' => 'movie', 'total_seasons' => null]);
        $this->titleRepository->expects($this->once())->method('create')
            ->with($this->callback(fn (array $data): bool => $data['name'] === 'Frieren' && $data['category'] === 'video' && $data['year'] === 2023 && $data['summary'] === 'Bold text' && !isset($data['poster'])))
            ->willReturn($title);
        $this->titleRepository->expects($this->once())->method('syncGenres')->with($title, ['drama']);
        $this->seasonRepository->expects($this->once())->method('createSeason')
            ->with($this->callback(fn (array $data): bool => $data['season_no'] === 1 && $data['unit_count'] === 1))
            ->willReturn((new ShelfSeason)->forceFill(['id' => 5, 'title_id' => 9]));
        $this->seasonRepository->method('maxUnitSort')->willReturn(0);
        $this->seasonRepository->expects($this->once())->method('createUnit')->willReturn(new ShelfUnit);
        $this->titleRepository->expects($this->once())->method('update')->with($title, ['total_seasons' => 1])->willReturn(true);

        $result = $this->service->createShelfTitle([
            'name' => 'Frieren',
            'type' => 'movie',
            'first_release_date' => '2023-09-29',
            'summary' => '<b>Bold</b> text',
            'poster' => 'not a field',
            'genres' => ['drama'],
        ]);

        $this->assertSame($title, $result);
        Event::assertDispatched(CreateShelfTitleEvent::class);
    }

    public function test_edit_shelf_title_locks_changed_fields_and_unlocks_requested_ones(): void
    {
        $title = $this->title(['field_sources' => ['summary' => ['source' => 'manual'], 'year' => ['source' => 'tmdb']]]);
        $this->titleRepository->method('findById')->willReturn($title);
        $this->titleRepository->method('findByIdForUpdate')->with(9)->willReturn($title);
        $this->titleRepository->expects($this->once())->method('syncGenres')->with($title, ['drama']);
        $this->titleRepository->expects($this->never())->method('syncPlatforms');
        $this->titleRepository->expects($this->once())->method('update')->with($title, [
            'name' => 'Frieren: Beyond Journey’s End',
            'year' => 2023,
            'field_sources' => [
                'year' => ['source' => 'tmdb'],
                'name' => ['source' => 'manual'],
                'genres' => ['source' => 'manual'],
            ],
        ])->willReturn(true);

        $this->assertTrue($this->service->editShelfTitle([
            'id' => 9,
            'name' => 'Frieren: Beyond Journey’s End',
            'year' => 2023,
            'genres' => ['drama'],
            'unlock_fields' => ['summary'],
        ]));
        Event::assertDispatched(EditShelfTitleEvent::class);
    }

    public function test_edit_shelf_title_rejects_a_missing_title(): void
    {
        $this->titleRepository->method('findById')->willReturn(null);
        $this->titleRepository->expects($this->never())->method('update');

        $this->expectException(ShelfException::class);

        $this->service->editShelfTitle(['id' => 9, 'name' => 'x']);
    }

    public function test_delete_shelf_title_deletes_and_dispatches_the_event(): void
    {
        $title = $this->title();
        $this->titleRepository->method('findById')->willReturn($title);
        $this->titleRepository->expects($this->once())->method('delete')->with(9)->willReturn(true);

        $this->assertTrue($this->service->deleteShelfTitle(9));
        Event::assertDispatched(DeleteShelfTitleEvent::class);
    }

    public function test_delete_shelf_title_rejects_a_missing_id(): void
    {
        $this->titleRepository->expects($this->never())->method('delete');

        $this->expectException(ShelfException::class);

        $this->service->deleteShelfTitle(null);
    }

    public function test_upload_shelf_title_image_uploads_and_returns_the_new_url(): void
    {
        $file = UploadedFile::fake()->image('banner.jpg');
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->imageService->expects($this->once())->method('uploadImage')->with('title', 9, 'banner', $file)
            ->willReturn((new ShelfImage)->forceFill(['id' => 12, 'kind' => 'banner']));
        $this->imageService->method('getImageUrls')->with('title', [9], ['banner'])->willReturn([9 => ['banner' => 'https://img/banner.jpg']]);

        $this->assertSame(
            ['id' => 12, 'kind' => 'banner', 'url' => 'https://img/banner.jpg'],
            $this->service->uploadShelfTitleImage(['title_id' => 9, 'kind' => 'banner'], $file),
        );
    }

    private function title(array $attributes = []): ShelfTitle
    {
        return (new ShelfTitle)->forceFill([
            'id' => 9,
            'name' => 'Frieren',
            'category' => 'video',
            'type' => 'anime',
            'year' => 2023,
            'release_status' => 'ongoing',
            'field_sources' => [],
            ...$attributes,
        ]);
    }
}
