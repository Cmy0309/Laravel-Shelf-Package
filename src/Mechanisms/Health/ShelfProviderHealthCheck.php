<?php

namespace PluginPlatform\Shelf\Mechanisms\Health;

use PluginPlatform\Core\Mechanisms\Health\Contracts\HealthCheckContract;
use PluginPlatform\Core\Mechanisms\Health\DTO\HealthCheckResult;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use Throwable;

/**
 * Every title data provider (TMDB, Bangumi, AniList, TVmaze) as a platform health check, one result per
 * provider, so core:health-check, the Command Center and scheduled monitoring see an API that is down or a key
 * that stopped working. A provider without its key is skipped, not failed.
 */
class ShelfProviderHealthCheck implements HealthCheckContract
{
    private const PREFIX = 'shelf.';

    public function __construct(
        private readonly ShelfProviderRegistry $registry,
        private readonly SettingContract $settings,
    ) {}

    public function key(): string
    {
        return self::PREFIX.'providers';
    }

    public function label(): string
    {
        return __('shelf::errors.health_label_providers');
    }

    /** From the shelf_health_check_interval_minutes setting; 0 or less turns the check off. */
    public function intervalMinutes(): int
    {
        return (int) $this->settings->getSettingValueByKey('shelf_health_check_interval_minutes', 30);
    }

    public function run(): array
    {
        $results = [];
        foreach ($this->registry->all() as $provider) {
            $key = self::PREFIX.'provider_'.$provider->name();
            $label = __('shelf::errors.health_label_provider', ['provider' => $provider->label()]);
            $meta = ['provider' => $provider->name()];
            if (!$provider->isConfigured()) {
                $results[] = HealthCheckResult::skipped($key, $label, __('shelf::errors.health_provider_not_configured', ['provider' => $provider->label()]), $meta);

                continue;
            }
            try {
                $provider->probe();
                $results[] = HealthCheckResult::ok($key, $label, __('shelf::errors.health_provider_ok', ['provider' => $provider->label()]), $meta);
            } catch (Throwable $error) {
                $results[] = HealthCheckResult::failed($key, $label, __('shelf::errors.health_provider_failed', ['provider' => $provider->label()]), [...$meta, 'error' => $error->getMessage()]);
            }
        }

        return $results;
    }
}
