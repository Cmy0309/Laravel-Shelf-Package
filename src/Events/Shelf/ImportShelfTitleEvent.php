<?php

namespace PluginPlatform\Shelf\Events\Shelf;

use PluginPlatform\Shelf\Events\Base\ShelfBaseEvent;
use PluginPlatform\Shelf\Models\ShelfTitle;

class ImportShelfTitleEvent extends ShelfBaseEvent
{
    public function __construct(public ShelfTitle $title, public string $provider = '')
    {
        parent::__construct();
    }

    public function getLogData(): array
    {
        return [
            'subject' => $this->title,
            'logName' => $this->logName,
            'event' => 'imported',
            'description' => __('shelf::log.import_title', ['name' => $this->title->name]),
            'properties' => [
                'attributes' => $this->title->toArray(),
                'provider' => $this->provider,
            ],
            'logData' => ['log_action' => 'imported'],
            'parentSubject' => null,
        ];
    }
}
