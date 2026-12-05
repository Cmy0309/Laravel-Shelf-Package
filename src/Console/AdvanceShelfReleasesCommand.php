<?php

namespace PluginPlatform\Shelf\Console;

use Illuminate\Console\Command;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleSynchronizer;
use Throwable;

class AdvanceShelfReleasesCommand extends Command
{
    protected $signature = 'shelf:advance-releases';

    public function getDescription(): string
    {
        return __('shelf::console.advance_releases.description');
    }

    public function handle(ShelfTitleSynchronizer $synchronizer): int
    {
        try {
            $changed = $synchronizer->advanceReleases();
        } catch (Throwable $exception) {
            report($exception);
            $this->error(__('shelf::console.advance_releases.failed'));

            return self::FAILURE;
        }

        $this->info(__('shelf::console.advance_releases.success', ['count' => $changed]));

        return self::SUCCESS;
    }
}
