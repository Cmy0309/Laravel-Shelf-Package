<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use PluginPlatform\Core\Mechanisms\Notifications\DTO\NotificationPayload;
use PluginPlatform\Core\Mechanisms\Notifications\Services\BladeFallbackTemplateResolver;
use PluginPlatform\Core\Tests\BaseTestCase;

/**
 * Every plain-text default renders with the declared example data; the release reminder names its page by permission.
 */
class ShelfNotificationTextDefaultTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app('translator')->addNamespace('shelf', dirname(__DIR__, 3).'/lang');
        config(['plugins.shelf._notifications' => require dirname(__DIR__, 3).'/config/_notifications.php']);
    }

    public function test_every_text_default_renders_with_example_data(): void
    {
        $definitions = require dirname(__DIR__, 3).'/config/_notifications.php';
        $texts = array_filter($definitions, static fn (array $definition): bool => $definition['channel'] === 'text');
        $this->assertNotEmpty($texts);

        foreach ($texts as $text) {
            $data = [];
            foreach ($definitions as $definition) {
                if ($definition['key'] === $text['key']) {
                    foreach ($definition['variables'] ?? [] as $name => $variable) {
                        $data[$name] = $variable['example'];
                    }
                }
            }
            $resolved = app(BladeFallbackTemplateResolver::class)->resolve(
                new NotificationPayload(notificationKey: $text['key'], subject: '', data: $data, locale: 'en'),
                'in_app',
            );

            $this->assertSame('text', $resolved->contentType);
            foreach ([$resolved->subject, $resolved->content] as $rendered) {
                $this->assertNotSame('', trim($rendered), $text['key']);
                $this->assertStringNotContainsString('{{', $rendered, $text['key']);
                $this->assertStringNotContainsString('::notification.', $rendered, $text['key']);
            }
        }
    }

    public function test_release_reminder_lists_the_units_and_links_the_calendar_by_permission(): void
    {
        $resolved = app(BladeFallbackTemplateResolver::class)->resolve(
            new NotificationPayload(notificationKey: 'shelf.release', subject: '', data: ['count' => 2, 'titles' => "Frieren EP12\nDandadan S2 EP3"], locale: 'en'),
            'in_app',
        );

        $this->assertSame("Frieren EP12\nDandadan S2 EP3\n2 released unit(s) in total.", $resolved->content);
        $definition = collect(require dirname(__DIR__, 3).'/config/_notifications.php')->firstWhere('key', 'shelf.release');
        $this->assertSame(['permission' => 'shelf_calendar:view'], $definition['link']);
    }
}
