<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Favourite State
 *
 * @key shelf_favorite_state
 */
enum ShelfFavoriteState: int
{
    /**
     * @name Favourite
     */
    case FAVORITE = 1;

    /**
     * @name Not Favourite
     */
    case NOT_FAVORITE = 0;
}
