@extends('frontend.layouts.app')

@php
  $listingContext = $listingContext ?? 'schools';
  // ("institutions": every school, college and institute together)
  $allKinds = $listingContext === 'institutions';
  $pageTitle = $allKinds ? 'Educational Institutions' : \App\Support\SchoolInstituteHelper::pluralForListing($listingContext);
@endphp

@section('meta_title', 'All '.$pageTitle.' | SoilnWater')

@php
  $locationDisplay = auth()->user()?->city ?: 'Your Location';
@endphp

@push('styles')
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/premium-page.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/vendors-page.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/institutes-page.css') }}">
@endpush

@section('content')
<div
  class="vendors-page institutes-page"
  id="institutesPageRoot"
  data-index-url="{{ route($listingContext.'.index') }}"
  data-listings-url="{{ route($listingContext.'.index') }}"
  data-has-location="{{ $hasLocation ? '1' : '0' }}"
  data-preview-listing="0"
>
  <div class="vendors-page__layout">
    @include('frontend.institutes.partials.filters-sidebar', compact('cities', 'boards', 'hasLocation', 'locationDisplay', 'allKinds') + ['usesUniversity' => ! $allKinds && \App\Models\Institute::roleUsesUniversity(\App\Support\SchoolInstituteHelper::roleForListing($listingContext))])

    <main class="vendors-main">
      <section class="vendors-hero vendors-hero--compact">
        <div class="vendors-hero__intro">
          <div class="snw-back-line">@include('frontend.partials.back-button', ['fallback' => route('education.hub')])</div>
          <span class="vendors-hero__eyebrow">
            <span class="vendors-hero__eyebrow-icon" aria-hidden="true"><i class="fa-solid fa-school"></i></span>
            {{ $pageTitle }} Marketplace
          </span>
          <h1>All {{ $pageTitle }}</h1>
          <p>{{ $allKinds ? 'Browse every approved school, college and institute on SoilnWater.' : 'Browse every approved '.strtolower($pageTitle).' listing on SoilnWater.' }}</p>
        </div>
      </section>

      <section class="vendors-section" id="institutesAllSection">
        <div class="vendors-section__head">
          <h2><i class="fa-solid fa-border-all" aria-hidden="true"></i> All {{ $pageTitle }}</h2>
        </div>

        <div class="vendors-all__toolbar institutes-toolbar">
          <p class="institutes-toolbar__summary mb-0">
            Showing {{ number_format($institutes->total()) }} approved {{ strtolower($pageTitle) }}.
          </p>
          <div class="vendors-all__controls">
            <select id="institutesMarketSort" class="form-select" aria-label="Sort listings">
              <option value="recent" @selected(request('sort', 'recent') === 'recent')>Recently approved</option>
              <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
              @if($hasLocation)
                <option value="distance" @selected(request('sort') === 'distance')>Nearest first</option>
              @endif
            </select>
          </div>
        </div>

        <p id="institutesSummaryText" class="vendors-summary-text {{ $institutes->total() ? '' : 'd-none' }}">
          Showing 1 to {{ $institutes->lastItem() ?? 0 }} of {{ $institutes->total() }} results
        </p>
        <p id="institutesLoadingText" class="vendors-loading-text d-none">Loading...</p>

        <div id="institutesGrid" class="vendors-grid institutes-grid" data-next-page-url="{{ $institutes->nextPageUrl() }}">
          @include('frontend.institutes.partials.cards', ['institutes' => $institutes, 'hasLocation' => $hasLocation])
        </div>

        <div id="institutesScrollSentinel" class="vendors-scroll-sentinel" aria-hidden="true"></div>
      </section>
    </main>
  </div>
</div>
@endsection

@push('scripts')
<script src="{{ \App\Support\AssetVersion::url('assets/js/institutes-page.js') }}"></script>
@endpush
