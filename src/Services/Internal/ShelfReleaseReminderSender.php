<?php

namespace PluginPlatform\Shelf\Services\Internal;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use PluginPlatform\Core\Mechanisms\Notifications\DTO\NotificationPayload;
use PluginPlatform\Core\Mechanisms\Notifications\Services\NotificationManager;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfUnit;

/**
 * Internal (shelf:release-reminders): tells each user, in app, which units of the titles they follow were released
 * since the last run. The last run time is kept in the cache; the first run only looks back one hour. Nothing is sent
 * while the setting shelf_release_reminders_enabled is off.
 */
final class ShelfReleaseReminderSender
{
    public const NOTIFICATION_KEY = 'shelf.release';

    private const CACHE_KEY = 'shelf:release-reminders:last-run';

    private const FOLLOWED = [
        ShelfUserTitleStatus::INTERESTED->value,
        ShelfUserTitleStatus::WAITING->value,
        ShelfUserTitleStatus::IN_PROGRESS->value,
    ];

    public function __construct(
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfRecordRepositoryInterface $recordRepository,
        private readonly NotificationManager $notificationManager,
        private readonly SettingContract $settings,
    ) {}

    /** @return int the number of users told */
    public function send(): int
    {
        if (!filter_var($this->settings->getSettingValueByKey('shelf_release_reminders_enabled', true), FILTER_VALIDATE_BOOL)) {
            return 0;
        }

        $now = now();
        $last = Cache::get(self::CACHE_KEY);
        $from = $last ? Carbon::parse($last) : $now->copy()->subHour();

        $units = $this->seasonRepository->getUnitsReleasedBetween($from->copy()->addSecond(), $now);
        $byTitle = $units->groupBy('title_id');
        $followers = $this->recordRepository->getFollowersOfTitles($byTitle->keys()->map(fn (mixed $id): int => (int) $id)->all(), self::FOLLOWED);

        $sent = 0;
        foreach ($followers->groupBy('user_id') as $userId => $userTitles) {
            $lines = [];
            foreach ($userTitles as $userTitle) {
                foreach ($byTitle->get($userTitle->title_id, collect()) as $unit) {
                    /** @var ShelfUnit $unit */
                    $lines[] = trim(($unit->title->name ?? '').' '.$this->unitLabel($unit));
                }
            }
            if ($lines === []) {
                continue;
            }

            $this->notificationManager->send(new NotificationPayload(
                notificationKey: self::NOTIFICATION_KEY,
                subject: self::NOTIFICATION_KEY,
                data: [
                    'count' => count($lines),
                    'titles' => implode("\n", array_slice($lines, 0, 20)),
                    'url' => '/shelf_calendar',
                ],
                recipients: [(int) $userId],
                channels: ['in_app'],
            ));
            $sent++;
        }

        Cache::forever(self::CACHE_KEY, $now->toIso8601String());

        return $sent;
    }

    private function unitLabel(ShelfUnit $unit): string
    {
        $season = $unit->season?->season_no;
        $label = $unit->label ?: ($unit->unit_no !== null ? 'EP'.$unit->unit_no : '');

        return ($season !== null && $season > 1 ? 'S'.$season.' ' : '').$label;
    }
}
