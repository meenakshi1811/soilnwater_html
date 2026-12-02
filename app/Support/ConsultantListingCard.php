<?php

namespace App\Support;

use App\Models\Consultant;
use App\Models\ConsultantService;

class ConsultantListingCard
{
    /**
     * @return array{
     *     coverImage:string,
     *     avatarImage:string,
     *     profileUrl:string,
     *     hasLocation:bool,
     *     locationLabel:string,
     *     categoryName:string,
     *     featuredLabel:?string,
     *     serviceTags:array<int, string>,
     *     ratingScore:?float,
     *     ratingCount:?int
     * }
     */
    public static function data(Consultant $consultant, bool $hasLocation = false): array
    {
        $card = BusinessListingCard::data(
            $consultant,
            $consultant->services,
            static fn (ConsultantService $service): ?string => $service->image_path,
            static fn (ConsultantService $service): ?string => $service->categoryModel?->name
                ?: $service->subcategoryModel?->name
                ?: $service->category,
            $hasLocation,
            useBranchLogo: true,
        );

        return ['profileUrl' => route('consultant.show', $consultant->slug)] + $card;
    }
}
