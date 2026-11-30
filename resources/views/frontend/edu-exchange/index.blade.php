@extends('frontend.layouts.app')
@section('meta_title', 'Edu Exchange – Buy, Sell, Donate & Exchange Educational Items | SoilnWater')
@section('meta_description', 'A community marketplace for students, parents, teachers and institutions to share books, uniforms, stationery and other educational items, new or used.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // Static content for now (no database yet)
    $categories = [
        ['label' => 'Books', 'img' => 'cat-books', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['label' => 'School Uniforms & Dresses', 'img' => 'cat-uniforms', 'icon' => 'fa-shirt', 'tone' => 'blue'],
        ['label' => 'Stationery', 'img' => 'cat-stationery', 'icon' => 'fa-pencil', 'tone' => 'amber'],
        ['label' => 'School Bags', 'img' => 'cat-bags', 'icon' => 'fa-bag-shopping', 'tone' => 'blue'],
        ['label' => 'Shoes', 'img' => 'cat-shoes', 'icon' => 'fa-shoe-prints', 'tone' => 'slate'],
        ['label' => 'Sports Items', 'img' => 'cat-sports', 'icon' => 'fa-futbol', 'tone' => 'slate'],
        ['label' => 'Study Equipment & Gadgets', 'img' => 'cat-equipment', 'icon' => 'fa-calculator', 'tone' => 'sky'],
        ['label' => 'Lab & Science Kits', 'img' => 'cat-lab', 'icon' => 'fa-flask', 'tone' => 'purple'],
        ['label' => 'School & Hostel Essentials', 'img' => 'cat-essentials', 'icon' => 'fa-palette', 'tone' => 'orange'],
        ['label' => 'Others', 'img' => 'cat-others', 'icon' => 'fa-ellipsis', 'tone' => 'blue'],
    ];

    $tabs = [
        ['label' => 'Featured Listings', 'icon' => 'fa-solid fa-star'],
        ['label' => 'Recently Added', 'icon' => 'fa-regular fa-clock'],
        ['label' => 'Free Donations', 'icon' => 'fa-regular fa-heart'],
        ['label' => 'Wanted Items', 'icon' => 'fa-solid fa-magnifying-glass'],
        ['label' => 'Exchange Items', 'icon' => 'fa-solid fa-right-left'],
    ];

    // type: sale | donate | exchange
    $listings = [
        ['key' => 'listing-ncert-books', 'icon' => 'fa-book', 'tone' => 'red', 'type' => 'sale', 'title' => 'NCERT Class 10 Books Set', 'category' => 'Books', 'condition' => 'Used – Good', 'price' => '₹1,200', 'city' => 'Dehradun'],
        ['key' => 'listing-school-uniform', 'icon' => 'fa-shirt', 'tone' => 'sky', 'type' => 'sale', 'title' => 'School Uniform – Class 6–10', 'category' => 'Uniforms', 'condition' => 'Used – Good', 'price' => '₹800', 'city' => 'Dehradun'],
        ['key' => 'listing-story-books', 'icon' => 'fa-book-open', 'tone' => 'amber', 'type' => 'donate', 'title' => 'Assorted Story Books', 'category' => 'Books', 'condition' => 'Used – Good', 'price' => null, 'city' => 'Dehradun'],
        ['key' => 'listing-school-bag', 'icon' => 'fa-bag-shopping', 'tone' => 'blue', 'type' => 'sale', 'title' => 'School Bag (Premium)', 'category' => 'Bags', 'condition' => 'New', 'price' => '₹1,499', 'city' => 'Dehradun'],
        ['key' => 'listing-stationery-combo', 'icon' => 'fa-pen-ruler', 'tone' => 'pink', 'type' => 'sale', 'title' => 'Stationery Combo Set', 'category' => 'Stationery', 'condition' => 'New', 'price' => '₹399', 'city' => 'Dehradun'],
        ['key' => 'listing-sports-kit', 'icon' => 'fa-basketball', 'tone' => 'orange', 'type' => 'exchange', 'title' => 'Sports Kit (School Use)', 'category' => 'Sports Items', 'condition' => 'Used – Good', 'price' => null, 'city' => 'Dehradun'],
    ];

    $badges = [
        'sale' => ['label' => 'For Sale', 'class' => 'ex-badge--sale'],
        'donate' => ['label' => 'Donate', 'class' => 'ex-badge--donate'],
        'exchange' => ['label' => 'Exchange', 'class' => 'ex-badge--exchange'],
    ];

    $promises = [
        ['icon' => 'fa-leaf', 'title' => 'Affordable Learning', 'text' => 'Buy quality items at lower cost'],
        ['icon' => 'fa-recycle', 'title' => 'Reuse & Reduce Waste', 'text' => 'Give educational items a longer life'],
        ['icon' => 'fa-people-group', 'title' => 'Support the Community', 'text' => 'Help students, schools and families in need'],
        ['icon' => 'fa-shield-halved', 'title' => 'Safe & Verified', 'text' => 'Admin reviewed & community trusted'],
    ];

    $stats = [
        ['value' => '1,248+', 'label' => 'Total Listings', 'icon' => 'fa-users', 'tone' => 'green'],
        ['value' => '328+', 'label' => 'Donations', 'icon' => 'fa-heart', 'tone' => 'red'],
        ['value' => '76+', 'label' => 'Exchanges', 'icon' => 'fa-right-left', 'tone' => 'green'],
        ['value' => '2,500+', 'label' => 'Community Members', 'icon' => 'fa-user-group', 'tone' => 'blue'],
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
                <a href="#ex-listings" class="ex-cat">
                    <img src="{{ asset('assets/images/edu-exchange/'.$category['img'].'.webp') }}" alt="" class="ex-pic">
                    <span>{{ $category['label'] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Filters --}}
        <form class="ex-filters" role="search" onsubmit="return false;">
            <select class="form-select" aria-label="Category">
                <option>All Categories</option>
                @foreach ($categories as $category)
                    <option>{{ $category['label'] }}</option>
                @endforeach
            </select>
            <select class="form-select" aria-label="Condition">
                <option>Condition: New &amp; Used</option>
                <option>New</option>
                <option>Like New</option>
                <option>Used – Good</option>
                <option>Used – Fair</option>
            </select>
            <select class="form-select" aria-label="Listing type">
                <option>Type: Buy / Sell / Donate / Exchange</option>
                <option>For Sale</option>
                <option>Donate</option>
                <option>Exchange</option>
                <option>Wanted</option>
            </select>
            <select class="form-select" aria-label="Location">
                <option>Location: All</option>
                <option>Dehradun</option>
                <option>Haridwar</option>
                <option>Rishikesh</option>
            </select>
            <div class="ex-filters__search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" placeholder="Search for books, uniforms, stationery, bags..." aria-label="Search">
                <button type="submit" class="ex-btn ex-btn--green">Search</button>
            </div>
        </form>

        <div class="ex-market" id="ex-listings">
            <div>
                {{-- Tabs --}}
                <div class="ex-tabs js-ex-tabs" role="tablist">
                    @foreach ($tabs as $tab)
                        <button type="button" class="ex-tab {{ $loop->first ? 'is-active' : '' }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                            <i class="{{ $tab['icon'] }}" aria-hidden="true"></i>{{ $tab['label'] }}
                        </button>
                    @endforeach
                    <a href="#ex-listings" class="ex-tabs__more">View All Listings <i class="fa-solid fa-arrow-right"></i></a>
                </div>

                {{-- Listings --}}
                <div class="ex-listings">
                    @foreach ($listings as $item)
                        <article class="ex-card ex-item">
                            <div class="ex-item__media">
                                <span class="ex-badge {{ $badges[$item['type']]['class'] }}">{{ $badges[$item['type']]['label'] }}</span>
                                <button type="button" class="ex-item__fav js-ex-fav" aria-label="Save {{ $item['title'] }}" aria-pressed="false"><i class="fa-regular fa-heart"></i></button>
                                @include('frontend.edu-exchange.partials.art', ['key' => $item['key'], 'icon' => $item['icon'], 'tone' => $item['tone'], 'alt' => $item['title']])
                            </div>
                            <h3 class="ex-item__title" title="{{ $item['title'] }}">{{ $item['title'] }}</h3>
                            <div class="ex-item__meta">{{ $item['category'] }} &nbsp;|&nbsp; {{ $item['condition'] }}</div>
                            @if ($item['type'] === 'donate')
                                <div class="ex-item__price ex-item__price--donate">Free (Donation)</div>
                            @elseif ($item['type'] === 'exchange')
                                <div class="ex-item__price ex-item__price--exchange">Exchange</div>
                            @else
                                <div class="ex-item__price">{{ $item['price'] }}</div>
                            @endif
                            <div class="ex-item__loc"><i class="fa-solid fa-location-dot"></i>{{ $item['city'] }}</div>
                            <div class="ex-item__actions">
                                <a href="#" class="ex-btn ex-btn--green ex-btn--sm">View Details</a>
                                <a href="#" class="ex-btn ex-btn--outline-gray ex-btn--sm"><i class="fa-brands fa-whatsapp"></i>Enquire</a>
                            </div>
                        </article>
                    @endforeach
                </div>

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
