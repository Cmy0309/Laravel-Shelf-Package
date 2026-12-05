<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf User Title Status
 *
 * @key shelf_user_title_status
 */
enum ShelfUserTitleStatus: string
{
    /**
     * @name Interested
     */
    case INTERESTED = 'interested';

    /**
     * @name Waiting For Release
     */
    case WAITING = 'waiting';

    /**
     * @name In Progress
     */
    case IN_PROGRESS = 'in_progress';

    /**
     * @name Dropped
     */
    case DROPPED = 'dropped';

    /**
     * @name Completed
     */
    case COMPLETED = 'completed';
}
