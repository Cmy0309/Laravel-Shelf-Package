<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Category
 *
 * @key shelf_category
 */
enum ShelfCategory: string
{
    /**
     * @name Video
     */
    case VIDEO = 'video';

    /**
     * @name Reading
     */
    case READING = 'reading';

    /**
     * @name Audio
     */
    case AUDIO = 'audio';
}
