<?php

use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfTitleGenre;
use PluginPlatform\Shelf\Models\ShelfTitlePlatform;

return [
    [
        'key' => 'shelf_title_type',
        'name' => 'Shelf Title Type',
        'status' => 1,
        'creatable' => 1,
        'model' => ShelfTitle::class,
        'column' => 'type',
        'type' => 'string',
        'depends_on' => [
            'category',
        ],
        'remark' => 'Type of a work; depends on its category.',
        'cross_plugin' => false,
        'data' => [
            [
                'value' => 'drama',
                'status' => 1,
                'color' => '#2563eb',
                'conditions' => [
                    'category' => 'video',
                ],
            ],
            [
                'value' => 'movie',
                'status' => 1,
                'color' => '#dc2626',
                'conditions' => [
                    'category' => 'video',
                ],
            ],
            [
                'value' => 'anime',
                'status' => 1,
                'color' => '#db2777',
                'conditions' => [
                    'category' => 'video',
                ],
            ],
            [
                'value' => 'variety',
                'status' => 1,
                'color' => '#ea580c',
                'conditions' => [
                    'category' => 'video',
                ],
            ],
            [
                'value' => 'short_drama',
                'status' => 1,
                'color' => '#7c3aed',
                'conditions' => [
                    'category' => 'video',
                ],
            ],
            [
                'value' => 'mv',
                'status' => 1,
                'color' => '#0891b2',
                'conditions' => [
                    'category' => 'video',
                ],
            ],
            [
                'value' => 'documentary',
                'status' => 1,
                'color' => '#16a34a',
                'conditions' => [
                    'category' => 'video',
                ],
            ],
        ],
    ],
    [
        'key' => 'shelf_genre',
        'name' => 'Shelf Genre',
        'status' => 1,
        'creatable' => 1,
        'model' => ShelfTitleGenre::class,
        'column' => 'genre',
        'type' => 'string',
        'remark' => 'Genres of a work.',
        'cross_plugin' => false,
        'data' => [
            [
                'value' => 'action',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'adventure',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'animation',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'comedy',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'crime',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'documentary',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'drama',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'family',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'fantasy',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'history',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'costume',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'wuxia',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'xianxia',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'horror',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'music',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'mystery',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'romance',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'sci_fi',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'thriller',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'war',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'western',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'reality',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'talk',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'kids',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'sports',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'slice_of_life',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'school',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'urban',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'suspense',
                'status' => 1,
                'color' => '',
            ],
        ],
    ],
    [
        'key' => 'shelf_platform',
        'name' => 'Shelf Platform',
        'status' => 1,
        'creatable' => 1,
        'model' => ShelfTitlePlatform::class,
        'column' => 'platform',
        'type' => 'string',
        'remark' => 'Where a work can be watched.',
        'cross_plugin' => false,
        'data' => [
            [
                'value' => 'netflix',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'disney_plus',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'prime_video',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'apple_tv',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'hbo_max',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'iqiyi',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'tencent_video',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'youku',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'mango_tv',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'bilibili',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'viu',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'wetv',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'crunchyroll',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'youtube',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'cinema',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'tv',
                'status' => 1,
                'color' => '',
            ],
        ],
    ],
    [
        'key' => 'shelf_credit_role',
        'name' => 'Shelf Credit Role',
        'status' => 1,
        'creatable' => 1,
        'model' => ShelfCredit::class,
        'column' => 'role',
        'type' => 'string',
        'remark' => 'Role of a person in a work.',
        'cross_plugin' => false,
        'data' => [
            [
                'value' => 'actor',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'director',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'writer',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'voice_actor',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'host',
                'status' => 1,
                'color' => '',
            ],
            [
                'value' => 'guest',
                'status' => 1,
                'color' => '',
            ],
        ],
    ],
];
