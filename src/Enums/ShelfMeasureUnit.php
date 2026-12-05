<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Measure Unit
 *
 * @key shelf_measure_unit
 */
enum ShelfMeasureUnit: string
{
    /**
     * @name Second
     */
    case SECOND = 'second';

    /**
     * @name Page
     */
    case PAGE = 'page';

    /**
     * @name Percent
     */
    case PERCENT = 'percent';

    /**
     * @name Chapter
     */
    case CHAPTER = 'chapter';
}
