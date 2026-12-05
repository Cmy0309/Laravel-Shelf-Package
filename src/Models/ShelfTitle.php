<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use PluginPlatform\Core\Models\BaseModel;

/**
 * A work on the shared shelf catalogue (drama, movie, anime, ...). field_sources records, per field, whether the value
 * came from a provider or was typed by hand (a manual value is never overwritten by a sync).
 */
class ShelfTitle extends BaseModel
{
    use SoftDeletes;

    protected $table = 'shelf_titles';

    public $entityKey = 'shelf_title';

    public $labelColumn = 'name';

    protected $casts = [
        'field_sources' => 'array',
        'extra' => 'array',
        'first_release_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'popularity' => 'float',
    ];

    /** @return HasMany<ShelfTitleName, $this> */
    public function names(): HasMany
    {
        return $this->hasMany(ShelfTitleName::class, 'title_id');
    }

    /** @return HasMany<ShelfTitleGenre, $this> */
    public function genres(): HasMany
    {
        return $this->hasMany(ShelfTitleGenre::class, 'title_id');
    }

    /** @return HasMany<ShelfTitlePlatform, $this> */
    public function platforms(): HasMany
    {
        return $this->hasMany(ShelfTitlePlatform::class, 'title_id');
    }

    /** @return HasMany<ShelfSeason, $this> */
    public function seasons(): HasMany
    {
        return $this->hasMany(ShelfSeason::class, 'title_id')->orderBy('sort')->orderBy('season_no');
    }

    /** @return HasMany<ShelfUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(ShelfUnit::class, 'title_id');
    }

    /** @return HasMany<ShelfCredit, $this> */
    public function credits(): HasMany
    {
        return $this->hasMany(ShelfCredit::class, 'title_id')->orderBy('sort');
    }

    /** @return HasMany<ShelfImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ShelfImage::class, 'target_id')->where('target_type', 'title');
    }

    /** @return HasMany<ShelfExternalId, $this> */
    public function externalIds(): HasMany
    {
        return $this->hasMany(ShelfExternalId::class, 'target_id')->where('target_type', 'title');
    }

    /** @return HasMany<ShelfUserTitle, $this> */
    public function userTitles(): HasMany
    {
        return $this->hasMany(ShelfUserTitle::class, 'title_id');
    }
}
