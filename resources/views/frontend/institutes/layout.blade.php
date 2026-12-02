@extends('frontend.layouts.app')

@hasSection('title')
    @section('meta_title', trim($__env->yieldContent('title')))
@endif

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/vendor-store.css') }}">
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/school-profile-store.css') }}">
@endpush

@section('content')
@php
    $ownerRole = $ownerRole ?? 'school';
    $listingContext = $listingContext ?? (\App\Support\SchoolInstituteHelper::listingContext($ownerRole));
    $listingLabel = \App\Support\SchoolInstituteHelper::plural($ownerRole);
    $homeLabel = \App\Support\SchoolInstituteHelper::label($ownerRole).' Home';
    $listingIcon = \App\Support\SchoolInstituteHelper::kind($ownerRole)['icon'];
@endphp
<div class="vendor-store-page" id="instituteProfilePage"
    data-enquiry-url="{{ route($listingContext.'.enquiry', $institute->slug) }}"
    data-follow-url="{{ route($listingContext.'.follow', $institute->slug) }}"
    data-bookmark-url="{{ route($listingContext.'.bookmark', $institute->slug) }}"
    data-compare-url="{{ route($listingContext.'.compare.toggle', $institute->slug) }}"
    data-brochure-url="{{ route($listingContext.'.brochure', $institute->slug) }}"
    data-helpful-url="{{ route($listingContext.'.helpful', $institute->slug) }}"
    data-login-url="{{ route('login') }}"
    data-is-auth="{{ auth()->check() ? '1' : '0' }}"
    data-share-url="{{ $institute->publicUrl() }}"
    data-share-title="{{ $institute->displayName() }}"
>
    @if(session('status'))
        <div class="container pt-3">
            <div class="alert alert-success mb-0">{{ session('status') }}</div>
        </div>
    @endif

    @include('frontend.institutes.partials.store-header', [
        'institute' => $institute,
        'ownerRole' => $ownerRole,
        'listingContext' => $listingContext,
        'activeNav' => $activeNav ?? 'home',
    ])

    @include('frontend.partials.marketplace-store-quicknav', [
        'storeHomeUrl' => $institute->publicUrl(),
        'storeHomeLabel' => $homeLabel,
        'marketListingUrl' => route($listingContext.'.index'),
        'marketListingLabel' => $listingLabel,
        'marketListingIcon' => $listingIcon,
        'activeNav' => $activeNav ?? 'home',
    ])

    @yield('institute_content')

    @include('frontend.institutes.partials.store-footer', ['institute' => $institute])
</div>
@include('community.partials.toastr-assets')
@endsection

@push('scripts')
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-notify.js') }}"></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/vendor-store.js') }}" defer></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/institute-enquiry-form.js') }}" defer></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/school-profile-actions.js') }}" defer></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/profile-section-nav.js') }}" defer></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/institute-profile.js') }}" defer></script>
@stack('institute_scripts')
@endpush
