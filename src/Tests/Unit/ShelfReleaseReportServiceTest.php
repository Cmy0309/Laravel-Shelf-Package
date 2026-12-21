<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Auth\GenericUser;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Core\Tests\Concerns\AssertsIncludeFilters;
use PluginPlatform\Shelf\Events\Shelf\HandleShelfReleaseReportEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfReleaseReportRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;
use PluginPlatform\Shelf\Services\ShelfReleaseReportService;

class ShelfReleaseReportServiceTest extends BaseTestCase
{
    use AssertsIncludeFilters;

    private ShelfReleaseReportRepositoryInterface&MockObject $reportRepository;

    private ShelfSeasonRepositoryInterface&MockObject $seasonRepository;

    private DataAccessManager&MockObject $dataAccessManager;

    private ShelfReleaseReportService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake();
        $this->actingAs(new GenericUser(['id' => 7]));

        $this->reportRepository = $this->createMock(ShelfReleaseReportRepositoryInterface::class);
        $this->seasonRepository = $this->createMock(ShelfSeasonRepositoryInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
        $this->dataAccessManager->method('projectCurrentOutput')->willReturnArgument(0);
        $this->dataAccessManager->method('filterCurrentInput')->willReturnArgument(1);
        $this->dataAccessManager->method('filterCurrentMetadataColumns')->willReturnArgument(0);
        $enumParserService = $this->createStub(EnumParserService::class);
        $enumParserService->method('getEnumDictList')->willReturn(['value' => [['label' => 'Pending', 'value' => 'pending']]]);

        $this->service = new ShelfReleaseReportService(
            $this->reportRepository,
            $this->seasonRepository,
            new ShelfSeasonWriter($this->seasonRepository),
            $this->dataAccessManager,
            $enumParserService,
        );
    }

    public function test_get_shelf_release_report_list_shows_the_season_of_each_report(): void
    {
        $report = $this->report();
        $season = $this->season();
        $season->setRelation('title', (new ShelfTitle)->forceFill(['id' => 9, 'name' => 'Frieren']));
        $report->setRelation('season', $season);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->reportRepository->expects($this->once())->method('getShelfReleaseReportList')->with(1, 10, [], [])
            ->willReturn(new LengthAwarePaginator([$report], 1, 10, 1));
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentRowAbilities')->with($report)->willReturn(['can_handle' => true]);

        $result = $this->service->getShelfReleaseReportList([]);

        $this->assertSame(1, $result['total']);
        $this->assertSame('Frieren', $result['reports'][0]['title_name']);
        $this->assertSame(9, $result['reports'][0]['title_id']);
        $this->assertSame(10, $result['reports'][0]['reported_up_to']);
        $this->assertSame(4, $result['reports'][0]['released_up_to']);
        $this->assertSame(['can_handle' => true, 'can_accept' => true, 'can_reject' => true], $result['reports'][0]['abilities']);
    }

    public function test_get_shelf_release_report_list_closes_a_handled_report(): void
    {
        $report = $this->report('accepted');
        $report->setRelation('season', $this->season()->setRelation('title', null));
        $this->reportRepository->method('getShelfReleaseReportList')->willReturn(new LengthAwarePaginator([$report], 1, 10, 1));
        $this->dataAccessManager->method('resolveCurrentRowAbilities')->willReturn(['can_handle' => true]);

        $result = $this->service->getShelfReleaseReportList([]);

        $this->assertFalse($result['reports'][0]['abilities']['can_accept'], 'only a pending report can be accepted');
        $this->assertFalse($result['reports'][0]['abilities']['can_reject']);
    }

    public function test_get_shelf_release_report_filterable_list_has_the_filter_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['status', 'created_at', 'handled_at'], array_column($this->service->getShelfReleaseReportFilterableList(), 'value'));
    }

    public function test_the_include_filters_of_the_shelf_release_report_list_split_the_rows(): void
    {
        foreach (['000001_create_shelf_titles_table', '000005_create_shelf_seasons_table', '000013_create_shelf_release_reports_table'] as $migration) {
            (require dirname(__DIR__, 3)."/database/migrations/2026_12_06_{$migration}.php")->up();
        }
        ShelfTitle::query()->insert(['id' => 9, 'type' => 'drama', 'name' => 'Title']);
        ShelfSeason::query()->insert(['id' => 5, 'title_id' => 9, 'season_no' => 1]);
        foreach (['pending', 'accepted', 'rejected'] as $status) {
            ShelfReleaseReport::query()->insert(['season_id' => 5, 'reported_up_to' => 10, 'reported_by' => 8, 'status' => $status]);
        }

        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->assertIncludeFiltersSplitTheRows(ShelfReleaseReport::class, $this->service->getShelfReleaseReportFilterableList());
    }

    public function test_get_shelf_release_report_sortable_list_has_the_sort_columns(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');

        $this->assertSame(['reported_up_to', 'created_at', 'handled_at'], array_column($this->service->getShelfReleaseReportSortableList(), 'value'));
    }

    public function test_get_shelf_release_report_frontend_config_uses_no_row(): void
    {
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->dataAccessManager->expects($this->once())->method('resolveCurrentFrontendConfig')->with(null)->willReturn(['fields' => []]);

        $this->assertSame(['fields' => []], $this->service->getShelfReleaseReportFrontendConfig());
    }

    public function test_create_shelf_release_report_stores_a_pending_report_of_the_user(): void
    {
        $this->seasonRepository->method('findSeasonById')->with(5)->willReturn($this->season());
        $this->reportRepository->method('hasPendingReport')->with(5, 7)->willReturn(false);
        $this->reportRepository->expects($this->once())->method('create')
            ->with(['season_id' => 5, 'reported_up_to' => 6, 'reported_by' => 7, 'status' => 'pending'])
            ->willReturn($this->report());

        $this->assertTrue($this->service->createShelfReleaseReport(['season_id' => 5, 'reported_up_to' => 6]));
    }

    public function test_create_shelf_release_report_keeps_one_pending_report_per_user(): void
    {
        $this->seasonRepository->method('findSeasonById')->willReturn($this->season());
        $this->reportRepository->method('hasPendingReport')->willReturn(true);
        $this->reportRepository->expects($this->never())->method('create');

        $this->assertTrue($this->service->createShelfReleaseReport(['season_id' => 5, 'reported_up_to' => 6]));
    }

    public function test_create_shelf_release_report_rejects_a_value_not_above_the_released_position(): void
    {
        $this->seasonRepository->method('findSeasonById')->willReturn($this->season());
        $this->reportRepository->expects($this->never())->method('create');

        $this->expectException(ShelfException::class);

        $this->service->createShelfReleaseReport(['season_id' => 5, 'reported_up_to' => 4]);
    }

    public function test_create_shelf_release_report_rejects_a_missing_season(): void
    {
        $this->seasonRepository->method('findSeasonById')->willReturn(null);

        $this->expectException(ShelfException::class);

        $this->service->createShelfReleaseReport(['season_id' => 5, 'reported_up_to' => 6]);
    }

    public function test_handle_shelf_release_report_accepts_and_raises_the_season(): void
    {
        $report = $this->report();
        $season = $this->season();
        $this->reportRepository->method('findById')->with(2)->willReturn($report);
        $this->reportRepository->method('findByIdForUpdate')->with(2)->willReturn($report);
        $this->seasonRepository->method('findSeasonByIdForUpdate')->with(5)->willReturn($season);
        $this->seasonRepository->method('maxUnitSort')->willReturn(12);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($report);
        $seasonUpdates = [];
        $this->seasonRepository->method('updateSeason')->willReturnCallback(function (ShelfSeason $updated, array $data) use (&$seasonUpdates): bool {
            $seasonUpdates[] = $data;

            return true;
        });
        $this->reportRepository->expects($this->once())->method('update')
            ->with($report, $this->callback(fn (array $data): bool => $data['status'] === 'accepted' && $data['handled_by'] === 7))
            ->willReturn(true);

        $this->assertTrue($this->service->handleShelfReleaseReport(['id' => 2, 'action' => 'accept']));
        $this->assertSame(10, $seasonUpdates[0]['released_up_to']);
        $this->assertSame('report', $seasonUpdates[0]['released_up_to_source']);
        Event::assertDispatched(HandleShelfReleaseReportEvent::class, fn (HandleShelfReleaseReportEvent $event): bool => $event->report === $report);
    }

    public function test_handle_shelf_release_report_rejects_without_touching_the_season(): void
    {
        $report = $this->report();
        $this->reportRepository->method('findById')->willReturn($report);
        $this->reportRepository->method('findByIdForUpdate')->willReturn($report);
        $this->seasonRepository->expects($this->never())->method('updateSeason');
        $this->reportRepository->expects($this->once())->method('update')
            ->with($report, $this->callback(fn (array $data): bool => $data['status'] === 'rejected'))
            ->willReturn(true);

        $this->assertTrue($this->service->handleShelfReleaseReport(['id' => 2, 'action' => 'reject']));
    }

    public function test_handle_shelf_release_report_rejects_a_handled_report(): void
    {
        $report = $this->report('accepted');
        $this->reportRepository->method('findById')->willReturn($report);
        $this->reportRepository->method('findByIdForUpdate')->willReturn($report);
        $this->reportRepository->expects($this->never())->method('update');

        $this->expectException(ShelfException::class);

        $this->service->handleShelfReleaseReport(['id' => 2, 'action' => 'accept']);
    }

    public function test_handle_shelf_release_report_rejects_a_missing_report(): void
    {
        $this->reportRepository->method('findById')->willReturn(null);

        $this->expectException(ShelfException::class);

        $this->service->handleShelfReleaseReport(['id' => 2, 'action' => 'accept']);
    }

    private function report(string $status = 'pending'): ShelfReleaseReport
    {
        return (new ShelfReleaseReport)->forceFill(['id' => 2, 'season_id' => 5, 'reported_up_to' => 10, 'reported_by' => 8, 'status' => $status]);
    }

    private function season(): ShelfSeason
    {
        return (new ShelfSeason)->forceFill(['id' => 5, 'title_id' => 9, 'season_no' => 1, 'released_up_to' => 4, 'unit_count' => 12, 'release_status' => 'ongoing']);
    }
}
