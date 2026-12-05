<?php

namespace PluginPlatform\Shelf\Models;

use PluginPlatform\Core\Models\BaseModel;

class ShelfValueMap extends BaseModel
{
    protected $table = 'shelf_value_maps';

    public $entityKey = 'shelf_value_map';

    public $labelColumn = 'external_value';

    protected $casts = ['last_seen_at' => 'datetime'];
}
