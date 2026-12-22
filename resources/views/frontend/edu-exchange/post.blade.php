@extends('frontend.layouts.app')
@section('meta_title', 'Post a Listing – Edu Exchange | SoilnWater')
@section('meta_description', 'Sell, exchange or request books, uniforms, stationery and other educational items on SoilnWater Edu Exchange.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
{{-- (the selling fee's payment popup: the same design as Get Premium's) --}}
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/premium-page.css') }}">
@endpush

@section('content')
@php
    // The form saves to EduListingController::store (signed in); categories from EduExchangeCategories.
    // (No Donate type here: donations go through the Donate form, /edu-exchange/donate)
    $listingTypes = [
        ['value' => 'sale', 'title' => 'For Sale', 'text' => 'Sell new or used items', 'icon' => 'fa-cart-shopping', 'tone' => 'green'],
        ['value' => 'exchange', 'title' => 'Exchange', 'text' => 'Swap with another user', 'icon' => 'fa-right-left', 'tone' => 'green'],
        ['value' => 'wanted', 'title' => 'Wanted', 'text' => '(Looking For) Request a specific item / Item list', 'icon' => 'fa-magnifying-glass', 'tone' => 'orange'],
    ];
    $selectedType = in_array(request('type'), array_column($listingTypes, 'value'), true) ? request('type') : 'sale';

    $categoryOptions = $categoryOptions ?? \App\Support\EduExchangeCategories::options();
    $subcategoryOptions = $subcategoryOptions ?? \App\Support\EduExchangeCategories::subcategories();
    $conditionKeys = ['new' => 'New', 'like_new' => 'Like New', 'good' => 'Good', 'fair' => 'Fair'];
    $accountPhone = substr(preg_replace('/\D+/', '', (string) (auth()->user()->phone_number ?? auth()->user()->whatsapp_number ?? '')), -10);
    $classes = ['Nursery – KG', 'Class 1–5', 'Class 6–8', 'Class 9–10', 'Class 11–12', 'Undergraduate', 'Postgraduate', 'Competitive Exams', 'Other'];
    $boards = ['CBSE', 'ICSE', 'Uttarakhand Board', 'State Board', 'University', 'Other'];
    // States: from the states table (EduExchangeController::postListing); cities come from Google's suggestions
    $stateGroups = $stateGroups ?? collect();

    $guide = [
        'Choose the right listing type (Sell, Exchange or Wanted).',
        'Add a clear and descriptive title.',
        'Select the correct category and condition.',
        'Upload good quality and real photos (multiple angles if possible).',
        'Mention class, board, edition and other important details.',
        'Set a fair price for your item.',
        'Provide your location and delivery option.',
    ];

    $popular = [
        ['label' => 'Books', 'query' => ['category' => 'book'], 'img' => 'cat-books', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['label' => 'Uniforms & Dresses', 'query' => ['category' => 'uniform'], 'img' => 'cat-uniforms', 'icon' => 'fa-shirt', 'tone' => 'blue'],
        ['label' => 'Stationery', 'query' => ['category' => 'stationery'], 'img' => 'cat-stationery', 'icon' => 'fa-pencil', 'tone' => 'amber'],
        ['label' => 'School Bags', 'query' => ['category' => 'essentials', 'subcategory' => 'Bags'], 'img' => 'cat-bags', 'icon' => 'fa-bag-shopping', 'tone' => 'blue'],
        ['label' => 'Shoes', 'query' => ['category' => 'uniform', 'subcategory' => 'Shoes'], 'img' => 'cat-shoes', 'icon' => 'fa-shoe-prints', 'tone' => 'slate'],
        ['label' => 'Sports Items', 'query' => ['category' => 'sports'], 'img' => 'cat-sports', 'icon' => 'fa-futbol', 'tone' => 'orange'],
        ['label' => 'Study Equipment', 'query' => ['category' => 'equipment'], 'img' => 'cat-equipment', 'icon' => 'fa-calculator', 'tone' => 'sky'],
        ['label' => 'Lab & Science Kits', 'query' => ['category' => 'lab'], 'img' => 'cat-lab', 'icon' => 'fa-flask', 'tone' => 'purple'],
        ['label' => 'Art & Craft', 'query' => ['category' => 'art'], 'img' => 'cat-essentials', 'icon' => 'fa-palette', 'tone' => 'red'],
    ];

    $notes = [
        'Only educational and student-related items are allowed.',
        'Do not list prohibited, counterfeit or unsafe items.',
        'Use real photos and honest condition details.',
        'All listings are subject to admin review and approval.',
        'Be respectful and follow SoilnWater community guidelines.',
    ];
@endphp

<div class="ex-page">
    {{-- Back button and breadcrumb --}}
    <div class="ex-pdp-band ex-backband">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('edu-exchange.index')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>Post a Listing</span>
            </nav>
        </div>
    </div>

    {{-- Hero --}}
    <section class="ex-hero ex-hero--compact">
        <div class="ex-container ex-hero__inner">
            <div>
                <span class="ex-hero__badge"><i class="fa-solid fa-leaf"></i>Edu Exchange</span>
                <h1 class="ex-hero__title">Post a Listing</h1>
                <p class="ex-hero__text mb-0">Sell, Exchange or Request educational items</p>
            </div>
            @include('frontend.edu-exchange.partials.hero-art', ['key' => 'hero-marketplace'])
        </div>
    </section>

    <div class="ex-container">
        <div class="ex-formwrap">
            <form class="ex-card ex-form js-ex-form" novalidate method="POST" action="{{ route('edu-exchange.post.store') }}" enctype="multipart/form-data"
                  data-ex-submit data-ex-draft="edu-exchange-post" data-ex-signed-in="{{ auth()->check() ? '1' : '0' }}"
                  data-ex-sell-access="{{ $sellerFee['mode'] ?? 'paid' }}"
                  @if (($sellerFee['mode'] ?? 'paid') !== 'paid') data-ex-fee-rules="{{ json_encode(($sellerFee['post'] ?? []) + ['member' => $sellerFee['member'] ?? false]) }}" @endif>
                @csrf
                {{-- 1. Type --}}
                <section class="ex-step">
                    <h2 class="ex-step__title"><span class="ex-step__num">1</span>Choose Listing Type <span class="ex-req">*</span></h2>
                    <div class="ex-choices ex-choices--3">
                        @foreach ($listingTypes as $type)
                            <label class="ex-choice ex-choice--top">
                                <input type="radio" name="listing_type" value="{{ $type['value'] }}" @checked($type['value'] === $selectedType)>
                                <span class="ex-choice__box">
                                    <i class="fa-solid {{ $type['icon'] }} ex-choice__icon ex-ink--{{ $type['tone'] }}" aria-hidden="true"></i>
                                    <span><strong>{{ $type['title'] }}</strong><small>{{ $type['text'] }}</small></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- 2. Item details --}}
                <section class="ex-step">
                    {{-- (data-ex-text: the text for each listing type, data-text-{type}; data-ex-ph: the placeholder, data-ph-{type}) --}}
                    <h2 class="ex-step__title"><span class="ex-step__num">2</span><span data-ex-text data-text-wanted="What You Need">Item Details</span></h2>
                    <div class="ex-row ex-row--2">
                        <div>
                            <label class="ex-label" for="exTitle"><span data-ex-text data-text-wanted="What are you looking for?">Listing Title</span> <span class="ex-req">*</span></label>
                            <input type="text" id="exTitle" name="title" class="form-control js-ex-preview-title" maxlength="120" data-ex-ph
                                   data-ph-exchange="e.g. Class 10 NCERT Books Set (to exchange)"
                                   data-ph-wanted="e.g. Class 11 Physics book (HC Verma), School Uniform size 32"
                                   placeholder="e.g. NCERT Class 10 Books Set, School Uniform (Class 6–10)">
                        </div>
                        <div>
                            <label class="ex-label" for="exCategory">Main Category <span class="ex-req">*</span></label>
                            <select id="exCategory" name="category" class="form-select js-ex-preview-category">
                                <option value="">Select Category</option>
                                @foreach ($categoryOptions as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="ex-row ex-row--2">
                        <div>
                            <label class="ex-label" for="exSubcategory">Subcategory</label>
                            {{-- (its options follow the Main Category: data-ex-subcategories, edu-exchange.js) --}}
                            <select id="exSubcategory" name="subcategory" class="form-select js-ex-other-select js-ex-subcategory" data-other-field="#exSubcategoryOther"
                                    data-ex-category="#exCategory" data-ex-subcategories="{{ json_encode($subcategoryOptions) }}">
                                <option value="">Select Subcategory</option>
                            </select>
                            {{-- (shown only when "Other" is chosen) --}}
                            <input type="text" id="exSubcategoryOther" name="subcategory_other" class="form-control mt-2 d-none" maxlength="120"
                                   placeholder="Write the subcategory, e.g. Atlas, Comics" aria-label="Write the subcategory">
                        </div>
                        <div>
                            <span class="ex-label"><span data-ex-text data-text-wanted="Acceptable Condition">Item Condition</span> <span class="ex-req">*</span> <i class="fa-solid fa-circle-info text-secondary" title="New: unused. Like New: used once or twice. Good: normal signs of use. Fair: visible wear but fully usable."></i></span>
                            <div class="ex-segs js-ex-preview-condition" role="radiogroup" aria-label="Item Condition">
                                {{-- ("Any": only for a Wanted request) --}}
                                {{-- (data-ex-fee-condition: the high price charge is for New items only, edu-seller-membership.js) --}}
                                <label class="ex-seg" data-ex-show-for="wanted"><input type="radio" name="condition" value="any" data-ex-fee-condition><span>Any</span></label>
                                @foreach ($conditionKeys as $conditionKey => $condition)
                                    <label class="ex-seg"><input type="radio" name="condition" value="{{ $conditionKey }}" data-ex-fee-condition @checked($conditionKey === 'good')><span>{{ $condition }}</span></label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="ex-row ex-row--3">
                        <div>
                            <label class="ex-label" for="exBrand">Brand / Publisher</label>
                            <input type="text" id="exBrand" name="brand" class="form-control" maxlength="160" placeholder="e.g. NCERT, Arihant, etc.">
                        </div>
                        <div>
                            <label class="ex-label" for="exClass">Class / Course</label>
                            <select id="exClass" name="class_label" class="form-select">
                                <option value="">Select Class / Course</option>
                                @foreach ($classes as $class)<option>{{ $class }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ex-label" for="exBoard">Board / University</label>
                            <select id="exBoard" name="board" class="form-select">
                                <option value="">Select Board / University</option>
                                @foreach ($boards as $board)<option>{{ $board }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <label class="ex-label" for="exDescription">Description <span class="ex-req">*</span></label>
                    @include('frontend.edu-exchange.partials.editor', ['id' => 'exDescription', 'name' => 'description', 'max' => 1000, 'placeholder' => 'Describe the item, its condition, included items, edition, etc.', 'placeholders' => [
                        'exchange' => 'Describe your item and its condition, and what you would like in return.',
                        'wanted' => 'Describe what you need: class, subject, edition, author, size, quantity, etc.',
                    ]])
                </section>

                {{-- 3. Price --}}
                {{-- (data-ex-show-for / data-ex-hide-for follow the listing type chosen in step 1) --}}
                <section class="ex-step">
                    <h2 class="ex-step__title"><span class="ex-step__num">3</span><span data-ex-text data-text-exchange="Exchange Details" data-text-wanted="Request Details">Pricing &amp; Quantity</span></h2>
                    <div class="ex-row ex-row--qty">
                        <div>
                            <label class="ex-label" for="exQty"><span data-ex-text data-text-wanted="Quantity Needed">Quantity</span> <span class="ex-req">*</span></label>
                            <div class="ex-qty js-ex-qty">
                                <button type="button" data-step="-1" aria-label="Decrease quantity"><i class="fa-solid fa-minus"></i></button>
                                <input type="number" id="exQty" name="quantity" value="1" min="1" max="999">
                                <button type="button" data-step="1" aria-label="Increase quantity"><i class="fa-solid fa-plus"></i></button>
                            </div>
                        </div>
                        {{-- For sale only: the prices --}}
                        <div data-ex-show-for="sale">
                            <label class="ex-label" for="exOriginal">Original Price <small>(Optional)</small></label>
                            <div class="input-group ex-money">
                                <span class="input-group-text">₹</span>
                                <input type="number" id="exOriginal" name="original_price" class="form-control js-ex-preview-mrp" placeholder="e.g. 1,500" min="0" data-ex-fee-original>
                            </div>
                        </div>
                        <div data-ex-show-for="sale">
                            <label class="ex-label" for="exPrice">Selling Price <span class="ex-req">*</span></label>
                            <div class="input-group ex-money ex-money--accent">
                                <span class="input-group-text">₹</span>
                                <input type="number" id="exPrice" name="price" class="form-control js-ex-preview-price" placeholder="e.g. 800" min="0" data-ex-fee-price>
                            </div>
                        </div>
                        <label class="ex-check-tag" data-ex-show-for="sale"><input type="checkbox" name="negotiable" checked>Negotiable</label>
                    </div>
                    {{-- (the selling price can never be more than the original price: edu-exchange.js, and the server) --}}
                    <p class="ex-field-error js-ex-price-error d-none" data-ex-show-for="sale"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>The selling price cannot be more than the original price.</p>
                    {{-- (without the membership: the high price charge, when the price is more than the set % of the original;
                         its own line under the prices, so the fields stay in line; edu-seller-membership.js) --}}
                    <div class="small mt-2 text-warning-emphasis js-ex-fee-note" data-ex-show-for="sale" hidden></div>

                    {{-- Exchange only: what they want in return --}}
                    <div class="ex-type-fields ex-type-fields--exchange" data-ex-show-for="exchange">
                        <div class="ex-row ex-row--2">
                            <div>
                                <label class="ex-label" for="exExchangeFor">What do you want in exchange? <span class="ex-req">*</span></label>
                                <input type="text" id="exExchangeFor" name="exchange_for" class="form-control js-ex-preview-exchange" maxlength="160" placeholder="e.g. Class 11 Physics & Chemistry books (CBSE)">
                            </div>
                            <div>
                                <label class="ex-label" for="exExchangeCategory">Accept items from</label>
                                <select id="exExchangeCategory" name="exchange_category" class="form-select">
                                    <option value="any">Any category</option>
                                    @foreach ($categoryOptions as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <div class="ex-row ex-row--2 mb-0">
                            <div>
                                <label class="ex-label" for="exItemValue">Approx. value of your item <small>(Optional)</small></label>
                                <div class="input-group ex-money">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" id="exItemValue" name="item_value" class="form-control" placeholder="e.g. 1,200" min="0">
                                </div>
                            </div>
                            <label class="ex-check-tag ex-check-tag--wrap"><input type="checkbox" name="cash_difference">I'm open to adding or taking a cash difference</label>
                        </div>
                    </div>

                    {{-- Wanted only: budget and by when --}}
                    <div class="ex-type-fields ex-type-fields--wanted" data-ex-show-for="wanted">
                        <div class="ex-row ex-row--2 mb-0">
                            <div>
                                <label class="ex-label" for="exBudget">Your budget (up to) <small>(Optional)</small></label>
                                <div class="input-group ex-money">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" id="exBudget" name="budget" class="form-control js-ex-preview-budget" placeholder="e.g. 500" min="0">
                                </div>
                            </div>
                            <div>
                                <label class="ex-label" for="exNeededBy">Needed by <small>(Optional)</small></label>
                                <input type="date" id="exNeededBy" name="needed_by" class="form-control" min="{{ now()->toDateString() }}">
                            </div>
                        </div>
                        <label class="ex-check-tag mt-2"><input type="checkbox" name="accept_donation" checked>Free / donated items are also welcome</label>
                    </div>

                    <p class="ex-hint mt-2" data-ex-show-for="sale"><i class="fa-solid fa-circle-info"></i>Want to give it away for free? Use the <a href="{{ route('edu-exchange.donate') }}">Donate form</a> instead.</p>
                </section>

                {{-- 4. Photos --}}
                <section class="ex-step">
                    <h2 class="ex-step__title"><span class="ex-step__num">4</span><span data-ex-text data-text-wanted="Reference Photo (optional)">Photos</span></h2>
                    <p class="ex-hint mb-2" data-ex-show-for="wanted"><i class="fa-solid fa-circle-info"></i>A photo of the book cover or item you need helps people find it for you.</p>
                    @include('frontend.edu-exchange.partials.photos', ['hint' => 'Add clear photos (max 8) • JPG, PNG • Up to 5 MB each', 'samples' => false, 'max' => \App\Models\EduDonation::MAX_LISTING_PHOTOS])
                </section>

                {{-- 5. Location --}}
                <section class="ex-step">
                    <div class="ex-step__title-row">
                        <h2 class="ex-step__title"><span class="ex-step__num">5</span>Location &amp; Delivery</h2>
                        <button type="button" class="ex-btn ex-btn--outline-green ex-btn--sm js-ex-detect-location">
                            <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i><span>Use my current location</span>
                        </button>
                    </div>
                    <div class="ex-row ex-row--3 js-ex-location">
                        <div>
                            <label class="ex-label" for="exState">State <span class="ex-req">*</span></label>
                            <select id="exState" name="state" class="form-select js-ex-state">
                                <option value="">Select State</option>
                                @foreach ($stateGroups as $group => $names)
                                    <optgroup label="{{ $group }}">
                                        @foreach ($names as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ex-label" for="exCity">City <span class="ex-req">*</span></label>
                            <input type="text" id="exCity" name="city" class="form-control js-ex-city" maxlength="120" autocomplete="off" placeholder="Start typing your city…">
                        </div>
                        <div>
                            <label class="ex-label" for="exPin">PIN Code</label>
                            <input type="text" id="exPin" name="pincode" class="form-control js-ex-pin" placeholder="e.g. 248001" inputmode="numeric" maxlength="6" pattern="[0-9]{6}">
                        </div>
                    </div>
                    <span class="ex-label"><span data-ex-text data-text-wanted="How will you get it?">Delivery / Pickup Option</span> <span class="ex-req">*</span></span>
                    <div class="ex-radios">
                        @foreach (['pickup' => ['Pickup Only', 'I will collect it'], 'shipping' => ['Shipping Only', 'Deliver / ship to me'], 'both' => ['Both (Pickup & Shipping)', 'Either way']] as $value => [$label, $wantedLabel])
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="delivery" id="exDelivery{{ $value }}" value="{{ $value }}" @checked($value === 'pickup')>
                                <label class="form-check-label" for="exDelivery{{ $value }}"><span data-ex-text data-text-wanted="{{ $wantedLabel }}">{{ $label }}</span></label>
                            </div>
                        @endforeach
                    </div>

                    {{-- For Sale, Shipping or Both: who pays the delivery charges; the buyer's charge is added to the price --}}
                    <div class="ex-delivery-charges js-ex-delivery-charges" data-ex-show-for="sale">
                        <span class="ex-label">Delivery Charges <span class="ex-req">*</span></span>
                        <div class="ex-radios">
                            @foreach (\App\Models\EduDonation::DELIVERY_PAID_BY as $value => $label)
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="delivery_paid_by" id="exDeliveryPaid{{ $value }}" value="{{ $value }}" @checked($value === 'seller')>
                                    <label class="form-check-label" for="exDeliveryPaid{{ $value }}">{{ $value === 'seller' ? 'I will pay (Free Delivery)' : 'Buyer will pay' }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="ex-delivery-charges__amount js-ex-delivery-amount">
                            <label class="ex-label" for="exDeliveryCharge">Delivery Charge Amount <span class="ex-req">*</span></label>
                            <div class="input-group ex-money">
                                <span class="input-group-text">₹</span>
                                <input type="number" id="exDeliveryCharge" name="delivery_charge" class="form-control" placeholder="e.g. 60" min="1" max="99999" step="1">
                            </div>
                            <p class="ex-delivery-charges__total js-ex-delivery-total" aria-live="polite"></p>
                        </div>
                        <p class="ex-hint mb-0"><i class="fa-solid fa-circle-info"></i>Pickup is always free. The delivery charge is added to the selling price for buyers who want the item delivered.</p>
                    </div>
                </section>

                {{-- 6. Contact --}}
                <section class="ex-step">
                    <h2 class="ex-step__title"><span class="ex-step__num">6</span>Contact &amp; Visibility</h2>
                    <div class="ex-row ex-row--2">
                        <div>
                            {{-- (one or more: at least one is required) --}}
                            <span class="ex-label">Contact Preference <span class="ex-req">*</span> <small>(choose one or both)</small></span>
                            <div class="ex-contact-options js-ex-contact-options" role="group" aria-label="Contact preference">
                                <label class="ex-contact-option">
                                    <input type="checkbox" name="contact[]" value="chat" checked>
                                    <span>
                                        <i class="fa-solid fa-comments" aria-hidden="true"></i>
                                        <span><strong>Platform Enquiry</strong><small>Messages on SoilnWater</small></span>
                                    </span>
                                </label>
                                <label class="ex-contact-option">
                                    <input type="checkbox" name="contact[]" value="call">
                                    <span>
                                        <i class="fa-solid fa-phone" aria-hidden="true"></i>
                                        <span><strong>Call / WhatsApp</strong><small>Your phone number is shown</small></span>
                                    </span>
                                </label>
                            </div>
                            <p class="ex-field-error js-ex-contact-error d-none"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>Choose at least one way to be contacted.</p>
                            {{-- "Call / WhatsApp": the number (required), also the one used for pickup / delivery --}}
                            <div class="ex-don-phone js-ex-don-phone d-none">
                                <label class="ex-label" for="exPhone">Phone Number <span class="ex-req">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">+91</span>
                                    <input type="tel" id="exPhone" name="phone" class="form-control" value="{{ $accountPhone }}" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" autocomplete="tel-national" placeholder="10-digit mobile number" disabled>
                                </div>
                                <p class="ex-hint mt-1"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Shown on your listing for calls and WhatsApp.</p>
                                <p class="ex-field-error js-ex-phone-error d-none"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>Please enter a valid 10-digit mobile number.</p>
                            </div>
                        </div>
                        <div>
                            {{-- (always Available when posting; Reserved / Sold / Given Away come later, and hide it) --}}
                            <span class="ex-label">Availability</span>
                            <div class="ex-avail-fixed">
                                <span class="ex-avail-fixed__dot" aria-hidden="true"></span>Available
                                <input type="hidden" name="availability" value="available">
                            </div>
                            <p class="ex-hint mt-2 mb-0"><i class="fa-solid fa-circle-info"></i>New listings are always Available. Later you can mark one Reserved or Sold / Given Away: it is then hidden from everyone.</p>
                        </div>
                    </div>
                    {{-- (every listing has Platform Chat: the member accepts SoilnWater's role) --}}
                    <div class="form-check ex-confirm ex-terms-check">
                        <input class="form-check-input js-ex-terms" type="checkbox" id="exPlatformTerms" name="platform_terms" value="1" required>
                        <label class="form-check-label" for="exPlatformTerms">{{ \App\Models\EduDonation::PLATFORM_TERMS }} <span class="ex-req">*</span></label>
                        <p class="ex-field-error js-ex-terms-error d-none"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>Please tick this box to accept before submitting.</p>
                    </div>
                    {{-- How long it is shown: the days the member chooses (at most EduDonation::maxShowDaysFor()), or
                         else the usual time: 30 days, or while the seller membership lasts. After that it is no longer
                         shown in Edu Exchange (it can be renewed from My Listings); edu-exchange.js shows the date. --}}
                    @php
                        $showUsualUntil = \App\Models\EduDonation::shownUntilFor(auth()->user());
                        $showMaxDays = \App\Models\EduDonation::maxShowDaysFor(auth()->user());
                    @endphp
                    <div class="ex-duration ex-show-days">
                        <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                        <div class="ex-show-days__body">
                            <label class="ex-label mb-1" for="exShowDays"><strong>Show my listing for</strong></label>
                            <div class="ex-show-days__field">
                                <input type="number" id="exShowDays" name="show_days" class="form-control js-ex-show-days" min="1" max="{{ $showMaxDays }}" step="1" inputmode="numeric" placeholder="{{ $showUsualUntil ? 30 : '' }}">
                                <span>days after approval</span>
                            </div>
                            <span class="d-block mt-1 js-ex-show-until" data-usual="{{ $showUsualUntil ? 'Leave it empty for the usual time: until about '.$showUsualUntil->format('j M Y').'.' : 'Leave it empty to show it until you mark it Sold (your Seller Membership has no end date).' }}">{{ $showUsualUntil ? 'Leave it empty for the usual time: until about '.$showUsualUntil->format('j M Y').'.' : 'Leave it empty to show it until you mark it Sold (your Seller Membership has no end date).' }}</span>
                            <span class="d-block">After that it is no longer shown in Edu Exchange; you can renew it from My Listings. Up to {{ $showMaxDays }} days.</span>
                            <p class="ex-field-error js-ex-show-days-error d-none"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>Enter between 1 and {{ $showMaxDays }} days, or leave it empty.</p>
                        </div>
                    </div>
                    <div class="form-check ex-confirm">
                        <input class="form-check-input js-ex-confirm" type="checkbox" id="exConfirm" name="confirm" value="1" required>
                        <label class="form-check-label" for="exConfirm"><span data-ex-text data-text-wanted="I confirm that this request is genuine, that I need these items for educational use, and that the information provided is true and accurate.">I confirm that I own this item or have the authority to sell or exchange it, and the information provided is true and accurate.</span> I agree to the <a href="{{ route('frontend.terms.show', ['moduleKey' => 'edu_exchange']) }}" target="_blank" rel="noopener" class="ex-terms-link">Terms &amp; Conditions</a>. <span class="ex-req">*</span></label>
                        <p class="ex-field-error js-ex-confirm-error d-none"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>Please tick this box to confirm before submitting.</p>
                    </div>

                    {{-- For Sale: every charge for posting it, last, just above Submit (without the membership;
                         the amounts follow the prices: edu-seller-membership.js, the same as EduListingFee::quote()) --}}
                    @auth
                        @php
                            $postFee = $sellerFee['post'] ?? ['required' => false, 'available' => false, 'markup' => ['active' => false]];
                            $markupRule = $postFee['markup'] ?? ['active' => false, 'percent' => 0, 'limit' => 0];
                            $pct = fn ($value) => \App\Support\EduListingFee::percentLabel((float) $value);
                        @endphp
                        @if ($sellerFee['member'] ?? false)
                            <div class="ex-duration ex-charges" data-ex-show-for="sale">
                                <i class="fa-solid fa-circle-check"></i>
                                <div><strong>No posting charges</strong><span>@if (! empty($sellerFee['current']))You have the Seller Membership ({{ $sellerFee['current']['plan'] }}, {{ $sellerFee['current']['validity'] }}, {{ $sellerFee['current']['listings'] }}): post items For Sale with no charges.@else You have the Seller Membership: post items For Sale with no charges.@endif</span></div>
                            </div>
                        @elseif (! empty($postFee['available']))
                            <div class="ex-duration ex-charges js-ex-charges" data-ex-show-for="sale">
                                <i class="fa-solid fa-receipt"></i>
                                <div class="ex-charges__body">
                                    <strong>Posting charges for this listing</strong>
                                    <ul class="ex-charges__list">
                                        @if (! empty($postFee['required']))
                                            <li><span>Posting charge (per listing)</span><b>{{ $postFee['formatted'] }}</b></li>
                                        @endif
                                        @if (! empty($markupRule['active']))
                                            <li>
                                                <span>High price charge: {{ $pct($markupRule['percent']) }} of the selling price
                                                    <small>Only for New items, when the selling price is more than {{ $pct($markupRule['limit']) }} of the original price</small></span>
                                                <b class="js-ex-charges-markup">Not applicable</b>
                                            </li>
                                        @endif
                                        <li class="ex-charges__total"><span>Total to pay before posting <small>(incl. 18% GST)</small></span><b class="js-ex-charges-total">{{ $postFee['formatted'] }}</b></li>
                                    </ul>
                                    <span>You pay it by UPI in the next step, with the payment screenshot; the admin verifies it while approving your listing.@if ($sellerFee['membership'] ?? false) Or take a Seller Membership plan ({{ $sellerFee['from'] ?? $sellerFee['formatted'] }}): no posting charges while it lasts.@endif @if (! empty($sellerFee['current']) && empty($sellerFee['current']['free'])) Your {{ $sellerFee['current']['plan'] }} membership's For Sale listings are used up.@endif</span>
                                    @if (($sellerFee['membership'] ?? false) && ($sellerFee['mode'] ?? '') === 'can_submit')<button type="button" class="ex-btn ex-btn--outline-green js-ex-membership-open ex-charges__plans"><i class="fa-solid fa-crown"></i>View membership plans</button>@endif
                                </div>
                            </div>
                        @elseif ($sellerFee['membership'] ?? false)
                            <div class="ex-duration ex-charges" data-ex-show-for="sale">
                                <i class="fa-solid fa-receipt"></i>
                                <div><strong>Seller Membership needed</strong><span>To post items For Sale, take a Seller Membership plan ({{ $sellerFee['from'] ?? $sellerFee['formatted'] }}). You pay it by UPI when you submit.</span>@if (($sellerFee['membership'] ?? false) && ($sellerFee['mode'] ?? '') === 'can_submit')<button type="button" class="ex-btn ex-btn--outline-green js-ex-membership-open ex-charges__plans"><i class="fa-solid fa-crown"></i>View membership plans</button>@endif</div>
                            </div>
                        @endif
                    @endauth
                </section>

                <div class="ex-form__actions">
                    <button type="button" class="ex-btn ex-btn--outline-green ex-btn--lg js-ex-draft"><i class="fa-regular fa-floppy-disk"></i>Save as Draft</button>
                    <button type="submit" class="ex-btn ex-btn--green ex-btn--lg js-ex-submit"><i class="fa-solid fa-paper-plane"></i><span data-ex-text data-text-exchange="Submit Exchange for Review" data-text-wanted="Post Wanted Request">Submit Listing for Review</span></button>
                </div>
            </form>

            {{-- A visitor who is not signed in: submitting asks them to sign in first --}}
            @include('frontend.edu-exchange.partials.signin-modal', ['text' => 'Sign in to your SoilnWater account to post your listing. You will come back to this page after signing in.'])

            {{-- For Sale without the seller membership: the payment (QR) popup (pay for this listing, or take the membership) --}}
            @auth
                @if (($sellerFee['mode'] ?? 'paid') !== 'paid')
                    @include('frontend.edu-exchange.partials.selling-fee-modal', ['fee' => $sellerFee])
                @endif
            @endauth

            {{-- Sidebar --}}
            <aside class="ex-aside">
                {{-- How the listing will look in Edu Exchange: follows the form as it is filled --}}
                <section class="ex-card ex-box ex-preview js-ex-preview">
                    <h2 class="ex-box__title"><i class="fa-solid fa-eye"></i>Preview</h2>
                    <p class="ex-preview__lead">How your listing will look in Edu Exchange</p>
                    <article class="ex-card ex-item ex-preview__card">
                        <div class="ex-item__media">
                            <span class="ex-badge js-ex-preview-badge ex-badge--sale">For Sale</span>
                            <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid fa-book js-ex-preview-icon"></i></span>
                        </div>
                        <h3 class="ex-item__title js-ex-preview-title-out">Your item title</h3>
                        <div class="ex-item__meta js-ex-preview-meta">Category &nbsp;|&nbsp; Good</div>
                        <div class="ex-item__price js-ex-preview-price-out">₹ —</div>
                        <div class="ex-item__loc"><i class="fa-solid fa-location-dot"></i><span class="js-ex-preview-city">Your city</span></div>
                    </article>
                </section>

                <section class="ex-card ex-box">
                    <h2 class="ex-box__title"><i class="fa-solid fa-book-open"></i>Item Listing Guide</h2>
                    <ul class="ex-checklist">
                        @foreach ($guide as $line)
                            <li><i class="fa-solid fa-circle-check"></i>{{ $line }}</li>
                        @endforeach
                    </ul>
                </section>

                <section class="ex-card ex-box">
                    <h2 class="ex-box__title">Popular Categories</h2>
                    <div class="ex-minis">
                        @foreach ($popular as $category)
                            <a href="{{ route('edu-exchange.index', $category['query']) }}" class="ex-mini">
                                <img src="{{ asset('assets/images/edu-exchange/'.$category['img'].'.webp') }}" alt="" class="ex-pic">
                                <span>{{ $category['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>

                <section class="ex-card ex-box ex-box--note">
                    <h2 class="ex-box__title"><i class="fa-solid fa-shield-halved"></i>Important Notes</h2>
                    <ul class="ex-dots">
                        @foreach ($notes as $note)
                            <li>{{ $note }}</li>
                        @endforeach
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange.js')) }}" defer></script>
@auth
    @if (($sellerFee['mode'] ?? 'paid') !== 'paid')
        <script src="{{ asset('assets/js/edu-seller-membership.js') }}?v={{ @filemtime(public_path('assets/js/edu-seller-membership.js')) }}" defer></script>
    @endif
@endauth
@endpush
