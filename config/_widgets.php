<?php

/*
 * Dashboard widget: continue watching and today's releases of the signed-in user.
 * The frontend registers 'Shelf/ShelfContinueWidget' in src/bootPlugin.js.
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
];
