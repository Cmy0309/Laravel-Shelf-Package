<?php

namespace PluginPlatform\Shelf\Events\Title;

use PluginPlatform\Shelf\Events\Base\ShelfBaseEvent;
use PluginPlatform\Shelf\Models\ShelfSeason;

class EditShelfSeasonEvent extends ShelfBaseEvent
{
    public function __construct(public ShelfSeason $season)
    {
        parent::__construct();
    }

    public function getLogData(): array
    {
        return [
            'subject' => $this->season,
            'logName' => $this->logName,
            'event' => 'updated',
            'description' => __('shelf::log.edit_season', ['name' => $this->season->name ?? (string) $this->season->season_no]),
            'properties' => [
                'attributes' => $this->season->toArray(),
            ],
            'logData' => ['log_action' => 'updated'],
            'parentSubject' => null,
        ];
    }
}
