<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use PluginPlatform\Core\Models\BaseModel;

class ShelfPerson extends BaseModel
{
    use SoftDeletes;

    protected $table = 'shelf_people';

    public $entityKey = 'shelf_person';

    public $labelColumn = 'name';

    protected $casts = [
        'field_sources' => 'array',
        'birth_date' => 'date:Y-m-d',
    ];

    /** @return HasMany<ShelfCredit, $this> */
    public function credits(): HasMany
    {
        return $this->hasMany(ShelfCredit::class, 'person_id');
    }

    /** @return HasMany<ShelfImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ShelfImage::class, 'target_id')->where('target_type', 'person');
    }

    /** @return HasMany<ShelfExternalId, $this> */
    public function externalIds(): HasMany
    {
        return $this->hasMany(ShelfExternalId::class, 'target_id')->where('target_type', 'person');
    }
}
