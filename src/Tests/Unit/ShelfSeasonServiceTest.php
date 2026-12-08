<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Events\Shelf\EditShelfSeasonEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;
use PluginPlatform\Shelf\Services\ShelfSeasonService;

class ShelfSeasonServiceTest extends BaseTestCase
{
    private ShelfTitleRepositoryInterface&MockObject $titleRepository;

    private ShelfSeasonRepositoryInterface&MockObject $seasonRepository;

    private DataAccessManager&MockObject $dataAccessManager;

    private ShelfSeasonService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake();
        // ShelfTitle::seasons()->count() is read after the write.
        Schema::create('shelf_seasons', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('title_id');
            $table->integer('season_no')->default(1);
            $table->integer('sort')->default(1);
        });

        $this->titleRepository = $this->createMock(ShelfTitleRepositoryInterface::class);
        $this->seasonRepository = $this->createMock(ShelfSeasonRepositoryInterface::class);
        $this->dataAccessManager = $this->createMock(DataAccessManager::class);
        $this->dataAccessManager->method('filterCurrentInput')->willReturnArgument(1);

        $this->service = new ShelfSeasonService($this->titleRepository, $this->seasonRepository, new ShelfSeasonWriter($this->seasonRepository), $this->dataAccessManager);
    }

    public function test_save_shelf_season_creates_a_season_with_its_units(): void
    {
        $title = $this->title();
        $season = $this->season(['id' => 6, 'season_no' => 2, 'unit_count' => 3]);
        $this->titleRepository->method('findById')->with(9)->willReturn($title);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($title);
        $this->seasonRepository->expects($this->once())->method('createSeason')
            ->with($this->callback(fn (array $data): bool => $data['title_id'] === 9 && $data['season_no'] === 2 && $data['unit_count'] === 3 && $data['released_up_to'] === 0))
            ->willReturn($season);
        $this->seasonRepository->method('maxUnitSort')->willReturnOnConsecutiveCalls(0, 3);
        // The row the (mocked) repository would have stored, counted by $title->seasons()->count().
        DB::table('shelf_seasons')->insert(['title_id' => 9, 'season_no' => 2, 'sort' => 2]);
        $this->seasonRepository->expects($this->exactly(3))->method('createUnit')->willReturn(new ShelfUnit);
        $this->titleRepository->expects($this->once())->method('update')->with($title, ['total_seasons' => 1])->willReturn(true);

        $this->assertSame(['id' => 6], $this->service->saveShelfSeason(['title_id' => 9, 'season_no' => 2, 'unit_count' => 3]));
        Event::assertDispatched(EditShelfSeasonEvent::class);
    }

    public function test_save_shelf_season_updates_a_season_and_writes_its_units_in_order(): void
    {
        $season = $this->season(['id' => 6, 'unit_count' => 1, 'name' => 'Old']);
        $kept = (new ShelfUnit)->forceFill(['id' => 21, 'season_id' => 6, 'title_id' => 9, 'release_at' => null]);
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->seasonRepository->method('findSeasonByIdForUpdate')->with(6)->willReturn($season);
        $this->seasonRepository->method('findUnitById')->with(21)->willReturn($kept);
        $this->seasonRepository->expects($this->once())->method('deleteUnitsExcept')->with($season, [21]);
        $unitWrites = [];
        $this->seasonRepository->method('updateUnit')->willReturnCallback(function (ShelfUnit $unit, array $data) use (&$unitWrites): bool {
            $unitWrites[] = $data;

            return true;
        });
        $this->seasonRepository->expects($this->once())->method('createUnit')
            ->with($this->callback(fn (array $data): bool => $data['sort'] === 2 && $data['variant'] === 'special' && $data['counts_toward_progress'] === false && $data['season_id'] === 6))
            ->willReturn(new ShelfUnit);
        $seasonWrites = [];
        $this->seasonRepository->method('updateSeason')->willReturnCallback(function (ShelfSeason $updated, array $data) use (&$seasonWrites): bool {
            $seasonWrites[] = $data;

            return true;
        });

        $result = $this->service->saveShelfSeason(['title_id' => 9, 'id' => 6, 'name' => 'New', 'units' => [
            ['id' => 21, 'label' => 'E1'],
            ['label' => 'SP', 'variant' => 'special'],
        ]]);

        $this->assertSame(['id' => 6], $result);
        $this->assertSame(['name' => 'New', 'field_sources' => ['name' => ['source' => 'manual']]], $seasonWrites[0]);
        $this->assertSame(['unit_count' => 2], $seasonWrites[1], 'the unit count grows to the units written');
        $this->assertSame(['sort' => 1000021], $unitWrites[0], 'a kept unit is first moved out of the way');
        $this->assertSame(1, $unitWrites[1]['sort']);
        $this->assertSame('E1', $unitWrites[1]['label']);
    }

    public function test_save_shelf_season_rejects_a_season_of_another_title(): void
    {
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->seasonRepository->method('findSeasonByIdForUpdate')->willReturn($this->season(['id' => 6, 'title_id' => 99]));
        $this->seasonRepository->expects($this->never())->method('updateSeason');

        $this->expectException(ShelfException::class);

        $this->service->saveShelfSeason(['title_id' => 9, 'id' => 6, 'name' => 'New']);
    }

    public function test_delete_shelf_season_deletes_a_season_of_an_authorized_title(): void
    {
        $title = $this->title();
        $this->seasonRepository->method('findSeasonById')->with(6)->willReturn($this->season(['id' => 6]));
        $this->titleRepository->method('findById')->with(9)->willReturn($title);
        $this->dataAccessManager->expects($this->once())->method('authorizeCurrentRow')->with($title);
        $this->seasonRepository->expects($this->once())->method('deleteSeason')->with(6)->willReturn(true);

        $this->assertTrue($this->service->deleteShelfSeason(['id' => 6]));
    }

    public function test_delete_shelf_season_rejects_a_missing_season(): void
    {
        $this->seasonRepository->method('findSeasonById')->willReturn(null);
        $this->seasonRepository->expects($this->never())->method('deleteSeason');

        $this->expectException(ShelfException::class);

        $this->service->deleteShelfSeason(['id' => 6]);
    }

    public function test_set_shelf_released_up_to_raises_the_position_and_adds_units(): void
    {
        $season = $this->season(['id' => 6, 'released_up_to' => 2, 'unit_count' => 3, 'release_status' => 'ongoing']);
        $this->seasonRepository->method('findSeasonById')->willReturn($season);
        $this->seasonRepository->method('findSeasonByIdForUpdate')->with(6)->willReturn($season);
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->seasonRepository->method('maxUnitSort')->willReturn(3);
        $seasonWrites = [];
        $this->seasonRepository->method('updateSeason')->willReturnCallback(function (ShelfSeason $updated, array $data) use (&$seasonWrites): bool {
            $seasonWrites[] = $data;

            return true;
        });
        $this->seasonRepository->expects($this->exactly(2))->method('createUnit')->willReturn(new ShelfUnit);

        $this->assertTrue($this->service->setShelfReleasedUpTo(['season_id' => 6, 'released_up_to' => 5]));
        $this->assertSame(5, $seasonWrites[0]['released_up_to']);
        $this->assertSame('manual', $seasonWrites[0]['released_up_to_source']);
        $this->assertSame(['unit_count' => 5], $seasonWrites[1]);
        Event::assertDispatched(EditShelfSeasonEvent::class);
    }

    public function test_set_shelf_released_up_to_rejects_a_lower_position(): void
    {
        $this->seasonRepository->method('findSeasonById')->willReturn($this->season(['id' => 6, 'released_up_to' => 4]));
        $this->titleRepository->method('findById')->willReturn($this->title());
        $this->seasonRepository->expects($this->never())->method('updateSeason');

        $this->expectException(ShelfException::class);

        $this->service->setShelfReleasedUpTo(['season_id' => 6, 'released_up_to' => 3]);
    }

    private function title(): ShelfTitle
    {
        return (new ShelfTitle)->forceFill(['id' => 9, 'name' => 'Frieren', 'total_seasons' => null, 'release_status' => 'ongoing']);
    }

    private function season(array $attributes): ShelfSeason
    {
        return (new ShelfSeason)->forceFill([
            'title_id' => 9,
            'season_no' => 1,
            'name' => null,
            'released_up_to' => 0,
            'unit_count' => null,
            'release_status' => 'ongoing',
            'field_sources' => [],
            ...$attributes,
        ]);
    }
}
