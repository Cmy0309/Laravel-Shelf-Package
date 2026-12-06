<?php

namespace PluginPlatform\Shelf\Models;

use PluginPlatform\Core\Models\BaseModel;

class ShelfExternalId extends BaseModel
{
    protected $table = 'shelf_external_ids';

    public $entityKey = 'shelf_external_id';

    public $labelColumn = 'external_id';

    protected $casts = [
        'is_primary' => 'boolean',
        'last_synced_at' => 'datetime',
        'rating' => 'float',
        'rating_count' => 'integer',
    ];
}
