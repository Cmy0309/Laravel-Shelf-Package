<?php

// Local-only private plugin: no remote repositories and it is not listed in the Plugin Registry.
return [
    'schema_version' => 1,
    'slug' => 'shelf',
    'name' => 'Shelf',
    'plugin_name_lower' => 'shelf',
    'description' => 'Personal watch history: titles, seasons, release schedules, runs and episode logs.',
    'type' => 'plugin-platform-plugin',
    'priority' => 9100,
    'backend_repository' => null,
    'frontend_repository' => null,
    'backend_package_name' => 'plugin-platform/shelf',
    'frontend_package_name' => '@plugin-platform/shelf-ui',
    'frontend_version_constraint' => '^1.0.0',
    'backend_dependencies' => [
        [
            'package' => 'plugin-platform/core',
            'constraint' => '^1.3.0',
            'required' => true,
        ],
    ],
    'frontend_dependencies' => [
        [
            'package' => '@plugin-platform/core-ui',
            'constraint' => '^1.2.0',
            'required' => true,
        ],
    ],
];
