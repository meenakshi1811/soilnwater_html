@extends('frontend.layouts.app')
@section('meta_title', 'Post a Listing – Edu Exchange | SoilnWater')
@section('meta_description', 'Sell, donate, exchange or request books, uniforms, stationery and other educational items on SoilnWater Edu Exchange.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // Static content for now (no database yet)
    $listingTypes = [
        ['value' => 'sale', 'title' => 'For Sale', 'text' => 'Sell new or used items', 'icon' => 'fa-cart-shopping', 'tone' => 'green'],
        ['value' => 'donate', 'title' => 'Donate', 'text' => 'Give for free to those in need', 'icon' => 'fa-heart', 'tone' => 'red'],
        ['value' => 'exchange', 'title' => 'Exchange', 'text' => 'Swap with another user', 'icon' => 'fa-right-left', 'tone' => 'green'],
        ['value' => 'wanted', 'title' => 'Wanted', 'text' => '(Looking For) Request a specific item / Item list', 'icon' => 'fa-magnifying-glass', 'tone' => 'orange'],
    ];
    $selectedType = in_array(request('type'), array_column($listingTypes, 'value'), true) ? request('type') : 'sale';

    $mainCategories = ['Books', 'School Uniforms & Dresses', 'Stationery', 'School Bags', 'Shoes', 'Sports Items', 'Study Equipment & Gadgets', 'Lab & Science Kits', 'School & Hostel Essentials', 'Art & Craft', 'Others'];
    $classes = ['Nursery – KG', 'Class 1–5', 'Class 6–8', 'Class 9–10', 'Class 11–12', 'Undergraduate', 'Postgraduate', 'Competitive Exams', 'Other'];
    $boards = ['CBSE', 'ICSE', 'Uttarakhand Board', 'State Board', 'University', 'Other'];
    // States: from the states table (EduExchangeController::postListing); cities come from Google's suggestions
    $stateGroups = $stateGroups ?? collect();

    $guide = [
        'Choose the right listing type (Sell, Donate, Exchange or Wanted).',
        'Add a clear and descriptive title.',
        'Select the correct category and condition.',
        'Upload good quality and real photos (multiple angles if possible).',
        'Mention class, board, edition and other important details.',
        'Set a fair price or mark it as Donation.',
        'Provide your location and delivery option.',
    ];

    $popular = [
        ['label' => 'Books', 'img' => 'cat-books', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['label' => 'Uniforms & Dresses', 'img' => 'cat-uniforms', 'icon' => 'fa-shirt', 'tone' => 'blue'],
        ['label' => 'Stationery', 'img' => 'cat-stationery', 'icon' => 'fa-pencil', 'tone' => 'amber'],
        ['label' => 'School Bags', 'img' => 'cat-bags', 'icon' => 'fa-bag-shopping', 'tone' => 'blue'],
        ['label' => 'Shoes', 'img' => 'cat-shoes', 'icon' => 'fa-shoe-prints', 'tone' => 'slate'],
        ['label' => 'Sports Items', 'img' => 'cat-sports', 'icon' => 'fa-futbol', 'tone' => 'orange'],
        ['label' => 'Study Equipment', 'img' => 'cat-equipment', 'icon' => 'fa-calculator', 'tone' => 'sky'],
        ['label' => 'Lab & Science Kits', 'img' => 'cat-lab', 'icon' => 'fa-flask', 'tone' => 'purple'],
        ['label' => 'Art & Craft', 'img' => 'cat-essentials', 'icon' => 'fa-palette', 'tone' => 'red'],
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
    {{-- Hero --}}
    <section class="ex-hero ex-hero--compact">
        <div class="ex-container ex-hero__inner">
            <div>
                <span class="ex-hero__badge"><i class="fa-solid fa-leaf"></i>Edu Exchange</span>
                <h1 class="ex-hero__title">Post a Listing</h1>
                <p class="ex-hero__text mb-0">Sell, Donate, Exchange or Request educational items</p>
            </div>
            @include('frontend.edu-exchange.partials.hero-art', ['key' => 'hero-marketplace'])
        </div>
    </section>

    <div class="ex-container">
        <div class="ex-formwrap">
            <form class="ex-card ex-form js-ex-form" novalidate data-ex-message="Thanks! Your listing will be sent for review once posting goes live.">
                {{-- 1. Type --}}
                <section class="ex-step">
                    <h2 class="ex-step__title"><span class="ex-step__num">1</span>Choose Listing Type <span class="ex-req">*</span></h2>
                    <div class="ex-choices">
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
                    <h2 class="ex-step__title"><span class="ex-step__num">2</span>Item Details</h2>
                    <div class="ex-row ex-row--2">
                        <div>
                            <label class="ex-label" for="exTitle">Listing Title <span class="ex-req">*</span></label>
                            <input type="text" id="exTitle" class="form-control" placeholder="e.g. NCERT Class 10 Books Set, School Uniform (Class 6–10)">
                        </div>
                        <div>
                            <label class="ex-label" for="exCategory">Main Category <span class="ex-req">*</span></label>
                            <select id="exCategory" class="form-select">
                                <option value="">Select Category</option>
                                @foreach ($mainCategories as $category)<option>{{ $category }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="ex-row ex-row--2">
                        <div>
                            <label class="ex-label" for="exSubcategory">Subcategory</label>
                            <select id="exSubcategory" name="subcategory" class="form-select js-ex-other-select" data-other-field="#exSubcategoryOther">
                                <option value="">Select Subcategory</option>
                                <option>Textbooks</option>
                                <option>Reference Books</option>
                                <option>Story Books</option>
                                <option>Guides &amp; Workbooks</option>
                                <option value="other">Other Books</option>
                            </select>
                            {{-- (shown only when "Other Books" is chosen) --}}
                            <input type="text" id="exSubcategoryOther" name="subcategory_other" class="form-control mt-2 d-none" maxlength="120"
                                   placeholder="Specify the type of book, e.g. Dictionary, Atlas, Comics" aria-label="Specify the type of book">
                        </div>
                        <div>
                            <span class="ex-label">Item Condition <span class="ex-req">*</span> <i class="fa-solid fa-circle-info text-secondary" title="New: unused. Like New: used once or twice. Good: normal signs of use. Fair: visible wear but fully usable."></i></span>
                            <div class="ex-segs" role="radiogroup" aria-label="Item Condition">
                                @foreach (['New', 'Like New', 'Good', 'Fair'] as $condition)
                                    <label class="ex-seg"><input type="radio" name="condition" value="{{ $condition }}" @checked($condition === 'Good')><span>{{ $condition }}</span></label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="ex-row ex-row--3">
                        <div>
                            <label class="ex-label" for="exBrand">Brand / Publisher</label>
                            <input type="text" id="exBrand" class="form-control" placeholder="e.g. NCERT, Arihant, etc.">
                        </div>
                        <div>
                            <label class="ex-label" for="exClass">Class / Course</label>
                            <select id="exClass" class="form-select">
                                <option value="">Select Class / Course</option>
                                @foreach ($classes as $class)<option>{{ $class }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ex-label" for="exBoard">Board / University <span class="ex-req">*</span></label>
                            <select id="exBoard" class="form-select">
                                <option value="">Select Board / University</option>
                                @foreach ($boards as $board)<option>{{ $board }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <label class="ex-label" for="exDescription">Description <span class="ex-req">*</span></label>
                    @include('frontend.edu-exchange.partials.editor', ['id' => 'exDescription', 'max' => 1000, 'placeholder' => 'Describe the item, its condition, included items, edition, etc.'])
                </section>

                {{-- 3. Price --}}
                {{-- (for a donation: no prices; who it is for instead. data-ex-show-for / data-ex-hide-for
                     follow the listing type chosen in step 1) --}}
                <section class="ex-step">
                    <h2 class="ex-step__title"><span class="ex-step__num">3</span><span data-ex-show-for="sale exchange wanted">Pricing &amp; Quantity</span><span data-ex-show-for="donate">Donation Details</span></h2>
                    <div class="ex-row ex-row--qty">
                        <div>
                            <label class="ex-label" for="exQty">Quantity <span class="ex-req">*</span></label>
                            <div class="ex-qty js-ex-qty">
                                <button type="button" data-step="-1" aria-label="Decrease quantity"><i class="fa-solid fa-minus"></i></button>
                                <input type="number" id="exQty" value="1" min="1" max="999">
                                <button type="button" data-step="1" aria-label="Increase quantity"><i class="fa-solid fa-plus"></i></button>
                            </div>
                        </div>
                        <div data-ex-hide-for="donate">
                            <label class="ex-label" for="exOriginal">Original Price <small>(Optional)</small></label>
                            <div class="input-group ex-money">
                                <span class="input-group-text">₹</span>
                                <input type="number" id="exOriginal" name="original_price" class="form-control" placeholder="e.g. 1,500" min="0">
                            </div>
                        </div>
                        <div data-ex-hide-for="donate">
                            <label class="ex-label" for="exPrice">Selling Price <span class="ex-req">*</span></label>
                            <div class="input-group ex-money ex-money--accent">
                                <span class="input-group-text">₹</span>
                                <input type="number" id="exPrice" name="price" class="form-control" placeholder="e.g. 800" min="0">
                            </div>
                        </div>
                        <label class="ex-check-tag" data-ex-hide-for="donate"><input type="checkbox" name="negotiable" checked>Negotiable</label>
                        <div class="ex-row--qty__wide" data-ex-show-for="donate">
                            <span class="ex-label">Price</span>
                            <div class="ex-free-tag"><i class="fa-solid fa-heart" aria-hidden="true"></i>Free for the receiver</div>
                        </div>
                    </div>

                    {{-- Donation only: who it is for --}}
                    <div class="ex-donation-fields" data-ex-show-for="donate">
                        <span class="ex-label">Donation For <span class="ex-req">*</span></span>
                        <div class="ex-radios mb-3">
                            @foreach (['individual' => ['Individual Student / Family', null], 'school' => ['School / College', null], 'ngo' => ['NGO / Organisation', null], 'open' => ['Open to anyone', '(Any verified need)']] as $value => [$label, $note])
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="donation_for" id="exDonFor{{ $value }}" value="{{ $value }}" @checked($value === 'individual')>
                                    <label class="form-check-label" for="exDonFor{{ $value }}">{{ $label }}@if ($note)<small>{{ $note }}</small>@endif</label>
                                </div>
                            @endforeach
                        </div>
                        <label class="ex-label" for="exDonRecipient">Who should receive it? <small>(Optional)</small></label>
                        <input type="text" id="exDonRecipient" name="donation_note" class="form-control" maxlength="200" placeholder="e.g. A Class 10 student who cannot afford new books">
                    </div>

                    <p class="ex-hint" data-ex-hide-for="donate"><i class="fa-solid fa-circle-info"></i>Choose "Donate" above to give it away for free (no price needed).</p>
                </section>

                {{-- 4. Photos --}}
                <section class="ex-step">
                    <h2 class="ex-step__title"><span class="ex-step__num">4</span>Photos</h2>
                    @include('frontend.edu-exchange.partials.photos', ['hint' => 'Add clear photos (max 8) • JPG, PNG • Up to 5 MB each'])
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
                    <span class="ex-label">Delivery / Pickup Option <span class="ex-req">*</span></span>
                    <div class="ex-radios">
                        @foreach (['pickup' => 'Pickup Only', 'shipping' => 'Shipping Only', 'both' => 'Both (Pickup & Shipping)'] as $value => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="delivery" id="exDelivery{{ $value }}" value="{{ $value }}" @checked($value === 'pickup')>
                                <label class="form-check-label" for="exDelivery{{ $value }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- 6. Contact --}}
                <section class="ex-step">
                    <h2 class="ex-step__title"><span class="ex-step__num">6</span>Contact &amp; Visibility</h2>
                    <div class="ex-row ex-row--2">
                        <div>
                            {{-- (one or both: at least one is required) --}}
                            <span class="ex-label">Contact Preference <span class="ex-req">*</span> <small>(choose one or both)</small></span>
                            <div class="ex-contact-options js-ex-contact-options" role="group" aria-label="Contact preference">
                                <label class="ex-contact-option">
                                    <input type="checkbox" name="contact[]" value="chat" checked>
                                    <span>
                                        <i class="fa-solid fa-comments" aria-hidden="true"></i>
                                        <span><strong>Platform Enquiry / Chat</strong><small>Messages on SoilnWater</small></span>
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
                    {{-- (how long it is shown) --}}
                    <div class="ex-duration">
                        <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                        <div>
                            <strong>Shown for 30 days</strong>
                            <span>Your listing stays visible for 30 days after it is approved (until about {{ now()->addDays(30)->format('j M Y') }}). After that it is no longer shown; you can renew it from My Listings.</span>
                        </div>
                    </div>
                    <div class="form-check ex-confirm">
                        <input class="form-check-input js-ex-confirm" type="checkbox" id="exConfirm" name="confirm" value="1" required>
                        <label class="form-check-label" for="exConfirm">I confirm that I own this item or have the authority to sell, donate or exchange it, and the information provided is true and accurate. I agree to the <a href="{{ route('frontend.terms.show', ['moduleKey' => 'edu_exchange']) }}" target="_blank" rel="noopener" class="ex-terms-link">Terms &amp; Conditions</a>. <span class="ex-req">*</span></label>
                        <p class="ex-field-error js-ex-confirm-error d-none"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>Please tick this box to confirm before submitting.</p>
                    </div>
                </section>

                <div class="ex-form__actions">
                    <button type="button" class="ex-btn ex-btn--outline-green ex-btn--lg js-ex-draft"><i class="fa-regular fa-floppy-disk"></i>Save as Draft</button>
                    <button type="submit" class="ex-btn ex-btn--green ex-btn--lg"><i class="fa-solid fa-paper-plane"></i>Submit Listing for Review</button>
                </div>
            </form>

            {{-- Sidebar --}}
            <aside class="ex-aside">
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
                            <a href="{{ route('edu-exchange.index') }}" class="ex-mini">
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
@endpush
