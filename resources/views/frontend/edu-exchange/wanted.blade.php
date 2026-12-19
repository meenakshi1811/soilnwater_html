@extends('frontend.layouts.app')
@section('meta_title', 'Wanted Items: Books, Uniforms & Stationery Requests | Edu Exchange')
@section('meta_description', 'Students, families, schools and NGOs asking for books, uniforms, stationery and other educational items. Help someone continue their education.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // Members' approved requests (EduDonationController::wanted)
    $hasFilters = collect($filters)->filter(fn ($value) => $value !== '')->isNotEmpty();
@endphp

<div class="ex-page ex-pdp-page">
    <div class="ex-pdp-band">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('edu-exchange.index')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>Wanted Items</span>
            </nav>
        </div>
    </div>

    <div class="ex-container">
        <div class="ex-panel__head mt-4">
            <div>
                <h1 class="ex-pdp__title mb-1"><i class="fa-solid fa-hand-holding-heart ex-ink--green" aria-hidden="true"></i> Wanted Items</h1>
                <p class="text-secondary mb-0">Students, families, schools and NGOs asking for educational items. Have one to spare? Send them a message.</p>
            </div>
            <div class="ex-wanted-actions">
                <a href="{{ route('edu-exchange.donate', ['mode' => 'request']) }}" class="ex-btn ex-btn--green"><i class="fa-solid fa-hand-holding-heart"></i>Request Donation</a>
                <a href="{{ route('edu-exchange.post', ['type' => 'wanted']) }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-magnifying-glass"></i>Post a Wanted Listing</a>
            </div>
        </div>
        {{-- The two kinds of request, side by side --}}
        <p class="ex-wanted-legend">
            <span class="ex-badge ex-badge--donate">{{ \App\Models\EduDonation::REQUEST_KINDS['donation'] }}</span> asking for a free donation
            <span class="ex-wanted-legend__sep" aria-hidden="true">·</span>
            <span class="ex-badge ex-badge--wanted">{{ \App\Models\EduDonation::REQUEST_KINDS['buy'] }}</span> willing to pay (budget shown)
        </p>
        {{-- Only items may be asked for, never money --}}
        <div class="ex-money-note ex-money-note--page" role="note">
            <i class="fa-solid fa-ban" aria-hidden="true"></i>
            <div><strong>Money donation requests are not allowed.</strong> {{ \Illuminate\Support\Str::after(\App\Models\EduDonation::NO_MONEY_REQUESTS, 'not allowed. ') }}</div>
        </div>

        <form method="GET" action="{{ route('edu-exchange.wanted') }}" class="ex-card ex-wanted-filters" role="search">
            <div>
                <label class="ex-label" for="wantedQ">Search</label>
                <input type="search" id="wantedQ" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="e.g. Class 8 maths book, school shoes">
            </div>
            <div>
                <label class="ex-label" for="wantedKind">Request Type</label>
                <select id="wantedKind" name="kind" class="form-select">
                    <option value="">All requests</option>
                    @foreach(\App\Models\EduDonation::REQUEST_KINDS as $key => $label)
                        <option value="{{ $key }}" @selected($filters['kind'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="ex-label" for="wantedType">Category</label>
                <select id="wantedType" name="type" class="form-select">
                    <option value="">All categories</option>
                    @foreach(\App\Support\EduExchangeCategories::options() as $key => $label)
                        <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="ex-label" for="wantedCity">City</label>
                <select id="wantedCity" name="city" class="form-select">
                    <option value="">All cities</option>
                    @foreach($cities as $city)
                        <option value="{{ $city }}" @selected($filters['city'] === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="ex-btn ex-btn--green"><i class="fa-solid fa-magnifying-glass"></i>Search</button>
                @if($hasFilters)
                    <a href="{{ route('edu-exchange.wanted') }}" class="ex-btn ex-btn--outline-gray">Clear</a>
                @endif
            </div>
        </form>

        @if($requests->isEmpty())
            <div class="ex-card ex-empty mt-3">
                <i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i>
                <h3>{{ $hasFilters ? 'No requests match these filters' : 'No requests yet' }}</h3>
                <p>{{ $hasFilters ? 'Try another category or city, or clear the filters.' : 'Need a book, uniform or stationery? Post a request and members who can help will contact you.' }}</p>
                <a href="{{ $hasFilters ? route('edu-exchange.wanted') : route('edu-exchange.donate', ['mode' => 'request']) }}" class="ex-btn ex-btn--outline-green">{{ $hasFilters ? 'Clear filters' : 'Request Donation' }}</a>
            </div>
        @else
            {{-- (more cards load as the visitor scrolls: edu-exchange-scroll.js) --}}
            <div data-ex-scroll>
                <div class="ex-listings ex-listings--four mt-3" data-ex-scroll-grid data-next-page-url="{{ $requests->nextPageUrl() }}">
                    @foreach($requests as $item)
                        @include('frontend.edu-exchange.partials.wanted-card', ['item' => $item])
                    @endforeach
                </div>
                @include('frontend.edu-exchange.partials.scroll-more', ['page' => $requests, 'noun' => 'requests'])
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange-scroll.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange-scroll.js')) }}" defer></script>
@endpush
