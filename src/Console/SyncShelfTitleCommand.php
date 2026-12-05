<?php

namespace PluginPlatform\Shelf\Console;

use Illuminate\Console\Command;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleSynchronizer;
use Throwable;

class SyncShelfTitleCommand extends Command
{
    protected $signature = 'shelf:sync-title {id : The title id}';

    public function getDescription(): string
    {
        return __('shelf::console.sync_title.description');
    }

    public function handle(ShelfTitleSynchronizer $synchronizer, ShelfTitleRepositoryInterface $titleRepository): int
    {
        $title = $titleRepository->findById((string) $this->argument('id'));
        if ($title === null) {
            $this->error(__('shelf::errors.title_not_found'));

            return self::FAILURE;
        }

        try {
            $result = $synchronizer->sync($title, 'command');
        } catch (Throwable $exception) {
            report($exception);
            $this->error(__('shelf::console.sync_title.failed'));

            return self::FAILURE;
        }

        $this->info(__('shelf::console.sync_title.success', ['status' => $result['status'], 'changes' => implode(', ', $result['changes']) ?: '-']));
        foreach ($result['errors'] as $provider => $error) {
            $this->warn($provider.': '.$error);
        }

        return self::SUCCESS;
    }
}
