<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Mechanisms\Health\ShelfProviderHealthCheck;

class ShelfProviderHealthCheckTest extends BaseTestCase
{
    #[Test]
    public function the_interval_comes_from_the_setting(): void
    {
        $this->assertSame(0, $this->check(['shelf_health_check_interval_minutes' => '0'])->intervalMinutes());
        $this->assertSame(45, $this->check(['shelf_health_check_interval_minutes' => '45'])->intervalMinutes());
    }

    #[Test]
    public function the_interval_falls_back_to_30_minutes(): void
    {
        $this->assertSame(30, $this->check([])->intervalMinutes());
    }

    /** @param array<string, mixed> $settings */
    private function check(array $settings): ShelfProviderHealthCheck
    {
        $settingService = $this->createStub(SettingContract::class);
        $settingService->method('getSettingValueByKey')->willReturnCallback(fn (string $key, mixed $default = null): mixed => $settings[$key] ?? $default);

        return new ShelfProviderHealthCheck(new ShelfProviderRegistry, $settingService);
    }
}
