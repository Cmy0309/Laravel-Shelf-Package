<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PluginPlatform\Core\Models\BaseModel;

class ShelfRun extends BaseModel
{
    protected $table = 'shelf_runs';

    public $entityKey = 'shelf_run';

    public $labelColumn = 'run_no';

    /** @return BelongsTo<ShelfUserTitle, $this> */
    public function userTitle(): BelongsTo
    {
        return $this->belongsTo(ShelfUserTitle::class, 'user_title_id');
    }

    /** @return BelongsTo<ShelfTitle, $this> */
    public function title(): BelongsTo
    {
        return $this->belongsTo(ShelfTitle::class, 'title_id');
    }

    /** @return HasMany<ShelfLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(ShelfLog::class, 'run_id');
    }

    /** @return BelongsTo<ShelfUnit, $this> */
    public function lastUnit(): BelongsTo
    {
        return $this->belongsTo(ShelfUnit::class, 'last_unit_id');
    }
}
