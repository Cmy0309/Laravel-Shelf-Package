<?php

namespace PluginPlatform\Shelf\Enums;

/**
 * @name Shelf Image Source
 *
 * @key shelf_image_source
 */
enum ShelfImageSource: string
{
    /**
     * @name Provider
     */
    case PROVIDER = 'provider';

    /**
     * @name Cached
     */
    case CACHED = 'cached';

    /**
     * @name Uploaded
     */
    case UPLOADED = 'uploaded';
}
