@extends('frontend.layouts.app')
@section('meta_title', ($show === 'requests' ? 'Donation Requests' : 'Free Educational Items').' | Give Back to Education | SoilnWater')
@section('meta_description', $show === 'requests'
    ? 'Students, families, schools and NGOs asking for donated books, uniforms, stationery and other educational items.'
    : 'Free books, uniforms, stationery and other educational items donated by members, schools and book sellers.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // Give Back's own list (EduExchangeController::giveBackItems): the free items (members'
    // donations and schools' / sellers' free listings) or the donation requests (?show=requests)
    $isRequests = $show === 'requests';
    $hasFilters = collect($filters)->filter(fn ($value) => $value !== '')->isNotEmpty();
    $listUrl = fn (array $params = []) => route('edu-exchange.give-back.items', array_filter($params, fn ($value) => $value !== null && $value !== ''));
    // (a tab keeps the category, city and search)
    $tabs = [
        ['key' => 'free', 'label' => 'Free Items', 'icon' => 'fa-solid fa-gift', 'params' => ['show' => null]],
        ['key' => 'requests', 'label' => 'Donation Requests', 'icon' => 'fa-solid fa-hand-holding-heart', 'params' => ['show' => 'requests']],
    ];
@endphp

<div class="ex-page ex-pdp-page">
    <div class="ex-pdp-band">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('edu-exchange.give-back')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <a href="{{ route('edu-exchange.give-back') }}">Give Back to Education</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>{{ $isRequests ? 'Donation Requests' : 'Free Items' }}</span>
            </nav>
        </div>
    </div>

    <div class="ex-container">
        <div class="ex-panel__head mt-4">
            <div>
                @if ($isRequests)
                    <h1 class="ex-pdp__title mb-1"><i class="fa-solid fa-hand-holding-heart ex-ink--green" aria-hidden="true"></i> Donation Requests</h1>
                    <p class="text-secondary mb-0">Students, families, schools and NGOs asking for educational items. Have one to spare? Tap "I can help".</p>
                @else
                    <h1 class="ex-pdp__title mb-1"><i class="fa-solid fa-gift ex-ink--green" aria-hidden="true"></i> Free Educational Items</h1>
                    <p class="text-secondary mb-0">Books, uniforms, stationery and more, given free by members, schools and book sellers. Enquire to collect one.</p>
                @endif
            </div>
            <div class="ex-wanted-actions">
                <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--green"><i class="fa-solid fa-plus"></i>Donate an Item</a>
                <a href="{{ route('edu-exchange.donate', ['mode' => 'request']) }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-hand-holding-heart"></i>Request Donation</a>
            </div>
        </div>

        <nav class="ex-tabs mt-3" aria-label="Give Back lists">
            @foreach ($tabs as $tab)
                <a href="{{ $listUrl(array_merge($filters, $tab['params'])) }}" class="ex-tab{{ $show === $tab['key'] ? ' is-active' : '' }}" @if ($show === $tab['key']) aria-current="page" @endif>
                    <i class="{{ $tab['icon'] }}" aria-hidden="true"></i>{{ $tab['label'] }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('edu-exchange.give-back.items') }}" class="ex-card ex-wanted-filters ex-wanted-filters--three" role="search">
            @if ($isRequests)
                <input type="hidden" name="show" value="requests">
            @endif
            <div>
                <label class="ex-label" for="giveQ">Search</label>
                <input type="search" id="giveQ" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="e.g. Class 8 maths book, school shoes">
            </div>
            <div>
                <label class="ex-label" for="giveCategory">Category</label>
                <select id="giveCategory" name="category" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categoryOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="ex-label" for="giveCity">City</label>
                <select id="giveCity" name="city" class="form-select">
                    <option value="">All cities</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city }}" @selected($filters['city'] === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="ex-btn ex-btn--green"><i class="fa-solid fa-magnifying-glass"></i>Search</button>
                @if ($hasFilters)
                    <a href="{{ $listUrl(['show' => $isRequests ? 'requests' : null]) }}" class="ex-btn ex-btn--outline-gray">Clear</a>
                @endif
            </div>
        </form>

        @if ($items->isEmpty())
            <div class="ex-card ex-empty mt-3">
                <i class="fa-solid {{ $isRequests ? 'fa-hand-holding-heart' : 'fa-gift' }}" aria-hidden="true"></i>
                @if ($hasFilters)
                    <h3>{{ $isRequests ? 'No requests match these filters' : 'No free items match these filters' }}</h3>
                    <p>Try another category or city, or clear the filters.</p>
                    <a href="{{ $listUrl(['show' => $isRequests ? 'requests' : null]) }}" class="ex-btn ex-btn--outline-green">Clear filters</a>
                @elseif ($isRequests)
                    <h3>No requests right now</h3>
                    <p>Need a book, uniform or stationery? Request a donation and members who can help will contact you.</p>
                    <a href="{{ route('edu-exchange.donate', ['mode' => 'request']) }}" class="ex-btn ex-btn--outline-green">Request Donation</a>
                @else
                    <h3>No free items right now</h3>
                    <p>Have books, uniforms or stationery you no longer need? Donate them and a student nearby can use them.</p>
                    <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--outline-green">Donate an Item</a>
                @endif
            </div>
        @else
            {{-- (more cards load as the visitor scrolls: edu-exchange-scroll.js) --}}
            <div data-ex-scroll>
                <div class="ex-listings ex-listings--four mt-3" data-ex-scroll-grid data-next-page-url="{{ $items->nextPageUrl() }}">
                    @foreach ($items as $item)
                        @if ($isRequests)
                            @include('frontend.edu-exchange.partials.wanted-card', ['item' => $item])
                        @else
                            @include('frontend.edu-exchange.partials.listing-card', ['item' => $item, 'savedKeys' => $savedKeys])
                        @endif
                    @endforeach
                </div>
                @include('frontend.edu-exchange.partials.scroll-more', ['page' => $items, 'noun' => $isRequests ? 'requests' : 'items'])
            </div>
        @endif
    </div>
</div>

@include('frontend.edu-exchange.partials.signin-modal', ['text' => 'Please sign in first to save items. Saved items are kept under My Listings.'])
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange.js')) }}" defer></script>
<script src="{{ asset('assets/js/edu-exchange-scroll.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange-scroll.js')) }}" defer></script>
@endpush
