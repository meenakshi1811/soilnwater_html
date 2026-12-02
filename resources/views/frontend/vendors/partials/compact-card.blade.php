{{--
  One vendor card as on the vendor listing page (also the store page's "Similar Vendors").
  $vendor (with products, branches), $hasLocation
--}}
@php
    extract(\App\Support\VendorListingCard::data($vendor, $hasLocation ?? false));
@endphp
<article class="vendors-compact-card{{ $vendor->is_premium ? ' is-premium' : '' }}">
    <a href="{{ $storeUrl }}" class="vendors-compact-card__media" aria-label="View {{ $vendor->publicDisplayName() }} store">
        @if ($vendor->is_premium)
            <span class="vendors-compact-card__badge"><i class="fa-solid fa-crown" aria-hidden="true"></i> Premium</span>
        @endif
        <img
            src="{{ $coverImage }}"
            alt="{{ $vendor->publicDisplayName() }}"
            class="vendors-compact-card__cover"
            loading="lazy"
            onerror="this.onerror=null;this.src='{{ asset('assets/images/vendor-card-placeholder.svg') }}';"
        >
    </a>
    <div class="vendors-compact-card__body">
        <h3 class="vendors-compact-card__name">
            <a href="{{ $storeUrl }}">{{ $vendor->publicDisplayName() }}</a>
        </h3>
        @if ($ratingScore !== null)
        <div class="vendors-compact-card__rating">
            <span class="vendors-rating"><i class="fa-solid fa-star" aria-hidden="true"></i>{{ number_format($ratingScore, 1) }}</span>
            <span class="vendors-rating-count">({{ number_format($ratingCount) }})</span>
        </div>
        @endif
        <div class="vendors-compact-card__meta">
            <span class="vendors-compact-card__category">{{ $categoryName }}</span>
            <span class="vendors-verified-badge vendors-verified-badge--sm"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verified</span>
        </div>
        <p class="vendors-compact-card__location"><i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ $locationLabel }}</p>
    </div>
</article>
