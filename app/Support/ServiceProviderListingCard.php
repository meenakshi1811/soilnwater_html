<?php

namespace App\Support;

use App\Models\ServiceProvider;
use App\Models\ServiceProviderService;

class ServiceProviderListingCard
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
    public static function data(ServiceProvider $serviceProvider, bool $hasLocation = false): array
    {
        $card = BusinessListingCard::data(
            $serviceProvider,
            $serviceProvider->services,
            static fn (ServiceProviderService $service): ?string => $service->image_path,
            static fn (ServiceProviderService $service): ?string => $service->categoryModel?->name
                ?: $service->subcategoryModel?->name
                ?: $service->category,
            $hasLocation,
            useBranchLogo: true,
        );

        return ['profileUrl' => route('service_provider.show', $serviceProvider->slug)] + $card;
    }
}
