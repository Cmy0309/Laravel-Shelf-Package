<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PluginPlatform\Core\Models\BaseModel;

class ShelfUnit extends BaseModel
{
    protected $table = 'shelf_units';

    public $entityKey = 'shelf_unit';

    public $labelColumn = 'label';

    protected $casts = [
        'field_sources' => 'array',
        'counts_toward_progress' => 'boolean',
        'release_at' => 'datetime',
    ];

    /** @return BelongsTo<ShelfSeason, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(ShelfSeason::class, 'season_id');
    }

    /** @return BelongsTo<ShelfTitle, $this> */
    public function title(): BelongsTo
    {
        return $this->belongsTo(ShelfTitle::class, 'title_id');
    }
}
