<?php

namespace App\Support;

/**
 * The picture in the community pages' header banner. Post cards without a picture of their own
 * show it too. It is a file on this site (public/assets/images/community), in two sizes: nothing
 * is loaded from another site.
 */
final class CommunityBanner
{
    /**
     * The picture for a display width (pixels): the large file for the banner, the small one for cards.
     */
    public static function url(int $width = 1920): string
    {
        return asset($width > 800 ? 'assets/images/community/banner-1920.jpg' : 'assets/images/community/banner-800.jpg');
    }
}
