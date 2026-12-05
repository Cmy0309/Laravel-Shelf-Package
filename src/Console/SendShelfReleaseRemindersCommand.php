<?php

namespace PluginPlatform\Shelf\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use PluginPlatform\Core\Mechanisms\Notifications\DTO\NotificationPayload;
use PluginPlatform\Core\Mechanisms\Notifications\Services\NotificationManager;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfUnit;
use Throwable;

/**
 * Tells each user, in app, which units of the titles they follow were released since the last run. The last run
 * time is kept in the cache; the first run only looks back one hour.
 */
class SendShelfReleaseRemindersCommand extends Command
{
    public const NOTIFICATION_KEY = 'shelf.release';

    private const CACHE_KEY = 'shelf:release-reminders:last-run';

    private const FOLLOWED = [
        ShelfUserTitleStatus::INTERESTED->value,
        ShelfUserTitleStatus::WAITING->value,
        ShelfUserTitleStatus::IN_PROGRESS->value,
    ];

    protected $signature = 'shelf:release-reminders';

    public function getDescription(): string
    {
        return __('shelf::console.release_reminders.description');
    }

    public function handle(
        ShelfSeasonRepositoryInterface $seasonRepository,
        ShelfRecordRepositoryInterface $recordRepository,
        NotificationManager $notificationManager,
        SettingContract $settings,
    ): int {
        if (!$settings->getSettingValueByKey('shelf_release_reminders_enabled', true)) {
            $this->info(__('shelf::console.release_reminders.disabled'));

            return self::SUCCESS;
        }

        $now = now();
        $last = Cache::get(self::CACHE_KEY);
        $from = $last ? Carbon::parse($last) : $now->copy()->subHour();

        try {
            $units = $seasonRepository->getUnitsReleasedBetween($from->copy()->addSecond(), $now);
            $byTitle = $units->groupBy('title_id');
            $followers = $recordRepository->getFollowersOfTitles($byTitle->keys()->map(fn (mixed $id): int => (int) $id)->all(), self::FOLLOWED);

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

                $notificationManager->send(new NotificationPayload(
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
        } catch (Throwable $exception) {
            report($exception);
            $this->error(__('shelf::console.release_reminders.failed'));

            return self::FAILURE;
        }

        Cache::forever(self::CACHE_KEY, $now->toIso8601String());
        $this->info(__('shelf::console.release_reminders.success', ['count' => $sent]));

        return self::SUCCESS;
    }

    private function unitLabel(ShelfUnit $unit): string
    {
        $season = $unit->season?->season_no;
        $label = $unit->label ?: ($unit->unit_no !== null ? 'EP'.$unit->unit_no : '');

        return ($season !== null && $season > 1 ? 'S'.$season.' ' : '').$label;
    }
}
