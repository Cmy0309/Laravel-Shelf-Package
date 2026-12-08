<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Services\ShelfCalendarService;

class ShelfCalendarServiceTest extends BaseTestCase
{
    private ShelfSeasonRepositoryInterface&MockObject $seasonRepository;

    private ShelfRecordRepositoryInterface&MockObject $recordRepository;

    private ShelfImageServiceInterface&MockObject $imageService;

    private DataAccessManager&MockObject $dataAccessManager;

    private ShelfCalendarService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'UTC']);
        $this->seasonRepository = $this->createMock(ShelfSeasonRepositoryInterface::class);
        $this->recordRepository = $this->createMock(ShelfRecordRepositoryInterface::class);
        $this->imageService = $this->createMock(ShelfImageServiceInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);

        $this->service = new ShelfCalendarService($this->seasonRepository, $this->recordRepository, $this->imageService, $this->dataAccessManager);
    }

    public function test_get_shelf_calendar_groups_the_followed_units_by_date(): void
    {
        $this->actingAs(new GenericUser(['id' => 7]));
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentAction');
        $this->recordRepository->method('getTitleIdsOfUser')->willReturnCallback(
            fn (int $userId, ?array $statuses = null): array => $statuses === ['interested', 'waiting', 'in_progress'] ? [9] : [9, 10],
        );
        $this->seasonRepository->expects($this->once())->method('getUnitsReleasedBetween')
            ->with($this->isInstanceOf(Carbon::class), $this->isInstanceOf(Carbon::class), [9])
            ->willReturn(new Collection([$this->unit(2, '2026-03-05 20:00:00'), $this->unit(1, '2026-03-02 20:00:00')]));
        $this->imageService->method('getImageUrls')->with('title', [9], ['poster'])->willReturn([9 => ['poster' => 'https://img/poster.jpg']]);

        $result = $this->service->getShelfCalendar(['from' => '2026-03-01', 'to' => '2026-03-31']);

        $this->assertSame('2026-03-01', $result['from']);
        $this->assertSame('2026-03-31', $result['to']);
        $this->assertSame('mine', $result['scope']);
        $this->assertSame(['2026-03-02', '2026-03-05'], array_column($result['days'], 'date'), 'the days are in date order');
        $item = $result['days'][0]['items'][0];
        $this->assertSame(1, $item['unit_id']);
        $this->assertSame('Frieren', $item['title_name']);
        $this->assertSame('https://img/poster.jpg', $item['poster_url']);
        $this->assertSame(2, $item['season_no']);
        $this->assertTrue($item['on_shelf']);
    }

    public function test_get_shelf_calendar_limits_the_range_to_62_days(): void
    {
        $this->seasonRepository->method('getUnitsReleasedBetween')->willReturn(new Collection);
        $this->imageService->method('getImageUrls')->willReturn([]);

        $result = $this->service->getShelfCalendar(['from' => '2026-01-01', 'to' => '2026-12-31', 'scope' => 'all']);

        $this->assertSame('2026-03-04', $result['to']);
        $this->assertSame([], $result['days']);
    }

    public function test_get_shelf_calendar_of_a_guest_in_mine_scope_is_empty(): void
    {
        $this->seasonRepository->expects($this->never())->method('getUnitsReleasedBetween');
        $this->imageService->method('getImageUrls')->willReturn([]);

        $result = $this->service->getShelfCalendar(['from' => '2026-03-01', 'to' => '2026-03-31', 'scope' => 'mine']);

        $this->assertSame([], $result['days']);
    }

    private function unit(int $id, string $releaseAt): ShelfUnit
    {
        $unit = (new ShelfUnit)->forceFill([
            'id' => $id,
            'title_id' => 9,
            'season_id' => 3,
            'unit_no' => $id,
            'label' => 'E'.$id,
            'name' => null,
            'variant' => 'regular',
            'release_at' => Carbon::parse($releaseAt, 'UTC'),
            'release_source' => 'provider',
        ]);
        $unit->setRelation('title', (new ShelfTitle)->forceFill(['id' => 9, 'name' => 'Frieren', 'type' => 'anime']));
        $unit->setRelation('season', (new ShelfSeason)->forceFill(['id' => 3, 'season_no' => 2]));

        return $unit;
    }
}
