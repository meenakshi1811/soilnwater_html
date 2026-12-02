<?php

namespace App\Support;

use App\Models\Vendor;
use App\Models\VendorProduct;

class VendorListingCard
{
    /**
     * @return array{
     *     coverImage:string,
     *     avatarImage:string,
     *     storeUrl:string,
     *     hasLocation:bool,
     *     locationLabel:string,
     *     categoryName:string,
     *     featuredLabel:?string,
     *     serviceTags:array<int, string>,
     *     ratingScore:?float,
     *     ratingCount:?int
     * }
     */
    public static function data(Vendor $vendor, bool $hasLocation = false): array
    {
        $card = BusinessListingCard::data(
            $vendor,
            $vendor->products,
            static function (VendorProduct $product): ?string {
                $images = is_array($product->images) ? array_values(array_filter($product->images)) : [];

                return $images[0] ?? null;
            },
            static fn (VendorProduct $product): ?string => $product->category?->name ?: $product->subcategory?->name,
            $hasLocation,
        );

        return ['storeUrl' => route('store.show', $vendor->slug)] + $card;
    }
}
