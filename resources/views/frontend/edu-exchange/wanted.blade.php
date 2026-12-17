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
            <div class="ex-listings ex-listings--four mt-3">
                @foreach($requests as $item)
                    <article class="ex-card ex-item">
                        <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
                            <span class="ex-badge {{ $item->badge()[1] }}">{{ $item->badge()[0] }}</span>
                            @if($item->coverUrl())
                                <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                            @else
                                <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                            @endif
                        </a>
                        <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
                        <div class="ex-item__meta">{{ $item->categoryLabel() }}{{ $item->cardExtra() ? ' · '.$item->cardExtra() : '' }}</div>
                        @if($item->isWantedToBuy())
                            <div class="ex-item__price ex-item__price--wanted">{{ $item->budgetLabel() ?? 'Willing to pay' }}</div>
                        @else
                            <div class="ex-item__price ex-item__price--need">Free donation needed</div>
                        @endif
                        <div class="ex-item__loc" title="{{ $item->listerLine() }}"><i class="fa-solid fa-user"></i>{{ $item->listerLine() }}</div>
                        <div class="ex-item__actions">
                            <a href="{{ $item->publicUrl() }}" class="ex-btn ex-btn--green ex-btn--sm">View Details</a>
                            <a href="{{ $item->publicUrl() }}#enquire" class="ex-btn ex-btn--outline-gray ex-btn--sm"><i class="fa-solid fa-hand-holding-heart"></i>I can help</a>
                        </div>
                    </article>
                @endforeach
            </div>
            @if($requests->hasPages())
                <div class="ex-pagination">{{ $requests->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
