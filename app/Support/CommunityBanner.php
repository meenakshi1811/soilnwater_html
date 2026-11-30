<?php

namespace App\Support;

/**
 * The picture in the community pages' header banner. Post cards without a picture of their own
 * show it too.
 */
final class CommunityBanner
{
    private const IMAGE = 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b';

    /**
     * The picture at a width (pixels): the banner uses it wide, cards smaller.
     */
    public static function url(int $width = 1920): string
    {
        return self::IMAGE.'?auto=format&fit=crop&w='.$width.'&q=80';
    }
}
