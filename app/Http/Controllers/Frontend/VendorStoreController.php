<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Models\VendorProductInquiry;
use App\Models\UserAd;
use App\Models\User;
use App\Services\MarketplaceAdsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class VendorStoreController extends Controller
{
    public function show(string $slug): View
    {
        $vendor = $this->resolveVendor($slug);

        return $this->buildStoreHomeView($vendor, $this->staffPreviewMode($vendor));
    }

    public function renderStoreForAdmin(Vendor $vendor): View
    {
        $vendor->load(['bannerSlides', 'pageSections', 'branches', 'user']);

        return $this->buildStoreHomeView(
            $this->hydrateVendorPage($vendor, true),
            true
        );
    }

    public function buildStoreHomeView(Vendor $vendor, bool $preview = false): View
    {
        // The page shows one row of the 12 newest products, the total and a count per category:
        // query exactly that instead of loading the whole catalogue.
        $approvedProducts = VendorProduct::query()
            ->where('vendor_id', $vendor->id)
            ->where('status', 'approved');

        $products = (clone $approvedProducts)
            ->latest('updated_at')
            ->limit(12)
            ->get();
        $productCount = (clone $approvedProducts)->count();
        $productCategoryCounts = (clone $approvedProducts)
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->selectRaw('category_id, COUNT(*) as aggregate')
            ->pluck('aggregate', 'category_id')
            ->map(fn ($count): int => (int) $count);

        $adsContext = $this->loadStoreAds($vendor);
        $vendorRecentAds = $vendor->is_premium ? collect() : $this->nearestVendorModuleAds();

        return view('frontend.store.show', [
            'vendor' => $vendor,
            'preview' => $preview,
            'products' => $products,
            'productCount' => $productCount,
            'productCategoryCounts' => $productCategoryCounts,
            'fullPageAds' => $adsContext['fullPageAds'],
            'supportingAds' => $adsContext['supportingAds'],
            'vendorRecentAds' => $vendorRecentAds,
            'similarVendors' => $preview ? collect() : $this->similarVendors($vendor),
            'selectedCategoryNamesByVendorAdId' => $this->resolveSelectedCategoryNamesByAdId($vendorRecentAds),
        ]);
    }

    /** Sort options of the store's products page */
    private const PRODUCT_SORTS = [
        'recent' => 'Newest first',
        'price_low' => 'Price: low to high',
        'price_high' => 'Price: high to low',
        'discount' => 'Biggest discount',
        'name' => 'Name (A-Z)',
    ];

    /**
     * All the store's products ("View all products"), in the listing pages' layout: filters on the
     * left (search, category, on offer), sort, a card each, 24 a page.
     */
    public function products(Request $request, string $slug): View
    {
        $vendor = $this->resolveVendor($slug);
        $preview = $this->staffPreviewMode($vendor);

        $storeProducts = fn () => VendorProduct::query()
            ->where('vendor_id', $vendor->id)
            ->where('status', 'approved');

        // The store's categories, with how many products each
        $categoryCounts = $storeProducts()
            ->whereNotNull('category_id')
            ->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');
        $categories = Category::query()
            ->whereIn('id', $categoryCounts->keys())
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category) => ['id' => $category->id, 'name' => $category->name, 'count' => (int) $categoryCounts[$category->id]]);

        $search = trim($request->string('search')->toString());
        $categoryId = $request->integer('category_id') ?: null;
        $onOffer = $request->boolean('deals');
        $sort = array_key_exists((string) $request->query('sort'), self::PRODUCT_SORTS) ? (string) $request->query('sort') : 'recent';

        $products = $storeProducts()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn ($match) => $match->where('name', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('description', 'like', $like));
            })
            ->when($categoryId, fn ($query) => $query->where(fn ($match) => $match->where('category_id', $categoryId)->orWhere('subcategory_id', $categoryId)))
            ->when($onOffer, fn ($query) => $query->where('discount_percent', '>', 0))
            ->when(in_array($sort, ['price_low', 'price_high'], true), fn ($query) => $query
                // (products without a price last)
                ->orderByRaw('CASE WHEN final_price > 0 THEN 0 ELSE 1 END')
                ->orderBy('final_price', $sort === 'price_low' ? 'asc' : 'desc'))
            ->when($sort === 'discount', fn ($query) => $query->orderByDesc('discount_percent'))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->latest('updated_at')
            ->paginate(24)
            ->withQueryString();

        return view('frontend.store.products', [
            'vendor' => $vendor,
            'preview' => $preview,
            'products' => $products,
            'totalProducts' => (int) $categoryCounts->sum() + $storeProducts()->whereNull('category_id')->count(),
            'categories' => $categories,
            'categoryNames' => Category::query()->whereIn('id', $products->getCollection()->pluck('category_id')->filter()->unique())->pluck('name', 'id')->all(),
            'sorts' => self::PRODUCT_SORTS,
            'filters' => ['search' => $search, 'category_id' => $categoryId, 'deals' => $onOffer, 'sort' => $sort],
        ]);
    }

    // The old category pages open the products page with that category chosen

    public function categoryProducts(string $slug, Category $category): RedirectResponse
    {
        return redirect()->route('store.products.index', ['slug' => $slug, 'category_id' => $category->id]);
    }

    public function subcategoryProducts(string $slug, Category $category, Category $subcategory): RedirectResponse
    {
        return redirect()->route('store.products.index', ['slug' => $slug, 'category_id' => $subcategory->id]);
    }

    /** Removed duplicate products => the one kept: their old addresses redirect there for good (301) */
    private const REPLACED_PRODUCTS = [
        73 => 75, // Looks Divine Saloon
    ];

    public function productShow(string $slug, string $product): View|RedirectResponse
    {
        $vendor = $this->resolveVendor($slug);
        $productId = ctype_digit($product) ? (int) $product : 0;
        $findProduct = fn (?int $id): ?VendorProduct => $id ? VendorProduct::query()
            ->where('vendor_id', $vendor->id)
            ->where('status', 'approved')
            ->find($id) : null;

        $product = $findProduct($productId);

        if (! $product) {
            $kept = $findProduct(self::REPLACED_PRODUCTS[$productId] ?? null);
            abort_unless($kept !== null, 404);

            return redirect()->route('store.products.show', [$vendor->slug, $kept], 301);
        }

        $otherProducts = fn () => VendorProduct::query()
            ->where('vendor_id', $vendor->id)
            ->where('status', 'approved')
            ->where('id', '!=', $product->id);

        $similarProducts = $otherProducts()
            ->when($product->subcategory_id, fn ($query) => $query->where('subcategory_id', $product->subcategory_id), function ($query) use ($product) {
                if ($product->category_id) {
                    $query->where('category_id', $product->category_id);
                }
            })
            ->latest('updated_at')
            ->limit(8)
            ->get();

        // Too few alike: the store's other products fill in
        if ($similarProducts->count() < 4) {
            $similarProducts = $similarProducts->merge(
                $otherProducts()
                    ->whereNotIn('id', $similarProducts->pluck('id'))
                    ->latest('updated_at')
                    ->limit(8 - $similarProducts->count())
                    ->get()
            );
        }

        return view('frontend.store.product-show', [
            'vendor' => $vendor,
            'product' => $product,
            'productCategory' => Category::query()->whereKey($product->subcategory_id ?: $product->category_id)->value('name')
                ?: $product->getAttribute('category'),
            'similarProducts' => $similarProducts,
            'preview' => $this->staffPreviewMode($vendor),
            'railAds' => $vendor->is_premium ? collect() : $this->productPageAds($product),
        ]);
    }

    /**
     * Ads for the product page's side column: those chosen for the product's category if any,
     * else the vendors module's, the nearest first; full-page sizes last (they are the tallest).
     */
    private function productPageAds(VendorProduct $product): Collection
    {
        [$lat, $lng] = $this->frontendCoordinates();

        $adsQuery = UserAd::query()
            ->where('status', 'approved')
            ->assignedToModule('vendors')
            ->whereNotNull('final_image')
            ->whereDoesntHave('adSize', fn ($query) => $query->where('admin_only', true))
            ->where(function ($q) {
                $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString());
            });

        if ($lat !== null && $lng !== null) {
            $adsQuery
                ->select('user_ads.*')
                ->selectRaw('CASE WHEN location_lat IS NOT NULL AND location_lng IS NOT NULL THEN (6371 * acos(cos(radians(?)) * cos(radians(location_lat)) * cos(radians(location_lng) - radians(?)) + sin(radians(?)) * sin(radians(location_lat)))) ELSE NULL END as distance_km', [$lat, $lng, $lat])
                ->orderByRaw('CASE WHEN distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderBy('distance_km')
                ->orderByDesc('updated_at');
        } else {
            $adsQuery->orderByDesc('updated_at');
        }

        $adsPool = $adsQuery->with('adSize:id,size_key,width,height')->take(36)->get();

        $productCategoryIds = collect([
            $product->category_id,
            $product->subcategory_id,
        ])->filter()->map(fn ($id) => (int) $id);

        $categoryMatchedAds = $adsPool
            ->filter(function (UserAd $ad) use ($productCategoryIds): bool {
                if ($productCategoryIds->isEmpty()) {
                    return false;
                }

                $selectedCategoryIds = collect($ad->selected_category_ids ?? [])->map(fn ($id) => (int) $id);
                $selectedSubcategoryIds = collect($ad->selected_subcategory_ids ?? [])->map(fn ($id) => (int) $id);

                return $selectedCategoryIds->intersect($productCategoryIds)->isNotEmpty()
                    || $selectedSubcategoryIds->intersect($productCategoryIds)->isNotEmpty();
            })
            ->values();

        $vendorModuleAds = $adsPool->values();

        $ads = $categoryMatchedAds->isNotEmpty() ? $categoryMatchedAds : $vendorModuleAds;

        if ($ads->isEmpty()) {
            $ads = $adsPool;
        }

        if ($ads->isEmpty()) {
            $ads = UserAd::query()
                ->with('adSize:id,size_key,width,height')
                ->where('status', 'approved')
                ->assignedToModule('vendors')
                ->whereNotNull('final_image')
                ->whereDoesntHave('adSize', fn ($query) => $query->where('admin_only', true))
                ->where(function ($query) {
                    $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString());
                })
                ->inRandomOrder()
                ->take(18)
                ->get();
        }

        $ads = $ads->take(18)->values();

        $isFullPageSize = function ($ad): bool {
            $sizeType = strtolower(trim((string) ($ad->size_type ?? '')));
            $sizeKey = strtolower(trim((string) ($ad->adSize->size_key ?? '')));

            if ($sizeKey !== '') {
                return $sizeKey === 'full_page';
            }

            return $sizeType === 'full_page';
        };

        return $ads->sortBy(fn ($ad) => $isFullPageSize($ad) ? 1 : 0)->values()->take(6);
    }


    public function contact(string $slug): RedirectResponse
    {
        return $this->redirectToSection($slug, 'biz-contact');
    }

    public function about(string $slug): RedirectResponse
    {
        return $this->redirectToSection($slug, 'biz-about');
    }

    private function redirectToSection(string $slug, string $section, ?int $categoryId = null): RedirectResponse
    {
        $vendor = $this->resolveVendor($slug);

        return redirect()->to(route('store.show', array_filter([
            'slug' => $vendor->slug,
            'category' => $categoryId,
        ])).'#'.$section);
    }


    public function sendGeneralInquiry(Request $request, string $slug): JsonResponse
    {
        return $this->sendInquiry($request, $slug, null);
    }

    public function sendInquiry(Request $request, string $slug, ?VendorProduct $product = null): JsonResponse
    {
        $vendor = $this->resolveVendor($slug);
        if ($product !== null) {
            abort_unless($product->vendor_id === $vendor->id && $product->status === 'approved', 404);
        }

        if (! $request->user()) {
            return response()->json(['message' => 'Please login to send an enquiry.'], 403);
        }

        $data = $request->validate([
            'email' => ['required', 'email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'preferred_contact' => ['required', 'in:text,whatsapp,call,email'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $productId = $request->routeIs('store.enquiry') ? null : $product?->id;

        $inquiry = VendorProductInquiry::query()->create([
            'vendor_id' => $vendor->id,
            'vendor_product_id' => $productId,
            'user_id' => $request->user()->id,
            ...$data,
        ]);

        if ($vendor->email) {
            $body = view('emails.vendor.new-inquiry', compact('inquiry', 'vendor', 'product'))->render();
            Mail::send([], [], function ($message) use ($vendor, $product, $productId, $body) {
                $subject = 'New product inquiry'.($productId ? ': '.$product->name : '');
                $message->to($vendor->email)->subject($subject)->html($body);
            });
        }

        $this->sendVendorInquirySms($vendor, $productId ? $product : null);
        return response()->json(['message' => 'Enquiry sent successfully.']);
    }

   private function sendVendorInquirySms(Vendor $vendor, ?VendorProduct $product = null): void
    {
        try {
            $user = User::select('email', 'phone_number')
            ->where('id', $vendor->user_id)
            ->first();
            $phoneNumber = $user->phone_number;

            if (! $phoneNumber) {
                return;
            }

            $apikey = config('services.message.api_key');
            $username = config('services.message.username');
            $sender = config('services.message.sender', 'ANNUVE');
            $smstype = config('services.message.smstype');
            $peid = config('services.message.peid');

            $message = sprintf(
                'Hello %s, A new inquiry has been submitted for %s. Please log in to your vendor account to check and respond to the inquiry. Thank you – Annuvedant Team',
                $vendor->publicDisplayName(),
                $product?->name ?? 'your store'
            );
            
            // $message = "Verification OTP Your login verification code is {$phoneOtpCode} This code is valid for 5 minutes. Do not share it with anyone. – Annuvedant Team";


            $url = 'http://sms.messageindia.in/v2/sendSMS?' . http_build_query([
                'username' => $username,
                'message' => $message,
                'sendername' => $sender,
                'smstype' => $smstype,
                'numbers' => $phoneNumber,
                'apikey' => $apikey,
                'peid' => $peid,
                'templateid' => 1707177936224680013,
            ]);

            // echo'<pre>';print_r($url);exit();
            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
            ]);

            $response = curl_exec($curl);
            if (curl_errno($curl)) {
                Log::error('Vendor inquiry SMS failed', [
                    'phone' => $phoneNumber,
                    'error' => curl_error($curl),
                ]);

                curl_close($curl);

                return;
            }

            curl_close($curl);

            Log::info('Vendor inquiry SMS sent successfully', [
                'phone' => $phoneNumber,
                'response' => $response,
            ]);

        } catch (\Throwable $exception) {
            Log::error('Exception while sending vendor inquiry SMS', [
                'phone' => $vendor->phone_number ?? null,
                'product_id' => $product->id ?? null,
                'message' => $exception->getMessage(),
                'line' => $exception->getLine(),
                'file' => $exception->getFile(),
            ]);
        }
    }


    private function similarVendors(Vendor $vendor, int $limit = 12): Collection
    {
        $categoryIds = VendorProduct::query()
            ->where('vendor_id', $vendor->id)
            ->where('status', 'approved')
            ->whereNotNull('category_id')
            ->pluck('category_id')
            ->unique()
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($categoryIds->isEmpty()) {
            return collect();
        }

        return Vendor::query()
            ->where('status', 'approved')
            ->publiclyVisible()
            ->whereKeyNot($vendor->id)
            ->whereHas('products', function ($query) use ($categoryIds): void {
                $query
                    ->where('status', 'approved')
                    ->whereIn('category_id', $categoryIds);
            })
            ->with([
                'products' => function ($query) use ($categoryIds): void {
                    $query
                        ->where('status', 'approved')
                        ->whereIn('category_id', $categoryIds)
                        ->latest('updated_at')
                        ->select(['id', 'vendor_id', 'name', 'images', 'category_id', 'subcategory_id', 'updated_at']);
                },
                // (the card shows the category, as on the vendor listing page)
                'products.category:id,name',
                'products.subcategory:id,name',
                'branches:id,vendor_id,branch_name,address,city,state,is_primary',
            ])
            ->withCount(['products as products_count' => fn ($query) => $query->where('status', 'approved')])
            ->orderByDesc('is_premium')
            ->latest('updated_at')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->each->usePublishedPage();
    }

    private function resolveVendor(string $slug): Vendor
    {
        $isStaff = $this->viewerIsStaff();

        $query = Vendor::query()
            ->where(function ($query) use ($slug, $isStaff): void {
                $query->where('slug', $slug)
                    ->orWhere('published_page_data->profile->slug', $slug);

                if ($isStaff) {
                    $query->orWhere('pending_page_data->profile->slug', $slug);
                }
            });

        if (! $isStaff) {
            $query->where('status', 'approved')->publiclyVisible();
        }

        $vendor = $query
            ->with(['bannerSlides', 'pageSections', 'branches', 'user'])
            ->firstOrFail();

        return $this->hydrateVendorPage($vendor, $isStaff);
    }

    private function hydrateVendorPage(Vendor $vendor, bool $allowPendingSnapshot): Vendor
    {
        if (is_array($vendor->published_page_data)) {
            return $vendor->usePublishedPage();
        }

        if ($allowPendingSnapshot && is_array($vendor->pending_page_data)) {
            return $vendor->usePendingPage();
        }

        return $vendor;
    }

    private function viewerIsStaff(): bool
    {
        return auth()->check() && auth()->user()->isStaff();
    }

    private function staffPreviewMode(Vendor $vendor): bool
    {
        if (! $this->viewerIsStaff()) {
            return false;
        }

        if ($vendor->status !== 'approved') {
            return true;
        }

        return ! $vendor->isPublicProfileLive();
    }

    private function nearestVendorModuleAds(int $limit = 20): Collection
    {
        [$lat, $lng] = $this->frontendCoordinates();

        $adsQuery = UserAd::query()
            ->with(['category:id,name'])
            ->where('status', 'approved')
            ->selectedForModule('vendors')
            ->whereDoesntHave('adSize', fn ($query) => $query->where('admin_only', true))
            ->where('size_type', '!=', 'square')
            ->whereNotNull('final_image')
            ->where(function ($query) {
                $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString());
            });

        if ($lat !== null && $lng !== null) {
            $adsQuery
                ->select('user_ads.*')
                ->selectRaw('CASE WHEN location_lat IS NOT NULL AND location_lng IS NOT NULL THEN (6371 * acos(cos(radians(?)) * cos(radians(location_lat)) * cos(radians(location_lng) - radians(?)) + sin(radians(?)) * sin(radians(location_lat)))) ELSE NULL END as distance_km', [$lat, $lng, $lat])
                ->orderByRaw('CASE WHEN distance_km IS NULL THEN 1 ELSE 0 END')
                ->orderBy('distance_km');
        }

        return $adsQuery
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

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

    /**
     * @return array{fullPageAds: Collection, supportingAds: Collection}
     */
    private function loadStoreAds(Vendor $vendor, ?Category $category = null, ?Category $subcategory = null): array
    {
        if ($vendor->is_premium) {
            return [
                'fullPageAds' => collect(),
                'supportingAds' => collect(),
            ];
        }

        [$lat, $lng] = $this->frontendCoordinates();

        $adsService = app(MarketplaceAdsService::class);
        $storeAds = $adsService->getDisplayAds(24, $lat, $lng, ['vendors'], true);

        $requestedCategoryIds = collect([
            $category?->id,
            $subcategory?->id,
        ])->filter()->map(fn ($id) => (int) $id)->values();

        $vendorModuleAds = $storeAds->values();

        $categoryMatchedAds = $vendorModuleAds;

        if ($requestedCategoryIds->isNotEmpty()) {
            $categoryMatchedAds = $vendorModuleAds
                ->filter(function (UserAd $ad) use ($requestedCategoryIds): bool {
                    $selectedCategoryIds = collect($ad->selected_category_ids ?? [])->map(fn ($id) => (int) $id);
                    $selectedSubcategoryIds = collect($ad->selected_subcategory_ids ?? [])->map(fn ($id) => (int) $id);

                    return $selectedCategoryIds->intersect($requestedCategoryIds)->isNotEmpty()
                        || $selectedSubcategoryIds->intersect($requestedCategoryIds)->isNotEmpty();
                })
                ->values();
        }

        $effectiveAds = $categoryMatchedAds->isNotEmpty() ? $categoryMatchedAds : $vendorModuleAds;

        $placements = $adsService->splitServicePageAds($effectiveAds->values());

        return [
            'fullPageAds' => $placements['full_page'],
            'supportingAds' => $placements['supporting'],
        ];
    }


    /**
     * @return array{0:?float, 1:?float}
     */
    private function frontendCoordinates(): array
    {
        $lat = request()->query('lat', session('frontend_lat'));
        $lng = request()->query('lng', request()->query('lang', session('frontend_lng')));

        return [
            is_numeric($lat) ? (float) $lat : null,
            is_numeric($lng) ? (float) $lng : null,
        ];
    }

}
