@extends('frontend.layouts.app')
@section('meta_title', 'Edu Exchange – Buy, Sell, Donate & Exchange Educational Items | SoilnWater')
@section('meta_description', 'A community marketplace for students, parents, teachers and institutions to share books, uniforms, stationery and other educational items, new or used.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // The listings come from EduExchangeController: books, uniforms and other items schools,
    // colleges, institutes and book sellers sell or donate (approved by an admin). Each chip filters by a category.
    $categories = [
        ['label' => 'Books', 'img' => 'cat-books', 'filter' => 'book'],
        ['label' => 'School Uniforms & Dresses', 'img' => 'cat-uniforms', 'filter' => 'uniform'],
        ['label' => 'Stationery', 'img' => 'cat-stationery', 'filter' => 'stationery'],
        ['label' => 'School Bags', 'img' => 'cat-bags', 'filter' => 'bag_shoes'],
        ['label' => 'Shoes', 'img' => 'cat-shoes', 'filter' => 'bag_shoes'],
        ['label' => 'Sports Items', 'img' => 'cat-sports', 'filter' => 'other'],
        ['label' => 'Study Equipment & Gadgets', 'img' => 'cat-equipment', 'filter' => 'other'],
        ['label' => 'Lab & Science Kits', 'img' => 'cat-lab', 'filter' => 'other'],
        ['label' => 'School & Hostel Essentials', 'img' => 'cat-essentials', 'filter' => 'other'],
        ['label' => 'Others', 'img' => 'cat-others', 'filter' => 'other'],
    ];

    // Tabs: quick filters (the other filters are kept)
    $tabs = [
        ['label' => 'All Listings', 'icon' => 'fa-solid fa-star', 'params' => ['type' => null, 'category' => null]],
        ['label' => 'For Sale', 'icon' => 'fa-solid fa-tag', 'params' => ['type' => 'sell', 'category' => null]],
        ['label' => 'Free Donations', 'icon' => 'fa-regular fa-heart', 'params' => ['type' => 'donate', 'category' => null]],
        ['label' => 'Book Sets', 'icon' => 'fa-solid fa-book-open', 'params' => ['type' => null, 'category' => 'book_set']],
        ['label' => 'Uniforms', 'icon' => 'fa-solid fa-shirt', 'params' => ['type' => null, 'category' => 'uniform']],
    ];
    $baseParams = array_filter($filters, fn ($value) => $value !== '');
    $filterUrl = fn (array $changes) => route('edu-exchange.index', array_filter(array_merge($baseParams, $changes), fn ($value) => $value !== null && $value !== '')).'#ex-listings';
    $isActiveTab = fn (array $params) => ($filters['type'] ?: null) === $params['type'] && ($filters['category'] ?: null) === $params['category'];
    $hasFilters = $baseParams !== [];

    $promises = [
        ['icon' => 'fa-leaf', 'title' => 'Affordable Learning', 'text' => 'Buy quality items at lower cost'],
        ['icon' => 'fa-recycle', 'title' => 'Reuse & Reduce Waste', 'text' => 'Give educational items a longer life'],
        ['icon' => 'fa-people-group', 'title' => 'Support the Community', 'text' => 'Help students, schools and families in need'],
        ['icon' => 'fa-shield-halved', 'title' => 'Safe & Verified', 'text' => 'Admin reviewed & community trusted'],
    ];

    // Real counts (EduExchangeController::stats(), refreshed every 10 minutes)
    $stats = [
        ['value' => number_format($counts['listings']), 'label' => 'Listings', 'icon' => 'fa-tags', 'tone' => 'green'],
        ['value' => number_format($counts['donations']), 'label' => 'Free Donations', 'icon' => 'fa-heart', 'tone' => 'red'],
        ['value' => number_format($counts['sellers']), 'label' => 'Schools & Sellers', 'icon' => 'fa-school', 'tone' => 'green'],
        ['value' => number_format($counts['members']), 'label' => 'Community Members', 'icon' => 'fa-user-group', 'tone' => 'blue'],
    ];
@endphp

<div class="ex-page">
    {{-- Hero --}}
    <section class="ex-hero">
        <div class="ex-container ex-hero__inner">
            <div>
                <span class="ex-hero__badge"><i class="fa-solid fa-leaf"></i>Edu Exchange</span>
                <h1 class="ex-hero__title">Buy <span class="ex-dot">•</span> Sell <span class="ex-dot">•</span> Donate <span class="ex-dot">•</span> Exchange</h1>
                <p class="ex-hero__subtitle">Books, Uniforms, Stationery, Dresses &amp; More</p>
                <p class="ex-hero__text">A community marketplace for students, parents, teachers and institutions to share educational items — <strong>New or Used.</strong></p>
                <div class="ex-hero__actions">
                    <a href="#ex-listings" class="ex-btn ex-btn--green"><i class="fa-solid fa-store"></i>Browse Listings</a>
                    <a href="{{ route('edu-exchange.post') }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-plus"></i>Post a Listing</a>
                    <a href="{{ route('edu-exchange.give-back') }}" class="ex-btn ex-btn--outline-red"><i class="fa-solid fa-heart"></i>Donate Items</a>
                    <a href="#ex-listings" class="ex-btn ex-btn--outline-gray"><i class="fa-solid fa-magnifying-glass"></i>Wanted Items</a>
                </div>
            </div>
            @include('frontend.edu-exchange.partials.hero-art', ['key' => 'hero-marketplace'])
        </div>
    </section>

    <div class="ex-container">
        {{-- Categories --}}
        <nav class="ex-cats" aria-label="Categories">
            @foreach ($categories as $category)
                <a href="{{ $filterUrl(['category' => $category['filter']]) }}" class="ex-cat{{ $filters['category'] === $category['filter'] ? ' is-active' : '' }}">
                    <img src="{{ asset('assets/images/edu-exchange/'.$category['img'].'.webp') }}" alt="" class="ex-pic">
                    <span>{{ $category['label'] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Filters --}}
        <form class="ex-filters" role="search" method="GET" action="{{ route('edu-exchange.index') }}#ex-listings">
            <select class="form-select" name="category" aria-label="Category">
                <option value="">All Categories</option>
                @foreach ($categoryOptions as $key => [$label])
                    <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="form-select" name="condition" aria-label="Condition">
                <option value="">Condition: New &amp; Used</option>
                @foreach ($conditionOptions as $key => $label)
                    <option value="{{ $key }}" @selected($filters['condition'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="form-select" name="type" aria-label="Listing type">
                <option value="">Type: For Sale / Donate</option>
                <option value="sell" @selected($filters['type'] === 'sell')>For Sale</option>
                <option value="donate" @selected($filters['type'] === 'donate')>Free (Donation)</option>
            </select>
            <select class="form-select" name="city" aria-label="Location">
                <option value="">Location: All</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" @selected($filters['city'] === $city)>{{ $city }}</option>
                @endforeach
            </select>
            @if ($filters['seller'] !== '')
                <input type="hidden" name="seller" value="{{ $filters['seller'] }}">
            @endif
            <div class="ex-filters__search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search for books, uniforms, stationery, bags..." aria-label="Search">
                <button type="submit" class="ex-btn ex-btn--green">Search</button>
            </div>
        </form>

        <div class="ex-market" id="ex-listings">
            <div>
                {{-- One seller's items (?seller=slug): who they are, and back to everyone's --}}
                @if ($seller)
                    <div class="ex-card ex-seller-head">
                        @if ($seller->logoUrl())
                            <img src="{{ $seller->logoUrl() }}" alt="" class="ex-seller-head__logo" width="56" height="56">
                        @else
                            <span class="ex-seller-head__logo ex-seller-head__logo--icon"><i class="fa-solid {{ $seller->isBookSellerProfile() ? 'fa-store' : 'fa-school' }}" aria-hidden="true"></i></span>
                        @endif
                        <div class="ex-seller-head__text">
                            <span class="ex-seller-head__kicker"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verified {{ strtolower($seller->roleLabel()) }}</span>
                            <h2>Items from {{ $seller->displayName() }}</h2>
                            @if ($seller->locationLabel())
                                <p><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $seller->locationLabel() }}</p>
                            @endif
                        </div>
                        <div class="ex-seller-head__actions">
                            @unless ($seller->isBookSellerProfile())
                                <a href="{{ $seller->publicUrl() }}" class="ex-btn ex-btn--outline-gray">View profile</a>
                            @endunless
                            <a href="{{ route('edu-exchange.index') }}#ex-listings" class="ex-btn ex-btn--outline-green">All sellers</a>
                        </div>
                    </div>
                @endif

                {{-- Tabs --}}
                <nav class="ex-tabs" aria-label="Quick filters">
                    @foreach ($tabs as $tab)
                        <a href="{{ $filterUrl($tab['params']) }}" class="ex-tab {{ $isActiveTab($tab['params']) ? 'is-active' : '' }}" @if($isActiveTab($tab['params'])) aria-current="page" @endif>
                            <i class="{{ $tab['icon'] }}" aria-hidden="true"></i>{{ $tab['label'] }}
                        </a>
                    @endforeach
                    @if ($hasFilters)
                        <a href="{{ route('edu-exchange.index') }}#ex-listings" class="ex-tabs__more">Clear filters <i class="fa-solid fa-xmark"></i></a>
                    @endif
                </nav>

                {{-- Listings --}}
                @if ($listings->isEmpty())
                    <div class="ex-card ex-empty">
                        <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                        <h3>{{ $hasFilters ? 'No items match these filters' : 'No items listed yet' }}</h3>
                        <p>{{ $hasFilters ? 'Try another category or location, or clear the filters.' : 'Schools, colleges, institutes and book sellers will list their books, uniforms and other items here soon.' }}</p>
                        @if ($hasFilters)
                            <a href="{{ route('edu-exchange.index') }}#ex-listings" class="ex-btn ex-btn--outline-green">Clear filters</a>
                        @endif
                    </div>
                @else
                    <div class="ex-listings">
                        @foreach ($listings as $item)
                            <article class="ex-card ex-item">
                                <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
                                    <span class="ex-badge {{ $item->isDonation() ? 'ex-badge--donate' : 'ex-badge--sale' }}">{{ $item->isDonation() ? 'Donate' : 'For Sale' }}</span>
                                    @if ($item->coverUrl())
                                        <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                                    @else
                                        <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                                    @endif
                                    @unless ($item->isAvailable())
                                        <span class="ex-item__stock">Out of stock</span>
                                    @endunless
                                </a>
                                <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
                                <div class="ex-item__meta">{{ $item->categoryLabel() }} &nbsp;|&nbsp; {{ $item->conditionLabel() }}{{ $item->class_label ? ' · '.$item->class_label : '' }}</div>
                                @if ($item->isDonation())
                                    <div class="ex-item__price ex-item__price--donate">Free (Donation)</div>
                                @else
                                    <div class="ex-item__price">{{ $item->priceLabel() ?? 'Ask for price' }} @if ($item->mrpLabel())<s class="ex-item__mrp">{{ $item->mrpLabel() }}</s>@endif</div>
                                @endif
                                <div class="ex-item__loc" title="{{ $item->institute?->displayName() }}"><i class="fa-solid {{ $item->institute?->user?->role === 'book_seller' ? 'fa-store' : 'fa-school' }}"></i>{{ $item->institute?->displayName() }}{{ $item->institute?->city ? ', '.$item->institute->city : '' }}</div>
                                <div class="ex-item__actions">
                                    <a href="{{ $item->publicUrl() }}" class="ex-btn ex-btn--green ex-btn--sm">View Details</a>
                                    <a href="{{ $item->publicUrl() }}#enquire" class="ex-btn ex-btn--outline-gray ex-btn--sm"><i class="fa-solid fa-envelope"></i>Enquire</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    @if ($listings->hasPages())
                        <div class="ex-pagination">{{ $listings->fragment('ex-listings')->links() }}</div>
                    @endif
                @endif

                {{-- Why use it --}}
                <div class="ex-promises">
                    @foreach ($promises as $promise)
                        <div class="ex-promise">
                            <span class="ex-promise__icon"><i class="fa-solid {{ $promise['icon'] }}" aria-hidden="true"></i></span>
                            <div>
                                <strong>{{ $promise['title'] }}</strong>
                                <span>{{ $promise['text'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Side actions --}}
            <aside class="ex-side">
                <div class="ex-cta ex-cta--green">
                    <span class="ex-cta__icon"><img src="{{ asset('assets/images/edu-exchange/cta-tag.webp') }}" alt="" class="ex-pic"></span>
                    <h3>List Your Item Now</h3>
                    <p>Sell, donate or exchange books, uniforms, stationery and more.</p>
                    <a href="{{ route('edu-exchange.post') }}" class="ex-btn ex-btn--green ex-btn--block"><i class="fa-solid fa-plus"></i>Post a Listing</a>
                </div>
                <div class="ex-cta ex-cta--red">
                    <span class="ex-cta__icon"><img src="{{ asset('assets/images/edu-exchange/cta-search.webp') }}" alt="" class="ex-pic"></span>
                    <h3>Request an Item (Wanted Ad)</h3>
                    <p>Looking for a specific book, uniform or educational item?</p>
                    <a href="{{ route('edu-exchange.post', ['type' => 'wanted']) }}" class="ex-btn ex-btn--outline-red ex-btn--block"><i class="fa-solid fa-plus"></i>Post a Wanted Item</a>
                </div>
                <div class="ex-cta ex-cta--blue">
                    <span class="ex-cta__icon"><img src="{{ asset('assets/images/edu-exchange/cta-heart.webp') }}" alt="" class="ex-pic"></span>
                    <h3>Give Back to Education</h3>
                    <p>Donate books, uniforms and learning materials to students in need.</p>
                    <a href="{{ route('edu-exchange.give-back') }}" class="ex-btn ex-btn--outline-red ex-btn--block"><i class="fa-solid fa-heart"></i>Donate Now</a>
                </div>
            </aside>
        </div>

        {{-- Donate banner + numbers --}}
        <div class="ex-bottom">
            <div class="ex-banner">
                <div class="ex-banner__art">
                    @include('frontend.edu-exchange.partials.art', ['key' => 'banner-donate', 'icon' => 'fa-book', 'tone' => 'orange', 'alt' => ''])
                </div>
                <div>
                    <h3>Donate for a Better Tomorrow</h3>
                    <p>Your books, uniforms and learning materials can help another student continue their education.</p>
                </div>
                <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--green">Donate Now <i class="fa-solid fa-arrow-right"></i></a>
                <span class="ex-banner__plant" aria-hidden="true"><img src="{{ asset('assets/images/edu-exchange/banner-plant.webp') }}" alt="" class="ex-pic"></span>
            </div>
            <div class="ex-stats">
                @foreach ($stats as $stat)
                    <div class="ex-card ex-stat">
                        <span class="ex-stat__icon ex-tone--{{ $stat['tone'] }}"><i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                        <div>
                            <strong>{{ $stat['value'] }}</strong>
                            <span>{{ $stat['label'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange.js')) }}" defer></script>
@endpush
