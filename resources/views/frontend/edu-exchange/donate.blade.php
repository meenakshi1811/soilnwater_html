@extends('frontend.layouts.app')
@section('meta_title', 'Donate or Request Educational Items | SoilnWater')
@section('meta_description', 'Donate or request books, uniforms, stationery and other educational items to support students, schools and institutions in need.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // The form saves to EduDonationController::store (signed in); the choices are EduDonation's
    $donateTypes = [
        ['value' => 'book', 'img' => 'give-books', 'title' => 'Books', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['value' => 'uniform', 'img' => 'give-uniforms', 'title' => 'Uniforms & Dresses', 'icon' => 'fa-shirt', 'tone' => 'blue'],
        ['value' => 'stationery', 'img' => 'give-stationery', 'title' => 'Stationery', 'icon' => 'fa-pencil', 'tone' => 'amber'],
        ['value' => 'equipment', 'img' => 'give-equipment', 'title' => 'Equipment & Gadgets', 'icon' => 'fa-laptop', 'tone' => 'slate'],
        ['value' => 'other', 'img' => 'give-others', 'title' => 'Other Items', 'icon' => 'fa-ellipsis', 'tone' => 'sky'],
    ];

    // (only this form's conditions: Post a Listing has its own set)
    $conditions = array_intersect_key(\App\Models\EduDonation::CONDITIONS, array_flip(\App\Models\EduDonation::DONATE_FORM_CONDITIONS));

    $donationFor = [
        ['value' => 'individual', 'label' => 'Individual Student / Family', 'note' => null],
        ['value' => 'school', 'label' => 'School / College', 'note' => null],
        ['value' => 'ngo', 'label' => 'NGO / Organisation', 'note' => null],
        ['value' => 'open', 'label' => 'Open Donation', 'note' => '(Any verified need)'],
    ];

    $handover = [
        ['value' => 'pickup', 'title' => 'Pickup from Me', 'text' => '(Recipient can collect)', 'icon' => 'fa-person-walking'],
        ['value' => 'deliver', 'title' => 'I Can Deliver', 'text' => '(Within my city)', 'icon' => 'fa-box-open'],
        ['value' => 'courier', 'title' => 'Courier / Shipping', 'text' => '(By arrangement)', 'icon' => 'fa-truck-fast'],
    ];

    // States: from the states table (EduExchangeController::donateForm); cities come from Google's suggestions
    $stateGroups = $stateGroups ?? collect();

    $howItWorks = [
        ['icon' => 'fa-regular fa-clipboard', 'text' => 'List your items to donate.'],
        ['icon' => 'fa-regular fa-circle-check', 'text' => 'Our team reviews and publishes it.'],
        ['icon' => 'fa-solid fa-users', 'text' => 'Interested students, schools or NGOs will contact you.'],
        ['icon' => 'fa-solid fa-truck', 'text' => 'Coordinate pickup or delivery.'],
        ['icon' => 'fa-regular fa-heart ex-ink--red', 'text' => 'Help someone continue their education!'],
    ];

    $canDonate = [
        ['label' => 'Books', 'type' => 'book', 'img' => 'cat-books', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['label' => 'Uniforms & Dresses', 'type' => 'uniform', 'img' => 'cat-uniforms', 'icon' => 'fa-shirt', 'tone' => 'blue'],
        ['label' => 'Stationery', 'type' => 'stationery', 'img' => 'cat-stationery', 'icon' => 'fa-pencil', 'tone' => 'amber'],
        ['label' => 'Bags & Shoes', 'type' => 'other', 'img' => 'cat-bags', 'icon' => 'fa-bag-shopping', 'tone' => 'blue'],
        ['label' => 'Lab & Science Kits', 'type' => 'other', 'img' => 'cat-lab', 'icon' => 'fa-flask', 'tone' => 'purple'],
        ['label' => 'Study Equipment', 'type' => 'equipment', 'img' => 'give-equipment', 'icon' => 'fa-calculator', 'tone' => 'sky'],
        ['label' => 'Sports Items', 'type' => 'other', 'img' => 'give-sports', 'icon' => 'fa-futbol', 'tone' => 'orange'],
        ['label' => 'Art & Craft', 'type' => 'other', 'img' => 'cat-essentials', 'icon' => 'fa-palette', 'tone' => 'red'],
        ['label' => 'Other Items', 'type' => 'other', 'img' => 'cat-others', 'icon' => 'fa-ellipsis', 'tone' => 'sky'],
    ];

    $guidelines = [
        'Donate only items that are in usable and safe condition.',
        'Provide clear and real photographs.',
        'Mention relevant details (class, edition, quantity, etc.).',
        'Do not list prohibited or commercial items.',
        'All listings are subject to admin review and approval.',
    ];

    $startOnRequest = request('mode') === 'request';
@endphp

<div class="ex-page">
    {{-- Hero --}}
    <section class="ex-hero ex-hero--wide-art">
        <div class="ex-container ex-hero__inner">
            <div>
                <div class="ex-hero__brand ex-hero__brand--stack">
                    <span class="ex-hands" aria-hidden="true"><img src="{{ asset('assets/images/edu-exchange/icon-give-hands.webp') }}" alt="" class="ex-pic"></span>
                    <div>
                        <h1 class="ex-hero__title">Give Back to Education</h1>
                        <p class="ex-hero__text mb-0">Donate or Request educational items to support students, schools and institutions in need.</p>
                    </div>
                </div>
            </div>
            @include('frontend.edu-exchange.partials.hero-art', ['key' => 'hero-give-back', 'box' => true, 'position' => 'center'])
        </div>
    </section>

    <div class="ex-container">
        <div class="ex-formwrap">
            <div>
                {{-- Donate / Request --}}
                <div class="ex-switch js-ex-switch" role="tablist" aria-label="Donate or request">
                    <button type="button" class="ex-switch__btn {{ $startOnRequest ? '' : 'is-active' }}" role="tab" aria-selected="{{ $startOnRequest ? 'false' : 'true' }}" data-mode="donate">
                        <i class="fa-solid fa-gift" aria-hidden="true"></i>
                        <span><strong>Donate Educational Items</strong><small>Share books, uniforms, stationery and more</small></span>
                    </button>
                    <button type="button" class="ex-switch__btn {{ $startOnRequest ? 'is-active' : '' }}" role="tab" aria-selected="{{ $startOnRequest ? 'true' : 'false' }}" data-mode="request">
                        <i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i>
                        <span><strong>Request Educational Items</strong><small>Ask for books, uniforms or learning materials</small></span>
                    </button>
                </div>

                <form id="exDonateForm" class="ex-card ex-form js-ex-form mt-3" novalidate data-mode="{{ $startOnRequest ? 'request' : 'donate' }}"
                      method="POST" action="{{ route('edu-exchange.donate.store') }}" enctype="multipart/form-data"
                      data-ex-submit data-ex-signed-in="{{ auth()->check() ? '1' : '0' }}">
                    @csrf
                    {{-- (the Donate / Request switch above sets it) --}}
                    <input type="hidden" name="mode" value="{{ $startOnRequest ? 'request' : 'donate' }}" class="js-ex-mode">
                    @if($campaign)
                        {{-- Donating to a campaign (from its page): kept with the donation; requests ignore it --}}
                        <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
                        <div class="ex-campaign-note js-ex-campaign-note">
                            <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                            <div>You are donating to the campaign <a href="{{ $campaign->publicUrl() }}">{{ $campaign->title }}</a>. Your donation counts toward its target once approved.
                                <a href="{{ route('edu-exchange.donate') }}" class="ms-1 fw-normal">Donate without a campaign</a></div>
                        </div>
                    @endif
                    {{-- 1. Details --}}
                    <section class="ex-step">
                        <h2 class="ex-step__title"><span class="ex-step__num">1</span><span data-donate="Donation Details" data-request="Request Details">Donation Details</span></h2>
                        <span class="ex-label"><span data-donate="What would you like to donate?" data-request="What do you need?">What would you like to donate?</span> <span class="ex-req">*</span></span>
                        <div class="ex-choices ex-choices--5 mb-3">
                            @foreach ($donateTypes as $type)
                                <label class="ex-choice ex-choice--stack">
                                    <input type="radio" name="item_type" value="{{ $type['value'] }}" @checked(in_array(request('type'), array_column($donateTypes, 'value'), true) ? request('type') === $type['value'] : $loop->first)>
                                    <span class="ex-choice__box">
                                        <img src="{{ asset('assets/images/edu-exchange/'.$type['img'].'.webp') }}" alt="" class="ex-choice__icon ex-pic">
                                        <strong>{{ $type['title'] }}</strong>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <div class="mb-3">
                            <label class="ex-label" for="exDonTitle">Item Title <span class="ex-req">*</span></label>
                            <input type="text" id="exDonTitle" name="title" class="form-control" maxlength="255" required placeholder="e.g. Class 10 NCERT Books Set, School Uniform (Class 6–8)">
                        </div>
                        <div class="mb-3">
                            <label class="ex-label" for="exDonDescription">Description <span class="ex-req">*</span></label>
                            @include('frontend.edu-exchange.partials.editor', ['id' => 'exDonDescription', 'name' => 'description', 'max' => 800, 'placeholder' => 'Mention details such as class, subject, edition, quantity, condition, etc.'])
                        </div>
                        <div class="ex-row mb-0" style="grid-template-columns: minmax(0, 1fr) auto; align-items: end;">
                            <div>
                                <span class="ex-label">Item Condition <span class="ex-req">*</span></span>
                                <div class="ex-radios" style="gap: 0.5rem;">
                                    @foreach ($conditions as $conditionKey => $condition)
                                        <label class="ex-radio-box"><input type="radio" name="item_condition" value="{{ $conditionKey }}" @checked($conditionKey === 'good')>{{ $condition }}</label>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <label class="ex-label" for="exDonQty">Quantity <span class="ex-req">*</span></label>
                                <div class="ex-qty js-ex-qty">
                                    <button type="button" data-step="-1" aria-label="Decrease quantity"><i class="fa-solid fa-minus"></i></button>
                                    <input type="number" id="exDonQty" name="quantity" value="1" min="1" max="999">
                                    <button type="button" data-step="1" aria-label="Increase quantity"><i class="fa-solid fa-plus"></i></button>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 2. Photos --}}
                    <section class="ex-step">
                        <h2 class="ex-step__title"><span class="ex-step__num">2</span>Photos</h2>
                        @include('frontend.edu-exchange.partials.photos', ['hint' => '(Up to 5 photos, JPG/PNG, Max 5 MB each)', 'samples' => false, 'max' => \App\Models\EduDonation::MAX_PHOTOS])
                    </section>

                    {{-- 3. Preferences --}}
                    <section class="ex-step">
                        <h2 class="ex-step__title"><span class="ex-step__num">3</span><span data-donate="Donation Preferences" data-request="Request Preferences">Donation Preferences</span></h2>
                        <span class="ex-label"><span data-donate="Donation For" data-request="Requesting For">Donation For</span> <span class="ex-req">*</span></span>
                        <div class="ex-radios mb-3">
                            @foreach ($donationFor as $option)
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="donation_for" id="exFor{{ $option['value'] }}" value="{{ $option['value'] }}" @checked($loop->first)>
                                    <label class="form-check-label" for="exFor{{ $option['value'] }}">{{ $option['label'] }}@if ($option['note'])<small>{{ $option['note'] }}</small>@endif</label>
                                </div>
                            @endforeach
                        </div>
                        <span class="ex-label">Delivery / Handover Option <span class="ex-req">*</span></span>
                        <div class="ex-choices ex-choices--3">
                            @foreach ($handover as $option)
                                <label class="ex-choice">
                                    <input type="radio" name="handover" value="{{ $option['value'] }}" @checked($loop->first)>
                                    <span class="ex-choice__box">
                                        <i class="fa-solid {{ $option['icon'] }} ex-choice__icon ex-ink--green" aria-hidden="true"></i>
                                        <span><strong>{{ $option['title'] }}</strong><small>{{ $option['text'] }}</small></span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- 4. Location & contact --}}
                    <section class="ex-step">
                        <div class="ex-step__title-row">
                            <h2 class="ex-step__title"><span class="ex-step__num">4</span>Your Location &amp; Contact</h2>
                            <button type="button" class="ex-btn ex-btn--outline-green ex-btn--sm js-ex-detect-location">
                                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i><span>Use my current location</span>
                            </button>
                        </div>
                        <div class="ex-row ex-row--3 js-ex-location">
                            <div>
                                <label class="ex-label" for="exDonState">State <span class="ex-req">*</span></label>
                                <select id="exDonState" name="state" class="form-select js-ex-state">
                                    <option value="">Select State</option>
                                    @foreach ($stateGroups as $group => $names)
                                        <optgroup label="{{ $group }}">
                                            @foreach ($names as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="ex-label" for="exDonCity">City <span class="ex-req">*</span></label>
                                <input type="text" id="exDonCity" name="city" class="form-control js-ex-city" maxlength="120" autocomplete="off" placeholder="Start typing your city…">
                            </div>
                            <div>
                                <label class="ex-label" for="exDonPin">PIN Code</label>
                                <input type="text" id="exDonPin" name="pincode" class="form-control js-ex-pin" placeholder="e.g. 248001" inputmode="numeric" maxlength="6" pattern="[0-9]{6}">
                            </div>
                        </div>
                        <div class="ex-row--contact mb-0">
                            <div>
                                <span class="ex-label">Contact Preference <span class="ex-req">*</span> <small>(Platform Chat can be added to either)</small></span>
                                <div class="ex-radios" style="gap: 0.5rem;">
                                    <label class="ex-radio-box"><input type="radio" name="contact_preference" value="chat" checked>Platform Enquiry</label>
                                    <label class="ex-radio-box"><input type="radio" name="contact_preference" value="phone"><i class="fa-solid fa-phone text-secondary" aria-hidden="true"></i>Show Phone Number</label>
                                    <label class="ex-radio-box"><input type="checkbox" name="allow_platform_chat" value="1"><i class="fa-solid fa-comment-dots text-secondary" aria-hidden="true"></i>Platform Chat</label>
                                </div>
                                <p class="ex-chat-disclaimer"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>{{ \App\Models\EduDonation::PLATFORM_CHAT_DISCLAIMER }}</p>
                            </div>
                        </div>
                        {{-- "Show Phone Number": the number (required), also the one used for pickup / delivery --}}
                        @php
                            $accountPhone = substr(preg_replace('/\D+/', '', (string) (auth()->user()->phone_number ?? auth()->user()->whatsapp_number ?? '')), -10);
                        @endphp
                        <div class="ex-don-phone js-ex-don-phone d-none">
                            <label class="ex-label" for="exDonPhone">Phone Number <span class="ex-req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">+91</span>
                                <input type="tel" id="exDonPhone" name="phone" class="form-control" value="{{ $accountPhone }}" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" autocomplete="tel-national" placeholder="10-digit mobile number" disabled>
                            </div>
                            <p class="ex-hint mt-1"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Shown on your listing, and used to arrange pickup or delivery.</p>
                            <p class="ex-field-error js-ex-phone-error d-none"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>Please enter a valid 10-digit mobile number.</p>
                        </div>
                        <div class="form-check ex-confirm">
                            <input class="form-check-input js-ex-confirm" type="checkbox" id="exDonConfirm" name="confirm" value="1" required>
                            <label class="form-check-label" for="exDonConfirm"><span data-donate="I confirm that the items listed are genuine and I am willing to donate them for educational use only." data-request="I confirm that this request is genuine and the items will be used for educational purposes only.">I confirm that the items listed are genuine and I am willing to donate them for educational use only.</span> I agree to the <a href="{{ route('frontend.terms.show', ['moduleKey' => 'edu_exchange']) }}" target="_blank" rel="noopener" class="ex-terms-link">Terms &amp; Conditions</a>. <span class="ex-req">*</span></label>
                            <p class="ex-field-error js-ex-confirm-error d-none"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>Please tick this box to confirm before submitting.</p>
                        </div>
                    </section>

                    <div class="ex-form__actions">
                        <button type="submit" class="ex-btn ex-btn--green ex-btn--lg js-ex-submit"><i class="fa-solid fa-paper-plane"></i><span data-donate="Submit Donation Listing" data-request="Submit Request">Submit Donation Listing</span></button>
                    </div>
                </form>

                {{-- A visitor who is not signed in: submitting asks them to sign in first --}}
                @include('frontend.edu-exchange.partials.signin-modal', ['text' => 'Sign in to your SoilnWater account to submit your donation or request. You will come back to this page after signing in.'])
            </div>

            {{-- Sidebar --}}
            <aside class="ex-aside">
                <section class="ex-card ex-box">
                    <h2 class="ex-box__title"><i class="fa-solid fa-clipboard-list"></i>How It Works?</h2>
                    <ol class="ex-steps">
                        @foreach ($howItWorks as $step)
                            <li><i class="{{ $step['icon'] }}" aria-hidden="true"></i><span>{{ $step['text'] }}</span></li>
                        @endforeach
                    </ol>
                </section>

                <section class="ex-card ex-box ex-box--blue">
                    <h2 class="ex-box__title">You Can Donate</h2>
                    <div class="ex-minis">
                        @foreach ($canDonate as $item)
                            {{-- (picks that item type in the form; the form's own types are fewer, the rest are "Other Items") --}}
                            <a href="{{ route('edu-exchange.donate', ['type' => $item['type']]) }}#exDonateForm" class="ex-mini">
                                <img src="{{ asset('assets/images/edu-exchange/'.$item['img'].'.webp') }}" alt="" class="ex-pic">
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>

                <section class="ex-card ex-box ex-box--note">
                    <h2 class="ex-box__title"><i class="fa-solid fa-shield-halved"></i>Important Guidelines</h2>
                    <ul class="ex-checklist">
                        @foreach ($guidelines as $line)
                            <li><i class="fa-solid fa-check"></i>{{ $line }}</li>
                        @endforeach
                    </ul>
                </section>

                <section class="ex-card ex-box ex-box--impact">
                    <h2 class="ex-box__title"><img src="{{ asset('assets/images/edu-exchange/cta-heart.webp') }}" alt="" class="ex-pic">Make a Bigger Impact</h2>
                    <p>You can also donate in bulk or support a specific donation campaign.</p>
                    <a href="{{ route('edu-exchange.campaigns.index') }}" class="ex-btn ex-btn--outline-green ex-btn--block">View Donation Campaigns <i class="fa-solid fa-arrow-right"></i></a>
                </section>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange.js')) }}" defer></script>
@endpush
