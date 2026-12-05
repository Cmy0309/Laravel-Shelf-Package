<?php

namespace PluginPlatform\Shelf\Events\Title;

use PluginPlatform\Shelf\Events\Base\ShelfBaseEvent;
use PluginPlatform\Shelf\Models\ShelfTitle;

class DeleteShelfTitleEvent extends ShelfBaseEvent
{
    public function __construct(public ShelfTitle $title)
    {
        parent::__construct();
    }

    public function getLogData(): array
    {
        return [
            'subject' => $this->title,
            'logName' => $this->logName,
            'event' => 'deleted',
            'description' => __('shelf::log.delete_title', ['name' => $this->title->name]),
            'properties' => [
                'attributes' => $this->title->toArray(),
            ],
            'logData' => ['log_action' => 'deleted'],
            'parentSubject' => null,
        ];
    }
}
