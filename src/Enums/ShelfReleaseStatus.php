<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Release Status
 *
 * @key shelf_release_status
 */
enum ShelfReleaseStatus: string
{
    /**
     * @name Upcoming
     */
    case UPCOMING = 'upcoming';

    /**
     * @name Ongoing
     */
    case ONGOING = 'ongoing';

    /**
     * @name Hiatus
     */
    case HIATUS = 'hiatus';

    /**
     * @name Completed
     */
    case COMPLETED = 'completed';

    /**
     * @name Cancelled
     */
    case CANCELLED = 'cancelled';
}
