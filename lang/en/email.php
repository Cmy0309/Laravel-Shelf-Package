<?php

return [
    'subjects' => [
        'release' => 'New episodes of {{ count }} title(s) you follow',
    ],

    // Lines of the in-app release message (resources/views/emails/release_text.blade.php).
    'release_text' => [
        'total' => ':count released unit(s) in total.',
        'calendar' => 'Release calendar: :url',
    ],

    // Names of notifications in the notification list: {plugin}::email.notifications.{notification key}.name.
    'notifications' => [
        'shelf' => [
            'release' => [
                'name' => 'Shelf Release Reminder',
            ],
        ],
    ],
];
