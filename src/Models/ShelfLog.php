<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PluginPlatform\Core\Models\BaseModel;

class ShelfLog extends BaseModel
{
    protected $table = 'shelf_logs';

    public $entityKey = 'shelf_log';

    public $labelColumn = 'unit_id';

    protected $casts = ['is_completed' => 'boolean'];

    /** @return BelongsTo<ShelfRun, $this> */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ShelfRun::class, 'run_id');
    }

    /** @return BelongsTo<ShelfUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(ShelfUnit::class, 'unit_id');
    }
}
