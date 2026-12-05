<?php

namespace PluginPlatform\Shelf\Events\Title;

use PluginPlatform\Shelf\Events\Base\ShelfBaseEvent;
use PluginPlatform\Shelf\Models\ShelfTitle;

class CreateShelfTitleEvent extends ShelfBaseEvent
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
            'event' => 'created',
            'description' => __('shelf::log.create_title', ['name' => $this->title->name]),
            'properties' => [
                'attributes' => $this->title->toArray(),
            ],
            'logData' => ['log_action' => 'created'],
            'parentSubject' => null,
        ];
    }
}
