<?php

namespace PluginPlatform\Shelf\Events\Shelf;

use PluginPlatform\Shelf\Events\Base\ShelfBaseEvent;
use PluginPlatform\Shelf\Models\ShelfTitle;

class EditShelfTitleEvent extends ShelfBaseEvent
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
            'event' => 'updated',
            'description' => __('shelf::log.edit_title', ['name' => $this->title->name]),
            'properties' => [
                'attributes' => $this->title->toArray(),
            ],
            'logData' => ['log_action' => 'updated'],
            'parentSubject' => null,
        ];
    }
}
