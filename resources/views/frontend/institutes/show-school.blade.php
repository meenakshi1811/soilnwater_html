@extends('frontend.layouts.app')

@php
  $listingContext = $listingContext ?? 'schools';
  $entityLabel = \App\Support\SchoolInstituteHelper::label($ownerRole ?? \App\Support\SchoolInstituteHelper::roleForListing($listingContext));
  $listingIndexRoute = $listingContext.'.index';
  $listingSectionLabel = \App\Support\SchoolInstituteHelper::pluralForListing($listingContext);
  $listingTypeLabel = \App\Support\SchoolInstituteHelper::pluralForListing($listingContext);
@endphp

@section('meta_title', $profile->displayName().' · '.$entityLabel.' | SoilnWater')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($profile->aboutText() ?: $institute->tagline ?: $entityLabel.' profile on SoilnWater'), 160))
@section('meta_image', $institute->logoUrl() ?: asset('assets/images/logo_soilnwater.webp'))

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/school-profile-page.css') }}">
@if($canEditInline ?? false)
  {{-- Portal styles so the inline editor popups (which reuse portal forms/items) look right --}}
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/institute-portal.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/educator-portal-profile.css') }}">
@endif
@endpush

@section('content')
@php
  /** @var \App\Support\SchoolProfilePresenter $profile */
  $navItems = $profile->navItems();
  $authUser = auth()->user();
  $canEditInline = $canEditInline ?? false;
  $shareUrl = $institute->publicUrl();
  $aboutText = $profile->aboutText();
  $aboutNeedsToggle = strlen($aboutText) > 320;
  $tabItems = [
    ['id' => 'sch-overview', 'label' => 'Overview'],
    ['id' => 'sch-courses', 'label' => 'Courses'],
    ['id' => 'sch-facilities', 'label' => 'Facilities'],
    ['id' => 'sch-faculty', 'label' => 'Faculty'],
    ['id' => 'sch-admission', 'label' => 'Admission'],
    ['id' => 'sch-results', 'label' => 'Results'],
    ['id' => 'sch-gallery', 'label' => 'Gallery'],
    ['id' => 'sch-reviews', 'label' => 'Reviews'],
  ];
  $tabItems = array_values(array_filter($tabItems, fn ($tab) => collect($navItems)->contains(fn ($item) => $item['id'] === $tab['id'])));
  $tabNavIds = collect($tabItems)->pluck('id')->all();
  $moreNavItems = collect($navItems)
    ->filter(fn ($item) => empty($item['href']) && ! in_array($item['id'], $tabNavIds, true))
    ->values()
    ->all();
@endphp

<div
  class="sch-page"
  id="schoolProfilePage"
  data-enquiry-url="{{ route($listingContext.'.enquiry', $institute->slug) }}"
  data-follow-url="{{ route($listingContext.'.follow', $institute->slug) }}"
  data-bookmark-url="{{ route($listingContext.'.bookmark', $institute->slug) }}"
  data-compare-url="{{ route($listingContext.'.compare.toggle', $institute->slug) }}"
  data-brochure-url="{{ route($listingContext.'.brochure', $institute->slug) }}"
  data-helpful-url="{{ route($listingContext.'.helpful', $institute->slug) }}"
  data-login-url="{{ route('login') }}"
  data-is-auth="{{ auth()->check() ? '1' : '0' }}"
  data-share-url="{{ $shareUrl }}"
  data-share-title="{{ $profile->displayName() }}"
>
  <div class="container-fluid sch-container">
    @if(session('status'))
      <div class="alert alert-success mb-3">{{ session('status') }}</div>
    @endif

    <nav class="sch-breadcrumb" aria-label="Breadcrumb">
      @include('frontend.partials.back-button', ['fallback' => route($listingIndexRoute)])
      <a href="{{ route('frontend.index') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a>
      <span class="sch-breadcrumb__sep" aria-hidden="true">›</span>
      <a href="{{ route($listingIndexRoute) }}">{{ $listingSectionLabel }}</a>
      <span class="sch-breadcrumb__sep" aria-hidden="true">›</span>
      <a href="{{ route($listingIndexRoute) }}">{{ $listingTypeLabel }}</a>
      <span class="sch-breadcrumb__sep" aria-hidden="true">›</span>
      <span class="sch-breadcrumb__current" aria-current="page">{{ $profile->displayName() }}</span>
    </nav>

    <div class="sch-nav-mobile">
      <div class="sch-nav-mobile__inner">
        @foreach($navItems as $item)
          <a href="{{ $item['href'] ?? '#'.$item['id'] }}" class="sch-nav-mobile__link {{ empty($item['href']) ? 'js-sch-nav-link' : '' }}">
            <i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i>
            {{ $item['label'] }}
          </a>
        @endforeach
      </div>
    </div>

    <div class="sch-grid">
      @include('frontend.institutes.partials.school-profile.nav', ['navItems' => $navItems, 'institute' => $institute, 'shareUrl' => $shareUrl])

      <div class="sch-body">
        @include('frontend.institutes.partials.school-profile.hero', compact('profile', 'institute', 'aboutText', 'aboutNeedsToggle', 'engagement', 'listingContext', 'canEditInline'))

        {{-- The rating strip and the facilities: under the header, at the end on phones (a number
             the school cleared is left out) --}}
        @if($profile->rating() !== null || $profile->studentCount() > 0 || $profile->facultyCount() > 0 || $profile->boardResultPercent() !== '')
          <div class="sch-card sch-metrics-bar">
            @if($profile->rating() !== null)
              <div class="sch-metrics-bar__item">
                <span class="sch-stars" aria-label="Rating {{ $profile->rating() }} out of 5">
                  @for($i = 1; $i <= 5; $i++)
                    <i class="fa-solid fa-star {{ $i <= round($profile->rating()) ? 'is-filled' : '' }}"></i>
                  @endfor
                </span>
                <strong>{{ number_format($profile->rating(), 1) }}</strong>
                <span>({{ number_format($profile->reviewCount()) }} Reviews)</span>
              </div>
            @endif
            @if($profile->studentCount() > 0)
              <div class="sch-metrics-bar__item">
                <i class="fa-solid fa-user-graduate" aria-hidden="true"></i>
                <strong>{{ number_format($profile->studentCount()) }}</strong>
                <span>Students</span>
              </div>
            @endif
            @if($profile->facultyCount() > 0)
              <div class="sch-metrics-bar__item">
                <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i>
                <strong>{{ number_format($profile->facultyCount()) }}</strong>
                <span>Faculty</span>
              </div>
            @endif
            @if($profile->boardResultPercent() !== '')
              <div class="sch-metrics-bar__item">
                <i class="fa-solid fa-award" aria-hidden="true"></i>
                <strong>{{ $profile->boardResultPercent() }}</strong>
              </div>
            @endif
          </div>
        @endif

        @if($profile->quickStats() !== [])
          <div class="sch-card sch-quick-stats">
            @foreach($profile->quickStats() as $index => $stat)
              <article class="sch-quick-stat sch-quick-stat--tone-{{ ($index % 6) + 1 }}">
                <span class="sch-quick-stat__icon"><i class="fa-solid {{ $stat['icon'] ?? 'fa-chalkboard' }}" aria-hidden="true"></i></span>
                <div>
                  <strong>{{ $stat['value'] ?? '' }}</strong>
                  <span>{{ $stat['label'] ?? '' }}</span>
                </div>
              </article>
            @endforeach
          </div>
        @endif

        @if($canEditInline)
          <div data-inline-wrap="notices">
            @include('frontend.institutes.partials.school-profile.inline.notices-public', ['institute' => $institute, 'canEditInline' => true])
          </div>
        @else
          @include('frontend.institutes.partials.school-profile.inline.notices-public', ['institute' => $institute])
        @endif

        <div class="sch-tabs" role="tablist" aria-label="{{ $entityLabel }} profile sections">
          @foreach($tabItems as $index => $item)
            <a href="#{{ $item['id'] }}" class="sch-tab js-sch-nav-link {{ $index === 0 ? 'is-active' : '' }}">{{ $item['label'] }}</a>
          @endforeach
          @if($moreNavItems !== [])
            <div class="dropdown sch-tab-more">
              <button class="sch-tab sch-tab--more dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">More</button>
              <ul class="dropdown-menu">
                @foreach($moreNavItems as $item)
                  <li><a class="dropdown-item js-sch-nav-link" href="#{{ $item['id'] }}">{{ $item['label'] }}</a></li>
                @endforeach
              </ul>
            </div>
          @endif
        </div>

        <div class="sch-lower-grid">
          <main class="sch-main">
            @include('frontend.institutes.partials.school-profile.content', compact('profile', 'institute', 'authUser', 'aboutText', 'aboutNeedsToggle', 'listingContext', 'entityLabel', 'engagement', 'canEditInline'))
          </main>

          @include('frontend.institutes.partials.school-profile.sidebar', compact('profile', 'institute', 'shareUrl'))
        </div>
      </div>
    </div>

    @include('frontend.institutes.partials.school-profile.footer-bar', compact('engagement', 'listingContext'))
  </div>
</div>

@include('frontend.institutes.partials.school-profile.modals', compact('institute', 'shareUrl', 'profile', 'engagement', 'listingContext'))
@include('community.partials.toastr-assets')
@if($canEditInline)
  @include('frontend.institutes.partials.school-profile.inline.editor-ui', compact('institute', 'listingContext'))
@endif
@endsection

@push('scripts')
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-notify.js') }}"></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/profile-section-nav.js') }}" defer></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/institute-enquiry-form.js') }}" defer></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-actions.js') }}" defer></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-jobs.js') }}" defer></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-page.js') }}" defer></script>
@if($canEditInline)
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-inline-edit.js') }}" defer></script>
@endif
<script defer>
document.addEventListener('DOMContentLoaded', function () {
  var pageRoot = document.getElementById('schoolProfilePage');
  if (!pageRoot || typeof window.initInstituteEnquiryForm !== 'function') return;
  window.initInstituteEnquiryForm({
    form: document.getElementById('schoolEnquiryModalForm'),
    enquiryUrl: pageRoot.dataset.enquiryUrl,
    loginUrl: pageRoot.dataset.loginUrl,
    feedbackEl: document.getElementById('schoolEnquiryModalFeedback'),
    submitBtn: document.querySelector('#schoolEnquiryModalForm .js-school-enquiry-submit'),
  });
});
</script>
@endpush
