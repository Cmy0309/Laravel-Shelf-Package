<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Core\Tests\Concerns\AssertsIncludeFilters;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Jobs\CacheShelfImagesJob;
use PluginPlatform\Shelf\Models\ShelfLog;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Models\ShelfUserTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;
use PluginPlatform\Shelf\Services\Internal\ShelfRecordPresenter;
use PluginPlatform\Shelf\Services\Internal\ShelfRecordWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;
use PluginPlatform\Shelf\Services\ShelfRecordService;

class ShelfRecordServiceTest extends BaseTestCase
{
    use AssertsIncludeFilters;

    private ShelfRecordRepositoryInterface&MockObject $recordRepository;

    private ShelfTitleRepositoryInterface&MockObject $titleRepository;

    private ShelfSeasonRepositoryInterface&MockObject $seasonRepository;

    private DataAccessManager&MockObject $dataAccessManager;

    private ShelfRecordService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        $this->actingAs(new GenericUser(['id' => 7]));
        // ShelfProgressCalculator reads $title->seasons()->get(); the title has no stored season here.
        Schema::create('shelf_seasons', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('title_id');
            $table->integer('season_no')->default(1);
            $table->integer('sort')->default(1);
            $table->string('release_status')->nullable();
            $table->integer('released_up_to')->default(0);
            $table->integer('unit_count')->nullable();
        });

        $this->recordRepository = $this->createMock(ShelfRecordRepositoryInterface::class);
        $this->titleRepository = $this->createMock(ShelfTitleRepositoryInterface::class);
        $this->seasonRepository = $this->createMock(ShelfSeasonRepositoryInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
        $this->dataAccessManager->method('filterCurrentMetadataColumns')->willReturnArgument(0);
        $settings = $this->createStub(SettingContract::class);
        $settings->method('getSettingValueByKey')->willReturnArgument(1);
        $enumParserService = $this->createStub(EnumParserService::class);
        $enumParserService->method('getEnumDictList')->willReturn(['value' => [['label' => 'Interested', 'value' => 'interested']]]);
        $dictionaryService = $this->createStub(DictionaryContract::class);
        $dictionaryService->method('getDictionaryOptions')->willReturn(null);

        // The card and the record panel of the result read their own repositories.
        $cardSeasons = $this->createStub(ShelfSeasonRepositoryInterface::class);
        $cardSeasons->method('getReleaseSummary')->willReturn([]);
        $cardSeasons->method('getSeasonsOfTitles')->willReturn(new Collection);
        $cardSeasons->method('getUnitsOfTitles')->willReturn(new Collection);
        $cardRecords = $this->createStub(ShelfRecordRepositoryInterface::class);
        $cardRecords->method('getUserTitlesForTitles')->willReturn(new Collection);
        $images = $this->createStub(ShelfImageServiceInterface::class);
        $images->method('getImageUrls')->willReturn([]);
        $cardCalculator = new ShelfProgressCalculator($cardSeasons, $cardRecords);
        $progressCalculator = new ShelfProgressCalculator($this->seasonRepository, $this->recordRepository);

        $this->service = new ShelfRecordService(
            $this->recordRepository,
            $this->titleRepository,
            $this->seasonRepository,
            new ShelfTitleCardBuilder($images, $cardSeasons, $cardRecords, $cardCalculator),
            new ShelfRecordPresenter($cardRecords, $cardCalculator),
            $progressCalculator,
            new ShelfRecordWriter($this->recordRepository, $progressCalculator, $settings),
            $this->dataAccessManager,
            $settings,
            $enumParserService,
            $dictionaryService,
        );
    }

    public function test_get_shelf_record_list_shows_the_next_unit_of_a_title_in_progress(): void
    {
        $run = $this->shelfRun();
        $record = $this->record('in_progress', $run);
        $record->setRelation('title', $this->title());
        $orphan = $this->record('interested');
        $orphan->setRelation('title', null);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->dataAccessManager->method('projectCurrentOutput')->willReturnArgument(0);
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentRowAbilities')->with($record)->willReturn(['can_edit' => true]);
        $this->recordRepository->expects($this->once())->method('getShelfRecordList')
            ->with(7, 1, 10, ['status' => 'in_progress', 'is_favorite' => 1], [])
            ->willReturn(new LengthAwarePaginator([$record, $orphan], 2, 10, 1));
        $this->stubUnits([$this->unit(51), $this->unit(52)], [51]);
        $this->seasonRepository->method('findUnitById')->with(52)->willReturn($this->unit(52));

        $result = $this->service->getShelfRecordList(['filters' => ['status' => 'in_progress', 'is_favorite' => 1]]);

        $this->assertSame(2, $result['total']);
        $this->assertCount(1, $result['titles'], 'a record whose title is gone is skipped');
        $this->assertSame(9, $result['titles'][0]['id']);
        $this->assertSame(52, $result['titles'][0]['next_unit']['id']);
        $this->assertSame(['can_edit' => true], $result['titles'][0]['abilities']);
    }

    public function test_get_shelf_record_filterable_list_has_the_filter_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(
            ['status', 'rating', 'title.name', 'title.original_name', 'is_favorite', 'title.type', 'title.country', 'title.release_status', 'title.year', 'title.first_release_date', 'created_at', 'updated_at'],
            array_column($this->service->getShelfRecordFilterableList(), 'value'),
        );
    }

    public function test_get_shelf_record_filterable_list_searches_the_title_names(): void
    {
        $search = array_column(array_filter($this->service->getShelfRecordFilterableList(), fn (array $filter): bool => $filter['search'] ?? false), 'value');

        $this->assertSame(['title.name', 'title.original_name'], $search);
    }

    public function test_get_shelf_record_frontend_config_uses_no_row(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentFrontendConfig')->with(null)->willReturn(['fields' => []]);

        $this->assertSame(['fields' => []], $this->service->getShelfRecordFrontendConfig());
    }

    public function test_the_include_filters_of_the_shelf_record_list_split_the_rows(): void
    {
        foreach (['000001_create_shelf_titles_table', '000014_create_shelf_user_titles_table'] as $migration) {
            (require dirname(__DIR__, 3)."/database/migrations/2026_12_06_{$migration}.php")->up();
        }
        foreach ([['interested', 'anime', 'jp', true], ['in_progress', 'drama', 'kr', false], ['completed', 'movie', null, false]] as $i => [$status, $type, $country, $favorite]) {
            ShelfTitle::query()->insert(['id' => $i + 1, 'type' => $type, 'name' => "Title {$i}", 'country' => $country]);
            ShelfUserTitle::query()->insert(['user_id' => 7, 'title_id' => $i + 1, 'status' => $status, 'is_favorite' => $favorite]);
        }

        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->assertIncludeFiltersSplitTheRows(ShelfUserTitle::class, $this->service->getShelfRecordFilterableList());
    }

    public function test_get_shelf_record_sortable_list_has_the_sort_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['rating', 'created_at', 'updated_at'], array_column($this->service->getShelfRecordSortableList(), 'value'));
    }

    public function test_get_shelf_home_summary_returns_counts_continue_watching_and_updates(): void
    {
        $record = $this->record('in_progress');
        $record->setRelation('title', $this->title());
        $released = $this->unit(51, now()->subHour()->toDateTimeString());
        $released->setRelation('title', $this->title());
        $this->recordRepository->method('getUserTitlesByStatus')->with(7, ['in_progress'], 20)->willReturn(new Collection([$record]));
        $this->recordRepository->method('countUserTitlesByStatus')->with(7)->willReturn(['in_progress' => 1]);
        $this->recordRepository->method('getTitleIdsOfUser')->with(7, ['interested', 'waiting', 'in_progress'])->willReturn([9]);
        $this->seasonRepository->method('getUnitsReleasedBetween')->willReturn(new Collection([$released]));

        $result = $this->service->getShelfHomeSummary();

        $this->assertSame(['in_progress' => 1], $result['counts']);
        $this->assertSame(9, $result['continue'][0]['id']);
        $this->assertNull($result['continue'][0]['progress'], 'a title without a run has no progress');
        $this->assertSame(51, $result['updates'][0]['id']);
        $this->assertTrue($result['updates'][0]['released']);
        $this->assertSame(9, $result['updates'][0]['title']['id']);
        $this->assertTrue($result['infinite_scroll'], 'infinite scroll defaults to on');
    }

    public function test_save_shelf_user_title_drops_the_current_run_with_the_title(): void
    {
        $run = $this->shelfRun();
        $record = $this->record('in_progress', $run);
        $this->titleRepository->method('findById')->with(9)->willReturn($this->title());
        $this->recordRepository->method('findUserTitleForUpdate')->with(7, 9)->willReturn($record);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($record);
        $this->recordRepository->expects($this->once())->method('updateRun')->with($run, ['status' => 'dropped'])->willReturn(true);
        $this->recordRepository->expects($this->once())->method('updateUserTitle')->with($record, ['status' => 'dropped', 'rating' => 6])->willReturn(true);

        $result = $this->service->saveShelfUserTitle(['title_id' => 9, 'status' => 'dropped', 'rating' => 6, 'user_id' => 99]);

        $this->assertSame(['card', 'record'], array_keys($result));
        $this->assertSame(9, $result['card']['id']);
    }

    public function test_save_shelf_user_title_creates_the_record_of_a_new_title(): void
    {
        $record = $this->record('interested');
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->recordRepository->method('findUserTitleForUpdate')->willReturn(null);
        $this->recordRepository->expects($this->once())->method('createUserTitle')->with(['user_id' => 7, 'title_id' => 9, 'status' => 'waiting'])->willReturn($record);
        $this->recordRepository->expects($this->once())->method('updateUserTitle')->with($record, ['status' => 'waiting'])->willReturn(true);

        $this->service->saveShelfUserTitle(['title_id' => 9, 'status' => 'waiting']);

        Bus::assertDispatched(CacheShelfImagesJob::class);
    }

    public function test_save_shelf_user_title_rejects_a_missing_title(): void
    {
        $this->titleRepository->method('findById')->willReturn(null);

        $this->expectException(ShelfException::class);

        $this->service->saveShelfUserTitle(['title_id' => 9, 'status' => 'waiting']);
    }

    public function test_remove_shelf_user_title_deletes_the_users_record(): void
    {
        $record = $this->record('interested');
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->recordRepository->method('findUserTitle')->with(7, 9)->willReturn($record);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($record);
        $this->recordRepository->expects($this->once())->method('deleteUserTitle')->with(3)->willReturn(true);

        $this->assertTrue($this->service->removeShelfUserTitle(['title_id' => 9]));
    }

    public function test_remove_shelf_user_title_rejects_a_title_not_on_the_shelf(): void
    {
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->recordRepository->method('findUserTitle')->willReturn(null);
        $this->recordRepository->expects($this->never())->method('deleteUserTitle');

        $this->expectException(ShelfException::class);

        $this->service->removeShelfUserTitle(['title_id' => 9]);
    }

    public function test_mark_shelf_title_watched_completes_every_unit_in_a_new_run(): void
    {
        $record = $this->record('interested');
        $run = $this->shelfRun(['status' => 'in_progress']);
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->recordRepository->method('findUserTitleForUpdate')->willReturn($record);
        $this->recordRepository->method('nextRunNo')->willReturn(1);
        $this->recordRepository->expects($this->once())->method('createRun')->willReturn($run);
        $this->stubUnits([$this->unit(51), $this->unit(52)], [51, 52]);
        $this->recordRepository->expects($this->once())->method('completeUnits')->with($run, [51, 52]);
        $this->recordRepository->expects($this->once())->method('updateRun')
            ->with($run, ['status' => 'completed', 'progress_count' => 2, 'last_unit_id' => 52])->willReturn(true);
        $userTitleWrites = [];
        $this->recordRepository->method('updateUserTitle')->willReturnCallback(function (ShelfUserTitle $updated, array $data) use (&$userTitleWrites): bool {
            $userTitleWrites[] = $data;

            return true;
        });

        $this->service->markShelfTitleWatched(['title_id' => 9]);

        $this->assertSame(['status' => 'completed', 'current_run_id' => 30], end($userTitleWrites));
    }

    public function test_plus_one_shelf_run_logs_the_next_unit(): void
    {
        $run = $this->shelfRun();
        $record = $this->record('in_progress', $run);
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->recordRepository->method('findUserTitleForUpdate')->willReturn($record);
        $this->stubUnits([$this->unit(51), $this->unit(52)], [51]);
        $this->seasonRepository->method('findUnitById')->with(52)->willReturn($this->unit(52));
        $this->recordRepository->expects($this->once())->method('upsertLog')->with($run, 52, ['is_completed' => true])->willReturn(new ShelfLog);
        $runWrites = [];
        $this->recordRepository->method('updateRun')->willReturnCallback(function (ShelfRun $updated, array $data) use (&$runWrites): bool {
            $runWrites[] = $data;

            return true;
        });

        $result = $this->service->plusOneShelfRun(['title_id' => 9]);

        $this->assertSame(52, $result['unit']['id']);
        $this->assertFalse($result['unreleased'], 'a unit whose release time passed is released');
        $this->assertSame(['last_unit_id' => 52], $runWrites[0]);
    }

    public function test_plus_one_shelf_run_does_nothing_when_every_unit_is_watched(): void
    {
        $run = $this->shelfRun();
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->recordRepository->method('findUserTitleForUpdate')->willReturn($this->record('in_progress', $run));
        $this->stubUnits([$this->unit(51)], [51]);
        $this->recordRepository->expects($this->never())->method('upsertLog');

        $result = $this->service->plusOneShelfRun(['title_id' => 9]);

        $this->assertNull($result['unit']);
        $this->assertFalse($result['unreleased']);
    }

    public function test_start_shelf_run_creates_a_run_of_a_season(): void
    {
        $record = $this->record('completed');
        $run = $this->shelfRun(['id' => 31, 'season_id' => 5]);
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->seasonRepository->method('findSeasonById')->with(5)->willReturn((new ShelfSeason)->forceFill(['id' => 5, 'title_id' => 9]));
        $this->recordRepository->method('findUserTitleForUpdate')->willReturn($record);
        $this->recordRepository->method('nextRunNo')->with($record)->willReturn(2);
        $this->recordRepository->expects($this->once())->method('createRun')
            ->with(['user_title_id' => 3, 'user_id' => 7, 'title_id' => 9, 'season_id' => 5, 'run_no' => 2, 'status' => 'in_progress', 'platform' => 'netflix'])
            ->willReturn($run);
        $userTitleWrites = [];
        $this->recordRepository->method('updateUserTitle')->willReturnCallback(function (ShelfUserTitle $updated, array $data) use (&$userTitleWrites): bool {
            $userTitleWrites[] = $data;

            return true;
        });

        $result = $this->service->startShelfRun(['title_id' => 9, 'season_id' => 5, 'platform' => 'netflix']);

        $this->assertSame(31, $result['run_id']);
        $this->assertSame(['status' => 'in_progress', 'current_run_id' => 31], end($userTitleWrites));
    }

    public function test_start_shelf_run_rejects_a_season_of_another_title(): void
    {
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->seasonRepository->method('findSeasonById')->willReturn((new ShelfSeason)->forceFill(['id' => 5, 'title_id' => 99]));
        $this->recordRepository->expects($this->never())->method('createRun');

        $this->expectException(ShelfException::class);

        $this->service->startShelfRun(['title_id' => 9, 'season_id' => 5]);
    }

    public function test_set_shelf_current_run_follows_the_run_status(): void
    {
        $run = $this->shelfRun(['status' => 'completed']);
        $record = $this->record('in_progress');
        $this->findRun($run, $record);
        $this->recordRepository->expects($this->once())->method('updateUserTitle')->with($record, ['current_run_id' => 30, 'status' => 'completed'])->willReturn(true);

        $this->assertSame(9, $this->service->setShelfCurrentRun(['run_id' => 30])['card']['id']);
    }

    public function test_set_shelf_current_run_rejects_the_run_of_another_user(): void
    {
        $this->recordRepository->method('findRunById')->willReturn($this->shelfRun(['user_id' => 8]));
        $this->recordRepository->expects($this->never())->method('updateUserTitle');

        $this->expectException(ShelfException::class);

        $this->service->setShelfCurrentRun(['run_id' => 30]);
    }

    public function test_update_shelf_run_updates_the_shelf_status_of_the_current_run(): void
    {
        $run = $this->shelfRun();
        $record = $this->record('in_progress', $run);
        $this->findRun($run, $record);
        $this->recordRepository->expects($this->once())->method('updateRun')->with($run, ['status' => 'dropped', 'note' => 'boring'])->willReturn(true);
        $this->recordRepository->expects($this->once())->method('updateUserTitle')->with($record, ['status' => 'dropped'])->willReturn(true);

        $this->service->updateShelfRun(['run_id' => 30, 'status' => 'dropped', 'note' => 'boring', 'user_id' => 99]);
    }

    public function test_delete_shelf_run_moves_the_current_run_to_the_latest_one(): void
    {
        $run = $this->shelfRun();
        $record = $this->record('in_progress', $run);
        $this->findRun($run, $record);
        $this->recordRepository->expects($this->once())->method('deleteRun')->with(30)->willReturn(true);
        $this->recordRepository->method('getRuns')->with($record)->willReturn(new Collection([$this->shelfRun(['id' => 29])]));
        $this->recordRepository->expects($this->once())->method('updateUserTitle')->with($record, ['current_run_id' => 29])->willReturn(true);

        $this->service->deleteShelfRun(['run_id' => 30]);
    }

    public function test_toggle_shelf_unit_removes_the_log_of_an_unwatched_unit(): void
    {
        $run = $this->shelfRun();
        $record = $this->record('in_progress', $run);
        $this->findRun($run, $record);
        $this->seasonRepository->method('findUnitById')->with(51)->willReturn($this->unit(51));
        $this->stubUnits([$this->unit(51)], []);
        $this->recordRepository->expects($this->once())->method('deleteLog')->with($run, 51);
        $this->recordRepository->expects($this->never())->method('upsertLog');

        $result = $this->service->toggleShelfUnit(['run_id' => 30, 'unit_id' => 51, 'is_completed' => false]);

        $this->assertFalse($result['unreleased']);
    }

    public function test_toggle_shelf_unit_rejects_a_unit_outside_the_run_season(): void
    {
        $run = $this->shelfRun(['season_id' => 6]);
        $this->findRun($run, $this->record('in_progress', $run));
        $this->seasonRepository->method('findUnitById')->willReturn($this->unit(51));
        $this->recordRepository->expects($this->never())->method('upsertLog');

        $this->expectException(ShelfException::class);

        $this->service->toggleShelfUnit(['run_id' => 30, 'unit_id' => 51]);
    }

    public function test_mark_shelf_units_up_to_completes_the_counted_units_before_the_unit(): void
    {
        $run = $this->shelfRun();
        $record = $this->record('in_progress', $run);
        $this->findRun($run, $record);
        $special = $this->unit(52);
        $special->counts_toward_progress = false;
        $this->stubUnits([$this->unit(51), $special, $this->unit(53), $this->unit(54)], [51, 53]);
        $this->seasonRepository->method('findUnitById')->with(53)->willReturn($this->unit(53));
        $this->recordRepository->expects($this->once())->method('completeUnits')->with($run, [51, 53]);

        $result = $this->service->markShelfUnitsUpTo(['run_id' => 30, 'unit_id' => 53]);

        $this->assertFalse($result['unreleased']);
    }

    public function test_save_shelf_unit_position_completes_a_unit_near_its_end(): void
    {
        $run = $this->shelfRun();
        $record = $this->record('in_progress', $run);
        $this->findRun($run, $record);
        $unit = $this->unit(51);
        $unit->length_value = 1440;
        $unit->length_unit = 'second';
        $this->seasonRepository->method('findUnitById')->willReturn($unit);
        $this->stubUnits([$unit], [51]);
        $this->recordRepository->expects($this->once())->method('upsertLog')
            ->with($run, 51, ['is_completed' => true, 'position_value' => 1400, 'position_unit' => 'second', 'length_value' => 1440])
            ->willReturn(new ShelfLog);

        $this->assertTrue($this->service->saveShelfUnitPosition(['run_id' => 30, 'unit_id' => 51, 'position_value' => 1400])['is_completed']);
    }

    public function test_save_shelf_unit_position_keeps_a_unit_in_progress_below_the_percent(): void
    {
        $run = $this->shelfRun();
        $this->findRun($run, $this->record('in_progress', $run));
        $this->seasonRepository->method('findUnitById')->willReturn($this->unit(51));
        $this->stubUnits([$this->unit(51)], []);
        $this->recordRepository->expects($this->once())->method('upsertLog')
            ->with($run, 51, ['is_completed' => false, 'position_value' => 50, 'position_unit' => 'percent', 'length_value' => 100])
            ->willReturn(new ShelfLog);

        $this->assertFalse($this->service->saveShelfUnitPosition(['run_id' => 30, 'unit_id' => 51, 'position_value' => 50, 'position_unit' => 'percent'])['is_completed']);
    }

    /**
     * Units of the title (grid order) and the unit ids the run has watched.
     *
     * @param  list<ShelfUnit>  $units
     * @param  list<int>  $watched
     */
    private function stubUnits(array $units, array $watched): void
    {
        $this->seasonRepository->method('getTitleUnits')->willReturn(new Collection($units));
        $logs = new Collection;
        foreach ($watched as $unitId) {
            $logs->put($unitId, (new ShelfLog)->forceFill(['unit_id' => $unitId, 'is_completed' => true]));
        }
        $this->recordRepository->method('getRunLogs')->willReturn($logs);
    }

    private function findRun(ShelfRun $run, ShelfUserTitle $record): void
    {
        $this->recordRepository->method('findRunById')->with(30)->willReturn($run);
        $this->recordRepository->method('findUserTitleById')->with(3)->willReturn($record);
        $this->titleRepository->method('findById')->with(9)->willReturn($this->title());
    }

    private function title(): ShelfTitle
    {
        return (new ShelfTitle)->forceFill(['id' => 9, 'name' => 'Frieren', 'type' => 'anime', 'release_status' => 'ongoing', 'length_value' => null, 'length_unit' => null]);
    }

    private function record(string $status, ?ShelfRun $run = null): ShelfUserTitle
    {
        $record = (new ShelfUserTitle)->forceFill(['id' => 3, 'user_id' => 7, 'title_id' => 9, 'status' => $status, 'current_run_id' => $run?->id]);
        $record->setRelation('currentRun', $run);
        // ShelfProgressCalculator::refresh() touches an unchanged record; nothing is stored in this unit test.
        $record->timestamps = false;

        return $record;
    }

    private function shelfRun(array $attributes = []): ShelfRun
    {
        return (new ShelfRun)->forceFill(['id' => 30, 'user_title_id' => 3, 'user_id' => 7, 'title_id' => 9, 'season_id' => null, 'run_no' => 1, 'status' => 'in_progress', ...$attributes]);
    }

    private function unit(int $id, ?string $releaseAt = '2024-01-01 00:00:00'): ShelfUnit
    {
        $unit = (new ShelfUnit)->forceFill([
            'id' => $id,
            'title_id' => 9,
            'season_id' => 5,
            'unit_no' => $id - 50,
            'label' => null,
            'name' => null,
            'counts_toward_progress' => true,
            'release_at' => $releaseAt,
            'length_value' => null,
            'length_unit' => null,
        ]);
        $unit->setRelation('season', null);

        return $unit;
    }
}
