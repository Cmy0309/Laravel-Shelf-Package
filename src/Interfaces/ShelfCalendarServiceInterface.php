<?php

namespace PluginPlatform\Shelf\Interfaces;

interface ShelfCalendarServiceInterface
{
    /** Units released in [from, to], grouped by date; scope 'mine' (followed titles) or 'all'. */
    public function getShelfCalendar(array $data): array;
}
