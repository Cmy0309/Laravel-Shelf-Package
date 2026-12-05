<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Support\Carbon;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Interfaces\ShelfCalendarServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfUnit;

/**
 * Release calendar: units whose release time falls in [from, to], grouped by local date. Scope 'mine' keeps the
 * titles on the user's shelf that are still followed (interested, waiting, in progress).
 */
class ShelfCalendarService extends BaseService implements ShelfCalendarServiceInterface
{
    private const FOLLOWED = [
        ShelfUserTitleStatus::INTERESTED->value,
        ShelfUserTitleStatus::WAITING->value,
        ShelfUserTitleStatus::IN_PROGRESS->value,
    ];

    /** A calendar request never spans more than this many days. */
    private const MAX_DAYS = 62;

    public function __construct(
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfRecordRepositoryInterface $recordRepository,
        private readonly ShelfImageServiceInterface $imageService,
        private readonly DataAccessManager $dataAccessManager,
    ) {}

    public function getShelfCalendar(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $from = Carbon::parse((string) $data['from'])->startOfDay();
        $to = Carbon::parse((string) $data['to'])->endOfDay();
        if ($from->diffInDays($to) > self::MAX_DAYS) {
            $to = $from->copy()->addDays(self::MAX_DAYS)->endOfDay();
        }

        $scope = (string) ($data['scope'] ?? 'mine');
        $userId = auth()->id() === null ? null : (int) auth()->id();
        $titleIds = null;
        if ($scope === 'mine') {
            $titleIds = $userId === null ? [] : $this->recordRepository->getTitleIdsOfUser($userId, self::FOLLOWED);
        }

        $units = $titleIds === [] ? collect() : $this->seasonRepository->getUnitsReleasedBetween($from, $to, $titleIds);
        $posters = $this->imageService->getImageUrls('title', $units->pluck('title_id')->unique()->map(fn (mixed $id): int => (int) $id)->values()->all(), ['poster']);
        $mine = $userId === null ? [] : array_flip($this->recordRepository->getTitleIdsOfUser($userId));

        $days = [];
        foreach ($units as $unit) {
            /** @var ShelfUnit $unit */
            $date = $unit->release_at->copy()->setTimezone(config('app.timezone'))->format('Y-m-d');
            $days[$date][] = [
                'unit_id' => $unit->id,
                'title_id' => $unit->title_id,
                'title_name' => $unit->title?->name,
                'title_type' => $unit->title?->type,
                'poster_url' => $posters[$unit->title_id]['poster'] ?? null,
                'season_id' => $unit->season_id,
                'season_no' => $unit->season?->season_no,
                'unit_no' => $unit->unit_no,
                'label' => $unit->label,
                'name' => $unit->name,
                'variant' => $unit->variant,
                'release_at' => $unit->release_at,
                'release_source' => $unit->release_source,
                'released' => $unit->release_at->lessThanOrEqualTo(now()),
                'on_shelf' => isset($mine[$unit->title_id]),
            ];
        }
        ksort($days);

        return [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'scope' => $scope,
            'days' => array_map(fn (string $date, array $items): array => ['date' => $date, 'items' => $items], array_keys($days), $days),
        ];
    }
}
