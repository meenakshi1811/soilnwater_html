<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Card data shared by the vendor, consultant and service provider listing cards.
 *
 * Callers pass what differs between the three (their products/services and how an
 * item's image and category are read); the cover, avatar, location, labels and
 * rating are worked out the same way for all three.
 */
final class BusinessListingCard
{
    /**
     * @param  Collection<int, Model>  $items  the business's approved products/services, newest first
     * @param  callable(Model): ?string  $itemImage  relative path of an item's image
     * @param  callable(Model): ?string  $itemCategory  an item's category name
     * @return array{
     *     coverImage:string,
     *     avatarImage:string,
     *     hasLocation:bool,
     *     locationLabel:string,
     *     categoryName:string,
     *     featuredLabel:?string,
     *     serviceTags:array<int, string>,
     *     ratingScore:?float,
     *     ratingCount:?int
     * }
     */
    public static function data(
        Model $business,
        Collection $items,
        callable $itemImage,
        callable $itemCategory,
        bool $hasLocation,
        bool $useBranchLogo = false,
    ): array {
        $firstItem = $items->first();
        $itemImagePath = $firstItem ? $itemImage($firstItem) : null;
        $itemImageUrl = filled($itemImagePath) ? asset($itemImagePath) : null;
        $logoImage = $business->logo ? asset($business->logo) : null;
        $primaryBranch = $business->branches->first();
        $branchLogo = $useBranchLogo && $primaryBranch?->logo ? asset($primaryBranch->logo) : null;

        // Cover: the newest product/service picture, else the logo. (Banner slides are no longer
        // editable, so they are not used: the card would show a picture the business can't change.)
        $coverImage = $itemImageUrl ?? $logoImage ?? $branchLogo ?? asset('assets/images/vendor-card-placeholder.svg');
        $avatarImage = $logoImage ?? $branchLogo ?? $itemImageUrl ?? asset('assets/images/profile-placeholder.svg');

        $city = $primaryBranch?->city ?: ($business->city ?: 'Local Area');
        $state = $primaryBranch?->state ?: ($business->state ?? null);

        return [
            'coverImage' => $coverImage,
            'avatarImage' => $avatarImage,
            'hasLocation' => $hasLocation,
            'locationLabel' => $state ? $city.', '.$state : $city,
            'categoryName' => ($firstItem ? $itemCategory($firstItem) : null) ?: 'General',
            'featuredLabel' => filled($firstItem?->name)
                ? $firstItem->name
                : (Str::limit(strip_tags((string) $business->description), 72) ?: null),
            'serviceTags' => $items->take(3)->pluck('name')->filter()->values()->all(),
            // There are no customer reviews for these businesses, so no star rating is shown
            // (cards hide the stars when this is null).
            'ratingScore' => null,
            'ratingCount' => null,
        ];
    }
}
