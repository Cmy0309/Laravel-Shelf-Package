<?php

return [
    'shelf_provider_priority' => [
        'name' => 'Provider Priority',
        'remark' => 'JSON: main provider order per title type (or type:country, e.g. \"drama:CN\"); \"default\" is used when no key matches.',
    ],
    'shelf_field_priority' => [
        'name' => 'Field Priority',
        'remark' => 'JSON: per title type, which provider wins for a field when several providers know the same title.',
    ],
    'shelf_provider_language' => [
        'name' => 'Provider Language',
        'remark' => 'Language asked from providers for names and summaries (for example zh-CN or en-US).',
    ],
    'shelf_default_region' => [
        'name' => 'Default Region',
        'remark' => 'ISO country used for watch platforms and regional release dates.',
    ],
    'shelf_discover_cache_minutes' => [
        'name' => 'Discover Cache Minutes',
        'remark' => 'How long discover and search results of providers are cached.',
    ],
    'shelf_import_credit_limit' => [
        'name' => 'Imported Credits',
        'remark' => 'How many cast and crew members are imported with a title.',
    ],
    'shelf_image_cache_mode' => [
        'name' => 'Image Cache Mode',
        'remark' => 'none: always show provider images; library: download images of titles on someone\'s shelf; all: download every imported image.',
    ],
    'shelf_auto_complete_percent' => [
        'name' => 'Auto Complete Percent',
        'remark' => 'A unit counts as watched once the recorded position reaches this percent of its length.',
    ],
    'shelf_sync_ongoing_enabled' => [
        'name' => 'Sync Ongoing Titles',
        'remark' => 'Refresh ongoing and upcoming titles from their providers on schedule.',
    ],
    'shelf_sync_ongoing_cron' => [
        'name' => 'Sync Ongoing Schedule',
        'remark' => 'Cron expression for refreshing ongoing titles from providers.',
    ],
    'shelf_advance_releases_cron' => [
        'name' => 'Advance Releases Schedule',
        'remark' => 'Cron expression for moving released-up-to forward from unit release times.',
    ],
    'shelf_release_reminders_enabled' => [
        'name' => 'Release Reminders',
        'remark' => 'Notify users when a new unit of a title they follow is released.',
    ],
    'shelf_release_reminders_cron' => [
        'name' => 'Release Reminders Schedule',
        'remark' => 'Cron expression for sending new-release reminders.',
    ],
    'shelf_infinite_scroll' => [
        'name' => 'Infinite Scroll',
        'remark' => 'Discover and My Shelf load the next page when scrolled to the end; off shows a Load More button.',
    ],
    'shelf_health_check_interval_minutes' => [
        'name' => 'Health Check Interval (minutes)',
        'remark' => 'How often scheduled monitoring runs the Shelf provider health check, in minutes. 0 turns the check off.',
    ],
];
