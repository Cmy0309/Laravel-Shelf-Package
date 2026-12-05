<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Target Type
 *
 * @key shelf_target_type
 */
enum ShelfTargetType: string
{
    /**
     * @name Title
     */
    case TITLE = 'title';

    /**
     * @name Season
     */
    case SEASON = 'season';

    /**
     * @name Unit
     */
    case UNIT = 'unit';

    /**
     * @name Person
     */
    case PERSON = 'person';
}
