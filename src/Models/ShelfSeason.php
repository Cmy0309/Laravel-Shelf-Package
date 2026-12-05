<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PluginPlatform\Core\Models\BaseModel;

class ShelfSeason extends BaseModel
{
    protected $table = 'shelf_seasons';

    public $entityKey = 'shelf_season';

    public $labelColumn = 'name';

    protected $casts = [
        'field_sources' => 'array',
        'first_release_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'released_up_to_at' => 'datetime',
    ];

    /** @return BelongsTo<ShelfTitle, $this> */
    public function title(): BelongsTo
    {
        return $this->belongsTo(ShelfTitle::class, 'title_id');
    }

    /** @return HasMany<ShelfUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(ShelfUnit::class, 'season_id')->orderBy('sort');
    }
}
