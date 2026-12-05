<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Run Status
 *
 * @key shelf_run_status
 */
enum ShelfRunStatus: string
{
    /**
     * @name In Progress
     */
    case IN_PROGRESS = 'in_progress';

    /**
     * @name Completed
     */
    case COMPLETED = 'completed';

    /**
     * @name Dropped
     */
    case DROPPED = 'dropped';
}
