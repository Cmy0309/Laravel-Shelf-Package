<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Image Kind
 *
 * @key shelf_image_kind
 */
enum ShelfImageKind: string
{
    /**
     * @name Poster
     */
    case POSTER = 'poster';

    /**
     * @name Backdrop
     */
    case BACKDROP = 'backdrop';

    /**
     * @name Banner
     */
    case BANNER = 'banner';

    /**
     * @name Logo
     */
    case LOGO = 'logo';

    /**
     * @name Still
     */
    case STILL = 'still';

    /**
     * @name Avatar
     */
    case AVATAR = 'avatar';
}
