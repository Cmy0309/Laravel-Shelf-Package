<?php

namespace PluginPlatform\Shelf\Models;

use PluginPlatform\Core\Models\BaseModel;

class ShelfTitlePlatform extends BaseModel
{
    protected $table = 'shelf_title_platforms';

    public $entityKey = 'shelf_title_platform';

    public $labelColumn = 'platform';

    protected $casts = ['is_available' => 'boolean'];
}
