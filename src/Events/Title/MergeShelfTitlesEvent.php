<?php

namespace PluginPlatform\Shelf\Events\Title;

use PluginPlatform\Shelf\Events\Base\ShelfBaseEvent;
use PluginPlatform\Shelf\Models\ShelfTitle;

class MergeShelfTitlesEvent extends ShelfBaseEvent
{
    public function __construct(public ShelfTitle $title, public int $mergedTitleId = 0, public string $mergedTitleName = '')
    {
        parent::__construct();
    }

    public function getLogData(): array
    {
        return [
            'subject' => $this->title,
            'logName' => $this->logName,
            'event' => 'merged',
            'description' => __('shelf::log.merge_titles', ['name' => $this->title->name]),
            'properties' => [
                'attributes' => $this->title->toArray(),
                'merged_title_id' => $this->mergedTitleId,
                'merged_title_name' => $this->mergedTitleName,
            ],
            'logData' => ['log_action' => 'merged'],
            'parentSubject' => null,
        ];
    }
}
