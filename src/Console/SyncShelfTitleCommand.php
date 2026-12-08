<?php

namespace PluginPlatform\Shelf\Console;

use Illuminate\Console\Command;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleSynchronizer;
use Throwable;

class SyncShelfTitleCommand extends Command
{
    protected $signature = 'shelf:sync-title {id : The title id}';

    public function getDescription(): string
    {
        return __('shelf::console.sync_title.description');
    }

    public function handle(ShelfTitleSynchronizer $synchronizer): int
    {
        try {
            $result = $synchronizer->syncTitleById((int) $this->argument('id'));
        } catch (Throwable $exception) {
            report($exception);
            $this->error(__('shelf::console.sync_title.failed'));

            return self::FAILURE;
        }

        $this->info(__('shelf::console.sync_title.success', $result));

        return self::SUCCESS;
    }
}
