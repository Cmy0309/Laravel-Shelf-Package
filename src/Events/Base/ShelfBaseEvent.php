<?php

namespace PluginPlatform\Shelf\Events\Base;

use PluginPlatform\Core\Events\BaseLoggableEvent;

abstract class ShelfBaseEvent extends BaseLoggableEvent
{
    public string $logName = 'shelf';

    public function __construct()
    {
        parent::__construct();
    }
}
