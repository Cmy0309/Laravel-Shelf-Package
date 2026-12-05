<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Value Map Status
 *
 * @key shelf_value_map_status
 */
enum ShelfValueMapStatus: string
{
    /**
     * @name Pending
     */
    case PENDING = 'pending';

    /**
     * @name Mapped
     */
    case MAPPED = 'mapped';

    /**
     * @name Ignored
     */
    case IGNORED = 'ignored';
}
