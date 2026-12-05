<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Report Status
 *
 * @key shelf_report_status
 */
enum ShelfReportStatus: string
{
    /**
     * @name Pending
     */
    case PENDING = 'pending';

    /**
     * @name Accepted
     */
    case ACCEPTED = 'accepted';

    /**
     * @name Rejected
     */
    case REJECTED = 'rejected';
}
