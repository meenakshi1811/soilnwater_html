@extends('frontend.layouts.app')

@php
  // The facilities page says whose they are and what they are (only what the institution listed)
  $facilityNames = $section === 'facilities'
      ? collect($institute->facilities ?? [])->map(fn ($name) => trim((string) $name))->filter()->unique()->values()
      : collect();
  if ($facilityNames->isNotEmpty()) {
      $placeName = $profile->displayName();
      if (filled($institute->city) && ! str_contains(mb_strtolower($placeName), mb_strtolower(trim($institute->city)))) {
          $placeName .= ', '.trim($institute->city);
      }
      $sectionTitle = 'Facilities at '.$placeName;
      $sectionLead = $facilityNames->count().' '.\Illuminate\Support\Str::plural('facility', $facilityNames->count()).' listed: '.$facilityNames->join(', ', ' and ').'.';
  }
@endphp

@section('meta_title', $facilityNames->isNotEmpty() ? $sectionTitle.' | SoilnWater' : $profile->displayName().' · '.$sectionTitle.' | SoilnWater')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($sectionLead), 160))

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/school-profile-page.css') }}">
@endpush

@section('content')
@php
  $listingIndexRoute = $listingContext.'.index';
  $listingSectionLabel = \App\Support\SchoolInstituteHelper::pluralForListing($listingContext);
  $listingTypeLabel = \App\Support\SchoolInstituteHelper::pluralForListing($listingContext);
@endphp

<div
  class="sch-page sch-section-list-page"
  id="schoolSectionPage"
  data-login-url="{{ route('login') }}"
  data-is-auth="{{ auth()->check() ? '1' : '0' }}"
>
  <div class="container-fluid sch-container">
    <nav class="sch-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('frontend.index') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a>
      <span class="sch-breadcrumb__sep" aria-hidden="true">›</span>
      <a href="{{ route($listingIndexRoute) }}">{{ $listingSectionLabel }}</a>
      <span class="sch-breadcrumb__sep" aria-hidden="true">›</span>
      <a href="{{ $institute->publicUrl() }}">{{ $profile->displayName() }}</a>
      <span class="sch-breadcrumb__sep" aria-hidden="true">›</span>
      <span class="sch-breadcrumb__current" aria-current="page">{{ $sectionTitle }}</span>
    </nav>

    <header class="sch-section-page-hero sch-card">
      <div class="sch-section-page-hero__identity">
        <img src="{{ $institute->logoUrl() ?: asset('assets/images/logo_soilnwater.webp') }}" alt="" class="sch-section-page-hero__logo">
        <div>
          <p class="sch-section-page-hero__eyebrow">{{ $entityLabel }}</p>
          <h1>{{ $sectionTitle }}</h1>
          <p class="sch-section-page-hero__lead mb-0">{{ $sectionLead }}</p>
        </div>
      </div>
      <a href="{{ $institute->publicUrl() }}" class="sch-btn sch-btn-outline">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to profile
      </a>
    </header>

    <div class="sch-section-page-body">
      @if($section === 'notices')
        <div class="sch-notice-section__frame sch-card">
          @include('frontend.institutes.partials.notice-board', [
              'notices' => $institute->activeNotices,
              'featured' => false,
              'layout' => 'grid',
              'showViewAll' => false,
          ])
        </div>
      @else
        @include('frontend.institutes.partials.school-profile.sections', [
          'onlySection' => match ($section) {
              'articles' => 'news',
              default => $section,
          },
          'isProfilePreview' => false,
          'profile' => $profile,
          'institute' => $institute,
          'entityLabel' => $entityLabel,
          'listingContext' => $listingContext,
        ])
      @endif
    </div>
  </div>
</div>

@include('frontend.institutes.partials.notice-modal')
@if($section === 'jobs')
  @include('frontend.institutes.partials.school-profile.job-modal')
  @include('community.partials.toastr-assets')
@endif
@endsection

@push('scripts')
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-notify.js') }}"></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/profile-section-nav.js') }}" defer></script>
@if($section === 'jobs')
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-jobs.js') }}" defer></script>
@endif
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-page.js') }}" defer></script>
@endpush
