<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Community\CommunityEngagementController;
use App\Models\Category;
use App\Models\CategoryHomepageImage;
use App\Models\CommunityPost;
use App\Models\Consultant;
use App\Models\HomepageSetting;
use App\Models\HomepageShowcaseItem;
use App\Models\Offer;
use App\Models\ServiceProvider;
use App\Models\UserAd;
use App\Models\User;
use App\Models\Vendor;
use App\Support\HomepageCategoryListingCards;
use App\Support\HomepageSectionOrder;
use App\Support\HomepageImageRegistry;
use App\Support\ImageThumbnail;
use App\Support\ConsultantListingCard;
use App\Support\ServiceProviderListingCard;
use App\Support\VendorListingCard;
use App\Support\VendorCategoryIcon;
use App\Support\HomepageMarketplacePromoCards;
use App\Support\HomepageShowcaseItems;
use App\Support\HomepagePopularNearYouCards;
use App\Support\HomepageCommunityHubCards;
use App\Support\HomepageConsultantsCards;
use App\Support\HomepageEducationKnowledgeCards;
use App\Support\HomepagePopularServicesCards;
use App\Support\HomepageStudyMaterialLibraryCards;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfferPageController extends Controller
{
    public function home(): View
    {
        $lat = request()->filled('lat') ? (float) request()->input('lat') : session('frontend_lat');
        $lng = request()->filled('lng') ? (float) request()->input('lng') : session('frontend_lng');
        $hasLocation = is_numeric($lat) && is_numeric($lng);

        $offers = $this->baseOfferQuery(null, $lat, $lng)
            ->with(['category:id,name', 'subcategory:id,name'])
            ->limit(12)
            ->get();

        $frontPageAdsQuery = UserAd::query()
            ->where('status', 'approved')
            ->whereIn('size_type', ['top_categories_ad_1', 'top_categories_ad_2', 'sponsored_listings_ad', 'below_sponsored_ad', 'ecommerce_ad', 'offer_discount_ad_1', 'offer_discount_ad_2', 'explore_products_ad', 'top_vendors_ad_1', 'top_vendors_ad_2', 'popular_greenwood_ad', 'popular_properties_ad', 'below_popular_ad', 'builders_developers_ad', 'below_builders_ad'])
            ->whereNotNull('final_image');

        if ($lat !== null && $lng !== null) {
            $frontPageAdsQuery
                ->select('user_ads.*')
                ->selectRaw('CASE WHEN location_lat IS NOT NULL AND location_lng IS NOT NULL THEN (6371 * acos(cos(radians(?)) * cos(radians(location_lat)) * cos(radians(location_lng) - radians(?)) + sin(radians(?)) * sin(radians(location_lat)))) ELSE NULL END as distance_km', [$lat, $lng, $lat])
                ->orderByRaw('CASE WHEN distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderBy('distance_km');
        } else {
            $frontPageAdsQuery->latest('reviewed_at');
        }

        $frontPageAds = $frontPageAdsQuery
            ->latest('id')
            ->get(['id', 'title', 'size_type', 'final_image']);

        $recentApprovedAdsQuery = UserAd::query()
            ->with(['category:id,name', 'subcategory:id,name'])
            ->where('status', 'approved')
            ->whereDoesntHave('adSize', fn (Builder $query) => $query->where('admin_only', true))
            ->where(function (Builder $query) {
                $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString());
            })
            ->whereNotNull('final_image');

        if ($lat !== null && $lng !== null) {
            $recentApprovedAdsQuery
                ->select('user_ads.*')
                ->selectRaw('CASE WHEN location_lat IS NOT NULL AND location_lng IS NOT NULL THEN (6371 * acos(cos(radians(?)) * cos(radians(location_lat)) * cos(radians(location_lng) - radians(?)) + sin(radians(?)) * sin(radians(location_lat)))) ELSE NULL END as distance_km', [$lat, $lng, $lat])
                ->orderByRaw('CASE WHEN distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderBy('distance_km');
        }

        // The homepage cards sections each get their own random pick (see randomPool)
        $adCardsQuery = (clone $recentApprovedAdsQuery)->latest('created_at')->latest('id');

        $recentApprovedAds = $recentApprovedAdsQuery
            ->latest('created_at')
            ->latest('id')
            ->limit(20)
            ->get(['id', 'title', 'category_id', 'selected_category_ids', 'selected_modules', 'short_description', 'final_image', 'location', 'valid_until', 'created_at']);

        $selectedCategoryNamesByRecentAdId = $this->resolveSelectedCategoryNamesByAdId($recentApprovedAds);

        $homepageSetting = HomepageSetting::query()->find(1);

        $topVendors = $this->topVendorsQuery($lat, $lng)->limit(12)->get();
        $topServiceProviders = $this->topServiceProvidersQuery($lat, $lng)->limit(12)->get();
        $topConsultants = $this->topConsultantsQuery($lat, $lng)->limit(12)->get();
        $homepageCommunityPosts = $this->homepageCommunityPosts();

        // Shown in a new order on every page load, like the other homepage card sections
        $featuredShowcaseItems = HomepageShowcaseItem::query()
            ->active()
            ->ofType(HomepageShowcaseItem::TYPE_FEATURED_BUSINESS)
            ->ordered()
            ->get()
            ->shuffle();

        $offerShowcaseItems = HomepageShowcaseItem::query()
            ->active()
            ->ofType(HomepageShowcaseItem::TYPE_OFFER_PROMO)
            ->ordered()
            ->get()
            ->shuffle();

        $homepageFeaturedBusinesses = $featuredShowcaseItems->isNotEmpty()
            ? HomepageShowcaseItems::toFeaturedBusinessArrays($featuredShowcaseItems)
            : [];

        $offerShowcaseCards = $offerShowcaseItems->isNotEmpty()
            ? HomepageShowcaseItems::toOfferPromoArrays($offerShowcaseItems)
            : null;

        $sectionToggles = data_get($homepageSetting, 'section_toggles', []);
        $visibleSections = array_values(array_filter(
            HomepageSectionOrder::keys(data_get($homepageSetting, 'section_order')),
            fn (string $key): bool => HomepageSectionOrder::isEnabled($key, $sectionToggles)
        ));

        // No image twice on the homepage. Admin-curated cards (Featured Businesses, offer showcase,
        // Study Material) are shown as set, so they claim their images first; then each automatic
        // section, in page order, picks cards whose image isn't on the page yet.
        $images = new HomepageImageRegistry();
        $images->claimCards($homepageFeaturedBusinesses);

        $homepageStudyMaterialLibraryCards = HomepageStudyMaterialLibraryCards::build();
        if (in_array('study_material', $visibleSections, true)) {
            $images->claimCards($homepageStudyMaterialLibraryCards);
        }
        // Offers & Discounts: real offers with their own banner, each opening its offer; the admin's
        // offer showcase cards only fill the row when there are not enough of them
        $homepageOfferCards = [];
        if (in_array('offers', $visibleSections, true)) {
            $homepageOfferCards = $this->randomPool(
                $this->baseOfferQuery(null, $lat, $lng)
                    ->whereNotNull('banner_image')
                    ->where('banner_image', '!=', '')
                    ->with(['category:id,name', 'subcategory:id,name']),
                $hasLocation,
                8
            )
                ->map(fn (Offer $offer): array => HomepageMarketplacePromoCards::offerCard($offer))
                ->unique('image')
                ->take(8)
                ->values()
                ->all();

            if (count($homepageOfferCards) < 8 && $offerShowcaseCards !== null) {
                $homepageOfferCards = array_merge($homepageOfferCards, array_slice($offerShowcaseCards, 0, 8 - count($homepageOfferCards)));
            }

            $images->claimCards($homepageOfferCards);
        }

        $sectionBuilders = [
            'offers' => fn (): array => $homepageOfferCards !== [] ? $homepageOfferCards : HomepageMarketplacePromoCards::fromOffers(
                $this->randomPool($this->baseOfferQuery(null, $lat, $lng)->with(['category:id,name', 'subcategory:id,name']), $hasLocation, 8),
                8,
                $images
            ),
            'ads' => fn (): array => HomepageMarketplacePromoCards::fromAds($this->randomPool($adCardsQuery, $hasLocation, 8), 8, $images),
            'popular_near_you' => fn (): array => HomepagePopularNearYouCards::build(
                $this->randomPool($this->topVendorsQuery($lat, $lng), $hasLocation, 8),
                $hasLocation,
                8,
                $images
            ),
            'popular_services' => fn (): array => HomepagePopularServicesCards::build(
                $this->randomPool($this->topServiceProvidersQuery($lat, $lng), $hasLocation, 6),
                $hasLocation,
                6,
                $images
            ),
            'education_knowledge' => fn (): array => HomepageEducationKnowledgeCards::build(
                is_numeric($lat) ? (float) $lat : null,
                is_numeric($lng) ? (float) $lng : null,
                $images
            ),
            'consultants' => fn (): array => HomepageConsultantsCards::build($topConsultants, $hasLocation, 6, $images),
            'community_hub' => fn (): array => HomepageCommunityHubCards::build(
                $this->randomPool($this->homepageCommunityPostsQuery(), false, 6),
                6,
                $images
            ),
        ];

        // Hidden sections aren't shown, so they aren't built
        $sectionCards = [];
        foreach ($visibleSections as $key) {
            if (isset($sectionBuilders[$key])) {
                $sectionCards[$key] = $sectionBuilders[$key]();
            }
        }

        // Cards show their images at about 300px: send small copies, not the 1–2 MB originals
        // (after the no-repeat check above, which compares the originals)
        $withThumbnails = fn (array $cards): array => array_map(
            fn (array $card): array => ['image' => ImageThumbnail::url((string) ($card['image'] ?? ''))] + $card,
            $cards
        );
        $sectionCards = array_map($withThumbnails, $sectionCards);
        $homepageStudyMaterialLibraryCards = $withThumbnails($homepageStudyMaterialLibraryCards);
        // Featured: the small copy on the card, the full image when it is opened larger
        $homepageFeaturedBusinesses = array_map(
            fn (array $business): array => $business + ['thumb' => ImageThumbnail::url((string) ($business['image'] ?? ''))],
            $homepageFeaturedBusinesses
        );

        // Popular searches are built from the real top categories (ordered by live
        // listing count) so every tag links to a listing page that actually has results.
        $popularSearches = collect()
            ->merge($this->topServiceProviderCategories(3)
                ->filter(fn ($category) => (int) $category->service_provider_count > 0)
                ->map(fn ($category) => [
                    'label' => self::popularSearchLabel($category->name),
                    'title' => $category->name,
                    'route' => 'frontend.service_providers.index',
                    'category_id' => $category->id,
                ]))
            ->merge($this->topVendorCategories(3)
                ->filter(fn ($category) => (int) $category->vendor_count > 0)
                ->map(fn ($category) => [
                    'label' => self::popularSearchLabel($category->name),
                    'title' => $category->name,
                    'route' => 'frontend.vendors.index',
                    'category_id' => $category->id,
                ]))
            ->merge($this->topConsultantCategories(3)
                ->filter(fn ($category) => (int) $category->consultant_count > 0)
                ->map(fn ($category) => [
                    'label' => self::popularSearchLabel($category->name),
                    'title' => $category->name,
                    'route' => 'frontend.consultants.index',
                    'category_id' => $category->id,
                ]))
            ->values()
            ->all();

        return view('frontend.index', [
            'popularSearches' => $popularSearches,
            'offers' => $offers,
            'topCategoriesSliderAds' => $frontPageAds->where('size_type', 'top_categories_ad_1')->values(),
            'topSidebarSliderAds' => $frontPageAds->where('size_type', 'top_categories_ad_2')->values(),
            'sponsoredListingsAds' => $frontPageAds->where('size_type', 'sponsored_listings_ad')->values(),
            'belowSponsoredSliderAds' => $frontPageAds->where('size_type', 'below_sponsored_ad')->values(),
            'ecommerceSideSliderAds' => $frontPageAds->where('size_type', 'ecommerce_ad')->values(),
            'recentApprovedAds' => $recentApprovedAds,
            'selectedCategoryNamesByRecentAdId' => $selectedCategoryNamesByRecentAdId,
            'offerDiscountTopAds' => $frontPageAds->where('size_type', 'offer_discount_ad_1')->values(),
            'offerDiscountSideAds' => $frontPageAds->where('size_type', 'offer_discount_ad_2')->values(),
            'exploreProductsAds' => $frontPageAds->where('size_type', 'explore_products_ad')->values(),
            'topVendorsHeaderAds' => $frontPageAds->where('size_type', 'top_vendors_ad_1')->values(),
            'topVendorsSideAds' => $frontPageAds->where('size_type', 'top_vendors_ad_2')->values(),
            'popularGreenwoodAds' => $frontPageAds->where('size_type', 'popular_greenwood_ad')->values(),
            'popularPropertiesAds' => $frontPageAds->where('size_type', 'popular_properties_ad')->values(),
            'belowPopularAds' => $frontPageAds->where('size_type', 'below_popular_ad')->values(),
            'buildersDevelopersAds' => $frontPageAds->where('size_type', 'builders_developers_ad')->values(),
            'belowBuildersAds' => $frontPageAds->where('size_type', 'below_builders_ad')->values(),
            'topVendors' => $topVendors,
            'topConsultants' => $topConsultants,
            'topServiceProviders' => $topServiceProviders,
            'vendorEnquiryCategories' => Category::query()
                ->whereNull('parent_id')
                ->forModule('vendors')
                ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
                ->orderBy('name')
                ->get(['id', 'name']),
            'consultantEnquiryCategories' => Category::query()
                ->whereNull('parent_id')
                ->whereJsonContains('modules', 'consultants')
                ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
                ->orderBy('name')
                ->get(['id', 'name']),
            'service_providerCategories' => Category::query()
                ->whereNull('parent_id')
                ->forModule('service_providers')
                ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
                ->orderBy('name')
                ->get(['id', 'name']),
            'hasLocation' => $hasLocation,
            'businessesPopup' => $this->businessesPopupModules(),
            'offersAdsPopup' => $this->offersAdsPopupModules(),
            'homepageSetting' => $homepageSetting,
            'homepageCommunityPosts' => $homepageCommunityPosts,
            'communityHubSections' => \App\Support\CommunityContentTaxonomy::hubSections(),
            'communityEngagement' => CommunityEngagementController::engagementStateForUser(auth()->id()),
            'homepageOfferPromoCards' => $sectionCards['offers'] ?? [],
            'homepageFeaturedBusinesses' => $homepageFeaturedBusinesses,
            'homepageAdPromoCards' => $sectionCards['ads'] ?? [],
            'homepagePopularNearYouCards' => $sectionCards['popular_near_you'] ?? [],
            'homepagePopularServicesCards' => $sectionCards['popular_services'] ?? [],
            'homepageEducationKnowledgeCards' => $sectionCards['education_knowledge'] ?? [],
            'homepageStudyMaterialLibraryCards' => $homepageStudyMaterialLibraryCards,
            'homepageStudyMaterialNavLinks' => HomepageStudyMaterialLibraryCards::navLinks(),
            'homepageConsultantsCards' => $sectionCards['consultants'] ?? [],
            'homepageCommunityHubCards' => $sectionCards['community_hub'] ?? [],
            'homepageVendorCategoryListingCards' => HomepageCategoryListingCards::priorityEntityCards(
                CategoryHomepageImage::CONTEXT_VENDORS,
                6,
                fn (string $name): array => ['label' => \Illuminate\Support\Str::limit($name, 16, ''), 'tone' => 'slate', 'icon' => 'fa-store']
            ),
            'homepageServiceCategoryListingCards' => HomepageCategoryListingCards::priorityEntityCards(
                CategoryHomepageImage::CONTEXT_SERVICES,
                6,
                fn (string $name): array => ['label' => \Illuminate\Support\Str::limit($name, 22, ''), 'tone' => 'slate', 'icon' => 'fa-screwdriver-wrench']
            ),
            'homepageConsultantCategoryListingCards' => HomepageCategoryListingCards::priorityEntityCards(
                CategoryHomepageImage::CONTEXT_CONSULTANTS,
                6,
                fn (string $name): array => ['label' => \Illuminate\Support\Str::limit($name, 22, ''), 'tone' => 'slate', 'icon' => 'fa-briefcase']
            ),
            'homepageOfferCategoryListingCards' => HomepageCategoryListingCards::priorityEntityCards(
                CategoryHomepageImage::CONTEXT_OFFERS,
                6,
                fn (string $name): array => HomepageMarketplacePromoCards::categoryMetaForName($name)
            ),
            'homepageAdCategoryListingCards' => HomepageCategoryListingCards::priorityEntityCards(
                CategoryHomepageImage::CONTEXT_ADS,
                6,
                fn (string $name): array => HomepageMarketplacePromoCards::categoryMetaForName($name)
            ),
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, CommunityPost>
     */
    /**
     * Short, readable chip label for a category name: drop a trailing "Services"/"Service"/"Ads"
     * and turn ALL-CAPS names into title case ("FURNITURE & CARPENTRY SERVICES" → "Furniture &
     * Carpentry"), keeping short acronyms such as AC or IT in capitals.
     */
    private static function popularSearchLabel(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/', ' ', $name));
        $short = trim((string) preg_replace('/\s+(services?|ads)$/i', '', $name));
        if ($short === '' || $short === '&') {
            $short = $name;
        }

        if (mb_strtoupper($short) !== $short) {
            return $short;
        }

        $smallWords = ['and', 'or', 'of', 'for', 'to', 'in', 'on', 'the', 'a', 'an', 'at', 'by', 'with'];
        $acronyms = ['HVAC', 'CCTV', 'GST', 'UPSC', 'SSC', 'NEET', 'JEE', 'IELTS', 'TOEFL', 'EV', 'RO', 'DTH'];

        $words = explode(' ', mb_strtolower($short));
        foreach ($words as $index => $word) {
            $upper = mb_strtoupper($word);
            if (in_array($upper, $acronyms, true) || (mb_strlen($word) <= 2 && ! in_array($word, $smallWords, true) && preg_match('/^\pL+$/u', $word))) {
                $words[$index] = $upper;
            } elseif ($index > 0 && in_array($word, $smallWords, true)) {
                $words[$index] = $word;
            } else {
                // Capitalise each part of hyphen/slash compounds too ("e-commerce" → "E-Commerce")
                $words[$index] = (string) preg_replace_callback('/(^|[-\/(])(\pL)/u', fn (array $m): string => $m[1].mb_strtoupper($m[2]), $word);
            }
        }

        return implode(' ', $words);
    }

    private function homepageCommunityPosts(int $limit = 6): Collection
    {
        return $this->homepageCommunityPostsQuery()->limit($limit)->get();
    }

    private function homepageCommunityPostsQuery(): Builder
    {
        return CommunityPost::query()
            ->publiclyListed()
            ->visibleInCommunityListing(auth()->user())
            ->with('user')
            ->withCount(['reactions', 'comments', 'starRatings'])
            ->withAvg('starRatings', 'rating')
            ->orderByDesc('is_featured')
            ->orderByDesc('is_highlighted')
            ->orderByDesc('is_sponsored')
            ->latest('published_at');
    }

    /**
     * The homepage "Businesses" popup: vendors, consultants and services, each with its six busiest
     * categories (most listings first) linking to the filtered listing.
     *
     * @return array<int, array<string, mixed>>
     */
    private function businessesPopupModules(): array
    {
        $chips = fn (Collection $categories, string $listingRoute, ?string $suffix = null): array => $categories
            ->map(fn ($category) => [
                'name' => self::popupCategoryLabel($category->name, $suffix),
                'icon' => VendorCategoryIcon::iconClass($category->name),
                'url' => route($listingRoute, ['category_id' => $category->id]),
            ])
            ->values()
            ->all();

        return [
            [
                'key' => 'vendors',
                'title' => 'Vendors',
                'tagline' => 'Shops, stores & suppliers',
                'description' => 'Browse local shops, stores and suppliers, see what they sell and contact them directly.',
                'icon' => 'fa-store',
                'image' => 'assets/images/businesses-popup/vendors.webp',
                'categories' => $chips($this->topVendorCategories(6), 'frontend.vendors.listings'),
                // The Explore button opens the module's listing page (all of them, with filters)
                'url' => route('frontend.vendors.listings'),
                'view_all_url' => route('frontend.vendors.listings'),
            ],
            [
                'key' => 'consultants',
                'title' => 'Consultants',
                'tagline' => 'Experts & professional advice',
                'description' => 'Talk to experienced consultants for legal, financial, construction and other professional advice.',
                'icon' => 'fa-users',
                'image' => 'assets/images/businesses-popup/consultants.webp',
                'categories' => $chips($this->topConsultantCategories(6), 'frontend.consultants.listings', 'Consultants'),
                'url' => route('frontend.consultants.listings'),
                'view_all_url' => route('frontend.consultants.listings'),
            ],
            [
                'key' => 'services',
                'title' => 'Services',
                'tagline' => 'Skilled help near you',
                'description' => 'Find reliable service providers for repairs, installation, maintenance and everyday jobs.',
                'icon' => 'fa-screwdriver-wrench',
                'image' => 'assets/images/businesses-popup/services.webp',
                'categories' => $chips($this->topServiceProviderCategories(6), 'frontend.service_providers.listings', 'Services'),
                'url' => route('frontend.service_providers.listings'),
                'view_all_url' => route('frontend.service_providers.listings'),
            ],
        ];
    }

    /**
     * The homepage "Offers & Ads" popup: offers and ads, each with its six busiest categories
     * linking to the filtered market.
     *
     * @return array<int, array<string, mixed>>
     */
    private function offersAdsPopupModules(): array
    {
        $today = Carbon::today();
        // Their categories are named "… Ads" (Home & Lifestyle Ads): the chips leave that off
        $chips = fn (Collection $categories, string $listingRoute): array => $categories
            ->map(fn ($category) => [
                'name' => self::popupCategoryLabel($category->name, 'Ads'),
                'icon' => VendorCategoryIcon::iconClass($category->name),
                'url' => route($listingRoute, ['category_id' => $category->id]),
            ])
            ->values()
            ->all();

        return [
            [
                'key' => 'offers',
                'title' => 'Offers',
                'tagline' => 'Deals, discounts & coupons',
                'description' => 'Save with discounts, coupon codes and promotions from local businesses near you.',
                'icon' => 'fa-gift',
                'image' => 'assets/images/businesses-popup/offers.webp',
                'categories' => $chips($this->topCategoriesByListings('offers', $this->liveOffersQuery($today), 'offers'), 'frontend.offers.index'),
                'url' => route('frontend.offers.index'),
                'view_all_url' => route('frontend.offers.index'),
            ],
            [
                'key' => 'ads',
                'title' => 'Ads',
                'tagline' => 'Classifieds & promotions',
                'description' => 'Browse classified ads, property listings and promotions from people and businesses near you.',
                'icon' => 'fa-rectangle-ad',
                'image' => 'assets/images/businesses-popup/ads.webp',
                'categories' => $chips($this->topCategoriesByListings('ads', $this->liveAdsQuery($today), 'user_ads'), 'frontend.ads.index'),
                'url' => route('frontend.ads.index'),
                'view_all_url' => route('frontend.ads.index'),
            ],
        ];
    }

    /**
     * A category name as a short chip label. Names stored in capitals get title case ("HOME &
     * KITCHEN" → "Home & Kitchen"), and a trailing "Services"/"Consultants"/"Ads" is dropped when a
     * longer name remains ("Repair & Maintenance Services" → "Repair & Maintenance", but
     * "Plumbing Services" stays).
     */
    private static function popupCategoryLabel(string $name, ?string $suffix = null): string
    {
        $label = trim($name);
        if ($label === mb_strtoupper($label)) {
            $label = Str::title(mb_strtolower($label));
            $label = preg_replace_callback('/\b(Hr|It|Ac|Tv|Ca|Gst|Ngo|Ev|Diy)\b/', fn (array $match) => strtoupper($match[1]), $label);
        }

        if ($suffix === null) {
            return $label;
        }

        $short = trim((string) preg_replace('/\s+'.preg_quote($suffix, '/').'$/i', '', $label));

        return str_word_count(str_replace('&', ' ', $short)) > 1 ? $short : $label;
    }

    /**
     * The /businesses hub: vendors, consultants and service providers, each with its counts, the
     * categories that have the most listings, and a few listings to start exploring (premium
     * first, then the newest; the nearest first when the visitor's location is known).
     */
    public function businessesHub(): View
    {
        $lat = is_numeric(session('frontend_lat')) ? (float) session('frontend_lat') : null;
        $lng = is_numeric(session('frontend_lng')) ? (float) session('frontend_lng') : null;
        $hasLocation = $lat !== null && $lng !== null;

        $vendorStats = $this->vendorListingStats();
        $consultantStats = $this->consultantListingStats();
        $serviceStats = $this->serviceProviderListingStats();
        $moduleStats = fn (array $stats): array => [
            ['label' => 'Listed', 'value' => $stats['trusted']],
            ['label' => 'Premium', 'value' => $stats['premium']],
            ['label' => 'Categories', 'value' => $stats['categories']],
        ];

        $modules = collect([
            [
                'title' => 'Vendors',
                'tagline' => 'Shops, stores & suppliers',
                'description' => 'Browse local shops, stores and suppliers, see what they sell and contact them directly.',
                'key' => 'vendors',
                'icon' => 'fa-store',
                'tone' => 'green',
                'stats' => $moduleStats($vendorStats),
                'categories' => $this->hubCategoryLinks($this->topVendorCategories(6), 'vendor_count', 'frontend.vendors.listings'),
                'categories_url' => route('frontend.vendors.categories'),
                'empty' => 'Categories show up here as vendors join.',
                'url' => route('frontend.vendors.index'),
                'primary' => 'Explore vendors',
                'secondary' => ['label' => 'Premium', 'icon' => 'fa-crown', 'url' => route('frontend.vendors.premium')],
                'listings_title' => 'Vendors',
                'listings_url' => route('frontend.vendors.listings'),
                'listings' => $this->hubListingCards(
                    $this->topVendorsQuery($lat, $lng)->limit(6)->get(),
                    fn (Vendor $vendor) => VendorListingCard::data($vendor, $hasLocation),
                    'storeUrl'
                ),
            ],
            [
                'title' => 'Consultants',
                'tagline' => 'Experts & professional advice',
                'description' => 'Talk to experienced consultants for legal, financial, construction and other professional advice.',
                'key' => 'consultants',
                'icon' => 'fa-user-tie',
                'tone' => 'indigo',
                'stats' => $moduleStats($consultantStats),
                'categories' => $this->hubCategoryLinks($this->topConsultantCategories(6), 'consultant_count', 'frontend.consultants.listings'),
                'categories_url' => route('frontend.consultants.categories'),
                'empty' => 'Categories show up here as consultants join.',
                'url' => route('frontend.consultants.index'),
                'primary' => 'Explore consultants',
                'secondary' => ['label' => 'Premium', 'icon' => 'fa-crown', 'url' => route('frontend.consultants.premium')],
                'listings_title' => 'Consultants',
                'listings_url' => route('frontend.consultants.listings'),
                'listings' => $this->hubListingCards(
                    $this->topConsultantsQuery($lat, $lng)->limit(6)->get(),
                    fn (Consultant $consultant) => ConsultantListingCard::data($consultant, $hasLocation),
                    'profileUrl'
                ),
            ],
            [
                'title' => 'Services',
                'tagline' => 'Skilled help near you',
                'description' => 'Find reliable service providers for repairs, installation, maintenance and everyday jobs.',
                'key' => 'services',
                'icon' => 'fa-screwdriver-wrench',
                'tone' => 'lime',
                'stats' => $moduleStats($serviceStats),
                'categories' => $this->hubCategoryLinks($this->topServiceProviderCategories(6), 'service_provider_count', 'frontend.service_providers.listings'),
                'categories_url' => route('frontend.service_providers.categories'),
                'empty' => 'Categories show up here as service providers join.',
                'url' => route('frontend.service_providers.index'),
                'primary' => 'Explore services',
                'secondary' => ['label' => 'Premium', 'icon' => 'fa-crown', 'url' => route('frontend.service_providers.premium')],
                'listings_title' => 'Services',
                'listings_url' => route('frontend.service_providers.listings'),
                'listings' => $this->hubListingCards(
                    $this->topServiceProvidersQuery($lat, $lng)->limit(6)->get(),
                    fn (ServiceProvider $serviceProvider) => ServiceProviderListingCard::data($serviceProvider, $hasLocation),
                    'profileUrl'
                ),
            ],
        ]);
        $allStats = [$vendorStats, $consultantStats, $serviceStats];

        return view('frontend.businesses-hub', [
            'modules' => $modules,
            'totals' => [
                'businesses' => array_sum(array_column($allStats, 'trusted')),
                'premium' => array_sum(array_column($allStats, 'premium')),
                'categories' => array_sum(array_column($allStats, 'categories')),
                'members' => $vendorStats['happy_customers'],
            ],
        ]);
    }

    /**
     * The /offers-and-ads hub: live offers and approved ads, with their counts, busiest categories
     * and the latest few of each (the nearest first when the visitor's location is known).
     */
    public function offersAdsHub(): View
    {
        $today = Carbon::today();
        $lat = is_numeric(session('frontend_lat')) ? (float) session('frontend_lat') : null;
        $lng = is_numeric(session('frontend_lng')) ? (float) session('frontend_lng') : null;

        $liveOffers = fn (): Builder => $this->liveOffersQuery($today);
        $liveAds = fn (): Builder => $this->liveAdsQuery($today);
        $topCategories = fn (string $module, Builder $listings, string $table): Collection => $this->topCategoriesByListings($module, $listings, $table);

        $offerCount = $liveOffers()->count();
        $adCount = $liveAds()->count();
        $offerCategoryCount = Category::query()->whereNull('parent_id')->forModule('offers')->count();
        $adCategoryCount = Category::query()->whereNull('parent_id')->forModule('ads')->count();
        $endingThisWeek = $liveOffers()
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '<=', $today->copy()->addDays(6)->toDateString())
            ->count();

        // Latest few of each, in the order the offers and ads markets list them
        $latestOffers = $this->baseOfferQuery(request(), $lat, $lng)
            ->with(['category:id,name', 'subcategory:id,name'])
            ->limit(6)
            ->get();
        $latestAds = $liveAds()->with(['category:id,name', 'subcategory:id,name']);
        if ($lat !== null && $lng !== null) {
            $latestAds
                ->select('user_ads.*')
                ->selectRaw('CASE WHEN location_lat IS NOT NULL AND location_lng IS NOT NULL THEN (6371 * acos(cos(radians(?)) * cos(radians(location_lat)) * cos(radians(location_lng) - radians(?)) + sin(radians(?)) * sin(radians(location_lat)))) ELSE NULL END as distance_km', [$lat, $lng, $lat])
                ->orderByRaw('CASE WHEN distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderBy('distance_km');
        }
        $latestAds = $latestAds->orderByDesc('updated_at')->limit(6)->get();

        $modules = collect([
            [
                'title' => 'Offers',
                'tagline' => 'Deals, discounts & coupons',
                'description' => 'Save with discounts, coupon codes and promotions from local businesses near you.',
                'key' => 'offers',
                'icon' => 'fa-gift',
                'tone' => 'orange',
                'stats' => [
                    ['label' => 'Live offers', 'value' => $offerCount],
                    ['label' => 'Businesses', 'value' => $liveOffers()->distinct()->count('user_id')],
                    ['label' => 'Ending in 7 days', 'value' => $endingThisWeek],
                ],
                'categories' => $this->hubCategoryLinks($topCategories('offers', $liveOffers(), 'offers'), 'listing_count', 'frontend.offers.index'),
                'categories_url' => route('frontend.offers.index'),
                'empty' => 'Categories show up here as offers are posted.',
                'url' => route('frontend.offers.index'),
                'primary' => 'Explore offers',
                'secondary' => ['label' => 'Post an offer', 'icon' => 'fa-plus', 'url' => route('post-offer')],
                'listings_kind' => 'deal',
                'listings_lead' => 'Latest',
                'listings_title' => 'Offers',
                'listings_url' => route('frontend.offers.index'),
                'listings' => $this->hubDealCards($latestOffers, fn (Offer $offer) => HomepageMarketplacePromoCards::offerCard($offer)),
            ],
            [
                'title' => 'Ads',
                'tagline' => 'Classifieds & promotions',
                'description' => 'Browse classified ads, property listings and promotions from people and businesses near you.',
                'key' => 'ads',
                'icon' => 'fa-rectangle-ad',
                'tone' => 'cyan',
                'stats' => [
                    ['label' => 'Live ads', 'value' => $adCount],
                    ['label' => 'Advertisers', 'value' => $liveAds()->distinct()->count('user_id')],
                    ['label' => 'Categories', 'value' => $adCategoryCount],
                ],
                'categories' => $this->hubCategoryLinks($topCategories('ads', $liveAds(), 'user_ads'), 'listing_count', 'frontend.ads.index'),
                'categories_url' => route('frontend.ads.index'),
                'empty' => 'Categories show up here as ads are posted.',
                'url' => route('frontend.ads.index'),
                'primary' => 'Explore ads',
                'secondary' => ['label' => 'Post an ad', 'icon' => 'fa-plus', 'url' => route('ads.create.size')],
                'listings_kind' => 'deal',
                'listings_lead' => 'Latest',
                'listings_title' => 'Ads',
                'listings_url' => route('frontend.ads.index'),
                'listings' => $this->hubDealCards($latestAds, fn (UserAd $ad) => HomepageMarketplacePromoCards::adCard($ad)),
            ],
        ]);

        return view('frontend.offers-ads-hub', [
            'modules' => $modules,
            'totals' => [
                'offers' => $offerCount,
                'ads' => $adCount,
                'ending' => $endingThisWeek,
                'categories' => $offerCategoryCount + $adCategoryCount,
            ],
        ]);
    }

    /**
     * Hub page listing cards, from the same card data the listing pages use, with small cover images.
     *
     * @return array<int, array{name:string,url:string,cover:string,avatar:string,category:string,location:string,rating:float,reviews:int,premium:bool}>
     */
    private function hubListingCards(Collection $listings, callable $cardData, string $urlKey): array
    {
        return $listings->map(function ($listing) use ($cardData, $urlKey): array {
            $listing->usePublishedPage();
            $card = $cardData($listing);

            return [
                'name' => $listing->publicDisplayName(),
                'url' => $card[$urlKey],
                'cover' => ImageThumbnail::url($card['coverImage']),
                'avatar' => $card['avatarImage'],
                'category' => $card['categoryName'],
                'location' => $card['locationLabel'],
                'rating' => (float) $card['ratingScore'],
                'reviews' => (int) $card['ratingCount'],
                'premium' => (bool) $listing->is_premium,
            ];
        })->values()->all();
    }

    /**
     * Offers the offers market shows: active and not expired.
     */
    private function liveOffersQuery(Carbon $today): Builder
    {
        $query = Offer::query()->where('status', 'active');
        $this->applyValidityFilter($query, 'valid', $today);

        return $query;
    }

    /**
     * Ads the ads market shows: approved, with an image, not admin-only sizes, not expired.
     */
    private function liveAdsQuery(Carbon $today): Builder
    {
        return UserAd::query()
            ->where('status', 'approved')
            ->whereNotNull('final_image')
            ->whereDoesntHave('adSize', fn (Builder $query) => $query->where('admin_only', true))
            ->where(fn (Builder $query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', $today->toDateString()));
    }

    /**
     * A module's top-level categories with the most of $listings (a live offers/ads query on $table).
     */
    private function topCategoriesByListings(string $module, Builder $listings, string $table, int $limit = 6): Collection
    {
        return Category::query()
            ->whereNull('parent_id')
            ->forModule($module)
            ->select(['categories.id', 'categories.name'])
            ->selectSub($listings->selectRaw('COUNT(*)')->whereColumn($table.'.category_id', 'categories.id'), 'listing_count')
            ->orderByDesc('listing_count')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * Hub page offer and ad cards, from the homepage card data, with small images.
     *
     * @return array<int, array<string, string>>
     */
    private function hubDealCards(Collection $listings, callable $cardData): array
    {
        return $listings
            ->map($cardData)
            ->filter()
            ->map(fn (array $card) => ['image' => ImageThumbnail::url($card['image'])] + $card)
            ->values()
            ->all();
    }

    /**
     * Hub page category chips: only categories that have listings, each linking to its filtered list.
     *
     * @return Collection<int, array{name:string,count:int,url:string}>
     */
    private function hubCategoryLinks(Collection $categories, string $countField, string $listingRoute): Collection
    {
        return $categories
            ->filter(fn ($category) => (int) $category->{$countField} > 0)
            ->map(fn ($category) => [
                'name' => $category->name,
                'count' => (int) $category->{$countField},
                'url' => route($listingRoute, ['category_id' => $category->id]),
            ])
            ->values();
    }

    public function vendors(Request $request): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson() && $request->boolean('premium')) {
            return redirect()->route('frontend.vendors.premium', $request->query());
        }

        $listingData = $this->vendorListingPageData($request, 12);

        if ($request->ajax() || $request->wantsJson()) {
            return $this->vendorListingJsonResponse($request, $listingData, includePremiumSection: true);
        }

        $premiumVendors = $this->topVendorsQuery($listingData['lat'], $listingData['lng'], $request)
            ->where('is_premium', true)
            ->limit(5)
            ->get();
        $premiumVendors->each->usePublishedPage();

        return view('frontend/vendors/index', [
            'vendors' => $listingData['vendors'],
            'premiumVendors' => $premiumVendors,
            'categories' => $listingData['categories'],
            'categoriesForFilter' => $listingData['categoriesForFilter'],
            'topCategories' => $this->topVendorCategories(),
            'vendorStats' => $this->vendorListingStats(),
            'hasLocation' => $listingData['hasLocation'],
            'homepageSetting' => HomepageSetting::query()->find(1),
        ]);
    }

    public function vendorListings(Request $request): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson() && $request->boolean('premium')) {
            return redirect()->route('frontend.vendors.premium', $request->query());
        }

        $listingData = $this->vendorListingPageData($request, 24);

        if ($request->ajax() || $request->wantsJson()) {
            return $this->vendorListingJsonResponse($request, $listingData, includePremiumSection: false);
        }

        return view('frontend/vendors/listings', [
            'vendors' => $listingData['vendors'],
            'categories' => $listingData['categories'],
            'categoriesForFilter' => $listingData['categoriesForFilter'],
            'vendorStats' => $this->vendorListingStats(),
            'hasLocation' => $listingData['hasLocation'],
            'homepageSetting' => HomepageSetting::query()->find(1),
            'cardView' => $listingData['cardView'],
        ]);
    }

    public function premiumVendors(Request $request): View|JsonResponse
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : session('frontend_lat');
        $lng = $request->filled('lng') ? (float) $request->input('lng') : session('frontend_lng');
        $hasLocation = is_numeric($lat) && is_numeric($lng);

        $categories = Category::query()
            ->whereNull('parent_id')
            ->forModule('vendors')
            ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
            ->orderBy('name')
            ->get(['id', 'name']);

        $categoriesForFilter = $categories->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'children' => $category->children->map(function ($child) {
                    return [
                        'id' => $child->id,
                        'name' => $child->name,
                        'parent_id' => $child->parent_id,
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $vendors = $this->topVendorsQuery($lat, $lng, $request)
            ->where('is_premium', true)
            ->paginate(12)
            ->appends($request->query());
        $vendors->getCollection()->each->usePublishedPage();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('frontend.vendors.partials.premium-cards', [
                    'premiumVendors' => $vendors->getCollection(),
                    'hasLocation' => $hasLocation,
                ])->render(),
                'next_page_url' => $vendors->nextPageUrl(),
                'loaded_to' => $vendors->lastItem() ?? 0,
                'total' => $vendors->total(),
            ]);
        }

        return view('frontend/vendors/premium', [
            'vendors' => $vendors,
            'categories' => $categories,
            'categoriesForFilter' => $categoriesForFilter,
            'vendorStats' => $this->vendorListingStats(),
            'hasLocation' => $hasLocation,
            'homepageSetting' => HomepageSetting::query()->find(1),
        ]);
    }

    public function consultants(Request $request): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson() && $request->boolean('premium')) {
            return redirect()->route('frontend.consultants.premium', $request->query());
        }

        $listingData = $this->consultantListingPageData($request, 12);

        if ($request->ajax() || $request->wantsJson()) {
            return $this->consultantListingJsonResponse($request, $listingData, includePremiumSection: true);
        }

        $premiumConsultants = $this->topConsultantsQuery($listingData['lat'], $listingData['lng'], $request)
            ->where('is_premium', true)
            ->limit(5)
            ->get();
        $premiumConsultants->each->usePublishedPage();

        return view('frontend/consultants/index', [
            'consultants' => $listingData['consultants'],
            'premiumConsultants' => $premiumConsultants,
            'categories' => $listingData['categories'],
            'categoriesForFilter' => $listingData['categoriesForFilter'],
            'topCategories' => $this->topConsultantCategories(),
            'consultantStats' => $this->consultantListingStats(),
            'hasLocation' => $listingData['hasLocation'],
            'homepageSetting' => HomepageSetting::query()->find(1),
        ]);
    }

    public function consultantListings(Request $request): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson() && $request->boolean('premium')) {
            return redirect()->route('frontend.consultants.premium', $request->query());
        }

        $listingData = $this->consultantListingPageData($request, 24);

        if ($request->ajax() || $request->wantsJson()) {
            return $this->consultantListingJsonResponse($request, $listingData, includePremiumSection: false);
        }

        return view('frontend/consultants/listings', [
            'consultants' => $listingData['consultants'],
            'categories' => $listingData['categories'],
            'categoriesForFilter' => $listingData['categoriesForFilter'],
            'consultantStats' => $this->consultantListingStats(),
            'hasLocation' => $listingData['hasLocation'],
            'homepageSetting' => HomepageSetting::query()->find(1),
            'cardView' => $listingData['cardView'],
        ]);
    }

    public function premiumConsultants(Request $request): View|JsonResponse
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : session('frontend_lat');
        $lng = $request->filled('lng') ? (float) $request->input('lng') : session('frontend_lng');
        $hasLocation = is_numeric($lat) && is_numeric($lng);
        $categories = Category::query()
            ->whereNull('parent_id')
            ->forModule('consultants')
            ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
            ->orderBy('name')
            ->get(['id', 'name']);
        $categoriesForFilter = $this->mapCategoriesForFilter($categories);

        $consultants = $this->topConsultantsQuery($lat, $lng, $request)
            ->where('is_premium', true)
            ->paginate(12)
            ->appends($request->query());
        $consultants->getCollection()->each->usePublishedPage();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('frontend.consultants.partials.premium-cards', [
                    'premiumConsultants' => $consultants->getCollection(),
                    'hasLocation' => $hasLocation,
                ])->render(),
                'next_page_url' => $consultants->nextPageUrl(),
                'loaded_to' => $consultants->lastItem() ?? 0,
                'total' => $consultants->total(),
            ]);
        }

        return view('frontend/consultants/premium', [
            'consultants' => $consultants,
            'categories' => $categories,
            'categoriesForFilter' => $categoriesForFilter,
            'consultantStats' => $this->consultantListingStats(),
            'hasLocation' => $hasLocation,
            'homepageSetting' => HomepageSetting::query()->find(1),
        ]);
    }

    public function consultantCategories(): View
    {
        return view('frontend/consultants/categories', [
            'categories' => $this->consultantCategoriesQuery()->get(),
            'consultantStats' => $this->consultantListingStats(),
        ]);
    }

    public function serviceProviders(Request $request): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson() && $request->boolean('premium')) {
            return redirect()->route('frontend.service_providers.premium', $request->query());
        }

        $listingData = $this->serviceProviderListingPageData($request, 12);

        if ($request->ajax() || $request->wantsJson()) {
            return $this->serviceProviderListingJsonResponse($request, $listingData, includePremiumSection: true);
        }

        $premiumServiceProviders = $this->topServiceProvidersQuery($listingData['lat'], $listingData['lng'], $request)
            ->where('is_premium', true)
            ->limit(5)
            ->get();
        $premiumServiceProviders->each->usePublishedPage();

        return view('frontend/service_providers/index', [
            'service_providers' => $listingData['service_providers'],
            'premiumServiceProviders' => $premiumServiceProviders,
            'categories' => $listingData['categories'],
            'categoriesForFilter' => $listingData['categoriesForFilter'],
            'topCategories' => $this->topServiceProviderCategories(),
            'serviceProviderStats' => $this->serviceProviderListingStats(),
            'hasLocation' => $listingData['hasLocation'],
            'homepageSetting' => HomepageSetting::query()->find(1),
        ]);
    }

    public function serviceProviderListings(Request $request): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson() && $request->boolean('premium')) {
            return redirect()->route('frontend.service_providers.premium', $request->query());
        }

        $listingData = $this->serviceProviderListingPageData($request, 24);

        if ($request->ajax() || $request->wantsJson()) {
            return $this->serviceProviderListingJsonResponse($request, $listingData, includePremiumSection: false);
        }

        return view('frontend/service_providers/listings', [
            'service_providers' => $listingData['service_providers'],
            'categories' => $listingData['categories'],
            'categoriesForFilter' => $listingData['categoriesForFilter'],
            'serviceProviderStats' => $this->serviceProviderListingStats(),
            'hasLocation' => $listingData['hasLocation'],
            'homepageSetting' => HomepageSetting::query()->find(1),
            'cardView' => $listingData['cardView'],
        ]);
    }

    public function premiumServiceProviders(Request $request): View|JsonResponse
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : session('frontend_lat');
        $lng = $request->filled('lng') ? (float) $request->input('lng') : session('frontend_lng');
        $hasLocation = is_numeric($lat) && is_numeric($lng);
        $categories = Category::query()
            ->whereNull('parent_id')
            ->forModule('service_providers')
            ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
            ->orderBy('name')
            ->get(['id', 'name']);
        $categoriesForFilter = $this->mapCategoriesForFilter($categories);

        $service_providers = $this->topServiceProvidersQuery($lat, $lng, $request)
            ->where('is_premium', true)
            ->paginate(12)
            ->appends($request->query());
        $service_providers->getCollection()->each->usePublishedPage();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('frontend.service_providers.partials.premium-cards', [
                    'premiumServiceProviders' => $service_providers->getCollection(),
                    'hasLocation' => $hasLocation,
                ])->render(),
                'next_page_url' => $service_providers->nextPageUrl(),
                'loaded_to' => $service_providers->lastItem() ?? 0,
                'total' => $service_providers->total(),
            ]);
        }

        return view('frontend/service_providers/premium', [
            'service_providers' => $service_providers,
            'categories' => $categories,
            'categoriesForFilter' => $categoriesForFilter,
            'serviceProviderStats' => $this->serviceProviderListingStats(),
            'hasLocation' => $hasLocation,
            'homepageSetting' => HomepageSetting::query()->find(1),
        ]);
    }

    public function serviceProviderCategories(): View
    {
        return view('frontend/service_providers/categories', [
            'categories' => $this->serviceProviderCategoriesQuery()->get(),
            'serviceProviderStats' => $this->serviceProviderListingStats(),
        ]);
    }

    public function index(Request $request): View|JsonResponse
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->whereJsonContains('modules', 'offers')
            ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
            ->orderBy('name')
            ->get(['id', 'name']);
        $categoriesForFilter = $categories->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'children' => $category->children->map(function ($child) {
                    return [
                        'id' => $child->id,
                        'name' => $child->name,
                        'parent_id' => $child->parent_id,
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $lat = $request->filled('lat') ? (float) $request->input('lat') : session('frontend_lat');
        $lng = $request->filled('lng') ? (float) $request->input('lng') : session('frontend_lng');

        $offers = $this->baseOfferQuery($request, $lat, $lng)->paginate(12)->appends($request->query());

        if ($request->ajax()) {
            return response()->json([
                'html' => view('frontend.offers.partials.cards', ['offers' => $offers])->render(),
                'next_page_url' => $offers->nextPageUrl(),
                'loaded_to' => $offers->lastItem() ?? 0,
                'total' => $offers->total(),
            ]);
        }

        $homepageSetting = HomepageSetting::query()->find(1);

        return view('frontend.offers.index', [
            'offers' => $offers,
            'categories' => $categories,
            'categoriesForFilter' => $categoriesForFilter,
            'homepageSetting' => $homepageSetting,
        ]);
    }

    public function show(Offer $offer): View
    {
        abort_unless($this->isPublished($offer), 404);

        return view('frontend.offers.show', [
            'offer' => $offer,
        ]);
    }

    private function baseOfferQuery(?Request $request = null, ?float $lat = null, ?float $lng = null): Builder
    {
        $request = $request ?? request();

        $query = Offer::query()
            ->where('status', 'active')
            // The search box: the title, the deal ("30% OFF"), coupon code, description or place
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $like = '%'.trim($request->string('search')->toString()).'%';
                $query->where(function (Builder $match) use ($like): void {
                    $match->where('title', 'like', $like)
                        ->orWhere('discount_tag', 'like', $like)
                        ->orWhere('coupon_code', 'like', $like)
                        ->orWhere('short_description', 'like', $like)
                        ->orWhere('location', 'like', $like);
                });
            })
            ->when($request->filled('category_id'), fn (Builder $query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('subcategory_id'), fn (Builder $query) => $query->where('subcategory_id', $request->integer('subcategory_id')))
            ->when($request->filled('validity'), function (Builder $query) use ($request): void {
                $this->applyValidityFilter($query, $request->string('validity')->toString(), Carbon::today());
            }, function (Builder $query): void {
                $this->applyValidityFilter($query, 'valid', Carbon::today());
            });

        if ($lat !== null && $lng !== null) {
            return $query
                ->select('offers.*')
                ->selectRaw('CASE WHEN location_lat IS NOT NULL AND location_lng IS NOT NULL THEN (6371 * acos(cos(radians(?)) * cos(radians(location_lat)) * cos(radians(location_lng) - radians(?)) + sin(radians(?)) * sin(radians(location_lat)))) ELSE NULL END as distance_km', [$lat, $lng, $lat])
                ->orderByRaw('CASE WHEN distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderBy('distance_km')
                ->latest('id');
        }

        return $query->latest('id');
    }

    private function applyValidityFilter(Builder $query, string $validity, Carbon $today): void
    {
        match ($validity) {
            'expired' => $query->whereDate('valid_until', '<', $today),
            'expires_today' => $query->whereDate('valid_until', '=', $today),
            'no_expiry' => $query->whereNull('valid_until'),
            default => $query->where(function (Builder $validityQuery) use ($today): void {
                $validityQuery->whereNull('valid_until')->orWhereDate('valid_until', '>=', $today);
            }),
        };
    }

    private function isPublished(Offer $offer): bool
    {
        if ($offer->status !== 'active') {
            return false;
        }

        return $offer->valid_until === null || $offer->valid_until->isToday() || $offer->valid_until->isFuture();
    }

    /**
     * @return array{
     *     lat: float|null,
     *     lng: float|null,
     *     hasLocation: bool,
     *     categories: \Illuminate\Database\Eloquent\Collection,
     *     categoriesForFilter: array<int, array<string, mixed>>,
     *     vendors: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     cardView: string
     * }
     */
    private function vendorListingPageData(Request $request, int $perPage): array
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : session('frontend_lat');
        $lng = $request->filled('lng') ? (float) $request->input('lng') : session('frontend_lng');
        $hasLocation = is_numeric($lat) && is_numeric($lng);

        $categories = Category::query()
            ->whereNull('parent_id')
            ->forModule('vendors')
            ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
            ->orderBy('name')
            ->get(['id', 'name']);

        $categoriesForFilter = $this->mapCategoriesForFilter($categories);

        $vendors = $this->topVendorsQuery($lat, $lng, $request)
            ->paginate($perPage)
            ->appends($request->query());
        $vendors->getCollection()->each->usePublishedPage();

        $cardView = $request->string('view')->toString() === 'list' ? 'list' : 'grid';

        return compact('lat', 'lng', 'hasLocation', 'categories', 'categoriesForFilter', 'vendors', 'cardView');
    }

    /**
     * @param  array{
     *     lat: float|null,
     *     lng: float|null,
     *     hasLocation: bool,
     *     vendors: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     cardView: string
     * }  $listingData
     */
    private function vendorListingJsonResponse(Request $request, array $listingData, bool $includePremiumSection): JsonResponse
    {
        $cardsPartial = $listingData['cardView'] === 'list'
            ? 'frontend.vendors.partials.list-cards'
            : 'frontend.vendors.partials.cards';

        $payload = [
            'html' => view($cardsPartial, [
                'vendors' => $listingData['vendors'],
                'hasLocation' => $listingData['hasLocation'],
            ])->render(),
            'next_page_url' => $listingData['vendors']->nextPageUrl(),
            'loaded_to' => $listingData['vendors']->lastItem() ?? 0,
            'total' => $listingData['vendors']->total(),
        ];

        if ($includePremiumSection) {
            $premiumVendors = $this->topVendorsQuery($listingData['lat'], $listingData['lng'], $request)
                ->where('is_premium', true)
                ->limit(5)
                ->get();
            $premiumVendors->each->usePublishedPage();

            $payload['premium_html'] = view('frontend.vendors.partials.premium-cards', [
                'premiumVendors' => $premiumVendors,
                'hasLocation' => $listingData['hasLocation'],
            ])->render();
            $payload['premium_total'] = $premiumVendors->count();
        }

        return response()->json($payload);
    }

    private function topVendorsQuery(?float $lat, ?float $lng, Request|string|null $requestOrSearch = null): Builder
    {
        $request = $requestOrSearch instanceof Request ? $requestOrSearch : null;
        $search = $request
            ? $request->string('search')->trim()->toString()
            : trim((string) ($requestOrSearch ?? ''));

        $query = Vendor::query()
            ->where('status', 'approved')
            ->publiclyVisible()
            ->with([
                'products' => fn ($productQuery) => $productQuery
                    ->where('status', 'approved')
                    ->select(['id', 'vendor_id', 'name', 'images', 'latitude', 'longitude', 'category_id', 'subcategory_id', 'child_category_id', 'is_online_sale'])
                    ->with(['category:id,name', 'subcategory:id,name', 'childCategory:id,name']),
                'branches:id,vendor_id,address,city,state,is_primary',
                'bannerSlides:id,vendor_id,image_path,sort_order',
                'businessCategory:id,name,parent_id',
                'businessSubcategory:id,name,parent_id',
                'businessSubcategory.parent:id,name,parent_id',
            ])
            ->withCount([
                'products' => fn (Builder $productQuery) => $productQuery->where('status', 'approved'),
                'inquiries',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('company_name', 'like', '%'.$search.'%')
                        ->orWhere('display_name', 'like', '%'.$search.'%')
                        ->orWhereHas('products', fn (Builder $productQuery) => $productQuery
                            ->where('status', 'approved')
                            ->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($request?->filled('category_id'), fn (Builder $query) => $query->whereHas(
                'products',
                fn (Builder $productQuery) => $productQuery
                    ->where('status', 'approved')
                    ->where('category_id', $request->integer('category_id'))
            ))
            ->when($request?->filled('subcategory_id'), fn (Builder $query) => $query->whereHas(
                'products',
                fn (Builder $productQuery) => $productQuery
                    ->where('status', 'approved')
                    ->where('subcategory_id', $request->integer('subcategory_id'))
            ))
            ->when($request?->boolean('premium'), fn (Builder $query) => $query->where('is_premium', true))
            ->when($request?->boolean('verified'), fn (Builder $query) => $query->publiclyVisible())
            ->when($request?->filled('payment'), function (Builder $query) use ($request): void {
                if ($request->input('payment') === 'online') {
                    $query->whereHas('products', fn (Builder $productQuery) => $productQuery
                        ->where('status', 'approved')
                        ->where('is_online_sale', true));
                } elseif ($request->input('payment') === 'offline') {
                    $query->whereHas('products', fn (Builder $productQuery) => $productQuery
                        ->where('status', 'approved')
                        ->where('is_online_sale', false));
                }
            })
            ->when($request?->filled('min_rating'), function (Builder $query) use ($request): void {
                $minProducts = $this->minProductsForRatingFilter((float) $request->input('min_rating'));
                $query->whereRaw(
                    '(SELECT COUNT(*) FROM vendor_products WHERE vendor_products.vendor_id = vendors.id AND vendor_products.status = ?) >= ?',
                    ['approved', $minProducts]
                );
            });

        if (is_numeric($lat) && is_numeric($lng)) {
            $query->selectRaw('(
                    SELECT MIN(6371 * acos(cos(radians(?)) * cos(radians(vendor_products.latitude)) * cos(radians(vendor_products.longitude) - radians(?)) + sin(radians(?)) * sin(radians(vendor_products.latitude))))
                    FROM vendor_products
                    WHERE vendor_products.vendor_id = vendors.id
                    AND vendor_products.status = ?
                    AND vendor_products.latitude IS NOT NULL
                    AND vendor_products.longitude IS NOT NULL
                ) as nearest_distance_km', [$lat, $lng, $lat, 'approved']);

            if ($request?->filled('radius')) {
                $radius = max(1, (float) $request->input('radius'));
                $query->whereExists(function ($subQuery) use ($lat, $lng, $radius): void {
                    $subQuery->selectRaw('1')
                        ->from('vendor_products')
                        ->whereColumn('vendor_products.vendor_id', 'vendors.id')
                        ->where('vendor_products.status', 'approved')
                        ->whereNotNull('vendor_products.latitude')
                        ->whereNotNull('vendor_products.longitude')
                        ->whereRaw(
                            '(6371 * acos(cos(radians(?)) * cos(radians(vendor_products.latitude)) * cos(radians(vendor_products.longitude) - radians(?)) + sin(radians(?)) * sin(radians(vendor_products.latitude)))) <= ?',
                            [$lat, $lng, $lat, $radius]
                        );
                });
            }

            $this->applyVendorListingOrder($query, $request, true);
        } else {
            $this->applyVendorListingOrder($query, $request, false);
        }

        return $query;
    }

    /**
     * Candidates for a homepage cards section of $cards cards, in a fresh random order on every
     * page load so every listing gets a turn: three per card, as cards whose image is already on
     * the page are skipped. With a location, the nearest ones (the query's own order) to stay
     * "near you".
     */
    private function randomPool(Builder $query, bool $hasLocation, int $cards): Collection
    {
        $size = $cards * 3;

        if ($hasLocation) {
            return $query->limit($size)->get()->shuffle()->values();
        }

        return $query->reorder()->inRandomOrder()->limit($size)->get();
    }

    private function applyVendorListingOrder(Builder $query, ?Request $request, bool $hasLocation): void
    {
        $tab = $request?->string('tab')->toString() ?: 'all';
        $sort = $request?->string('sort')->toString() ?: 'recent';

        if ($tab === 'recent') {
            $query->orderByDesc('created_at')->orderByDesc('id');
        } elseif ($tab === 'top_rated') {
            $productsCountSql = $this->approvedVendorProductsCountSql();
            $query->orderByDesc('is_premium')
                ->orderByRaw('(4 + LEAST(COALESCE('.$productsCountSql.', 0), 40) * 0.025) DESC')
                ->orderByRaw($productsCountSql.' DESC')
                ->orderByDesc('id');
        } elseif ($tab === 'most_reviewed') {
            $productsCountSql = $this->approvedVendorProductsCountSql();
            $inquiriesCountSql = $this->vendorInquiriesCountSql();
            $query->orderByRaw($inquiriesCountSql.' DESC')
                ->orderByRaw($productsCountSql.' DESC')
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        } elseif ($sort === 'name') {
            $query->orderByRaw('COALESCE(display_name, company_name) asc');
        } elseif ($hasLocation) {
            $query->orderByRaw('CASE WHEN nearest_distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('is_premium')
                ->orderBy('nearest_distance_km')
                ->latest('id');
        } else {
            $query->orderByDesc('is_premium')->latest('created_at')->latest('id');
        }
    }

    private function minProductsForRatingFilter(float $rating): int
    {
        return match (true) {
            $rating >= 4.5 => 10,
            $rating >= 4.0 => 5,
            $rating >= 3.5 => 3,
            $rating >= 3.0 => 2,
            default => 1,
        };
    }

    private function approvedVendorProductsCountSql(): string
    {
        return '(SELECT COUNT(*) FROM vendor_products WHERE vendor_products.vendor_id = vendors.id AND vendor_products.status = \'approved\')';
    }

    private function vendorInquiriesCountSql(): string
    {
        return '(SELECT COUNT(*) FROM vendor_product_inquiries WHERE vendor_product_inquiries.vendor_id = vendors.id)';
    }

    /**
     * @return array{premium:int,trusted:int,categories:int,happy_customers:int}
     */
    private function vendorListingStats(): array
    {
        $baseVendorQuery = Vendor::query()->where('status', 'approved')->publiclyVisible();

        return [
            'premium' => (clone $baseVendorQuery)->where('is_premium', true)->count(),
            'trusted' => (clone $baseVendorQuery)->count(),
            'categories' => Category::query()->whereNull('parent_id')->forModule('vendors')->count(),
            'happy_customers' => User::query()->count(),
        ];
    }

    /**
     * @return Collection<int, object{id:int,name:string,vendor_count:int}>
     */
    private function topVendorCategories(int $limit = 16): Collection
    {
        return $this->vendorCategoriesQuery()
            ->limit($limit)
            ->get()
            ->values();
    }

    public function vendorCategories(): View
    {
        return view('frontend/vendors/categories', [
            'categories' => $this->vendorCategoriesQuery()->get(),
            'vendorStats' => $this->vendorListingStats(),
        ]);
    }

    private function vendorCategoriesQuery(): Builder
    {
        return Category::query()
            ->whereNull('parent_id')
            ->forModule('vendors')
            ->select(['categories.id', 'categories.name'])
            ->selectSub(function ($query): void {
                $query->from('vendor_products')
                    ->join('vendors', 'vendors.id', '=', 'vendor_products.vendor_id')
                    ->whereColumn('vendor_products.category_id', 'categories.id')
                    ->where('vendor_products.status', 'approved')
                    ->where('vendors.status', 'approved')
                    ->where(function ($vendorQuery): void {
                        $vendorQuery->whereNotNull('vendors.published_page_data')
                            ->orWhere('vendors.public_page_status', 'approved');
                    })
                    ->selectRaw('COUNT(DISTINCT vendor_products.vendor_id)');
            }, 'vendor_count')
            ->orderByDesc('vendor_count')
            ->orderBy('name');
    }

    private function topConsultantsQuery(?float $lat, ?float $lng, Request|string|null $requestOrSearch = null): Builder
    {
        $request = $requestOrSearch instanceof Request ? $requestOrSearch : null;
        $search = $request
            ? $request->string('search')->trim()->toString()
            : trim((string) ($requestOrSearch ?? ''));

        $query = Consultant::query()
            ->where('status', 'approved')
            ->publiclyVisible()
            ->with([
                'services' => fn ($serviceQuery) => $serviceQuery
                    ->where('status', 'approved')
                    ->select(['id', 'consultant_id', 'name', 'image_path', 'latitude', 'longitude', 'category_id', 'subcategory_id', 'is_online'])
                    ->with(['categoryModel:id,name', 'subcategoryModel:id,name']),
                'branches:id,consultant_id,address,city,state,logo,is_primary',
                'bannerSlides:id,consultant_id,image_path,sort_order',
            ])
            ->withCount(['services' => fn (Builder $serviceQuery) => $serviceQuery->where('status', 'approved')])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('company_name', 'like', '%'.$search.'%')
                        ->orWhere('display_name', 'like', '%'.$search.'%')
                        ->orWhereHas('services', fn (Builder $serviceQuery) => $serviceQuery
                            ->where('status', 'approved')
                            ->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($request?->filled('category_id'), fn (Builder $query) => $query->whereHas(
                'services',
                fn (Builder $serviceQuery) => $serviceQuery
                    ->where('status', 'approved')
                    ->where('category_id', $request->integer('category_id'))
            ))
            ->when($request?->filled('subcategory_id'), fn (Builder $query) => $query->whereHas(
                'services',
                fn (Builder $serviceQuery) => $serviceQuery
                    ->where('status', 'approved')
                    ->where('subcategory_id', $request->integer('subcategory_id'))
            ))
            ->when($request?->boolean('premium'), fn (Builder $query) => $query->where('is_premium', true))
            ->when($request?->boolean('verified'), fn (Builder $query) => $query->publiclyVisible())
            ->when($request?->filled('payment'), function (Builder $query) use ($request): void {
                if ($request->input('payment') === 'online') {
                    $query->whereHas('services', fn (Builder $serviceQuery) => $serviceQuery
                        ->where('status', 'approved')
                        ->where('is_online', true));
                } elseif ($request->input('payment') === 'offline') {
                    $query->whereHas('services', fn (Builder $serviceQuery) => $serviceQuery
                        ->where('status', 'approved')
                        ->where('is_online', false));
                }
            })
            ->when($request?->filled('min_rating'), function (Builder $query) use ($request): void {
                $minServices = $this->minProductsForRatingFilter((float) $request->input('min_rating'));
                $query->whereRaw(
                    '(SELECT COUNT(*) FROM consultant_services WHERE consultant_services.consultant_id = consultants.id AND consultant_services.status = ?) >= ?',
                    ['approved', $minServices]
                );
            });

        if (is_numeric($lat) && is_numeric($lng)) {
            $query->selectRaw('(
                    SELECT MIN(6371 * acos(cos(radians(?)) * cos(radians(consultant_services.latitude)) * cos(radians(consultant_services.longitude) - radians(?)) + sin(radians(?)) * sin(radians(consultant_services.latitude))))
                    FROM consultant_services
                    WHERE consultant_services.consultant_id = consultants.id
                    AND consultant_services.status = ?
                    AND consultant_services.latitude IS NOT NULL
                    AND consultant_services.longitude IS NOT NULL
                ) as nearest_distance_km', [$lat, $lng, $lat, 'approved']);

            if ($request?->filled('radius')) {
                $radius = max(1, (float) $request->input('radius'));
                $query->whereExists(function ($subQuery) use ($lat, $lng, $radius): void {
                    $subQuery->selectRaw('1')
                        ->from('consultant_services')
                        ->whereColumn('consultant_services.consultant_id', 'consultants.id')
                        ->where('consultant_services.status', 'approved')
                        ->whereNotNull('consultant_services.latitude')
                        ->whereNotNull('consultant_services.longitude')
                        ->whereRaw(
                            '(6371 * acos(cos(radians(?)) * cos(radians(consultant_services.latitude)) * cos(radians(consultant_services.longitude) - radians(?)) + sin(radians(?)) * sin(radians(consultant_services.latitude)))) <= ?',
                            [$lat, $lng, $lat, $radius]
                        );
                });
            }

            $this->applyConsultantListingOrder($query, $request, true);
        } else {
            $this->applyConsultantListingOrder($query, $request, false);
        }

        return $query;
    }

    private function topServiceProvidersQuery(?float $lat, ?float $lng, Request|string|null $requestOrSearch = null): Builder
    {
        $request = $requestOrSearch instanceof Request ? $requestOrSearch : null;
        $search = $request
            ? $request->string('search')->trim()->toString()
            : trim((string) ($requestOrSearch ?? ''));

        $query = ServiceProvider::query()
            ->where('status', 'approved')
            ->publiclyVisible()
            ->with([
                'services' => fn ($serviceQuery) => $serviceQuery
                    ->where('status', 'approved')
                    ->select(['id', 'service_provider_id', 'name', 'image_path', 'latitude', 'longitude', 'category_id', 'subcategory_id', 'is_online'])
                    ->with(['categoryModel:id,name', 'subcategoryModel:id,name']),
                'branches:id,service_provider_id,address,city,state,logo,is_primary',
                'bannerSlides:id,service_provider_id,image_path,sort_order',
            ])
            ->withCount(['services' => fn (Builder $serviceQuery) => $serviceQuery->where('status', 'approved')])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('company_name', 'like', '%'.$search.'%')
                        ->orWhere('display_name', 'like', '%'.$search.'%')
                        ->orWhereHas('services', fn (Builder $serviceQuery) => $serviceQuery
                            ->where('status', 'approved')
                            ->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($request?->filled('category_id'), fn (Builder $query) => $query->whereHas(
                'services',
                fn (Builder $serviceQuery) => $serviceQuery
                    ->where('status', 'approved')
                    ->where('category_id', $request->integer('category_id'))
            ))
            ->when($request?->filled('subcategory_id'), fn (Builder $query) => $query->whereHas(
                'services',
                fn (Builder $serviceQuery) => $serviceQuery
                    ->where('status', 'approved')
                    ->where('subcategory_id', $request->integer('subcategory_id'))
            ))
            ->when($request?->boolean('premium'), fn (Builder $query) => $query->where('is_premium', true))
            ->when($request?->boolean('verified'), fn (Builder $query) => $query->publiclyVisible())
            ->when($request?->filled('payment'), function (Builder $query) use ($request): void {
                if ($request->input('payment') === 'online') {
                    $query->whereHas('services', fn (Builder $serviceQuery) => $serviceQuery
                        ->where('status', 'approved')
                        ->where('is_online', true));
                } elseif ($request->input('payment') === 'offline') {
                    $query->whereHas('services', fn (Builder $serviceQuery) => $serviceQuery
                        ->where('status', 'approved')
                        ->where('is_online', false));
                }
            })
            ->when($request?->filled('min_rating'), function (Builder $query) use ($request): void {
                $minServices = $this->minProductsForRatingFilter((float) $request->input('min_rating'));
                $query->whereRaw(
                    '(SELECT COUNT(*) FROM service_provider_services WHERE service_provider_services.service_provider_id = service_providers.id AND service_provider_services.status = ?) >= ?',
                    ['approved', $minServices]
                );
            });

        if (is_numeric($lat) && is_numeric($lng)) {
            $query->selectRaw('(
                    SELECT MIN(6371 * acos(cos(radians(?)) * cos(radians(service_provider_services.latitude)) * cos(radians(service_provider_services.longitude) - radians(?)) + sin(radians(?)) * sin(radians(service_provider_services.latitude))))
                    FROM service_provider_services
                    WHERE service_provider_services.service_provider_id = service_providers.id
                    AND service_provider_services.status = ?
                    AND service_provider_services.latitude IS NOT NULL
                    AND service_provider_services.longitude IS NOT NULL
                ) as nearest_distance_km', [$lat, $lng, $lat, 'approved']);

            if ($request?->filled('radius')) {
                $radius = max(1, (float) $request->input('radius'));
                $query->whereExists(function ($subQuery) use ($lat, $lng, $radius): void {
                    $subQuery->selectRaw('1')
                        ->from('service_provider_services')
                        ->whereColumn('service_provider_services.service_provider_id', 'service_providers.id')
                        ->where('service_provider_services.status', 'approved')
                        ->whereNotNull('service_provider_services.latitude')
                        ->whereNotNull('service_provider_services.longitude')
                        ->whereRaw(
                            '(6371 * acos(cos(radians(?)) * cos(radians(service_provider_services.latitude)) * cos(radians(service_provider_services.longitude) - radians(?)) + sin(radians(?)) * sin(radians(service_provider_services.latitude)))) <= ?',
                            [$lat, $lng, $lat, $radius]
                        );
                });
            }

            $this->applyServiceProviderListingOrder($query, $request, true);
        } else {
            $this->applyServiceProviderListingOrder($query, $request, false);
        }

        return $query;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, Category>  $categories
     * @return array<int, array<string, mixed>>
     */
    private function mapCategoriesForFilter(Collection $categories): array
    {
        return $categories->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'children' => $category->children->map(function ($child) {
                    return [
                        'id' => $child->id,
                        'name' => $child->name,
                        'parent_id' => $child->parent_id,
                    ];
                })->values()->all(),
            ];
        })->values()->all();
    }

    /**
     * @return array{
     *     lat: float|null,
     *     lng: float|null,
     *     hasLocation: bool,
     *     categories: \Illuminate\Database\Eloquent\Collection,
     *     categoriesForFilter: array<int, array<string, mixed>>,
     *     consultants: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     cardView: string
     * }
     */
    private function consultantListingPageData(Request $request, int $perPage): array
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : session('frontend_lat');
        $lng = $request->filled('lng') ? (float) $request->input('lng') : session('frontend_lng');
        $hasLocation = is_numeric($lat) && is_numeric($lng);

        $categories = Category::query()
            ->whereNull('parent_id')
            ->forModule('consultants')
            ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
            ->orderBy('name')
            ->get(['id', 'name']);

        $consultants = $this->topConsultantsQuery($lat, $lng, $request)
            ->paginate($perPage)
            ->appends($request->query());
        $consultants->getCollection()->each->usePublishedPage();

        return [
            'lat' => $lat,
            'lng' => $lng,
            'hasLocation' => $hasLocation,
            'categories' => $categories,
            'categoriesForFilter' => $this->mapCategoriesForFilter($categories),
            'consultants' => $consultants,
            'cardView' => $request->string('view')->toString() === 'list' ? 'list' : 'grid',
        ];
    }

    /**
     * @param  array{
     *     lat: float|null,
     *     lng: float|null,
     *     hasLocation: bool,
     *     consultants: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     cardView: string
     * }  $listingData
     */
    private function consultantListingJsonResponse(Request $request, array $listingData, bool $includePremiumSection): JsonResponse
    {
        $cardsPartial = $listingData['cardView'] === 'list'
            ? 'frontend.consultants.partials.list-cards'
            : 'frontend.consultants.partials.cards';

        $payload = [
            'html' => view($cardsPartial, [
                'consultants' => $listingData['consultants'],
                'hasLocation' => $listingData['hasLocation'],
            ])->render(),
            'next_page_url' => $listingData['consultants']->nextPageUrl(),
            'loaded_to' => $listingData['consultants']->lastItem() ?? 0,
            'total' => $listingData['consultants']->total(),
        ];

        if ($includePremiumSection) {
            $premiumConsultants = $this->topConsultantsQuery($listingData['lat'], $listingData['lng'], $request)
                ->where('is_premium', true)
                ->limit(5)
                ->get();
            $premiumConsultants->each->usePublishedPage();

            $payload['premium_html'] = view('frontend.consultants.partials.premium-cards', [
                'premiumConsultants' => $premiumConsultants,
                'hasLocation' => $listingData['hasLocation'],
            ])->render();
            $payload['premium_total'] = $premiumConsultants->count();
        }

        return response()->json($payload);
    }

    /**
     * @return array{
     *     lat: float|null,
     *     lng: float|null,
     *     hasLocation: bool,
     *     categories: \Illuminate\Database\Eloquent\Collection,
     *     categoriesForFilter: array<int, array<string, mixed>>,
     *     service_providers: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     cardView: string
     * }
     */
    private function serviceProviderListingPageData(Request $request, int $perPage): array
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : session('frontend_lat');
        $lng = $request->filled('lng') ? (float) $request->input('lng') : session('frontend_lng');
        $hasLocation = is_numeric($lat) && is_numeric($lng);

        $categories = Category::query()
            ->whereNull('parent_id')
            ->forModule('service_providers')
            ->with(['children' => fn ($query) => $query->orderBy('name')->select(['id', 'name', 'parent_id'])])
            ->orderBy('name')
            ->get(['id', 'name']);

        $service_providers = $this->topServiceProvidersQuery($lat, $lng, $request)
            ->paginate($perPage)
            ->appends($request->query());
        $service_providers->getCollection()->each->usePublishedPage();

        return [
            'lat' => $lat,
            'lng' => $lng,
            'hasLocation' => $hasLocation,
            'categories' => $categories,
            'categoriesForFilter' => $this->mapCategoriesForFilter($categories),
            'service_providers' => $service_providers,
            'cardView' => $request->string('view')->toString() === 'list' ? 'list' : 'grid',
        ];
    }

    /**
     * @param  array{
     *     lat: float|null,
     *     lng: float|null,
     *     hasLocation: bool,
     *     service_providers: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     cardView: string
     * }  $listingData
     */
    private function serviceProviderListingJsonResponse(Request $request, array $listingData, bool $includePremiumSection): JsonResponse
    {
        $cardsPartial = $listingData['cardView'] === 'list'
            ? 'frontend.service_providers.partials.list-cards'
            : 'frontend.service_providers.partials.cards';

        $payload = [
            'html' => view($cardsPartial, [
                'service_providers' => $listingData['service_providers'],
                'hasLocation' => $listingData['hasLocation'],
            ])->render(),
            'next_page_url' => $listingData['service_providers']->nextPageUrl(),
            'loaded_to' => $listingData['service_providers']->lastItem() ?? 0,
            'total' => $listingData['service_providers']->total(),
        ];

        if ($includePremiumSection) {
            $premiumServiceProviders = $this->topServiceProvidersQuery($listingData['lat'], $listingData['lng'], $request)
                ->where('is_premium', true)
                ->limit(5)
                ->get();
            $premiumServiceProviders->each->usePublishedPage();

            $payload['premium_html'] = view('frontend.service_providers.partials.premium-cards', [
                'premiumServiceProviders' => $premiumServiceProviders,
                'hasLocation' => $listingData['hasLocation'],
            ])->render();
            $payload['premium_total'] = $premiumServiceProviders->count();
        }

        return response()->json($payload);
    }

    private function applyConsultantListingOrder(Builder $query, ?Request $request, bool $hasLocation): void
    {
        $tab = $request?->string('tab')->toString() ?: 'all';
        $sort = $request?->string('sort')->toString() ?: 'recent';
        $servicesCountSql = $this->approvedConsultantServicesCountSql();

        if ($tab === 'recent') {
            $query->orderByDesc('created_at')->orderByDesc('id');
        } elseif ($tab === 'top_rated') {
            $query->orderByDesc('is_premium')
                ->orderByRaw('(4 + LEAST(COALESCE('.$servicesCountSql.', 0), 40) * 0.025) DESC')
                ->orderByRaw($servicesCountSql.' DESC')
                ->orderByDesc('id');
        } elseif ($tab === 'most_reviewed') {
            $query->orderByRaw($servicesCountSql.' DESC')
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        } elseif ($sort === 'name') {
            $query->orderByRaw('COALESCE(display_name, company_name) asc');
        } elseif ($hasLocation) {
            $query->orderByRaw('CASE WHEN nearest_distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('is_premium')
                ->orderBy('nearest_distance_km')
                ->latest('id');
        } else {
            $query->orderByDesc('is_premium')->latest('created_at')->latest('id');
        }
    }

    private function applyServiceProviderListingOrder(Builder $query, ?Request $request, bool $hasLocation): void
    {
        $tab = $request?->string('tab')->toString() ?: 'all';
        $sort = $request?->string('sort')->toString() ?: 'recent';
        $servicesCountSql = $this->approvedServiceProviderServicesCountSql();

        if ($tab === 'recent') {
            $query->orderByDesc('created_at')->orderByDesc('id');
        } elseif ($tab === 'top_rated') {
            $query->orderByDesc('is_premium')
                ->orderByRaw('(4 + LEAST(COALESCE('.$servicesCountSql.', 0), 40) * 0.025) DESC')
                ->orderByRaw($servicesCountSql.' DESC')
                ->orderByDesc('id');
        } elseif ($tab === 'most_reviewed') {
            $query->orderByRaw($servicesCountSql.' DESC')
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        } elseif ($sort === 'name') {
            $query->orderByRaw('COALESCE(display_name, company_name) asc');
        } elseif ($hasLocation) {
            $query->orderByRaw('CASE WHEN nearest_distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('is_premium')
                ->orderBy('nearest_distance_km')
                ->latest('id');
        } else {
            $query->orderByDesc('is_premium')->latest('created_at')->latest('id');
        }
    }

    private function approvedConsultantServicesCountSql(): string
    {
        return '(SELECT COUNT(*) FROM consultant_services WHERE consultant_services.consultant_id = consultants.id AND consultant_services.status = \'approved\')';
    }

    private function approvedServiceProviderServicesCountSql(): string
    {
        return '(SELECT COUNT(*) FROM service_provider_services WHERE service_provider_services.service_provider_id = service_providers.id AND service_provider_services.status = \'approved\')';
    }

    /**
     * @return array{premium:int,trusted:int,categories:int,happy_customers:int}
     */
    private function consultantListingStats(): array
    {
        $baseQuery = Consultant::query()->where('status', 'approved')->publiclyVisible();

        return [
            'premium' => (clone $baseQuery)->where('is_premium', true)->count(),
            'trusted' => (clone $baseQuery)->count(),
            'categories' => Category::query()->whereNull('parent_id')->forModule('consultants')->count(),
            'happy_customers' => User::query()->count(),
        ];
    }

    /**
     * @return array{premium:int,trusted:int,categories:int,happy_customers:int}
     */
    private function serviceProviderListingStats(): array
    {
        $baseQuery = ServiceProvider::query()->where('status', 'approved')->publiclyVisible();

        return [
            'premium' => (clone $baseQuery)->where('is_premium', true)->count(),
            'trusted' => (clone $baseQuery)->count(),
            'categories' => Category::query()->whereNull('parent_id')->forModule('service_providers')->count(),
            'happy_customers' => User::query()->count(),
        ];
    }

    /**
     * @return Collection<int, object{id:int,name:string,consultant_count:int}>
     */
    private function topConsultantCategories(int $limit = 16): Collection
    {
        return $this->consultantCategoriesQuery()
            ->limit($limit)
            ->get()
            ->values();
    }

    /**
     * @return Collection<int, object{id:int,name:string,service_provider_count:int}>
     */
    private function topServiceProviderCategories(int $limit = 16): Collection
    {
        return $this->serviceProviderCategoriesQuery()
            ->limit($limit)
            ->get()
            ->values();
    }

    private function consultantCategoriesQuery(): Builder
    {
        return Category::query()
            ->whereNull('parent_id')
            ->forModule('consultants')
            ->select(['categories.id', 'categories.name'])
            ->selectSub(function ($query): void {
                $query->from('consultant_services')
                    ->join('consultants', 'consultants.id', '=', 'consultant_services.consultant_id')
                    ->whereColumn('consultant_services.category_id', 'categories.id')
                    ->where('consultant_services.status', 'approved')
                    ->where('consultants.status', 'approved')
                    ->selectRaw('COUNT(DISTINCT consultant_services.consultant_id)');
            }, 'consultant_count')
            ->orderByDesc('consultant_count')
            ->orderBy('name');
    }

    private function serviceProviderCategoriesQuery(): Builder
    {
        return Category::query()
            ->whereNull('parent_id')
            ->forModule('service_providers')
            ->select(['categories.id', 'categories.name'])
            ->selectSub(function ($query): void {
                $query->from('service_provider_services')
                    ->join('service_providers', 'service_providers.id', '=', 'service_provider_services.service_provider_id')
                    ->whereColumn('service_provider_services.category_id', 'categories.id')
                    ->where('service_provider_services.status', 'approved')
                    ->where('service_providers.status', 'approved')
                    ->selectRaw('COUNT(DISTINCT service_provider_services.service_provider_id)');
            }, 'service_provider_count')
            ->orderByDesc('service_provider_count')
            ->orderBy('name');
    }

    /**
     * @param  Collection<int, UserAd>  $ads
     * @return array<int, array<int, string>>
     */
    private function resolveSelectedCategoryNamesByAdId(Collection $ads): array
    {
        $ads = $ads->values();
        if ($ads->isEmpty()) {
            return [];
        }

        $selectedCategoryIds = $ads
            ->flatMap(fn (UserAd $ad) => array_map('intval', $ad->selected_category_ids ?? []))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $categoryNamesById = Category::query()
            ->whereIn('id', $selectedCategoryIds)
            ->pluck('name', 'id');

        return $ads
            ->mapWithKeys(function (UserAd $ad) use ($categoryNamesById) {
                $selectedNames = collect($ad->selected_category_ids ?? [])
                    ->map(fn ($id) => $categoryNamesById->get((int) $id))
                    ->filter(fn ($name) => is_string($name) && $name !== '')
                    ->values()
                    ->all();

                if ($selectedNames === [] && $ad->category?->name) {
                    $selectedNames = [$ad->category->name];
                }

                return [$ad->id => $selectedNames];
            })
            ->all();
    }
}
