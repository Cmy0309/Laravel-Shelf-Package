<?php

namespace PluginPlatform\Shelf\Console;

use Illuminate\Console\Command;
use PluginPlatform\Shelf\Services\Internal\ShelfReleaseReminderSender;
use Throwable;

class SendShelfReleaseRemindersCommand extends Command
{
    protected $signature = 'shelf:release-reminders';

    public function getDescription(): string
    {
        return __('shelf::console.release_reminders.description');
    }

    public function handle(ShelfReleaseReminderSender $sender): int
    {
        try {
            $sent = $sender->send();
        } catch (Throwable $exception) {
            report($exception);
            $this->error(__('shelf::console.release_reminders.failed'));

            return self::FAILURE;
        }

        $this->info(__('shelf::console.release_reminders.success', ['count' => $sent]));

        return self::SUCCESS;
    }
}
