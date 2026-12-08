<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Unit Variant
 *
 * @key shelf_unit_variant
 */
enum ShelfUnitVariant: string
{
    /**
     * @name Regular
     */
    case REGULAR = 'regular';

    /**
     * @name Special
     */
    case SPECIAL = 'special';

    /**
     * @name Extra
     */
    case EXTRA = 'extra';

    /**
     * @name OVA
     */
    case OVA = 'ova';

    /**
     * @name Recap
     */
    case RECAP = 'recap';
}
