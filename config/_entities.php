<?php

use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfImage;
use PluginPlatform\Shelf\Models\ShelfLog;
use PluginPlatform\Shelf\Models\ShelfPerson;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfSyncRun;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfTitleGenre;
use PluginPlatform\Shelf\Models\ShelfTitleName;
use PluginPlatform\Shelf\Models\ShelfTitlePlatform;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Models\ShelfUserTitle;
use PluginPlatform\Shelf\Models\ShelfValueMap;

return [
    [
        'model_key' => ShelfCredit::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfCredit::class,
        'model_label' => ShelfCredit::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfExternalId::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfExternalId::class,
        'model_label' => ShelfExternalId::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfImage::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfImage::class,
        'model_label' => ShelfImage::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfLog::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfLog::class,
        'model_label' => ShelfLog::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfPerson::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfPerson::class,
        'model_label' => ShelfPerson::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfReleaseReport::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfReleaseReport::class,
        'model_label' => ShelfReleaseReport::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfRun::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfRun::class,
        'model_label' => ShelfRun::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfSeason::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfSeason::class,
        'model_label' => ShelfSeason::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfSyncRun::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfSyncRun::class,
        'model_label' => ShelfSyncRun::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfTitle::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfTitle::class,
        'model_label' => ShelfTitle::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfTitleGenre::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfTitleGenre::class,
        'model_label' => ShelfTitleGenre::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfTitleName::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfTitleName::class,
        'model_label' => ShelfTitleName::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfTitlePlatform::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfTitlePlatform::class,
        'model_label' => ShelfTitlePlatform::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfUnit::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfUnit::class,
        'model_label' => ShelfUnit::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfUserTitle::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfUserTitle::class,
        'model_label' => ShelfUserTitle::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
    [
        'model_key' => ShelfValueMap::getStaticPublicProperty('entityKey'),
        'model_class' => ShelfValueMap::class,
        'model_label' => ShelfValueMap::getStaticPublicProperty('labelColumn'),
        'status' => 1,
    ],
];
