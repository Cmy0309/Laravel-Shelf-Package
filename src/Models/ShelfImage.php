<?php

namespace PluginPlatform\Shelf\Models;

use PluginPlatform\Core\Models\BaseModel;

class ShelfImage extends BaseModel
{
    protected $table = 'shelf_images';

    public $entityKey = 'shelf_image';

    public $labelColumn = 'kind';

    protected $casts = ['is_primary' => 'boolean'];
}
