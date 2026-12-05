<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;

class ShelfProgressCalculatorTest extends BaseTestCase
{
    #[Test]
    public function units_within_released_up_to_are_released_by_their_position_in_the_season(): void
    {
        $title = $this->title('ongoing');
        $season = $this->season(1, 'ongoing', 2);
        $units = [$this->unit(11, 1), $this->unit(12, 1), $this->unit(13, 1)];

        $released = $this->calculator()->releasedMap($title, [$season], $units);

        $this->assertSame([11 => true, 12 => true, 13 => false], $released);
    }

    #[Test]
    public function a_unit_whose_release_time_has_passed_is_released_even_beyond_released_up_to(): void
    {
        $title = $this->title('ongoing');
        $season = $this->season(1, 'ongoing', 0);
        $units = [$this->unit(11, 1, now()->subHour()->toDateTimeString()), $this->unit(12, 1, now()->addDay()->toDateTimeString())];

        $released = $this->calculator()->releasedMap($title, [$season], $units);

        $this->assertSame([11 => true, 12 => false], $released);
    }

    #[Test]
    public function every_unit_of_a_completed_title_or_season_is_released(): void
    {
        $units = [$this->unit(11, 1), $this->unit(21, 2)];

        $completedTitle = $this->calculator()->releasedMap($this->title('completed'), [$this->season(1, 'ongoing', 0), $this->season(2, 'ongoing', 0)], $units);
        $completedSeason = $this->calculator()->releasedMap($this->title('ongoing'), [$this->season(1, 'completed', 0), $this->season(2, 'ongoing', 0)], $units);

        $this->assertSame([11 => true, 21 => true], $completedTitle);
        $this->assertSame([11 => true, 21 => false], $completedSeason);
    }

    #[Test]
    public function positions_are_counted_per_season(): void
    {
        $seasons = [$this->season(1, 'ongoing', 1), $this->season(2, 'ongoing', 1)];
        $units = [$this->unit(11, 1), $this->unit(12, 1), $this->unit(21, 2), $this->unit(22, 2)];

        $released = $this->calculator()->releasedMap($this->title('ongoing'), $seasons, $units);

        $this->assertSame([11 => true, 12 => false, 21 => true, 22 => false], $released);
    }

    private function calculator(): ShelfProgressCalculator
    {
        return new ShelfProgressCalculator($this->createStub(ShelfSeasonRepositoryInterface::class), $this->createStub(ShelfRecordRepositoryInterface::class));
    }

    private function title(string $releaseStatus): ShelfTitle
    {
        return (new ShelfTitle)->forceFill(['id' => 1, 'release_status' => $releaseStatus]);
    }

    private function season(int $id, string $releaseStatus, int $releasedUpTo): ShelfSeason
    {
        return (new ShelfSeason)->forceFill(['id' => $id, 'release_status' => $releaseStatus, 'released_up_to' => $releasedUpTo]);
    }

    private function unit(int $id, int $seasonId, ?string $releaseAt = null): ShelfUnit
    {
        return (new ShelfUnit)->forceFill(['id' => $id, 'season_id' => $seasonId, 'release_at' => $releaseAt, 'counts_toward_progress' => true]);
    }
}
