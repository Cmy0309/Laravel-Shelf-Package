<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Value Source
 *
 * @key shelf_value_source
 */
enum ShelfValueSource: string
{
    /**
     * @name Provider
     */
    case PROVIDER = 'provider';

    /**
     * @name Manual
     */
    case MANUAL = 'manual';
}
