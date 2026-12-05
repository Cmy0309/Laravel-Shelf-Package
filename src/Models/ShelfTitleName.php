<?php

namespace PluginPlatform\Shelf\Models;

use PluginPlatform\Core\Models\BaseModel;

class ShelfTitleName extends BaseModel
{
    protected $table = 'shelf_title_names';

    public $entityKey = 'shelf_title_name';

    public $labelColumn = 'name';

    protected $casts = ['is_primary' => 'boolean'];
}
