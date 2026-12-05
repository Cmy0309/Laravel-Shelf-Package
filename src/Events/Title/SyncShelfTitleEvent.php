<?php

namespace PluginPlatform\Shelf\Events\Title;

use PluginPlatform\Shelf\Events\Base\ShelfBaseEvent;
use PluginPlatform\Shelf\Models\ShelfTitle;

class SyncShelfTitleEvent extends ShelfBaseEvent
{
    public function __construct(public ShelfTitle $title, public array $changes = [])
    {
        parent::__construct();
    }

    public function getLogData(): array
    {
        return [
            'subject' => $this->title,
            'logName' => $this->logName,
            'event' => 'synced',
            'description' => __('shelf::log.sync_title', ['name' => $this->title->name]),
            'properties' => [
                'attributes' => $this->title->toArray(),
                'changes' => $this->changes,
            ],
            'logData' => ['log_action' => 'synced'],
            'parentSubject' => null,
        ];
    }
}
