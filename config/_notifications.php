<?php

/*
 * In-app reminder that units of followed titles were released (shelf:release-reminders).
 */
return [
    [
        'key' => 'shelf.release',
        'channel' => 'in_app',
        'blade_view' => 'shelf::notifications.release_text',
        'content_type' => 'text',
        'locale' => 'en',
        'version' => 'v1',
        'metadata' => [],
        'category' => 'shelf',
        'subject' => 'shelf::email.subjects.release',
        'variables' => [
            'count' => [
                'type' => 'text',
                'example' => '2',
                'description' => 'Number of released units',
            ],
            'titles' => [
                'type' => 'text',
                'example' => 'Frieren EP12',
                'description' => 'One line per released unit',
            ],
            'url' => [
                'type' => 'text',
                'example' => '/shelf_calendar',
                'description' => 'Link to the release calendar',
            ],
        ],
    ],
];
