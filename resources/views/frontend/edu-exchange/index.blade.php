@extends('frontend.layouts.app')
@section('meta_title', 'Edu Exchange – Buy, Sell, Donate & Exchange Educational Items | SoilnWater')
@section('meta_description', 'A community marketplace for students, parents, teachers and institutions to share books, uniforms, stationery and other educational items, new or used.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // The listings come from EduExchangeController: items schools, colleges, institutes and book
    // sellers list, and members' own listings (sale, donation, exchange), all approved by an admin.
    // Each chip filters by a main category (EduExchangeCategories), some by a subcategory too.
    $categories = [
        ['label' => 'Books', 'img' => 'cat-books', 'filter' => 'book', 'sub' => null],
        ['label' => 'School Uniforms & Dresses', 'img' => 'cat-uniforms', 'filter' => 'uniform', 'sub' => null],
        ['label' => 'Stationery', 'img' => 'cat-stationery', 'filter' => 'stationery', 'sub' => null],
        ['label' => 'School Bags', 'img' => 'cat-bags', 'filter' => 'essentials', 'sub' => 'Bags'],
        ['label' => 'Shoes', 'img' => 'cat-shoes', 'filter' => 'uniform', 'sub' => 'Shoes'],
        ['label' => 'Sports Items', 'img' => 'cat-sports', 'filter' => 'sports', 'sub' => null],
        ['label' => 'Study Equipment & Gadgets', 'img' => 'cat-equipment', 'filter' => 'equipment', 'sub' => null],
        ['label' => 'Lab & Science Kits', 'img' => 'cat-lab', 'filter' => 'lab', 'sub' => null],
        ['label' => 'School & Hostel Essentials', 'img' => 'cat-essentials', 'filter' => 'essentials', 'sub' => null],
        ['label' => 'Others', 'img' => 'cat-others', 'filter' => 'other', 'sub' => null],
    ];
    $isActiveChip = fn (array $chip) => $filters['category'] === $chip['filter'] && $filters['subcategory'] === (string) $chip['sub'];

    // Tabs: quick filters (the other filters are kept)
    $tabs = [
        ['label' => 'All Listings', 'icon' => 'fa-solid fa-star', 'params' => ['type' => null, 'category' => null, 'subcategory' => null]],
        ['label' => 'For Sale', 'icon' => 'fa-solid fa-tag', 'params' => ['type' => 'sell', 'category' => null, 'subcategory' => null]],
        ['label' => 'Free Donations', 'icon' => 'fa-regular fa-heart', 'params' => ['type' => 'donate', 'category' => null, 'subcategory' => null]],
        ['label' => 'Book Sets', 'icon' => 'fa-solid fa-book-open', 'params' => ['type' => null, 'category' => 'book_set', 'subcategory' => null]],
        ['label' => 'Uniforms', 'icon' => 'fa-solid fa-shirt', 'params' => ['type' => null, 'category' => 'uniform', 'subcategory' => null]],
    ];
    $baseParams = array_filter($filters, fn ($value) => $value !== '' && $value !== null);
    $filterUrl = fn (array $changes) => route('edu-exchange.index', array_filter(array_merge($baseParams, $changes), fn ($value) => $value !== null && $value !== '')).'#ex-listings';
    $isActiveTab = fn (array $params) => ($filters['type'] ?: null) === $params['type'] && ($filters['category'] ?: null) === $params['category'] && $filters['subcategory'] === '';
    // The "More filters" panel opens by itself when one of its filters is in use
    $moreOpen = collect(['subcategory', 'usage', 'price_min', 'price_max', 'class', 'school', 'board', 'sort'])
        ->contains(fn ($key) => $filters[$key] !== '' && $filters[$key] !== null)
        // (a book seller's page: open, so parents find their school's and class's books straight away)
        || ($seller && $seller->isBookSellerProfile() && $schoolOptions !== []);
    $subcategoryList = $subcategoryOptions[$filters['category']] ?? collect($subcategoryOptions)->flatten()->unique()->sort()->values()->all();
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
    {{-- Back button and breadcrumb --}}
    <div class="ex-pdp-band ex-backband">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('education.hub')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('education.hub') }}"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Education Hub</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>Edu Exchange</span>
            </nav>
        </div>
    </div>

    {{-- Hero --}}
    <section class="ex-hero">
        <div class="ex-container ex-hero__inner">
            <div>
                <span class="ex-hero__badge"><i class="fa-solid fa-leaf"></i>Edu Exchange</span>
                <h1 class="ex-hero__title">Buy <span class="ex-dot">•</span> Sell <span class="ex-dot">•</span> Donate <span class="ex-dot">•</span> Exchange</h1>
                <p class="ex-hero__subtitle">Books, Uniforms, Stationery, Dresses &amp; More</p>
                {{-- Edu Exchange's tagline (also in the Education Hub's Edu Exchange box) --}}
                <p class="ex-hero__tagline"><i class="fa-solid fa-quote-left" aria-hidden="true"></i> One Student's Unused Books Can Be Another Student's Opportunity.</p>
                <p class="ex-hero__text">A community marketplace for students, parents, teachers and institutions to share educational items — <strong>New or Used.</strong></p>
                <div class="ex-hero__actions">
                    <a href="{{ route('edu-exchange.post') }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-plus"></i>Post a Listing</a>
                    <a href="{{ route('edu-exchange.give-back') }}" class="ex-btn ex-btn--outline-red"><i class="fa-solid fa-heart"></i>Donate Items</a>
                    <a href="{{ route('edu-exchange.wanted') }}" class="ex-btn ex-btn--outline-gray"><i class="fa-solid fa-magnifying-glass"></i>Wanted Items</a>
                </div>
            </div>
            @include('frontend.edu-exchange.partials.hero-art', ['key' => 'hero-marketplace'])
        </div>
    </section>

    <div class="ex-container">
        {{-- Categories --}}
        <nav class="ex-cats" aria-label="Categories">
            @foreach ($categories as $category)
                <a href="{{ $filterUrl(['category' => $category['filter'], 'subcategory' => $category['sub']]) }}" class="ex-cat{{ $isActiveChip($category) ? ' is-active' : '' }}">
                    <img src="{{ asset('assets/images/edu-exchange/'.$category['img'].'.webp') }}" alt="" class="ex-pic">
                    <span>{{ $category['label'] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Filters --}}
        <form class="ex-filters" role="search" method="GET" action="{{ route('edu-exchange.index') }}#ex-listings">
            <select class="form-select" name="category" aria-label="Category">
                <option value="">All Categories</option>
                @foreach ($categoryOptions as $key => $label)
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
                <option value="">Type: Buy / Donate / Exchange</option>
                <option value="sell" @selected($filters['type'] === 'sell')>For Sale</option>
                <option value="donate" @selected($filters['type'] === 'donate')>Free (Donation)</option>
                <option value="exchange" @selected($filters['type'] === 'exchange')>Exchange</option>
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
            {{-- More filters (from the Edu Exchange brief), folded away so the bar above stays as it is --}}
            <details class="ex-more-filters" @if ($moreOpen) open @endif>
                <summary><i class="fa-solid fa-sliders" aria-hidden="true"></i>More filters</summary>
                <div class="ex-more-filters__grid">
                    {{-- School and Class: the school and class a book, notebook or set is for --}}
                    <select class="form-select ex-more-filters__wide" name="school" aria-label="School">
                        <option value="">School: All schools</option>
                        @foreach ($schoolOptions as $school)
                            <option value="{{ $school }}" @selected($filters['school'] === $school)>{{ $school }}</option>
                        @endforeach
                        @if ($filters['school'] !== '' && ! in_array($filters['school'], $schoolOptions, true))
                            <option value="{{ $filters['school'] }}" selected>{{ $filters['school'] }}</option>
                        @endif
                    </select>
                    <select class="form-select" name="class" aria-label="Class or course">
                        <option value="">Class / Course: All</option>
                        @foreach ($classOptions as $class)
                            <option value="{{ $class }}" @selected($filters['class'] === $class)>{{ $class }}</option>
                        @endforeach
                        @if ($filters['class'] !== '' && ! in_array($filters['class'], $classOptions, true))
                            <option value="{{ $filters['class'] }}" selected>{{ $filters['class'] }}</option>
                        @endif
                    </select>
                    <input type="text" class="form-control" name="board" value="{{ $filters['board'] }}" maxlength="60" placeholder="Board / University, e.g. CBSE" aria-label="Board or university">
                    <select class="form-select" name="subcategory" aria-label="Subcategory">
                        <option value="">Subcategory: All</option>
                        @foreach ($subcategoryList as $name)
                            <option value="{{ $name }}" @selected($filters['subcategory'] === $name)>{{ $name }}</option>
                        @endforeach
                        @if ($filters['subcategory'] !== '' && ! in_array($filters['subcategory'], $subcategoryList, true))
                            <option value="{{ $filters['subcategory'] }}" selected>{{ $filters['subcategory'] }}</option>
                        @endif
                    </select>
                    <select class="form-select" name="usage" aria-label="New or used">
                        <option value="">New &amp; Used</option>
                        <option value="new" @selected($filters['usage'] === 'new')>New only</option>
                        <option value="used" @selected($filters['usage'] === 'used')>Used only</option>
                    </select>
                    <input type="number" class="form-control" name="price_min" value="{{ $filters['price_min'] }}" min="0" step="1" placeholder="Min price (₹)" aria-label="Minimum price">
                    <input type="number" class="form-control" name="price_max" value="{{ $filters['price_max'] }}" min="0" step="1" placeholder="Max price (₹)" aria-label="Maximum price">
                    <select class="form-select" name="sort" aria-label="Sort">
                        <option value="">Sort: Best match</option>
                        <option value="recent" @selected($filters['sort'] === 'recent')>Recently added</option>
                    </select>
                    <button type="submit" class="ex-btn ex-btn--green">Apply</button>
                </div>
            </details>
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
                            @php
                                [$badgeText, $badgeClass] = $item->badge();
                                [$priceText, $priceClass] = $item->cardPrice();
                                $saveKey = \App\Models\EduFavourite::kindOf($item).':'.$item->getKey();
                                $isSaved = isset($savedKeys[$saveKey]);
                                // Platform Chat with the lister (not on one's own items)
                                $chatUrl = $item->chatUrl();
                                if ($chatUrl && auth()->check() && $item->chatLister()?->id === auth()->id()) {
                                    $chatUrl = null;
                                }
                            @endphp
                            <article class="ex-card ex-item">
                                <button type="button" class="ex-item__fav{{ $isSaved ? ' is-on' : '' }}" data-ex-save="{{ $saveKey }}" data-ex-url="{{ route('edu-exchange.saved.toggle') }}" data-ex-signed-in="{{ auth()->check() ? '1' : '0' }}" aria-pressed="{{ $isSaved ? 'true' : 'false' }}" aria-label="Save {{ $item->title }}" title="Save">
                                    <i class="{{ $isSaved ? 'fa-solid' : 'fa-regular' }} fa-bookmark" aria-hidden="true"></i>
                                </button>
                                @if ($chatUrl)
                                    {{-- Chat with the lister: a private chat in SoilnWater Chat (edu-exchange.js), under the Save icon --}}
                                    <button type="button" class="ex-item__fav ex-item__chat js-ex-platform-chat-start" data-url="{{ $chatUrl }}" data-signed-in="{{ auth()->check() ? '1' : '0' }}" data-signin-text="Please sign in first to chat with the {{ $item instanceof \App\Models\EduDonation ? 'member' : 'seller' }} on SoilnWater." title="Chat with the {{ $item instanceof \App\Models\EduDonation ? 'member' : 'seller' }}" aria-label="Chat about {{ $item->title }}">
                                        <i class="fa-solid fa-comment-dots" aria-hidden="true"></i>
                                    </button>
                                @endif
                                <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
                                    <span class="ex-badge {{ $badgeClass }}">{{ $badgeText }}</span>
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
                                <div class="ex-item__meta">{{ $item->categoryLabel() }} &nbsp;|&nbsp; {{ $item->conditionLabel() }}{{ $item->cardExtra() ? ' · '.$item->cardExtra() : '' }}</div>
                                <div class="ex-item__price {{ $priceClass }}">{{ $priceText }} @if ($priceClass === '' && $item->mrpLabel())<s class="ex-item__mrp">{{ $item->mrpLabel() }}</s>@endif</div>
                                {{-- (a school's or seller's listing, or a member's own) --}}
                                <div class="ex-item__loc" title="{{ $item->listerLine() }}"><i class="fa-solid {{ $item->listerIcon() }}"></i>{{ $item->listerLine() }}</div>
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

@include('frontend.edu-exchange.partials.signin-modal', ['text' => 'Please sign in first to save items. Saved items are kept under My Listings.'])
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange.js')) }}" defer></script>
@endpush
