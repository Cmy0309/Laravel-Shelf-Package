<?php

namespace PluginPlatform\Shelf\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PluginPlatform\Core\Models\BaseModel;

class ShelfCredit extends BaseModel
{
    protected $table = 'shelf_credits';

    public $entityKey = 'shelf_credit';

    public $labelColumn = 'role';

    /** @return BelongsTo<ShelfPerson, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(ShelfPerson::class, 'person_id');
    }

    /** @return BelongsTo<ShelfTitle, $this> */
    public function title(): BelongsTo
    {
        return $this->belongsTo(ShelfTitle::class, 'title_id');
    }
}
