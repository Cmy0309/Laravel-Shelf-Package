<?php

namespace PluginPlatform\Shelf\Console;

use Illuminate\Console\Command;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleSynchronizer;
use Throwable;

class SyncOngoingShelfTitlesCommand extends Command
{
    protected $signature = 'shelf:sync-ongoing {--force : Run even when the scheduled sync is turned off}';

    public function getDescription(): string
    {
        return __('shelf::console.sync_ongoing.description');
    }

    public function handle(ShelfTitleSynchronizer $synchronizer): int
    {
        try {
            $result = $synchronizer->syncOngoingFromCommand((bool) $this->option('force'));
        } catch (Throwable $exception) {
            report($exception);
            $this->error(__('shelf::console.sync_ongoing.failed'));

            return self::FAILURE;
        }

        $this->info(__('shelf::console.sync_ongoing.success', $result));

        return self::SUCCESS;
    }
}
