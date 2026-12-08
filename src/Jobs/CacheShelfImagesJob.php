<?php

namespace PluginPlatform\Shelf\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use PluginPlatform\Core\Contracts\PluginRegistryContract;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use Throwable;

/** Downloads the primary provider images of titles or people into the file storage (setting shelf_image_cache_mode). */
class CacheShelfImagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public int $backoff = 60;

    /** @param list<int> $targetIds */
    public function __construct(public string $targetType, public array $targetIds) {}

    public function handle(ShelfImageServiceInterface $imageService, PluginRegistryContract $plugins): void
    {
        if (!in_array('shelf', $plugins->getEnabledPluginNamespaceLower(), true)) {
            return;
        }

        $imageService->cacheImages($this->targetType, $this->targetIds);
    }

    public function failed(Throwable $exception): void
    {
        report($exception);
    }
}
