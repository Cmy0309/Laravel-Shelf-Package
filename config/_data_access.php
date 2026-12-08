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
            'fields' => [
                'original_name' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'genres' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'language' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'name' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'type' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'release_status' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'country' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'year' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'primary_provider' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'first_release_date' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'updated_at' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
            ],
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
            'fields' => [
                'id' => [
                    'abilities' => [
                        'view' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'name' => [
                    'abilities' => [
                        'view' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'original_name' => [
                    'abilities' => [
                        'view' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'birth_date' => [
                    'abilities' => [
                        'view' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'known_for_role' => [
                    'abilities' => [
                        'view' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'field_sources' => [
                    'abilities' => [
                        'view' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'avatar_url' => [
                    'abilities' => [
                        'view' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'external_ids' => [
                    'abilities' => [
                        'view' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
            ],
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
            'fields' => [
                'id' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'name' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'original_name' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'category' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'type' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'year' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'country' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'release_status' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'first_release_date' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'total_units' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'released_units' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'release_complete' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'released_today' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'counted_units' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'poster_url' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'backdrop_url' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'primary_provider' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'my' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'refs' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'in_library' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'title_id' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'providers' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
            ],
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
                // The title's fields, filtered through the record's title relation.
                'field_map' => [
                    'title.name' => 'name',
                    'title.original_name' => 'original_name',
                    'title.type' => 'type',
                    'title.country' => 'country',
                    'title.release_status' => 'release_status',
                    'title.year' => 'year',
                    'title.first_release_date' => 'first_release_date',
                ],
            ],
            'fields' => [
                'is_favorite' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'original_name' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'next_unit' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'status' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'rating' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'name' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'type' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'country' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'release_status' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'year' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'first_release_date' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'created_at' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'updated_at' => [
                    'abilities' => [
                        'view' => true,
                        'create' => true,
                        'edit' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
            ],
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
            'fields' => [
                'season_id' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'title_name' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'season_no' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'released_up_to' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'unit_count' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'reported_by' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'handled_by' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'status' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'is_pending' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'reported_up_to' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'created_at' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'handled_at' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
            ],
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
            'fields' => [
                'external_label' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'dictionary_value' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'last_seen_at' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'provider' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'kind' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'external_value' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'status' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'hit_count' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'updated_at' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
            ],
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
            'fields' => [
                'title_count' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'changed_count' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'failed_count' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'message' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'finished_at' => [
                    'abilities' => [
                        'view' => true,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'trigger' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'status' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
                'started_at' => [
                    'abilities' => [
                        'view' => true,
                        'create' => false,
                        'edit' => false,
                    ],
                    'access' => [
                        'mode' => 'optional',
                        'resolver' => null,
                        'requirements' => [
                        ],
                    ],
                ],
            ],
        ],
    ],
];
