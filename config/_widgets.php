<?php

/*
 * Dashboard widgets of the signed-in user: continue watching, and episodes out today / in the next 7 days /
 * yesterday. The frontend registers the same components in src/bootPlugin.js.
 */
return [
    [
        'name' => 'Shelf Continue Watching',
        'component' => 'Shelf/ShelfContinueWidget',
        'default_width' => 6,
        'default_height' => 6,
        'min_width' => 4,
        'min_height' => 4,
        'is_active' => true,
    ],
    [
        'name' => 'Shelf New Episodes',
        'component' => 'Shelf/ShelfReleasesWidget',
        'default_width' => 4,
        'default_height' => 6,
        'min_width' => 3,
        'min_height' => 4,
        'is_active' => true,
    ],
];
