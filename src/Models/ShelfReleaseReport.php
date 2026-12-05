<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PluginPlatform\Core\Models\BaseModel;

class ShelfReleaseReport extends BaseModel
{
    protected $table = 'shelf_release_reports';

    public $entityKey = 'shelf_release_report';

    public $labelColumn = 'reported_up_to';

    protected $casts = ['handled_at' => 'datetime'];

    /** @return BelongsTo<ShelfSeason, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(ShelfSeason::class, 'season_id');
    }
}
