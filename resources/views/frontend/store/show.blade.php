@extends('frontend.business-profile.layout')

@php
    use App\Models\Category;
    use App\Support\BusinessProfilePage;

    // (Older callers pass only a few featured products)
    $products = collect($products ?? $featuredProducts ?? []);
    // The store page passes the totals; other callers only pass products, so count those.
    $productTotal = $productCount ?? $products->count();
    $categoryCounts = isset($productCategoryCounts)
        ? collect($productCategoryCounts)
        : $products->pluck('category_id')->filter()->countBy();
    $categoryNames = Category::query()
        ->whereIn('id', $categoryCounts->keys()->merge($products->pluck('category_id'))->filter()->unique())
        ->pluck('name', 'id')
        ->all();
    $categoryChips = $categoryCounts
        ->map(fn ($count, $categoryId) => ['name' => $categoryNames[$categoryId] ?? null, 'count' => (int) $count])
        ->filter(fn ($chip) => filled($chip['name']))
        ->sortByDesc('count');

    $biz = BusinessProfilePage::for('vendor', $vendor);
    $bizPremiumType = 'vendor';
    $bizSections = $vendor->pageSections;
    $bizOffer = [
        'id' => 'biz-products',
        'navLabel' => 'Products',
        'title' => 'Products',
        'icon' => 'fa-box-open',
        'lead' => 'Products available from '.$biz['name'],
        'count' => $productTotal,
        'chips' => $categoryChips,
        'partial' => 'frontend.business-profile.partials.product-cards',
        // One sliding row of the newest products; "View all products" opens the full list
        'data' => ['products' => $products->take(12), 'slug' => $vendor->slug, 'categoryNames' => $categoryNames],
        'empty' => 'No products listed yet.',
        'limit' => 12,
        'row' => true,
        'viewAllUrl' => route('store.products.index', $vendor->slug),
        'viewAllLabel' => 'View all products',
    ];
    $bizEnquiry = [
        'action' => route('store.enquiry', $vendor->slug),
    ];
    $bizAds = [
        'fullPage' => $fullPageAds ?? collect(),
        'supporting' => $supportingAds ?? collect(),
        'compactCard' => 'frontend.store.partials.compact-ad-card',
        'recent' => $vendorRecentAds ?? collect(),
        'recentCategoryNames' => $selectedCategoryNamesByVendorAdId ?? [],
        'recentLabel' => 'Vendors',
    ];
@endphp
