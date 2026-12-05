<?php

namespace PluginPlatform\Shelf\Events\ReleaseReport;

use PluginPlatform\Shelf\Events\Base\ShelfBaseEvent;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;

class HandleShelfReleaseReportEvent extends ShelfBaseEvent
{
    public function __construct(public ShelfReleaseReport $report)
    {
        parent::__construct();
    }

    public function getLogData(): array
    {
        return [
            'subject' => $this->report,
            'logName' => $this->logName,
            'event' => 'handled',
            'description' => __('shelf::log.handle_release_report', ['name' => $this->report->reported_up_to]),
            'properties' => [
                'attributes' => $this->report->toArray(),
            ],
            'logData' => ['log_action' => 'handled'],
            'parentSubject' => null,
        ];
    }
}
