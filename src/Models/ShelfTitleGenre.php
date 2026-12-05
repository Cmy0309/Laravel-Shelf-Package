<?php

namespace PluginPlatform\Shelf\Models;

use PluginPlatform\Core\Models\BaseModel;

class ShelfTitleGenre extends BaseModel
{
    protected $table = 'shelf_title_genres';

    public $entityKey = 'shelf_title_genre';

    public $labelColumn = 'genre';
}
