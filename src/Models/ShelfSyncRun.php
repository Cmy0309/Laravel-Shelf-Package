<?php

namespace PluginPlatform\Shelf\Models;

use PluginPlatform\Core\Models\BaseModel;

class ShelfSyncRun extends BaseModel
{
    protected $table = 'shelf_sync_runs';

    public $entityKey = 'shelf_sync_run';

    public $labelColumn = 'trigger';

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];
}
