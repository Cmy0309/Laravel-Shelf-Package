<?php

/*
 * In-app reminder that units of followed titles were released (shelf:release-reminders). One plain-text row:
 * every text channel (in-app, web push...) shares it; the link opens the release calendar.
 */
return [
    [
        'key' => 'shelf.release',
        'channel' => 'text',
        'content_type' => 'text',
        'subject' => 'shelf::notification.release.subject',
        'message' => 'shelf::notification.release.message',
        'locale' => 'en',
        'version' => 'v1',
        'metadata' => [],
        'category' => 'shelf',
        'link' => [
            'permission' => 'shelf_calendar:view',
        ],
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
        ],
    ],
];
