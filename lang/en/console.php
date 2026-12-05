<?php

return [
    'sync_ongoing' => [
        'description' => 'Sync every unfinished Shelf title from its data sources.',
        'disabled' => 'The scheduled Shelf sync is turned off.',
        'success' => 'Synced :titles title(s): :changed changed, :failed failed.',
        'failed' => 'The Shelf sync failed.',
    ],
    'sync_title' => [
        'description' => 'Sync one Shelf title from its data sources.',
        'success' => 'Sync :status. Changed: :changes',
        'failed' => 'The title sync failed.',
    ],
    'advance_releases' => [
        'description' => 'Move released episodes forward from their release times.',
        'success' => ':count season(s) or title(s) moved forward.',
        'failed' => 'Moving releases forward failed.',
    ],
    'release_reminders' => [
        'description' => 'Tell users which episodes of the titles they follow were released.',
        'disabled' => 'Release reminders are turned off.',
        'success' => 'Reminders sent to :count user(s).',
        'failed' => 'Sending release reminders failed.',
    ],
];
