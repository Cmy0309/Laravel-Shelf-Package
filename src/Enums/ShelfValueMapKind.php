<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Value Map Kind
 *
 * @key shelf_value_map_kind
 */
enum ShelfValueMapKind: string
{
    /**
     * @name Type
     */
    case TYPE = 'type';

    /**
     * @name Genre
     */
    case GENRE = 'genre';

    /**
     * @name Country
     */
    case COUNTRY = 'country';

    /**
     * @name Language
     */
    case LANGUAGE = 'language';

    /**
     * @name Credit Role
     */
    case CREDIT_ROLE = 'credit_role';

    /**
     * @name Platform
     */
    case PLATFORM = 'platform';
}
