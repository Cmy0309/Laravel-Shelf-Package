<?php

use PluginPlatform\Shelf\Models\ShelfPerson;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;
use PluginPlatform\Shelf\Models\ShelfSyncRun;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUserTitle;
use PluginPlatform\Shelf\Models\ShelfValueMap;

// The catalogue (titles, people, value maps, ...) is shared by everyone: no row or column rules.
// shelf.record (a user's own shelf) is limited to the user's rows by the 'own' scope (column user_id); the services
// also always filter by the signed-in user, so even the 'all' scope never mixes another user's records into My Shelf.
return [
    'schema_version' => 2,
    'resources' => [
        'shelf.title' => [
            'model' => ShelfTitle::class,
            'global_scope' => true,
            'enforcement' => [
                'row' => 'disabled',
                'column' => 'disabled',
            ],
            'fallback' => [
                'row' => [
                    'scope' => null,
                ],
                'column' => [
                    'mode' => 'disabled',
                ],
            ],
            'protection' => [
                'mode' => 'none',
                'resolver' => null,
            ],
            'actions' => [
                'list' => [
                    'type' => 'read',
                ],
                'view' => [
                    'type' => 'read',
                ],
                'create' => [
                    'type' => 'create',
                ],
                'edit' => [
                    'type' => 'update',
                ],
                'delete' => [
                    'type' => 'delete',
                ],
                'import' => [
                    'type' => 'create',
                ],
                'sync' => [
                    'type' => 'execute',
                ],
                'merge' => [
                    'type' => 'execute',
                ],
            ],
            'scopes' => [],
            'metadata' => [
                'field_map' => [],
            ],
            'fields' => [],
        ],
        'shelf.person' => [
            'model' => ShelfPerson::class,
            'global_scope' => true,
            'enforcement' => [
                'row' => 'disabled',
                'column' => 'disabled',
            ],
            'fallback' => [
                'row' => [
                    'scope' => null,
                ],
                'column' => [
                    'mode' => 'disabled',
                ],
            ],
            'protection' => [
                'mode' => 'none',
                'resolver' => null,
            ],
            'actions' => [
                'view' => [
                    'type' => 'read',
                ],
                'edit' => [
                    'type' => 'update',
                ],
            ],
            'scopes' => [],
            'metadata' => [
                'field_map' => [],
            ],
            'fields' => [],
        ],
        'shelf.discover' => [
            'model' => ShelfTitle::class,
            'global_scope' => false,
            'enforcement' => [
                'row' => 'disabled',
                'column' => 'disabled',
            ],
            'fallback' => [
                'row' => [
                    'scope' => null,
                ],
                'column' => [
                    'mode' => 'disabled',
                ],
            ],
            'protection' => [
                'mode' => 'none',
                'resolver' => null,
            ],
            'actions' => [
                'view' => [
                    'type' => 'read',
                ],
            ],
            'scopes' => [],
            'metadata' => [
                'field_map' => [],
            ],
            'fields' => [],
        ],
        'shelf.record' => [
            'model' => ShelfUserTitle::class,
            'global_scope' => true,
            'enforcement' => [
                'row' => 'required',
                'column' => 'disabled',
            ],
            'fallback' => [
                'row' => [
                    'scope' => 'own',
                ],
                'column' => [
                    'mode' => 'disabled',
                ],
            ],
            'protection' => [
                'mode' => 'none',
                'resolver' => null,
            ],
            'actions' => [
                'list' => [
                    'type' => 'read',
                ],
                'view' => [
                    'type' => 'read',
                ],
                'create' => [
                    'type' => 'create',
                ],
                'edit' => [
                    'type' => 'update',
                ],
                'delete' => [
                    'type' => 'delete',
                ],
            ],
            'scopes' => [
                'own' => [
                    'type' => 'column',
                    'resolver' => null,
                    'config' => [
                        'column' => 'user_id',
                    ],
                ],
                'all' => [
                    'type' => 'all',
                    'resolver' => null,
                ],
            ],
            'metadata' => [
                'field_map' => [],
            ],
            'fields' => [],
        ],
        'shelf.release_report' => [
            'model' => ShelfReleaseReport::class,
            'global_scope' => true,
            'enforcement' => [
                'row' => 'disabled',
                'column' => 'disabled',
            ],
            'fallback' => [
                'row' => [
                    'scope' => null,
                ],
                'column' => [
                    'mode' => 'disabled',
                ],
            ],
            'protection' => [
                'mode' => 'none',
                'resolver' => null,
            ],
            'actions' => [
                'list' => [
                    'type' => 'read',
                ],
                'create' => [
                    'type' => 'create',
                ],
                'handle' => [
                    'type' => 'transition',
                ],
            ],
            'scopes' => [],
            'metadata' => [
                'field_map' => [],
            ],
            'fields' => [],
        ],
        'shelf.value_map' => [
            'model' => ShelfValueMap::class,
            'global_scope' => true,
            'enforcement' => [
                'row' => 'disabled',
                'column' => 'disabled',
            ],
            'fallback' => [
                'row' => [
                    'scope' => null,
                ],
                'column' => [
                    'mode' => 'disabled',
                ],
            ],
            'protection' => [
                'mode' => 'none',
                'resolver' => null,
            ],
            'actions' => [
                'list' => [
                    'type' => 'read',
                ],
                'edit' => [
                    'type' => 'update',
                ],
            ],
            'scopes' => [],
            'metadata' => [
                'field_map' => [],
            ],
            'fields' => [],
        ],
        'shelf.sync_run' => [
            'model' => ShelfSyncRun::class,
            'global_scope' => true,
            'enforcement' => [
                'row' => 'disabled',
                'column' => 'disabled',
            ],
            'fallback' => [
                'row' => [
                    'scope' => null,
                ],
                'column' => [
                    'mode' => 'disabled',
                ],
            ],
            'protection' => [
                'mode' => 'none',
                'resolver' => null,
            ],
            'actions' => [
                'list' => [
                    'type' => 'read',
                ],
            ],
            'scopes' => [],
            'metadata' => [
                'field_map' => [],
            ],
            'fields' => [],
        ],
    ],
];
