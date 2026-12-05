<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Sync Status
 *
 * @key shelf_sync_status
 */
enum ShelfSyncStatus: string
{
    /**
     * @name Success
     */
    case SUCCESS = 'success';

    /**
     * @name Partial
     */
    case PARTIAL = 'partial';

    /**
     * @name Failed
     */
    case FAILED = 'failed';
}
