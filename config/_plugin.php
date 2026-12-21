<?php

// Private plugin with its own repositories; it is not listed in the company Plugin Registry.
return [
    'schema_version' => 1,
    'slug' => 'shelf',
    'name' => 'Shelf',
    'plugin_name_lower' => 'shelf',
    'description' => 'Personal watch history: titles, seasons, release schedules, runs and episode logs.',
    'type' => 'plugin-platform-plugin',
    'priority' => 9100,
    'backend_repository' => 'Cmy0309/Laravel-Shelf-Package',
    'frontend_repository' => 'Cmy0309/Vue-3-Shelf-Package',
    'backend_package_name' => 'plugin-platform/shelf',
    'frontend_package_name' => '@plugin-platform/shelf-ui',
    'frontend_version_constraint' => '^1.0.0',
    'backend_dependencies' => [
        [
            'package' => 'plugin-platform/core',
            'constraint' => '^1.5.1',
            'required' => true,
        ],
        [
            'package' => 'plugin-platform/reference-data',
            'constraint' => '^1.0.0',
            'required' => true,
        ],
    ],
    'frontend_dependencies' => [
        [
            'package' => '@plugin-platform/core-ui',
            'constraint' => '^1.5.4',
            'required' => true,
        ],
    ],
];
