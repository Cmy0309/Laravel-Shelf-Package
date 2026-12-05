<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PluginPlatform\Core\Models\BaseModel;

class ShelfUserTitle extends BaseModel
{
    protected $table = 'shelf_user_titles';

    public $entityKey = 'shelf_user_title';

    public $labelColumn = 'status';

    protected $casts = ['is_favorite' => 'boolean'];

    /** @return BelongsTo<ShelfTitle, $this> */
    public function title(): BelongsTo
    {
        return $this->belongsTo(ShelfTitle::class, 'title_id');
    }

    /** @return HasMany<ShelfRun, $this> */
    public function runs(): HasMany
    {
        return $this->hasMany(ShelfRun::class, 'user_title_id')->orderBy('run_no');
    }

    /** @return BelongsTo<ShelfRun, $this> */
    public function currentRun(): BelongsTo
    {
        return $this->belongsTo(ShelfRun::class, 'current_run_id');
    }
}
