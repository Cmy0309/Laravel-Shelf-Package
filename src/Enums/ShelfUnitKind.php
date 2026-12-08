<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Unit Kind
 *
 * @key shelf_unit_kind
 */
enum ShelfUnitKind: string
{
    /**
     * @name Episode
     */
    case EPISODE = 'episode';

    /**
     * @name Issue
     */
    case ISSUE = 'issue';

    /**
     * @name Chapter
     */
    case CHAPTER = 'chapter';

    /**
     * @name Track
     */
    case TRACK = 'track';
}
